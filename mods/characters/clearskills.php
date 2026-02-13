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
                    else if (confirm("Are you sure you want to clear " + name + "'s skills?")) {
                        var str = $(this).serialize();
                        $.ajax({
                            url: "mods/characters/clearskills.php",
                            type: "POST",
                            data: "submit=clearskills&" + str,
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
                <h6 class="mb-0 text-uppercase fw-bold"><? echo text_clear_skills; ?></h6>
            </div>
            <div class="card-body">
                <div class="mb-3 d-flex align-items-center gap-3">
                    <label class="form-label mb-0 text-end" style="min-width: 120px;"><? echo text_character; ?></label>
                    <select name="character" class="form-select flex-fill">
                        <?
                        $query = mssql_query("SELECT Name FROM Character WHERE AccountID='" . secure($_SESSION["username"]) . "'");
                        echo " <option value='SelectCharacter'>" . text_select_character . "</option>";
                        while ($result = mssql_fetch_array($query)) {
                            echo "<option value='$result[Name]'>$result[Name]</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="submit" class="btn btn-primary">Clear Skills</button>
                </div>
            </div>
        </form>
        <div class="message-container mt-3">
            <div class="message" id="message"></div>
        </div>
        <?php } else {

        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);


        $query = mssql_query("select name from Character WHERE Name='$name' and accountid='$acc'");
        if (mssql_num_rows($query) < 1) {
            ?>
            <p class="mb-1 text-danger">Select Character.</p>
        <?php
        } else {
            mssql_query("UPDATE Character SET [magiclist]=CONVERT(varbinary(180), null) WHERE Name='$name' and accountid='$acc'");

            ?>
            <p class="mb-1 text-success">Your skills were successfully cleared.</p>
        <?php

        }
    }

}


?>
