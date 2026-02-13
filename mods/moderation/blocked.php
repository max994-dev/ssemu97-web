<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();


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
        <h6 class="mb-0 text-uppercase fw-bold"><?= text_blocked ?></h6>
    </div>
    <div class="card-body">
        <table class="table table-dark table-striped">
            <thead>
                <tr>
                    <td>#</td>
                    <td><?= text_account ?></td>
                    <td><?= text_blocked_on ?></td>
                    <td><?= text_blocked_for ?></td>
                    <td><?= text_remaining_time ?></td>
                    <td><?= text_reason ?></td>
                    <td><?= text_blocked_by ?></td>
                </tr>
            </thead>
            <tbody>
                <?php
                $query = mssql_query("SELECT memb___id FROM memb_info WHERE bloc_code='1' ORDER BY memb___id DESC");
                for ($i = 0; $i < mssql_num_rows($query); ++$i) {
                    $row = mssql_fetch_row($query);
                    $info = mssql_fetch_row(mssql_query("select account,vbantime,vunbantime,reason,bdays,bantime,unbantime,who from banacc where account='$row[0]'"));

                    $remain = explode('.', ($info[6] - $info[5]) / 3600, '2');
                    ?>
                    <tr>
                        <td><?= ($i + 1) ?>.</td>
                        <td><a href="?page=user/account&name=<?= urlencode($row[0]) ?>"><?= $row[0] ?></a></td>
                        <td><?= $info[1] ?></td>
                        <td><?= $info[4] ?> <?= text_days ?></td>
                        <td><?= $remain[0] ?> <?= text_hours ?></td>    
                        <td><a href="#" data-bs-toggle="tooltip" data-bs-placement="top"
                                title="<?= htmlspecialchars($info[3]) ?>"><?= text_view ?></a></td>
                        <td><?= $info[7] ?></td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>
</div>