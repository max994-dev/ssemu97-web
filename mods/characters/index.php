<?php
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();

// Default to characters page
header('Location: ?page=characters/characters');
exit;
?>

