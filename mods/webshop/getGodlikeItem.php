<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();
if (logged()) {
    $config = $blackmu['getGodlikeItem'];

    if (!$config['enabled']) {
        die('This option is currently disabled.');
    }

    $itemsConfig = getWebBankItemsConfig('alias');
    $requiredItemCount = $config['price']['count'];
    $requiredItemAlias = $config['price']['alias'];
    $requiredItemName = $itemsConfig[$requiredItemAlias]['name'];
    
    // Check if godlikeItemEnabled column exists
    $checkColumn = mssql_query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = 'AllItems_AncientItems' AND COLUMN_NAME = 'godlikeItemEnabled'");
    $hasGodlikeFlag = mssql_num_rows($checkColumn) > 0;
    $whereClause = $hasGodlikeFlag ? "and ancItems.godlikeItemEnabled = 1" : "";
    
    $ancientItemsParams = mssql_fetch_array(mssql_query("SELECT max(ancItems.uid) as maxUid, max(items.x) as maxWidth, max(items.y) as maxHeight 
    FROM [AllItems_AncientItems] as ancItems, [AllItems] as items 
    where ancItems.id = items.id and ancItems.type = items.type $whereClause"));

    if (!isset($_POST["submit"])) {
        // Check if godlikeItemEnabled column exists
        $checkColumn = mssql_query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_NAME = 'AllItems_AncientItems' AND COLUMN_NAME = 'godlikeItemEnabled'");
        $hasGodlikeFlag = mssql_num_rows($checkColumn) > 0;
        
        $whereClause = $hasGodlikeFlag ? "and ancItems.godlikeItemEnabled = 1" : "";
        
        $ancientSetsQuery = mssql_query("SELECT ancItems.uid, concat(ancSets.name, ' ', allitems.name) as name
            FROM [AllItems_AncientItems] ancItems, [AllItems] allItems, [AllItems_AncientSets] ancSets 
            where ancItems.type = allItems.type and ancItems.id = allItems.id and ancSets.id = ancItems.setId 
            $whereClause
            order by ancItems.uid
        ");

        $ancientItems = [];
        while ($item = mssql_fetch_array($ancientSetsQuery)) {
            $ancientItems[] = $item;
        }
        ?>
        <script type="text/javascript">
            function showVault() {
                $.post('mods/webshop/getGodlikeItem.php', {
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
                    $.post('mods/webshop/getGodlikeItem.php', 'submit=getItem', function (data) {
                        data = $.parseJSON(data);

                        if (data.code == 'ok') {
                            showVault();
                        }

                        if (data.code == 'ok' || data.code == 'failed') {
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
                    <p class="mb-1">Here you can get a random godlike item.</p>
                    <p class="mb-1">A Godlike item is an ancient item plus excellent options.</p>
                    <p class="mb-1">Minimum required free space in vault:
                        <?= $ancientItemsParams['maxWidth'] ?> x
                        <?= $ancientItemsParams['maxHeight'] ?>
                    </p>
                    <p class="mb-1 fw-bold text-primary">Price:
                        <?= $requiredItemCount ?> x
                        <?= $requiredItemName ?>
                    </p>
                    <p class="mb-0">Getting godlike item success rate is
                        <?= $config['successRate'] ?>%. If you are unlucky you will pay the price but you won't get any item.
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
                        <button type="button" class='btn btn-primary btn-sm' id="getItem">Get Random Item</button>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2">
                            <? foreach ($ancientItems as $item):
                                $itemDetails = getAncientItemDetailsByUid($item['uid']);
                                $itemImage = getItemImage($itemDetails, 2, 0); // 2 = ancient item, 0 = default level
                                // For godlike items, they are ancient + excellent, so create a decoded item structure
                                $decodedItemForQuality = array('ancientType' => 1, 'ops' => 1, 'level' => 0); // Ancient + Excellent = Godlike
                                $qualityClass = getItemQualityClass($itemDetails, $decodedItemForQuality);
                                $popupData = getItemPopupDataForAvailableItem($itemDetails, 2, 0, 1);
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

            // Get random godlike-enabled ancient item
            $checkColumn = mssql_query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_NAME = 'AllItems_AncientItems' AND COLUMN_NAME = 'godlikeItemEnabled'");
            $hasGodlikeFlag = mssql_num_rows($checkColumn) > 0;
            
            if ($hasGodlikeFlag) {
                // Get only enabled godlike items
                $godlikeItemsQuery = mssql_query("SELECT ancItems.uid 
                    FROM [AllItems_AncientItems] ancItems 
                    WHERE ancItems.godlikeItemEnabled = 1");
                $godlikeUids = [];
                while ($row = mssql_fetch_array($godlikeItemsQuery)) {
                    $godlikeUids[] = $row['uid'];
                }
                if (count($godlikeUids) > 0) {
                    $randomUid = $godlikeUids[random_int(0, count($godlikeUids) - 1)];
                    $itemDetails = getAncientItemDetailsByUid($randomUid);
                } else {
                    throw new Exception('No godlike items are currently enabled.');
                }
            } else {
                // Fallback to old method if column doesn't exist
                $itemDetails = getAncientItemDetailsByUid(random_int(1, $ancientItemsParams['maxUid']));
            }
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
                $config['successRate'],
                $ancientItemsParams['maxWidth'],
                $ancientItemsParams['maxHeight'],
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
                $excOptions[6],
                $itemDetails['ancientType']
            );

            if ($addItemStatus['success']) {
                $result = array(
                    'code' => 'ok',
                    'message' => 'The item was successfully added to ' . $acc . '\'s vault.'
                );
            } elseif ($addItemStatus['ERROR_CODE'] === 'NO_LUCK') {
                $result = array(
                    'code' => 'failed',
                    'message' => 'You were out of luck. You lost the required items.'
                );
            } elseif ($addItemStatus['ERROR_CODE'] === 'VAULT_FULL') {
                throw new Exception('You don\'t have enough space in your vault.');
            } else {
                throw new Exception('Technical error occured. Please contact administrator.');
            }

            bankReduceItem($acc, $requiredItemCount, $requiredItemAlias);
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    } else if ($_POST["submit"] == "vault") {
        echo json_encode(array('vaultContent' => getVaultContent(secure($_SESSION["username"]))));
    }
}
