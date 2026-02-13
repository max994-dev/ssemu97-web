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
        return equipt($char); // Query failed, return without adding
    }
    $inv_row = mssql_fetch_row($inv_query);
    if (!$inv_row || !isset($inv_row[0]) || $inv_row[0] === null) {
        return equipt($char); // No inventory data, return without adding
    }
    $items = strtoupper(bin2hex($inv_row[0]));
    
    // Ensure inventory is 3456 hex chars (108 slots * 32 hex) before any operations
    if (strlen($items) < 3456) {
        $items = str_pad($items, 3456, 'F', STR_PAD_RIGHT);
    }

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

    if ($_item_level > 13) {
        $_item_level = 13;
    }


    $query = mssql_query("SELECT * FROM [InventoryEdit] WHERE [uid]='" . $_iid . "'");
    
    // Verify the query returned exactly one item BEFORE fetching
    if (mssql_num_rows($query) != 1) {
        return equipt($char); // Wrong number of items returned, return without adding
    }
    
    $i_info = mssql_fetch_array($query);
    
    // Safety check: ensure item was found and has required fields
    if (!$i_info || !isset($i_info['type']) || !isset($i_info['id']) || !isset($i_info['name'])) {
        return equipt($char); // Item not found or missing required data, return without adding
    }
    
    // Validate item type matches equipment slot (only for equipment slots 0-11)
    if ($id >= 0 && $id <= 11) {
        $itemType = (int)$i_info['type']; // Ensure it's an integer
        $allowedTypes = array();
        
        // Define allowed item types for each equipment slot
        switch ($id) {
            case 0: // Left Hand (Weapon) - Position: Third row, left
                $allowedTypes = array(0, 1, 2, 3, 4, 5); // Type 0: Swords, Type 1: Axes, Type 2: Maces, Type 3: Spears, Type 4: Bows/Crossbows, Type 5: Staffs
                break;
            case 1: // Shield (Right Hand) - Position: Third row, right
                // Check if slot 0 has a two-handed weapon (bow/crossbow type 4)
                $slot0Item = substr($items, 0 * 32, 32);
                if (strlen($slot0Item) >= 32 && $slot0Item != 'FFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF') {
                    // SSEMU Format: Decode item type from hex
                    // Format: AA(2) BB(2) CC(2) DDEE(8) HH(2) ZZ(2) FF(2) KK(2) L(1) Extra(9)
                    // FF field at position 18-19 contains item type * 16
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
                        $allowedTypes = array(6); // Type 6: Shields
                    }
                } else {
                    // Slot 0 is empty or invalid - allow shields only
                    $allowedTypes = array(6); // Type 6: Shields
                }
                break;
            case 2: // Helm - Position: Second row, middle
                $allowedTypes = array(7); // Type 7: Helmets
                break;
            case 3: // Armor - Position: Third row, middle
                $allowedTypes = array(8); // Type 8: Armor
                break;
            case 4: // Pants - Position: Fifth row, middle
                $allowedTypes = array(9); // Type 9: Pants
                break;
            case 5: // Gloves - Position: Fifth row, left
                $allowedTypes = array(10); // Type 10: Gloves
                break;
            case 6: // Boots - Position: Fifth row, right
                $allowedTypes = array(11); // Type 11: Boots
                break;
            case 7: // Wings - Position: Top-right
                $allowedTypes = array(12, 14); // Type 12: Wings/Accessories, Type 14: Wings (Wings of Elf, Wings of Heaven, etc.)
                break;
            case 8: // Imp/Pet - Position: Not visible in image
                $allowedTypes = array(13); // Type 13: Pets/Potions
                break;
            case 9: // Pendant - Position: Top-left
                $allowedTypes = array(12); // Type 12: Accessories (Pendants)
                break;
            case 10: // Left Ring - Position: Fourth row, left
            case 11: // Right Ring - Position: Fourth row, right
                $allowedTypes = array(12); // Type 12: Accessories (Rings)
                break;
        }
        
        if (!in_array($itemType, $allowedTypes)) {
            // Return error - item type doesn't match slot
            // Validation failed: Item type $itemType from InventoryEdit (uid: $_iid, name: {$i_info['name']}) 
            // does not match slot $id which requires types: " . implode(', ', $allowedTypes)
            return equipt($char); // Just return without adding item
        }
    }
    
    // Double-check: Ensure we're using the correct item data before generating hex
    // Re-validate item type one more time before generating hex (defense in depth)
    if ($id >= 0 && $id <= 11) {
        $finalItemType = (int)$i_info['type'];
        $finalAllowedTypes = array();
        switch ($id) {
            case 0: $finalAllowedTypes = array(0, 1, 2, 3, 4, 5); break;
            case 1: $finalAllowedTypes = array(6); break;
            case 2: $finalAllowedTypes = array(7); break;
            case 3: $finalAllowedTypes = array(8); break;
            case 4: $finalAllowedTypes = array(9); break;
            case 5: $finalAllowedTypes = array(10); break;
            case 6: $finalAllowedTypes = array(11); break;
            case 7: $finalAllowedTypes = array(12, 14); break;
            case 8: $finalAllowedTypes = array(13); break;
            case 9: $finalAllowedTypes = array(12); break;
            case 10:
            case 11: $finalAllowedTypes = array(12); break;
        }
        if (!in_array($finalItemType, $finalAllowedTypes)) {
            return equipt($char); // Final validation failed, return without adding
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
    $BB = 0;
    $ZZ = 0;
    $CC = $i_info['default_durability']; // Store as number, format later
    $originalItemtype = $i_info['type']; // Keep original type for all calculations
    
    // Calculate combined item ID: match webshop/inc/function.addItem.php
    // Use type * 32 + id for ALL types (not subtracting 8)
    // Set HH bit 7 (128) for types >= 8
    // This matches the old decoding algorithm used by webshop
    
    // Apply reverse type swap for types 12, 13, 14 to compensate for decoder swap
    // Decoder swaps: 12→14, 13→12, 14→13
    // So we encode: 12→13, 13→14, 14→12 (correct reverse)
    $encodeType = $originalItemtype;
    if ($originalItemtype == 12) {
        $encodeType = 13; // Wings: encode as 13, decoder swaps 13→12 ✓
    } elseif ($originalItemtype == 13) {
        $encodeType = 14; // Rings/Pets: encode as 14, decoder swaps 14→13 ✓
    } elseif ($originalItemtype == 14) {
        $encodeType = 12; // Wings: encode as 12, decoder swaps 12→14 ✓
    }
    
    $names = ($encodeType * 32) + $i_info['id'];
    
    // Set HH bit 7 (128) for types >= 8 (use original type, not swapped type)
    // This matches webshop: if($item_type*2 >= 16)$HH+=128
    if ($originalItemtype >= 8) {
        $HH = 128; // Set bit 7 for types >= 8
    } else {
        $HH = 0;
    }
    
    // AA field is 1 byte (0-255), use modulo 256 to wrap around correctly
    // This fixes the webshop bug where substr($AA,1,2) fails for values like 255
    $AA = sprintf("%02X", $names % 256, 00);
    
    // FF field: Use original type directly
    // The game server may use AA field for type (old format) or FF field (new format)
    // If game uses FF field, it may or may not apply type swapping
    // Try without swap first - if still wrong, the game may expect the swap
    $FF = sprintf("%02X", $originalItemtype * 16, 00);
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
        // Special case for Horn of Fenrir (type 12, id 37) - preserve HH bit 7 (128) if type >= 8
        $baseHH = ($originalItemtype >= 8) ? 128 : 0;
        switch ($_ancient) {
            case 1:
                $HH = $baseHH + 1;
                break;
            case 2:
                $HH = $baseHH + 2;
                break;
            case 3:
                $HH = $baseHH + 4;
                break;
            default:
                $HH = $baseHH;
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
    
    // Format BB, HH, CC before building the item string
    $BB = sprintf("%02X", $BB, 00);
    $HH = sprintf("%02X", $HH, 00);
    $CC = sprintf("%02X", $CC, 00);
    
    // Old 20-hex format (10 bytes) - SSEMU reads first 20 hex, ignores padding
    // AA (2) - Item ID
    // BB (2) - Level/Option/Skill/Luck
    // CC (2) - Durability
    // DDEE (8) - Serial (8 hex chars)
    // HH (2) - Excellent/Option
    // MMMM (4) - Ancient/NotDecoded
    // Then pad to 32 hex chars (16 bytes) for slot storage
    
    // Ancient data in old format (MMMM field at position 16-19)
    $MMMM = '0000'; // Default: no ancient
    if (($i_info['ex_type'] == 3) && ($_ancient > 0)) {
        if ($_ancient == 1) {
            $MMMM = '0500';
        } else if ($_ancient == 2) {
            $MMMM = '0C00';
        }
    }
    
    // Build old format: AA BB CC DDEE HH MMMM (20 hex chars = 10 bytes)
    $itemHex20 = $AA . $BB . $CC . $DDEE . $HH . $MMMM;
    
    // Pad to 32 hex chars (16 bytes) for slot storage - SSEMU reads first 20 hex
    $newitem = str_pad($itemHex20, 32, 'F', STR_PAD_RIGHT);

    // Ensure inventory is 3456 hex chars (108 slots * 32 hex) before replacement
    if (strlen($items) < 3456) {
        $items = str_pad($items, 3456, 'F', STR_PAD_RIGHT);
    }
    
    $new_items = substr_replace($items, $newitem, $id * 32, 32); // 32 hex chars per slot
    mssql_query("update character set inventory=0x$new_items where name='$char'");
    WebLog($_SESSION['username'], 'EditorAddItem', 'Added item ' . $i_info['name'] . ' [character] ' . $char, $newitem);

    return equipt($char);
}

?>