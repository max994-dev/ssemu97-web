<?
// die('This option is disabled and will be replaced with an auction system.');

require(__DIR__ . "/../../config.php");

include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();

if (logged()) {
    $acc = secure($_SESSION["username"]);
    $config = $blackmu['scrapOption'];

    if (!$config['enabled']) {
        die('This option is currently disabled.');
    }

    // Get exchange config
    $itemsConfig = getWebBankItemsConfig('alias');
    $requiredItem = [
        'count' => $config['exchangePrice']['count'],
        'alias' => $config['exchangePrice']['alias'],
        'name' => $itemsConfig[$config['exchangePrice']['alias']]['name']
    ];

    $reward = [
        'count' => $config['exchangeReward']['count'],
        'alias' => $config['exchangeReward']['alias'],
        'name' => $itemsConfig[$config['exchangeReward']['alias']]['name']
    ];

    $availableCount = bankGetItemCount($acc, $requiredItem['alias']);
    $minQty = $reward['count'];
    $maxQty = max($minQty, intval($availableCount / $requiredItem['count']));

    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            function showVault() {
                $.post('mods/webshop/scrapSmelter.php', {
                    submit: 'vault'
                }, function (data) {
                    data = $.parseJSON(data);
                    $("#vault").html(data.vaultContent);
                    // Initialize vault tooltips after content loads
                    setTimeout(function () {
                        if (typeof initVaultTooltips === 'function') {
                            initVaultTooltips();
                        }
                    }, 50);
                });
            }

            // Store in global scope so it can be called when tab is shown
            window.showVault = showVault;

            $(function () {
                // Only call showVault if vault container is visible
                var $vault = $("#vault");
                if ($vault.length > 0 && $vault.is(':visible')) {
                    showVault();
                }

                $("#reload").click(function () {
                    showVault();
                });

                $("#vault").on("click", ".item-container", function () {
                    $.post('mods/webshop/scrapSmelter.php', {
                        submit: 'smeltItem',
                        slotId: $(this).data('slotId')
                    }, function (data) {
                        data = $.parseJSON(data);

                        if (data.code == 'error') {
                            showMessage('smeltItemInfo', data.code, data.message);
                            $("#itemEditor").empty();

                            if (data.errorCode == 1) {
                                showVault();
                            }
                        } else {
                            $("#itemEditor").html(data.content);
                        }
                    });
                });

                $("#itemEditor").on("submit", "#upgradeItemForm", function () {
                    $.ajax({
                        url: 'mods/webshop/scrapSmelter.php',
                        type: 'POST',
                        data: 'submit=proceedSmeltItem&' + $(this).serialize(),
                        success: function (data) {
                            data = $.parseJSON(data);

                            showMessage('smeltItemInfo', data.code, data.message);

                            if (data.code == 'ok' || data.code == 'error' && data.errorCode == 1) {
                                $("#itemEditor").empty();
                                showVault();
                            }

                            if (data.code == 'ok') {
                                reloadUserItemsInBank();
                                // Reload exchange form to update available count
                                updateExchangeForm();
                            }
                        }
                    });

                    return false;
                });

                // Exchange form handler
                $("#exchangeScrapForm").sendAjaxRequestOnSubmit(function (data) {
                    if (data.code == 'ok') {
                        reloadUserItemsInBank();

                        var $exchangeCount = $('input[name="exchangeCount"]');
                        $exchangeCount.val(data.minQty);
                        $exchangeCount.attr('min', data.minQty);
                        $exchangeCount.attr('max', data.maxQty);

                        $('#availableScrap').html(data.scrap);
                    }

                    showMessage('exchangeItemInfo', data.code, data.message);
                });

                function updateExchangeForm() {
                    $.post('mods/webshop/scrapSmelter.php', {
                        submit: 'getExchangeData'
                    }, function (data) {
                        data = $.parseJSON(data);
                        $('#availableScrap').html(data.scrap);
                        var $exchangeCount = $('input[name="exchangeCount"]');
                        $exchangeCount.attr('min', data.minQty);
                        $exchangeCount.attr('max', data.maxQty);
                        if (parseInt($exchangeCount.val()) > data.maxQty) {
                            $exchangeCount.val(data.maxQty);
                        }
                    });
                }
            });
        </script>

        <div class="row g-2">
            <div class="col-12">
                <div class="alert alert-info">
                    <h6 class="alert-heading mb-2">Information</h6>
                    <p class="mb-2"><strong>Smelt Items:</strong></p>
                    <p class="mb-1">Here you can smelt excellent items.</p>
                    <p class="mb-1">Each item gives you
                        <?= $config['reward']['count'] ?> x Scrap.
                    </p>
                    <p class="mb-3">Only items with at least
                        <?= $config['itemMinOptions'] ?> excellent options are eligible.
                    </p>
                    <p class="mb-2"><strong>Exchange Scrap:</strong></p>
                    <p class="mb-1">Here you can exchange
                        <?= $requiredItem['name'] ?> for a reward.
                    </p>
                    <p class="mb-0">
                        Exchange rate:
                        <span class="fw-bold text-primary">
                            <?= $requiredItem['count'] ?> x
                            <?= $requiredItem['name'] ?>
                        </span>
                        =
                        <span class="fw-bold text-primary">
                            <?= $reward['count'] ?> x
                            <?= $reward['name'] ?>
                        </span>
                    </p>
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
                        <h6 class="mb-0 text-uppercase fw-bold">Scrap Items</h6>
                    </div>
                    <div class="card-body">
                        <form id="exchangeScrapForm" action="mods/webshop/scrapSmelter.php" method="POST"
                            class="card border-primary">
                            <div class="card-header bg-primary bg-opacity-10">
                                <h6 class="mb-0 text-uppercase fw-bold">Exchange</h6>
                            </div>
                            <div class="card-body">

                                <input type="hidden" name="submit" value="exchange" />

                                <div class="mb-3 d-flex align-items-center gap-3">
                                    <label class="form-label mb-0 text-end" style="min-width: 150px;">Available
                                        <?= $requiredItem['name'] ?></label>
                                    <div class="flex-fill">
                                        <span id="availableScrap" class="fw-bold"><?= number_format($availableCount) ?></span>
                                    </div>
                                </div>
                                <div class="mb-3 d-flex align-items-center gap-3">
                                    <label class="form-label mb-0 text-end"
                                        style="min-width: 150px;"><?= $reward['name'] ?></label>
                                    <input name="exchangeCount" type="number" class="form-control flex-fill"
                                        min="<?= $minQty ?>" max="<?= $maxQty ?>" value="<?= $minQty ?>">
                                </div>
                                <div class="d-flex gap-2 justify-content-center">
                                    <button type="submit" class="btn btn-primary" id="getItem">EXCHANGE</button>
                                </div>
                            </div>
                        </form>

                        <div id="itemEditor" class="mb-3">
                            <div class="card border-warning">
                                <div class="card-header bg-warning bg-opacity-10">
                                    <h6 class="mb-0 text-uppercase fw-bold">Smelt Item</h6>
                                </div>
                                <div class="card-body">
                                    <p class="mb-0 small">Select item in the vault to smelt. </p>
                                    <p class="mb-0 small">You will need to select the item and click the smelt button.</p>
                                </div>
                            </div>
                        </div>
                        <div class="mb-0">
                            <div class="message" id="smeltItemInfo"></div>
                        </div>

                        <div class="mb-0">
                            <div class="message" id="exchangeItemInfo"></div>
                        </div>
                    </div>
                </div>
            </div>


        </div>
    <? } elseif ($_POST["submit"] == "vault") {
        echo json_encode(array('vaultContent' => getVaultContent(secure($_SESSION["username"]))));
    } elseif ($_POST["submit"] == "getExchangeData") {
        $acc = secure($_SESSION["username"]);
        $availableCount = bankGetItemCount($acc, $requiredItem['alias']);
        $minQty = $reward['count'];
        $maxQty = max($minQty, intval($availableCount / $requiredItem['count']));

        echo json_encode(array(
            'scrap' => number_format($availableCount),
            'minQty' => $minQty,
            'maxQty' => $maxQty
        ));
    } elseif ($_POST["submit"] == "smeltItem") {
        $acc = secure($_SESSION["username"]);
        $slot = (int) $_POST["slotId"];
        $itemHex = getVaultHex($acc, $slot);

        $decodedItem = decodeItemHex($itemHex);

        try {
            if (!$decodedItem) {
                throw new Exception('There was an error with the item.', 1);
            }

            $itemDetails = getItemDetailsByUid($decodedItem['uid']);
            $itemOptions = getItemOptions(
                $itemDetails['ex_type'],
                $itemDetails['optionType'],
                $decodedItem["level"],
                $decodedItem["option"]
            );

            if ($decodedItem["ops"] < $config['itemMinOptions'] || $itemDetails['ex_type'] < 0) {
                throw new Exception('You can only smelt excellent items with minimum ' . $config['itemMinOptions'] . ' options.');
            }

            $currentItemOptions = "";

            for ($i = 1; $i <= 6; $i++) {
                if ($decodedItem['op' . $i]) {
                    $currentItemOptions .= "<p class='color-excellent-option'>" . $itemOptions['op' . $i] . "</p>";
                }
            }

            if ($itemOptions['hasTitleExcellent']) {
                $colorClass = 'color-excellent'; //Green -> Excellent Item
                $itemSpecialType = 1; // 1 means excellent item
                $itemDetails['name'] = 'Excellent ' . $itemDetails['name'];
            } else {
                if ($decodedItem["option"] > 1 || $decodedItem["luck"]) {
                    $colorClass = 'color-low-level';
                }

                if ($decodedItem["level"] > 6 || !$itemOptions['hasTitleExcellent']) {
                    $colorClass = 'color-high-level';
                }
            }

            $image = getItemImage(
                $itemDetails,
                $itemSpecialType,
                $decodedItem["level"]
            );

            $content = "
            <div class='card border-warning'>
                <div class='card-header bg-warning bg-opacity-10'>
                    <h6 class='mb-0 text-uppercase fw-bold'>" . $itemDetails['name'] . "</h6>
                </div>
                <div class='card-body'>
                    <div class='d-flex align-items-center justify-content-center mb-3' style='background-color: var(--theme-bg-panel); padding: 10px;'>
                        <img class='img-fluid' src='" . $image . "'>
                    </div>
                        <form method='POST' action='' id='upgradeItemForm'>
                            <input type='hidden' name='itemHex' value='" . $itemHex . "'>
                            <input type='hidden' name='slot' value='" . $slot . "'>";

            foreach (explode("\n", $currentItemOptions) as $option) {
                if (trim($option)) {
                    $content .= "<div class='mb-2 text-center'>
                                    <div>" . $option . "</div>
                                </div>";
                }
            }

            $content .= "<div class='d-flex justify-content-center mt-3'>
                                    <button type='submit' class='btn btn-primary'>Smelt</button>
                                </div>
                            </form>
                </div>
            </div>";

            $result = array(
                'code' => 'ok',
                'content' => $content
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage(), 'errorCode' => $e->getCode());
        }

        echo json_encode($result);
    } elseif ($_POST["submit"] == "proceedSmeltItem") {
        $acc = secure($_SESSION["username"]);
        $slot = (int) $_POST["slot"];
        $optionToAdd = (int) $_POST["optionToAdd"];

        $itemHex = getVaultHex($acc, $slot);
        $decodedItem = decodeItemHex($itemHex);
        $itemDetails = getItemDetailsByUid($decodedItem['uid']);

        try {
            if ($_POST["itemHex"] != $itemHex || $decodedItem["ops"] < $config['itemMinOptions'] || $itemDetails['ex_type'] < 0) {
                throw new Exception('There was an error with the item.', 1);
            }

            if (acc_online($acc)) {
                throw new Exception('Your account must be offline in order to upgrade your item.');
            }

            if (!insertItemHexToVault($acc, null, $slot)) {
                throw new Exception('An error occured while smelting your item.', 1);
            }

            $result = [
                'code' => 'ok',
                'message' => 'Item was successfully smelted.'
            ];

            bankAddItem($acc, $config['reward']['count'], $config['reward']['alias']);
        } catch (Exception $e) {
            $result = ['code' => 'error', 'message' => $e->getMessage(), 'errorCode' => $e->getCode()];
        }

        echo json_encode($result);
    } elseif ($_POST["submit"] == "exchange") {
        $exchangeCount = intval($_POST['exchangeCount']);
        $price = $exchangeCount * $requiredItem['count'];

        try {
            if ($exchangeCount < $minQty || $exchangeCount > $maxQty) {
                throw new Exception('You can only exchange between ' . $minQty . ' and ' . $maxQty . ' ' . $requiredItem['name'] . '.');
            }

            if ($price > $availableCount) {
                throw new Exception('You don\'t have enough ' . $requiredItem['name'] . '.');
            }

            $newScrap = bankReduceItem($acc, $price, $requiredItem['alias']);
            bankAddItem($acc, $exchangeCount, $reward['alias']);

            $result = array(
                'code' => 'ok',
                'message' => 'You have successfully exchanged ' . $price . ' ' . $requiredItem['name'] . '.',
                'scrap' => number_format($newScrap),
                'minQty' => $minQty,
                'maxQty' => max($minQty, intval($newScrap / $requiredItem['count']))
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    }
}
?>