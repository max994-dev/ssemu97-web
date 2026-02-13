<?

include_once realpath(dirname(__FILE__) . "/../../config.php");
include_once realpath(dirname(__FILE__) . "/functions.items.php");

function getWebBankItemsConfig($groupBy = null)
{
    global $blackmu;
    $items = [];

    foreach ($blackmu['webBank']['items'] as $item) {
        if ($item['isInGame']) {
            $itemDetails = getItemDetails($item['type'], $item['id'], $item['level']);
            $item['name'] = $itemDetails['name'];
            $item['itemDetails'] = $itemDetails;

            if ($itemDetails['stickLevel'] != $item['level']) {
                $item['name'] .= ' +' . $item['level'];
            }
        }

        $items[$item[$groupBy] ?: $item['alias']] = $item;
    }

    return $items;
}

function getItemCountInCharacter($itemConfig, $character)
{
    if (isset($itemConfig['dbColumn'])) {
        return getCharacterDetails($_SESSION['username'], $character, $itemConfig['dbColumn']);
    }

    return searchItemInInvetory($character, $itemConfig['type'], $itemConfig['id'], $itemConfig['level']);
}

function deleteItemFromCharacter($itemConfig, $character, $count)
{
    if (isset($itemConfig['dbColumn'])) {
        return updateCharacterDetails($_SESSION['username'], $character, [
            $itemConfig['dbColumn'] => getCharacterDetails($_SESSION['username'], $character, $itemConfig['dbColumn']) - $count
        ]);
    }

    return searchItemInInvetory($character, $itemConfig['type'], $itemConfig['id'], $itemConfig['level'], true, $count);
}

function bankGetItemCount($acc, $item)
{
    $acc = secure($acc);
    $item = secure($item);
    $query = mssql_query("select amount from WebBank where item = '" . $item . "' and memb___id='" . $acc . "'");
    $count = 0;

    if (mssql_num_rows($query) <= 0) {
        mssql_query("INSERT INTO WebBank (memb___id, item, amount) VALUES ('" . $acc . "', '" . $item . "', 0)");
    }
    else {
        $array = mssql_fetch_array($query);
        $count = $array['amount'];
    }

    return $count;
}

function bankSetItemCount($acc, $count, $item)
{
    $acc = secure($acc);
    $item = secure($item);

    mssql_query("UPDATE WebBank SET amount = " . intval($count) . " WHERE item = '" . $item . "' and memb___id = '" . $acc . "'");
}

function bankAddItem($acc, $count, $item)
{
    $newCount = bankGetItemCount($acc, $item) + abs($count);
    bankSetItemCount($acc, $newCount, $item);

    return $newCount;
}

function bankReduceItem($acc, $count, $item)
{
    $newCount = bankGetItemCount($acc, $item) - abs($count);
    bankSetItemCount($acc, $newCount, $item);

    return $newCount;
}

function getStoredItemsInBank($acc, $inGameOnly = false)
{
    $acc = secure($acc);
    $itemsAmount = [];
    $itemsConfig = getWebBankItemsConfig();
    $items = [];

    $query = mssql_query("select * from WebBank where memb___id='" . $acc . "'");

    while ($result = mssql_fetch_array($query)) {
        $itemsAmount[$result['item']] = $result['amount'];
    }

    foreach ($itemsConfig as $itemConfig) {
        if ($inGameOnly && !$itemConfig['isInGame']) {
            continue;
        }

        $itemConfig['count'] = $itemsAmount[$itemConfig['alias']] ?: 0;
        $itemConfig['image'] = getItemImage($itemConfig['itemDetails']);
        $items[$itemConfig['alias']] = $itemConfig;
    }

    return $items;
}

function bankAddItemToInventory($itemConfig, $character, $count)
{
    $inventoryHex = getInventoryHex($character);

    for ($i = 0; $i < $count; $i++) {
        $itemHex = generateItemHex($itemConfig['type'], $itemConfig['id'], intval($itemConfig['durability']), intval($itemConfig['level']));
        $inventoryHex = insertItemHexToInventory($inventoryHex, $itemHex);

        if (!$inventoryHex) {
            throw new Exception('Not enough free space in character\'s inventory.');
        }
    }

    setInventoryHex($character, $inventoryHex);
}

function bankAddItemToCharacter($itemConfig, $character, $count)
{
    $newCount = getCharacterDetails($_SESSION['username'], $character, $itemConfig['dbColumn']) + $count;

    if ($newCount > $itemConfig['limit']) {
        throw new Exception('The limit of ' . $itemConfig['name'] . ' is ' . number_format($itemConfig['limit']) . '.');
    }

    updateCharacterDetails($_SESSION['username'], $character, [$itemConfig['dbColumn'] => $newCount]);
}

function bankWithdrawItem($itemConfig, $character, $count)
{
    if (isset($itemConfig['dbColumn'])) {
        bankAddItemToCharacter($itemConfig, $character, $count);
    }
    else {
        bankAddItemToInventory($itemConfig, $character, $count);
    }
}
