<?
require(__DIR__ . "/../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");

die("<font color=red style='font-size: 10pt'><b>This option is currently disabled.</b></font>");

language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {
                $('#form').submit(function () {
                    var name = $("select[name='character']").val();
                    var password = $("input[name='password']").val();
                    if (name == "SelectCharacter") $("#info").hide().html("<font color='#b81e1e'>Select Character.</font>").fadeIn("fast");
                    else if (password.length < 1) $("#info").hide().html("<font color='#b81e1e'>Enter Password.</font>").fadeIn("fast");
                    else if (confirm("Are you sure you want to clear " + name + "'s inventory?")) {
                        var str = $(this).serialize();
                        $.ajax({
                            url: "mods/user/clearinventory.php",
                            type: "POST",
                            data: "submit=clearinventory&" + str,
                            success: function (data) {
                                $("#info").hide().html(data).fadeIn("fast");
                            }
                        });
                    }
                    return false;
                });
            });
        </script>

        <form method="POST" action="" id="form">
            <table class="table table-dark" cellspacing="0" cellpadding="0" border="0" width="300">
                <tr class="head">
                    <td colspan="2"><? echo text_clear_inv; ?> </td>
                </tr>
                <tr class="alt1">
                    <td><? echo text_character; ?>:</td>
                    <td><select name="character">
                            <?
                            $query = mssql_query("SELECT Name FROM Character WHERE AccountID='" . secure($_SESSION["username"]) . "'");
                            echo " <option value='SelectCharacter'>" . text_select_character . "</option>";
                            while ($result = mssql_fetch_array($query)) {
                                echo "<option value='$result[Name]'>$result[Name]</option>";
                            }
                            ?>
                        </select></td>
                </tr>
                <tr class="alt2">
                    <td><? echo text_password; ?>:</td>
                    <td><input type="password" name="password"  maxlength="10"/></td>
                </tr>
            </table>
            <div style="height:20px;line-height:20px;" id="info"></div>
            <div><button type="submit" class="btn btn-primary">Clear Inventory</button></div>
        </form>
        <div class="infoy50">
            <? echo text_clearinvinfo; ?>
        </div>
    <? } else {

        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);

        if (strlen($_POST["password"]) < 1 || strlen($_POST["password"]) > 10) {
            echo "<font color='#b81e1e'>Password does not match the specifed length.</font>";
        } else {
            if (!preg_match('/^([a-zA-Z0-9\-\_\!\@\#\$\%\^\&\*\(\)\{\}\~\[\]])+$/', $_POST["password"])) {
                echo "<font color='#b81e1e'>Password contain forbidden characters.</font>";
            } else {

                $pass = secure($_POST["password"]);
                if ($blackmu['md5'] == 0) {
                    $accountInfo = mssql_query("select memb___id,memb__pwd from memb_info where memb___id='$acc' and memb__pwd='$pass'");
                } elseif ($blackmu['md5'] == 1) {
                    $accountInfo = mssql_query("select memb___id,memb__pwd from memb_info where memb___id='$acc' and memb__pwd=[dbo].[fn_md5]('$pass','$acc')");
                }

                $query = mssql_query("select name from Character WHERE Name='$name' and accountid='$acc'");
                if (mssql_num_rows($query) < 1) {
                    echo "<font color='#b81e1e'>Select Character.</font>";
                } else {
                    if (mssql_num_rows($accountInfo) < 1) {
                        echo "<font color='#b81e1e'>Wrong Password.</font>";
                    } else {
                        mssql_query("UPDATE Character SET [inventory]=CONVERT(varbinary(1560), null) WHERE Name='$name' and accountid='$acc'");

                        echo " <font color='#56910f'>Your inventory was successfully cleared.</font>";

                    }
                }
            }
        }

    }
}


?>
