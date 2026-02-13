<?php

function delete_item($char, $id)
{
    $char = stripslashes($char);
    $char = str_replace(";", "", $char);
    $char = str_replace("'", "", $char);

    $inv_query = mssql_query("SELECT [Inventory] FROM [Character] WHERE [Name]='" . $char . "'");
    if (!$inv_query) {
        return equipt($char); // Query failed, return without deleting
    }
    $inv_row = mssql_fetch_row($inv_query);
    if (!$inv_row || !isset($inv_row[0]) || $inv_row[0] === null) {
        return equipt($char); // No inventory data, return without deleting
    }
    $items = strtoupper(bin2hex($inv_row[0]));
	
	// Ensure inventory is 3456 hex chars (108 slots * 32 hex) before replacement
    if (strlen($items) < 3456) {
        $items = str_pad($items, 3456, 'F', STR_PAD_RIGHT);
    }
    
	$item = substr($items, $id * 32, 32); // 32 hex chars per slot
    $new_items = substr_replace($items, 'FFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF', $id * 32, 32); // 32 hex chars per slot
    mssql_query("update character set inventory=0x$new_items where name='$char'");
    WebLog($_SESSION['username'], 'EditorDeleteItem', 'Deleted item [character] ' . $char, $item);

    return equipt($char);
}

?>