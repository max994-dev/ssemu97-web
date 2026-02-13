<?php
require(__DIR__ . "/../../config.php");
include(BASE_PATH . "/app/core/functions.php");
language();
?>

<table width="210" class="table table-dark" border="0">
    <tr class="head">
        <td>#</td>
        <td>Name</td>
        <td>Zen</td>

    </tr>

    <?php

    $query = mssql_query("Select TOP 20 Name,money,resets from Character order by money desc ,resets desc");
    for ($i = 0; $i < mssql_num_rows($query); ++$i) {
        $row = mssql_fetch_row($query);


        if ($i % 2 == 0) {
            $class = "alt1";
        } else {
            $class = "alt2";
        }
        echo "
<tr class=\"$class\">
<td>" . ($i + 1) . ".</td>
<td><a href=\"#!characters#character#$row[0]\">$row[0]</a></td>
<td>" . number_format($row[1]) . "</td>

</tr>";
    }

    ?>
</table>