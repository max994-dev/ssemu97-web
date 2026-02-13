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
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/user/ontime.php",
                        type: "POST",
                        data: "submit=ontime&" + str,
                        success: function (data) {
                            $("#info").hide().html(data).fadeIn("fast");
                        }
                    });

                    return false;
                });
            });
        </script>

        <form method="POST" action="" id="form">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Online time for credits</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3 text-center">
                                <?
                                $row = mssql_fetch_row(mssql_query("SELECT OnlineMinutes FROM memb_stat WHERE memb___id='" . secure($_SESSION["username"]) . "'"));

                                $min = $row[0] % 60;
                                $hours = floor($row[0] / 60) % 24;
                                $days = floor($row[0] / 1440);

                                if ($min == 1) {
                                    $min .= " minute";
                                } else {
                                    if ($min > 1) {
                                        $min .= " minutes";
                                    } else {
                                        $min = "";
                                    }
                                }

                                if ($hours == 1) {
                                    $hours .= " hour";
                                } else {
                                    if ($hours > 1) {
                                        $hours .= " hours";
                                    } else {
                                        $hours = "";
                                    }
                                }

                                if ($days == 1) {
                                    $days .= " day";
                                } else {
                                    if ($days > 1) {
                                        $days .= " days";
                                    } else {
                                        $days = "";
                                    }
                                }
                                if ($days == "" && $min == "" && $hours == "") {
                                    ?>
                                    <span>Online Time: 0 minutes</span>
                                    <?php
                                } else {
                                    ?>
                                    <span>Online Time: <?= $days ?>             <?= $hours ?>             <?= $min ?></span>
                                    <?php
                                }
                                ?>
                            </div>
                            <div class="mb-3 text-center">
                                <span>You have <?= $credits ?> credits</span>
                            </div>
                            <div class="mb-3 d-flex justify-content-center">
                                <button type="submit" class="btn btn-primary" name="submit" value="exchange">Exchange</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    <? } else {

        $acc = secure($_SESSION["username"]);
        $row = mssql_fetch_row(mssql_query("SELECT OnlineMinutes FROM memb_stat WHERE memb___id='" . $acc . "'"));
        $onlineMinutes = $row[0];
        $credits = floor($onlineMinutes / 10);
        $time = $credits * 10;
        // Add credits: ensure record exists, then update (matches XCredits stored procedure logic)
        mssql_query("IF ((SELECT COUNT(*) FROM MEMB_CREDITS WHERE memb___id='$acc') != 1) INSERT INTO MEMB_CREDITS (memb___id, credits) VALUES ('$acc', 0); UPDATE MEMB_CREDITS SET credits = credits + $credits WHERE memb___id = '$acc'");
        mssql_query("update memb_stat set onlineminutes=onlineminutes-$time where memb___id='$acc'");
        echo "<p class='text-success'>You successfully exchanged $time minutes for $credits credits.</p>";
    }
} else {
    echo "<p class='text-danger'>You are not logged in.</p>";
}
?>