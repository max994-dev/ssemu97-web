<?

die('This option is disabled.');

require(__DIR__ . "/../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function() {

                $('#form').submit(function() {
                    var name = $("select[name='character']").val();
                    if (name == "SelectCharacter") $("#info").hide().html("<font color='#b81e1e'>Select Character.</font>").fadeIn("fast");
                    else if (confirm("Are you sure you want to import all rena from character " + name + "?")) {
                        var str = $(this).serialize();
                        $.ajax({
                            url: "mods/user/rena.php",
                            type: "POST",
                            data: "submit=rena&" + str,
                            success: function(data) {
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
                    <td colspan="2">Rena Import</td>
                </tr>
                <tr class="alt1">
                    <td><? echo text_character; ?>:</td>
                    <td><select name="character">
                            <?
                                    $query = mssql_query("SELECT Name,stones FROM Character WHERE AccountID='" . secure($_SESSION["username"]) . "'");
                                    echo " <option value='SelectCharacter'>" . text_select_character . "</option>";
                                    while ($result = mssql_fetch_array($query)) {
                                        echo "<option value='$result[Name]'>$result[Name] - Rena in inventory: [" . rena($result["Name"]) . "]</option>";
                                    }
                                    ?>
                        </select></td>
                </tr>
            </table>
            <div style="min-height:20px;line-height:20px;" id="info"></div>
            <div><button type="submit" class="btn btn-primary">Import Rena to Web</button></div>
        </form>
        <div class="infoy50">
            You can import rena from your character to the web and then you can upgrade your items.
        </div>
<? } else {
        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);

        $query = mssql_query("select name from Character WHERE Name='$name' and accountid='$acc'");
        if (mssql_num_rows($query) < 1) {
            echo "<font color='#b81e1e'>Select Character.</font>";
        } elseif (acc_online($acc)) {
            echo "<font color='#b81e1e'>Your account is online.Log Off first.</font>";
        } elseif (rena($name) < 1) {
            echo "<font color='#b81e1e'>Character $name doesn't have rena.</font>";
        } else {
            $rena = rena($name, true);
            // $dupedRena=dupedRenaCount($name);
            mssql_query("update memb_info set rena=rena+$rena where memb___id='$acc'");
            $total_rena = mssql_fetch_row(mssql_query("select rena from memb_info where memb___id='$acc'"));

            // if($dupedRena)echo "<div style='color:#b81e1e'>WARNING: $dupedRena renas were deleted from your inventory because they are dupped or invalid.</div>";
            if ($rena) {
                echo "<div style='color:#56910f'><b>$rena</b> renas were successfully imported to web. Now you have $total_rena[0] rena!</div>";
            }
        }
    }
}

?>
