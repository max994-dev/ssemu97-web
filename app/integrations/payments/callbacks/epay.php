<?php

if (php_sapi_name() !== 'cli') {
	die('Access denied!');
}

$opt = getopt('', ['domain:']);
$GLOBALS['domain'] = $opt['domain'];

include dirname(__FILE__) . '/../../../config.php';
include dirname(__FILE__) . '/../../../app/core/functions.php';
include dirname(__FILE__) . '/../../../app/core/mailboxreader.class.php';

const MAIL_SUBJECT = 'Получени преводи в ePay.bg';
const MAIL_HOST = 'epay.bg';
const DATA_PATTERNS = [
	'date' => 'Дата\/час:\s+([\d.]+\s+[\d:]+)',
	'payer' => 'Наредител:\s+([\p{L}\s]+)\s+Основание',
	'reason' => 'Основание:\s+(.*)\s+Сума',
	'amount' => 'Сума:\s+([\d\.]+)\s+BGN',
	'paymentId' => 'Код\s+на\s+ePay.bg\s+за\s+превода:\s+(\d+)'
];

$config = $blackmu['payments']['epay'];

function processPayment($data)
{
	global $config;
	global $blackmu;
	
	$date = date('Y-m-d H:i:s', strtotime($data['date']));
	$payer = secure($data['payer']);
	$reason = secure($data['reason']);
	$amount = intval($data['amount']);
	$paymentId = secure($data['paymentId']);
	
	foreach ($config['prefixes'] as $prefix) {
		if (preg_match('/\s*' . $prefix . '\s*(\d+)/iu', $data['reason'], $matches)) {
			break;
		}
	}

	if (!$paymentId || $amount <= 0 || empty($matches)) {
		return false;
	}

	$paymentExists = mssql_fetch_assoc(mssql_query("SELECT paymentId FROM [dbo].[EPay] WHERE paymentId = '" . $paymentId . "'"));

	if ($paymentExists) {
		return false;
	}

	$accountId = intval($matches[1]);
	$accountDetails = mssql_fetch_assoc(mssql_query("SELECT memb___id FROM memb_info WHERE memb_guid = " . $accountId));
	$credits = isset($config['pricing'][$amount]) ? $config['pricing'][$amount]['credits'] : 0;

	if (!$accountDetails || !$credits) {
		return false;
	}
	
	if ($blackmu['promotion']['enabled']) {
		$credits = round($credits * $blackmu['promotion']['multiplier']);
	}

	addCredits($accountDetails['memb___id'], $credits);
	// Add SMS: ensure record exists, then update
	mssql_query("IF NOT EXISTS (SELECT 1 FROM MEMB_SMS WHERE memb___id='" . $accountDetails['memb___id'] . "') INSERT INTO MEMB_SMS (memb___id, sms) VALUES ('" . $accountDetails['memb___id'] . "', 0); UPDATE MEMB_SMS SET sms = sms + 1 WHERE memb___id = '" . $accountDetails['memb___id'] . "'");

	mssql_query("INSERT INTO [dbo].[EPay] ([date],[payer],[reason],[amount],[paymentId], [account], [credits])
		VALUES('" . $date . "','" . $payer . "','" . $reason . "','" . $amount . "','" . $paymentId . "', '" . $accountDetails['memb___id'] . "', '" . $credits . "')");

	return true;
}

//Create a new instance of mailboxreader, login to the IMAP/POP3 server
$credentials = $config['credentials'];
$mailbox = new MailboxReader($credentials['mailbox'], $credentials['username'], $credentials['password']);

//Return a list of UNSEEN message IDs
$mails = $mailbox->search('SINCE "' . date("d M Y", strtotime("-1 days")) . '"');

foreach ($mails as $mailIndex) {
	try {
		$message = $mailbox->fetchMail($mailIndex);

		if ($message->subject !== MAIL_SUBJECT || $message->header->from[0]->host !== MAIL_HOST) {
			continue;
		}

		$text = explode('--------------', $message->plain, 2)[0];
		$data = [];

		foreach (DATA_PATTERNS as $key => $pattern) {
			preg_match('/' . $pattern . '/isu', $text, $matches);
			$data[$key] = isset($matches[1]) ? $matches[1] : '';
		}

		if (processPayment($data)) {
			$mailbox->move($mailIndex);
		}
	} catch (Exception $e) {
	}
}

$mailbox->expunge();
