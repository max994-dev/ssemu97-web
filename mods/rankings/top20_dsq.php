<?
require(__DIR__ . "/../../config.php");
include(BASE_PATH . "/app/core/functions.php");
language();

echo '<table width="210" class="table table-dark" border="0">
<tr class="head">
    <td>#</td>
    <td>' . text_name . '</td>
    <td>Points</td>
</tr>';

$query = mssql_query("SELECT TOP 20 charactername,class,point FROM event_info ORDER BY Point DESC");
for ($i = 0; $i < mssql_num_rows($query); ++$i) {
    $row = mssql_fetch_row($query);

    if ($i % 2 == 0) {
        $class = "alt1";
    } else {
        $class = "alt2";
    }
    echo "<tr class=\"$class\">
        <td>" . ($i + 1) . ".</td>
        <td><a href=\"#!characters#character#$row[0]\">$row[0]</a></td>
        <td>" . number_format($row[2]) . "</td>
    </tr>";
}

?>
</table>
