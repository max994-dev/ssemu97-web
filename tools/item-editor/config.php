<?php
// error_reporting(E_ALL ^ E_NOTICE);
// require dirname(__FILE__) . "/includes/mssql2sqlsrv.php";

// //Database Settings
// $InventoryEditor['dbhost'] = '127.0.0.1';                //Host IP
// $InventoryEditor['database'] = 'MuOnline';                //Database Name
// $InventoryEditor['dbuser'] = 'sa';                        //Database User
// $InventoryEditor['dbpassword'] = 'ruse861322/*-';        //Database Password

// //Login Settings
// $require_account_and_password = '1';        // 0 = Enter without account and password, 1 = Enter with account and password
// $login_account = 'edit';                //Account
// $login_password = 'parola123';                //Password

// //MuServer Version
$new = '0'; // 0 - Old Versions (0.97d, 0.99b, 1.0L...) ; 1 - New Versions (Season 2, Season 3, Season 4...)

// //Main site url
// $main_site_url = 'http://devilmu.org/';

// //Connect to Database - don't edit !
// $connect = mssql_connect($InventoryEditor['dbhost'], $InventoryEditor['dbuser'], $InventoryEditor['dbpassword']);
// $select_db = mssql_select_db($InventoryEditor['database']);
// If (!$connect or !$select_db) {
//     die("Connection with SQL Server failed!");
// }

if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https' || isset($_SERVER['HTTPS'])) {
    $main_site_url = 'https://' . $_SERVER['SERVER_NAME'] . '/';
} else {
    $main_site_url = 'http://' . $_SERVER['SERVER_NAME'] . '/';
}

require_once dirname(__FILE__) . '/../config.php';
