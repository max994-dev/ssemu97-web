<?php

//set true if you want to use script for billing reports
//first you need to enable them in your account
$billing_reports_enabled = false;

// check that the request comes from Fortumo server
if (!in_array($_SERVER['REMOTE_ADDR'],
    array(
        '79.125.125.1',
        '79.125.5.205',
        '79.125.5.95',
        '54.72.6.126',
        '54.72.6.27',
        '54.72.6.17',
        '54.72.6.23'
    ))
) {
    header("HTTP/1.0 403 Forbidden");
    die("Error: Unknown IP");
}

// check the signature
$secret = '50df952f055066b328de48809666f580'; // insert your secret between ''
if (empty($secret) || !check_signature($_GET, $secret)) {
    header("HTTP/1.0 404 Not Found");
    die("Error: Invalid signature");
}

$db_serv = '127.0.0.1';
$db_user = 'sa';
$db_pass = 'ruse861322/*-';
$db_name = 'MuOnline';

if ($_GET['shortcode'] == 79050) {
    $credits_to_add = '4400';
} else {
    $credits_to_add = '4000';
}

$sender = $_GET['sender'];
$item = addslashes(preg_replace('/' . $_GET['keyword'] . '\s+/i', '', $_GET['message']));
$message_id = $_GET['message_id'];//unique id
//hint:use message_id to log your messages
//additional parameters: country, price, currency, operator, keyword, shortcode
// do something with $sender and $message

$reply = 'ERROR! Follow the instructions.';
$conn = mssql_connect($db_serv, $db_user, $db_pass);
if ($conn) {
    mssql_select_db($db_name);
    $exist = mssql_num_rows(mssql_query("select memb___id from memb_info where memb___id collate Chinese_PRC_CI_AS = '$item'"));
    if ($exist > 0) {
        // Add credits: ensure record exists, then update (matches XCredits stored procedure logic)
        mssql_query("IF ((SELECT COUNT(*) FROM MEMB_CREDITS WHERE memb___id='$item') != 1) INSERT INTO MEMB_CREDITS (memb___id, credits) VALUES ('$item', 0); UPDATE MEMB_CREDITS SET credits = credits + $credits_to_add WHERE memb___id = '$item'");
        // Add SMS: ensure record exists, then update
        mssql_query("IF NOT EXISTS (SELECT 1 FROM MEMB_SMS WHERE memb___id='$item') INSERT INTO MEMB_SMS (memb___id, sms) VALUES ('$item', 0); UPDATE MEMB_SMS SET sms = sms + 1 WHERE memb___id = '$item'");

        $res = mssql_query("SELECT credits FROM MEMB_CREDITS WHERE memb___id='$item'");
        if (mssql_num_rows($res) > 0) {
            $row = mssql_fetch_row($res);
            $reply = "Your credits are successfully added. Now you have {$row[0]} credits.";
        }

    }
}


// print out the reply
echo($reply);

//customize this according to your needs
if ($billing_reports_enabled
    && preg_match("/Failed/i", $_GET['status'])
    && preg_match("/MT/i", $_GET['billing_type'])
) {
    // find message by $_GET['message_id'] and suspend it
}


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

?>
