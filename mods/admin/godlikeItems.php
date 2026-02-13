<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
language();

if (admin_code() >= 2) {
    // Check if godlikeItemEnabled column exists, if not, add it
    $checkColumn = mssql_query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = 'AllItems_AncientItems' AND COLUMN_NAME = 'godlikeItemEnabled'");
    
    if (mssql_num_rows($checkColumn) == 0) {
        // Add the column if it doesn't exist
        mssql_query("ALTER TABLE [AllItems_AncientItems] ADD [godlikeItemEnabled] [smallint] NOT NULL DEFAULT(1)");
    }
    
    if (!isset($_POST["submit"])) {
        // Get all ancient items with their details
        $query = mssql_query("SELECT ancItems.uid, ancItems.godlikeItemEnabled, 
            concat(ancSets.name, ' ', allitems.name) as name,
            ancItems.id, ancItems.type, ancItems.ancientType, ancItems.setId
            FROM [AllItems_AncientItems] ancItems
            INNER JOIN [AllItems] allItems ON ancItems.type = allItems.type AND ancItems.id = allItems.id
            LEFT JOIN [AllItems_AncientSets] ancSets ON ancSets.id = ancItems.setId
            ORDER BY ancItems.uid");
        
        $items = [];
        while ($item = mssql_fetch_array($query)) {
            $items[] = $item;
        }
        ?>
        <script type="text/javascript">
            $(function () {
                $('.item-checkbox').on('change', function() {
                    var uid = $(this).data('uid');
                    var checked = $(this).is(':checked') ? 1 : 0;
                    var $row = $(this).closest('tr');
                    
                    // Disable checkbox while updating
                    $(this).prop('disabled', true);
                    
                    $.ajax({
                        url: 'mods/admin/godlikeItems.php',
                        type: 'POST',
                        data: {
                            submit: 'update',
                            uid: uid,
                            enabled: checked
                        },
                        success: function(data) {
                            var result = $.parseJSON(data);
                            if (result.code == 'ok') {
                                showAlert('success', 'Item updated successfully.');
                                $row.find('.item-checkbox').prop('disabled', false);
                                if (checked) {
                                    $row.addClass('table-success');
                                } else {
                                    $row.removeClass('table-success');
                                }
                            } else {
                                showAlert('danger', 'Error: ' + result.message);
                                $row.find('.item-checkbox').prop('checked', !checked);
                                $row.find('.item-checkbox').prop('disabled', false);
                            }
                        },
                        error: function() {
                            showAlert('danger', 'Error updating item. Please try again.');
                            $row.find('.item-checkbox').prop('checked', !checked);
                            $row.find('.item-checkbox').prop('disabled', false);
                        }
                    });
                });
            });
        </script>

        <div class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Godlike Items Management</h6>
            </div>
            <div class="card-body">
                <p class="mb-3">Select ancient items that should be available in the "Get Godlike Item" shop. Checked items will be marked as available for godlike items (ancient + excellent).</p>
                
                <div class="table-responsive">
                    <table class="table table-dark table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th style="width: 50px;">Check</th>
                                <th>Item Name</th>
                                <th>Type</th>
                                <th>ID</th>
                                <th>Ancient Type</th>
                                <th>Set ID</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $index = 1;
                            foreach ($items as $item):
                                $isChecked = isset($item['godlikeItemEnabled']) && $item['godlikeItemEnabled'] == 1;
                                $rowClass = $isChecked ? 'table-success' : '';
                            ?>
                                <tr class="<?= $rowClass ?>">
                                    <td><?= $index++ ?></td>
                                    <td>
                                        <input type="checkbox" 
                                               class="form-check-input item-checkbox" 
                                               data-uid="<?= $item['uid'] ?>"
                                               <?= $isChecked ? 'checked' : '' ?>>
                                    </td>
                                    <td><?= htmlspecialchars($item['name']) ?></td>
                                    <td><?= $item['type'] ?></td>
                                    <td><?= $item['id'] ?></td>
                                    <td><?= $item['ancientType'] ?></td>
                                    <td><?= $item['setId'] ?></td>
                                    <td>
                                        <?php if ($isChecked): ?>
                                            <span class="badge bg-success">Available</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Disabled</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php } elseif ($_POST["submit"] == "update") {
        $uid = (int)$_POST["uid"];
        $enabled = (int)$_POST["enabled"];
        
        // Ensure column exists before updating
        $checkColumn = mssql_query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_NAME = 'AllItems_AncientItems' AND COLUMN_NAME = 'godlikeItemEnabled'");
        
        if (mssql_num_rows($checkColumn) == 0) {
            mssql_query("ALTER TABLE [AllItems_AncientItems] ADD [godlikeItemEnabled] [smallint] NOT NULL DEFAULT(1)");
        }
        
        $result = mssql_query("UPDATE [AllItems_AncientItems] SET godlikeItemEnabled = $enabled WHERE uid = $uid");
        
        if ($result) {
            WebLog($_SESSION["username"], "ManageGodlikeItems", "Updated ancient item UID $uid: godlikeItemEnabled = $enabled");
            echo json_encode(array('code' => 'ok', 'message' => 'Item updated successfully.'));
        } else {
            echo json_encode(array('code' => 'error', 'message' => 'Failed to update item.'));
        }
    }
} else {
    echo "<div class='alert alert-danger'>You don't have permission to access this page.</div>";
}
?>
