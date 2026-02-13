<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();
if (logged()) {
    $config = $blackmu['addLuck'];
    $itemsConfig = getWebBankItemsConfig('alias');
    $requiredItemCount = $config['price']['count'];
    $requiredItemAlias = $config['price']['alias'];
    $requiredItemName = $itemsConfig[$requiredItemAlias]['name'];

    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            function showVault() {
                $.post('mods/webshop/addLuck.php', {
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
                    $.post('mods/webshop/addLuck.php', {
                        submit: 'addLuck',
                        slotId: $(this).data('slotId')
                    }, function (data) {
                        data = $.parseJSON(data);

                        if (data.code == 'error') {
                            showMessage('addLuckInfo', data.code, data.message);
                            $("#itemEditor").empty();

                            if (data.errorCode == 1) {
                                showVault();
                            }
                        } else {
                            $("#itemEditor").html(data.content);
                        }
                    });
                });

                $("#itemEditor").on("submit", "#addLuckForm", function () {
                    $.ajax({
                        url: 'mods/webshop/addLuck.php',
                        type: 'POST',
                        data: 'submit=proceedAddLuck&' + $(this).serialize(),
                        success: function (data) {
                            data = $.parseJSON(data);

                            showMessage('addLuckInfo', data.code, data.message);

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
            });
        </script>

        <div class="row g-2">
            <div class="col-5 p-2">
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

            <div class="col-7 p-2">
                
                <div id="itemEditor"></div>
                <div class="alert alert-info mb-3">
                    <h6 class="alert-heading mb-2">Information</h6>
                    <p class="mb-1">Here you can add luck to your items which have minimum
                        <?= $config['itemMinOptions'] ?> excellent option.
                    </p>
                    <p class="mb-1 fw-bold text-primary">Price:
                        <?= $requiredItemCount ?> x
                        <?= $requiredItemName ?>
                    </p>
                </div>

                <div class="mb-0">
                    <div class="message" id="addLuckInfo"></div>
                </div>
            </div>
        </div>
    <? } elseif ($_POST["submit"] == "vault") {
        echo json_encode(array('vaultContent' => getVaultContent(secure($_SESSION["username"]))));
    } elseif ($_POST["submit"] == "addLuck") {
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
                throw new Exception('You can only upgrade excellent items with minimum ' . $config['itemMinOptions'] . ' options.');
            }


            if ($itemDetails['luck'] < 1) {
                throw new Exception('You cannot add luck to this item.');
            }

            if ($decodedItem["luck"]) {
                throw new Exception('This item already has luck.');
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
            <div class='row'>
                <div class='col-3 p-2'>
                    <div class='card'>
                        <div class='card-body d-flex align-items-center justify-content-center'>
                            <img class='img-fluid w-75 mx-auto' src='" . $image . "'>
                        </div>
                    </div>
                </div>
                <div class='col-9 p-2'>
                <div class='card'>
                    <div class='card-body'>
                        <form method='POST' action='' id='addLuckForm'>
                            <input type='hidden' name='itemHex' value='" . $itemHex . "'>
                            <input type='hidden' name='slot' value='" . $slot . "'>
                            <table class='table table-dark w-100'>
                                <tr class='head'>
                                    <td colspan='2' class='text-center'>
                                        <span class='" . $colorClass . "'>" . $itemDetails['name'] . "</span>
                                    </td>
                                </tr>
                                <tr>";

            foreach (explode("\n", $currentItemOptions) as $option) {
                $content .= "<td class='text-center'>
                                            <div class='fw-bold'>" . $option . "</div>
                                        </td>";
            }

            $content .= "</tr><tr class='alt1'>
                                    <td colspan='2' class='text-center'>
                                        <button type='submit' class='btn btn-primary'>Add Luck</button>
                                    </td>
                                </tr>
                            </table>
                        </form>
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
    } elseif ($_POST["submit"] == "proceedAddLuck") {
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
                $decodedItem['ops'] < $config['itemMinOptions'] ||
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
    }
}
