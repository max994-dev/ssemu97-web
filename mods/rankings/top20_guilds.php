<?php
require(__DIR__ . "/../../config.php");
require(BASE_PATH . "/app/core/functions.php");
language();

echo '<table width="210" class="table table-dark" border="0">
<tr class="head">
<td>#</td>
<td>' . text_guild_name . '</td>
<td>' . text_score . '</td>
<td>' . text_symbol . '</td>
</tr>';

$query = mssql_query("SELECT TOP 20 * FROM guild ORDER BY G_score DESC");
for ($i = 0; $i < mssql_num_rows($query); ++$i) {
    $row = mssql_fetch_row($query);
    if ($row[2] == null) {
        $row[2] = "0";
    }
    $row2 = mssql_fetch_row(mssql_query("Select count(*) from GuildMember where G_name='$row[0]'"));
    $logo = urlencode(bin2hex($row[1]));

    if ($i % 2 == 0) {
        $class = "alt1";
    } else {
        $class = "alt2";
    }
    echo "
<tr class=\"$class\">
<td>" . ($i + 1) . ".</td>
<td><a href=\"#!game#guild#$row[0]\">$row[0]</a></td>
<td>$row[2]</td>
<td><img src=\"mods/rankings/decode.php?decode=$logo\" height=\"20\" width=\"20\" alt=\"\"></td>
</tr>";
}

?>
</table>