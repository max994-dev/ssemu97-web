<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

if (admin_code()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">

            $(function () {

                $("form[name='remove']").submit(function () {
                    if (confirm("Are you sure you want remove this ban?")) {
                        var tr = $(this).parent().parent();
                        var str = $(this).serialize();
                        $.ajax({
                            url: "mods/admin/banned.php",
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
        <?
        //Remove Expired bans
        mssql_query("UPDATE dbo.desban SET bantime='" . time() . "'");
        $query = mssql_query("SELECT name,bantime,unbantime FROM desban");

        while ($row = mssql_fetch_row($query)) {
            if ($row[1] >= $row[2]) {
                mssql_query("delete from dbo.desban where name='$row[0]'");
                mssql_query("update dbo.character set ctlcode='0' where name='$row[0]'");
                mssql_query("delete from  dbo.warnings where name='$row[0]'");
            }
        }
        //End Remove Expired bans
        ?>

        <div class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Banned Characters</h6>
            </div>
            <div class="card-body">
                <table class="table table-dark table-striped">
                    <thead>
                        <tr>
                            <td>#</td>
                            <td>
                                <?= text_character ?>
                            </td>
                            <td>Banned by</td>
                            <td>Banned for</td>
                            <td>Remaining time</td>
                            <td>Screen</td>
                            <td>Reason</td>
                            <td>Banned by</td>
                            <td><i class="fas fa-trash"></i></td>
                        </tr>
                    </thead>
                    <tbody>
                        <?php

                        $query = mssql_query("SELECT name FROM character WHERE ctlcode='1' ORDER BY name DESC");
                        for ($i = 0; $i < mssql_num_rows($query); ++$i) {
                            $row = mssql_fetch_row($query);
                            $info = mssql_fetch_row(mssql_query("select Name,vbantime,vunbantime,reason,bdays,bantime,unbantime,who,screen1,screen2,screen3 from desban where name='$row[0]'"));

                            $remain = explode('.', ($info[6] - $info[5]) / 3600, '2');

                            $screen1 = "";
                            $screen2 = "";
                            $screen3 = "";
                            if (strlen($info[8]) > 2) {
                                $screen1 = "<a href='$info[8]'>Screen1</a>";
                            }
                            if (strlen($info[9]) > 2) {
                                $screen2 = "<a href='$info[9]'>Screen2</a>";
                            }
                            if (strlen($info[10]) > 2) {
                                $screen3 = "<a href='$info[10]'>Screen3</a>";
                            }

                            if (strlen($info[8]) < 2 && strlen($info[9]) < 2 && strlen($info[10]) < 2) {
                                $screen1 = "N/A";
                            }

                            if ($i % 2 == 0) {
                                $class = "alt1";
                            } else {
                                $class = "alt2";
                            }
                            ?>

                            <tr class="<?= $class ?>" id="<?= $row[0] ?>">
                                <td><?= ($i + 1) ?>.</td>
                                <td><a href="?page=characters&name=<?= urlencode($row[0]) ?>" class="<?= getHoFColor($row[0]) ?>"><?= $row[0] ?></a></td>
                                <td><?= $info[1] ?></td>
                                <td><?= $info[4] ?> days</td>
                                <td><?= $remain[0] ?> hours</td>
                                <td><?= $screen1 ?>             <?= $screen2 ?>             <?= $screen3 ?></td>
                                <td><a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="<?= $info[3] ?>">View</a>
                                </td>
                                <td><?= $info[7] ?></td>
                                <td>
                                    <form method="POST" name="remove" action="" class="d-inline">
                                        <input name="name" type="hidden" value="<?= $row[0] ?>" />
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
    <?
    } else {

        $name = secure($_POST['name']);
        WebLog($_SESSION["username"], "BannedCharacters", "Remove character $name from banned list.");
        mssql_query("delete from desban where name='$name'");
        mssql_query("update character set ctlcode='0' where name='$name'");
        mssql_query("delete from warnings where name='$name'");
    }


}
?>