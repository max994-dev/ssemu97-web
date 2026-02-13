<?php
require(__DIR__ . "/../../config.php");
include(BASE_PATH . "/app/core/functions.php");
include(BASE_PATH . "/app/core/functions.webBank.php");

if (logged()) {
    $itemsStoredInBank = getStoredItemsInBank($_SESSION['username']);
    $items = [];
    foreach($itemsStoredInBank as $item) {
        $items[] = [
            'key' => ucfirst($item['alias']),
            'count' => number_format($item['count'])
        ];
    }

    echo json_encode($items);
}
