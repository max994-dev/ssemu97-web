<?php
require(__DIR__ . "/../../config.php");
include(BASE_PATH . "/app/core/functions.php");
language();
?>

<table width="210" class="table table-dark" border="0">
    <tr class="head">
        <td>#</td>
        <td>Name</td>
        <td>Rena</td>

    </tr>

    <?php

    $query = mssql_query("Select TOP 20 m.memb___id, w.amount as rena from memb_info as m, WebBank as w where m.memb___id collate Chinese_PRC_CI_AS = w.memb___id and item='rena' and 
		m.memb___id collate Chinese_PRC_CI_AS not in (select AccountID from Character where CtlCode >=8) order by rena desc, memb___id asc");
    for ($i = 0; $i < mssql_num_rows($query); ++$i) {
        $row = mssql_fetch_row($query);
        $char_name = mssql_fetch_row(mssql_query("select top 1 name from character where accountid='$row[0]' order by resets desc"));

        if ($i % 2 == 0) {
            $class = "alt1";
        } else {
            $class = "alt2";
        }
        echo "
<tr class=\"$class\">
<td>" . ($i + 1) . ".</td>
<td><a href=\"#!characters#character#$char_name[0]\">$char_name[0]</a></td>
<td>$row[1]</td>
</tr>";
    }

    ?>
</table>

