<?
require(__DIR__ . "/../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        $acc = secure($_SESSION["username"]);
        ?>


        <script type="text/javascript">
            $(function () {
                $('#form').submit(function () {
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/user/extrawarehouse.php",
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
            With this option you can switch between your normal and your extra warehouse.
        </div>
        <br/>
        <div style="color: #C0C0C0;font-size: 12px;font-weight: bold;height:16px;line-height:12px;">You are currently
            using <font color="yellow" id="current">
                <?
                $whnumber = mssql_fetch_row(mssql_query("select number from extwarehouse where accountid='$acc'"));
                if ($whnumber[0]) {
                    echo "Extra Warehouse";
                } else {
                    echo "Normal Warehouse";
                }
                ?>
                .
            </font></div>
        <form method="POST" action="" id="form">
            <table class="table table-dark" cellspacing="0" cellpadding="0" border="0" width="300">
                <tr class="head">
                    <td colspan="2">Switch Warehouse</td>
                </tr>
                <tr class="alt1">
                    <td>Select Warehouse</td>
                    <td><select name="warehouse">
                            <option value="0">Normal Warehouse</option>
                            <option value="1" <? if ($whnumber[0]) {
                                echo "selected='selected'";
                            } ?>>Extra Warehouse
                            </option>
                        </select></td>
                </tr>

            </table>
            <div style="height:20px;line-height:20px;" id="info"></div>
            <div><button type="submit" class="btn btn-primary">Switch Warehouse</button></div>
        </form>

        <div style="display:inline-block;margin-left:10px;">
            Normal Warehouse
            <div style="width:256px;height:480px;background-image:url('images/items/box_empty.gif');position:relative;">
                <?
                if ($whnumber[0]) {
                    $query = mssql_query("declare @it varbinary(1920); 
	set @it=(select [Items] from [extwarehouse] where [AccountID]='$acc'); 
	print @it");
                } else {
                    $query = mssql_query("declare @it varbinary(1920); 
	set @it=(select [Items] from [warehouse] where [AccountID]='$acc'); 
	print @it");
                }
                $items = substr(mssql_get_last_message(), 2);


                // Warehouse: 120 slots * 32 hex per slot
                for ($i = 0; $i < 120; $i++) {
                    $code = substr($items, ($i) * 32, 32); // 32 hex chars per slot
                    $item_info = iteminfo($code, 0);
                    if ($item_info) {


                        $kolona = $i % 8;
                        $red = (int)($i / 8);


                        echo '<div style="position:absolute;top:' . ($red * 32) . 'px;left:' . ($kolona * 32) . 'px; 
width:' . ($item_info[1] * 32) . 'px; height:' . ($item_info[2] * 32) . 'px;
background-image:url(\'images/items/box_full.gif\');">
<div style=\'width:100%;height:100%;' . $item_info[0] . '></div>
</div>';
                    }

                }
                ?>
            </div>

        </div>

        <div style="display:inline-block;margin-left:10px;">
            Extra Warehouse
            <div style="width:256px;height:480px;background-image:url('images/items/box_empty.gif');position:relative;">
                <?
                if ($whnumber[0]) {
                    $query = mssql_query("declare @it varbinary(1920); 
	set @it=(select [Items] from [warehouse] where [AccountID]='$acc'); 
	print @it");
                } else {
                    $query = mssql_query("declare @it varbinary(1920); 
	set @it=(select [Items] from [extwarehouse] where [AccountID]='$acc'); 
	print @it");
                }
                $items = substr(mssql_get_last_message(), 2);


                // Warehouse: 120 slots * 32 hex per slot
                for ($i = 0; $i < 120; $i++) {
                    $code = substr($items, ($i) * 32, 32); // 32 hex chars per slot
                    $item_info = iteminfo($code, 0);
                    if ($item_info) {


                        $kolona = $i % 8;
                        $red = (int)($i / 8);


                        echo '<div style="position:absolute;top:' . ($red * 32) . 'px;left:' . ($kolona * 32) . 'px; 
width:' . ($item_info[1] * 32) . 'px; height:' . ($item_info[2] * 32) . 'px;
background-image:url(\'images/items/box_full.gif\');">
<div style=\'width:100%;height:100%;' . $item_info[0] . '></div>
</div>';
                    }

                }
                ?>
            </div>

        </div>

        <br/>
        <div id="info" style="float:left;margin-left:8px; width:272px;"></div>
    <? } else {
        if ($_POST["submit"] == "switch") {

            $acc = secure($_SESSION["username"]);
            $warehouse = (int)$_POST["warehouse"];

            $whnumber = mssql_fetch_row(mssql_query("select number from extwarehouse where accountid='$acc'"));
            if ($warehouse != 0 && $warehouse != 1) {
                echo "<font color='#b81e1e'>Invalid warehouse selected.</font>";
            } else {
                if (($warehouse == 1 && $whnumber[0]) || ($warehouse == 0 && !$whnumber[0])) {
                    echo "<font color='#b81e1e'>This is your current warehouse.</font>";
                } else {
                    if (acc_online($acc)) {
                        echo "<font color='#b81e1e'>Your account is online.Log Off first.</font>";
                    } else {

                        $empty = '0x' . str_pad($empty, 2400, 'F');

                        $query = mssql_query("declare @it varbinary(1920); 
set @it=(select [Items] from [warehouse] where [AccountID]='$acc'); 
print @it");

                        $items = substr(mssql_get_last_message(), 2);

                        $query = mssql_query("declare @it varbinary(1920); 
set @it=(select [Items] from [extwarehouse] where [AccountID]='$acc'); 
print @it");

                        $itemsExtra = substr(mssql_get_last_message(), 2);


                        if (strlen($items) < 1) {
                            $query = mssql_query("select money from extwarehouse where accountid='$acc'");
                            if (mssql_num_rows($query) >= 1) {
                                $money = mssql_fetch_row($query);
                                mssql_query("delete from warehouse where accountid='$acc'");
                                mssql_query("insert into warehouse (accountid,items,dbversion,money) values ('$acc',$empty,'1','$money[0]')");
                            } else {
                                mssql_query("insert into warehouse (accountid,items,dbversion) values ('$acc',$empty,'1')");
                            }
                        }


                        if (strlen($itemsExtra) < 1) {
                            $query = mssql_query("select money from extwarehouse where accountid='$acc'");
                            if (mssql_num_rows($query) >= 1) {
                                $money = mssql_fetch_row($query);
                                mssql_query("delete from extwarehouse where accountid='$acc'");
                                mssql_query("insert into extwarehouse (accountid,items,dbversion,number,money) values ('$acc',$empty,'1','0','$money[0]')");
                            } else {
                                mssql_query("insert into extwarehouse (accountid,items,dbversion,number) values ('$acc',$empty,'1','0')");
                            }
                        }

                        mssql_query("update warehouse set items=0x$itemsExtra where accountid='$acc'; update extwarehouse set items=0x$items,number='$warehouse' where accountid='$acc'");
                        if ($warehouse == 1) {
                            $current = 'Extra Warehouse';
                        } else {
                            $current = 'Normal Warehouse';
                        }
                        echo "
<script type='text/javascript'>
$('#current').html('$current');
</script>
<font color='#56910f'>Warehouse switched successfully.</font>";
                    }
                }
            }
        }
    }


}


?>
