<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

if (logged()) {
    $acc = $_SESSION['username'];
    
    if ($_POST) {
        if ($_POST["submit"] == "buyVip") {
            $vipLevel = intval($_POST["vip_level"]);
            $vipDuration = 1; // Fixed 1 hour duration
            
            // Validate VIP level
            if ($vipLevel < 1 || $vipLevel > 3) {
                echo '<div class="alert" style="background: rgba(220, 53, 69, 0.25); border: 1px solid rgba(220, 53, 69, 0.5); color: #fff;">
                        <i class="fas fa-times-circle me-2" style="color: #ff6b6b;"></i>
                        <strong style="color: #ff6b6b;">Invalid VIP level selected!</strong>
                      </div>';
                return;
            }
            
            // Validate duration
            if ($vipDuration !== 1) {
                echo '<div class="alert" style="background: rgba(220, 53, 69, 0.25); border: 1px solid rgba(220, 53, 69, 0.5); color: #fff;">
                        <i class="fas fa-times-circle me-2" style="color: #ff6b6b;"></i>
                        <strong style="color: #ff6b6b;">Invalid duration!</strong>
                      </div>';
                return;
            }
            
            // Calculate price
            $basePrice = 10;
            $price = $basePrice;
            
            // Check if user has enough credits
            $currentCredits = getCredits($acc);
            if ($currentCredits < $price) {
                echo '<div class="alert" style="background: rgba(220, 53, 69, 0.25); border: 1px solid rgba(220, 53, 69, 0.5); color: #fff;">
                        <i class="fas fa-times-circle me-2" style="color: #ff6b6b;"></i>
                        <strong style="color: #ff6b6b;">Not enough credits!</strong><br>
                        <small style="color: rgba(255, 255, 255, 0.8);">You need ' . $price . ' credits but you only have ' . $currentCredits . ' credits.</small>
                      </div>';
                return;
            }
            
            // Update VIP status using SQL DATEADD
            $updateSQL = "UPDATE MEMB_INFO SET AccountLevel = $vipLevel, AccountExpireDate = DATEADD(hour, $vipDuration, GETDATE()) WHERE memb___id = '" . secure($acc) . "'";
            $update = mssql_query($updateSQL);
            
            if ($update) {
                // Deduct credits
                reduceCredits($acc, $price);
                
                // Get actual expiration date from database
                $getDateQuery = mssql_query("SELECT AccountExpireDate FROM MEMB_INFO WHERE memb___id = '" . secure($acc) . "'");
                $expireDate = null;
                if ($getDateQuery && mssql_num_rows($getDateQuery) > 0) {
                    $dateRow = mssql_fetch_assoc($getDateQuery);
                    $expireDate = $dateRow['AccountExpireDate'];
                }
                
                // Format expiration date
                if (is_object($expireDate)) {
                    $expireDateFormatted = $expireDate->format('d.m.Y H:i');
                } elseif (is_string($expireDate)) {
                    $expireDateFormatted = date('d.m.Y H:i', strtotime($expireDate));
                } else {
                    $expireDateFormatted = 'N/A';
                }
                
                $vipNames = [1 => 'Bronze', 2 => 'Silver', 3 => 'Gold'];
                $vipColors = [1 => '#FFB366', 2 => '#E8E8E8', 3 => '#FFE566'];
                
                echo '<div class="alert" style="background: rgba(25, 135, 84, 0.25); border: 1px solid rgba(25, 135, 84, 0.5); color: #fff;">
                        <i class="fas fa-check-circle me-2" style="color: #75f094;"></i>
                        <strong style="color: #75f094;">VIP Status Purchased Successfully!</strong>
                        <div class="mt-3 p-3 rounded" style="background: rgba(0, 0, 0, 0.3); border: 1px solid rgba(255, 193, 7, 0.3);">
                            <div class="row">
                                <div class="col-md-6"><strong style="color: #ffc107;">VIP Level:</strong> <span style="color: ' . $vipColors[$vipLevel] . ';">' . $vipNames[$vipLevel] . '</span></div>
                                <div class="col-md-6"><strong style="color: #ffc107;">Duration:</strong> <span style="color: #fff;">1 Hour</span></div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-md-6"><strong style="color: #ffc107;">Price:</strong> <span style="color: #fff;">' . $price . ' Credits</span></div>
                                <div class="col-md-6"><strong style="color: #ffc107;">Expires:</strong> <span style="color: #fff;">' . $expireDateFormatted . '</span></div>
                            </div>
                            <div class="mt-2"><strong style="color: #ffc107;">New Balance:</strong> <span style="color: #fff;">' . getCredits($acc) . ' Credits</span></div>
                        </div>
                      </div>';
            } else {
                echo '<div class="alert" style="background: rgba(220, 53, 69, 0.25); border: 1px solid rgba(220, 53, 69, 0.5); color: #fff;">
                        <i class="fas fa-times-circle me-2" style="color: #ff6b6b;"></i>
                        <strong style="color: #ff6b6b;">Failed to purchase VIP status. Database error.</strong>
                      </div>';
            }
        }
        
        return;
    }
    
    // Get current VIP status
    $vipQuery = mssql_query("SELECT AccountLevel, AccountExpireDate FROM MEMB_INFO WHERE memb___id = '" . secure($acc) . "'");
    $currentVip = 0;
    $currentExpire = null;
    if ($vipQuery && mssql_num_rows($vipQuery) > 0) {
        $vipRow = mssql_fetch_assoc($vipQuery);
        $currentVip = intval($vipRow['AccountLevel']);
        $currentExpire = $vipRow['AccountExpireDate'];
    }
    
    $currentCredits = getCredits($acc);
    ?>

    <div class="container-fluid">
        <style>
            .vip-purchase-card {
                background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
                border-radius: 15px;
                padding: 30px;
                border: 2px solid rgba(255, 193, 7, 0.3);
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            }
            
            .vip-badge {
                display: inline-block;
                padding: 8px 16px;
                border-radius: 8px;
                font-weight: 700;
                font-size: 14px;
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
            
            .vip-level-card {
                background: rgba(0, 0, 0, 0.3);
                border-radius: 10px;
                padding: 25px;
                cursor: pointer;
                transition: all 0.3s;
                border: 2px solid transparent;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
            }
            
            .vip-level-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            }
            
            .vip-level-card.selected {
                border-color: #ffc107;
                box-shadow: 0 0 20px rgba(255, 193, 7, 0.4);
            }
            
            .vip-level-card input[type="radio"] {
                display: none;
            }
            
            .info-box {
                background: rgba(13, 110, 253, 0.15);
                border: 1px solid rgba(13, 110, 253, 0.3);
                border-radius: 10px;
                padding: 20px;
                margin-bottom: 25px;
            }
            
            .duration-select {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
                gap: 10px;
                margin-top: 15px;
            }
            
            .duration-option {
                padding: 12px;
                background: rgba(0, 0, 0, 0.3);
                border-radius: 8px;
                cursor: pointer;
                text-align: center;
                border: 2px solid transparent;
                transition: all 0.3s;
            }
            
            .duration-option:hover {
                background: rgba(0, 0, 0, 0.5);
            }
            
            .duration-option.selected {
                border-color: #ffc107;
                background: rgba(255, 193, 7, 0.1);
            }
            
            .duration-option input[type="radio"] {
                display: none;
            }
            
            .price-display {
                background: rgba(255, 193, 7, 0.15);
                border: 2px solid rgba(255, 193, 7, 0.5);
                border-radius: 10px;
                padding: 20px;
                text-align: center;
            }
        </style>

        <script type="text/javascript">
        $(function() {
            // VIP level selection
            $('.vip-level-card').click(function() {
                $('.vip-level-card').removeClass('selected');
                $(this).addClass('selected');
                $(this).find('input[type="radio"]').prop('checked', true);
            });
            
            // Form submission
            $('#buyVipForm').submit(function(event) {
                event.preventDefault();
                event.stopPropagation();
                
                var vipLevel = $('input[name="vip_level"]:checked').val();
                
                if (!vipLevel) {
                    var msgElement = document.getElementById('buy_vip_message');
                    
                    if (msgElement) {
                        var errorHTML = '<div class="alert alert-danger" style="background: rgba(220, 53, 69, 0.3) !important; border: 1px solid #dc3545 !important; color: #fff !important; padding: 20px !important; border-radius: 10px !important; margin-bottom: 20px !important; display: block !important;"><i class="fas fa-exclamation-triangle me-2"></i><strong>Please select a VIP level before purchasing!</strong></div>';
                        
                        msgElement.innerHTML = errorHTML;
                        msgElement.style.cssText = 'display: block !important; visibility: visible !important; opacity: 1 !important;';
                        
                        // Scroll to message
                        setTimeout(function() {
                            msgElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }, 100);
                    }
                    
                    return false;
                }
                
                $("#buy_vip_message").html('<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x text-warning"></i></div>');
                
                $.ajax({
                    url: "mods/user/buyVip.php",
                    type: "POST",
                    data: "submit=buyVip&" + $(this).serialize(),
                    success: function(response) {
                        $("#buy_vip_message").html(response);
                        setTimeout(function() {
                            window.location.reload();
                        }, 3000);
                    }
                });
                
                return false;
            });
        });
        </script>

        <div class="row">
            <div class="col-12">
                <div class="vip-purchase-card">
                    <h4 class="text-warning mb-4">
                        <i class="fas fa-crown me-2"></i>Purchase VIP Status
                    </h4>
                    
                    <?php if ($currentVip > 0 && strtotime($currentExpire) > time()): ?>
                        <div class="info-box mb-4">
                            <div class="text-center">
                                <i class="fas fa-info-circle me-2" style="color: #0dcaf0;"></i>
                                <strong style="color: #0dcaf0;">Current VIP Status:</strong>
                            </div>
                            <div class="mt-3 text-center">
                                <?php
                                $vipNames = [1 => 'Bronze', 2 => 'Silver', 3 => 'Gold'];
                                $vipBadges = [
                                    1 => '<span class="vip-badge vip-bronze"><i class="fas fa-crown"></i> BRONZE</span>',
                                    2 => '<span class="vip-badge vip-silver"><i class="fas fa-crown"></i> SILVER</span>',
                                    3 => '<span class="vip-badge vip-gold"><i class="fas fa-crown"></i> GOLD</span>'
                                ];
                                echo $vipBadges[$currentVip];
                                ?>
                            </div>
                            <div class="mt-2 text-center text-white">
                                <i class="fas fa-clock me-2"></i>Expires: <strong><?= date('d.m.Y H:i', strtotime($currentExpire)) ?></strong>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="price-display mb-4">
                        <h5 class="text-warning mb-2">
                            <i class="fas fa-tag me-2"></i>Price: <strong>10 Credits</strong>
                        </h5>
                        <p class="text-white-50 mb-1">
                            Duration: <strong class="text-white">1 Hour</strong>
                        </p>
                        <p class="text-white-50 mb-0">
                            Your Balance: <strong class="text-white"><?= number_format($currentCredits) ?> Credits</strong>
                        </p>
                    </div>
                    
                    <div id="buy_vip_message" class="mb-4"></div>
                    
                    <form method="POST" id="buyVipForm" novalidate>
                        <div class="mb-4">
                            <h6 class="text-white mb-3 text-center">
                                <i class="fas fa-crown me-2"></i>Select VIP Level
                            </h6>
                            <div class="row g-3 justify-content-center">
                                <div class="col-md-4">
                                    <label class="vip-level-card w-100">
                                        <input type="radio" name="vip_level" value="1">
                                        <i class="fas fa-crown fa-3x mb-3" style="color: #FFB366;"></i>
                                        <h5 class="text-warning mb-2">Bronze VIP</h5>
                                        <p class="text-white-50 mb-3">+20% Experience</p>
                                        <span class="vip-badge vip-bronze">BRONZE</span>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <label class="vip-level-card w-100">
                                        <input type="radio" name="vip_level" value="2">
                                        <i class="fas fa-crown fa-3x mb-3" style="color: #E8E8E8;"></i>
                                        <h5 class="text-warning mb-2">Silver VIP</h5>
                                        <p class="text-white-50 mb-3">+40% Experience</p>
                                        <span class="vip-badge vip-silver">SILVER</span>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <label class="vip-level-card w-100">
                                        <input type="radio" name="vip_level" value="3">
                                        <i class="fas fa-crown fa-3x mb-3" style="color: #FFE566;"></i>
                                        <h5 class="text-warning mb-2">Gold VIP</h5>
                                        <p class="text-white-50 mb-3">+60% Experience</p>
                                        <span class="vip-badge vip-gold">GOLD</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-warning btn-lg w-100 fw-bold">
                            <i class="fas fa-shopping-cart me-2"></i>PURCHASE VIP FOR 1 HOUR
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php
} else {
    ?>
    <div class="alert alert-danger">
        <i class="fas fa-lock me-2"></i>
        <strong>Access Denied!</strong> You need to be logged in to purchase VIP status.
    </div>
    <?php
}
?>
