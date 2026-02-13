<?php
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();

// Include webbank.php directly
if (file_exists(__DIR__ . '/webbank.php')) {
    include __DIR__ . '/webbank.php';
} else {
    echo '<div class="alert alert-warning">Web Bank page not found.</div>';
}
?>