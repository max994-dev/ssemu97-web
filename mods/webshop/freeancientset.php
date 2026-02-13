<?
die('This option is disabled.');

require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");


function generate_item_hex_ancient(
    $item_type,
    $item_id,
    $item_durability,
    $item_level,
    $item_option,
    $item_skill,
    $item_luck,
    $ex1,
    $ex2,
    $ex3,
    $ex4,
    $ex5,
    $ex6,
    $ancientType = 0
) {

    $BB = 0;
    $CC = $item_durability;


    // Generate unique item serial (no database dependency)
    $serial = generateItemSerial();
    $DDEE = strtoupper($serial);


    $HH = 0;
    if ($item_level > 0) {
        $BB += $item_level * 8;
    }
    if ($item_option > 0 && $item_option <= 7) {
        if ($item_option >= 4) {
            $BB += $item_option - 4;
            $HH += 64;
        } else {
            $BB += $item_option;
        }
    }
    if ($item_skill == 1) {
        $BB += 128;
    }
    if ($item_luck == 1) {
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


    if ($item_type * 2 >= 16) {
        $HH += 128;
    }

    $names = ($item_type * 32) + $item_id;

    $AA = sprintf("%02X", $names, 00);
    if ($names >= 255) {
        $AA = substr($AA, 1, 2);
    }
    if ($ancientType == 1) {
        $last4 = '0500';
    } else {
        if ($ancientType == 2) {
            $last4 = '0C00';
        } else {
            $last4 = '0000';
        }
    }

    $item_hex = sprintf("%02s%02X%02X%08s%02X%04s", $AA, $BB, $CC, $DDEE, $HH, $last4);
    return $item_hex;
}


function add_ancient_set($account, $setId)
{
    $query = mssql_query("declare @it varbinary(1920); 
set @it=(select [Items] from [warehouse] where [AccountID]='$account'); 
print @it");
    $items = substr(mssql_get_last_message(), 2);

    $br = 0;
    // Warehouse: 120 slots * 32 hex per slot
    for ($i = 1; $i <= 120; $i++) {
        $code = substr($items, ($i - 1) * 32, 2); // 32 hex chars per slot
        if ($code != "FF") {
            $id = substr($code, 1, 1);
            $itemtype = hexdec(substr($code, 0, 1));

            $ioo = hexdec(substr($items, ($i - 1) * 32 + 14, 2)); // 32 hex chars per slot

            if (($itemtype % 2) != 0) {
                $id = '1' . $id . '';
                $itemtype--;
            }
            if ($ioo >= 128) {
                $itemtype += 16;
            }

            $itemtype /= 2;

            $id = hexdec($id);

            $item_info = mssql_fetch_row(mssql_query("select x,y from allitems where type='$itemtype' and id='$id'"));
            for ($k = 0; $k < $item_info[0]; $k++) {
                $zaeti_slotove[] = $i + $k;
                for ($l = 1; $l < $item_info[1]; $l++) {
                    $zaeti_slotove[] = $i + $k + $l * 8;
                }
            }
        } else {
            $br++;
        }

    }

    $query = mssql_query("select id,type,ancientType from webshop_ancientitems where setId='$setId'");
    while ($ancientItems = mssql_fetch_array($query)) {
        $item_info = mssql_fetch_row(mssql_query("select x,y from allitems where type='$ancientItems[type]' and id='$ancientItems[id]'"));
        $svoboden_slot = free_slots($item_info[0], $item_info[1], (array)$zaeti_slotove);
        if ($svoboden_slot == 1993) {
            return false;
        }

        for ($k = 0; $k < $item_info[0]; $k++) {
            $zaeti_slotove[] = $svoboden_slot + 1 + $k;
            for ($l = 1; $l < $item_info[1]; $l++) {
                $zaeti_slotove[] = $svoboden_slot + 1 + $k + $l * 8;
            }
        }
        $item_hex = generate_item_hex_ancient($ancientItems['type'], $ancientItems['id'], 255, 13, 7, 1, 1, 0, 0, 0, 0,
            0, 0, $ancientItems['ancientType']);
        $items = substr_replace($items, $item_hex, $svoboden_slot * 32, 32); // 32 hex chars per slot
    }

    mssql_query("update warehouse set items=0x$items where accountid='$account'");
    return true;

}


language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        $acc = secure($_SESSION["username"]);
        ?>


        <script type="text/javascript">
            $(function () {
                $('#form').submit(function () {
                    if (!confirm('Are you shure that you want to get this set?'))return false;
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/user/freeancientset.php",
                        type: "POST",
                        data: "submit=switch&" + str,
                        success: function (data) {
                            $("#info").hide().html(data).fadeIn("fast");
                        }
                    });
                    return false;

                });
            });
        </script>
        <div class="infoy50">
            With this option you can get free Ancient set if you used to have at least one item +15 in your account.
        </div>
        <br/>

        </font></div>
        <form method="POST" action="" id="form">
            <table class="table table-dark" cellspacing="0" cellpadding="0" border="0" width="300">
                <tr class="head">
                    <td colspan="2">Free Ancient Set</td>
                </tr>
                <tr class="alt1">
                    <td>Select Ancient Set</td>
                    <td><select name="setId">
                            <?
                            $ancient_sets = mssql_query("SELECT id,name FROM webshop_ancientsets");

                            while ($ancient_set = mssql_fetch_array($ancient_sets)) {
                                echo "<option value='$ancient_set[id]'>$ancient_set[name]</option>";
                            }
                            ?>


                        </select></td>
                </tr>

            </table>
            <div style="height:20px;line-height:20px;" id="info"></div>
            <div><button type="submit" class="btn btn-primary">Add the Set to the Warehouse</button></div>
        </form>


        <br/>
        <div id="info" style="float:left;margin-left:8px; width:272px;"></div>
    <? } else {
        if ($_POST["submit"] == "switch") {

            $acc = secure($_SESSION["username"]);
            $setId = (int)$_POST["setId"];


            if (acc_online($acc)) {
                echo "<font color='#b81e1e'>Your account is online.Log Off first.</font>";
            } else {
                if (mssql_num_rows(mssql_query("select account from items15 where account='$acc'")) < 1) {
                    echo "<font color='#b81e1e'>You can't get free ancient set.</font>";
                } else {
                    if (!add_ancient_set($acc, $setId)) {
                        echo "<font color='#b81e1e'>You don't have enough free space in your warehouse.</font>";
                    } else {
                        mssql_query("delete from items15 where account='$acc'");
                        echo "<font color='#56910f'>Ancient set added successfully.</font>";
                    }
                }
            }


        }
    }

}
?>
