<?php

function iteminfo($_item, $type = 1)
{
    // Support both 20-byte (40 hex) and 16-byte (32 hex) items
    $itemHexLength = strlen($_item);
    if ($itemHexLength == 32) {
        // 16-byte item (32 hex), pad to 40 hex for compatibility with old decode
        $_item = $_item . str_repeat('00', 4); // Pad to 40 hex
    } elseif ($itemHexLength == 64) {
        // 32-byte item (64 hex), truncate to first 20 bytes for compatibility
        $_item = substr($_item, 0, 40);
    } elseif ($itemHexLength != 40) {
        // Not a valid item size
        return false;
    }
    
    if ((strlen($_item) != 40) || (!preg_match("/(^[a-zA-Z0-9])/", $_item)) || (substr($_item, 0, 40) == 'FFFFFFFFFFFFFFFFFFFF')) {
        return false;
    }
    // Get the hex contents
    $id = substr($_item, 1, 1);            // Item ID
    $itemtype = hexdec(substr($_item, 0, 1)); // Item Type
    $iop = hexdec(substr($_item, 2, 2));    // Item Level/Skill/Option Data
    $itemdur = hexdec(substr($_item, 4, 2));    // Item Durability
    $ItemSerial = substr($_item, 6, 8);            // Item SKey
    $ioo = hexdec(substr($_item, 14, 2));    // Item Excellent Info/ Option

    //Item ID Check
    if (($itemtype % 2) != 0) {
        $id = '1' . $id . '';
        $itemtype--;
    }
    if ($ioo >= 128) {
        $itemtype += 16;
    }
    if ($itemtype >= 16) {
        $ioo -= 128;
    }
    $itemtype /= 2;
    $id = hexdec($id);
    // Debug
    switch ($itemtype) {
        case 12:
            $itemtype = 14;
            break;
        case 13:
            $itemtype = 12;
            break;
        case 14:
            $itemtype = 13;
            break;
    }
    // Skill Check
    if ($iop < 128) {
        $skill = '';
    } else {
        $skill = 'This weapon has a special skill';
        $iop = $iop - 128;
    }
    // Item Level Check
    $itemlevel = floor($iop / 8);
    $iop = $iop - $itemlevel * 8;
    // Luck Check
    if ($iop < 4) {
        $luck = '';
    } else {
        $luck = "Luck (success rate of jewel of soul +25%)<br>Luck (critical damage rate +5%)";
        $iop = $iop - 4;
    }
    // Excellent option check
    if ($ioo >= 64) {
        $iop += 4;
        $ioo += -64;
    }
    if ($ioo < 32) {
        $iopx6 = 0;
    } else {
        $iopx6 = 1;
        $ioo += -32;
    }
    if ($ioo < 16) {
        $iopx5 = 0;
    } else {
        $iopx5 = 1;
        $ioo += -16;
    }
    if ($ioo < 8) {
        $iopx4 = 0;
    } else {
        $iopx4 = 1;
        $ioo += -8;
    }
    if ($ioo < 4) {
        $iopx3 = 0;
    } else {
        $iopx3 = 1;
        $ioo += -4;
    }
    if ($ioo < 2) {
        $iopx2 = 0;
    } else {
        $iopx2 = 1;
        $ioo += -2;
    }
    if ($ioo < 1) {
        $iopx1 = 0;
    } else {
        $iopx1 = 1;
        $ioo += -1;
    }


    $fquery = mssql_query("SELECT * FROM [InventoryEdit] WHERE [id]=" . $id . " AND [type]=" . $itemtype . " AND [stickLevel]=" . $itemlevel . "");
    if (mssql_num_rows($fquery) < 1) {
        $fquery = mssql_query("SELECT * FROM [InventoryEdit] WHERE [id]=" . $id . " AND [type]=" . $itemtype . "");
        $nolevel = 0;
    } else {
        $nolevel = 1;
    }


    $fresult = mssql_fetch_array($fquery);
    $iopxltype = $fresult['ex_type'];
    $itemname = $fresult['name'];
    // Case that item is not found -> stop the proccess
    if (!$fresult) {
        return false;
    }


    $itemexl = "";
    if ($iopxltype != '-1') {
        switch ($iopxltype) {
            case 0 :
                $op1 = 'Increase Mana per kill +8';
                $op2 = 'Increase hit points per kill +8';
                $op3 = 'Increase attacking(wizardly)speed+7';
                $op4 = 'Increase wizardly damage +2%';
                $op5 = 'Increase Damage +level/20';
                $op6 = 'Excellent Damage Rate +10%';
                $inf = 'Additional Damage';
                break;
            case 1:
                $op1 = 'Increase Zen After Hunt +40%';
                $op2 = 'Defense success rate +10%';
                $op3 = 'Reflect damage +5%';
                $op4 = 'Damage Decrease +4%';
                $op5 = 'Increase MaxMana +4%';
                $op6 = 'Increase MaxHP +4%';
                $inf = 'Additional Defense';
                $skill = '';
                break;
            case 2:
                $op1 = ' Increase +' . (50 + ($itemlevel * 5)) . ' HP';
                $op2 = ' Increase +' . (50 + ($itemlevel * 5)) . ' MP';
                $op3 = ' +Defense Ignore';
                $op4 = ' +Stamina Increase';
                $op5 = ' +Speed Increase';
                $op6 = '';
                $inf = 'Additional Damage';
                $skill = '';
                $nocolor = true;
            case 4: // v0.9
                $op1 = ' +' . (50 + ($itemlevel * 5)) . ' HP';
                $op2 = ' +' . (50 + ($itemlevel * 5)) . ' MP';
                $op3 = ' Ignore Enemy defense 3%';
                $op4 = ' +50 Max stamina';
                $op5 = ' Wizardly speed +7';
                $op6 = '';
                $inf = 'Additional Damage';
                $skill = '';
                $nocolor = true;
        }
        if ($iopx1 == 1) {
            $itemexl .= '^^' . $op1;
        }
        if ($iopx2 == 1) {
            $itemexl .= '^^' . $op2;
        }
        if ($iopx3 == 1) {
            $itemexl .= '^^' . $op3;
        }
        if ($iopx4 == 1) {
            $itemexl .= '^^' . $op4;
        }
        if ($iopx5 == 1) {
            $itemexl .= '^^' . $op5;
        }
        if ($iopx6 == 1) {
            $itemexl .= '^^' . $op6;
        }
    } else {
        $luck = '';
    }
    if ($fresult['hasOption']) {
        if ($fresult['optionType'] == 1) {
            $itemoption = ($iop) . '%';
            $inf = ' Automatic HP Recovery rate ';
        } elseif ($fresult['optionType'] == 2) {
            $itemoption = $iop * 5;
            $inf = ' Additional Defense rate ';
        } else {
            $itemoption = $iop * 4;
        }
    }
    $c = '#FFFFFF'; // White -> Normal Item
    if (($iop > 1) || ($luck != '')) {
        $c = '#8CB0EA';
    }
    if ($itemlevel > 6) {
        $c = '#F4CB3F';
    }
    $tipche = 0;
    if ($itemexl != '') {        // Green -> Excellent Item
        $c = '#2FF387';
        $tipche = 1;
    }

    if ($itemexl != '') {
        $incrall = 20;
    }

    if ($fresult['cmd']) {
        $fresult['cmd'] += $incrall;
    }

    if ($fresult['str']) {
        $fresult['str'] += ($itemlevel * 7) + ($itemoption * 5) + $incrall;
    }

    if ($fresult['agi']) {
        $fresult['agi'] += ($itemlevel * 4) + $incrall;
    }

    if ($itemoption == 0) {
        $itemoption = '';
    } else {
        $itemoption = $inf . " +" . $itemoption;
    }

    if (@$nocolor) {
        $c = '#F4CB3F';
    }


    if ((@!$nocolor) && ($itemexl != '') && ($itemname)) {
        $itemname = 'Excellent ' . $itemname;
    }

    if ($nolevel == 1) {
        $ilvl = 0;
    } else {
        $ilvl = $itemlevel;
    }

    $image = ws_image($fresult['id'], $fresult['type'], $tipche, $itemlevel);

    $allow = false;

    $overlib = '';
//Windows
    $itemformat = '<div align=center style=\'padding-left: 6px; padding-right:6px;font-family:arial;font-size: 10px;\'><span style=\'font-weight:bold;font-size: 11px;\'>[Name]</span>[serial] Durability [Skill] [Luck] [Excellent]</div>';
    if ($itemname) {
        if ($ilvl) {
            $plusche = '+' . $ilvl;
        }
        $overlib = @str_replace('[Name]',
            '<span style=color:' . $c . '>' . $itemname . ' ' . $plusche . '</span><br><br>', addslashes($itemformat));
        if ($allow) {
            $serial = '<font style=font-weight:bold;font-size:11px;color:#ff0000>' . $ItemSerial . '';
        }
        $overlib = @str_replace('[serial]', $serial . '</font>', $overlib);
        if ((!@$luck) && (!@$itemexl) && (!@$skill)) {
        }
        $overlib = str_replace('Durability', $itemdur . ' durability', $overlib);
        if (@$itemoption) {
            $option = '<br><font color=#9aadd5>' . $itemoption . '</font>';
        }
        if (@$luck) {
            $luck = '<br><font color=#9aadd5>' . $luck . '';
        }
        $overlib = @str_replace('[Luck]', $luck . $option . '</font>', $overlib);
        if (@$skill) {
            $skill = '<br><font color=#9aadd5>' . $skill . '</font>';
        }
        $overlib = @str_replace('[Skill]', $skill, $overlib);
        if (@$itemexl) {
            $exl = '<font color=#8CB0EA>' . str_replace('^^', '<br>', $itemexl);
        }
        $overlib = @str_replace('[Excellent]', $exl, $overlib);
        $output = "background-image:url($image);background-position:center;background-repeat:no-repeat;' onmouseover=\"return overlib('$overlib');\" onmouseout=\"return nd();\">";
        if ($type == 1) {
            return $output;
        } else {
            return array($output, $fresult['X'], $fresult['Y']);
        }
    }
}

function ws_image($theid, $type, $ExclAnci, $lvl = 0)
{
    switch ($type) {
        case 14:
            $type = 12;
            break;
        case 12:
            $type = 13;
            break;
        case 13:
            $type = 14;
            break;
    }
    switch ($ExclAnci) {
        case 1:    // Excellent item
            $tnpl = '10';
            break;
        default:// Normal Item
            $tnpl = '00';

    }

    $itype = $type * 16;
    if ($theid > 31) {
        $nxt = "F9";
        $theid += -32;
    } else {
        $nxt = "00";
    }
    if ($itype < 128) {
        $tipaj = "00";
        $theid += $itype;
    } else {
        $tipaj = "80";
        $itype += -128;
        $theid += $itype;
    }
    $itype += $theid;
    $itype = sprintf("%02X", $itype, 00);
    $iid = sprintf("%02X", $theid, 00);

    if (file_exists('images/items/' . $tnpl . $itype . $tipaj . $nxt . '.gif')) {
        $output = 'images/items/' . $tnpl . $itype . $tipaj . $nxt . '.gif';
    } else {
        $output = 'images/items/00' . $itype . $tipaj . $nxt . '.gif';
    }

    $i = $lvl + 1;
    while ($i > 0) {
        $i += -1;
        $il = sprintf("%02X", $i, 00);
        if (file_exists('images/items/' . $tnpl . $itype . $tipaj . $nxt . $il . '.gif')) {
            $output = 'images/items/' . $tnpl . $itype . $tipaj . $nxt . $il . '.gif';
            $i = 0;
        }

    }
    return $output;
}

?>