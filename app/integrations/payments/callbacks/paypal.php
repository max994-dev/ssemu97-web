<?php
require "../../../config.php";
require "../../../app/core/functions.php";

$config = $blackmu['payments']['paypal'];

function write_log($file, $content)
{
    $db = fopen($file . "/" . date('F_j_Y') . ".log", "a+");
    fwrite($db, "[" . $_SERVER['REMOTE_ADDR'] . "][" . date('F j, Y / H:i') . "] " . $content . "\n");
    fclose($db);
}

$log_dir = dirname(__FILE__) . "/../PayPal_logs";

// STEP 1: read POST data
// Reading POSTed data directly from $_POST causes serialization issues with array data in the POST.
// Instead, read raw POST data from the input stream.
$raw_post_data = file_get_contents('php://input');
$raw_post_array = explode('&', $raw_post_data);
$myPost = array();
foreach ($raw_post_array as $keyval) {
    $keyval = explode('=', $keyval);
    if (count($keyval) == 2) {
        $myPost[$keyval[0]] = urldecode($keyval[1]);
    }
}
// read the IPN message sent from PayPal and prepend 'cmd=_notify-validate'
$req = 'cmd=_notify-validate';
foreach ($myPost as $key => $value) {
    $value = urlencode($value);
    $req .= "&$key=$value";
}

// Step 2: POST IPN data back to PayPal to validate
$ch = curl_init('https://ipnpb.paypal.com/cgi-bin/webscr');
curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $req);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_FORBID_REUSE, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Connection: Close'));

$res = curl_exec($ch);

if (!$res) {
    // HTTP ERROR
    write_log($log_dir, 'PayPal HTTP ERROR: ' . curl_error($ch));
    http_response_code(400);
} else if (strcmp($res, "VERIFIED") == 0) {
    // assign posted variables to local variables
    $item_name = addslashes($_POST['item_name']);
    $item_number = addslashes($_POST['item_number']);
    $payment_status = addslashes($_POST['payment_status']);
    $payment_amount = intval($_POST['mc_gross']);
    $payment_currency = addslashes($_POST['mc_currency']);
    $txn_id = addslashes($_POST['txn_id']);
    $txn_type = addslashes($_POST['txn_type']);
    $receiver_email = addslashes($_POST['receiver_email']);
    $payer_email = addslashes($_POST['payer_email']);
    $account = secure($_POST['custom']);

    // check the payment_status is Completed
    // check that txn_id has not been previously processed
    // check that receiver_email is your Primary PayPal email
    // check that payment_amount/payment_currency are correct
    // process payment
    if (strtolower($receiver_email) == strtolower($config['email'])) {
        if (($txn_type == 'web_accept' or $txn_type == 'subscr_payment') and $payment_status == 'Completed') {
            if ($config['currency'] === strtoupper($payment_currency) && isset($config['pricing'][$payment_amount])) {
                if (mssql_num_rows(mssql_query("select id from PayPal where transaction_id='$txn_id'")) <= 0) {
                    $credit = $config['pricing'][$payment_amount];

                    //Promotion begin
                    if ($blackmu['promotion']['enabled']) {
                        $credit = round($credit * $blackmu['promotion']['multiplier']); // 30% more credits
                    }
                    //Promotion end

                    $date = date("m/d/Y G:i:s", time());
                    mssql_query("INSERT INTO PayPal (transaction_id,amount,currency,memb___id,credits,order_date,status,payer_email)VALUES('$txn_id','$payment_amount','$payment_currency','$account','$credit','$date','$payment_status','$payer_email')");
                    // Add credits: ensure record exists, then update (matches XCredits stored procedure logic)
                    mssql_query("IF ((SELECT COUNT(*) FROM MEMB_CREDITS WHERE memb___id='$account') != 1) INSERT INTO MEMB_CREDITS (memb___id, credits) VALUES ('$account', 0); UPDATE MEMB_CREDITS SET credits = credits + $credit WHERE memb___id = '$account'");
                    // Add SMS: ensure record exists, then update
                    mssql_query("IF NOT EXISTS (SELECT 1 FROM MEMB_SMS WHERE memb___id='$account') INSERT INTO MEMB_SMS (memb___id, sms) VALUES ('$account', 0); UPDATE MEMB_SMS SET sms = sms + 1 WHERE memb___id = '$account'");
                    //write_log($log_dir,"INSERT INTO PayPal (transaction_id,amount,currency,memb___id,credits,order_date,status,payer_email)VALUES('$txn_id','$payment_amount','$payment_currency','$account','$credit','$date','$payment_status','$payer_email')");
                    write_log(
                        $log_dir,
                        "[PayPal Donate Successfull] Add Credits [userid:$account] [credits:$credit]"
                    );
                }
            }
        } else {
            if ($payment_status == 'Reversed' or $payment_status == 'Refunded') {
                mssql_query("update memb_info set bloc_code='1' where memb___id collate Chinese_PRC_CI_AS = '$account'");
                mssql_query("update PayPal set status='$payment_status' where transaction_id='$txn_id'");
                write_log($log_dir, "[PayPal Donate Chargeback Punish] Block account [userid:$account]");
            }
        }
    }
} else {
    // log for manual investigation
    write_log($log_dir, 'PayPal ERROR: ' . $res);
    http_response_code(400);
}

curl_close($ch);
