<?php
session_start();
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");

// Check if this is an AJAX/JSON request
$isJson = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
$wantsJson = isset($_POST['ajax']) || isset($_GET['format']) && $_GET['format'] === 'json';

if ($isJson || $wantsJson) {
    header('Content-Type: application/json');
}

if (is_admin()) {
    if (isset($_POST["admin_code"])) {
        if (empty($_POST["admin_code"])) {
            if ($isJson || $wantsJson) {
                echo json_encode(array('code' => 'error', 'message' => "Admin code can't be blank."));
            } else {
                echo "<font color='#ff7050'><b>Admin code can't be blank.</b></font>";
            }
        } else {
            $admincode = mssql_fetch_row(mssql_query("SELECT TOP 1 admincode FROM character WHERE accountid='" . secure($_SESSION["username"]) . "' AND CtlCode >=8 ORDER BY adminlevel DESC"));
            if ($_POST["admin_code"] == $admincode[0]) {
                $_SESSION["admin_code"] = $_POST["admin_code"];
                if ($isJson || $wantsJson) {
                    echo json_encode(array('code' => 'ok', 'message' => 'Code accepted.'));
                } else {
                    echo "<font color='#b4e673'><b>Code accepted.</b></font>
<script type=\"text/javascript\">window.location.reload();</script>
";
                }
            } else {
                if ($isJson || $wantsJson) {
                    echo json_encode(array('code' => 'error', 'message' => 'Wrong Admin Code.'));
                } else {
                    echo "<font color='#ff7050'><b>Wrong Admin Code.</b></font>";
                }
            }
        }
    } else {
        if ($isJson || $wantsJson) {
            echo json_encode(array('code' => 'error', 'message' => 'No admin code provided.'));
        } else {
            echo "<font color='#ff7050'><b>No admin code provided.</b></font>";
        }
    }
} else {
    if ($isJson || $wantsJson) {
        echo json_encode(array('code' => 'error', 'message' => 'Not authorized.'));
    } else {
        echo "<font color='#ff7050'><b>Not authorized.</b></font>";
    }
}
?>
