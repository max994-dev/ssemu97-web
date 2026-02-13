<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

?>
<div class="card">
    <div class="card-header">
        <h5 class="mb-0 text-uppercase fw-bold text-center">Guilds</h5>
    </div>
    <div class="card-body">
        <table class="table table-dark table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th><? echo text_guild_name; ?></th>
                    <th><? echo text_score; ?></th>
                    <th><? echo text_gmaster; ?></th>
                    <th><? echo text_members; ?></th>
                    <th><? echo text_symbol; ?></th>
                </tr>
            </thead>
            <tbody>
                <?php

                $query = mssql_query("SELECT TOP 100 * FROM guild ORDER BY G_score DESC");
                for ($i = 0; $i < mssql_num_rows($query); ++$i) {
                    $row = mssql_fetch_row($query);
                    if ($row[2] == null) {
                        $row[2] = "0";
                    }
                    $row2 = mssql_fetch_row(mssql_query("Select count(*) from GuildMember where G_name='$row[0]'"));
                    $logo = urlencode(bin2hex($row[1]));

                    ?>

                    <tr>
                        <td><?php echo ($i + 1); ?>.</td>
                        <td><a href="?page=guild/guild&name=<?= urlencode($row[0]) ?>"
                                class="guild-link"><?= $row[0]; ?></a></td>
                        <td><?= $row[2]; ?></td>
                        <td><i class="<?= getHofBadge($row[3]) ?> me-1"></i>
                            <a href="?page=character/character&name=<?= urlencode($row[3]) ?>"
                                class="<?= getHoFColor($row[3]) ?> guild-link"><?= $row[3]; ?></a></td>
                        <td><?= $row2[0]; ?></td>
                        <td><img src="mods/rankings/decode.php?decode=<?= $logo; ?>" height="20" width="20" alt=""></td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>
</div>