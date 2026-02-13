<?

include_once realpath(dirname(__FILE__) . "/../../config.php");
include_once realpath(dirname(__FILE__) . "/functions.items.php");
include_once realpath(dirname(__FILE__) . "/functions.webBank.php");

function marketGetItemPrices($marketId)
{
    $prices = [];
    $itemsAmount = [];
    $itemsConfig = getWebBankItemsConfig();

    $query = mssql_query('select * from Market_Prices where marketID=' . intval($marketId));

    while ($result = mssql_fetch_array($query)) {
        $itemsAmount[$result['item']] = $result['amount'];
    }

    foreach ($itemsConfig as $itemConfig) {
        $amount = $itemsAmount[$itemConfig['alias']];

        if ($amount > 0) {
            $prices[] = [
                'item' => $itemConfig['alias'],
                'name' => $itemConfig['name'],
                'amount' => $amount
            ];
        }
    }

    if (count($itemsAmount) != count($prices)) {
        throw new Exception('Configuration error occured, please try again or contact Administrator!');
    }

    return $prices;
}

function getSearchParams()
{
    $paramNames = ['page', 'type', 'options', 'name'];
    $params = [];

    foreach ($paramNames as $paramName) {
        if (isset($_POST[$paramName]) && $_POST[$paramName] != '') {
            $params[$paramName] = $_POST[$paramName];
        }
    }

    return $params;
}