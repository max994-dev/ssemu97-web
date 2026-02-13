<?php
session_start();
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");

// Check if this is an AJAX request
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

unset($_SESSION["username"]);
unset($_SESSION["password"]);
unset($_SESSION["userId"]);
unset($_SESSION["admin_code"]);

// Fully destroy the session
session_destroy();

// If AJAX request, return JSON instead of redirecting
if ($isAjax || isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(array(
        'code' => 'ok',
        'message' => 'You have been logged out successfully.'
    ));
    exit;
}

// Fallback for non-AJAX requests (direct navigation) - redirect to home
$protocol = httpsOn() ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$scriptDir = dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])));
$scriptDir = rtrim($scriptDir, '/');
$redirectUrl = $protocol . '://' . $host . $scriptDir . '/?page=home';
header("Location: " . $redirectUrl);
exit;
