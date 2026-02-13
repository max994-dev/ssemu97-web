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
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/user/resetstats.php",
                        type: "POST",
                        data: "submit=resetstats&" + str,
                        success: function(data) {
                            $("#info").hide().html(data).fadeIn("fast");
                        }
                    });
                    return false;
                });
            });
        </script>

        <form method="POST" action="" id="form" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Reset Stats</h6>
            </div>
            <div class="card-body">
                <div class="mb-3 d-flex align-items-center gap-3">
                    <label class="form-label mb-0 text-end" style="min-width: 120px;"><? echo text_character; ?></label>
                    <select name="character" class="form-select flex-fill">
                        <?
                        $query = mssql_query("SELECT Name,Leveluppoint FROM Character WHERE AccountID='" . secure($_SESSION["username"]) . "'");
                        echo " <option value='SelectCharacter'>" . text_select_character . "</option>";
                        while ($result = mssql_fetch_array($query)) {
                            echo "<option value='$result[Name]'>$result[Name] - " . text_leveluppoints . ": [$result[Leveluppoint]]</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="submit" class="btn btn-primary">Reset Stats</button>
                </div>
                <div class="mt-3" style="height:20px;line-height:20px;" id="info"></div>
            </div>
        </form>
        <!--
        <div class="infoy125">
            <? echo text_resetstatsinfo1; ?>:<br/>
            <? echo text_resetstatsinfo2; ?>
        </div>
        -->
<? } else {
        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);

        $query = mssql_query("select name from Character WHERE Name='$name' and accountid='$acc'");
        if (mssql_num_rows($query) < 1) {
            echo "<font color='#b81e1e'>Select Character.</font>";
        } else {
            if (acc_online($acc)) {
                echo "<font color='#b81e1e'>Your account is online.Log Off first.</font>";
            } else {
                resetCharacterStats($acc, $name);

                echo "<font color='#56910f'>Your stats were successfully reseted.</font>";
            }
        }
    }
}

?>
