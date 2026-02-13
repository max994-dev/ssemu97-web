<?php
require(__DIR__ . "/../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");

header('Content-Type: application/json');

if (!isset($_GET['q']) || strlen($_GET['q']) < 2) {
    echo json_encode(array('results' => array()));
    exit;
}

$query = secure($_GET['q']);
$type = isset($_GET['type']) ? (int)$_GET['type'] : 1; // 1 = characters, 2 = guilds
$limit = 5;

$results = array();

if ($type == 1) {
    // Search characters
    $sql = "SELECT TOP $limit Name, cLevel, Resets, Class FROM Character WHERE Name LIKE '%$query%' AND ctlcode != '32' AND ctlcode != '1' AND ctlcode != '8' ORDER BY Name ASC";
    $result = mssql_query($sql);
    
    while ($row = mssql_fetch_array($result)) {
        $results[] = array(
            'name' => $row['Name'],
            'type' => 'character',
            'level' => $row['cLevel'],
            'resets' => $row['Resets'],
            'class' => decode_class($row['Class']),
            'url' => '#!characters#character#' . $row['Name']
        );
    }
} else if ($type == 2) {
    // Search guilds
    $sql = "SELECT TOP $limit G_name, G_score, G_Master FROM Guild WHERE G_name LIKE '%$query%' ORDER BY G_name ASC";
    $result = mssql_query($sql);
    
    while ($row = mssql_fetch_array($result)) {
        $memberCount = mssql_fetch_row(mssql_query("SELECT COUNT(*) FROM GuildMember WHERE G_name='" . secure($row['G_name']) . "'"));
        $results[] = array(
            'name' => $row['G_name'],
            'type' => 'guild',
            'score' => $row['G_score'] ? $row['G_score'] : 0,
            'master' => $row['G_Master'],
            'members' => $memberCount[0],
            'url' => '#!game#guild#' . $row['G_name']
        );
    }
}

echo json_encode(array('results' => $results));
?>

