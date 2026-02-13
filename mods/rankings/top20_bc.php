<?
require(__DIR__ . "/../../config.php");
include(BASE_PATH . "/app/core/functions.php");
language();

echo '<table width="210" class="table table-dark" border="0">
<tr class="head">
    <td>#</td>
    <td>' . text_name . '</td>
    <td>Wins</td>
</tr>';

$query = mssql_query("SELECT TOP 20 * FROM BloodCastle_Ranking ORDER BY Points desc");
for ($i = 0; $i < mssql_num_rows($query); ++$i) {
    $array = mssql_fetch_array($query);

    echo '<tr class="alt1">
        <td>' . ($i + 1) . '</td>
        <td><a href="#!characters#character#' . urlencode($array['Name']) . '">' . $array['Name'] . '</a></td>
        <td>' . $array['Points'] . '</td>
    </tr>';
}

?>
</table>
