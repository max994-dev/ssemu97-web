<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

if (admin_code() >= 1) {
    if ($_POST) {

    if ($_POST["submit"] == "searchVip") {
        $searchAccount = isset($_POST["search_account"]) ? secure(trim($_POST["search_account"])) : '';

        if (empty($searchAccount)) {
            // Show all VIP accounts
            $query = "SELECT memb___id, mail_addr, AccountLevel, AccountExpireDate 
                     FROM MEMB_INFO 
                     WHERE AccountLevel > 0 
                     ORDER BY AccountExpireDate DESC";
        } else {
            // Search specific account
            $query = "SELECT memb___id, mail_addr, AccountLevel, AccountExpireDate 
                     FROM MEMB_INFO 
                     WHERE memb___id = '$searchAccount' AND AccountLevel > 0";
        }

        $result = mssql_query($query);

        if (mssql_num_rows($result) > 0) {
            echo '<div class="table-responsive">';
            echo '<table class="table table-dark table-hover">';
            echo '<thead><tr>
                    <th>Account</th>
                    <th>VIP Level</th>
                    <th>Expires</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr></thead><tbody>';

            while ($row = mssql_fetch_assoc($result)) {
                $account = $row['memb___id'];
                $email = $row['mail_addr'];
                $vipLevel = intval($row['AccountLevel']);
                $expireDate = $row['AccountExpireDate'];

                $vipBadge = '';
                switch($vipLevel) {
                    case 1:
                        $vipBadge = '<span class="vip-badge vip-bronze"><i class="fas fa-crown"></i> BRONZE</span>';
                        break;
                    case 2:
                        $vipBadge = '<span class="vip-badge vip-silver"><i class="fas fa-crown"></i> SILVER</span>';
                        break;
                    case 3:
                        $vipBadge = '<span class="vip-badge vip-gold"><i class="fas fa-crown"></i> GOLD</span>';
                        break;
                }

                $status = strtotime($expireDate) > time() 
                    ? '<span class="badge bg-success"><i class="fas fa-check"></i> Active</span>' 
                    : '<span class="badge bg-danger"><i class="fas fa-times"></i> Expired</span>';

                echo '<tr>';
                echo '<td class="fw-bold">' . htmlspecialchars($account) . '</td>';
                echo '<td>' . $vipBadge . '</td>';
                echo '<td>' . date('d.m.Y H:i', strtotime($expireDate)) . '</td>';
                echo '<td>' . $status . '</td>';
                echo '<td>
                        <button class="btn btn-sm btn-warning me-2" onclick="changeVipLevel(\'' . $account . '\', ' . $vipLevel . ')">
                            <i class="fas fa-edit"></i> Change
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="removeVip(\'' . $account . '\')">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                      </td>';
                echo '</tr>';
            }

            echo '</tbody></table></div>';
        } else {
            echo '<div class="alert alert-info shadow-sm">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>No VIP accounts found</strong> matching your search criteria.
                  </div>';
        }

    } elseif ($_POST["submit"] == "checkAccount") {
        $account = secure($_POST["account"]);

        if (empty($account)) {
            echo '<div class="alert alert-warning alert-sm"><i class="fas fa-exclamation-triangle me-2"></i>Please enter account name</div>';
            return;
        }

        // Check if account exists and get info
        $accountCheck = mssql_query("
            SELECT 
                memb___id, 
                mail_addr, 
                ISNULL(AccountLevel, 0) as AccountLevel,
                AccountExpireDate
            FROM MEMB_INFO 
            WHERE memb___id = '$account'
        ");

        if (mssql_num_rows($accountCheck) > 0) {
            $row = mssql_fetch_assoc($accountCheck);
            $vipLevel = intval($row['AccountLevel']);
            
            $vipBadge = '';
            switch($vipLevel) {
                case 1:
                    $vipBadge = '<span class="vip-badge vip-bronze"><i class="fas fa-crown"></i> BRONZE</span>';
                    break;
                case 2:
                    $vipBadge = '<span class="vip-badge vip-silver"><i class="fas fa-crown"></i> SILVER</span>';
                    break;
                case 3:
                    $vipBadge = '<span class="vip-badge vip-gold"><i class="fas fa-crown"></i> GOLD</span>';
                    break;
                default:
                    $vipBadge = '<span class="vip-badge no-vip"><i class="fas fa-ban"></i> NO VIP</span>';
            }
            
            echo '<div class="alert alert-sm" style="background: rgba(25, 135, 84, 0.25); border: 1px solid rgba(25, 135, 84, 0.5); color: #fff;">
                    <i class="fas fa-check-circle me-2" style="color: #75f094;"></i>
                    <strong style="color: #75f094;">Account found!</strong><br>
                    <div class="mt-2"><strong style="color: #fff;">Current VIP:</strong> ' . $vipBadge . '</div>
                  </div>';
        } else {
            echo '<div class="alert alert-sm" style="background: rgba(220, 53, 69, 0.25); border: 1px solid rgba(220, 53, 69, 0.5); color: #fff;">
                    <i class="fas fa-times-circle me-2" style="color: #ff6b6b;"></i>
                    <strong style="color: #ff6b6b;">Account not found!</strong><br>
                    <small style="color: rgba(255, 255, 255, 0.8);">The account "' . htmlspecialchars($account) . '" does not exist.</small>
                  </div>';
        }

    } elseif ($_POST["submit"] == "setVip") {
        $account = secure($_POST["account"]);
        $vipLevel = intval($_POST["vip_level"]);

        if (empty($account)) {
            echo '<div class="alert alert-danger"><i class="fas fa-times me-2"></i>Invalid input. Please enter account name.</div>';
            return;
        }

        // Check if account exists
        $accountCheck = mssql_query("SELECT memb___id FROM MEMB_INFO WHERE memb___id = '$account'");
        if (mssql_num_rows($accountCheck) < 1) {
            echo '<div class="alert alert-danger"><i class="fas fa-times me-2"></i>Account <strong>' . htmlspecialchars($account) . '</strong> does not exist!</div>';
            return;
        }

        // Handle VIP expiration - use SQL Server DATEADD for all cases to match server timezone
        if ($vipLevel > 0) {
            // VIP is being set
            if (isset($_POST["vip_hours"]) && trim($_POST["vip_hours"]) !== '' && intval($_POST["vip_hours"]) > 0) {
                // User specified hours - use SQL DATEADD function
                $vipHours = intval($_POST["vip_hours"]);
                $updateSQL = "UPDATE MEMB_INFO SET AccountLevel = $vipLevel, AccountExpireDate = DATEADD(hour, $vipHours, GETDATE()) WHERE memb___id = '$account'";
            } else {
                // No hours specified - default 1 hour
                $vipHours = 1;
                $updateSQL = "UPDATE MEMB_INFO SET AccountLevel = $vipLevel, AccountExpireDate = DATEADD(hour, 1, GETDATE()) WHERE memb___id = '$account'";
            }
        } else {
            // VIP is being removed
            $vipHours = 0;
            $expireDate = '2000-01-01 00:00:00';
            $updateSQL = "UPDATE MEMB_INFO SET AccountLevel = 0, AccountExpireDate = '$expireDate' WHERE memb___id = '$account'";
        }

        // Execute update
        $update = mssql_query($updateSQL);
        
        // Get actual expiration date from database after update for display
        if ($update && $vipLevel > 0) {
            $getDateQuery = mssql_query("SELECT AccountExpireDate FROM MEMB_INFO WHERE memb___id = '$account'");
            if ($getDateQuery && mssql_num_rows($getDateQuery) > 0) {
                $dateRow = mssql_fetch_assoc($getDateQuery);
                $expireDate = $dateRow['AccountExpireDate'];
            }
        }

        if ($update) {
            $vipName = 'None';
            switch($vipLevel) {
                case 1: $vipName = 'Bronze'; break;
                case 2: $vipName = 'Silver'; break;
                case 3: $vipName = 'Gold'; break;
            }
            
            // Log the action
            $adminAccount = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
            if ($vipLevel > 0) {
                WebLog($adminAccount, "VIPManagement", "Set VIP Status - $vipName - $vipHours hours", "Account: $account");
            } else {
                WebLog($adminAccount, "VIPManagement", "Remove VIP Status", "Account: $account");
            }
            
            if ($vipLevel > 0) {
                // Format expiration date properly
                if (is_object($expireDate)) {
                    // SQL Server datetime object
                    $expireDateFormatted = $expireDate->format('d.m.Y H:i');
                } elseif (is_string($expireDate)) {
                    // String date
                    $expireDateFormatted = date('d.m.Y H:i', strtotime($expireDate));
                } else {
                    $expireDateFormatted = 'N/A';
                }
                
                echo '<div class="alert" style="background: rgba(25, 135, 84, 0.25); border: 1px solid rgba(25, 135, 84, 0.5); color: #fff;">
                        <i class="fas fa-check-circle me-2" style="color: #75f094;"></i>
                        <strong style="color: #75f094;">VIP Status Set Successfully!</strong>
                        <div class="mt-3 p-3 rounded" style="background: rgba(0, 0, 0, 0.3); border: 1px solid rgba(255, 193, 7, 0.3);">
                            <div class="row">
                                <div class="col-md-4"><strong style="color: #ffc107;">Account:</strong> <span style="color: #fff;">' . htmlspecialchars($account) . '</span></div>
                                <div class="col-md-4"><strong style="color: #ffc107;">VIP Level:</strong> <span style="color: #fff;">' . $vipName . '</span></div>
                                <div class="col-md-4"><strong style="color: #ffc107;">Duration:</strong> <span style="color: #fff;">' . $vipHours . ' hours</span></div>
                            </div>
                            <div class="mt-2"><strong style="color: #ffc107;">Expires:</strong> <span style="color: #fff;">' . $expireDateFormatted . '</span></div>
                        </div>
                      </div>';
            } else {
                echo '<div class="alert" style="background: rgba(13, 110, 253, 0.25); border: 1px solid rgba(13, 110, 253, 0.5); color: #fff;">
                        <i class="fas fa-info-circle me-2" style="color: #66b3ff;"></i>
                        VIP status removed from account <strong style="color: #66b3ff;">' . htmlspecialchars($account) . '</strong>
                      </div>';
            }
        } else {
            echo '<div class="alert alert-danger"><i class="fas fa-times me-2"></i>Failed to update VIP status. Database error.</div>';
        }

    } elseif ($_POST["submit"] == "removeVip") {
        $account = secure($_POST["account"]);

        $update = mssql_query("
            UPDATE MEMB_INFO 
            SET AccountLevel = 0 
            WHERE memb___id = '$account'
        ");

        if ($update) {            // Log the action
            $adminAccount = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
            WebLog($adminAccount, "VIPManagement", "Remove VIP Status", "Account: $account");
                        echo '<div class="alert" style="background: rgba(25, 135, 84, 0.25); border: 1px solid rgba(25, 135, 84, 0.5); color: #fff;">
                    <i class="fas fa-check-circle me-2" style="color: #75f094;"></i>
                    <strong style="color: #75f094;">VIP Status Removed Successfully!</strong>
                    <div class="mt-3 p-3 rounded" style="background: rgba(0, 0, 0, 0.3); border: 1px solid rgba(255, 193, 7, 0.3);">
                        <div class="row">
                            <div class="col-12"><strong style="color: #ffc107;">Account:</strong> <span style="color: #fff;">' . htmlspecialchars($account) . '</span></div>
                        </div>
                    </div>
                  </div>';
        } else {
            echo '<div class="alert" style="background: rgba(220, 53, 69, 0.25); border: 1px solid rgba(220, 53, 69, 0.5); color: #fff;">
                    <i class="fas fa-times-circle me-2" style="color: #ff6b6b;"></i>
                    <strong style="color: #ff6b6b;">Failed to remove VIP status. Database error.</strong>
                  </div>';
        }

    } elseif ($_POST["submit"] == "changeVipLevel") {
        $account = secure($_POST["account"]);
        $level = intval($_POST["level"]);

        if ($level < 0 || $level > 3) {
            echo '<div class="alert" style="background: rgba(220, 53, 69, 0.25); border: 1px solid rgba(220, 53, 69, 0.5); color: #fff;">
                    <i class="fas fa-exclamation-triangle me-2" style="color: #ff6b6b;"></i>
                    <strong style="color: #ff6b6b;">Invalid VIP level. Must be 0-3.</strong>
                  </div>';
            return;
        }

        $update = mssql_query("
            UPDATE MEMB_INFO 
            SET AccountLevel = $level 
            WHERE memb___id = '$account'
        ");

        if ($update) {
            $vipName = 'None';
            $vipColor = '#AAA';
            switch($level) {
                case 1: 
                    $vipName = 'Bronze'; 
                    $vipColor = '#FFB366';
                    break;
                case 2: 
                    $vipName = 'Silver'; 
                    $vipColor = '#E8E8E8';
                    break;
                case 3: 
                    $vipName = 'Gold'; 
                    $vipColor = '#FFE566';
                    break;
            }
                        // Log the action
            $adminAccount = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
            WebLog($adminAccount, "VIPManagement", "Change VIP Level - $vipName", "Account: $account");
                        echo '<div class="alert" style="background: rgba(25, 135, 84, 0.25); border: 1px solid rgba(25, 135, 84, 0.5); color: #fff;">
                    <i class="fas fa-check-circle me-2" style="color: #75f094;"></i>
                    <strong style="color: #75f094;">VIP Level Changed Successfully!</strong>
                    <div class="mt-3 p-3 rounded" style="background: rgba(0, 0, 0, 0.3); border: 1px solid rgba(255, 193, 7, 0.3);">
                        <div class="row">
                            <div class="col-md-6"><strong style="color: #ffc107;">Account:</strong> <span style="color: #fff;">' . htmlspecialchars($account) . '</span></div>
                            <div class="col-md-6"><strong style="color: #ffc107;">New VIP Level:</strong> <span style="color: ' . $vipColor . ';">' . $vipName . '</span></div>
                        </div>
                    </div>
                  </div>';
        } else {
            echo '<div class="alert" style="background: rgba(220, 53, 69, 0.25); border: 1px solid rgba(220, 53, 69, 0.5); color: #fff;">
                    <i class="fas fa-times-circle me-2" style="color: #ff6b6b;"></i>
                    <strong style="color: #ff6b6b;">Failed to change VIP level. Database error.</strong>
                  </div>';
        }
    }

    return;
    }
    ?>

    <div class="container-fluid">
        <style>
            .vip-badge {
                display: inline-block;
                padding: 6px 14px;
                border-radius: 8px;
                font-weight: 700;
                font-size: 12px;
                text-align: center;
                min-width: 100px;
            }
            .vip-bronze {
                background: linear-gradient(135deg, rgba(205, 127, 50, 0.35), rgba(205, 127, 50, 0.25));
                color: #FFB366;
                border: 2px solid rgba(205, 127, 50, 0.6);
            }
            .vip-silver {
                background: linear-gradient(135deg, rgba(192, 192, 192, 0.4), rgba(192, 192, 192, 0.3));
                color: #E8E8E8;
                border: 2px solid rgba(192, 192, 192, 0.7);
            }
            .vip-gold {
                background: linear-gradient(135deg, rgba(255, 215, 0, 0.4), rgba(255, 215, 0, 0.3));
                color: #FFE566;
                border: 2px solid rgba(255, 215, 0, 0.7);
            }
            .no-vip {
                background: rgba(120, 120, 120, 0.25);
                color: #AAA;
                border: 2px solid rgba(120, 120, 120, 0.4);
            }
            
            /* Layout improvements */
            .vip-form-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .vip-form-section {
                background: rgba(0, 0, 0, 0.3);
                padding: 25px;
                border-radius: 10px;
            }
            
            .vip-form-section.set-vip-section {
                background: rgba(255, 193, 7, 0.08);
            }
            
            .vip-form-section.search-vip-section {
                background: rgba(13, 110, 253, 0.08);
                border: 1px solid rgba(13, 110, 253, 0.2);
            }
            
            .duration-buttons {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
                margin-top: 10px;
            }
            
            .btn-duration {
                padding: 8px 4px;
                font-size: 12px;
                font-weight: 700;
                color: white;
                border: none;
                border-radius: 6px;
                cursor: pointer;
                transition: all 0.2s;
                box-shadow: 0 2px 4px rgba(0,0,0,0.2);
            }
            
            .btn-duration:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            }
            
            .alert-sm {
                padding: 10px 12px;
                font-size: 14px;
            }
            
            .form-control::placeholder {
                color: #adb5bd;
            }
            
            .input-group .btn {
                border-top-left-radius: 0;
                border-bottom-left-radius: 0;
                white-space: nowrap;
                flex-shrink: 0;
            }
            
            .input-group > .form-control {
                flex: 1 1 auto;
                width: 1%;
                min-width: 0;
            }
            
            hr.vip-divider {
                border-color: rgba(255, 193, 7, 0.3);
                margin: 20px 0;
            }
            
            /* Custom VIP Level Modal */
            .vip-modal-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.7);
                z-index: 9999;
                justify-content: center;
                align-items: center;
            }
            
            .vip-modal {
                background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
                border-radius: 15px;
                padding: 30px;
                max-width: 450px;
                width: 90%;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
                border: 2px solid rgba(255, 193, 7, 0.3);
            }
            
            .vip-modal h5 {
                color: #ffc107;
                margin-bottom: 20px;
            }
            
            .vip-level-options {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
                margin: 20px 0;
            }
            
            .vip-level-option {
                padding: 15px;
                border-radius: 10px;
                cursor: pointer;
                text-align: center;
                font-weight: 700;
                transition: all 0.3s;
                border: 2px solid transparent;
            }
            
            .vip-level-option:hover {
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            }
            
            .vip-level-option.selected {
                border-color: #fff;
                box-shadow: 0 0 20px rgba(255, 255, 255, 0.3);
            }
            
            .vip-level-option.no-vip {
                background: rgba(120, 120, 120, 0.3);
                color: #AAA;
            }
            
            .vip-level-option.bronze {
                background: linear-gradient(135deg, rgba(205, 127, 50, 0.35), rgba(205, 127, 50, 0.25));
                color: #FFB366;
            }
            
            .vip-level-option.silver {
                background: linear-gradient(135deg, rgba(192, 192, 192, 0.4), rgba(192, 192, 192, 0.3));
                color: #E8E8E8;
            }
            
            .vip-level-option.gold {
                background: linear-gradient(135deg, rgba(255, 215, 0, 0.4), rgba(255, 215, 0, 0.3));
                color: #FFE566;
            }
            
            /* Remove VIP Modal */
            .remove-vip-modal {
                background: linear-gradient(135deg, #2e1a1a 0%, #3e1616 100%);
                border: 2px solid rgba(220, 53, 69, 0.5);
            }
            
            .remove-vip-modal h5 {
                color: #ff6b6b;
            }
        </style>

        <script>
            $(document).ready(function () {
                // Search VIP form
                $('#searchVipForm').submit(function () {
                    $("#search_vip_results").empty().html('<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/admin/vipManagement.php",
                        type: "POST",
                        data: "submit=searchVip&" + str,
                        success: function (data) {
                            $("#search_vip_results").hide().html(data).fadeIn("fast");
                        }
                    });
                    return false;
                });

                // Set VIP form
                $('#setVipForm').submit(function () {
                    $("#set_vip_message").empty().html('<div class="text-center"><i class="fas fa-spinner fa-spin"></i></div>');
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/admin/vipManagement.php",
                        type: "POST",
                        data: "submit=setVip&" + str,
                        success: function (data) {
                            $("#set_vip_message").hide().html(data).fadeIn("fast");
                            // Clear check result and disable button after setting VIP
                            $('#account_check_result').html('');
                            $('#set_vip_btn').prop('disabled', true);
                            // Clear form
                            $('#account_input').val('');
                            $('#vip_hours').val('');
                            $('#vip_level_select').val('0');
                        }
                    });
                    return false;
                });
            });

            function showMessage(target, code, message) {
                var html = '';
                if (code === 'ok') {
                    html = '<div class="alert" style="background: rgba(25, 135, 84, 0.25); border: 1px solid rgba(25, 135, 84, 0.5); color: #fff;">' +
                           '<i class="fas fa-check-circle me-2" style="color: #75f094;"></i>' +
                           '<span style="color: #75f094;">' + message + '</span>' +
                           '</div>';
                } else if (code === 'error') {
                    html = '<div class="alert" style="background: rgba(220, 53, 69, 0.25); border: 1px solid rgba(220, 53, 69, 0.5); color: #fff;">' +
                           '<i class="fas fa-times-circle me-2" style="color: #ff6b6b;"></i>' +
                           '<span style="color: #ff6b6b;">' + message + '</span>' +
                           '</div>';
                } else {
                    html = '<div class="alert" style="background: rgba(13, 110, 253, 0.25); border: 1px solid rgba(13, 110, 253, 0.5); color: #fff;">' +
                           '<i class="fas fa-info-circle me-2" style="color: #66b3ff;"></i>' +
                           '<span style="color: #66b3ff;">' + message + '</span>' +
                           '</div>';
                }
                $('#' + target).html(html).fadeIn("fast");
            }

            function removeVip(account) {
                var modal = $('<div class="vip-modal-overlay">');
                modal.html(`
                    <div class="vip-modal remove-vip-modal">
                        <h5 class="text-center mb-4"><i class="fas fa-exclamation-triangle me-2"></i>Remove VIP Status</h5>
                        <div class="text-center mb-4">
                            <p class="text-white mb-2">Are you sure you want to remove VIP status from:</p>
                            <div class="p-3 rounded" style="background: rgba(0, 0, 0, 0.3); border: 1px solid rgba(220, 53, 69, 0.5);">
                                <strong class="text-danger" style="font-size: 1.3em;">` + account + `</strong>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-secondary flex-fill" onclick="closeRemoveVipModal()"><i class="fas fa-times me-2"></i>Cancel</button>
                            <button class="btn btn-danger flex-fill" id="confirmRemoveVip"><i class="fas fa-trash me-2"></i>Remove VIP</button>
                        </div>
                    </div>
                `);
                
                $('body').append(modal);
                modal.css('display', 'flex');
                
                $('#confirmRemoveVip').click(function() {
                    $.ajax({
                        url: "mods/admin/vipManagement.php",
                        type: "POST",
                        data: "submit=removeVip&account=" + account,
                        success: function (data) {
                            $('#message').html(data).fadeIn("fast");
                            $('#searchVipForm').submit();
                            closeRemoveVipModal();
                        }
                    });
                });
            }
            
            function closeRemoveVipModal() {
                $('.vip-modal-overlay').remove();
            }

            function changeVipLevel(account, currentLevel) {
                var modal = $('<div class="vip-modal-overlay">');
                modal.html(`
                    <div class="vip-modal">
                        <h5><i class="fas fa-crown me-2"></i>Change VIP Level</h5>
                        <p class="text-white-50 mb-3">Account: <strong class="text-warning">` + account + `</strong></p>
                        <div class="vip-level-options">
                            <div class="vip-level-option no-vip" data-level="0">
                                <i class="fas fa-ban d-block mb-2"></i>
                                No VIP
                            </div>
                            <div class="vip-level-option bronze` + (currentLevel == 1 ? ' selected' : '') + `" data-level="1">
                                <i class="fas fa-crown d-block mb-2"></i>
                                Bronze
                            </div>
                            <div class="vip-level-option silver` + (currentLevel == 2 ? ' selected' : '') + `" data-level="2">
                                <i class="fas fa-crown d-block mb-2"></i>
                                Silver
                            </div>
                            <div class="vip-level-option gold` + (currentLevel == 3 ? ' selected' : '') + `" data-level="3">
                                <i class="fas fa-crown d-block mb-2"></i>
                                Gold
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <button class="btn btn-secondary flex-fill" onclick="closeVipModal()">Cancel</button>
                            <button class="btn btn-warning flex-fill" id="confirmVipChange">Confirm</button>
                        </div>
                    </div>
                `);
                
                $('body').append(modal);
                modal.css('display', 'flex');
                
                var selectedLevel = currentLevel;
                
                $('.vip-level-option').click(function() {
                    $('.vip-level-option').removeClass('selected');
                    $(this).addClass('selected');
                    selectedLevel = $(this).data('level');
                });
                
                $('#confirmVipChange').click(function() {
                    $.ajax({
                        url: "mods/admin/vipManagement.php",
                        type: "POST",
                        data: "submit=changeVipLevel&account=" + account + "&level=" + selectedLevel,
                        success: function (data) {
                            $('#message').html(data).fadeIn("fast");
                            $('#searchVipForm').submit();
                            closeVipModal();
                        }
                    });
                });
            }
            
            function closeVipModal() {
                $('.vip-modal-overlay').remove();
            }

            function checkAccount() {
                var account = $('#account_input').val().trim();
                if (!account) {
                    $('#account_check_result').html('<div class="alert alert-warning alert-sm"><i class="fas fa-exclamation-triangle me-2"></i>Please enter account name</div>');
                    $('#set_vip_btn').prop('disabled', true);
                    return;
                }
                
                $('#account_check_result').html('<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Checking...</div>');
                $('#set_vip_btn').prop('disabled', true);
                
                $.ajax({
                    url: "mods/admin/vipManagement.php",
                    type: "POST",
                    data: "submit=checkAccount&account=" + account,
                    success: function (data) {
                        $('#account_check_result').hide().html(data).fadeIn("fast");
                        if (data.indexOf('Account found') > -1) {
                            $('#set_vip_btn').prop('disabled', false);
                        } else {
                            $('#set_vip_btn').prop('disabled', true);
                        }
                    }
                });
            }
        </script>

        <div class="row g-3">
            <!-- Manage VIP Card -->
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 text-warning">
                            <i class="fas fa-crown me-2"></i>VIP Management System
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="vip-form-grid">
                            <!-- Set VIP Form -->
                            <div class="vip-form-section set-vip-section">
                                <h6 class="text-warning mb-4 fw-bold">
                                    <i class="fas fa-user-plus me-2"></i>Set VIP Status
                                </h6>
                                <form method="POST" id="setVipForm">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold text-white">
                                            <i class="fas fa-search-plus me-2"></i>Step 1: Find Account
                                        </label>
                                        <div class="input-group">
                                            <input type="text" name="account" id="account_input" class="form-control" required maxlength="10" placeholder="Enter account name">
                                            <button type="button" class="btn btn-info px-3" onclick="checkAccount()">
                                                <i class="fas fa-search me-1"></i>Check
                                            </button>
                                        </div>
                                        <div id="account_check_result" class="mt-2"></div>
                                    </div>
                                    
                                    <hr class="vip-divider">
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold text-white">
                                            <i class="fas fa-crown me-2"></i>Step 2: Select VIP Level
                                        </label>
                                        <select name="vip_level" class="form-select" id="vip_level_select">
                                            <option value="0">No VIP (Remove VIP)</option>
                                            <option value="1">VIP Bronze (+20% XP)</option>
                                            <option value="2">VIP Silver (+40% XP)</option>
                                            <option value="3">VIP Gold (+60% XP)</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold text-white">
                                            <i class="fas fa-clock me-2"></i>Step 3: Set Duration (Hours)
                                        </label>
                                        <input type="number" id="vip_hours" name="vip_hours" class="form-control" min="1" placeholder="Default: 1 hour if left empty">
                                        <small class="text-white-50 d-block mt-1">
                                            <i class="fas fa-info-circle"></i> Leave empty for default 1 hour duration
                                        </small>
                                        <div class="duration-buttons">
                                            <button type="button" class="btn-duration" style="background: linear-gradient(135deg, #4CAF50, #45a049);" onclick="document.getElementById('vip_hours').value=1">
                                                <i class="fas fa-clock"></i> 1 Hour
                                            </button>
                                            <button type="button" class="btn-duration" style="background: linear-gradient(135deg, #2196F3, #1976D2);" onclick="document.getElementById('vip_hours').value=24">
                                                <i class="fas fa-sun"></i> 1 Day
                                            </button>
                                            <button type="button" class="btn-duration" style="background: linear-gradient(135deg, #FF9800, #F57C00);" onclick="document.getElementById('vip_hours').value=168">
                                                <i class="fas fa-calendar-week"></i> 7 Days
                                            </button>
                                            <button type="button" class="btn-duration" style="background: linear-gradient(135deg, #9C27B0, #7B1FA2);" onclick="document.getElementById('vip_hours').value=720">
                                                <i class="fas fa-calendar-alt"></i> 30 Days
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" id="set_vip_btn" class="btn btn-warning w-100 fw-bold" disabled>
                                        <i class="fas fa-crown me-2"></i>SET VIP STATUS
                                    </button>
                                    <small class="text-white-50 d-block mt-2 text-center">
                                        <i class="fas fa-info-circle"></i> Check account first to enable this button
                                    </small>
                                </form>
                                <div id="set_vip_message" class="mt-3"></div>
                            </div>

                            <!-- Search VIP Form -->
                            <div class="vip-form-section search-vip-section">
                                <h6 class="text-primary mb-4 fw-bold">
                                    <i class="fas fa-search me-2"></i>Search VIP Accounts
                                </h6>
                                <form method="POST" id="searchVipForm">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold text-white">
                                            <i class="fas fa-user me-2"></i>Account Name (Optional)
                                        </label>
                                        <input type="text" name="search_account" class="form-control" maxlength="10" placeholder="Leave empty to show all VIP accounts">
                                        <small class="text-white-50 d-block mt-2">
                                            <i class="fas fa-info-circle"></i> Leave empty to display all VIP accounts
                                        </small>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100 fw-bold">
                                        <i class="fas fa-search me-2"></i>SEARCH VIP ACCOUNTS
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Results -->
        <div class="row g-3 mt-1">
            <div class="col-12">
                <div id="message"></div>
                <div id="search_vip_results"></div>
            </div>
        </div>
    </div>

<?php
} else {
    ?>
    <div class="alert alert-danger">
        <i class="fas fa-lock me-2"></i>
        <strong>Access Denied!</strong> You need to enter your Admin Code to access VIP Management.
    </div>
    <?php
}
?>
