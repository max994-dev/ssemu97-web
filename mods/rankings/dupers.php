<table width="220" class="table table-dark" border="0">
    <tr class="head">
        <td>#</td>
        <td>Name</td>
        <td>Items</td>
        <td>Date</td>
    </tr>

    <?php

    $query = mssql_query("Select TOP 10 name,count,time from dupers order by time desc");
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
<td>$row[1]</td>
<td>" . date('Y-m-d H:i:s', $row[2]) . "</td>
</tr>";
    }

    ?>
</table>

