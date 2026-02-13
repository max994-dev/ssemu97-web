<?php
require(__DIR__ . "/../../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");

echo '<pre>';
$scriptPath = dirname(__FILE__) . '\\restart\\' . $blackmu['hosts']['current']['alias'] . '.bat';
system('cmd /c "' . $scriptPath . '"');
echo '</pre>';
