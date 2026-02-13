<?
session_start();
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");

// Accept both GET (from header links) and POST (legacy)
$lang = null;
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
} elseif (isset($_POST['Language'])) {
    $lang = $_POST['Language'];
}

if ($lang) {
    if ($lang === "us") {
        setcookie("lang", "us", time() + 31536000, "/");
        $_SESSION['lang'] = 'us';
    } elseif ($lang === "bg") {
        setcookie("lang", "bg", time() + 31536000, "/");
        $_SESSION['lang'] = 'bg';
    } elseif ($lang === "es") {
        setcookie("lang", "es", time() + 31536000, "/");
        $_SESSION['lang'] = 'es';
    }
}

// Redirect back to previous page or site base
$redirectUrl = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : getBaseUrl();
header("Location: " . $redirectUrl);
exit;
