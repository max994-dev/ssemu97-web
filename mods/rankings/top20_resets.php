<?php
require(__DIR__ . "/../../config.php");
include(BASE_PATH . "/app/core/functions.php");
language();
?>

<table width="232" class="table table-dark" border="0">
    <tr class="head">
        <td>#</td>
        <td>Name</td>
        <td>HOF</td>
        <td>RR</td>
        <td>ON</td>
    </tr>

    <?php

    $query = mssql_query("Select TOP 20 Name,(select count(*) from EventWins where event='hof' and name=c.name) as hofWins,resets from Character as c order by hofWins desc, resets desc, clevel desc, resetTime asc");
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
        echo "
		<tr class=\"$class\">
			<td>" . ($i + 1) . ".</td>
			<td>" . ($row[1] > 0 ? "<i class='hof-winner'></i>" : "") . "<a href=\"#!characters#character#$row[0]\">$row[0]</a></td>
			<td>$row[1]</td>
			<td>$row[2]</td>
			<td>$status</td>
		</tr>";
    }

    ?>
</table>
