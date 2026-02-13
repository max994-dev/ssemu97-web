<?php
require(__DIR__ . "/../../config.php");
include(BASE_PATH . "/app/core/functions.php");

if (logged()) {
    echo json_encode(array('rena' => number_format(getRena($_SESSION['username']))));
}

?>
