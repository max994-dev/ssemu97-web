<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            let draggedItem = null;
            let draggedFromSlot = null;

            function showVault() {
                $.post('mods/webshop/buyItems.php', {
                    submit: 'vault'
                }, function (data) {
                    $("#vault").html(data.vaultContent);
                    initVaultDragDrop();
                    initVaultTooltips();
                    
                }, 'json');
            }

            function initVaultTooltips() {
                if (typeof bootstrap === 'undefined') {
                    return;
                }
                
                // Handle all item-info elements (vault slots and standalone)
                $('.vault-slot-filled .item-info').each(function () {
                    var $itemInfo = $(this);
                    var popupData = $itemInfo.data('popup');

                    if (!popupData || !popupData.data) {
                        return;
                    }

                    // Remove any existing Bootstrap tooltip instance
                    var existingTooltip = bootstrap.Tooltip.getInstance(this);
                    if (existingTooltip) {
                        existingTooltip.dispose();
                    }
                    
                    // Set Bootstrap tooltip attributes
                    $itemInfo.attr({
                        'data-bs-toggle': 'tooltip',
                        'data-bs-html': 'true',
                        'data-bs-trigger': 'hover',
                        'data-bs-placement': 'right',
                        'title': popupData.data
                    });
                    
                    // Remove the custom data-popup attribute since we're using Bootstrap now
                    $itemInfo.removeAttr('data-popup');
                    
                    // Initialize Bootstrap tooltip with offset to move it more to the right
                    try {
                        new bootstrap.Tooltip(this, {
                            placement: 'right',
                            html: true,
                            trigger: 'hover',
                            offset: [0, 15] // [x, y] offset - move 15px to the right
                        });
                    } catch (e) {
                        console.error('Error initializing Bootstrap tooltip:', e);
                    }
                });
            }

            function initVaultDragDrop() {
                // Drag start
                $('.vault-slot-filled').off('dragstart').on('dragstart', function (e) {
                    draggedItem = $(this);
                    draggedFromSlot = parseInt($(this).data('slot-id'));
                    $(this).addClass('dragging');
                    e.originalEvent.dataTransfer.effectAllowed = 'move';
                    e.originalEvent.dataTransfer.setData('text/html', $(this).html());
                });

                // Drag end
                $('.vault-slot-filled').off('dragend').on('dragend', function (e) {
                    $(this).removeClass('dragging');
                    $('.vault-slot').removeClass('drag-over');
                });

                // Drag over
                $('.vault-slot').off('dragover').on('dragover', function (e) {
                    e.preventDefault();
                    e.originalEvent.dataTransfer.dropEffect = 'move';

                    if (!draggedItem) return;

                    var targetSlot = parseInt($(this).data('slot-id'));
                    var itemWidth = parseInt(draggedItem.data('item-width'));
                    var itemHeight = parseInt(draggedItem.data('item-height'));
                    var targetCol = (targetSlot % 8) + 1;
                    var targetRow = Math.floor(targetSlot / 8) + 1;

                    // Check if item fits
                    if (targetCol + itemWidth - 1 <= 8 && targetRow + itemHeight - 1 <= 15) {
                        // Highlight all target slots
                        $('.vault-slot').removeClass('drag-over');
                        for (var y = 0; y < itemHeight; y++) {
                            for (var x = 0; x < itemWidth; x++) {
                                var slotIndex = targetSlot + x + (y * 8);
                                if (slotIndex < 120) {
                                    var $slot = $('.vault-slot[data-slot-id="' + slotIndex + '"]');
                                    if ($slot.hasClass('vault-slot-empty') || slotIndex == draggedFromSlot) {
                                        $slot.addClass('drag-over');
                                    }
                                }
                            }
                        }
                    }
                });

                // Drag leave
                $('.vault-slot').off('dragleave').on('dragleave', function (e) {
                    $('.vault-slot').removeClass('drag-over');
                });

                // Drop
                $('.vault-slot-empty').off('drop').on('drop', function (e) {
                    e.preventDefault();
                    $(this).removeClass('drag-over');

                    if (!draggedItem || draggedFromSlot === null) return;

                    var targetSlot = parseInt($(this).data('slot-id'));
                    var itemWidth = parseInt(draggedItem.data('item-width'));
                    var itemHeight = parseInt(draggedItem.data('item-height'));

                    // Check if item fits at target position
                    var targetCol = (targetSlot % 8) + 1;
                    var targetRow = Math.floor(targetSlot / 8) + 1;

                    // Check bounds
                    if (targetCol + itemWidth - 1 > 8 || targetRow + itemHeight - 1 > 15) {
                        showMessage('addItemInfo', 'error', 'Item does not fit at this position.');
                        return;
                    }

                    // Move item via AJAX
                    $.post('mods/webshop/buyItems.php', {
                        submit: 'moveItem',
                        fromSlot: draggedFromSlot,
                        toSlot: targetSlot
                    }, function (data) {
                        if (data.code == 'ok') {
                            showVault();
                            showMessage('addItemInfo', 'ok', data.message);
                        } else {
                            showMessage('addItemInfo', 'error', data.message);
                        }
                    }, 'json');

                    draggedItem = null;
                    draggedFromSlot = null;
                });
            }

            function getItemDetails(changePriceOnly) {
                $.post('mods/webshop/buyItems.php', 'submit=itemDetails&' + $("form[name='addItem']").serialize(), function (data) {
                    if (!changePriceOnly) {
                        $("#itemImage").attr("src", data.image);

                        // Update item name
                        $("#itemInfoName").html(data.itemName || "-");

                        // Build item options info
                        var optionsHtml = "";
                        if (data.luck) {
                            optionsHtml += "<div class='item-info-option'>✓ Luck</div>";
                        }
                        if (data.skill) {
                            optionsHtml += "<div class='item-info-option'>✓ Skill</div>";
                        }
                        $.each(data.options, function (index, val) {
                            if (val) {
                                optionsHtml += "<div class='item-info-option'>✓ " + val + "</div>";
                            }
                        });
                        $("#itemInfoOptions").html(optionsHtml || "<div class='item-info-option'>No options</div>");

                        $.each(data.options, function (index, val) {
                            var $option = $("#" + index);
                            if (val) {
                                $option.show().find("#optionName" + index).html(val);
                            } else {
                                $option.hide();
                            }
                        });

                        if (data.luck) {
                            $("#itemLuck").show();
                        } else {
                            $("#itemLuck").hide();
                        }

                        if (data.skill) {
                            $("#itemSkill").show();
                        } else {
                            $("#itemSkill").hide();
                        }

                        if (data.excType == 2) {
                            $("#optionType").show();
                        } else {
                            $("#optionType").hide();
                        }

                        $("#power").html(data.power);
                        $("#powerTax").html(data.powerTax);
                        $("#itemPrice").html(data.itemPrice);
                    }

                    $("#excOptionsPrice").html(data.excOptionsPrice);
                    $("#totalPrice").html(data.totalPrice);
                }, 'json');
            }

            // Handle category change
            $(document).on('change', '#categorySelect', function () {
                var catId = $(this).val();
                var url = new URL(window.location);
                url.searchParams.set('category', catId);
                window.location.href = url.toString();
            });

            $(function () {
                showVault();
                getItemDetails();

                $("#reload").click(function () {
                    showVault();
                });

                $("select[name='item_uid']").change(function () {
                    getItemDetails();
                });

                $("input[name^='op']").change(function () {
                    getItemDetails(true);
                });

                $("#categoryContent").on("submit", "form[name='addItem']", function (e) {
                    e.preventDefault();
                    var addItemForm = $(this);
                    
                    // Check if item is selected
                    var itemUid = $("select[name='item_uid']").val();
                    if (!itemUid || itemUid == '0') {
                        showMessage('addItemInfo', 'error', 'Please select an item first.');
                        return false;
                    }
                    
                    $.post('mods/webshop/buyItems.php', 'submit=buyItem&' + addItemForm.serialize(), function (data) {
                        if (data.code == 'ok') {
                            addItemForm.trigger('reset');
                            getItemDetails();
                            showVault();
                            reloadUserCredits();
                            showAlert('success', 'Item bought successfully.');
                        } else {
                            showAlert('danger', data.message);
                        }
                    }, 'json');

                    return false;
                });
            });
        </script>
        <!-- Main Content Area -->
        <div class="row g-2">
            <!-- Vault Section -->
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

            <!-- Item Configuration Section -->
            <div id="categoryContent" class="col-7">
                <?php
                // Get category from URL parameter (preferred) or POST (backward compatibility)
                $cat = isset($_GET['category']) ? (int) $_GET['category'] : (isset($_POST['id']) ? (int) $_POST['id'] : 0);
                $query = mssql_query("SELECT wc.id,wc.name,wc.position FROM webshop_categories AS wc JOIN AllItems AS ai on wc.id = ai.category where ai.forsale = 1 GROUP BY wc.id, wc.name,wc.position ORDER BY wc.position ASC");

                // Store categories in array and get first category as default if none selected
                $categories = array();
                $firstCategoryId = 0;
                while ($category = mssql_fetch_array($query)) {
                    $categories[] = $category;
                    if ($firstCategoryId == 0) {
                        $firstCategoryId = (int) $category['id'];
                    }
                }

                // If no category selected, use first category as default
                if ($cat == 0 && $firstCategoryId > 0) {
                    $cat = $firstCategoryId;
                }
                ?>
                <form name='addItem' method='post' action=''>
                    <div class='row g-3 mb-3'>
                        <div class='col-md-6'>
                            <label class='form-label'>Category</label>
                            <select name='category_id' id='categorySelect' class='form-select'>
                                <?php
                                foreach ($categories as $category) {
                                    $isSelected = ($cat == $category['id']) ? 'selected="selected"' : '';
                                    echo "<option value='$category[id]' $isSelected>$category[name]</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class='col-md-6'>
                            <label class='form-label'>Item Name</label>
                            <select name='item_uid' class='form-select'>
                                <?php
                                if ($cat > 0) {
                                    // Get item_uid from POST/GET before using it
                                    $item_uid = isset($_POST['item_uid']) ? (int)$_POST['item_uid'] : (isset($_GET['item_uid']) ? (int)$_GET['item_uid'] : 0);
                                    
                                    $items = mssql_query("select * from allitems where category='$cat' and forsale='1' order by name asc");
                                    $firstItemUid = null;
                                    while ($item = mssql_fetch_array($items)) {
                                        if ($firstItemUid === null) {
                                            $firstItemUid = $item['uid'];
                                        }
                                        $selected = ($item_uid > 0 && $item['uid'] == $item_uid) || ($item_uid == 0 && $item['uid'] == $firstItemUid) ? 'selected="selected"' : '';
                                        echo "<option value='$item[uid]' $selected>$item[name]</option>";
                                    }
                                } else {
                                    echo "<option value='0'>Select a category first</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    <?php
                    if ($cat > 0) {
                        $maxOption = getMaxOption($cat);
                        $catInfo = mssql_fetch_array(mssql_query("select * from webshop_categories where id='$cat'"));
                        
                        // Get first item from category to use as default for options display
                        $firstItemQuery = mssql_query("select top 1 * from allitems where category='$cat' and forsale='1' order by name asc");
                        $firstItem = mssql_fetch_array($firstItemQuery);
                        
                        // Get all items for the dropdown (already queried above, but need for num_rows check)
                        $items = mssql_query("select * from allitems where category='$cat' and forsale='1' order by name asc");
                        
                        // Get item details if item_uid is provided (from form or URL)
                        $itemDetails = null;
                        // $item_uid already defined above
                        if ($item_uid > 0) {
                            $itemDetails = getItemDetailsByUid($item_uid);
                        } else if ($firstItem) {
                            // Use first item as default
                            $itemDetails = $firstItem;
                        }
                        
                        $image = $itemDetails ? getItemImage($itemDetails) : '';

                        if (mssql_num_rows($items) > 0) {
                            ?>
                            <div class='row g-3'>
                                <div class='col-md-6'>
                                    <div class='card d-flex flex-column h-100'>
                                        <div class='card-body d-flex flex-column'>
                                            <div class='price-header mb-3'>Price Breakdown</div>
                                            <div class='d-flex align-items-center justify-content-center item-preview mb-3'>
                                                <img src='<?= $image; ?>' id='itemImage' alt='Select an item' />
                                            </div>
                                            <div class='price-row'>
                                                <span class='price-label'>Power</span>
                                                <span class='price-value' id='power'>0</span>
                                                <span class='price-unit'>%</span>
                                            </div>
                                            <div class='price-row'>
                                                <span class='price-label'>Item Price</span>
                                                <span class='price-value' id='itemPrice'>0</span>
                                                <span class='price-unit'>credits</span>
                                            </div>
                                            <div class='price-row'>
                                                <span class='price-label'>Power Tax</span>
                                                <span class='price-value' id='powerTax'>0</span>
                                                <span class='price-unit'>credits</span>
                                            </div>
                                            <div class='price-row'>
                                                <span class='price-label'>Exc Options</span>
                                                <span class='price-value' id='excOptionsPrice'>0</span>
                                                <span class='price-unit'>credits</span>
                                            </div>
                                            <div class='price-row price-total'>
                                                <span class='price-label'>Total Price</span>
                                                <span class='price-value' id='totalPrice'>0</span>
                                                <span class='price-unit'>credits</span>
                                            </div>

                                            <button type='submit' class='btn btn-primary w-100 mt-auto'>
                                                <i class="fas fa-shopping-cart"></i>
                                                <span class="ms-2">Buy This Item</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class='col-md-6'>
                                    <div class='card'>
                                        <div class='card-body'>
                                            <div class='item-options-header mb-3'>Item Options</div>

                                            <div class='mb-3'>
                                                <label class='form-label'>Level</label>
                                                <select name='level' class='form-select'>
                                                    <?php
                                                    for ($i = 0; $i <= $blackmu['webshop']['buyItems']['maxLevel']; $i++) {
                                                        echo '<option value="' . $i . '" ' . ($i == $blackmu['webshop']['buyItems']['maxLevel'] ? 'selected="selected"' : '') . '>+' . $i . '</option>';
                                                    }
                                                    ?>
                                                </select>
                                            </div>

                                            <div class='mb-3'>
                                                <label class='form-label'>Option</label>
                                                <select name='option' class='form-select'>
                                                    <?php
                                                    for ($i = 0; $i <= $maxOption; $i++) {
                                                        echo '<option value="' . $i . '" ' . ($i == $maxOption ? 'selected="selected"' : '') . '>+' . ($i * 4) . '</option>';
                                                    }
                                                    ?>
                                                </select>
                                            </div>

                                            <div class='mb-3' id='optionType'>
                                                <label class='form-label'>Option Type</label>
                                                <select name='optionType' class='form-select'>
                                                    <option value='0'>Automatic HP Recovery</option>
                                                    <option value='1'>Additional DMG</option>
                                                </select>
                                            </div>

                                            <div class='d-flex gap-3 mb-3'>
                                                <div class='flex-fill' id='itemLuck'>
                                                    <label class='form-check-label'>
                                                        <input type='checkbox' name='luck' checked='checked' value='1'
                                                            class='form-check-input'>
                                                        <span>Luck</span>
                                                    </label>
                                                </div>

                                                <div class='flex-fill' id='itemSkill'>
                                                    <label class='form-check-label'>
                                                        <input type='checkbox' name='skill' checked='checked' value='1'
                                                            class='form-check-input'>
                                                        <span>Skill</span>
                                                    </label>
                                                </div>
                                            </div>

                                            <div class='mt-3 pt-3 border-top'>
                                                <div class='exc-options-title mb-3'>Excellent Options</div>
                                                <?php
                                                // Use item's ex_type if available, otherwise use first item's ex_type, or default to 0
                                                $exType = 0;
                                                if ($itemDetails && isset($itemDetails['ex_type'])) {
                                                    $exType = (int)$itemDetails['ex_type'];
                                                } else if ($firstItem && isset($firstItem['ex_type'])) {
                                                    $exType = (int)$firstItem['ex_type'];
                                                }
                                                $itemOptions = getItemOptions($exType);
                                                for ($i = 1; $i <= 6; $i++) {
                                                    ?>
                                                    <div id="op<?= $i; ?>" class="mb-2">
                                                        <label class="form-check-label">
                                                            <input type="checkbox" name="op<?= $i; ?>" value="1" class="form-check-input">
                                                            <span id="optionName<?= $i; ?>"><?= $itemOptions['op' . $i] ? htmlspecialchars($itemOptions['op' . $i]) : ''; ?></span>
                                                        </label>
                                                    </div>
                                                    <?php
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php
                        } else {
                            ?>
                            <div class='d-flex flex-column align-items-center justify-content-center p-5 text-center'>
                                <i class='fas fa-box fs-1 mb-3'></i>
                                <span class='small'>No items available in this category</span>
                            </div>
                            <?php
                        }
                    } else {
                        ?>
                        <div class='d-flex flex-column align-items-center justify-content-center p-5 text-center'>
                            <i class='fas fa-bullseye fs-1 mb-3'></i>
                            <span class='small'>Please select a category to view items</span>
                        </div>
                        <?php
                    }
                    ?>
                </form>
            </div>
            <div class="col-12">
                <div class="alert alert-info">
                    <h6 class="alert-heading mb-2">Information</h6>
                    <div>
                        <p class="mb-1">Here you can buy items with maximum of
                            <strong class="text-primary fw-bold">
                                <?= $blackmu['webshop']['buyItems']['maxExcOptions']; ?>
                            </strong>
                            excellent options.
                        </p>
                        <p class="mb-1">The options: <strong class="text-primary fw-bold">Level, Option, Luck and Skill</strong> are free.
                        </p>
                        <? if ($blackmu['webshop']['buyItems']['fixedPriceForFullOptions']) { ?>
                            <p class="mb-1">Item price is fixed no matter how many excellent options are selected.</p>
                        <? } else { ?>
                            <p class="mb-0">Each excellent option costs <strong class="text-primary fw-bold">
                                    <?= $blackmu['webshop']['buyItems']['excOptionPrice']; ?>
                                    credits</strong> in addition to item price.</p>
                        <? } ?>
                    </div>
                </div>
            </div>
        </div>
    <? } else if ($_POST["submit"] == "buyItem") {
        $acc = secure($_SESSION["username"]);
        $itemDetails = getItemDetailsByUid($_POST['item_uid']);
        $itemOptions = getItemOptions($itemDetails['ex_type']);
        $maxOption = getMaxOption($itemDetails['category']);

        $excOptions = 0;
        $availableOptions = 0;

        for ($i = 1; $i <= 6; $i++) {
            if ($itemOptions['op' . $i]) {
                if ($_POST['op' . $i]) {
                    $excOptions++;
                }

                $availableOptions++;
            }
        }

        $itemPrice = $itemDetails['credits'];

        if ($blackmu['webshop']['buyItems']['fixedPriceForFullOptions']) {
            $itemPrice += $availableOptions * $blackmu['webshop']['buyItems']['excOptionPrice'];
        } else {
            $itemPrice += $excOptions * $blackmu['webshop']['buyItems']['excOptionPrice'];
        }

        // Power Tax
        $itemPrice += $itemDetails['credits'] * $itemDetails['power'] / 100 * $blackmu['webshop']['buyItems']['powerTaxRatio'];

        // round the price
        $itemPrice = round($itemPrice, 0);

        try {
            if ($itemPrice < 1 || !$itemDetails['forsale']) {
                throw new Exception('Webshop error. Please contact server administrator.');
            }

            if ($excOptions < $blackmu['webshop']['buyItems']['minExcOptions']) {
                throw new Exception('You should select at least ' . $blackmu['webshop']['buyItems']['minExcOptions'] . ' excellent option.');
            }

            if ($excOptions > $blackmu['webshop']['buyItems']['maxExcOptions']) {
                throw new Exception('You cannot buy item with more than ' . $blackmu['webshop']['buyItems']['maxExcOptions'] . ' excellent options.');
            }

            if ($_POST['level'] < 0 || $_POST['level'] > $blackmu['webshop']['buyItems']['maxLevel']) {
                throw new Exception('Invalid item level selected.');
            }

            if ($_POST['option'] < 0 || $_POST['option'] > $maxOption) {
                throw new Exception('Invalid item option selected.');
            }

            if (getCredits($acc) < $itemPrice) {
                throw new Exception('You don\'t have enough credits.');
            }

            // Check if any character of the account is online in-game
            $charactersQuery = mssql_query("SELECT Name FROM Character WHERE AccountID='" . secure($acc) . "'");
            $anyCharOnline = false;
            while ($charRow = mssql_fetch_array($charactersQuery)) {
                if (char_online($charRow['Name'])) {
                    $anyCharOnline = true;
                    break;
                }
            }
            
            if ($anyCharOnline && !isGM($acc)) {
                throw new Exception('Your account must be offline in-game in order to buy items.');
            }

            // if (!canUseWebshop($acc)) {
            //     throw new Exception('You should have sent at least one SMS or buy credits via PayPal to use the WebShop.');
            // }

            //Wings have option type such as Additional DMG and Automatic HP Recovery
            if ($itemDetails['ex_type'] == 2) {
                //Properly add option type of Wings of Spirits
                if ($itemDetails['id'] == 3 && $itemDetails['type'] == 12) {
                    $op6 = $_POST['optionType'] ? 0 : 1;
                } else {
                    $op6 = $_POST['optionType'];
                }
            } else {
                $op6 = $_POST['op6'];
            }

            // Generate unique serial for the item (no database dependency)
            $itemSerial = generateItemSerial();

            $itemAdded = addItemToVault(
                $acc,
                $itemDetails['type'],
                $itemDetails['id'],
                255,
                $_POST['level'],
                $_POST['option'],
                $_POST['skill'],
                $_POST['luck'],
                $_POST['op1'],
                $_POST['op2'],
                $_POST['op3'],
                $_POST['op4'],
                $_POST['op5'],
                $op6,
                0, // ancientType
                0, // mixedOption
                0, // harmonyType
                0, // harmonyLevel
                $itemSerial // serial
            );

            if (!$itemAdded) {
                throw new Exception('You don\'t have enough space in your vault.');
            }

            reduceCredits($acc, $itemPrice);
            WebLog(
                $_SESSION["username"],
                "WebshopBuyItems",
                "Bought " . $itemDetails['name'] . " for " . $itemPrice . " credits.",
                $itemAdded
            );

            $result = array(
                'code' => 'ok',
                'message' => 'The item was successfully added to ' . $acc . '\'s vault.'
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        header('Content-Type: application/json');
        echo json_encode($result);
    } else if ($_POST["submit"] == "moveItem") {
        $acc = secure($_SESSION["username"]);
        $fromSlot = (int) $_POST['fromSlot'];
        $toSlot = (int) $_POST['toSlot'];

        try {
            if ($fromSlot < 0 || $fromSlot >= 120 || $toSlot < 0 || $toSlot >= 120) {
                throw new Exception('Invalid slot number.');
            }

            $vaultHex = getVaultHex($acc);
            $fromItemHex = substr($vaultHex, $fromSlot * 32, 32);
            $decodedItem = decodeItemHex($fromItemHex);

            if (!$decodedItem) {
                throw new Exception('No item found at source slot.');
            }

            // Check if target position is valid
            $itemWidth = $decodedItem['x'];
            $itemHeight = $decodedItem['y'];
            $targetCol = ($toSlot % 8) + 1;
            $targetRow = floor($toSlot / 8) + 1;

            if ($targetCol + $itemWidth - 1 > 8 || $targetRow + $itemHeight - 1 > 15) {
                throw new Exception('Item does not fit at target position.');
            }

            // Check if target area is free
            $fullSlots = getFullSlots($acc);
            for ($y = 0; $y < $itemHeight; $y++) {
                for ($x = 0; $x < $itemWidth; $x++) {
                    $checkSlot = $toSlot + $x + ($y * 8);
                    if ($checkSlot >= 120) {
                        throw new Exception('Item does not fit at target position.');
                    }
                    // Allow moving to same position or overlapping with source
                    if ($checkSlot != $fromSlot && in_array($checkSlot + 1, $fullSlots)) {
                        throw new Exception('Target position is occupied.');
                    }
                }
            }

            // Clear source slots
            for ($y = 0; $y < $itemHeight; $y++) {
                for ($x = 0; $x < $itemWidth; $x++) {
                    $clearSlot = $fromSlot + $x + ($y * 8);
                    if ($clearSlot < 120) {
                        $emptyHex = str_repeat('F', 32);
                        $vaultHex = substr_replace($vaultHex, $emptyHex, $clearSlot * 32, 32);
                    }
                }
            }

            // Place item at target
            $vaultHex = substr_replace($vaultHex, $fromItemHex, $toSlot * 32, 32);
            setVaultHex($acc, $vaultHex);

            $result = array(
                'code' => 'ok',
                'message' => 'Item moved successfully.'
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        header('Content-Type: application/json');
        echo json_encode($result);
    } else if ($_POST["submit"] == "vault") {
        header('Content-Type: application/json');
        echo json_encode(array('vaultContent' => getVaultContent(secure($_SESSION["username"]))));
    } else if ($_POST["submit"] == "itemDetails") {
        $itemDetails = getItemDetailsByUid($_POST['item_uid']);
        $itemImage = getItemImage($itemDetails);
        $itemOptions = getItemOptions($itemDetails['ex_type']);

        $excOptions = 0;
        $availableOptions = 0;

        for ($i = 1; $i <= 6; $i++) {
            if ($itemOptions['op' . $i]) {
                if ($_POST['op' . $i]) {
                    $excOptions++;
                }

                $availableOptions++;
            }
        }

        $totalPrice = $itemDetails['credits'];
        $powerTax = round($itemDetails['credits'] * $itemDetails['power'] / 100 * $blackmu['webshop']['buyItems']['powerTaxRatio'], 0);
        $totalPrice += $powerTax;

        if ($blackmu['webshop']['buyItems']['fixedPriceForFullOptions']) {
            $excOptionsPrice = $availableOptions * $blackmu['webshop']['buyItems']['excOptionPrice'];
        } else {
            $excOptionsPrice = $excOptions * $blackmu['webshop']['buyItems']['excOptionPrice'];
        }

        $totalPrice += $excOptionsPrice;

        header('Content-Type: application/json');
        echo json_encode([
            'image' => $itemImage,
            'itemName' => $itemDetails['name'],
            'itemPrice' => number_format($itemDetails['credits']),
            'power' => $itemDetails['power'],
            'powerTax' => number_format($powerTax),
            'excOptionsPrice' => number_format($excOptionsPrice),
            'totalPrice' => number_format($totalPrice),
            'luck' => $itemDetails['luck'],
            'skill' => $itemDetails['skill'],
            'excType' => $itemDetails['ex_type'],
            'options' => [
                'op1' => $itemOptions['op1'],
                'op2' => $itemOptions['op2'],
                'op3' => $itemOptions['op3'],
                'op4' => $itemOptions['op4'],
                'op5' => $itemOptions['op5'],
                'op6' => $itemOptions['op6']
            ]
        ]);
    }
}
