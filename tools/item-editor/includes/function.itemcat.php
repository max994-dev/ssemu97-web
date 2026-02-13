<?php

function item_cat($string)
{

    $itt = explode("?", $string);

    if ($itt[0] == 'item') {
        $uid = $itt[1];
        $query = mssql_query("SELECT * FROM [InventoryEdit] WHERE [uid]='" . $uid . "'");
        $result = mssql_fetch_array($query);


        $itemimg = ws_image($result['id'], $result['type'], 0, $result['stickLevel']);
        if (file_exists($itemimg)) {
            $omo = '<tr><td align="center" style="width:300px;height:162px;background-color: #000000;"><img src=' . $itemimg . ' border=0></td></tr> ';

        }

        $output = '<form name="itemz" id="itemz">' . $formadd . '<input type="hidden" name="iid" id="iid" value="' . $result['uid'] . '" readonly>
<table width=300 cellpadding=0  cellspacing=4><tr><td align="center" style="height: 23px;border: 1px solid #000000;"><span style="font-variant:small-caps;font-weight:bold;">' . $result['name'] . '</span></td></tr>
' . $omo . '
';
        if (($result['id'] == 37) && ($result['type'] == 12)) {
            $visible = 'style="display:none;"';
        }
        // Item Level Adjustment
        if ($result['hasLevel'] != 1) {
            $disabled1 = "disabled=disabled";
        }
        $output .= '<tr ' . $visible . '><td>
<select style="padding: 0px; width:80px;" id="item_level" name="item_level" ' . $disabled1 . ' onclick="save_option2(this.value);" onchange="save_option2(this.value);"><optgroup label="Level"><option value="0">0</option>';
        $op = 0;
        while ($op < 13) {
            $op++;
            if ($_SESSION["item_level$op"] == 1) {
                $output .= '<option value="' . $op . '" selected>+' . $op . '</option>';
            } else {
                $output .= '<option value="' . $op . '">+' . $op . '</option>';
            }
        }
        $output .= '</select></td></tr>';

        // Item Option Adjustment
        if ($result['hasOption'] != 1) {
            $disabled2 = "disabled=disabled";
        }
        switch ($result['optionType']) {
            case 1:
                $opmultiplier = 1;
                break;
            case 2:
                $opmultiplier = 5;
                break;
            default:
                $opmultiplier = 4;
        }
        $output .= '<tr ' . $visible . '><td><select style="padding: 0px; width:80px;" id="item_option" name="item_option" ' . $disabled2 . ' onclick="save_option3(this.value);" onchange="save_option3(this.value);"><optgroup label="Option"><option value="0">0</option>';
        $op = 0;
        while ($op < 7) {
            $op++;
            if ($_SESSION["item_add$op"] == 1) {
                $output .= '<option value="' . $op . '" selected>+' . ($op * $opmultiplier) . '</option>';
            } else {
                $output .= '<option value="' . $op . '">+' . ($op * $opmultiplier) . '</option>';
            }

        }
        $output .= '</select></td></tr>';

        // Item Luck Adjustment
        if ($_SESSION['item_luck'] == 1) {
            $item_luck = "checked";
        }
        if ($result['luck'] != 1) {
            $disabled3 = "disabled=disabled";
        }
        $output .= '<tr ' . $visible . '><td><label><input type="checkbox" id="item_luck" name="item_luck" value="1" ' . $disabled3 . ' onclick="save_option(this.id);" oncheck="save_option(this.id);" ' . $item_luck . '>Luck</label></td></tr>';


        // Item Skill Adjustment
        if ($_SESSION['item_skill'] == 1) {
            $item_skill = "checked";
        }
        if ($result['skill'] != 1) {
            $disabled4 = "disabled=disabled";
        }
        $output .= '<tr ' . $visible . '><td><label><input type="checkbox" id="item_skill" name="item_skill" value="1" ' . $disabled4 . ' onclick="save_option(this.id);" oncheck="save_option(this.id);" ' . $item_skill . '>Skill</label> </td></tr>';


        // Excellent Item Options Adjustment
        switch ($result['ex_type']) {
            case -1 :
                $op1 = 'Increase Zen After Hunt +40%';
                $op2 = 'Defense success rate +10%';
                $op3 = 'Reflect damage +5%';
                $op4 = 'Damage Decrease +4%';
                $op5 = 'Increase MaxMana +4%';
                $op6 = 'Increase MaxHP +4%';
                break;
            case 0 :
                $op1 = 'Increase MP/kill +8';
                $op2 = 'Increase HP/kill +8';
                $op3 = 'Increase attacking(wizardly)speed+7';
                $op4 = 'Increase wizardly damage +2%';
                $op5 = 'Increase Damage +level/20';
                $op6 = 'Excellent Damage Rate +10%';
                break;
            case 1 :
                $op1 = 'Increase Zen After Hunt +40%';
                $op2 = 'Defense success rate +10%';
                $op3 = 'Reflect damage +5%';
                $op4 = 'Damage Decrease +4%';
                $op5 = 'Increase MaxMana +4%';
                $op6 = 'Increase MaxHP +4%';
                break;
            case 2 :
                $op1 = ' Increase HP';
                $op2 = ' Increase MP';
                $op3 = ' Ignore opponents defense +3%';
                $op4 = ' Increase Stamina';
                $op5 = ' Increase attack speed';
                $op6 = ' <i>Do not select (Gives nothing)</i>';
                break;
            case 3:
                $op1 = 'Increase Zen After Hunt +40%';
                $op2 = 'Defense success rate +10%';
                $op3 = 'Reflect damage +5%';
                $op4 = 'Damage Decrease +4%';
                $op5 = 'Increase MaxMana +4%';
                $op6 = 'Increase MaxHP +4%';
                break;
            case 4:
                $op1 = ' +115 HP';
                $op2 = ' +115 MP';
                $op3 = ' Ignore Enemy\'s defense 3%';
                $op4 = ' +50 Max stamina';
                $op5 = ' Wizardly speed +7';
                $op6 = ' <i>Do not select (Gives nothing)</i>';
                break;
        }

        if (($result['ex_type'] == -1) or ($result['ex_type'] == 3)) {
            $disabled = "disabled=disabled";
        }
        $i = 0;
        while ($i < 6) {
            $i++;
            if ($_SESSION["ex$i"] == 1) {
                $ex[$i] = "checked";
            }
        }
        $output .= '<tr ' . $visible . '><td>
	<label ><input type=checkbox ' . $disabled . ' value=1 id=ex1 name=ex1 onclick="save_option(this.id);" oncheck="save_option(this.id);" ' . $ex[1] . '>' . $op1 . '</label>
	<br>
	<label><input type=checkbox ' . $disabled . ' value=1 id=ex2 name=ex2 onclick="save_option(this.id);" oncheck="save_option(this.id);" ' . $ex[2] . '>' . $op2 . '</label>
	<br>
	<label><input type=checkbox ' . $disabled . ' value=1 id=ex3 name=ex3 onclick="save_option(this.id);" oncheck="save_option(this.id);" ' . $ex[3] . '>' . $op3 . '</label>
	<br>
	<label><input type=checkbox ' . $disabled . ' value=1 id=ex4 name=ex4 onclick="save_option(this.id);" oncheck="save_option(this.id);" ' . $ex[4] . '>' . $op4 . '</label>
	<br>
	<label><input type=checkbox ' . $disabled . ' value=1 id=ex5 name=ex5 onclick="save_option(this.id);" oncheck="save_option(this.id);" ' . $ex[5] . '>' . $op5 . '</label>
	<br>
	<label><input type=checkbox ' . $disabled . ' value=1 id=ex6 name=ex6 onclick="save_option(this.id);" oncheck="save_option(this.id);" ' . $ex[6] . '>' . $op6 . '</label>
		</td></tr>';

        if ($result['ex_type'] == 3) {
            $output .= '<tr><td align="center">
			<select style="padding: 0px; width:200px;" id="ancient" name="ancient"><optgroup label="Ancient Type">
		<option type="radio" value="0" selected>Normal</option>
		
		<option type="radio" value="1" >Ancient: +5 stamina</option>
		
		<option type="radio" value="2" >Ancient: +10 stamina</option>
	
		</select>
</td></tr>';
        } elseif (($result['id'] == 37) && ($result['type'] == 12)) {

            $output .= '<tr><td align="center">
			<select style="padding: 0px; width:200px;" id="ancient" name="ancient"><optgroup label="Fenrir Type">
		<option type="radio" value="0" selected>Normal</option>
		
		<option type="radio" value="1" >Fenrir +Destroy</option>
		
		<option type="radio" value="2" >Fenrir +Protect</option>
	
		<option type="radio" value="3">Golden Fenrir</option>
		</select>
		</td></tr>';
        } else {
            $output .= '<input type="hidden" value="0" id="ancient" name="ancient">';
        }

        $output .= '</table></form>';
        return $output;
    } else {


        $query = mssql_query("select * from [InventoryEdit] where [category]='$string' order by name asc");

        $output .= "<table width=100% cellpadding=\"1\" cellspacing=\"0\" border=\"0\">";
        $i = 0;
        while ($results = mssql_fetch_array($query)) {
            $i++;


            $output .= "<tr style=\"cursor: pointer;\" onClick=\"item_options('item?" . $results['uid'] . "');\" onmouseover=\"this.style.backgroundColor='#CCCCCC';\" onmouseout=\"this.style.backgroundColor=''\"><td><a onClick=\"item_options('item?" . $results['uid'] . "');\">" . addslashes($results['name']) . "</a></td></tr>";

        }

        $output .= "</table>
		
		";

        return $output;
    }
}

?>