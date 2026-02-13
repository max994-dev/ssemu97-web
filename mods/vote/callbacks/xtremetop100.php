<?php

include "../../../config.php";

function write_log($file, $content)
{
    $db = fopen($file . "/" . date('F_j_Y') . ".log", "a+");
    fwrite($db, "[" . $_SERVER['REMOTE_ADDR'] . "][" . date('F j, Y / H:i') . "] " . $content . "\n");
    fclose($db);
}

if (!in_array($_SERVER['REMOTE_ADDR'], ['51.91.105.88', '199.59.160.122', '82.221.128.34', '193.70.122.73', '2001:41d0:0203:0049:0000:0000:0000:0000','2001:41d0:203:49:0:0:0:0', '2001:41d0:203:49::'])) {
    write_log(dirname(__FILE__), 'Access denied!');
    die('Access denied!');
}

include "../../../app/core/functions.php";

global $blackmu;

$bannerId = 'xtremetop100';
$banner = $blackmu['vote_system']['banners'][$bannerId];
$ip = secure($_GET['votingip']);
$userId = intval($_GET['custom']);
$account = mssql_fetch_row(mssql_query("SELECT memb___id FROM MEMB_INFO WHERE memb_guid = " . $userId))[0];
$date = date('Y-m-d H:i:s');
$date12HoursBehind = date('Y-m-d H:i:s', strtotime('-' . $banner['interval'] . ' hours'));

if ($account) {
    $del = mssql_query("DELETE FROM Votehere WHERE VoteEnd < " . time());
    $votes = mssql_fetch_row(mssql_query("SELECT COUNT(id) AS votes FROM VoteLog WHERE date > '" . $date12HoursBehind . "' AND account='" . $account . "'"))[0];
    $voted = mssql_fetch_array(mssql_query("SELECT * FROM Votehere WHERE ip='" . $ip . "'  AND bannerid='" . $bannerId . "'"));

    if (!$voted) {
        mssql_query("INSERT INTO Votehere VALUES('" . $account . "','" . strtotime('+' . $banner['interval'] . ' hours') . "','" . $ip . "','" . $bannerId . "')");

        if ($votes < 1) {
            // Add credits: ensure record exists, then update (matches XCredits stored procedure logic)
            mssql_query("IF ((SELECT COUNT(*) FROM MEMB_CREDITS WHERE memb___id='" . $account . "') != 1) INSERT INTO MEMB_CREDITS (memb___id, credits) VALUES ('" . $account . "', 0); UPDATE MEMB_CREDITS SET credits = credits + " . $banner['credits'] . " WHERE memb___id = '" . $account . "'");
            mssql_query("INSERT INTO VoteLog (account, date, credits, ip) VALUES('" . $account . "','" . $date . "'," . $banner['credits'] . ", '" . $ip . "')");
        }
    }
}
