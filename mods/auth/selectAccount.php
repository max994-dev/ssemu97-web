<?php
session_start();
require "../../config.php";
require "../../app/core/functions.php";

try {
    if (empty($_POST["userId"])) {
        throw new Exception('User id not specified.');
    }

    $userId = secure($_POST["userId"]);
    $fbId = $_SESSION["fbId"];
    $query = mssql_query("SELECT memb___id, memb__pwd, memb_guid, fbId FROM memb_info WHERE memb_guid='" . secure($userId) . "' and fbId='" . $fbId . "'");


    if (mssql_num_rows($query) < 1) {
        throw new Exception('Account not found.');
    }

    $accountDetails = mssql_fetch_row($query);

    $_SESSION["fbId"] = $accountDetails[3];
    $_SESSION["username"] = $accountDetails[0];
    $_SESSION["password"] = $accountDetails[1];
    $_SESSION["userId"] = $accountDetails[2];

    $result = array(
        'code' => 'ok',
        'message' => 'Account selected successfully.'
    );
} catch (Exception $e) {
    $result = array('code' => 'error', 'message' => $e->getMessage());
}

echo json_encode($result);
