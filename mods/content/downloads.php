<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language(); 

include BASE_PATH . '/mods/content/downloads_data/' . $blackmu['hosts']['current']['alias'] . '.php';
