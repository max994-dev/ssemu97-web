<?php

function save_option($id)
{
    if ($_SESSION[$id] == 1) {
        $_SESSION[$id] = 0;
    } else {
        $_SESSION[$id] = 1;
    }
}

function save_option2($value)
{
    $i = 0;
    while ($i < 15) {
        $i++;
        $_SESSION["item_level$i"] = 0;
    }
    $_SESSION["item_level$value"] = 1;
}

function save_option3($value)
{
    $i = 0;
    while ($i < 7) {
        $i++;
        $_SESSION["item_add$i"] = 0;
    }
    $_SESSION["item_add$value"] = 1;
}

?>