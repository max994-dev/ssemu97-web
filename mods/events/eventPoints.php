<?php
require(__DIR__ . "/../../config.php"); 
require(BASE_PATH . "/app/core/functions.php");
language();

echo '<table width="400" class="table table-dark" border="0">
<tr class="head">
<td>#</td>
<td>' . text_character . '</td>
<td>Event Points</td>
<td>' . text_resets . '</td>
<td>' . text_class . '</td>
</tr>';


$query = mssql_query("SELECT TOP 50 name,class,resets,eventPoints FROM Character WHERE eventPoints > 0 ORDER BY eventPoints DESC, resets DESC");
for ($i = 0; $i < mssql_num_rows($query); ++$i) {
    $row = mssql_fetch_assoc($query);

    if ($i % 2 == 0) {
        $class = "alt1";
    } else {
        $class = "alt2";
    }

    echo '<tr class="' . $class . '">
            <td>' . ($i + 1) . '.</td>
            <td><a href="#!characters#character#' . urlencode($row['name']) . '">' . $row['name'] . '</a></td>
            <td>' . $row['eventPoints'] . '</td>
            <td>' . $row['resets'] . '</td>
            <td>' . decode_class($row['class']) . '</td>
        </tr>';
}


?>
</table>
