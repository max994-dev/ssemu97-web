<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();
if (logged()) {
    $config = $blackmu['getAncientItem'];
    $itemsConfig = getWebBankItemsConfig('alias');
    $requiredItemCount = $config['price']['count'];
    $requiredItemAlias = $config['price']['alias'];
    $requiredItemName = $itemsConfig[$requiredItemAlias]['name'];

    $ancientItemsParams = mssql_fetch_array(mssql_query("SELECT max(ancItems.uid) as maxUid, max(items.x) as maxWidth, max(items.y) as maxHeight 
    FROM [AllItems_AncientItems] as ancItems, [AllItems] as items where ancItems.id = items.id and ancItems.type = items.type"));

    if (!isset($_POST["submit"])) {

        $ancientSetsQuery = mssql_query("SELECT ancItems.uid, concat(ancSets.name, ' ', allitems.name) as name
            FROM [AllItems_AncientItems] ancItems, [AllItems] allItems, [AllItems_AncientSets] ancSets 
            where ancItems.type = allItems.type and ancItems.id = allItems.id and ancSets.id = ancItems.setId 
            order by ancItems.uid
        ");

        $ancientItems = [];
        while ($item = mssql_fetch_array($ancientSetsQuery)) {
            $ancientItems[] = $item;
        }
        ?>
        <script type="text/javascript">
            function showVault() {
                $.post('mods/webshop/getAncientItem.php', {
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
                    $.post('mods/webshop/getAncientItem.php', 'submit=getItem', function (data) {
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
                    <p class="mb-1">Here you can get a random ancient item.</p>
                    <p class="mb-1">Minimum required free space in vault:
                        <?= $ancientItemsParams['maxWidth'] ?> x
                        <?= $ancientItemsParams['maxHeight'] ?>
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
                        <button type="button" class='btn btn-primary btn-sm' id="getItem">Get Random Item</button>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2">
                            <? foreach ($ancientItems as $item):
                                $itemDetails = getAncientItemDetailsByUid($item['uid']);
                                $itemImage = getItemImage($itemDetails, 2, 0); // 2 = ancient item, 0 = default level
                                // For ancient items, create a decoded item structure
                                $decodedItemForQuality = array('ancientType' => 1, 'level' => 0);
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

            $itemDetails = getAncientItemDetailsByUid(random_int(1, $ancientItemsParams['maxUid']));
            $level = random_int(0, 13);
            $option = random_int(0, 4);
            $skill = 1;
            $luck = random_int(0, 1);

            $addItemStatus = addItemToVaultWithSuccessRate(
                100,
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
                0,
                0,
                0,
                0,
                0,
                0,
                $itemDetails['ancientType']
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
