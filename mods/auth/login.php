<?php
session_start();
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");

// Check if this is a login request
if (isset($_POST["username"]) && isset($_POST["password"])) {
    $ip = $_SERVER['REMOTE_ADDR'];

    mssql_query("DELETE FROM LoginAttempt WHERE time <= " . (time() - 300));
    mssql_query("DELETE FROM BlockedIPs WHERE expires <= " . time());

    $blocked = mssql_fetch_row(mssql_query("select expires from BlockedIPs where ip='$ip'"));

    try {
        if (empty($_POST["username"]) || empty($_POST["password"])) {
            throw new Exception('Some fields were left blank.');
        }

        if (
            !preg_match('/^([a-zA-Z0-9\-\_])+$/', $_POST["username"])
            || !preg_match('/^([a-zA-Z0-9\-\_\!\@\+\#\$\%\^\&\*\(\)\{\}\~\[\]])+$/', $_POST["password"])
        ) {
            throw new Exception('Some fields contain forbidden characters.');
        }

        if ($blocked[0]) {
            throw new Exception('You have exceeded the login attempts limit. You can try again after ' . ceil(($blocked[0] - time()) / 60));
        }

        if ($blackmu['md5']) {
            $query = mssql_query("SELECT memb___id,memb__pwd, memb_guid FROM memb_info WHERE memb___id='" . secure($_POST["username"]) . "' AND memb__pwd=[dbo].[fn_md5]('" . secure($_POST["password"]) . "','" . secure($_POST["username"]) . "')");
        }
        else {
            $query = mssql_query("SELECT memb___id,memb__pwd, memb_guid FROM memb_info WHERE memb___id='" . secure($_POST["username"]) . "' AND memb__pwd='" . secure($_POST["password"]) . "'");
        }

        if (mssql_num_rows($query) < 1) {
            mssql_query("insert into LoginAttempt (ip,time) values ('$ip','" . time() . "')");

            $loginAttempts = mssql_fetch_row(mssql_query("select count(*) from LoginAttempt where ip='$ip'"));

            if ($loginAttempts[0] >= 10) {
                mssql_query("insert into BlockedIPs (ip,expires) values ('$ip','" . (time() + 900) . "')");
            }

            throw new Exception('Invalid login details. Login attempts ' . $loginAttempts[0] . ' of 10.');
        }

        $accountDetails = mssql_fetch_row($query);
        $_SESSION["username"] = $accountDetails[0];
        $_SESSION["password"] = $accountDetails[1];
        $_SESSION["userId"] = $accountDetails[2];

        // AJAX submission - return JSON response
        $result = array(
            'code' => 'ok',
            'message' => 'You have logged in successfully.'
        );
    } catch (Exception $e) {
        $result = array('code' => 'error', 'message' => $e->getMessage());
    }
    
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

// Display login form
$isLogged = logged();

if (!$isLogged) { ?>
    <form id="loginForm" method="post">
        <input type="text" maxlength="10" name="username" class="form-control mb-2" placeholder="<?= text_account ?>" />
        <input type="password" maxlength="10" name="password" class="form-control mb-2"
            placeholder="<?= text_password ?>" />

        <button type="submit" class="btn btn-primary w-100">LOGIN</button>
    </form>
    <div class="d-flex align-items-center justify-content-center">
        <a href="#" data-bs-target="#authModal" data-bs-mode="register" class="text-teal me-2">
            <?= text_register ?>
        </a>
        <span class="me-2">or</span>
        <a href="#" data-bs-target="#authModal" data-bs-mode="fpw" class="text-teal">
            <?= text_lost_password ?>?
        </a>
    </div>
<?php } else {
    $acc = secure($_SESSION['username']);

    // Get main character for avatar/display
    $mainChar = null;
    $charQuery = mssql_query("SELECT TOP 1 Name, Class FROM Character WHERE AccountID='$acc' ORDER BY Resets DESC, cLevel DESC");
    if ($charQuery && mssql_num_rows($charQuery) > 0) {
        $mainChar = mssql_fetch_assoc($charQuery);
    }

    // Get resources
    $credits = getCredits($acc);
    $rena = getRena($acc);
    $zen = 0;
    if ($mainChar) {
        $zenQuery = mssql_query("SELECT Money FROM Character WHERE Name='" . secure($mainChar['Name']) . "'");
        if ($zenQuery && mssql_num_rows($zenQuery) > 0) {
            $zenRow = mssql_fetch_row($zenQuery);
            $zen = $zenRow[0] ?? 0;
        }
    }
    $itemsStoredInBank = getStoredItemsInBank($acc);

    ?>
    <div>
        <!-- Avatar -->
        <div class="d-flex align-items-center justify-content-center">
            <div>
                <i class="fas fa-user"></i>
            </div>
        </div>
        <div class="user-name text-center"><?= htmlspecialchars($acc) ?></div>

        <!-- Resources -->
        <div class="user-resources-list">
            <div class="resource-item">
                <i class="fab fa-bitcoin text-warning"></i>
                <span class="resource-label">Credits:</span>
                <span class="resource-value" id="userCredits"><?= number_format($credits) ?></span>
            </div>
            <?php if ($rena > 0): ?>
                <div class="resource-item">
                    <i class="fas fa-coins text-info"></i>
                    <span class="resource-label">Rena:</span>
                    <span class="resource-value"><?= number_format($rena) ?></span>
                </div>
            <?php endif; ?>
            <?php if ($zen > 0): ?>
                <div class="resource-item">
                    <i class="fas fa-dollar-sign text-success"></i>
                    <span class="resource-label">Zen:</span>
                    <span class="resource-value"><?= number_format($zen) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Logout Button -->
        <form id="logoutForm" method="post" class="mt-3">
            <button type="submit" class="btn btn-secondary w-100 btn-sm">
                <i class="fas fa-sign-out-alt me-2"></i>LOGOUT
            </button>
        </form>
    </div>
    <?php
}
?>
