<?
session_start();
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.market.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();

// If this is a POST request for showing items (AJAX call), handle it
if (isset($_POST["submit"]) && $_POST["submit"] == "showitems") {
    header('Content-Type: application/json');

    $resultsPerPage = 10;
    $type = isset($_POST['type']) ? secure($_POST['type']) : 'all';
    $page = isset($_POST['page']) ? (int) $_POST['page'] : 1;
    $options = isset($_POST['options']) ? secure($_POST['options']) : '';
    $name = isset($_POST['name']) ? secure($_POST['name']) : '';

    // Build WHERE clause
    $where = "sold != 1";

    // Filter by options count if specified
    if ($options != '' && is_numeric($options)) {
        $where .= " AND optionsCount = " . (int) $options;
    }

    // Filter by item name if specified
    if ($name != '') {
        $itemUid = 0;
        $itemQuery = mssql_query("SELECT TOP 1 uid FROM AllItems WHERE name LIKE '%" . $name . "%'");
        if ($itemRow = mssql_fetch_array($itemQuery)) {
            $itemUid = (int) $itemRow['uid'];
        }
        if ($itemUid > 0) {
            $where .= " AND uid = " . $itemUid;
        } else {
            // No matching item found
            $where .= " AND 1 = 0";
        }
    }

    $itemsCount = mssql_fetch_row(mssql_query("SELECT count(*) FROM market WHERE " . $where));

    try {
        if ($itemsCount[0] <= 0) {
            throw new Exception("There are no items available in the market.");
        }

        $totalPages = ceil($itemsCount[0] / $resultsPerPage);

        if ($totalPages < 1) {
            $totalPages = 1;
        }

        if ($page > $totalPages) {
            $page = $totalPages;
        }

        if ($page < 1) {
            $page = 1;
        }

        $resultsFrom = ($page - 1) * $resultsPerPage + 1;
        $resultsTo = $page * $resultsPerPage;

        $query = mssql_query("SELECT TOP " . $resultsPerPage . " *
            FROM (
                SELECT *, ROW_NUMBER() OVER (ORDER BY time desc) AS RowNum
                FROM market WHERE " . $where . "
            ) AS MyDerivedTable
            WHERE MyDerivedTable.RowNum BETWEEN " . $resultsFrom . " AND " . $resultsTo);

        $content = "
        <div class='card mb-3'>
            <div class='card-header'>
                <h6 class='mb-0 text-uppercase fw-bold'>Items in Market</h6>
            </div>
            <div class='card-body'>
                <table class='table table-dark table-striped'>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Item</th>
                            <th>Date</th>
                            <th>Seller</th>
                            <th>Price</th>
                            " . (logged() ? "<th>Action</th>" : "") . "
                        </tr>
                    </thead>
                    <tbody>";

        for ($i = 0; $i < mssql_num_rows($query); $i++) {
            $array = mssql_fetch_array($query);

            // Get seller character name
            $character = mssql_fetch_row(mssql_query("SELECT TOP 1 name FROM character WHERE accountid='" . $array['account'] . "' ORDER BY resets DESC, clevel DESC"));
            $sellerName = $character ? $character[0] : $array['account'];

            if (char_online($sellerName)) {
                $status = "<img src='assets/images/ONLINE.gif' alt=''>";
            } else {
                $status = "<img src='assets/images/OFFLINE.gif' alt=''>";
            }

            $itemInfo = itemInfo($array["itemHex"]);
            $itemPreview = $itemInfo['item'];
            $itemPrices = marketGetItemPrices($array["marketId"]);

            if ($array['credits'] > 0) {
                array_unshift($itemPrices, [
                    'name' => 'Credits',
                    'amount' => $array['credits']
                ]);
            }

            $content .= "<tr>
                <td>" . ($i + $resultsFrom) . ".</td>
                <td><div class='d-flex justify-content-center align-items-center'>" . $itemPreview . "</div></td>
                <td>" . date("H:i:s", $array["time"]) . "</br>" . date("Y-m-d", $array["time"]) . "</td>
                <td>
                    <i class='" . getHofBadge($sellerName) . " me-1'></i>
                    <a href='?page=character/character&name=" . urlencode($sellerName) . "'>" . $sellerName . "</a>
                    </br>
                    " . $status . "
                </td>
                <td>";

            foreach ($itemPrices as $itemPrice) {
                $content .= "<div>" . $itemPrice['name'] . ": <span class='text-warning'>" . number_format($itemPrice['amount']) . "</span></div>";
            }

            $content .= "</td>";

            if (logged()) {
                $content .= "<td>
                    <button type='submit' class='btn btn-primary btn-sm buyItemFromMarket' data-market-id='" . $array['marketId'] . "'>Buy</button>
                </td>";
            }

            $content .= "</tr>";
        }

        $content .= "</tbody></table></div></div>";

        // Pagination
        if ($page > 1) {
            if ($page - 6 < 1) {
                $content .= "<a href='?page=market/market&page=1'>[1]</a> ";
            } else {
                $content .= "<a href='?page=market/market&page=1'>[First]</a> ";
            }

            for ($i = $page - 5; $i < $page; $i++) {
                if ($i > 1) {
                    $content .= "<a href='?page=market/market&page=" . $i . "'>[" . $i . "]</a> ";
                }
            }
        }

        $content .= '[' . $resultsFrom . '-' . $resultsTo . '] ';

        for ($i = $page + 1; $i <= $page + 5; $i++) {
            if ($i < $totalPages) {
                $content .= "<a href='?page=market/market&page=" . $i . "'>[" . $i . "]</a> ";
            }
        }

        if ($page + 6 < $totalPages) {
            $content .= "<a href='?page=market/market&page=" . $totalPages . "'>[Last]</a> ";
        } else {
            if ($page != $totalPages) {
                $content .= "<a href='?page=market/market&page=" . $totalPages . "'>[" . $totalPages . "]</a> ";
            }
        }
    } catch (Exception $e) {
        $content = '<div class="message-container no-margin">
            <div class="message error">' . $e->getMessage() . '</div>
        </div>';
    }

    echo json_encode(array('content' => $content, 'category' => $type));
    exit;
}

// Handle buying an item from market
if (isset($_POST["submit"]) && $_POST["submit"] == "buyItem") {
    header('Content-Type: application/json');

    if (!logged()) {
        echo json_encode(array('code' => 'error', 'message' => 'You must be logged in to buy items.'));
        exit;
    }

    $buyerAcc = secure($_SESSION["username"]);
    $marketId = (int) $_POST['marketId'];

    try {
        // Get market item info
        $marketItem = mssql_fetch_array(mssql_query("SELECT * FROM market WHERE marketId = " . $marketId . " AND sold != 1"));

        if (!$marketItem) {
            throw new Exception('This item is no longer available.');
        }

        // Check if buyer is trying to buy their own item
        if ($marketItem['account'] == $buyerAcc) {
            throw new Exception('You cannot buy your own item.');
        }

        // Check if buyer account is online
        if (acc_online($buyerAcc)) {
            throw new Exception('Your account must be offline to buy items.');
        }

        // Get item prices
        $itemPrices = marketGetItemPrices($marketId);

        // Check credits
        if ($marketItem['credits'] > 0) {
            if (getCredits($buyerAcc) < $marketItem['credits']) {
                throw new Exception('You don\'t have enough credits.');
            }
        }

        // Check if buyer has required items
        $itemsConfig = getWebBankItemsConfig();
        foreach ($itemPrices as $price) {
            $itemConfig = null;
            foreach ($itemsConfig as $config) {
                if ($config['alias'] == $price['item']) {
                    $itemConfig = $config;
                    break;
                }
            }

            if (!$itemConfig) {
                throw new Exception('Invalid item configuration.');
            }

            $buyerItemCount = bankGetItemCount($buyerAcc, $price['item']);
            if ($buyerItemCount < $price['amount']) {
                throw new Exception('You don\'t have enough ' . $price['name'] . '.');
            }
        }

        // Check if buyer has vault space
        if (!insertItemHexToVault($buyerAcc, $marketItem['itemHex'])) {
            throw new Exception('You don\'t have enough space in your vault.');
        }

        // Transfer credits from buyer to seller
        if ($marketItem['credits'] > 0) {
            reduceCredits($buyerAcc, $marketItem['credits']);
            addCredits($marketItem['account'], $marketItem['credits']);
        }

        // Transfer items from buyer to seller
        foreach ($itemPrices as $price) {
            bankReduceItem($buyerAcc, $price['amount'], $price['item']);
            bankAddItem($marketItem['account'], $price['amount'], $price['item']);
        }

        // Mark item as sold
        mssql_query("UPDATE market SET sold = 1, buyer = '" . $buyerAcc . "' WHERE marketId = " . $marketId);

        // Log transaction
        WebLog(
            $buyerAcc,
            "MarketBuyItem",
            "Bought item (marketId: " . $marketId . ") from " . $marketItem['account'] . " for " . $marketItem['credits'] . " credits."
        );

        $result = array(
            'code' => 'ok',
            'message' => 'Item purchased successfully and added to your vault.'
        );
    } catch (Exception $e) {
        $result = array('code' => 'error', 'message' => $e->getMessage());
    }

    echo json_encode($result);
}
?>


<script type="text/javascript">
    function showMarketItems() {
        var hash = location.href.split("#!");
        var page = "1";
        var type = "all";

        if (hash[1]) {
            var parts = hash[1].split("#");
            // parts[0] = "market", parts[1] = "index", parts[2] = page number
            if (parts[2]) {
                page = parts[2];
            }
        }

        $.post("mods/market/market.php", {
            submit: "showitems",
            page: page,
            type: type
        }, function (data) {
            $("#marketItemsContainer").html(data.content);
            initVaultTooltips();
        }, 'json');
    }

    $(function () {
        showMarketItems();

        // Listen for hash changes
        $(window).on('hashchange', function () {
            showMarketItems();
        });

        // Handle buy item button
        $(document).on("click", ".buyItemFromMarket", function () {
            if (confirm('Are you sure you want to buy this item?')) {
                var marketId = $(this).data("market-id");
                $.post("mods/market/market.php", {
                    submit: "buyItem",
                    marketId: marketId
                }, function (data) {
                    $(document).scrollTop(0);
                    showMessage("marketInfo", data.code, data.message);

                    if (data.code == 'ok') {
                        showMarketItems();
                    }
                }, 'json');
            }
        });
    });
</script>


<div class="row">
    <div class="col-12">
        <div class="alert alert-info">
            <div class="alert-heading mb-2">Information</div>
            <p class="mb-1">Welcome to the market.</p>
            <p class="mb-0">Here you can buy items that are added by the players.</p>
        </div>
    </div>
    <div class="col-12">
        <div id="marketItemsContainer">
            <img src="assets/images/loading.gif" alt="" />
        </div>
    </div>
</div>
<div class="message-container">
    <div class="message" id="marketInfo"></div>
</div>