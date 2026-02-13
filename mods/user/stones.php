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
                    if (name == "SelectCharacter") $("#info").hide().html("<font color='#b81e1e'>Select Character.</font>").fadeIn("fast");
                    else if (confirm("Are you sure you want to exchange all stones from character " + name + "?")) {
                        var str = $(this).serialize();
                        $.ajax({
                            url: "mods/user/stones.php",
                            type: "POST",
                            data: "submit=stones&" + str,
                            success: function (data) {
                                $("#info").hide().html(data).fadeIn("fast");
                            }
                        });
                    }
                    return false;
                });
            });
        </script>

        <div class="card">
            <div class="card-header">Stones/Credits Exchange</div>
            <div class="card-body">
                <form method="POST" action="" id="form">
                    <div class="mb-3">
                        <select name="character" class="form-select">
                            <option value="SelectCharacter"><?= text_select_character ?></option>
                            <?php
                            $query = mssql_query("SELECT Name,stones FROM Character WHERE AccountID='" . secure($_SESSION["username"]) . "'");
                            while ($result = mssql_fetch_array($query)) {
                                echo '<option value="' . htmlspecialchars($result['Name']) . '">' . htmlspecialchars($result['Name']) . ' - Stones: [' . stones($result["Name"]) . '] Exchanged: [' . $result["stones"] . ']</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3 text-center">
                        <button name="submit" value="stones" type="submit" class="btn btn-primary">Exchange Stones</button>
                    </div>
                    <div class="mb-3" id="info"></div>
                </form>
            </div>
        </div>

    <? } else {

        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);


        $query = mssql_query("select name from Character WHERE Name='$name' and accountid='$acc'");
        if (mssql_num_rows($query) < 1) {
            ?>
            <div class="alert alert-danger"><?= text_select_character ?></div>
            <?php
        } elseif (acc_online($acc)) {
            ?>
            <div class="alert alert-danger">Your account is online.Log Off first.</div>
            <?php
        } elseif (stones($name) < 1) {
            ?>
            <div class="alert alert-danger">Character <?= $name ?> doesn't have any stones.</div>
            <?php
        } else {
            $stones = stones($name, true);
            // $dupedStones=dupedStoneCount($name);
            $credits = $stones * 20;
            // mssql_query("update memb_info set exception='1' where exception='0' and memb___id='$acc'");
            // Add credits: ensure record exists, then update (matches XCredits stored procedure logic)
            mssql_query("IF ((SELECT COUNT(*) FROM MEMB_CREDITS WHERE memb___id='$acc') != 1) INSERT INTO MEMB_CREDITS (memb___id, credits) VALUES ('$acc', 0); UPDATE MEMB_CREDITS SET credits = credits + $credits WHERE memb___id = '$acc'");
            mssql_query("update character set stones=stones+$stones where name='$name' and accountid='$acc'");

            // if($dupedStones)echo "<div style='color:#b81e1e'>WARNING: $dupedStones stones were deleted from your inventory because they are dupped or invalid.</div>";
            if ($stones) {
                ?>
                <div class="alert alert-success"><b><?= $stones ?></b> stones were successfully exchanged for <b><?= $credits ?></b>
                    credits!</div>
                <?php
            }

        }


    }


} ?>