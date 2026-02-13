<?php
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();

// Check if account parameter is provided - show account info page
if (isset($_GET['account']) && !empty($_GET['account'])) {
    include __DIR__ . '/user.php';
    exit;
}

// Default to votehere page
header('Location: ?page=user/votehere');
exit;
?>
