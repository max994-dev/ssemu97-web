<?php

require(__DIR__ . "/../../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");

function deleteDupedItems()
{
    $query = mssql_query("SELECT [marketId], [itemHex], [account] FROM [Market] where sold != 1");

    while ($row = mssql_fetch_array($query)) {
        $decoded = decodeItemHex($row['itemHex']);

        if ($decoded && $decoded['serial'] !== '00000000' && isDupedItem($decoded['serial'], 1)) {
            $itemDetails = getItemDetails($decoded['type'], $decoded['id'], $decoded['level']);
            echo 'Account: ' . $row['account'] . ' ' . $itemDetails['name'] . ' ' . $decoded['serial'] . ' Options: ' . $decoded['ops'] . '<br>';
            mssql_query('delete from market where marketId = ' . intval($row['marketId']));
        }
    }
}

function updateSerial()
{
    $query = mssql_query("SELECT [marketId], [itemHex], [account] FROM [Market]");

    while ($row = mssql_fetch_array($query)) {
        $decoded = decodeItemHex($row['itemHex']);

        if ($decoded) {
            mssql_query("update Market set serial = '" . $decoded['serial'] . "' where marketId = " . $row['marketId']);
        }
    }
}
