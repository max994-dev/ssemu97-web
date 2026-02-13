<?
require(__DIR__ . "/../../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");

function array_sort($array, $on, $order = SORT_ASC)
{
    $new_array = array();
    $sortable_array = array();

    if (count($array) > 0) {
        foreach ($array as $k => $v) {
            if (is_array($v)) {
                foreach ($v as $k2 => $v2) {
                    if ($k2 == $on) {
                        $sortable_array[$k] = $v2;
                    }
                }
            } else {
                $sortable_array[$k] = $v;
            }
        }

        switch ($order) {
            case SORT_ASC:
                asort($sortable_array);
                break;
            case SORT_DESC:
                arsort($sortable_array);
                break;
        }

        foreach ($sortable_array as $k => $v) {
            $new_array[$k] = $array[$k];
        }
    }

    return $new_array;
}


$query = mssql_query("SELECT memb___id FROM memb_info");
$i = 0;
while ($row = mssql_fetch_row($query)) {
    $act = mssql_num_rows(mssql_query("select accountid from webshop_log where accountid='$row[0]'"));
    $sms = mssql_fetch_row(mssql_query("SELECT sms FROM MEMB_SMS WHERE memb___id='$row[0]'"));
    $cre = mssql_fetch_row(mssql_query("SELECT credits FROM MEMB_CREDITS WHERE memb___id='$row[0]'"));
    $array[$i]["acc"] = $row[0];
    $array[$i]["act"] = $act;
    $array[$i]["sms"] = $sms[0];
    $array[$i]["cre"] = $cre[0];
    $i++;
}
$array = array_sort($array, "cre", SORT_DESC);

echo "<table cellspacing='2' cellpadding='2' border='1' width='400' align='center'>
<tr><td>Account</td><td>Actions</td><td>Credits</td><td>SMS</td></tr>
";
foreach ($array as $k => $value) {
    echo "
<tr>
<td>$value[acc]</td>
<td>$value[act]</td>
<td>$value[cre]</td>
<td>$value[sms]</td>
</tr>";
}
echo "</table>";
?>
