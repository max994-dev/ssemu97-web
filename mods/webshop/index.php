<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

// Default to buyItems page
header('Location: ?page=webshop/buyItems');
exit;
?>