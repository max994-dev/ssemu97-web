<?
die('This option is disabled.');

require(__DIR__ . "/../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {

                $('#form').submit(function () {
                    var str = $(this).serialize();

                    $('#info').empty().html("<img src='images/loading.gif' alt='' /> <br/>Checking for dupped items. This can take a few seconds.");
                    $.ajax({
                        url: "mods/user/checkfordupeditems.php",
                        type: "POST",
                        data: "submit=checkfordupeditems&" + str,
                        success: function (data) {
                            $("#info").hide().html(data).fadeIn("fast");
                        }
                    });

                    return false;
                });
            });
        </script>

        <form method="POST" action="" id="form">
            <table class="table table-dark" cellspacing="0" cellpadding="0" border="0" width="300">
                <tr class="head">
                    <td colspan="2">Check for duped items</td>
                </tr>
                <tr class="alt1">
                    <td><? echo text_character; ?>:</td>
                    <td><input name="character" type="text" maxlength="10" /></td>
                </tr>
            </table>
            <div><button type="submit" class="btn btn-primary">Check</button></div>
            <div style="margin-top:10px;" id="info"></div>
        </form>
        <div class="infoy50">
            С тази функция по име на герой можете да откриете дали има дупени предмети в героя, неговия акаунт и дугите
            герои в акаунта.<br /><br />
            В никакав случай не разменяйте предмети с дупери!<br /><br />
            Дупените предмети се изтриват периодично и не се възстановяват!
        </div>
    <? } else {
        $name = secure($_POST["character"]);


        $query = mssql_query("select name,accountid from Character WHERE Name='$name'");
        if (empty($name)) {
            echo "<font color='#b81e1e'>Enter character name.</font>";
        } elseif (mssql_num_rows($query) < 1) {
            echo "<font color='#b81e1e'>Character with name $name was not found.</font>";
        } else {
            $row = mssql_fetch_row($query);
            $duped_items = check_item_account($row[1]);
            $count = count($duped_items);
            if ($count < 1) {
                echo "<font color='#56910f'>There are totally 0 duped items found in $row[0]'s account!</font>";
            } else {
                if (mssql_num_rows(mssql_query("select name from dupers where name='$row[0]'")) < 1) {
                    mssql_query("insert into dupers (name,count,time) values ('$row[0]','$count','" . time() . "')");
                } else {
                    mssql_query("update dupers set name='$row[0]',count='$count',time='" . time() . "' where name='$row[0]'");
                }
                ?>

                <font color="#b81e1e"><b>There are totally $count duped items found in $row[0]'s account!<br /> Don't trade with this
                        player!!!</b></font> <br /><br />
                <table class="table table-dark" width='400'>
                    <tr class="head">
                        <td>#</td>
                        <td>Item</td>
                        <td>Found in</td>
                    </tr>
                    <?php

                    foreach ($duped_items as $i => $value) {
                        $itemInfo = itemInfo($value["itemhex"]);
                        ?>
                        <tr class="alt1">
                            <td><?= ($i + 1) ?>.</td>
                            <td>
                                <div><?= $itemInfo['item'] ?></div>
                            </td>
                            <td><?= ($value['where'] ? ($value['where'] == "1" ? "Extra Warehouse" : "<a
                                    href='#!characters#character#$value[where]'>$value[where]</a>") : "Warehouse") ?>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                </table>
                <?php
            }
        }
    }
}
?>