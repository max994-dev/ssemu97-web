<?php

function equipt($char)
{
    $char = stripslashes($char);
    $char = str_replace(";", "", $char);
    $char = str_replace("'", "", $char);

    $inventory = mssql_fetch_array(mssql_query("SELECT * FROM Character WHERE Name='" . $char . "'"));
    
    $inv_query = mssql_query("SELECT [Inventory] FROM [Character] WHERE [Name]='" . $char . "'");
    // Equipment slots 0-11 = 12 slots * 32 hex chars = 384 hex chars
    if (!$inv_query) {
        $items = str_repeat('F', 384); // Return empty inventory if query fails
    } else {
        $inv_row = mssql_fetch_row($inv_query);
        if (!$inv_row || !isset($inv_row[0]) || $inv_row[0] === null) {
            $items = str_repeat('F', 384); // Return empty inventory if no data
        } else {
            $items = substr(strtoupper(bin2hex($inv_row[0])), 0, 384);
        }
    }

    // Use correct case for inventory images (Linux is case-sensitive)
    if ($inventory['Class'] >= 48 and $inventory['Class'] < 64) {
        $invimage = 'images/inventorymg.PNG';
    } else {
        $invimage = 'images/inventory.PNG';
    }
    $output = "<table width='259' height='476' border='0' cellpadding='0' cellspacing='0' bordercolor='#FFFFFF' background='$invimage' align='center'>
<input type='hidden' id='character' value='$char'>
<tr><td height='3'></td></tr>
<tr>
<th valign='top'>
<table border='0' cellpadding='0' cellspacing='0' width='250' height='95'><tr>

";
//Imp
    {
        $output .= "<td width='15'></td>";
        $item = substr($items, 8 * 32, 32); // 32 hex chars per slot
        if (!iteminfo($item)) {
            $output .= "<td width='51' height='70' onmouseover='return nd();' id='8' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td width='51' height='80' id='8' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='" . iteminfo($item) . "</td>";
        }
        $output .= "<td width='60'></td>";
    }

//Wings
    {
        $item = substr($items, 7 * 32, 32); // 32 hex chars per slot
        if (!iteminfo($item)) {
            $output .= "<td colspan='2' style='' onmouseover='return nd();' id='7' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td colspan='2' id='7' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='" . iteminfo($item) . "</td>";
        }
        $output .= "</tr></table></th>";
    }
    $output .= "
</tr><tr>
<th valign='top'>
<table border='0' cellpadding='0' cellspacing='0' width='163' height='70' align='left'><tr>
<td width='32' rowspan='3'></td>
<td width='24' height='15'></td><td rowspan='3' width='20'></td>
";
//Helm 
    {
        $item = substr($items, 2 * 32, 32); // 32 hex chars per slot
        if (!iteminfo($item)) {
            $output .= "<td height='35' rowspan='3' width='42 style='' onmouseover='return nd();' id='2' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td height='35' rowspan='3' width='42' id='2' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='" . iteminfo($item) . "</td>";
        }
    }
    $output .= "
</tr>
<tr>
";
//Pendant
    {
        $item = substr($items, 9 * 64, 64);
        if (!iteminfo($item)) {
            $output .= "<td height='35' style='' onmouseover='return nd();' id='9' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td height='23' width='15' rowspan='2' id='9' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='" . iteminfo($item) . "</td>";
        }
    }
    $output .= "</tr></table></th></tr>
<tr>
<th valign='top'>
<table border='0' cellpadding='0' cellspacing='0' width='248' height='113' align='left'><tr>
<td width='4'></td>";
//Left Hand
    {

        $item = substr($items, 0 * 32, 32); // 32 hex chars per slot
        if (!iteminfo($item)) {
            $output .= "<td width='30' style='' onmouseover='return nd();' id='0' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td width='30' id='0' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='" . iteminfo($item) . "</td>";
        }
    }
    $output .= "<td width='7'></td>";

//Armor
    {
        $item = substr($items, 3 * 32, 32); // 32 hex chars per slot
        if (!iteminfo($item)) {
            $output .= "<td width='30' style='' onmouseover='return nd();' id='3' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td width='30' id='3' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='" . iteminfo($item) . "</td>";
        }
    }

    $output .= "<td width='3'></td>";

//Shield
    {
        $item = substr($items, 1 * 32, 32); // 32 hex chars per slot
        if (!iteminfo($item)) {
            $output .= "<td width='30' style='' onmouseover='return nd();' id='1' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td width='30' id='1' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='" . iteminfo($item) . "</td>";
        }
    }

    $output .= "</tr></table></th></tr>
<tr><td width='4'></td></tr>
<tr>
<th valign='top'>
<table border='0' cellpadding='0' cellspacing='0' width='190' height='35' align='left'><tr>
<td width='74'></td>";

//Left Ring
    {
        $item = substr($items, 10 * 32, 32); // 32 hex chars per slot
        if (!iteminfo($item)) {
            $output .= "<td width='33' style='height: 30px;' onmouseover='return nd();' id='10' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td width='33' id='10' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='height: 30px;" . iteminfo($item) . "</td>";
        }
    }

    $output .= "<td width='50'></td>";

//Right Ring
    {
        $item = substr($items, 11 * 32, 32); // 32 hex chars per slot
        if (!iteminfo($item)) {
            $output .= "<td width='33' style='height: 30px;' onmouseover='return nd();' id='11' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td width='33' id='11' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='height: 30px;" . iteminfo($item) . "</td>";
        }
    }

    $output .= "</tr></table></th></tr>
<tr><td height='7'></td></tr>
<tr>
<th valign='top'>
<table border='0' cellpadding='0' cellspacing='0' width='248' height='75' align='left'><tr>
<td width='6'></td>";

//Gloves
    {
        $item = substr($items, 5 * 32, 32); // 32 hex chars per slot
        if (!iteminfo($item)) {
            $output .= "<td width='30' style='' onmouseover='return nd();' id='5' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td width='30' id='5' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='" . iteminfo($item) . "</td>";
        }
    }
    $output .= "<td width='5'></td>";

//Pants
    {
        $item = substr($items, 4 * 32, 32); // 32 hex chars per slot
        if (!iteminfo($item)) {
            $output .= "<td width='30' style='' onmouseover='return nd();' id='4' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td width='30' id='4' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='" . iteminfo($item) . "</td>";
        }
    }

    $output .= "<td width='5'></td>";

//Boots
    {
        $item = substr($items, 6 * 32, 32); // 32 hex chars per slot
        if (!iteminfo($item)) {
            $output .= "<td width='30' style='' onmouseover='return nd();' id='6' onclick='add_item(document.getElementById(\"iid\").value,document.getElementById(\"item_level\").value,document.getElementById(\"item_option\").value,document.getElementById(\"item_skill\").checked,document.getElementById(\"item_luck\").checked,document.getElementById(\"ancient\").value,document.getElementById(\"ex1\").checked,document.getElementById(\"ex2\").checked,document.getElementById(\"ex3\").checked,document.getElementById(\"ex4\").checked,document.getElementById(\"ex5\").checked,document.getElementById(\"ex6\").checked,document.getElementById(\"character\").value,this.id);'></td>";
        } else {
            $output .= "<td width='30' id='6' onclick='confirm_delete_item(this.id,document.getElementById(\"character\").value);' style='" . iteminfo($item) . "</td>";
        }
    }

    // Use correct path and case for ONLINE/OFFLINE images
    $status = '<img src="images/' . (char_online($char) ? 'ONLINE' : 'OFFLINE') . '.GIF" />';

    $output .= "</tr></table></th></tr>
<tr><td height='17'></td></tr>";

    if ($inventory) {
        $output .= "<tr><td align='center' height='60'>$status <font color='#FFFFFF' style='font-size: 15pt; font-weight: 700'><b>" . decode_class($inventory["Class"]) . "</b></font></td></tr>";
    }

    $output .= "</table>";

    return $output;
}

?>