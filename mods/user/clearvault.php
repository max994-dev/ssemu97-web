<?
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");

die("<font color=red style='font-size: 10pt'><b>This option is currently disabled.</b></font>");

language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {
                $('#form').submit(function () {
                    var pass = $("input[name='password']").val();
                    if (pass.length < 1) $("#info").hide().html("<font color='#b81e1e'>Enter Password.</font>").fadeIn("fast");
                    else if (confirm("Are you sure you want to clear your vault?")) {
                        var str = $(this).serialize();
                        $.ajax({
                            url: "mods/user/clearvault.php",
                            type: "POST",
                            data: "submit=clearvault&" + str,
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
                    <td colspan="2"><? echo text_clear_vault; ?> </td>
                </tr>
                <tr class="alt1">
                    <td><? echo text_password; ?> :</td>
                    <td><input type="password" name="password"  maxlength="10"/></td>
                </tr>
            </table>
            <div style="height:20px;line-height:20px;" id="info"></div>
            <div><button type="submit" class="btn btn-primary">Clear Vault</button></div>
        </form>
        <div class="infoy50">
            <? echo text_clear_vaultinfo; ?>
        </div>
    <? } else {

        $acc = secure($_SESSION["username"]);

        if (!preg_match('/^([a-zA-Z0-9\-\_\!\@\#\$\%\^\&\*\(\)\{\}\~\[\]])+$/', $_POST["password"])) {
            echo "<font color='#b81e1e'>Password contain forbidden characters.</font>";
        } else {
            if (strlen($_POST["password"]) < 1 || strlen($_POST["password"]) > 10) {
                echo "<font color='#b81e1e'>Password does not match the specifed length.</font>";
            } else {

                $pass = secure($_POST["password"]);
                if ($blackmu['md5'] == 0) {
                    $query = mssql_query("select memb___id,memb__pwd from memb_info where memb___id='$acc' and memb__pwd='$pass'");
                } elseif ($blackmu['md5'] == 1) {
                    $query = mssql_query("select memb___id,memb__pwd from memb_info where memb___id='$acc' and memb__pwd=[dbo].[fn_md5]('$pass','$acc')");
                }

                if (mssql_num_rows($query) < 1) {
                    echo "<font color='#b81e1e'>Wrong Password.</font>";
                } else {
                    mssql_query("UPDATE warehouse SET [items]=CONVERT(varbinary(2400), null) WHERE accountid='$acc'");

                    echo " <font color='#56910f'>Your vault was successfully cleared.</font>";

                }

            }
        }
    }

}


?>
