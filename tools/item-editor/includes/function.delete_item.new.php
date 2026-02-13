<?php

function delete_item($char, $id)
{
    $char = stripslashes($char);
    $char = str_replace(";", "", $char);
    $char = str_replace("'", "", $char);

    $inv_query = mssql_query("SELECT [Inventory] FROM [Character] WHERE [Name]='" . $char . "'");
    if (!$inv_query) {
        return array('status' => 'error', 'message' => 'Failed to load character inventory.', 'html' => equipt($char));
    }
    $inv_row = mssql_fetch_row($inv_query);
    if (!$inv_row || !isset($inv_row[0]) || $inv_row[0] === null) {
        return array('status' => 'error', 'message' => 'Character inventory not found.', 'html' => equipt($char));
    }
    $items = strtoupper(bin2hex($inv_row[0]));
	
	$item = substr($items, $id * 32, 32);
    $new_items = substr_replace($items, 'FFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF', $id * 32, 32);
    $updateResult = mssql_query("update character set inventory=0x$new_items, DbVersion=DbVersion+1 where name='$char'");
    
    if (!$updateResult) {
        return array('status' => 'error', 'message' => 'Failed to update character inventory.', 'html' => equipt($char));
    }
    
    WebLog($_SESSION['username'], 'EditorDeleteItem', 'Deleted item [character] ' . $char, $item);

    return array('status' => 'success', 'message' => 'Item deleted successfully!', 'html' => equipt($char));
}

?>