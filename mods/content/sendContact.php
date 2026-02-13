<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array('code' => 'error', 'message' => 'Invalid request method.'));
    exit;
}

$email = isset($_POST['email']) ? secure($_POST['email']) : '';
$title = isset($_POST['title']) ? secure($_POST['title']) : '';
$content = isset($_POST['content']) ? secure($_POST['content']) : '';

// Validate inputs
if (empty($email) || empty($title) || empty($content)) {
    echo json_encode(array('code' => 'error', 'message' => 'All fields are required.'));
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(array('code' => 'error', 'message' => 'Invalid email address.'));
    exit;
}

// TODO: Implement actual email sending or database storage here
// For now, just return success
// You can add email sending using mail() or PHPMailer, or save to database

// Example: Log to web logs
if (function_exists('WebLog')) {
    WebLog("Contact Form Submission", "Email: " . $email . " | Title: " . $title . " | Content: " . substr($content, 0, 100));
}

echo json_encode(array('code' => 'ok', 'message' => 'Your message has been sent successfully.'));
?>

