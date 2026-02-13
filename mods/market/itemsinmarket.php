<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.market.php");
language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            function getUrlParams() {
                var params = new URLSearchParams(window.location.search);
                return {
                    pageNum: params.get('pageNum') || "1",
                    category: params.get('category') || "active"
                };
            }

            function updateUrl(pageNum, category) {
                var url = new URL(window.location.href);
                url.searchParams.set('pageNum', pageNum);
                url.searchParams.set('category', category);
                window.history.pushState({}, '', url);
            }

            function showItems() {
                var params = getUrlParams();
                var pageNum = params.pageNum;
                var type = params.category;

                $.post("mods/market/itemsinmarket.php", {
                    submit: "showitems",
                    page: pageNum,
                    type: type
                }, function (data) {
                    // Sync category select with loaded category
                    if (data.category) {
                        $("#myItemsCategorySelect").val(data.category);
                    }

                    $("#itemsList").html(data.content);
                    initVaultTooltips();

                }, 'json');
            }

            $(function () {
                // Load active items on page load
                var params = getUrlParams();
                if (!window.location.search || !params.category) {
                    updateUrl("1", "active");
                }
                showItems();

                // Change category via select
                $("#myItemsCategorySelect").on("change", function () {
                    var category = $(this).val() || "active";
                    // Always reset to first page when switching category
                    updateUrl("1", category);
                    showItems();
                });

                // Listen for browser back/forward
                $(window).on('popstate', function () {
                    showItems();
                });

                $("#itemsList").on("click", ".removeItemFromMarket", function () {
                    if (confirm('Are you sure you want to remove this item from market?')) {
                        $.post("mods/market/itemsinmarket.php", {
                            submit: "removeItemFromMarket",
                            marketId: $(this).data("marketId")
                        }, function (data) {
                            $(document).scrollTop(0);
                            showMessage("myItemsInMarketInfo", data.code, data.message);

                            if (data.code == 'ok') {
                                showItems();
                            }
                        }, 'json');
                    }
                });
            });
        </script>

        <div class="row">
            <div class="col-12">
                <div class="alert alert-info market-items-info">
                    <div class="market-items-info-header">
                        <div class="market-items-info-text">
                            <h6 class="alert-heading mb-2">Information</h6>
                            <p class="mb-1">This is the list with your items in the market.</p>
                            <p class="mb-0">If you remove active item from the market it will be added to your vault.</p>

                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card" style="min-height: 500px;">
                    <div class="card-header">
                        <h6 class="mb-0 text-uppercase fw-bold">Items in Market</h6>
                    </div>
                    <div class="card-body">
                        <select id="myItemsCategorySelect" class="form-select mb-3">
                            <option value="active">Active Items</option>
                            <option value="sold">Sold Items</option>
                            <option value="bought">Bought Items</option>
                        </select>
                        <div id="itemsList"></div>
                    </div>
                </div>
            </div>

        </div>

        <div class="message-container">
            <div class="message" id="myItemsInMarketInfo"></div>
        </div>

    <? } else {
        if ($_POST["submit"] == "showitems") {
            $resultsPerPage = 10;
            $acc = secure($_SESSION["username"]);
            $type = secure($_POST["type"]);
            $page = (int) $_POST["page"];

            if ($type != "active" && $type != "bought" && $type != "sold") {
                $type = "active";
            }

            if ($type == "active") {
                $rule = "account = '" . $acc . "' and sold != 1";
            } else {
                if ($type == "bought") {
                    $rule = "buyer = '" . $acc . "' and sold = 1";
                } else {
                    if ($type == "sold") {
                        $rule = "account = '" . $acc . "' and sold = 1";
                    }
                }
            }

            $itemsCount = mssql_fetch_row(mssql_query("SELECT count(*) FROM market WHERE " . $rule));

            try {
                if ($itemsCount[0] <= 0) {
                    throw new Exception("There are no items available in this category.");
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
                    FROM market where $rule
                ) AS MyDerivedTable
                WHERE MyDerivedTable.RowNum BETWEEN " . $resultsFrom . " AND " . $resultsTo);

                $content = "<p class='mb-3'>Showing " . $page . " of total " . $totalPages . " pages.</p>
                <div class='table-responsive'>
                <table class='table table-dark'>
                    <thead>
                        <tr>
                        <td>#</td>
                        <td>Date</td>
                        " . ($type == "bought" ? "<td>Seller</td>" : ($type == "sold" ? "<td>Buyer</td>" : "")) . "
                        <td>Item</td>
                            <td>Price</td>
                            " . ($type == "active" ? "<td>Action</td>" : "") . "
                        </tr>
                    </thead>
                    <tbody>";

                for ($i = 0; $i < mssql_num_rows($query); $i++) {
                    $array = mssql_fetch_array($query);

                    if ($type == "bought" || $type == "sold") {
                        $character = mssql_fetch_row(mssql_query("SELECT TOP 1 name FROM character WHERE accountid='" . ($type == "bought" ? $array['account'] : $array['buyer']) . "' ORDER BY resets DESC, clevel DESC"));

                        if (char_online($character[0])) {
                            $status = "<img src='assets/images/ONLINE.gif' alt=''>";
                        } else {
                            $status = "<img src='assets/images/OFFLINE.gif' alt=''>";
                        }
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

                    $content .= "<tr class='alt1'>
                    <td>" . ($i + $resultsFrom) . ".</td>
                    <td>" . date("H:i:s", $array["time"]) . "</br>" . date("Y-m-d", $array["time"]) . "</td>
                    " . ($type == "bought" || $type == "sold" ? "<td>
                        <i class='" . getHofBadge($character[0]) . " me-1'></i>
                        <a href='?page=character/character&name=" . urlencode($character[0]) . "'>" . $character[0] . "</a>
                        </br>
                        " . $status . "
                    </td>" : "") . "
                    <td><div class='d-flex justify-content-center align-items-center'>" . $itemPreview . "</div></td>
                    <td>";

                    foreach ($itemPrices as $itemPrice) {
                        $content .= "<div>" . $itemPrice['name'] . ": <span class='text-warning'>" . number_format($itemPrice['amount']) . "</span></div>";
                    }

                    $content .= "</td>
                    " . ($type == "active" ? "<td>
                        <input type='submit' class='btn btn-danger removeItemFromMarket' value='Remove' data-market-id='" . $array['marketId'] . "'/>
                    </td>" : "") . "
                </tr>";
                }

                $content .= "</table></div>";

                // Build base URL with current category
                $baseUrl = "/market/my-items?category=" . $type;

                if ($page > 1) {
                    if ($page - 6 < 1) {
                        $content .= "<a href='" . $baseUrl . "&pageNum=1'>[1]</a> ";
                    } else {
                        $content .= "<a href='" . $baseUrl . "&pageNum=1'>[First]</a> ";
                    }

                    for ($i = $page - 5; $i < $page; $i++) {
                        if ($i > 1) {
                            $content .= "<a href='" . $baseUrl . "&pageNum=" . $i . "'>[" . $i . "]</a> ";
                        }
                    }
                }

                $content .= '[' . $resultsFrom . '-' . $resultsTo . '] ';

                for ($i = $page + 1; $i <= $page + 5; $i++) {
                    if ($i < $totalPages) {
                        $content .= "<a href='" . $baseUrl . "&pageNum=" . $i . "'>[" . $i . "]</a> ";
                    }
                }

                if ($page + 6 < $totalPages) {
                    $content .= "<a href='" . $baseUrl . "&pageNum=" . $totalPages . "'>[Last]</a> ";
                } else {
                    if ($page != $totalPages) {
                        $content .= "<a href='" . $baseUrl . "&pageNum=" . $totalPages . "'>[" . $totalPages . "]</a> ";
                    }
                }
            } catch (Exception $e) {
                $content = '<div class="message-container no-margin">
                <div class="message error">' . $e->getMessage() . '</div>
            </div>';
            }

            header('Content-Type: application/json');
            echo json_encode(array('content' => $content, 'category' => $type));
        } else {
            if ($_POST["submit"] == "removeItemFromMarket") {
                try {
                    $acc = secure($_SESSION['username']);
                    $marketId = (int) $_POST['marketId'];

                    $itemMarketInfo = mssql_fetch_array(mssql_query("SELECT account, itemHex, credits FROM market WHERE marketId = " . $marketId . " AND account = '" . $acc . "' AND sold != 1"));

                    if (!$itemMarketInfo) {
                        throw new Exception('This item is already sold.');
                    }

                    if (acc_online($acc)) {
                        throw new Exception('Your account must be offline.');
                    }

                    if (!insertItemHexToVault($acc, $itemMarketInfo['itemHex'])) {
                        throw new Exception('You don\'t have enough space in your vault.');
                    }

                    mssql_query("DELETE FROM Market WHERE marketid = " . $marketId);
                    mssql_query("DELETE FROM Market_Prices WHERE marketid = " . $marketId);

                    $result = array(
                        'code' => 'ok',
                        'message' => 'Item was successfully removed from market and added to your vault.'
                    );
                } catch (Exception $e) {
                    $result = array('code' => 'error', 'message' => $e->getMessage());
                }

                header('Content-Type: application/json');
                echo json_encode($result);
            }
        }
    }
}
?>