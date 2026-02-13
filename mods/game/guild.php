<?php
$guildName = isset($_GET['name']) ? secure(urldecode($_GET['name'])) : '';

if (empty($guildName)) {
    echo '<div class="alert alert-warning">Guild name not provided.</div>';
    exit;
}

$guild = $guildName;
$query = mssql_query("SELECT g_name,g_mark,g_score,g_master from guild where g_name='$guild'");
$guild_check = mssql_num_rows($query);

if ($guild_check > 0) {
    $info = mssql_fetch_row($query);
    $logo = urlencode(bin2hex($info[1]));

    $gmembers = mssql_query("SELECT name from guildmember where g_name='$info[0]'");
    $gmembers_count = mssql_num_rows($gmembers);
    ?>
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0 text-uppercase fw-bold text-center">Guild Info</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-3 d-flex justify-content-end align-items-center">
                    <img src="mods/rankings/decode.php?decode=<?= $logo ?>" class="img-fluid w-75" />
                </div>
                <div class="col-9">
                    <ul class="list-group">
                        <li class="list-group-item">
                            Guild Name:
                            <span class="fw-bold"><?= $info[0] ?></span>
                        </li>
                        <li class="list-group-item">
                            Guild Score:
                            <span class="fw-bold"><?= $info[2] ?></span>
                        </li>
                        <li class="list-group-item">
                            Guild Master:
                            <span class="fw-bold">
                                <i class="<?= getHofBadge($info[3]) ?> me-1"></i>
                                <a
                                    href='?page=character/character&name=<?= urlencode($info[3]) ?>'><?= htmlspecialchars($info[3]) ?></a>
                            </span>
                        </li>
                        <li class="list-group-item">
                            Guild Members:
                            <span class="fw-bold"><?= $gmembers_count ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <br />
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0 text-uppercase fw-bold text-center">Guild Members</h5>
        </div>
        <div class="card-body">
            <table class="table table-dark" border="0" cellpadding="2" cellspacing="2">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Level</th>
                        <th>Resets</th>
                        <th>Class</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    for ($i = 0; $i < mssql_num_rows($gmembers); ++$i) {
                        $charname = mssql_fetch_row($gmembers);
                        $rank = $i + 1;
                        $row = mssql_fetch_row(mssql_query("select name,clevel,resets,class,accountid from character where name='$charname[0]'"));
                        if (!char_online($row[0])) {
                            $status[0] = '<img src="' . asset("images/OFFLINE.GIF") . '" width=12 height=12 alt=""></center>';
                        }
                        if (char_online($row[0])) {
                            $status[0] = '<img src="' . asset("images/ONLINE.GIF") . '" width=12 height=12 alt=""></center>';
                        }
                        ?>
                        <tr>
                            <td><?= $rank ?></td>
                            <td>
                                <i class="<?= getHofBadge($row[0]) ?> me-1"></i>
                                <a
                                    href='?page=character/character&name=<?= urlencode($row[0]) ?>'><?= htmlspecialchars($row[0]) ?></a>
                            </td>
                            <td><?= $row[1] ?></td>
                            <td><?= $row[2] ?></td>
                            <td><?= decode_class($row[3]) ?></td>
                            <td><?= $status[0] ?></td>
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
    ?>
    <div class="alert alert-warning">Guild not found.</div>
    <?php
}
?>