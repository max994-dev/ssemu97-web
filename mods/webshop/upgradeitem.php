<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();
if (logged()) {
    $acc = secure($_SESSION["username"]);
    
    // Add Luck config
    $addLuckConfig = $blackmu['addLuck'];
    $itemsConfig = getWebBankItemsConfig('alias');
    $requiredItemCount = $addLuckConfig['price']['count'];
    $requiredItemAlias = $addLuckConfig['price']['alias'];
    $requiredItemName = $itemsConfig[$requiredItemAlias]['name'];

    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            function showVault() {
                $.post('mods/webshop/upgradeitem.php', {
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
                    $.post('mods/webshop/upgradeitem.php', {
                        submit: 'getItemInfo',
                        slotId: $(this).data('slotId')
                    }, function (data) {
                        data = $.parseJSON(data);

                        if (data.code == 'error') {
                            showMessage('upgradeItemInfo', data.code, data.message);
                            $("#itemEditor").empty();

                            if (data.errorCode == 1) {
                                showVault();
                            }
                        } else {
                            $("#itemEditor").html(data.content);
                        }
                    });
                });

                // Add Luck form handler
                $("#itemEditor").on("submit", "#addLuckForm", function () {
                    $.ajax({
                        url: 'mods/webshop/upgradeitem.php',
                        type: 'POST',
                        data: 'submit=proceedAddLuck&' + $(this).serialize(),
                        success: function (data) {
                            data = $.parseJSON(data);

                            showMessage('upgradeItemInfo', data.code, data.message);

                            if (data.code == 'ok' || data.code == 'error' && data.errorCode == 1) {
                                $("#itemEditor").empty();
                                showVault();
                            }

                            if (data.code == 'ok') {
                                reloadUserItemsInBank();
                            }
                        }
                    });

                    return false;
                });

                // Add Options form handler
                $("#itemEditor").on("submit", "#upgradeItemForm", function () {
                    $.ajax({
                        url: 'mods/webbank/upgradeitem.php',
                        type: 'POST',
                        data: 'submit=proceedUpgradeItem&' + $(this).serialize(),
                        success: function (data) {
                            data = $.parseJSON(data);

                            showMessage('upgradeItemInfo', data.code, data.message);

                            if (data.code == 'ok' || data.code == 'failed' || data.code == 'error' && data.errorCode == 1) {
                                $("#itemEditor").empty();
                                showVault();
                            }

                            if (data.code == 'ok' || data.code == 'failed') {
                                reloadUserCredits();
                                reloadUserItemsInBank();
                            }
                        }
                    });

                    return false;
                });
            });
        </script>

        <div class="row g-2">
            <div class="col-12">
                <div class="alert alert-info">
                    <h6 class="alert-heading mb-2">Information</h6>
                    <p class="mb-2"><strong>Add Luck:</strong></p>
                    <p class="mb-1">Add luck to excellent items with minimum <?= $addLuckConfig['itemMinOptions'] ?> excellent options.</p>
                    <p class="mb-3 fw-bold text-primary">Price: <?= $requiredItemCount ?> x <?= $requiredItemName ?></p>
                    <p class="mb-2"><strong>Add Options:</strong></p>
                    <p class="mb-1">Upgrade items up to <?= $blackmu['upgrateItem']['itemMaxOptions'] ?> excellent options.</p>
                    <p class="mb-1 fw-bold text-primary">Cost: <?= $blackmu['upgrateItem']['requiredRena'] ?> rena & <?= $blackmu['upgrateItem']['requiredCredits'] ?> credits per option.</p>
                    <p class="mb-1">Success rate: <?= $blackmu['upgrateItem']['successRate'] ?>%</p>
                    <p class="mb-0"><? echo $blackmu['upgrateItem']['loseItemOnFail'] ? 'If upgrade fails, you will lose your item, rena, and credits.' : 'If upgrade fails, you will lose rena and credits.'; ?></p>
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
                <div id="itemEditor" class="h-100">
                    <div class="card h-100">
                        <div class="card-header">
                            <h6 class="mb-0 text-uppercase fw-bold">Select Item</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-0 small">Select item in the vault to upgrade.</p>
                        </div>
                    </div>
                </div>
            </div>

            

            <div class="mb-0">
                <div class="message" id="upgradeItemInfo"></div>
            </div>
        </div>
    <? } else {
        if ($_POST["submit"] == "vault") {
            echo json_encode(array('vaultContent' => getVaultContent(secure($_SESSION["username"]))));
        } else if ($_POST["submit"] == "getItemInfo") {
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

                if ($itemOptions['hasTitleExcellent']) {
                    $colorClass = 'color-excellent';
                    $itemSpecialType = 1;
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

                $currentItemOptions = "";
                for ($i = 1; $i <= 6; $i++) {
                    if ($decodedItem['op' . $i]) {
                        $currentItemOptions .= "<div class='mb-2 text-center'><div class='fw-bold color-excellent-option'>" . $itemOptions['op' . $i] . "</div></div>";
                    }
                }

                // Check if item can add luck
                $canAddLuck = false;
                $addLuckError = "";
                if ($decodedItem["ops"] >= $addLuckConfig['itemMinOptions'] && $itemDetails['ex_type'] >= 0) {
                    if ($itemDetails['luck'] >= 1) {
                        if (!$decodedItem["luck"]) {
                            $canAddLuck = true;
                        } else {
                            $addLuckError = "This item already has luck.";
                        }
                    } else {
                        $addLuckError = "You cannot add luck to this item.";
                    }
                } else {
                    $addLuckError = "You can only upgrade excellent items with minimum " . $addLuckConfig['itemMinOptions'] . " options.";
                }

                // Check if item can add options
                $canAddOptions = false;
                $addOptionsError = "";
                $availableOptions = "";
                if ($decodedItem["ops"] >= $blackmu['upgrateItem']['itemMinOptions'] && 
                    $decodedItem["ops"] < $blackmu['upgrateItem']['itemMaxOptions'] && 
                    $itemDetails['ex_type'] >= 0) {
                    for ($i = 1; $i <= 6; $i++) {
                        if (!$decodedItem['op' . $i] && $itemOptions['op' . $i]) {
                            $availableOptions .= "<option value='" . $i . "'>" . $itemOptions['op' . $i] . "</option>";
                        }
                    }
                    if ($availableOptions) {
                        $canAddOptions = true;
                    } else {
                        $addOptionsError = "You have added all available options for this item.";
                    }
                } else {
                    $addOptionsError = "You can only upgrade excellent items with " . $blackmu['upgrateItem']['itemMinOptions'] . " to " . ($blackmu['upgrateItem']['itemMaxOptions'] - 1) . " options.";
                }

                $content = "
                <div class='card'>
                    <div class='card-header'>
                        <h6 class='mb-0 text-uppercase fw-bold'><span class='" . $colorClass . "'>" . $itemDetails['name'] . "</span></h6>
                    </div>
                    <div class='card-body'>
                        <div class='row g-3'>
                            <div class='col-12'>
                                <div class='card bg-dark'>
                                    <div class='card-body d-flex align-items-center justify-content-center' style='min-height: 200px; background-color: var(--theme-bg-panel);'>
                                        <img class='img-fluid' src='" . $image . "'>
                                    </div>
                                </div>
                            </div>
                            <div class='col-12'>
                                " . $currentItemOptions . "
                                
                                <div class='row g-3 mt-2'>
                                    <div class='col-12'>
                                        <div class='card border-primary'>
                                            <div class='card-header bg-primary bg-opacity-10'>
                                                <h6 class='mb-0'>Add Luck</h6>
                                            </div>
                                            <div class='card-body'>";
                
                if ($canAddLuck) {
                    $content .= "<form method='POST' action='' id='addLuckForm'>
                                    <input type='hidden' name='itemHex' value='" . $itemHex . "'>
                                    <input type='hidden' name='slot' value='" . $slot . "'>
                                    <div class='text-center'>
                                        <button type='submit' class='btn btn-primary'>Add Luck</button>
                                    </div>
                                </form>";
                } else {
                    $content .= "<p class='text-muted mb-0 small'>" . $addLuckError . "</p>";
                }

                $content .= "</div></div></div>
                                    <div class='col-12'>
                                        <div class='card border-warning'>
                                            <div class='card-header bg-warning bg-opacity-10'>
                                                <h6 class='mb-0'>Add Options</h6>
                                            </div>
                                            <div class='card-body'>";
                
                if ($canAddOptions) {
                    $content .= "<form method='POST' action='' id='upgradeItemForm'>
                                    <input type='hidden' name='itemHex' value='" . $itemHex . "'>
                                    <input type='hidden' name='slot' value='" . $slot . "'>
                                    <div class='mb-3'>
                                        <label class='form-label small'>Option to add:</label>
                                        <select name='optionToAdd' class='form-select form-select-sm'>" . $availableOptions . "</select>
                                    </div>
                                    <div class='text-center'>
                                        <button type='submit' class='btn btn-warning'>Upgrade</button>
                                    </div>
                                </form>";
                } else {
                    $content .= "<p class='text-muted mb-0 small'>" . $addOptionsError . "</p>";
                }

                $content .= "</div></div></div>
                                </div>
                            </div>
                        </div>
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
        } else if ($_POST["submit"] == "proceedAddLuck") {
            $acc = secure($_SESSION["username"]);
            $slot = (int) $_POST["slot"];
            $itemHex = getVaultHex($acc, $slot);
            $decodedItem = decodeItemHex($itemHex);
            $itemDetails = getItemDetailsByUid($decodedItem['uid']);

            try {
                $upgradedItemHex = generateItemHex(
                    $decodedItem["type"],
                    $decodedItem["id"],
                    $decodedItem["durability"],
                    $decodedItem["level"],
                    $decodedItem["option"],
                    $decodedItem["skill"],
                    1, // luck
                    $decodedItem["op1"],
                    $decodedItem["op2"],
                    $decodedItem["op3"],
                    $decodedItem["op4"],
                    $decodedItem["op5"],
                    $decodedItem["op6"],
                    $decodedItem["ancientType"],
                    $decodedItem["mixedOption"],
                    $decodedItem["harmonyType"],
                    $decodedItem["harmonyLevel"],
                    $decodedItem["serial"],
                    $decodedItem["notDecoded"]
                );

                if (
                    $_POST['itemHex'] != $itemHex ||
                    $itemHex == $upgradedItemHex ||
                    $decodedItem['luck'] > 0 ||
                    $decodedItem['ops'] < $addLuckConfig['itemMinOptions'] ||
                    $itemDetails['ex_type'] < 0
                ) {
                    throw new Exception('There was an error with the item.', 1);
                }

                if (bankGetItemCount($acc, $requiredItemAlias) < $requiredItemCount) {
                    throw new Exception('You don\'t have enough quantity of ' . $requiredItemName . '.');
                }

                if (acc_online($acc)) {
                    throw new Exception('Your account must be offline in order to upgrade your item.');
                }

                if (!insertItemHexToVault($acc, $upgradedItemHex, $slot)) {
                    throw new Exception('An error occured while upgrading your item.', 1);
                }

                $result = array(
                    'code' => 'ok',
                    'message' => 'Luck was successfully added.'
                );

                bankReduceItem($acc, $requiredItemCount, $requiredItemAlias);
            } catch (Exception $e) {
                $result = array('code' => 'error', 'message' => $e->getMessage(), 'errorCode' => $e->getCode());
            }

            echo json_encode($result);
        } else if ($_POST["submit"] == "proceedUpgradeItem") {
            $acc = secure($_SESSION["username"]);
            $slot = (int) $_POST["slot"];
            $optionToAdd = (int) $_POST["optionToAdd"];

            $itemHex = getVaultHex($acc, $slot);
            $decodedItem = decodeItemHex($itemHex);
            $itemDetails = getItemDetailsByUid($decodedItem['uid']);

            try {
                $decodedItem['op' . $optionToAdd] = 1;

                $upgradedItemHex = generateItemHex(
                    $decodedItem["type"],
                    $decodedItem["id"],
                    $decodedItem["durability"],
                    $decodedItem["level"],
                    $decodedItem["option"],
                    $decodedItem["skill"],
                    $decodedItem["luck"],
                    $decodedItem["op1"],
                    $decodedItem["op2"],
                    $decodedItem["op3"],
                    $decodedItem["op4"],
                    $decodedItem["op5"],
                    $decodedItem["op6"],
                    $decodedItem["ancientType"],
                    $decodedItem["mixedOption"],
                    $decodedItem["harmonyType"],
                    $decodedItem["harmonyLevel"],
                    $decodedItem["serial"],
                    $decodedItem["notDecoded"]
                );

                if ($_POST["itemHex"] != $itemHex || $itemHex == $upgradedItemHex || $decodedItem["ops"] < $blackmu['upgrateItem']['itemMinOptions'] || $decodedItem["ops"] >= $blackmu['upgrateItem']['itemMaxOptions'] || $itemDetails['ex_type'] < 0) {
                    throw new Exception('There was an error with the item.', 1);
                }

                if (bankGetItemCount($acc, 'rena') - $blackmu['upgrateItem']['requiredRena'] < 0) {
                    throw new Exception('You don\'t have enough rena to upgrade this item.');
                }

                if (getCredits($acc) - $blackmu['upgrateItem']['requiredCredits'] < 0) {
                    throw new Exception('You don\'t have enough credits to upgrade this item.');
                }

                if (acc_online($acc)) {
                    throw new Exception('Your account must be offline in order to upgrade your item.');
                }

                if (random_int(1, 100) > $blackmu['upgrateItem']['successRate']) {
                    if ($blackmu['upgrateItem']['loseItemOnFail'] && !insertItemHexToVault($acc, null, $slot)) {
                        throw new Exception('An error occured while upgrading your item.', 1);
                    }

                    $result = array(
                        'code' => 'failed',
                        'message' => 'Item upgrade failed. You lost ' . ($blackmu['upgrateItem']['loseItemOnFail'] ? 'your item and ' : '') . $blackmu['upgrateItem']['requiredRena'] . ' rena and ' . $blackmu['upgrateItem']['requiredCredits'] . ' credits.'
                    );
                } else {
                    if (!insertItemHexToVault($acc, $upgradedItemHex, $slot)) {
                        throw new Exception('An error occured while upgrading your item.', 1);
                    }

                    $result = array(
                        'code' => 'ok',
                        'message' => 'Item was successfully upgraded.'
                    );
                }

                bankReduceItem($acc, $blackmu['upgrateItem']['requiredRena'], 'rena');
                reduceCredits($acc, $blackmu['upgrateItem']['requiredCredits']);
            } catch (Exception $e) {
                $result = array('code' => 'error', 'message' => $e->getMessage(), 'errorCode' => $e->getCode());
            }

            echo json_encode($result);
        }
    }
}
?>
