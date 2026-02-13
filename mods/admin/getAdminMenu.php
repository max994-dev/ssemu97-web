<?php
session_start();
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");

if (is_admin() && admin_code()) {
    $adminCode = admin_code();
    ?>
    <li><h6 class="dropdown-header">User Management</h6></li>
    <li><a class="dropdown-item" href="#" data-module="admin" data-admin-module="characters"><i class="fas fa-sword me-2"></i>Characters Management</a></li>
    <?php if ($adminCode >= 1) { ?>
        <li><a class="dropdown-item" href="#" data-module="admin" data-admin-module="accounts"><i class="fas fa-users me-2"></i>Accounts Management</a></li>
    <?php }
    if ($adminCode >= 2) { ?>
        <li><a class="dropdown-item" href="#" data-module="admin" data-admin-module="admins"><i class="fas fa-crown me-2"></i>Admins Management</a></li>
    <?php } ?>
    <li><hr class="dropdown-divider"></li>
    <li><h6 class="dropdown-header">Moderation</h6></li>
    <li><a class="dropdown-item" href="#" data-module="admin" data-admin-module="banned"><i class="fas fa-ban me-2"></i>Banned List</a></li>
    <li><a class="dropdown-item" href="#" data-module="admin" data-admin-module="warned"><i class="fas fa-exclamation-triangle me-2"></i>Warned List</a></li>
    <?php if ($adminCode >= 1) { ?>
        <li><a class="dropdown-item" href="#" data-module="admin" data-admin-module="blocked"><i class="fas fa-lock me-2"></i>Blocked List</a></li>
        <li><a class="dropdown-item" href="#" data-module="admin" data-admin-module="online"><i class="fas fa-circle text-success me-2"></i>Online List</a></li>
    <?php } ?>
    <?php if ($adminCode >= 2) { ?>
        <li><hr class="dropdown-divider"></li>
        <li><h6 class="dropdown-header">Content & Tools</h6></li>
        <li><a class="dropdown-item" href="<?= getBaseUrl() ?>tools/item-editor/"><i class="fas fa-tools me-2"></i>Item Editor</a></li>
        <li><a class="dropdown-item" href="#" data-module="admin" data-admin-module="character-balance"><i class="fas fa-balance-scale me-2"></i>Character Balance</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><h6 class="dropdown-header">System</h6></li>
        <li><a class="dropdown-item" href="#" data-module="admin" data-admin-module="weblogs"><i class="fas fa-clipboard me-2"></i>Web Logs</a></li>
        <li><a class="dropdown-item" href="#" data-module="admin" data-admin-module="site-management"><i class="fas fa-cog me-2"></i>Site Management</a></li>
    <?php }
} else {
    // Still show form if code not accepted
    ?>
    <li>
        <div class="p-3" style="min-width: 250px;">
            <h6 class="dropdown-header mb-2">Admin Code Required</h6>
            <form id="adminCodeFormDropdown" method="post">
                <div class="mb-2">
                    <input type="text" class="form-control form-control-sm" name="admin_code" id="adminCodeInput" placeholder="Enter Admin Code" maxlength="10" required autocomplete="off" />
                </div>
                <div id="adminCodeMessage" class="mb-2" style="font-size: 0.875rem;"></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Submit</button>
            </form>
        </div>
    </li>
    <?php
}
?>

