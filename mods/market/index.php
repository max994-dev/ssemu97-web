<?php
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();

// Default to market page
header('Location: ?page=market/market');
exit;
?>
