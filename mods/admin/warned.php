<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
language();

if (admin_code()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">

            $(function () {

                $("form[name='remove']").submit(function () {
                    if (confirm("Are you sure you want remove this warn?")) {
                        var tr = $(this).parent().parent();
                        var str = $(this).serialize();
                        $.ajax({
                            url: "mods/admin/warned.php",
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
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Warned Characters</h6>
            </div>
            <div class="card-body">
                <table class="table table-dark table-striped">
                    <thead>
                        <tr>
                            <td>#</td>
                            <td><?= text_character ?></td>
                            <td>Warning</td>
                            <td>Reason for warning</td>
                            <td>Warned by</td>
                            <td><i class="fas fa-trash"></i></td>
                        </tr>
                    </thead>
                    <tbody>
                        <?php



                        $query = mssql_query("SELECT Name,warning,reason1,reason2,reason3,who1,who2,who3 FROM warnings ORDER BY warning DESC, name ASC");
                        for ($i = 0; $i < mssql_num_rows($query); ++$i) {
                            $row = mssql_fetch_row($query);

                            if ($row[1] == 1) {
                                $warning = "33%";
                                $reason = "1. $row[2]";
                                $who = "1. $row[5]";
                            } elseif ($row[1] == 2) {
                                $warning = "66%";
                                $reason = "1. $row[2]<br/>2. $row[3]";
                                $who = "1. $row[5]<br/>2. $row[6]";
                            } elseif ($row[1] == 3) {
                                $warning = "100%";
                                $reason = "1. $row[2]<br/>2. $row[3]<br/>3. $row[4]";
                                $who = "1. $row[5]<br/>2. $row[6]<br/>3. $row[7]";
                            }

                            if ($i % 2 == 0) {
                                $class = "alt1";
                            } else {
                                $class = "alt2";
                            }
                            ?>

                            <tr class="<?= $class ?>">
                                <td><?= ($i + 1) ?>.</td>
                                <td><a href="?page=characters&name=<?= urlencode($row[0]) ?>" class="<?= getHoFColor($row[0]) ?>"><?= $row[0] ?></a></td>
                                <td><?= $warning ?></td>
                                <td style="text-align:left;"><?= $reason ?></td>
                                <td style="text-align:left;"><?= $who ?></td>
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
        WebLog($_SESSION["username"], "WarnedCharacters", "Remove character $name from warned list.");
        mssql_query("delete from warnings where name='$name'");
    }


}
?>