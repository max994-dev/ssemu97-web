<?php

// CRITICAL: Set timezone to match SQL Server timezone (prevents 7-hour offset issues)
date_default_timezone_set('Europe/Sofia');

// Define BASE_PATH if not already defined (allows config.php to be included from anywhere)
if (!defined('BASE_PATH')) {
    define('BASE_PATH', realpath(__DIR__));
}

define('ASSETS_PATH', BASE_PATH . '/assets');
define('CSS_PATH', ASSETS_PATH . '/css');
define('JS_PATH', ASSETS_PATH . '/js');
define('IMAGES_PATH', ASSETS_PATH . '/images');
define('FONTS_PATH', ASSETS_PATH . '/fonts');
define('LIBS_PATH', ASSETS_PATH . '/libs');
define('MODS_PATH', BASE_PATH . '/mods');
define('TOOLS_PATH', BASE_PATH . '/tools');

if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_X_FORWARDED_FOR'];
}

error_reporting(E_ALL ^ E_NOTICE);

require_once BASE_PATH . '/app/core/mssql2sqlsrv.php';
require_once BASE_PATH . '/app/core/functions.config.php';
require_once BASE_PATH . '/app/core/cache.php';

$blackmu['hosts'] = [
    [
        'domains' => ['blackmuhard.com', 'localhost', '127.0.0.1'],
        'alias' => 'season1'
    ]
];

$domain = $GLOBALS['domain'] ?: $_SERVER['HTTP_HOST'];
foreach ($blackmu['hosts'] as $host) {
    if (in_array($domain, $host['domains'])) {
        $blackmu['hosts']['current'] = $host;
        include BASE_PATH . '/config/' . $host['alias'] . '.php';
    }
}

$connect = mssql_connect($blackmu['dbhost'], $blackmu['dbuser'], $blackmu['dbpassword']);
$select_db = mssql_select_db($blackmu['database']);

if (!$connect or !$select_db) {
    die("Connection with SQL Server failed!");
}
