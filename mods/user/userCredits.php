<?php
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
language();

if (logged()) {
    echo json_encode(array('credits' => number_format(getCredits($_SESSION['username']))));
}

?>
