<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();

if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            function showVault() {
                $.post('mods/market/additemtomarket.php', {
                    submit: 'vault'
                }, function (data) {
                    $("#vault").html(data.vaultContent);
                    initVaultTooltips();
                }, 'json');
            }

            $(function () {
                showVault();

                $("#reload").click(function () {
                    showVault();
                });

                // Click handler for vault items (updated to work with new vault grid markup)
                $("#vault").on("click", ".vault-slot-filled", function () {
                    var slotId = $(this).data('slot-id');

                    if (slotId === undefined) {
                        return;
                    }

                    $.post('mods/market/additemtomarket.php', {
                        submit: 'addItemToMarket',
                        slotId: slotId
                    }, function (data) {
                        data = $.parseJSON(data);

                        if (data.code == 'error') {
                            showMessage('addItemToMarketInfo', data.code, data.message);

                            if (data.errorCode == 1) {
                                showVault();
                            }
                        } else {
                            $("#itemContainer").html(data.content);
                            initVaultTooltips();
                        }
                    });
                });

                $("#itemContainer").on("submit", "#addItemToMarketForm", function () {
                    $.ajax({
                        url: 'mods/market/additemtomarket.php',
                        type: 'POST',
                        data: 'submit=proceedAddItemToMarket&' + $(this).serialize(),
                        success: function (data) {
                            data = $.parseJSON(data);

                            showMessage('addItemToMarketInfo', data.code, data.message);

                            if (data.code == 'ok' || data.code == 'failed' || data.code == 'error' && data.errorCode == 1) {
                                $("#itemContainer").empty();
                                showVault();
                            }

                            if (data.code == 'ok') {
                                reloadUserCredits();
                                reloadUserItemsInBank();
                            }
                        }
                    });

                    return false;
                });
            });
        </script>

        <div class="row">
            <div class="col-12">
                <div class="alert alert-info">
                    <h6 class="alert-heading mb-2">Information</h6>
                    <p class="mb-1">Here you can add items for sale in the market.</p>
                    <p class="mb-1">Items can be sold for rena and credits.</p>
                    <p class="mb-1">Adding an item to the market costs <?= $blackmu['market']['requiredCredits'] ?> credits.</p>
                    <p class="mb-1">Required resets: <?= $blackmu['market']['requiredResets'] ?></p>
                    <p class="mb-0">You can select item by clicking on it.</p>
                </div>

            </div>
            <div class="col-5">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-box me-2"></i>Vault</span>
                        <button type="button" id="reload" class="btn btn-sm"><i class="fas fa-redo me-2"></i>Reload</button>
                    </div>
                    <div class="card-body p-2">
                        <div id="vault" class="d-flex justify-content-center"></div>
                    </div>
                </div>
            </div>
            <div class="col-7">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="mb-0 text-uppercase fw-bold">Add Item to Market</h6>
                    </div>
                    <div class="card-body">
                        <div id="itemContainer">
                            <p>Please select an item from the vault to add to the market.</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <div class="mb-0">
            <div class="message" id="addItemToMarketInfo"></div>
        </div>
    <? } else {
        if ($_POST["submit"] == "vault") {
            header('Content-Type: application/json');
            echo json_encode(array('vaultContent' => getVaultContent(secure($_SESSION["username"]))));
        } else {
            if ($_POST["submit"] == "addItemToMarket") {
                $acc = secure($_SESSION["username"]);
                $slot = (int) $_POST["slotId"];
                $itemHex = getVaultHex($acc, $slot);

                $itemInfo = itemInfo($itemHex);

                try {
                    if (!$itemInfo) {
                        throw new Exception('There was an error with the item.', 1);
                    }

                    $itemsConfig = getWebBankItemsConfig();

                    $content = '
                        <form method="POST" action="" id="addItemToMarketForm">
                            <input type="hidden" name="itemHex" value="' . $itemHex . '">
                            <input type="hidden" name="slot" value="' . $slot . '">
                            
                            <div class="card bg-dark mb-3">
                                <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 200px; background-color: var(--theme-bg-panel);">
                                    ' . $itemInfo['item'] . '
                                </div>
                            </div>
                            <div class="d-flex mb-2 align-items-center gap-3">
                                <label class="form-label mb-0 text-end text-nowrap" style="min-width: 200px;">Credits</label>
                                <input type="text" name="price_credits" class="form-control flex-fill"/>
                            </div>';
                    foreach ($itemsConfig as $itemConfig) {
                        $content .= '<div class="d-flex mb-2 align-items-center gap-3">
                            <label class="form-label mb-0 text-end text-nowrap" style="min-width: 200px;">' . $itemConfig['name'] . '</label>
                            <input type="text" name="price_' . $itemConfig['alias'] . '" class="form-control flex-fill"/>
                        </div>';
                    }
                    $content .= '
                    <div class="d-flex gap-2 justify-content-center mt-4">
                        <button type="submit" class="btn btn-primary">Add item to market</button>
                    </div>
                </form>';

                    $result = array(
                        'code' => 'ok',
                        'content' => $content
                    );
                } catch (Exception $e) {
                    $result = array('code' => 'error', 'message' => $e->getMessage(), 'errorCode' => $e->getCode());
                }

                echo json_encode($result);
            } else {
                if ($_POST["submit"] == "proceedAddItemToMarket") {
                    $acc = secure($_SESSION["username"]);
                    $slot = (int) $_POST["slot"];
                    $credits = (int) $_POST["price_credits"];

                    $itemHex = getVaultHex($acc, $slot);
                    $decodedItem = decodeItemHex($itemHex);
                    $itemsConfig = getWebBankItemsConfig();

                    $prices = [];

                    foreach ($itemsConfig as $itemConfig) {
                        $amount = (int) $_POST['price_' . $itemConfig['alias']];
                        if ($amount != 0) {
                            $prices[] = [
                                'item' => $itemConfig['alias'],
                                'name' => $itemConfig['name'],
                                'amount' => $amount
                            ];
                        }
                    }

                    try {
                        if ($_POST["itemHex"] != $itemHex || !$decodedItem) {
                            throw new Exception('There was an error with the item.', 1);
                        }

                        if (!canUseMarket($acc)) {
                            throw new Exception('You should have at least ' . $blackmu['market']['requiredResets'] . ' resets in order to use the Market.');
                        }

                        if (getCredits($acc) - $blackmu['market']['requiredCredits'] < 0) {
                            throw new Exception('You don\'t have enough credits to add this item to market.');
                        }

                        if ($credits < 0) {
                            throw new Exception('Credits amount can\'t be negative.');
                        }

                        if ($credits > $blackmu['market']['maxPriceCredits']) {
                            throw new Exception('Maximum credits that you are allowed to set is ' . number_format($blackmu['market']['maxPriceCredits']) . '.');
                        }

                        foreach ($prices as $price) {
                            $priceLimit = $blackmu['market']['maxPriceItems'];

                            if (isset($blackmu['market']['maxPricePerItem']) && isset($blackmu['market']['maxPricePerItem'][$price['item']])) {
                                $priceLimit = $blackmu['market']['maxPricePerItem'][$price['item']];
                            }

                            if ($price['amount'] > $priceLimit) {
                                throw new Exception('Maximum ' . $price['name'] . ' that you are allowed to set is ' . number_format($priceLimit) . '.');
                            }

                            if ($price['amount'] < 0) {
                                throw new Exception($price['name'] . ' amount can\'t be negative.');
                            }
                        }

                        if ($credits == 0 && count($prices) == 0) {
                            throw new Exception('You should set some price for the item.');
                        }

                        if (acc_online($acc)) {
                            throw new Exception('Your account must be offline in order to add item to market.');
                        }

                        if (isDupedItem($decodedItem["serial"])) {
                            throw new Exception('This item is probably duped. Please contact administrator!');
                        }

                        if (!insertItemHexToVault($acc, null, $slot)) {
                            throw new Exception('An error occured while adding item to market.', 1);
                        }

                        // Insert into market and get the inserted ID
                        $insertQuery = "INSERT INTO [market] ([account], [credits], [uid], [itemHex], [optionsCount], [time], [serial]) 
                          OUTPUT INSERTED.[marketId]
                          VALUES('" . $acc . "', " . $credits . ", " . $decodedItem["uid"] . ", '" . $itemHex . "', " . $decodedItem["ops"] . "," . time() . ", '" . $decodedItem["serial"] . "')";

                        $result = mssql_query($insertQuery);
                        if (!$result) {
                            throw new Exception('Failed to insert item into market. Database error.');
                        }

                        $row = mssql_fetch_assoc($result);
                        $marketId = $row['marketId'];


                        if (count($prices) > 0) {
                            $query = 'INSERT INTO [Market_Prices] ([marketId],[item],[amount]) VALUES';
                            $queryValues = [];

                            foreach ($prices as $price) {
                                $queryValues[] = '(' . $marketId . ', \'' . $price['item'] . '\', ' . $price['amount'] . ')';
                            }

                            $query .= implode(',', $queryValues);

                            mssql_query($query);
                        }

                        reduceCredits($acc, $blackmu['market']['requiredCredits']);

                        $result = array(
                            'code' => 'ok',
                            'message' => 'Item was successfully added to market.'
                        );
                    } catch (Exception $e) {
                        $result = array('code' => 'error', 'message' => $e->getMessage(), 'errorCode' => $e->getCode());
                    }

                    echo json_encode($result);
                }
            }
        }
    }
}

?>