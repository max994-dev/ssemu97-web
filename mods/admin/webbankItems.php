<?

require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");

/**
 * Update the Buy Jewels configuration in config/season1.php.
 *
 * @param array $newJewels ['alias' => price, ...]
 * @throws Exception on failure
 */
function updateBuyJewelsConfig(array $newJewels)
{
    $configPath = BASE_PATH . '/config/season1.php';

    if (!file_exists($configPath) || !is_writable($configPath)) {
        throw new Exception('Config file not found or not writable: config/season1.php');
    }

    $configContent = file_get_contents($configPath);
    if ($configContent === false) {
        throw new Exception('Unable to read config file.');
    }

    // Find the existing jewels block inside buyJewels config
    $pattern = "/('jewels'\\s*=>\\s*\\[.*?\\n\\s*        ],)/s";
    if (!preg_match($pattern, $configContent, $matches)) {
        throw new Exception('Could not locate buyJewels.jewels block in config.');
    }

    // Build new jewels block
    $lines = [];
    foreach ($newJewels as $alias => $price) {
        $alias = preg_replace('/[^a-zA-Z0-9_]/', '', $alias);
        $price = (int)$price;
        if ($alias === '' || $price < 1) {
            continue;
        }
        $lines[] = "            '" . $alias . "' => " . $price . ",";
    }

    if (empty($lines)) {
        $newBlock = "        'jewels' => [\n        ],";
    } else {
        $newBlock = "        'jewels' => [\n" . implode("\n", $lines) . "\n        ],";
    }

    $newContent = preg_replace($pattern, $newBlock, $configContent, 1);
    if ($newContent === null) {
        throw new Exception('Failed to update config content.');
    }

    if (file_put_contents($configPath, $newContent) === false) {
        throw new Exception('Failed to write updated config file.');
    }
}

/**
 * Update or insert item in AllItems table
 *
 * @param int $type Item type
 * @param int $id Item ID
 * @param int $level Item level (stickLevel)
 * @param string $name Item name
 * @param int $x Item width (default 1)
 * @param int $y Item height (default 1)
 * @throws Exception on failure
 */
function upsertAllItems($type, $id, $level, $name, $x = 1, $y = 1)
{
    $type = (int)$type;
    $id = (int)$id;
    $level = (int)$level;
    $name = secure($name);
    $x = (int)$x;
    $y = (int)$y;

    // Check if item exists
    $checkQuery = mssql_query("SELECT TOP 1 uid FROM AllItems WHERE type='" . $type . "' AND id='" . $id . "' AND stickLevel='" . $level . "'");
    $exists = mssql_fetch_assoc($checkQuery);

    if ($exists) {
        // Update existing item
        $updateSql = "UPDATE AllItems SET name='" . $name . "', X=" . $x . ", Y=" . $y . " WHERE type='" . $type . "' AND id='" . $id . "' AND stickLevel='" . $level . "'";
        if (!mssql_query($updateSql)) {
            throw new Exception('Failed to update AllItems table.');
        }
    } else {
        // Insert new item
        $insertSql = "INSERT INTO AllItems (id, type, name, category, X, Y, stickLevel, skill, hasOption, class) VALUES ("
            . $id . ", "
            . $type . ", "
            . "'" . $name . "', "
            . "0, "
            . $x . ", "
            . $y . ", "
            . $level . ", "
            . "0, "
            . "0, "
            . "0"
            . ")";
        if (!mssql_query($insertSql)) {
            throw new Exception('Failed to insert into AllItems table.');
        }
    }
}

/**
 * Update webBank items configuration in config/season1.php
 *
 * @param array $items Array of item configs
 * @throws Exception on failure
 */
function updateWebBankItemsConfig(array $items)
{
    $configPath = BASE_PATH . '/config/season1.php';

    if (!file_exists($configPath) || !is_writable($configPath)) {
        throw new Exception('Config file not found or not writable: config/season1.php');
    }

    $configContent = file_get_contents($configPath);
    if ($configContent === false) {
        throw new Exception('Unable to read config file.');
    }

    // Find the webBank items block
    $pattern = "/(\\\$blackmu\\['webBank'\\]\\s*=\\s*\\[\\s*'items'\\s*=>\\s*\\[.*?\\n\\s*\\]\\s*\\]\\s*;)/s";
    if (!preg_match($pattern, $configContent, $matches)) {
        throw new Exception('Could not locate webBank.items block in config.');
    }

    // Build new items array - preserve field order
    $lines = [];
    foreach ($items as $item) {
        $parts = [];
        
        // Always include isInGame first if present
        if (isset($item['isInGame'])) {
            $parts[] = "'isInGame' => " . ($item['isInGame'] ? 'true' : 'false');
        }
        // Then type, id, level
        if (isset($item['type'])) {
            $parts[] = "'type' => " . (int)$item['type'];
        }
        if (isset($item['id'])) {
            $parts[] = "'id' => " . (int)$item['id'];
        }
        if (isset($item['level'])) {
            $parts[] = "'level' => " . (int)$item['level'];
        }
        // Then alias
        if (isset($item['alias'])) {
            $parts[] = "'alias' => '" . addslashes($item['alias']) . "'";
        }
        // Then optional fields
        if (isset($item['durability'])) {
            $parts[] = "'durability' => " . (int)$item['durability'];
        }
        if (isset($item['name'])) {
            $parts[] = "'name' => '" . addslashes($item['name']) . "'";
        }
        if (isset($item['dbColumn'])) {
            $parts[] = "'dbColumn' => '" . addslashes($item['dbColumn']) . "'";
        }
        if (isset($item['limit'])) {
            $parts[] = "'limit' => " . (int)$item['limit'];
        }
        
        if (!empty($parts)) {
            $lines[] = "        [" . implode(', ', $parts) . "]";
        }
    }

    $newBlock = "\$blackmu['webBank'] = [\n    'items' => [\n" . implode(",\n", $lines) . "\n    ]\n];";

    $newContent = preg_replace($pattern, $newBlock, $configContent, 1);
    if ($newContent === null) {
        throw new Exception('Failed to update config content.');
    }

    if (file_put_contents($configPath, $newContent) === false) {
        throw new Exception('Failed to write updated config file.');
    }
}

language();
if (admin_code() >= 2) {
    if (!isset($_POST['submit'])) {
?>
<script type="text/javascript">
    $(function() {
        // WebBank Item Form - Add/Edit
        $("form[name='webBankItemForm']").submit(function (e) {
            e.preventDefault();

            var formData = $(this).serializeArray();
            var action = $(this).find('input[name="itemAction"]').val();
            formData.push({
                name: 'submit',
                value: action
            });

            $.post('mods/admin/webbankItems.php', formData, function (data) {
                try {
                    if (typeof data === 'string') {
                        data = $.parseJSON(data);
                    }
                } catch (e) {
                    showMessage('message', 'error', 'Invalid response from server.');
                    return;
                }

                showMessage('message', data.code || 'error', data.message || 'Unknown result.');

                if (data.code === 'ok') {
                    $("form[name='webBankItemForm']")[0].reset();
                    $('input[name="itemAction"]').val('addItem');
                    $('input[name="itemOldAlias"]').val('');
                    $('button[type="submit"]').text('Add Item');
                    $('input[name="itemIsJewel"]').prop('checked', false);
                    $('input[name="itemIsInGame"]').prop('checked', true);
                    loadItemsList();
                }
            }).fail(function () {
                showMessage('message', 'error', 'Request failed. Please try again.');
            });

            return false;
        });

        // Load items list
        function loadItemsList() {
            $.post('mods/admin/webbankItems.php', {submit: 'listItems'}, function (data) {
                try {
                    if (typeof data === 'string') {
                        data = $.parseJSON(data);
                    }
                } catch (e) {
                    return;
                }

                if (data && data.itemsHtml) {
                    $("#itemsListTable").hide().html(data.itemsHtml).fadeIn("fast");
                }
            });
        }

        // Edit item
        $(document).on('click', '.edit-item', function () {
            var alias = $(this).data('alias');
            $.post('mods/admin/webbankItems.php', {submit: 'getItem', alias: alias}, function (data) {
                try {
                    if (typeof data === 'string') {
                        data = $.parseJSON(data);
                    }
                } catch (e) {
                    showMessage('message', 'error', 'Invalid response from server.');
                    return;
                }

                if (data.code === 'ok' && data.item) {
                    var item = data.item;
                    $('input[name="itemType"]').val(item.type || '');
                    $('input[name="itemId"]').val(item.id || '');
                    $('input[name="itemLevel"]').val(item.level || '');
                    $('input[name="itemAlias"]').val(item.alias || '');
                    $('input[name="itemName"]').val(item.name || '');
                    $('input[name="itemDurability"]').val(item.durability || '255');
                    $('input[name="itemDbColumn"]').val(item.dbColumn || '');
                    $('input[name="itemLimit"]').val(item.limit || '');
                    $('input[name="itemPrice"]').val(item.price || '');
                    $('input[name="itemOldAlias"]').val(item.alias || '');
                    $('input[name="itemIsInGame"]').prop('checked', item.isInGame !== false);
                    $('input[name="itemIsJewel"]').prop('checked', item.isJewel || false);
                    $('input[name="itemAction"]').val('editItem');
                    $('button[type="submit"]').text('Update Item');
                    $('html, body').animate({scrollTop: $("form[name='webBankItemForm']").offset().top - 100}, 500);
                } else {
                    showMessage('message', 'error', data.message || 'Failed to load item data.');
                }
            });
        });

        // Delete item
        $(document).on('click', '.delete-item', function () {
            if (!confirm('Are you sure you want to delete this item?')) {
                return false;
            }

            var alias = $(this).data('alias');
            $.post('mods/admin/webbankItems.php', {submit: 'deleteItem', alias: alias}, function (data) {
                try {
                    if (typeof data === 'string') {
                        data = $.parseJSON(data);
                    }
                } catch (e) {
                    showMessage('message', 'error', 'Invalid response from server.');
                    return;
                }

                showMessage('message', data.code || 'error', data.message || 'Unknown result.');

                if (data.code === 'ok') {
                    loadItemsList();
                }
            });

            return false;
        });

        // Toggle inUse
        $(document).on('change', '.toggle-inuse', function () {
            var alias = $(this).data('alias');
            var inUse = $(this).is(':checked') ? 1 : 0;
            
            $.post('mods/admin/webbankItems.php', {
                submit: 'toggleInUse',
                alias: alias,
                inUse: inUse
            }, function (data) {
                try {
                    if (typeof data === 'string') {
                        data = $.parseJSON(data);
                    }
                } catch (e) {
                    showMessage('message', 'error', 'Invalid response from server.');
                    return;
                }

                if (data.code === 'ok') {
                    loadItemsList();
                } else {
                    showMessage('message', 'error', data.message || 'Failed to update.');
                    // Revert checkbox
                    $('.toggle-inuse[data-alias="' + alias + '"]').prop('checked', !inUse);
                }
            });
        });

        // Reset form
        $(document).on('click', '.reset-item-form', function () {
            $("form[name='webBankItemForm']")[0].reset();
            $('input[name="itemAction"]').val('addItem');
            $('input[name="itemOldAlias"]').val('');
            $('input[name="itemIsJewel"]').prop('checked', false);
            $('input[name="itemIsInGame"]').prop('checked', true);
            $('button[type="submit"]').text('Add Item');
        });

        // Load initial list
        loadItemsList();
    });
</script>

<div class="alert alert-info mb-3">
    <h6 class="alert-heading mb-2">WebBank Items Management</h6>
    <p class="mb-0">Manage all WebBank items. If an item is marked as "Jewel", it will also be added to the WebShop BuyJewels configuration.</p>
</div>

<div class="message-container mb-3">
    <div class="message" id="message"></div>
</div>

<div class="row g-3">
    <div class="col-12">
        <form method="POST" action="" name="webBankItemForm" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Add/Edit WebBank Item</h6>
            </div>
            <div class="card-body">
                <input type="hidden" name="itemAction" value="addItem">
                <input type="hidden" name="itemOldAlias" value="">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label">Type <span class="text-danger">*</span></label>
                        <input type="number" name="itemType" class="form-control" min="0" max="15" required>
                        <small class="text-muted">Item type</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">ID <span class="text-danger">*</span></label>
                        <input type="number" name="itemId" class="form-control" min="0" max="255" required>
                        <small class="text-muted">Item ID</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Level <span class="text-danger">*</span></label>
                        <input type="number" name="itemLevel" class="form-control" min="0" max="15" value="0" required>
                        <small class="text-muted">Item level</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Alias <span class="text-danger">*</span></label>
                        <input type="text" name="itemAlias" class="form-control" pattern="[a-zA-Z0-9_]+" required>
                        <small class="text-muted">Unique identifier</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Item Name <span class="text-danger">*</span></label>
                        <input type="text" name="itemName" class="form-control" required>
                        <small class="text-muted">Display name</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Durability</label>
                        <input type="number" name="itemDurability" class="form-control" min="1" max="255" value="255">
                        <small class="text-muted">Default: 255</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">DB Column</label>
                        <input type="text" name="itemDbColumn" class="form-control">
                        <small class="text-muted">e.g., Money (for zen)</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Limit</label>
                        <input type="number" name="itemLimit" class="form-control" min="0">
                        <small class="text-muted">Max amount limit</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Price (Credits)</label>
                        <input type="number" name="itemPrice" class="form-control" min="0">
                        <small class="text-muted">For jewels only</small>
                    </div>
                    <div class="col-md-2">
                        <div class="form-check mt-4">
                            <input type="checkbox" name="itemIsInGame" class="form-check-input" id="itemIsInGame" checked>
                            <label class="form-check-label" for="itemIsInGame">Is In Game</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check mt-4">
                            <input type="checkbox" name="itemIsJewel" class="form-check-input" id="itemIsJewel">
                            <label class="form-check-label" for="itemIsJewel">Is Jewel (add to BuyJewels)</label>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2 justify-content-center mt-3">
                    <button type="submit" class="btn btn-primary">Add Item</button>
                    <button type="button" class="btn btn-secondary reset-item-form">Reset</button>
                </div>
            </div>
        </form>
    </div>
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">WebBank Items List</h6>
            </div>
            <div class="card-body">
                <div id="itemsListTable">
                    <div class="text-center text-muted">Loading...</div>
                </div>
            </div>
        </div>
    </div>
</div>
<? } else if ($_POST['submit'] == 'addItem' || $_POST['submit'] == 'editItem') {
        header('Content-Type: application/json');

        try {
            $type = isset($_POST['itemType']) ? (int)$_POST['itemType'] : 0;
            $id = isset($_POST['itemId']) ? (int)$_POST['itemId'] : 0;
            $level = isset($_POST['itemLevel']) ? (int)$_POST['itemLevel'] : 0;
            $alias = isset($_POST['itemAlias']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['itemAlias']) : '';
            $name = isset($_POST['itemName']) ? trim($_POST['itemName']) : '';
            $durability = isset($_POST['itemDurability']) ? (int)$_POST['itemDurability'] : 255;
            $dbColumn = isset($_POST['itemDbColumn']) ? trim($_POST['itemDbColumn']) : '';
            $limit = isset($_POST['itemLimit']) ? (int)$_POST['itemLimit'] : 0;
            $price = isset($_POST['itemPrice']) ? (int)$_POST['itemPrice'] : 0;
            $isInGame = isset($_POST['itemIsInGame']);
            $isJewel = isset($_POST['itemIsJewel']);
            $oldAlias = isset($_POST['itemOldAlias']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['itemOldAlias']) : '';
            $isEdit = $_POST['submit'] == 'editItem';

            // Validation
            if ($type < 0 || $type > 15) {
                throw new Exception('Invalid item type. Must be 0-15.');
            }
            if ($id < 0 || $id > 255) {
                throw new Exception('Invalid item ID. Must be 0-255.');
            }
            if ($level < 0 || $level > 15) {
                throw new Exception('Invalid item level. Must be 0-15.');
            }
            if ($alias === '') {
                throw new Exception('Alias is required and must contain only letters, numbers, and underscores.');
            }
            if ($name === '') {
                throw new Exception('Item name is required.');
            }
            if ($isJewel && $price < 1) {
                throw new Exception('Price must be at least 1 credit for jewels.');
            }
            if ($durability < 1 || $durability > 255) {
                throw new Exception('Durability must be between 1 and 255.');
            }

            // Reload config
            include BASE_PATH . '/config/season1.php';

            $webBankItems = isset($blackmu['webBank']['items']) ? $blackmu['webBank']['items'] : [];
            $buyJewelsConfig = isset($blackmu['webshop']['buyJewels']) ? $blackmu['webshop']['buyJewels'] : [];
            $currentJewels = isset($buyJewelsConfig['jewels']) && is_array($buyJewelsConfig['jewels'])
                ? $buyJewelsConfig['jewels']
                : [];

            if ($isEdit) {
                // Edit mode: remove old entry
                if ($oldAlias === '') {
                    throw new Exception('Old alias is required for editing.');
                }

                // Remove from webBank items
                $webBankItems = array_filter($webBankItems, function($item) use ($oldAlias) {
                    return !isset($item['alias']) || $item['alias'] !== $oldAlias;
                });
                $webBankItems = array_values($webBankItems);

                // Remove from buyJewels if exists
                if (isset($currentJewels[$oldAlias])) {
                    unset($currentJewels[$oldAlias]);
                }
            } else {
                // Add mode: check if alias already exists
                foreach ($webBankItems as $item) {
                    if (isset($item['alias']) && $item['alias'] === $alias) {
                        throw new Exception('Alias already exists. Please use a different alias or edit the existing item.');
                    }
                }
            }

            // Build new item config
            $newItem = [
                'isInGame' => $isInGame,
                'type' => $type,
                'id' => $id,
                'level' => $level,
                'alias' => $alias,
                'durability' => $durability
            ];

            // Add optional fields
            if ($name !== '') {
                $newItem['name'] = $name;
            }
            if ($dbColumn !== '') {
                $newItem['dbColumn'] = $dbColumn;
            }
            if ($limit > 0) {
                $newItem['limit'] = $limit;
            }

            $webBankItems[] = $newItem;

            // Update webBank config
            updateWebBankItemsConfig($webBankItems);

            // If isJewel, add/update in buyJewels
            if ($isJewel) {
                $currentJewels[$alias] = $price;
                updateBuyJewelsConfig($currentJewels);
            }

            // Update/Insert AllItems table (only if isInGame)
            if ($isInGame) {
                upsertAllItems($type, $id, $level, $name);
            }

            $result = [
                'code' => 'ok',
                'message' => $isEdit ? 'Item updated successfully.' : 'Item added successfully.'
            ];
        } catch (Exception $e) {
            $result = [
                'code' => 'error',
                'message' => $e->getMessage()
            ];
        }

        echo json_encode($result);
    } else if ($_POST['submit'] == 'deleteItem') {
        header('Content-Type: application/json');

        try {
            $alias = isset($_POST['alias']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['alias']) : '';

            if ($alias === '') {
                throw new Exception('Alias is required.');
            }

            // Reload config
            include BASE_PATH . '/config/season1.php';

            $webBankItems = isset($blackmu['webBank']['items']) ? $blackmu['webBank']['items'] : [];
            $buyJewelsConfig = isset($blackmu['webshop']['buyJewels']) ? $blackmu['webshop']['buyJewels'] : [];
            $currentJewels = isset($buyJewelsConfig['jewels']) && is_array($buyJewelsConfig['jewels'])
                ? $buyJewelsConfig['jewels']
                : [];

            // Remove from webBank items
            $webBankItems = array_filter($webBankItems, function($item) use ($alias) {
                return !isset($item['alias']) || $item['alias'] !== $alias;
            });
            $webBankItems = array_values($webBankItems);

            // Update webBank config
            updateWebBankItemsConfig($webBankItems);

            // Remove from buyJewels if exists
            if (isset($currentJewels[$alias])) {
                unset($currentJewels[$alias]);
            }
            updateBuyJewelsConfig($currentJewels);

            $result = [
                'code' => 'ok',
                'message' => 'Item deleted successfully.'
            ];
        } catch (Exception $e) {
            $result = [
                'code' => 'error',
                'message' => $e->getMessage()
            ];
        }

        echo json_encode($result);
    } else if ($_POST['submit'] == 'getItem') {
        header('Content-Type: application/json');

        try {
            $alias = isset($_POST['alias']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['alias']) : '';

            if ($alias === '') {
                throw new Exception('Alias is required.');
            }

            // Reload config
            include BASE_PATH . '/config/season1.php';

            $webBankItems = isset($blackmu['webBank']['items']) ? $blackmu['webBank']['items'] : [];
            $buyJewelsConfig = isset($blackmu['webshop']['buyJewels']) ? $blackmu['webshop']['buyJewels'] : [];
            $currentJewels = isset($buyJewelsConfig['jewels']) && is_array($buyJewelsConfig['jewels'])
                ? $buyJewelsConfig['jewels']
                : [];

            $item = null;
            foreach ($webBankItems as $it) {
                if (isset($it['alias']) && $it['alias'] === $alias) {
                    $item = $it;
                    $item['price'] = isset($currentJewels[$alias]) ? (int)$currentJewels[$alias] : 0;
                    $item['isJewel'] = isset($currentJewels[$alias]);
                    
                    // Get item name from AllItems if available and not set
                    if (!isset($item['name']) && isset($item['type']) && isset($item['id']) && isset($item['level'])) {
                        $itemDetails = getItemDetails($item['type'], $item['id'], $item['level']);
                        if ($itemDetails && isset($itemDetails['name'])) {
                            $item['name'] = $itemDetails['name'];
                        }
                    }
                    break;
                }
            }

            if (!$item) {
                throw new Exception('Item not found.');
            }

            $result = [
                'code' => 'ok',
                'item' => $item
            ];
        } catch (Exception $e) {
            $result = [
                'code' => 'error',
                'message' => $e->getMessage()
            ];
        }

        echo json_encode($result);
    } else if ($_POST['submit'] == 'toggleInUse') {
        header('Content-Type: application/json');

        try {
            $alias = isset($_POST['alias']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['alias']) : '';
            $inUse = isset($_POST['inUse']) ? (int)$_POST['inUse'] : 0;

            if ($alias === '') {
                throw new Exception('Alias is required.');
            }

            // Reload config
            include BASE_PATH . '/config/season1.php';

            $webBankItems = isset($blackmu['webBank']['items']) ? $blackmu['webBank']['items'] : [];

            // Find and update item
            $found = false;
            foreach ($webBankItems as &$item) {
                if (isset($item['alias']) && $item['alias'] === $alias) {
                    $item['isInGame'] = $inUse == 1;
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                throw new Exception('Item not found.');
            }

            // Update webBank config
            updateWebBankItemsConfig($webBankItems);

            $result = [
                'code' => 'ok',
                'message' => 'Item status updated successfully.'
            ];
        } catch (Exception $e) {
            $result = [
                'code' => 'error',
                'message' => $e->getMessage()
            ];
        }

        echo json_encode($result);
    } else if ($_POST['submit'] == 'listItems') {
        header('Content-Type: application/json');

        try {
            // Reload config
            include BASE_PATH . '/config/season1.php';

            $webBankItems = isset($blackmu['webBank']['items']) ? $blackmu['webBank']['items'] : [];
            $buyJewelsConfig = isset($blackmu['webshop']['buyJewels']) ? $blackmu['webshop']['buyJewels'] : [];
            $currentJewels = isset($buyJewelsConfig['jewels']) && is_array($buyJewelsConfig['jewels'])
                ? $buyJewelsConfig['jewels']
                : [];

            // Build HTML table
            ob_start();
            ?>
            <div class="table-responsive">
                <table class="table table-dark table-striped mb-0">
                    <thead>
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th style="width: 80px;">In Use</th>
                        <th>Alias</th>
                        <th>Item Name</th>
                        <th>Type</th>
                        <th>ID</th>
                        <th>Level</th>
                        <th>Durability</th>
                        <th>DB Column</th>
                        <th>Limit</th>
                        <th>Jewel</th>
                        <th>Price</th>
                        <th style="width: 150px;">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    if (empty($webBankItems)) {
                        ?>
                        <tr>
                            <td colspan="13" class="text-center text-muted">
                                No items found. Add a new item using the form above.
                            </td>
                        </tr>
                        <?php
                    } else {
                        $i = 1;
                        foreach ($webBankItems as $item) {
                            $alias = isset($item['alias']) ? $item['alias'] : '';
                            if ($alias === '') continue;

                            $price = isset($currentJewels[$alias]) ? (int)$currentJewels[$alias] : 0;
                            $isJewel = isset($currentJewels[$alias]);
                            $isInGame = isset($item['isInGame']) ? $item['isInGame'] : true;
                            
                            // Get item name
                            $itemName = isset($item['name']) ? $item['name'] : $alias;
                            if (!isset($item['name']) && isset($item['type']) && isset($item['id']) && isset($item['level'])) {
                                $itemDetails = getItemDetails($item['type'], $item['id'], $item['level']);
                                if ($itemDetails && isset($itemDetails['name'])) {
                                    $itemName = $itemDetails['name'];
                                    if ($itemDetails['stickLevel'] != $item['level']) {
                                        $itemName .= ' +' . $item['level'];
                                    }
                                }
                            }
                            ?>
                            <tr>
                                <td><?= $i++; ?></td>
                                <td>
                                    <input type="checkbox" 
                                           class="form-check-input toggle-inuse" 
                                           data-alias="<?= htmlspecialchars($alias) ?>"
                                           <?= $isInGame ? 'checked' : '' ?>>
                                </td>
                                <td><code><?= htmlspecialchars($alias) ?></code></td>
                                <td><?= htmlspecialchars($itemName) ?></td>
                                <td><?= isset($item['type']) ? (int)$item['type'] : '—' ?></td>
                                <td><?= isset($item['id']) ? (int)$item['id'] : '—' ?></td>
                                <td><?= isset($item['level']) ? (int)$item['level'] : '—' ?></td>
                                <td><?= isset($item['durability']) ? (int)$item['durability'] : '255' ?></td>
                                <td><?= isset($item['dbColumn']) ? htmlspecialchars($item['dbColumn']) : '—' ?></td>
                                <td><?= isset($item['limit']) ? number_format($item['limit']) : '—' ?></td>
                                <td>
                                    <?php if ($isJewel): ?>
                                        <span class="badge bg-success">Yes</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">No</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $price > 0 ? number_format($price) : '—' ?></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-primary edit-item" data-alias="<?= htmlspecialchars($alias) ?>">Edit</button>
                                    <button type="button" class="btn btn-sm btn-danger delete-item" data-alias="<?= htmlspecialchars($alias) ?>">Delete</button>
                                </td>
                            </tr>
                            <?php
                        }
                    }
                    ?>
                    </tbody>
                </table>
            </div>
            <?php
            $itemsHtml = ob_get_clean();

            $result = [
                'code' => 'ok',
                'itemsHtml' => $itemsHtml
            ];
        } catch (Exception $e) {
            $result = [
                'code' => 'error',
                'message' => $e->getMessage(),
                'itemsHtml' => '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>'
            ];
        }

        echo json_encode($result);
    }
}
?>
