<?
die('This option is disabled.');

require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (logged()) {
    if (!isset($_POST["submit"])) { 
        ?>
        <script type="text/javascript">
            $(function () {

                $("input[name='resets']").keydown(function (event) {
                    if (event.keyCode == 46 || event.keyCode == 8 || event.keyCode == 9) {
                    }
                    else {
                        if ((event.keyCode < 48 || event.keyCode > 57) && (event.keyCode < 96 || event.keyCode > 105 )) {
                            event.preventDefault();
                        }
                    }
                });

                $('#form').submit(function () {
                    var name = $("select[name='character']").val();
                    var resets = $("input[name='resets']").val();
                    if (name == "SelectCharacter") $("#info").hide().html("<font color='#b81e1e'>Select Character.</font>").fadeIn("fast");
                    else if (resets < 1) $("#info").hide().html("<font color='#b81e1e'>Enter resets value higher than 0.</font>").fadeIn("fast");
                    else if (confirm("Are you sure you want to exchange " + resets + " reset(s) from character " + name + "?")) {
                        var str = $(this).serialize();
                        $.ajax({
                            url: "mods/user/exchange.php",
                            type: "POST",
                            data: "submit=exchange&" + str,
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
                    <td colspan="2"><? echo text_crexchange; ?></td>
                </tr>
                <tr class="alt1">
                    <td><? echo text_character; ?>:</td>
                    <td><select name="character">
                            <?
                            $query = mssql_query("SELECT Name,Resets FROM Character WHERE AccountID='" . secure($_SESSION["username"]) . "'");
                            echo " <option value='SelectCharacter'>" . text_select_character . "</option>";
                            while ($result = mssql_fetch_array($query)) {
                                echo "<option value='$result[Name]'>$result[Name] - " . text_resets . ": [$result[Resets]]</option>";
                            }
                            ?>
                        </select></td>
                </tr>
                <tr class="alt2">
                    <td><? echo text_resets; ?>:</td>
                    <td><input type="text" name="resets"  maxlength="3"/></td>
                </tr>
            </table>
            <div style="height:20px;line-height:20px;" id="info"></div>
            <div><button type="submit" class="btn btn-primary">Exhange Resets</button></div>
        </form>
        <div class="infoy50">
            <? echo text_crexchangeinfo; ?>
        </div>
    <? } else {
        if (empty($_POST["resets"])) {
            $_POST["str"] = 0;
        }

        if (!preg_match('/^([0-9])+$/', $_POST["resets"])) {
            echo "<font color='#b81e1e'>Use only numbers</font>";
        } else {
            $acc = secure($_SESSION["username"]);
            $name = secure($_POST["character"]);
            $resets = secure($_POST["resets"]);


            $query = mssql_query("select resets from Character WHERE Name='$name' and accountid='$acc'");
            if (mssql_num_rows($query) < 1) {
                echo "<font color='#b81e1e'>Select Character.</font>";
            } elseif (acc_online($acc)) {
                echo "<font color='#b81e1e'>Your account is online.Log Off first.</font>";
            } elseif ($resets < 1) {
                echo "<font color='#b81e1e'>Enter resets value higher than 0.</font>";
            } else {
                $row = mssql_fetch_row($query);

                if ($row[0] - $resets < 0) {
                    echo "<font color='#b81e1e'>You are trying to exchange more resets than you have.</font>";
                } else {
                    $credits = $resets * 20;
// if($resets >=2)mssql_query("update memb_info set exception='1' where exception='0' and memb___id='$acc'");
                    // Add credits: ensure record exists, then update (matches XCredits stored procedure logic)
                    mssql_query("IF ((SELECT COUNT(*) FROM MEMB_CREDITS WHERE memb___id='$acc') != 1) INSERT INTO MEMB_CREDITS (memb___id, credits) VALUES ('$acc', 0); UPDATE MEMB_CREDITS SET credits = credits + $credits WHERE memb___id = '$acc'");
                    mssql_query("update character set resets=resets-$resets where name='$name' and accountid='$acc'");
                    echo " <font color='#56910f'><b>$resets</b> resets were successfully exchanged for <b>$credits</b> credits!</font>";
                }
            }

        }

    }


} ?>
