<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/services/GeoIP2.php");
language();

$GeoIP2 = new GeoIP2();

if (admin_code() >= 1) {
    ?>
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0 text-uppercase fw-bold">Online Players</h6>
        </div>
        <div class="card-body">
            <table class="table table-dark table-striped">
                <thead>
                    <tr>
                        <td>#</td>
                        <td><?= text_account ?></td>
                        <td><?= text_character ?></td>
                        <td>IP</td>
                        <td><?= text_country ?></td>
                        <td><?= text_level ?></td>
                        <td><?= text_resets ?></td>
                        <td><?= text_class ?></td>
                        <td><?= text_server ?></td>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = mssql_query("SELECT memb___id, ConnectTM,ServerName,ip FROM MEMB_STAT WHERE Connectstat=1 ORDER BY ConnectTM DESC");
                    for ($i = 0; $i < mssql_num_rows($query); ++$i) {
                        $row = mssql_fetch_row($query);
                        $charname = mssql_fetch_row(mssql_query("Select GameIDC From AccountCharacter where Id='$row[0]'"));
                        $charinfo = mssql_fetch_row(mssql_query("Select Name,Class,MapNumber,clevel,resets From Character where Name='$charname[0]'"));

                        if ($i % 2 == 0) {
                            $class = "alt1";
                        } else {
                            $class = "alt2";
                        }
                        ?>

                        <tr class="<?= $class ?>">
                            <td><?= ($i + 1) ?>.</td>
                            <td><?= $row[0] ?></td>
                            <td><a href="?page=characters&name=<?= urlencode($charinfo[0]) ?>" class="<?= getHoFColor($charinfo[0]) ?>"><?= $charinfo[0] ?></a></td>
                            <td><?= $row[3] ?></td>
                            <td><?= ($row[3] ? $GeoIP2->getCountry($row[3]) : '') ?></td>
                            <td><?= $charinfo[3] ?></td>
                            <td><?= $charinfo[4] ?></td>
                            <td><?= decode_class($charinfo[1]) ?></td>
                            <td><?= $row[2] ?></td>
                        </tr>
                        <?php
                    }


                    ?>
                </tbody>
            </table>
        </div>
    </div>

<?
}
?>