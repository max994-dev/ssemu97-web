<?
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {
                $('#form').submit(function () {
                    var name = $("select[name='character']").val();
                    if (name == "SelectCharacter") showMessage('message', 'error', 'Select Character.');
                    else {
                        var str = $(this).serialize();
                        $.ajax({
                            url: "mods/characters/clearpk.php",
                            type: "POST",
                            data: "submit=clearpk&" + str,
                            success: function (data) {
                                showMessage('message', data.code, data.message);
                            }
                        });
                    }
                    return false;
                });
            });
        </script>

        <form method="POST" action="" id="form" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold"><? echo text_clearcharpk; ?></h6>
            </div>
            <div class="card-body">
                <div class="mb-3 d-flex align-items-center gap-3">
                    <label class="form-label mb-0 text-end" style="min-width: 120px;"><? echo text_character; ?></label>
                    <select name="character" class="form-select flex-fill">
                        <?
                        $query = mssql_query("SELECT Name,pkcount FROM Character WHERE AccountID='" . secure($_SESSION["username"]) . "'");
                        echo " <option value='SelectCharacter'>" . text_select_character . "</option>";
                        while ($result = mssql_fetch_array($query)) {
                            echo "<option value='$result[Name]'>$result[Name] - PK Count: [$result[pkcount]]</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="submit" class="btn btn-primary">Clear PK Status</button>
                </div>
                <div class="mt-3" style="height:20px;line-height:20px;" id="message"></div>
            </div>
        </form>
        <div class="infoy50">
            <? echo text_clearpkinfo; ?>
        </div>

    <? } else {
        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);

        $query = mssql_query("select pklevel,money from Character WHERE Name='$name' and accountid='$acc'");
        if (mssql_num_rows($query) < 1) {
            ?>
            <p class="mb-1 text-danger">Select Character.</p>
        <?php
        } else {
            $row = mssql_fetch_row($query);
            $money = $row[1] - $blackmu['pk_reset_cost'];
            if (acc_online($acc)) {
                ?>
                <p class="mb-1 text-danger">Your account is online.Log Off first.</p>
            <?php
            } elseif ($row[0] <= 3) {
                ?>
                <p class="mb-1 text-danger">Your character is not a killer.</p>
            <?php
            } elseif ($money < 0) {
                ?>
                <p class="mb-1 text-danger">You need <?= number_format($blackmu['pk_reset_cost']) ?> zen to clear your kills.</p>
            <?php
            } else {
                mssql_query("update character set pklevel='3',pktime='0',pkcount='0',money='$money' WHERE Name='$name' and accountid='$acc'");
                ?>
                <p class="mb-1 text-success">Your kills were successfully cleared.</p>
            <?php
            }
        }
    }
}

?>
