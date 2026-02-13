<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

if (admin_code() >= 1) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">

            $(function () {

                $("form[name='remove']").submit(function () {
                    if (confirm("Are you sure you want remove this block?")) {
                        var tr = $(this).parent().parent();
                        var str = $(this).serialize();
                        $.ajax({
                            url: "mods/admin/blocked.php",
                            type: "POST",
                            data: "submit=remove&" + str,
                            success: function (data) {
                                tr.remove();
                            }
                        });

                    }
                    return false;

                });

            });
        </script>
        <?php
        //Remove Expired bans
        mssql_query("UPDATE banacc SET bantime='" . time() . "'");
        $query = mssql_query("SELECT account,bantime,unbantime FROM banacc");

        while ($row = mssql_fetch_row($query)) {
            if ($row[1] >= $row[2]) {
                mssql_query("delete from banacc where account='$row[0]'");
                mssql_query("update memb_info set bloc_code='0' where memb___id='$row[0]'");
            }
        }
        //End Remove Expired bans
        ?>
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Blocked Accounts</h6>
            </div>
            <div class="card-body">
                <table class="table table-dark table-striped">
                    <thead>
                        <tr>
                            <td>#</td>
                            <td><?= text_account ?></td>
                            <td>Banned by</td>
                            <td>Banned for</td>
                            <td>Remaining time</td>
                            <td>Reason</td>
                            <td>Banned by</td>
                            <td><i class="fas fa-trash"></i></td>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = mssql_query("SELECT memb___id FROM memb_info WHERE bloc_code='1' ORDER BY memb___id DESC");
                        for ($i = 0; $i < mssql_num_rows($query); ++$i) {
                            $row = mssql_fetch_row($query);
                            $info = mssql_fetch_row(mssql_query("select account,vbantime,vunbantime,reason,bdays,bantime,unbantime,who from banacc where account='$row[0]'"));

                            $remain = explode('.', ($info[6] - $info[5]) / 3600, '2');


                            if ($i % 2 == 0) {
                                $class = "alt1";
                            } else {
                                $class = "alt2";
                            }
                            ?>
                            <tr class="<?= $class ?>">
                                <td><?= ($i + 1) ?>.</td>
                                <td><?= $row[0] ?></td>
                                <td><?= $info[1] ?></td>
                                <td><?= $info[4] ?> days</td>
                                <td><?= $remain[0] ?> hours</td>
                                <td><?= $info[3] ?></td>
                                <td><?= $info[7] ?></td>
                                <td>
                                    <form method="POST" name="remove" action="" class="d-inline">
                                        <input name="acc" type="hidden" value="<?= $row[0] ?>" />
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php
                        }


                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php
    } else {

        $acc = secure($_POST['acc']);
        WebLog($_SESSION["username"], "BlockedAccounts", "Remove account $acc from blocked list.");
        mssql_query("delete from banacc where account='$acc'");
        mssql_query("update memb_info set bloc_code='0' where memb___id='$acc'");
    }


}
?>