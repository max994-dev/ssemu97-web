<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();
?>

<div class="card">
    <div class="card-header">
        <h6 class="mb-0 text-uppercase fw-bold"><?= text_warned ?></h6>
    </div>
    <div class="card-body">
        <table class="table table-dark table-striped">
            <thead>
                <tr>
                    <td>#</td>
                    <td><?= text_character ?></td>
                    <td><?= text_warning ?></td>
                    <td><?= text_reason ?></td>
                    <td><?= text_warned_by ?></td>
                </tr>
            </thead>
            <tbody>
                <?php

                $query = mssql_query("SELECT Name,warning,reason1,reason2,reason3,who1,who2,who3 FROM warnings ORDER BY warning DESC");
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

                    ?>
                    <tr>
                        <td><?= ($i + 1) ?>.</td>
                        <td><a href="?page=characters&name=<?= urlencode($row[0]) ?>"
                                class="<?= getHoFColor($row[0]) ?>"><?= $row[0] ?></a></td>
                        <td><?= $warning ?></td>
                        <td><a href="#" data-bs-toggle="tooltip" data-bs-placement="top"
                                title="<?= htmlspecialchars($reason) ?>"><?= text_view ?></a></td>
                        <td><a href="#" data-bs-toggle="tooltip" data-bs-placement="top"
                                title="<?= htmlspecialchars($who) ?>"><?= text_view ?></a></td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>
</div>