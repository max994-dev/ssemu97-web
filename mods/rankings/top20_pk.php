<?php
require(__DIR__ . "/../../config.php");
include(BASE_PATH . "/app/core/functions.php");
language();
?>


<table width="210" class="table table-dark" border="0">
    <tr class="head">
        <td>#</td>
        <td>Name</td>
        <td>PK</td>
        <td>Status</td>
    </tr>

    <?php

    $query = mssql_query("SELECT TOP 20 Name,PKcount,resets FROM Character ORDER BY PKcount DESC ,resets DESC");
    for ($i = 0; $i < mssql_num_rows($query); ++$i) {
        $row = mssql_fetch_row($query);

        if (char_online($row[0])) {
            $status = '<img src="assets/images/Online.gif" width=12 height=12 alt="">';
        } else {
            $status = '<img src="assets/images/Offline.gif" width=12 height=12 alt="">';
        }
        if ($i % 2 == 0) {
            $class = "alt1";
        } else {
            $class = "alt2";
        }
        echo "<tr class=\"$class\">
            <td>" . ($i + 1) . ".</td>
            <td><a href=\"#!characters#character#$row[0]\">$row[0]</a></td>
            <td>$row[1]</td>
            <td>$status</td>
            </tr>";
    }

    ?>
</table>

