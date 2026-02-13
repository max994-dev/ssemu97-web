<?php
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();

// Default to classes page
header('Location: ?page=rankings/classes');
exit;
?>
