<?php

require(__DIR__ . "/../../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");

$adminAccounts = "SELECT accountId from character where ctlcode > 1";

$query = mssql_query("SELECT [items], [accountid] FROM [warehouse] where [accountid] not in (" . $adminAccounts . ")");

$itemSerials = ['0017BA1E', '00181F57', '00186061', '00186773', '002ECF74', '0018678D', '00180E93', '001D4F9C', '001829C8', '001D7BC9', '001D6AD0', '00187BDA'];

while ($row = mssql_fetch_array($query)) {

    $items = strtoupper(bin2hex($row['items']));

    if ($items) {
        for ($i = 1; $i <= 120; $i++) {
            $code = substr($items, ($i - 1) * 20, 20);
            $decoded = decodeItemHex($code);

            if ($decoded && in_array($decoded['serial'], $itemSerials)) {
                $itemDetails = getItemDetails($decoded['type'], $decoded['id'], $decoded['level']);
                echo 'Account: ' . $row['accountid'] . ' ' . $itemDetails['name'] . ' ' . $decoded['serial'] . ' Options: ' . $decoded['ops'] . '<br>';
            }
        }
    }
}

$query = mssql_query("SELECT [inventory], [name], [accountid] FROM [character] where [accountid] not in (" . $adminAccounts . ")");

while ($row = mssql_fetch_array($query)) {
    $items = strtoupper(bin2hex($row['inventory']));

    if ($items) {
        for ($i = 1; $i <= 76; $i++) {
            $code = substr($items, ($i - 1) * 20, 20);
            $decoded = decodeItemHex($code);
            if ($decoded  && in_array($decoded['serial'], $itemSerials)) {
                $itemDetails = getItemDetails($decoded['type'], $decoded['id'], $decoded['level']);
                echo 'Account: ' . $row['accountid'] . ' Character: ' . $row['name'] . ' ' . $itemDetails['name'] . ' ' . $decoded['serial'] . ' Options: ' . $decoded['ops'] . '<br>';
            }
        }
    }
}
