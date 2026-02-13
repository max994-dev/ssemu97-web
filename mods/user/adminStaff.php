<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();
?>
<div class="card">
    <div class="card-header">
        <h6 class="mb-0">Admin Staff</h6>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?php echo text_name; ?></th>
                    <th><?php echo text_level; ?></th>
                    <th><?php echo text_status; ?></th>
                    <th><?php echo text_online_before; ?></th>
                    <th>Skype</th>
                    <th>Languages</th>
                </tr>
            </thead>
            <tbody>

                <?php
                $query = mssql_query("SELECT Name,adminlevel,color,customcolor,rank,customTitle FROM Character WHERE ctlcode >='8' AND hidden < 1 ORDER BY priority DESC, adminlevel DESC,rank DESC");
                for ($i = 0; $i < mssql_num_rows($query); ++$i) {
                    $row = mssql_fetch_row($query);
                    if ($row[1] == 0.1) {
                        $row[1] = 'GM Rookie';
                    } elseif ($row[1] == 0.2) {
                        $row[1] = 'GameMaster';
                    } elseif ($row[1] == 0.5) {
                        $row[1] = 'Elite GameMaster';
                    } else {
                        $row[1] = "Administrator";
                    }

                    if ($row[3] != "0") {
                        $color = "#$row[3]";
                    } else {
                        if ($row[2] == 0) {
                            $color = "#666666";
                        }
                        if ($row[2] == 1) {
                            $color = "Red";
                        }
                        if ($row[2] == 2) {
                            $color = "Blue";
                        }
                        if ($row[2] == 3) {
                            $color = "Yellow";
                        }
                        if ($row[2] == 4) {
                            $color = "Orange";
                        }
                        if ($row[2] == 5) {
                            $color = "Green";
                        }
                        if ($row[2] == 6) {
                            $color = "White";
                        }
                        if ($row[2] == 7) {
                            $color = "Purple";
                        }
                        if ($row[2] == 8) {
                            $color = "Pink";
                        }
                    }
                    $account = mssql_fetch_row(mssql_query("select accountid from character where name='$row[0]'"));


                    $contacts = mssql_fetch_row(mssql_query("select skype,langs from memb_info where memb___id='$account[0]'"));

                    if (strlen($row[5]) > 1) {
                        $row[1] = $row[5];
                    }

                    if (strlen($contacts[0]) > 2) {
                        $skype = "<a href='skype:$contacts[0]?chat'><img src='images/skype_logo.png' alt='' /></a>";
                    } else {
                        $skype = "N/A";
                    }

                    if (!char_online($row[0])) {
                        $status = '<img src=./images/Offline.gif width=12 height=12 >';

                        if ($row[0] == "Boss") {
                            $online_before = "-";
                        } else {
                            $online_before = online_before($account[0]);
                        }


                    }
                    if (char_online($row[0])) {
                        $status = '<img src="assets/images/Online.gif" width="12" height="12" />';
                        $online_before = "online now";
                    }
                    ?>

                    <tr>
                        <td><?= ($i + 1); ?>.</td>
                        <td>
                            <i class="<?= getHofBadge($row[0]) ?> me-1"></i>
                            <a href="?page=characters/characters&name=<?= $row[0]; ?>"
                                class="<?= getHoFColor($row[0]) ?>"><?= $row[0]; ?></a>
                        </td>
                        <td>
                            <span class="badge" style="color: <?= $color; ?>;"><?= $row[1]; ?></span>
                        </td>
                        <td><?= $status; ?></td>
                        <td><?= $online_before; ?></td>
                        <td><?= $skype; ?></td>
                        <td><?= $contacts[1]; ?></td>
                    </tr>
                    <?php
                }


                ?>
        </table>
    </div>
</div>