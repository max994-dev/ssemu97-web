<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();
if (logged()) {
    $config = $blackmu['getUniqueItem'];

    if (!$config['enabled']) {
        die('This option is currently disabled.');
    }

    $itemsConfig = getWebBankItemsConfig('alias');
    $requiredItemCount = $config['price']['count'];
    $requiredItemAlias = $config['price']['alias'];
    $requiredItemName = $itemsConfig[$requiredItemAlias]['name'];

    function getUniqueItems()
    {
        $query = mssql_query("SELECT name, uid, x, y, case when type >= 7 and type <= 12 then 1 end as priority from [AllItems]
            where uniqueItemEnabled = 1
            order by priority desc, name
        ");

        $uniqueItems = [];

        while ($item = mssql_fetch_array($query)) {
            $uniqueItems[] = $item;
        }

        return $uniqueItems;
    }

    $uniqueItems = getUniqueItems();
    $maxWidth = max(array_map(function ($item) {
        return $item['x'];
    }, $uniqueItems));
    $maxHeight = max(array_map(function ($item) {
        return $item['y'];
    }, $uniqueItems));

    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            function showVault() {
                $.post('mods/webshop/getUniqueItem.php', {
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
                // Initialize Bootstrap popovers for available items
                var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
                var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
                    return new bootstrap.Popover(popoverTriggerEl);
                });

                // Only call showVault if vault container is visible
                var $vault = $("#vault");
                if ($vault.length > 0 && $vault.is(':visible')) {
                    showVault();
                }

                $("#reload").click(function () {
                    showVault();
                });

                $("#getItem").on("click", function () {
                    var addItemForm = $(this);
                    $.post('mods/webshop/getUniqueItem.php', 'submit=getItem', function (data) {
                        data = $.parseJSON(data);

                        if (data.code == 'ok') {
                            showVault();
                            reloadUserItemsInBank();
                        }

                        showMessage('addItemInfo', data.code, data.message);
                    });

                    return false;
                });
            });
        </script>

        <div class="row g-2">
            <div class="col-12 p-2">
                <div class="alert alert-info">
                    <h6 class="alert-heading mb-2">Information</h6>
                    <p class="mb-1">Here you can get an unique excellent item.</p>
                    <p class="mb-1">Minimum required free space in vault:
                        <?= $maxWidth ?> x
                        <?= $maxHeight ?>
                    </p>
                    <p class="mb-0 fw-bold text-primary">Price:
                        <?= $requiredItemCount ?> x
                        <?= $requiredItemName ?>
                    </p>
                </div>
            </div>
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

                <div id="categoryContent" class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 text-uppercase fw-bold">Available Items</h6>
                        <button type="button" class='btn btn-primary btn-sm' id="getItem">Get Unique Item</button>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2">
                            <? foreach ($uniqueItems as $index => $item):
                                $itemDetails = getItemDetailsByUid($item['uid']);
                                $itemImage = getItemImage($itemDetails, 1, 0); // 1 = excellent item, 0 = default level
                                $qualityClass = getItemQualityClass($itemDetails);
                                $popupData = getItemPopupDataForAvailableItem($itemDetails, 1, 0, 0);
                                ?>
                                <div class="card rounded-5 border-2 <?= $qualityClass ?>-border" data-bs-toggle="popover"
                                    data-bs-trigger="hover" data-bs-placement="auto" data-bs-html="true"
                                    data-bs-content="<?= htmlspecialchars($popupData) ?>">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center overflow-hidden"
                                            style="width: 32px; height: 32px; flex-shrink: 0; background-color: var(--theme-bg-panel);">
                                            <img src="<?= $itemImage ?>" alt="<?= htmlspecialchars($item['name']) ?>"
                                                class="img-fluid" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                        </div>
                                        <span class="text-truncate ms-1"><?= htmlspecialchars($item['name']) ?></span>
                                    </div>
                                </div>
                            <? endforeach; ?>
                        </div>
                    </div>

                </div>
                <div class="mb-3">
                    <div class="message" id="addItemInfo"></div>
                </div>
            </div>


        </div>
    <?php } else if ($_POST["submit"] == "getItem") {
        $acc = secure($_SESSION["username"]);

        try {
            if (acc_online($acc) && !isGM($acc)) {
                throw new Exception('Your account must be offline in order to buy items.');
            }

            if (bankGetItemCount($acc, $requiredItemAlias) < $requiredItemCount) {
                throw new Exception('You don\'t have enough quantity of ' . $requiredItemName . '.');
            }

            $itemUid = $uniqueItems[random_int(0, count($uniqueItems) - 1)]['uid'];
            $itemDetails = getItemDetailsByUid($itemUid);
            $level = random_int(0, 13);
            $option = random_int(0, 4);
            $skill = 1;
            $luck = random_int(0, 1);

            // Handle exc options
            $itemOptions = getItemOptions($itemDetails['ex_type']);
            $excOptions = [0, 0, 0, 0, 0, 0, 0];
            $maxOptions = 0;

            for ($i = 1; $i <= 6; $i++) {
                if ($itemOptions['op' . $i]) {
                    $maxOptions++;
                }
            }

            foreach ($config['excOptionRates'] as $rate) {
                if ($rate - random_int(1, 100) >= 0) {
                    $option = random_int(1, $maxOptions);

                    // loop while uniuqe option is selected
                    while ($excOptions[$option] === 1) {
                        $option = random_int(1, $maxOption);
                    }

                    $excOptions[$option] = 1;
                }
            }

            $addItemStatus = addItemToVaultWithSuccessRate(
                100,
                $maxWidth,
                $maxHeight,
                $acc,
                $itemDetails['type'],
                $itemDetails['id'],
                255,
                $level,
                $option,
                $skill,
                $luck,
                $excOptions[1],
                $excOptions[2],
                $excOptions[3],
                $excOptions[4],
                $excOptions[5],
                $excOptions[6]
            );

            if (!$addItemStatus['success']) {
                throw new Exception('You don\'t have enough space in your vault.');
            }

            bankReduceItem($acc, $requiredItemCount, $requiredItemAlias);

            $result = array(
                'code' => 'ok',
                'message' => 'The item was successfully added to ' . $acc . '\'s vault.'
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    } else if ($_POST["submit"] == "vault") {
        echo json_encode(array('vaultContent' => getVaultContent(secure($_SESSION["username"]))));
    }
}
