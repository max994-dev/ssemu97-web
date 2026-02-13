<?php

function add_item(
    $_iid,
    $_item_level,
    $_item_option,
    $_item_skill,
    $_item_luck,
    $_ancient,
    $_ex1,
    $_ex2,
    $_ex3,
    $_ex4,
    $_ex5,
    $_ex6,
    $char,
    $id
) {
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

    if ($_item_skill == "true") {
        $_item_skill = 1;
    }
    if ($_item_luck == "true") {
        $_item_luck = 1;
    }
    if ($_ex1 == "true") {
        $_ex1 = true;
    } else {
        $_ex1 = false;
    }
    if ($_ex2 == "true") {
        $_ex2 = true;
    } else {
        $_ex2 = false;
    }
    if ($_ex3 == "true") {
        $_ex3 = true;
    } else {
        $_ex3 = false;
    }
    if ($_ex4 == "true") {
        $_ex4 = true;
    } else {
        $_ex4 = false;
    }
    if ($_ex5 == "true") {
        $_ex5 = true;
    } else {
        $_ex5 = false;
    }
    if ($_ex6 == "true") {
        $_ex6 = true;
    } else {
        $_ex6 = false;
    }


    $query = mssql_query("SELECT * FROM [InventoryEdit] WHERE [uid]='" . $_iid . "'");
    
    // Verify the query succeeded and returned exactly one item
    if (!$query || mssql_num_rows($query) != 1) {
        return array('status' => 'error', 'message' => 'Item not found in database.', 'html' => equipt($char));
    }
    
    $i_info = mssql_fetch_array($query);
    
    // Safety check: ensure item was found and has required fields
    if (!$i_info || !isset($i_info['type']) || !isset($i_info['id']) || !isset($i_info['name'])) {
        return array('status' => 'error', 'message' => 'Item data is invalid or missing.', 'html' => equipt($char));
    }
    
    // Validate item type matches equipment slot (only for equipment slots 0-11)
    if ($id >= 0 && $id <= 11) {
        $itemType = $i_info['type'];
        $allowedTypes = array();
        
        // Define allowed item types for each equipment slot
        switch ($id) {
            case 0: // Left Hand (Weapon)
                $allowedTypes = array(0, 4, 5); // Swords, Bows/Crossbows, Staffs
                break;
            case 1: // Shield
                // Check if slot 0 has a two-handed weapon (bow/crossbow type 4)
                $slot0Item = substr($items, 0 * 32, 32);
                if (strlen($slot0Item) >= 20) {
                    // Decode item type from hex: position 18-19 is FF field (item type * 16)
                    $itt = hexdec(substr($slot0Item, 18, 2));
                    $slot0ItemType = $itt / 16;
                    // Handle type swapping (12->14, 13->12, 14->13)
                    if ($slot0ItemType == 12) $slot0ItemType = 14;
                    elseif ($slot0ItemType == 13) $slot0ItemType = 12;
                    elseif ($slot0ItemType == 14) $slot0ItemType = 13;
                    
                    if ($slot0ItemType == 4) {
                        // Slot 0 has a bow/crossbow - slot 1 is occupied by the bow (two-handed)
                        $allowedTypes = array(); // Disallow placing anything in slot 1
                    } else {
                        // Slot 0 doesn't have a bow - allow shields only
                        $allowedTypes = array(6);
                    }
                } else {
                    // Slot 0 is empty or invalid - allow shields only
                    $allowedTypes = array(6);
                }
                break;
            case 2: // Helm
                $allowedTypes = array(1);
                break;
            case 3: // Armor
                $allowedTypes = array(2);
                break;
            case 4: // Pants
                $allowedTypes = array(3);
                break;
            case 5: // Gloves
                $allowedTypes = array(7);
                break;
            case 6: // Boots
                $allowedTypes = array(8);
                break;
            case 7: // Wings
                $allowedTypes = array(12);
                break;
            case 8: // Imp/Pet
                $allowedTypes = array(13);
                break;
            case 9: // Pendant
                $allowedTypes = array(10);
                break;
            case 10: // Left Ring
            case 11: // Right Ring
                $allowedTypes = array(11);
                break;
        }
        
        if (!in_array($itemType, $allowedTypes)) {
            // Return error - item type doesn't match slot
            return array('status' => 'error', 'message' => 'Item type does not match the selected equipment slot.', 'html' => equipt($char));
        }
    }
    
    // Generate unique item serial (no database dependency)
    // Try to get from memb_items if available, otherwise generate new one
    $query = @mssql_query("select serial from memb_items where memb___id='$char'");
    $serial = @mssql_fetch_row($query);
    if ($serial && isset($serial[0]) && $serial[0] > 0) {
        $DDEE = sprintf("%08X", intval($serial[0]));
    } else {
        // Generate new serial if memb_items doesn't exist or has no value
        $DDEE = strtoupper(generateItemSerial());
    }
    $AA = sprintf("%02X", $i_info['id'], 00);
    $BB = 0;
    $ZZ = 0;
    $CC = sprintf("%02X", $i_info['default_durability'], 00);
    $itemtype = $i_info['type'];
    switch ($itemtype) {
        case 14:
            $itemtype = 12;
            break;
        case 12:
            $itemtype = 13;
            break;
        case 13:
            $itemtype = 14;
            break;
    }
    $itemtype = $itemtype * 16;
    $FF = sprintf("%02X", $itemtype, 00);
    $HH = 0;
    if (($i_info['hasLevel'] == 1) && ($_item_level > 0)) {
        $BB += $_item_level * 8;
    } else {
        $BB += $i_info['stickLevel'] * 8;
    }

    if (($i_info['hasOption'] == 1) && ($_item_option > 0) && ($_item_option <= 7)) {
        if ($_item_option >= 4) {
            $BB += $_item_option - 4;
            $HH += 64;
        } else {
            $BB += $_item_option;
        }
    }
    if (($i_info['skill'] == 1) && ($_item_skill == 1)) {
        $BB += 128;
    }
    if (($i_info['luck'] == 1) && ($_item_luck == 1)) {
        $BB += 4;
    }

    if ($BB < 0) {
        $BB = 0;
    }
    if (($i_info['ex_type'] == 3) && ($_ancient > 0)) {
        switch ($_ancient) {
            case 1:
                $ZZ = 5;
                break;
            case 2:
                $ZZ = 9;
                break;
        }
    }
    if (($i_info['type'] == 12) && ($i_info['id'] == 37)) {
        switch ($_ancient) {
            case 1:
                $HH = 1;
                break;
            case 2:
                $HH = 2;
                break;
            case 3:
                $HH = 4;
                break;
        }
    }
    if (($i_info['ex_type'] != -1) && ($i_info['ex_type'] != 3)) {
        if ($_ex1) {
            $HH += 1;
        }
        if ($_ex2) {
            $HH += 2;
        }
        if ($_ex3) {
            $HH += 4;
        }
        if ($_ex4) {
            $HH += 8;
        }
        if ($_ex5) {
            $HH += 16;
        }
        if ($_ex6) {
            $HH += 32;
        }
    }
    // KK field (Mixed Option + Harmony Type) - default 0
    $KK = sprintf("%02X", 0, 00);
    
    // L field (Harmony Level) - default 0
    $L = sprintf("%01X", 0, 00);
    
    // Extra data (9 hex chars) - based on ancient type
    if (($i_info['ex_type'] == 3) && ($_ancient > 0)) {
        if ($_ancient == 1) {
            $Extra = '050000000';
        } else if ($_ancient == 2) {
            $Extra = '0C0000000';
        } else {
            $Extra = '000000000';
        }
    } else {
        $Extra = '000000000';
    }
    
    $BB = sprintf("%02X", $BB, 00);
    $HH = sprintf("%02X", $HH, 00);
    $ZZ = sprintf("%02X", $ZZ, 00);
    
    // SSEMU Format (32 hex chars / 16 bytes):
    // AA (2) - Item ID
    // BB (2) - Level/Option/Skill/Luck
    // CC (2) - Durability
    // DDEE (8) - Serial
    // HH (2) - Excellent/Option
    // ZZ (2) - Ancient
    // FF (2) - Item Type
    // KK (2) - Mixed Option + Harmony Type
    // L (1) - Harmony Level
    // Extra (9) - Additional data
    $newitem = $AA . $BB . $CC . $DDEE . $HH . $ZZ . $FF . $KK . $L . $Extra;

    $new_items = substr_replace($items, $newitem, $id * 32, 32);
    $updateResult = mssql_query("update character set inventory=0x$new_items, DbVersion=DbVersion+1 where name='$char'");
    
    if (!$updateResult) {
        return array('status' => 'error', 'message' => 'Failed to update character inventory.', 'html' => equipt($char));
    }

    WebLog($_SESSION['username'], 'EditorAddItem', 'Added item ' . $i_info['name'] . ' [character] ' . $char, $newitem);

    return array('status' => 'success', 'message' => 'Item "' . $i_info['name'] . '" added successfully!', 'html' => equipt($char));
}

?>