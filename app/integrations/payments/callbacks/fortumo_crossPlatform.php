<?php
include '../../../config.php';
include '../../../app/core/functions.php';

// check that the request comes from Fortumo server
if (!in_array(
    $_SERVER['REMOTE_ADDR'],
    array('79.125.125.1', '79.125.5.205', '79.125.5.95', '54.72.6.126', '54.72.6.27', '54.72.6.17', '54.72.6.23')
)) {
    header("HTTP/1.0 403 Forbidden");
    die("Error: Unknown IP");
}

$config = $blackmu['payments']['fortumo'];

if (!$config['enabled']) {
    die('This option is currently disabled.');
}

// check the signature
if (empty($config['secret']) || !check_signature($_GET, $config['secret'])) {
    header("HTTP/1.0 404 Not Found");
    die("Error: Invalid signature");
}

$sender = secure($_GET['sender']); //phone num.
$amount = secure($_GET['amount']); //credit
$cuid = secure($_GET['cuid']); //resource i.e. user
$payment_id = secure($_GET['payment_id']); //unique id
$test = secure($_GET['test']); // this parameter is present only when the payment is a test payment, it's value is either 'ok' or 'fail'
$status = secure($_GET['status']);
$operator = secure($_GET['operator']);
$price = secure($_GET['price']);
$country = secure($_GET['country']);

//hint: find or create payment by payment_id
//additional parameters: operator, price, user_share, country

if (preg_match("/failed/i", $status)) {
    // mark payment as failed
    $response = "There was an error with the payment. Please contact devilmu.org support.";
} else {
    // mark payment successful
    if (!$test || $config['testMode']) {
        $exist = mssql_num_rows(mssql_query("select memb___id from memb_info where memb___id collate Chinese_PRC_CI_AS = '$cuid'"));

        if ($exist > 0) {
            //Promotion begin
            if ($blackmu['promotion']['enabled']) {
                $amount = round($amount * $blackmu['promotion']['multiplier']); // 30% more credits
            }
            //Promotion end

            // Add credits: ensure record exists, then update (matches XCredits stored procedure logic)
            mssql_query("IF ((SELECT COUNT(*) FROM MEMB_CREDITS WHERE memb___id='$cuid') != 1) INSERT INTO MEMB_CREDITS (memb___id, credits) VALUES ('$cuid', 0); UPDATE MEMB_CREDITS SET credits = credits + $amount WHERE memb___id = '$cuid'");
            // Add SMS: ensure record exists, then update
            mssql_query("IF NOT EXISTS (SELECT 1 FROM MEMB_SMS WHERE memb___id='$cuid') INSERT INTO MEMB_SMS (memb___id, sms) VALUES ('$cuid', 0); UPDATE MEMB_SMS SET sms = sms + 1 WHERE memb___id = '$cuid'");

            $credits = mssql_fetch_row(mssql_query("SELECT credits FROM MEMB_CREDITS WHERE memb___id='$cuid'"));
            $response = "Total $amount credits were successfully added to account $cuid. Now you have $credits[0] credits.";
        } else {
            $response = "The account $cuid was not found in our system. Please contact devilmu.org support.";
        }
    } else {
        $response = "Test payment was successful.";
    }
}

mssql_query("INSERT INTO fortumo_payments (payment_id,sender,amount,cuid,test,status,operator,price,country,response,date) VALUES('$payment_id','$sender','$amount','$cuid','$test','$status','$operator','$price','$country','$response','" . date('Y-m-d H:i:s') . "')");

// print out the reply
echo ($response);


function check_signature($params_array, $secret)
{
    ksort($params_array);

    $str = '';
    foreach ($params_array as $k => $v) {
        if ($k != 'sig') {
            $str .= "$k=$v";
        }
    }
    $str .= $secret;
    $signature = md5($str);

    return ($params_array['sig'] == $signature);
}
