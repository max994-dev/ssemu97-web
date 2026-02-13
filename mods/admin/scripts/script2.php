<?php
require(__DIR__ . "/../../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");

$query = mssql_query("SELECT accountId,name,stones FROM character");

$result = array();
while ($row = mssql_fetch_row($query)) {
    $result[] = array('account' => $row[0], 'name' => $row[1], 'exchStones' => $row[2], 'stones' => stones($row[1]));
}


switch ($_GET['sortBy']) {
    case 'account':
        $result = array_sort($result, 'account');
        break;
    case 'name':
        $result = array_sort($result, 'name');
        break;
    case 'exchStones':
        $result = array_sort($result, 'exchStones', 'desc');
        break;
    default:
        $result = array_sort($result, 'stones', 'desc');
}


echo '<table width="500" border="1" cellspacing="2" cellpadding="2"><tr>
	<td><a href="?sortBy=account">Account</a></td>
	<td><a href="?sortBy=name">Name</a></td>
	<td align="right"><a href="?sortBy=exchStones">Exch. Stones</a></td>
	<td align="right"><a href="?sortBy=stones">Stones in inventory</a></td>
	</tr>';

foreach ($result as $array) {
    echo '
	<tr>
	<td>' . $array['account'] . '</td>
	<td>' . $array['name'] . '</td>
	<td align="right">' . $array['exchStones'] . '</td>
	<td align="right">' . $array['stones'] . '</td>
	</tr>';
}

echo '</table>';
?>
