<?php

/**
 * Generate a unique item serial (8 hex chars)
 * Uses timestamp + random to ensure uniqueness without database dependency
 * 
 * @return string 8-character hex string (e.g., "a1b2c3d4")
 */
function generateItemSerial()
{
    // Use microtime + random for uniqueness
    // Lower 4 bytes: timestamp (last 4 bytes of current time)
    // Upper 4 bytes: random
    $timestamp = time();
    $random = mt_rand(0, 0xFFFF);
    
    // Combine: use lower 16 bits of timestamp + random for 32-bit value
    $serialInt = (($timestamp & 0xFFFF) << 16) | ($random & 0xFFFF);
    
    // Ensure it's not zero (though 00000000 is valid, we prefer non-zero)
    if ($serialInt == 0) {
        $serialInt = 1;
    }
    
    return sprintf("%08x", $serialInt);
}

function decodeItemHex($itemHex)
{
    global $blackmu;

    // Support both 20 hex (old format) and 32 hex (new format with padding) items
    $itemHexLength = strlen($itemHex);
    
    // Extract first 20 hex chars as the actual item data
    if ($itemHexLength >= 32) {
        // 32 hex format: extract first 20 hex chars (actual item data)
        $itemHex = substr($itemHex, 0, 20);
    } elseif ($itemHexLength != 20) {
        // Not a valid item size
        return false;
    }

    // Check if item is empty (all F's)
    if (preg_match('/^[fF]{20}$/i', $itemHex)) {
        return false;
    }
    
    // Check if valid hex
    if (!preg_match('/^[a-fA-F0-9]+$/i', $itemHex)) {
        return false;
    }

    // Get the hex contents from 20 hex format:
    // AA (2) - Item ID
    // BB (2) - Level/Option/Skill/Luck
    // CC (2) - Durability
    // DDEEFFGG (8) - Serial
    // HH (2) - Excellent/Option
    // MMMM (4) - Ancient/NotDecoded
    $id = hexdec(substr($itemHex, 0, 2));    // Item ID
    $iop = hexdec(substr($itemHex, 2, 2));    // Item Level/Skill/Option Data
    $itemdur = hexdec(substr($itemHex, 4, 2));    // Item Durability
    $itemSerial = substr($itemHex, 6, 8);        // Item SKey
    $ioo = hexdec(substr($itemHex, 14, 2));    // Item Excellent Info/ Option

    if ($blackmu['items']['ancient']) {
        $ancientType = hexdec(substr($itemHex, 16, 2));     // Ancient data
    } else {
        $ancientType = 0;
    }

    // $itemtype = hexdec(substr($itemHex, 18, 1)); 	// Item Type
    // $mix = hexdec(substr($itemHex, 19, 2)); 	// 380 Mixed Item Option
    // $harmonyLevel = hexdec(substr($itemHex, 21, 1)); 	// Harmony Level
    $notDecoded = substr($itemHex, 16, 4);    // Not decoded (Ancient + partial type)
    // $notDecoded = substr($itemHex, 22, 10); 	// Not decoded


    //old items algorithm
    if ($ioo >= 128) {
        $ioo -= 128;
        $itemtype = floor($id / 32) + 8;
    } else {
        $itemtype = floor($id / 32);
    }

    $id = $id % 32;
    //old items algorithm

    // The ancient types with no set options
    if ($ancientType > 0 && $ancientType <= 5) {
        $ancientType = 1;
    }

    if ($ancientType > 5) {
        $ancientType = 2;
    }

    // Item Skill Check
    if ($iop < 128) {
        $skill = 0;
    } else {
        $skill = 1;
        $iop = $iop - 128;
    }

    // Item Level Check
    $itemlevel = floor($iop / 8);
    $iop = $iop - $itemlevel * 8;

    // Luck Check
    if ($iop < 4) {
        $luck = 0;
    } else {
        $luck = 1;
        $iop -= 4;
    }

    // Excellent option check
    $ops = 0;
    if ($ioo >= 64) {
        $iop += 4;
        $ioo -= 64;
    }

    if ($ioo < 32) {
        $iopx6 = 0;
    } else {
        $iopx6 = 1;
        $ioo -= 32;
        $ops += 1;
    }

    if ($ioo < 16) {
        $iopx5 = 0;
    } else {
        $iopx5 = 1;
        $ioo -= 16;
        $ops += 1;
    }

    if ($ioo < 8) {
        $iopx4 = 0;
    } else {
        $iopx4 = 1;
        $ioo -= 8;
        $ops += 1;
    }

    if ($ioo < 4) {
        $iopx3 = 0;
    } else {
        $iopx3 = 1;
        $ioo -= 4;
        $ops += 1;
    }

    if ($ioo < 2) {
        $iopx2 = 0;
    } else {
        $iopx2 = 1;
        $ioo -= 2;
        $ops += 1;
    }

    if ($ioo < 1) {
        $iopx1 = 0;
    } else {
        $iopx1 = 1;
        $ioo -= 1;
        $ops += 1;
    }

    // Initialize variables for 32-byte item support (not yet decoded from extended format)
    $mix = 0;
    $mixedOption = 0;
    $harmonyType = 0;
    $harmonyLevel = 0;
    
    // TODO: Decode mix/harmony data from extended 32-byte format if needed
    // For now, these remain at default values as the 32-byte format is being phased in

    $query = mssql_query("SELECT uid, x, y FROM [AllItems] WHERE [id]='" . $id . "' AND [type]='" . $itemtype . "' AND [stickLevel]='" . $itemlevel . "'");

    if (mssql_num_rows($query) < 1) {
        $query = mssql_query("SELECT uid, x, y FROM [AllItems] WHERE [id]='" . $id . "' AND [type]='" . $itemtype . "'");
    }

    $itemDetails = mssql_fetch_array($query);

    return array(
        'uid' => $itemDetails['uid'],
        'id' => $id,
        'type' => $itemtype,
        'x' => $itemDetails['x'],
        'y' => $itemDetails['y'],
        'level' => $itemlevel,
        'skill' => $skill,
        'luck' => $luck,
        'op1' => $iopx1,
        'op2' => $iopx2,
        'op3' => $iopx3,
        'op4' => $iopx4,
        'op5' => $iopx5,
        'op6' => $iopx6,
        'durability' => $itemdur,
        'serial' => $itemSerial,
        'option' => $iop,
        'ops' => $ops,
        'ancientType' => $ancientType,
        'mixedOption' => $mixedOption,
        'harmonyType' => $harmonyType,
        'harmonyLevel' => $harmonyLevel,
        'notDecoded' => $notDecoded
    );
}

function getItemMixedOptions($itemType)
{
    $mixedOptions = array(
        0 => array('Additional damage +200', 'Attack success rate increase +10'),
        2 => array('Additional damage +200', 'Attack success rate increase +10'),
        4 => array('Additional damage +200', 'Attack success rate increase +10'),
        5 => array('Additional damage +200', 'Attack success rate increase +10'),
        7 => array('SD recovery rate increase +20', 'Defence success rate increase +10'),
        8 => array('SD auto recovery', 'Defence success rate increase +10'),
        9 => array('Defensive skill +200', 'Defence success rate increase +10'),
        10 => array('Max. HP increase +200', 'Defence success rate increase +10'),
        11 => array('Max. SD increase +700', 'Defence success rate increase +10'),
    );

    return $mixedOptions[$itemType];
}

function getItemHarmonyOption($itemType, $harmonyType)
{
    $harmonyOptions = array(
        'weapon' => array(
            1 => 'Min Attack Power Increase',
            2 => 'Max Attack Power Decrease',
            3 => 'Need Strength Decrease',
            4 => 'Need Agility Decrease',
            5 => 'Attack (Min,Max) Increase',
            6 => 'Critical Damage Increase',
            7 => 'Skill Power Increase',
            8 => 'Attack Rate Increase',
            9 => 'SD Rate Increase',
            10 => 'SD Ignore Rate Increase'
        ),
        'staff' => array(
            1 => 'Macig Power Increase',
            2 => 'Need Strength Decrease',
            3 => 'Need Agility Decrease',
            4 => 'Skill Power Increase',
            5 => 'Critical Damage Increase',
            6 => 'SD Rate Increase',
            7 => 'Attack Rate Increase',
            8 => 'SD Ignore Rate Increase'
        ),
        'other' => array(
            1 => 'Def Power Increase',
            2 => 'Max AG Increase',
            3 => 'Max HP Increase',
            4 => 'HP Auto Rate Increase',
            5 => 'MP Auto Rate Increase',
            6 => 'Def Success Rate Increase',
            7 => 'Damage Rate Increase',
            8 => 'SD Rate Increase'
        )
    );

    if ($itemType >= 0 && $itemType < 5) {
        $itemGroup = 'weapon';
    } else {
        if ($itemType == 5) {
            $itemGroup = 'staff';
        } else {
            if ($itemType > 5) {
                $itemGroup = 'other';
            }
        }
    }

    return isset($harmonyOptions[$itemGroup][$harmonyType]) ? $harmonyOptions[$itemGroup][$harmonyType] : false;
}

function getItemOptions($excellentType, $optionType = 0, $itemLevel = 0, $itemOption = 0)
{
    $options = array(
        0 => array(
            'op1' => 'Increase Mana after Monster +Mana/8',
            'op2' => 'Increase Life after Monster +Life/8',
            'op3' => 'Increase Attacking(Wizardry) speed +7',
            'op4' => 'Increase Damage +2%',
            'op5' => 'Increase Damage +level/20',
            'op6' => 'Excellent Damage rate +10%',
            'additional' => 'Additional Damage',
            'hasSkill' => true,
            'hasTitleExcellent' => true
        ),
        1 => array(
            'op1' => 'Increase Zen After monster +40%',
            'op2' => 'Defense success rate +10%',
            'op3' => 'Reflect Damage +5%',
            'op4' => 'Damage Decrease +4%',
            'op5' => 'Increase Max Mana +4%',
            'op6' => 'Increase Max HP +4%',
            'additional' => 'Additional Defense',
            'hasSkill' => false,
            'hasTitleExcellent' => true
        ),
        2 => array(
            'op1' => 'HP +' . (50 + $itemLevel * 5) . ' increased',
            'op2' => 'MP +' . (50 + $itemLevel * 5) . ' increased',
            'op3' => 'Ignore opponent&#39;s defensive power by 3%',
            'op4' => 'Max AG +50 increased',
            'op5' => 'Increase Attacking(Wizardry) speed +7',
            'op6' => null,
            'additional' => 'Additional Damage',
            'hasSkill' => false,
            'hasTitleExcellent' => false
        ),
        3 => array(
            'op1' => 'Ignore opponent&#39;s defensive power by 5%',
            'op2' => 'Enemy attack power it returns with 5% probabilities',
            'op3' => 'With 5% probabilities life complete recovery',
            'op4' => 'It rolls up with but 5% probabilities complete recovery',
            'op5' => null,
            'op6' => null,
            'additional' => 'Additional Damage',
            'hasSkill' => false,
            'hasTitleExcellent' => false
        )
    );

    $itemOptions = $options[$excellentType];

    if ($itemOption > 0) {
        if ($optionType == 1) {
            $itemOptions['additional'] = 'Automatic HP Recovery rate +' . $itemOption . '%';
        } else {
            if ($optionType == 2) {
                $itemOptions['additional'] = 'Additional Defense rate +' . $itemOption * 5;
            } else {
                $itemOptions['additional'] = $itemOptions['additional'] . ' +' . $itemOption * 4;
            }
        }
    } else {
        $itemOptions['additional'] = null;
    }

    return $itemOptions;
}

function getAncientName($itemId, $itemType, $ancientType)
{
    $ancientData = mssql_fetch_array(mssql_query("SELECT sets.name FROM AllItems_AncientItems item JOIN AllItems_AncientSets sets ON item.setId = sets.id WHERE item.id = '" . $itemId . "' AND item.type = '" . $itemType . "' AND item.ancientType = '" . $ancientType . "'"));
    return $ancientData['name'];
}

/**
 * Get equippable classes for an item based on class field and item type
 * Returns array of class names that can equip the item
 * 
 * Class 0 = Default classes based on item type:
 *   - Swords/Axes/Maces/Spears (Type 0-3) → DK + BK + DW + SM
 *   - Bows (Type 4) → Elf + ME
 *   - Staffs (Type 5) → DW + SM
 *   - Shields/Armor (Type 6-11) → DK + BK + DW + SM + Elf + ME
 *   - Wings/Misc (Type 12-15) → All classes
 * 
 * Other values use bitmask:
 *   Bit 0 (1) = DW + SM
 *   Bit 4 (16) = DK + BK
 *   Bit 5 (32) = Elf + ME
 *   Bit 6 (64) = Magic Gladiator
 */
function getEquippableClasses($itemClass, $itemType = null)
{
    // If no class data, return empty array
    if ($itemClass === null || $itemClass === '') {
        return array();
    }
    
    $equippableClasses = array();
    $itemClass = (int) $itemClass;
    
    // Special handling for class 0 - depends on item type
    if ($itemClass === 0 && $itemType !== null) {
        $itemType = (int) $itemType;
        
        // Swords, Axes, Maces, Spears (Type 0-3)
        if ($itemType >= 0 && $itemType <= 3) {
            return array("Dark Knight", "Blade Knight", "Dark Wizard", "Soul Master");
        }
        // Bows (Type 4)
        elseif ($itemType == 4) {
            return array("Elf", "Muse Elf");
        }
        // Staffs (Type 5)
        elseif ($itemType == 5) {
            return array("Dark Wizard", "Soul Master");
        }
        // Shields (Type 6)
        elseif ($itemType == 6) {
            return array("Dark Knight", "Blade Knight", "Dark Wizard", "Soul Master", "Elf", "Muse Elf");
        }
        // Armor pieces (Helm, Armor, Pants, Gloves, Boots - Type 7-11)
        elseif ($itemType >= 7 && $itemType <= 11) {
            return array("Dark Knight", "Blade Knight", "Dark Wizard", "Soul Master", "Elf", "Muse Elf");
        }
        // Wings, Misc items (Type 12-15) - all classes
        elseif ($itemType >= 12 && $itemType <= 15) {
            return array("Dark Knight", "Blade Knight", "Dark Wizard", "Soul Master", "Elf", "Muse Elf", "Magic Gladiator");
        }
        
        // Unknown type - return empty
        return array();
    }
    
    // If not class 0, use bitmask logic
    // Check each bit to see which classes can equip this item
    
    // Bit 0 (value 1) = Dark Wizard/Soul Master family
    if ($itemClass & 1) {
        $equippableClasses[] = "Dark Wizard";
        $equippableClasses[] = "Soul Master";
    }
    
    // Bit 4 (value 16) = Dark Knight/Blade Knight family
    if ($itemClass & 16) {
        $equippableClasses[] = "Dark Knight";
        $equippableClasses[] = "Blade Knight";
    }
    
    // Bit 5 (value 32) = Elf/Muse Elf family
    if ($itemClass & 32) {
        $equippableClasses[] = "Elf";
        $equippableClasses[] = "Muse Elf";
    }
    
    // Bit 6 (value 64) = Magic Gladiator
    if ($itemClass & 64) {
        $equippableClasses[] = "Magic Gladiator";
    }
    
    // Remove duplicates and return
    return array_unique($equippableClasses);
}

/**
 * Get item name color class based on quality
 */
function getItemNameColorClass($qualityClass)
{
    // Map quality class to color class for item names
    $colorMap = array(
        'item-quality-godlike' => 'item-name-gold',      // Gold for godlike
        'item-quality-prestige' => 'item-name-purple',   // Purple for prestige
        'item-quality-high-level' => 'item-name-red',    // Red for high level
        'item-quality-ancient' => 'item-name-blue',      // Blue for ancient
        'item-quality-excellent' => 'item-name-green',   // Green for excellent
        'item-quality-normal' => 'item-name-gray'        // Gray for normal
    );
    
    return isset($colorMap[$qualityClass]) ? $colorMap[$qualityClass] : 'item-name-gray';
}

function itemInfo($itemHex)
{
    $decodedItem = decodeItemHex($itemHex);

    if (!$decodedItem) {
        return false;
    }

    $query = mssql_query("SELECT * FROM [AllItems] WHERE [id]='" . $decodedItem["id"] . "' AND [type]='" . $decodedItem["type"] . "' AND [stickLevel]='" . $decodedItem["level"] . "'");
    if (mssql_num_rows($query) < 1) {
        $query = mssql_query("SELECT * FROM [AllItems] WHERE [id]='" . $decodedItem["id"] . "' AND [type]='" . $decodedItem["type"] . "'");
        $hasLevel = true;
    } else {
        $hasLevel = false;
    }

    $itemDetails = mssql_fetch_array($query);

    // Case that item is not found -> stop the proccess
    if (!$itemDetails) {
        return false;
    }

    //Wings have option type such as Additional DMG and Automatic HP Recovery
    if ($itemDetails['ex_type'] == 2) {
        //Properly decode option type of Wings of Spirits
        if ($itemDetails['id'] == 3 && $itemDetails['type'] == 12) {
            $optionType = $decodedItem['op6'];
        } else {
            $optionType = $decodedItem['op6'] ? 0 : 1;
        }
    } else {
        $optionType = $itemDetails['optionType'];
    }

    $itemOptions = getItemOptions($itemDetails['ex_type'], $optionType, $decodedItem["level"], $decodedItem["option"]);

    $itemSpecialType = 0; // 0 means normal item
    $itemSkill = null;
    $itemIncreaseSpeed = null;
    $ancientOption = null;

    // Get item quality class using getItemQualityClass function
    $qualityClass = getItemQualityClass($itemDetails, $decodedItem, $itemOptions);
    $nameColorClass = getItemNameColorClass($qualityClass);

    // Fenrir
    if ($itemDetails['type'] == 13 && $itemDetails['id'] == 37) {
        $itemSkill = "Plasma storm skill (Mana:50)";
        $itemIncreaseSpeed = "Increase speed";

        if ($decodedItem["op3"]) {
            $itemDetails['name'] .= " +Illusions";
        } elseif ($decodedItem["op1"]) {
            $itemDetails['name'] .= " +Destroy";
            $itemOptions['additional'] = "Increase final damage 10%";
        } elseif ($decodedItem["op2"]) {
            $itemDetails['name'] .= " +Protect";
            $itemOptions['additional'] = "Absorb final damage 10%";
        }
    } else {
        if ($decodedItem['ancientType'] > 0) {
            $ancientOption = 'Ancient: +' . ($decodedItem['ancientType'] * 5) . ' stamina';
            $itemSpecialType = 2; // 2 means ancient item

            $ancientName = getAncientName($decodedItem['id'], $decodedItem['type'], $decodedItem['ancientType']);
            $itemDetails['name'] = ($ancientName ? $ancientName . ' ' : '') . $itemDetails['name'];
        } elseif ($itemOptions['hasTitleExcellent'] && $decodedItem['ops'] > 0) {
            $itemSpecialType = 1; // 1 means excellent item
            $itemDetails['name'] = 'Excellent ' . $itemDetails['name'];
        }

        // Check if item has skill and item type supports skill
        if ($decodedItem["skill"] && $itemOptions['hasSkill'] && isset($itemDetails['skill']) && $itemDetails['skill'] >= 1) {
            $itemSkill = 'This weapon has a special skill';
        }
    }

    if (!$hasLevel) {
        $itemLevel = 0;
    } else {
        $itemLevel = $decodedItem["level"];
    }

    // Get equippable classes (pass item type for class 0 logic)
    $equippableClasses = array();
    if (isset($itemDetails['class']) && $itemDetails['class'] !== null && $itemDetails['class'] !== '') {
        $equippableClasses = getEquippableClasses($itemDetails['class'], $decodedItem['type']);
    }
    
    // Don't add "All Classes" fallback - only show section if we have actual class data

    // Build popup with new structure matching the dark theme style
    $popupData = '<div class="item-popup-container">';

    // Item Name (colored based on quality)
    $popupData .= '<div class="item-popup-name ' . $nameColorClass . '">';
    $popupData .= htmlspecialchars($itemDetails['name']) . ($itemLevel > 0 ? ' +' . $itemLevel : '');
    $popupData .= '</div>';

    // Build categories with titles and center text
    $popupData .= '<div class="item-popup-content">';


    // Equippable Classes (in red, if available)
    if (!empty($equippableClasses)) {
        $popupData .= '<div class="item-popup-category">';
        $popupData .= '<div class="item-popup-category-title">Equippable Classes</div>';
        foreach ($equippableClasses as $class) {
            $popupData .= '<div class="item-popup-category-item text-center">' . htmlspecialchars($class) . '</div>';
        }
        $popupData .= '</div>';
    }

    // Check if item has excellent options or ancient options
    $hasExcellentOptions = false;
    $excellentOptionsList = array();
    for ($i = 1; $i <= 6; $i++) {
        if ($decodedItem['op' . $i] && $itemOptions['op' . $i]) {
            $hasExcellentOptions = true;
            $excellentOptionsList[] = $itemOptions['op' . $i];
        }
    }

    // Collect stats for each category
    $specialSkillsList = array();
    $luckStats = array();
    $additionalStats = array();
    $mixedOptionsList = array();
    $harmonyOptionsList = array();

    // Special Skills (show if item has actual skill OR has excellent/ancient options)
    if ($itemSkill) {
        // Item has actual skill
        $specialSkillsList[] = $itemSkill;
    } elseif ($hasExcellentOptions || $ancientOption) {
        // Show intro if there are excellent/ancient options (as shown in the reference image)
        $specialSkillsList[] = 'This weapon has a special skill';
    }

    // Luck (only if item has luck AND item type supports luck)
    if ($decodedItem["luck"] && isset($itemDetails['luck']) && $itemDetails['luck'] >= 1) {
        $luckStats[] = 'Luck (success rate of jewel of soul +25%)';
        $luckStats[] = 'Luck (critical damage rate +5%)';
    }

    // Additional (only if item has option value > 0 and additional text is set)
    if (isset($itemOptions['additional']) && $itemOptions['additional'] !== null && $itemOptions['additional'] !== '' && $decodedItem["option"] > 0) {
        // Also check if item type supports options (hasOption field)
        if (!isset($itemDetails['hasOption']) || $itemDetails['hasOption'] == 1) {
            $additionalStats[] = $itemOptions['additional'];
        }
    }

    // Increase Speed (only for Fenrir or items that have it)
    if ($itemIncreaseSpeed) {
        $additionalStats[] = $itemIncreaseSpeed;
    }

    // 380 Lvl Mixed Options
    if ($decodedItem["mixedOption"] && isset($decodedItem["type"])) {
        $mixedOptions = getItemMixedOptions($decodedItem["type"]);
        if ($mixedOptions && is_array($mixedOptions)) {
            $mixedOptionsList = $mixedOptions;
        }
    }

    // Harmony Options
    if ($decodedItem["harmonyType"] > 0 && isset($decodedItem["type"])) {
        $harmonyOption = getItemHarmonyOption($decodedItem["type"], $decodedItem["harmonyType"]);
        if ($harmonyOption) {
            $harmonyOptionsList[] = $harmonyOption;
        }
    }

    
    // Special Skills Category
    if (!empty($specialSkillsList)) {
        $popupData .= '<div class="item-popup-category">';
        $popupData .= '<div class="item-popup-category-title">Special Skills</div>';
        foreach ($specialSkillsList as $skill) {
            $popupData .= '<div class="item-popup-category-item">' . htmlspecialchars($skill) . '</div>';
        }
        $popupData .= '</div>';
    }

    // Excellent Options Category (in blue)
    if ($hasExcellentOptions && !empty($excellentOptionsList)) {
        $popupData .= '<div class="item-popup-category">';
        $popupData .= '<div class="item-popup-category-title excellent-title">Excellent Options</div>';
        foreach ($excellentOptionsList as $option) {
            $popupData .= '<div class="item-popup-excellent-option">' . htmlspecialchars($option) . '</div>';
        }
        $popupData .= '</div>';
    }

    // Ancient Option Category (in blue)
    if ($ancientOption) {
        $popupData .= '<div class="item-popup-category">';
        $popupData .= '<div class="item-popup-category-title excellent-title">Ancient Options</div>';
        $popupData .= '<div class="item-popup-excellent-option">' . htmlspecialchars($ancientOption) . '</div>';
        $popupData .= '</div>';
    }

    // Luck Category
    if (!empty($luckStats)) {
        $popupData .= '<div class="item-popup-category">';
        $popupData .= '<div class="item-popup-category-title">Luck</div>';
        foreach ($luckStats as $luck) {
            $popupData .= '<div class="item-popup-category-item">' . htmlspecialchars($luck) . '</div>';
        }
        $popupData .= '</div>';
    }

    // Additional Stats Category
    if (!empty($additionalStats)) {
        $popupData .= '<div class="item-popup-category">';
        $popupData .= '<div class="item-popup-category-title">Additional</div>';
        foreach ($additionalStats as $stat) {
            $popupData .= '<div class="item-popup-category-item">' . htmlspecialchars($stat) . '</div>';
        }
        $popupData .= '</div>';
    }

    // Mixed Options Category (380 Lvl)
    if (!empty($mixedOptionsList)) {
        $popupData .= '<div class="item-popup-category">';
        $popupData .= '<div class="item-popup-category-title">Mixed Options</div>';
        foreach ($mixedOptionsList as $mixed) {
            $popupData .= '<div class="item-popup-category-item">' . htmlspecialchars($mixed) . '</div>';
        }
        $popupData .= '</div>';
    }

    // Harmony Options Category
    if (!empty($harmonyOptionsList)) {
        $popupData .= '<div class="item-popup-category">';
        $popupData .= '<div class="item-popup-category-title">Harmony</div>';
        foreach ($harmonyOptionsList as $harmony) {
            $popupData .= '<div class="item-popup-category-item">' . htmlspecialchars($harmony) . '</div>';
        }
        $popupData .= '</div>';
    }

    // Durability (if available)
    if (isset($decodedItem['durability']) && $decodedItem['durability'] > 0) {
        $popupData .= '<div class="item-popup-category">';
        $popupData .= '<div class="item-popup-category-title">Durability</div>';
        $popupData .= '<div class="item-popup-category-item">' . $decodedItem['durability'] . '</div>';
        $popupData .= '</div>';
    }

    $popupData .= '</div></div>';

    $itemWidth = $itemDetails['X'] * 32;
    $itemHeight = $itemDetails['Y'] * 32;

    $itemImage = getItemImage($itemDetails, $itemSpecialType, $decodedItem["level"]);

    $itemInfo = '<div class="item-info" data-popup=\'' . json_encode(array('data' => $popupData)) . '\' 
	style="background-image:url(\'' . $itemImage . '\'); width: ' . $itemWidth . 'px; height: ' . $itemHeight . 'px"></div>';

    return array(
        'item' => $itemInfo,
        'width' => $itemWidth,
        'height' => $itemHeight,
        'equippableClasses' => $equippableClasses
    );
}


function getItemImage($itemDetails, $itemSpecialType = 0, $lvl = 0)
{
    $id = $itemDetails['id'];
    $type = $itemDetails['type'];
    $lvl = $lvl ?: $itemDetails['stickLevel'];
    $serverDir = realpath(IMAGES_PATH . '/items/') . '/';
    $webDir = 'assets/images/items/';

    switch ($itemSpecialType) {
        case 1:    // Excellent item
            $tnpl = '10';
            $subFolder = 'EXE/';
            break;
        case 2:    // Ancient item
            $tnpl = '01';
            $subFolder = 'ANC/';
            break;
        default: // Normal Item
            $tnpl = '00';
            $subFolder = '';
    }

    $itype = $type * 16;

    if ($id > 31) {
        $nxt = "F9";
        $id -= 32;
    } else {
        $nxt = "00";
    }

    if ($itype < 128) {
        $tipaj = "00";
        $id += $itype;
    } else {
        $tipaj = "80";
        $itype -= 128;
        $id += $itype;
    }

    $itype += $id;
    $itype = sprintf("%02X", $itype, 00);

    if ($itemDetails['image']) {
        if (file_exists($serverDir . $subFolder . $itemDetails['image'] . '.gif')) {
            $image = $webDir . $subFolder . $itemDetails['image'] . '.gif';
        } else {
            $image = $webDir . $itemDetails['image'] . '.gif';
        }
    } else {
        $imageBase = $itype . $tipaj . $nxt;

        if (file_exists($serverDir . $subFolder . $tnpl . $imageBase . '.gif')) {
            $image = $webDir . $subFolder . $tnpl . $imageBase . '.gif';
        } else {
            $image = $webDir . '00' . $imageBase . '.gif';
        }

        $i = $lvl + 1;
        while ($i > 0) {
            $i -= 1;
            $il = sprintf("%02X", $i, 00);

            if (file_exists($serverDir . $subFolder . $tnpl . $imageBase . $il . '.gif')) {
                $image = $webDir . $subFolder . $tnpl . $imageBase . $il . '.gif';
                break;
            }
        }
    }

    return $image;
}

function generateItemHex(
    $type,
    $id,
    $durability = 255,
    $level = 0,
    $option = 0,
    $skill = 0,
    $luck = 0,
    $ex1 = 0,
    $ex2 = 0,
    $ex3 = 0,
    $ex4 = 0,
    $ex5 = 0,
    $ex6 = 0,
    $ancientType = 0,
    $mixedOption = 0,
    $harmonyType = 0,
    $harmonyLevel = 0,
    $serial = false,
    $notDecoded = '0000'
) {
    $itemDetails = getItemDetails($type, $id);

    $BB = 0;
    $HH = 0;
    $KK = 0;

    if ($level > 0) {
        $BB += $level * 8;
    }

    if ($option > 0 && $option <= 7) {
        if ($option >= 4) {
            $BB += $option - 4;
            $HH += 64;
        } else {
            $BB += $option;
        }
    }

    if ($skill && $itemDetails['skill']) {
        $BB += 128;
    }

    if ($luck && $itemDetails['luck']) {
        $BB += 4;
    }

    if ($BB < 0) {
        $BB = 0;
    }

    if ($ex1) {
        $HH += 1;
    }

    if ($ex2) {
        $HH += 2;
    }

    if ($ex3) {
        $HH += 4;
    }

    if ($ex4) {
        $HH += 8;
    }

    if ($ex5) {
        $HH += 16;
    }

    if ($ex6) {
        $HH += 32;
    }

    if ($mixedOption) {
        $KK += 128;
    }

    if ($harmonyType) {
        $KK += $harmonyType;
    }

    // Calculate AA field: match game server decoding logic
    // Decoder: if HH bit 7 set -> type = floor(id/32) + 8, else type = floor(id/32)
    // So: type >= 8: set HH bit 7, use (type-8)*32+id
    //     type < 8: don't set HH bit 7, use type*32+id
    if ($type >= 8) {
        $HH += 128; // Set bit 7 for types >= 8
        $id = ($type - 8) * 32 + $id;
    } else {
        // Don't set HH bit 7 for types < 8
        $id = $type * 32 + $id;
    }

    $AA = sprintf("%02x", $id, 00);
    $BB = sprintf("%02x", $BB, 00);
    $CC = sprintf("%02x", $durability, 00);
    $HH = sprintf("%02x", $HH, 00);
    // $II            = sprintf("%02X", $ancientType * 2, 00);
    // $J			= sprintf("%01X", $type, 00);
    // $KK			= sprintf("%02X", $KK, 00);
    // $L			= sprintf("%01X", $harmonyLevel, 00);
    // $MMMMMMMMMM	= sprintf("%10s", $notDecoded, 0000000000);

    // Build MMMM field (4 hex chars) - Ancient/NotDecoded field
    // Game server reads first 20 hex as: AA BB CC DDEE HH MMMM
    // Correct item shows 4C00 for type 9: 4C hex = 76 decimal
    // Formula: item_type * 4 + (item_type >= 8 ? 40 : 0)
    // Type 9: 9*4+40 = 36+40 = 76 = 0x4C ✓
    if ($ancientType == 1) {
        $MMMM = '0500';
    } else if ($ancientType == 2) {
        $MMMM = '0C00';
    } else {
        // For non-ancient items, encode item type in first byte
        // Correct item shows 4C00 for type 9: 4C hex = 76 decimal
        // Formula: item_type * 4 + (item_type >= 8 ? 40 : 0)
        // Type 9: 9*4+40 = 36+40 = 76 = 0x4C ✓
        if ($type >= 8) {
            $mmmm_byte = ($type * 4) + 40;
        } else {
            $mmmm_byte = $type * 4;
        }
        // Format as 2 hex chars + '00' (4 hex chars total) - lowercase for MU Server
        $MMMM = str_pad(dechex($mmmm_byte), 2, '0', STR_PAD_LEFT) . '00';
    }

    // Serial field: use provided serial or default to 00000000 (all zeros)
    if ($serial !== false && $serial !== null) {
        // If serial is provided as hex string, use it directly (lowercase)
        if (is_string($serial)) {
            $DDEE = strtolower(str_pad($serial, 8, '0', STR_PAD_LEFT));
        } else {
            // If serial is provided as integer, convert to 8-char hex (lowercase)
            $DDEE = sprintf("%08x", $serial);
        }
    } else {
        // Default: game server uses 00000000 (all zeros)
        $DDEE = '00000000';
    }

    // Build first 20 hex chars (game server format): AA BB CC DDEE HH MMMM
    $itemHex20 = strtolower($AA . $BB . $CC . $DDEE . $HH . $MMMM); // 20 hex chars (10 bytes) - lowercase
    
    // Pad to 32 hex chars (16 bytes) for warehouse slot format - use 0's not F's
    $itemHex32 = str_pad($itemHex20, 32, '0', STR_PAD_RIGHT);
    
    return $itemHex32;
}

function setVaultHex($acc, $vaultHex)
{
    // CRITICAL: Must increment DbVersion to force MU Server to reload warehouse from database
    // Without this, the server will use cached warehouse data and ignore database changes
    // CRITICAL: Use CONVERT(varbinary(max), 0x...) for proper binary format that MU Server can read
    $acc = secure($acc);
    mssql_query("UPDATE warehouse SET Items = CONVERT(varbinary(max), 0x" . $vaultHex . "), DbVersion = DbVersion + 1 WHERE AccountID = '" . $acc . "'");
}

function getVaultHex($acc, $slot = null)
{
    $acc = secure($acc);

    // Try case-insensitive column name - on Linux, column names might be case-sensitive
    $query = mssql_query("SELECT [Items] FROM [warehouse] WHERE [AccountID]='" . $acc . "'");
    if (!$query) {
        // Try lowercase if first query fails
        $query = mssql_query("SELECT [items] FROM [warehouse] WHERE [AccountID]='" . $acc . "'");
    }
    
    $row = mssql_fetch_row($query);
    
    // Handle null/empty result - might happen on Linux with PDO_DBLIB
    if ($row && isset($row[0]) && $row[0] !== null) {
        $vaultHex = bin2hex($row[0]);
    } else {
        $vaultHex = '';
    }

    // Warehouse: 1920 bytes = 120 slots * 16 bytes (32 hex) = 3840 hex chars
    if (strlen($vaultHex) != 3840) {
        if (mssql_num_rows(mssql_query("SELECT AccountID FROM warehouse WHERE AccountID='" . $acc . "'")) <= 0) {
            // Create empty warehouse with proper CONVERT syntax
            $emptyWarehouse = str_repeat('ffffffffffffffffffffffffffffffff', 120);
            mssql_query("INSERT INTO warehouse (AccountID, Items, DbVersion) VALUES ('" . $acc . "', CONVERT(varbinary(max), 0x" . $emptyWarehouse . "), 1)");
        }

        // 120 slots * 32 hex chars per slot = 3840 hex chars (lowercase as MU Server expects)
        $vaultHex = str_repeat('ffffffffffffffffffffffffffffffff', 120); // 32 hex f's = empty slot
        setVaultHex($acc, $vaultHex);
    }

    if ($slot !== null && $slot >= 0 && $slot <= 120) {
        return substr($vaultHex, $slot * 32, 32); // 32 hex chars per slot
    }

    return $vaultHex;
}

function getFullSlots($acc)
{
    $vaultHex = getVaultHex($acc);
    $fullSlots = array();

    // Warehouse: 120 slots * 32 hex (16 bytes) per slot
    for ($slot = 1; $slot <= 120; $slot++) {
        $itemHex = substr($vaultHex, ($slot - 1) * 32, 32); // 32 hex chars per slot
        $decodedItem = decodeItemHex($itemHex);

        if (!$decodedItem) {
            continue;
        }

        for ($i = 0; $i < $decodedItem['x']; $i++) {
            $fullSlots[] = $slot + $i;

            for ($k = 1; $k < $decodedItem['y']; $k++) {
                $fullSlots[] = $slot + $i + $k * 8;
            }
        }
    }
    return $fullSlots;
}

function getItemSuitableSlotBySize($acc, $itemWidth, $itemHeight)
{
    $fullSlots = getFullSlots($acc);
    $requiredSlots = $itemWidth * $itemHeight;

    // Warehouse: 120 slots
    for ($slot = 1; $slot <= 120; $slot++) {
        $freeSlots = 0;

        for ($i = 0; $i < $itemWidth; $i++) {
            $currentSlot = $slot + $i;
            $currentColumn = ($slot % 8 == 0 ? 8 : $slot % 8) + $i;
            $isTheSlotFull = in_array($currentSlot, $fullSlots);

            if ($isTheSlotFull || $currentColumn > 8) {
                break;
            }

            $freeSlots += 1;

            for ($k = 1; $k < $itemHeight; $k++) {
                $currentSlot = $slot + $i + $k * 8;
                $currentRow = ceil($slot / 8) + $k;
                $isTheSlotFull = in_array($currentSlot, $fullSlots);

                if ($isTheSlotFull || $currentRow > 15) {
                    break;
                }

                $freeSlots += 1;
            }
        }

        if ($freeSlots == $requiredSlots) {
            return $slot - 1;
        }
    }

    return false;
}

function getItemSuitableSlot($acc, $itemHex)
{
    $decodedItem = decodeItemHex($itemHex);
    return getItemSuitableSlotBySize($acc, $decodedItem['x'], $decodedItem['y']);
}

function insertItemHexToVault($acc, $itemHex, $suitableSlot = null)
{
    $vaultHex = getVaultHex($acc);

    if ($suitableSlot === null) {
        $suitableSlot = getItemSuitableSlot($acc, $itemHex);
    }

    if ($suitableSlot === false) {
        return false;
    }

    if ($itemHex === null) {
        $itemHex = 'ffffffffffffffffffffffffffffffff'; // 16 bytes = 32 hex chars (lowercase)
    }
    
    // Ensure item is 32 hex chars and lowercase as MU Server expects
    $itemHex = strtolower($itemHex);
    if (strlen($itemHex) == 20) {
        $itemHex = str_pad($itemHex, 32, '0', STR_PAD_RIGHT);
    } elseif (strlen($itemHex) != 32) {
        $itemHex = str_pad(substr($itemHex, 0, 32), 32, '0', STR_PAD_RIGHT);
    }

    $vaultHex = substr_replace($vaultHex, $itemHex, $suitableSlot * 32, 32); // 32 hex chars per slot
    setVaultHex($acc, $vaultHex);

    return $itemHex;
}

/**
 * Get item quality class based on item details and decoded item data
 * Returns CSS class name for quality-based border colors
 * Quality order (best to worst): Godlike, Prestige, Unique, High Level, Ancient, Excellent, Normal
 */
function getItemQualityClass($itemDetails, $decodedItem = null, $itemOptions = null)
{
    if (!$itemDetails) {
        return 'item-quality-normal';
    }
    
    // Get item options if not provided
    if ($itemOptions === null) {
        $optionType = isset($itemDetails['optionType']) ? $itemDetails['optionType'] : 0;
        $itemLevel = $decodedItem && isset($decodedItem["level"]) ? $decodedItem["level"] : 0;
        $itemOption = $decodedItem && isset($decodedItem["option"]) ? $decodedItem["option"] : 0;
        $itemOptions = getItemOptions($itemDetails['ex_type'], $optionType, $itemLevel, $itemOption);
    }
    
    $isExcellent = $itemOptions['hasTitleExcellent'] && $decodedItem && isset($decodedItem['ops']) && $decodedItem['ops'] > 0;
    $isAncient = $decodedItem && isset($decodedItem['ancientType']) && $decodedItem['ancientType'] > 0;
    $isPrestige = isset($itemDetails['prestigeItemEnabled']) && $itemDetails['prestigeItemEnabled'] == 1;
    $isUnique = isset($itemDetails['uniqueItemEnabled']) && $itemDetails['uniqueItemEnabled'] == 1;
    $isHighLevel = $decodedItem && isset($decodedItem["level"]) && $decodedItem["level"] > 6;
    
    // Check quality in order from best to worst:
    // 1. Godlike: Ancient + Excellent (Golden) - BEST
    if ($isAncient && $isExcellent) {
        return 'item-quality-godlike';
    }
    // 2. Prestige: Check database field (Purple)
    elseif ($isPrestige) {
        return 'item-quality-prestige';
    }
    // 3. Unique: Check database field (Green - same as Excellent since they're excellent items)
    elseif ($isUnique) {
        return 'item-quality-excellent'; // Unique items are excellent items, so use excellent color
    }
    // 4. High Level: level > 6 (Red)
    elseif ($isHighLevel) {
        return 'item-quality-high-level';
    }
    // 5. Ancient: ancientType > 0 (Blue)
    elseif ($isAncient) {
        return 'item-quality-ancient';
    }
    // 6. Excellent: has excellent options (Green)
    elseif ($isExcellent) {
        return 'item-quality-excellent';
    }
    // 7. Normal: everything else (Grey)
    else {
        return 'item-quality-normal';
    }
}

function getVaultContent($acc)
{
    $vaultHex = getVaultHex($acc);
    $processedSlots = array(); // Track which slots we've already rendered

    $content = '<div class="vault-grid">';

    // Warehouse: 120 slots (8 columns x 15 rows)
    for ($i = 0; $i < 120; $i++) {
        $column = ($i % 8) + 1; // 1-based column
        $row = floor($i / 8) + 1; // 1-based row
        
        // Skip if this slot was already processed as part of a multi-slot item
        if (in_array($i, $processedSlots)) {
            continue;
        }
        
        // Check if this slot contains an item
        $itemHex = substr($vaultHex, $i * 32, 32); // 32 hex chars per slot
        $decodedItem = decodeItemHex($itemHex);
        
        if ($decodedItem) {
            // Get item dimensions in slots (X = width in slots, Y = height in slots)
            $itemWidth = $decodedItem['x']; // Width in slots (1 or 2)
            $itemHeight = $decodedItem['y']; // Height in slots (1, 2, 3, or 4)
            
            // Mark all slots occupied by this item as processed
            for ($y = 0; $y < $itemHeight; $y++) {
                for ($x = 0; $x < $itemWidth; $x++) {
                    $slotIndex = $i + $x + ($y * 8);
                    if ($slotIndex < 120) {
                        $processedSlots[] = $slotIndex;
                    }
                }
            }
            
            // Get item display info
            $itemInfo = itemInfo($itemHex);
            
            if (!$itemInfo) {
                continue; // Skip if item info couldn't be retrieved
            }
            
            // Determine item quality for border color
            $query = mssql_query("SELECT * FROM [AllItems] WHERE [id]='" . $decodedItem["id"] . "' AND [type]='" . $decodedItem["type"] . "' AND [stickLevel]='" . $decodedItem["level"] . "'");
            if (mssql_num_rows($query) < 1) {
                $query = mssql_query("SELECT * FROM [AllItems] WHERE [id]='" . $decodedItem["id"] . "' AND [type]='" . $decodedItem["type"] . "'");
            }
            $itemDetails = mssql_fetch_array($query);
            $qualityClass = getItemQualityClass($itemDetails, $decodedItem);
            
            $content .= '<div class="vault-slot vault-slot-filled item-container ' . $qualityClass . '" draggable="true" 
                style="grid-column: ' . $column . ' / span ' . $itemWidth . '; 
                       grid-row: ' . $row . ' / span ' . $itemHeight . ';" 
                data-slot-id="' . $i . '" 
                data-item-width="' . $itemWidth . '" 
                data-item-height="' . $itemHeight . '">
				' . $itemInfo['item'] . '
				</div>';
        } else {
            // Empty slot
            $content .= '<div class="vault-slot vault-slot-empty" 
                style="grid-column: ' . $column . '; grid-row: ' . $row . ';" 
                data-slot-id="' . $i . '"></div>';
        }
    }

    $content .= '</div>';

    return $content;
}

function getItemDetailsByUid($uid)
{
    $query = mssql_query("SELECT * FROM [AllItems] WHERE [uid]='" . secure($uid) . "'");
    return mssql_fetch_array($query);
}

function getAncientItemDetailsByUid($uid)
{
    $query = mssql_query("SELECT ancItems.*, items.ex_type FROM [AllItems_AncientItems] as ancItems, [AllItems] as items 
    WHERE ancItems.type = items.type AND ancItems.id = items.id AND ancItems.[uid]='" . secure($uid) . "'");
    return mssql_fetch_array($query);
}


function getItemDetails($type, $id, $level = 0)
{
    $itemDetails = mssql_fetch_array(mssql_query("SELECT * FROM [AllItems] WHERE [type] = '$type' AND [id] = '$id' and [stickLevel] = '$level'"));

    if (!$itemDetails) {
        $itemDetails = mssql_fetch_array(mssql_query("SELECT * FROM [AllItems] WHERE [type] = '$type' AND [id] = '$id'"));
    }

    return $itemDetails;
}

function addItemToVault(
    $acc,
    $type,
    $id,
    $durability = 255,
    $level = 0,
    $option = 0,
    $skill = 0,
    $luck = 0,
    $ex1 = 0,
    $ex2 = 0,
    $ex3 = 0,
    $ex4 = 0,
    $ex5 = 0,
    $ex6 = 0,
    $ancientType = 0,
    $mixedOption = 0,
    $harmonyType = 0,
    $harmonyLevel = 0,
    $serial = false,
    $notDecoded = '0000'
) {
    $itemHex = generateItemHex(
        $type,
        $id,
        $durability,
        $level,
        $option,
        $skill,
        $luck,
        $ex1,
        $ex2,
        $ex3,
        $ex4,
        $ex5,
        $ex6,
        $ancientType,
        $mixedOption,
        $harmonyType,
        $harmonyLevel,
        $serial,
        $notDecoded
    );

    return insertItemHexToVault($acc, $itemHex);
}

function addItemToVaultWithSuccessRate(
    $successRate,
    $requiredItemWidth,
    $requiredItemHeight,
    $acc,
    $type,
    $id,
    $durability = 255,
    $level = 0,
    $option = 0,
    $skill = 0,
    $luck = 0,
    $ex1 = 0,
    $ex2 = 0,
    $ex3 = 0,
    $ex4 = 0,
    $ex5 = 0,
    $ex6 = 0,
    $ancientType = 0,
    $mixedOption = 0,
    $harmonyType = 0,
    $harmonyLevel = 0,
    $serial = false,
    $notDecoded = '0000'
) {
    $itemHex = generateItemHex(
        $type,
        $id,
        $durability,
        $level,
        $option,
        $skill,
        $luck,
        $ex1,
        $ex2,
        $ex3,
        $ex4,
        $ex5,
        $ex6,
        $ancientType,
        $mixedOption,
        $harmonyType,
        $harmonyLevel,
        $serial,
        $notDecoded
    );

    if ($requiredItemWidth > 0 && $requiredItemHeight > 0) {
        $suitableSlot = getItemSuitableSlotBySize($acc, $requiredItemWidth, $requiredItemHeight);
    } else {
        $suitableSlot = getItemSuitableSlot($acc, $itemHex);
    }

    if ($suitableSlot === false) {
        return ['success' => false, 'ERROR_CODE' => 'VAULT_FULL'];
    }

    if (random_int(1, 100) > $successRate) {
        return ['success' => false, 'ERROR_CODE' => 'NO_LUCK'];
    }

    if (insertItemHexToVault($acc, $itemHex, $suitableSlot)) {
        return ['success' => true];
    }

    return ['success' => false];
}

function setInventoryHex($name, $inventoryHex)
{
    // Increment DbVersion so game server recognizes the database change
    mssql_query("UPDATE character SET inventory=0x" . $inventoryHex . ", DbVersion=DbVersion+1 WHERE NAME='" . secure($name) . "'");
}

function getInventoryHex($name)
{
    $name = secure($name);

    $vaultHex = bin2hex(mssql_fetch_row(mssql_query("SELECT [Inventory] FROM [Character] WHERE [Name]='" . $name . "'"))[0]);

    return $vaultHex;
}

function getInventoryFullSlots($inventoryHex)
{
    $fullSlots = array();

    // Inventory: 1728 bytes / 16 bytes = 108 slots total
    // Equipment slots 0-11 (12 slots) + Inventory slots 12-107 (96 slots) = 108 slots
    // Code uses slots 13-108 for inventory items
    for ($slot = 13; $slot <= 108; $slot++) {
        $itemHex = substr($inventoryHex, ($slot - 1) * 32, 32); // 32 hex chars per slot
        $decodedItem = decodeItemHex($itemHex);

        if (!$decodedItem) {
            continue;
        }

        for ($i = 0; $i < $decodedItem['x']; $i++) {
            $fullSlots[] = $slot + $i;

            for ($k = 1; $k < $decodedItem['y']; $k++) {
                $fullSlots[] = $slot + $i + $k * 8;
            }
        }
    }
    return $fullSlots;
}

function getItemSuitableInventorySlot($inventoryHex, $itemHex)
{
    $fullSlots = getInventoryFullSlots($inventoryHex);
    $decodedItem = decodeItemHex($itemHex);
    $itemWidth = $decodedItem['x'];
    $itemHeight = $decodedItem['y'];
    $requiredSlots = $itemWidth * $itemHeight;

    // Inventory: 108 slots
    for ($slot = 13; $slot <= 108; $slot++) {
        $freeSlots = 0;

        for ($i = 0; $i < $itemWidth; $i++) {
            $currentSlot = $slot + $i;
            $currentColumn = ($slot % 8 == 0 ? 8 : $slot % 8) + $i;
            $isTheSlotFull = in_array($currentSlot, $fullSlots);

            if ($isTheSlotFull || $currentColumn > 8) {
                break;
            }

            $freeSlots += 1;

            for ($k = 1; $k < $itemHeight; $k++) {
                $currentSlot = $slot + $i + $k * 8;
                $currentRow = ceil($slot / 8) + $k;
                $isTheSlotFull = in_array($currentSlot, $fullSlots);

                if ($isTheSlotFull || $currentRow > 8) {
                    break;
                }

                $freeSlots += 1;
            }
        }

        if ($freeSlots == $requiredSlots) {
            return $slot - 1;
        }
    }

    return false;
}

function insertItemHexToInventory($inventoryHex, $itemHex, $suitableSlot = null)
{
    if ($suitableSlot === null) {
        $suitableSlot = getItemSuitableInventorySlot($inventoryHex, $itemHex);
    }

    if ($suitableSlot === false) {
        return false;
    }

    if ($itemHex === null) {
        $itemHex = 'ffffffffffffffffffffffffffffffff'; // 16 bytes = 32 hex chars (lowercase)
    }
    
    // Ensure item is 32 hex chars and lowercase as MU Server expects
    $itemHex = strtolower($itemHex);
    if (strlen($itemHex) == 20) {
        $itemHex = str_pad($itemHex, 32, '0', STR_PAD_RIGHT);
    } elseif (strlen($itemHex) != 32) {
        $itemHex = str_pad(substr($itemHex, 0, 32), 32, '0', STR_PAD_RIGHT);
    }

    return substr_replace($inventoryHex, $itemHex, $suitableSlot * 32, 32); // 32 hex chars per slot
}

function addItemToInventory(
    $name,
    $type,
    $id,
    $durability = 255,
    $level = 0,
    $option = 0,
    $skill = 0,
    $luck = 0,
    $ex1 = 0,
    $ex2 = 0,
    $ex3 = 0,
    $ex4 = 0,
    $ex5 = 0,
    $ex6 = 0,
    $ancientType = 0,
    $mixedOption = 0,
    $harmonyType = 0,
    $harmonyLevel = 0,
    $serial = false,
    $notDecoded = '0000'
) {
    $itemHex = generateItemHex(
        $type,
        $id,
        $durability,
        $level,
        $option,
        $skill,
        $luck,
        $ex1,
        $ex2,
        $ex3,
        $ex4,
        $ex5,
        $ex6,
        $ancientType,
        $mixedOption,
        $harmonyType,
        $harmonyLevel,
        $serial,
        $notDecoded
    );

    $inventoryHex = insertItemHexToInventory(getInventoryHex($name), $itemHex);

    if ($inventoryHex) {
        setInventoryHex($name, $inventoryHex);
    }

    return $inventoryHex;
}

function searchItemInInvetory($name, $type, $id, $level = null, $delete = false, $deleteCount = 0)
{
    $inventoryHex = getInventoryHex($name);

    $count = 0;
    // Inventory: 108 slots * 32 hex (16 bytes) per slot
    for ($i = 0; $i < 108; $i++) {
        $item = decodeItemHex(substr($inventoryHex, $i * 32, 32)); // 32 hex chars per slot

        if ($item && $type == $item['type'] && $id == $item['id'] && ($level === null || $level == $item['level'])) {
            $count++;
            if ($delete) {
                $inventoryHex = substr_replace($inventoryHex, 'ffffffffffffffffffffffffffffffff', $i * 32, 32); // 32 hex chars per slot (lowercase)

                if ($count >= $deleteCount) {
                    break;
                }
            }
        }
    }

    if ($delete) {
        setInventoryHex($name, $inventoryHex);
    }

    return $count;
}

function isDupedItem($serial, $searchCount = 0)
{
    $result = mssql_fetch_assoc(mssql_query("select count(*) as itemsInMarket from Market where serial='" . $serial . "' and sold != 1"));
    $itemsInMarket = ($result !== false && $result !== null && isset($result['itemsInMarket'])) ? (int)$result['itemsInMarket'] : 0;

    return $itemsInMarket > $searchCount;
}

function getMaxOption($category)
{
    global $blackmu;

    if (isset($blackmu['webshop']['buyItems']['maxOption_category' . $category])) {
        return $blackmu['webshop']['buyItems']['maxOption_category' . $category];
    }

    return $blackmu['webshop']['buyItems']['maxOption'];
}

function getItemPopupDataForAvailableItem($itemDetails, $itemSpecialType = 0, $level = 0, $ancientType = 0)
{
    $itemOptions = getItemOptions($itemDetails['ex_type']);
    
    $colorClass = '';
    $itemName = $itemDetails['name'];
    
    if ($ancientType > 0) {
        $colorClass = 'ancient';
        $ancientOption = 'Ancient: +' . ($ancientType * 5) . ' stamina';
        $ancientName = getAncientName($itemDetails['id'], $itemDetails['type'], $ancientType);
        $itemName = ($ancientName ? $ancientName . ' ' : '') . $itemName;
    } elseif ($itemOptions['hasTitleExcellent']) {
        $colorClass = 'excellent';
        $itemName = 'Excellent ' . $itemName;
    }
    
    $popupData = '<div class="item-details">';
    $popupData .= '<div class="item-name ' . $colorClass . '">' . $itemName . ($level > 0 ? ' +' . $level : '') . '</div>';
    
    if (isset($itemDetails['power']) && $itemDetails['power'] > 0) {
        $popupData .= '<div>Power: ' . $itemDetails['power'] . '</div>';
    }
    
    $popupData .= '<div class="item-common-options-container">';
    
    if ($itemOptions['hasSkill']) {
        $popupData .= '<div class="item-option">This weapon has a special skill</div>';
    }
    
    if ($ancientType > 0 && isset($ancientOption)) {
        $popupData .= '<div class="item-option">' . $ancientOption . '</div>';
    }
    
    if ($itemOptions['op1']) {
        $popupData .= '<div class="item-excellent-option">' . $itemOptions['op1'] . '</div>';
    }
    if ($itemOptions['op2']) {
        $popupData .= '<div class="item-excellent-option">' . $itemOptions['op2'] . '</div>';
    }
    if ($itemOptions['op3']) {
        $popupData .= '<div class="item-excellent-option">' . $itemOptions['op3'] . '</div>';
    }
    if ($itemOptions['op4']) {
        $popupData .= '<div class="item-excellent-option">' . $itemOptions['op4'] . '</div>';
    }
    if ($itemOptions['op5']) {
        $popupData .= '<div class="item-excellent-option">' . $itemOptions['op5'] . '</div>';
    }
    if ($itemOptions['op6']) {
        $popupData .= '<div class="item-excellent-option">' . $itemOptions['op6'] . '</div>';
    }
    
    $popupData .= '</div></div>';
    
    return $popupData;
}
