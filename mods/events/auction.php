<?php
date_default_timezone_set('Europe/Sofia');
// Check login
if (!logged()) {
    echo '<div class="alert alert-warning">You must be logged in to participate in auctions.</div>';
    return;
}

$acc = $_SESSION['username'];

// JSON file paths
if (!defined('AUCTION_CURRENT_FILE')) {
    define('AUCTION_CURRENT_FILE', BASE_PATH . '/data/auction-current.json');
}
if (!defined('AUCTION_BIDS_FILE')) {
    define('AUCTION_BIDS_FILE', BASE_PATH . '/data/auction-bids.json');
}
if (!defined('AUCTION_HISTORY_FILE')) {
    define('AUCTION_HISTORY_FILE', BASE_PATH . '/data/auction-history.json');
}
if (!defined('AUCTION_ITEMS_FILE')) {
    define('AUCTION_ITEMS_FILE', BASE_PATH . '/data/auction-items.json');
}

// Helper functions (if not already defined in AJAX section)
if (!function_exists('getAuctionData')) {
    function getAuctionData() {
        if (!file_exists(AUCTION_CURRENT_FILE)) {
            file_put_contents(AUCTION_CURRENT_FILE, '[]');
        }
        $data = file_get_contents(AUCTION_CURRENT_FILE);
        return json_decode($data, true) ?: [];
    }
}

if (!function_exists('saveAuctionData')) {
    function saveAuctionData($data) {
        file_put_contents(AUCTION_CURRENT_FILE, json_encode($data, JSON_PRETTY_PRINT));
    }
}

if (!function_exists('getBidsData')) {
    function getBidsData() {
        if (!file_exists(AUCTION_BIDS_FILE)) {
            file_put_contents(AUCTION_BIDS_FILE, '[]');
        }
        $data = file_get_contents(AUCTION_BIDS_FILE);
        return json_decode($data, true) ?: [];
    }
}

if (!function_exists('saveBidsData')) {
    function saveBidsData($data) {
        file_put_contents(AUCTION_BIDS_FILE, json_encode($data, JSON_PRETTY_PRINT));
    }
}

if (!function_exists('getHistoryData')) {
    function getHistoryData() {
        if (!file_exists(AUCTION_HISTORY_FILE)) {
            file_put_contents(AUCTION_HISTORY_FILE, '[]');
        }
        $data = file_get_contents(AUCTION_HISTORY_FILE);
        return json_decode($data, true) ?: [];
    }
}

if (!function_exists('saveHistoryData')) {
    function saveHistoryData($data) {
        file_put_contents(AUCTION_HISTORY_FILE, json_encode($data, JSON_PRETTY_PRINT));
    }
}

if (!function_exists('getAuctionItems')) {
    function getAuctionItems() {
        if (!file_exists(AUCTION_ITEMS_FILE)) {
            // Create default items file if doesn't exist
            $defaultItems = [
                ['hex' => '00F90700F90700F90700F90700F90700', 'name' => 'Kris +9+Luck+Skill', 'description' => 'Legendary Kris'],
                ['hex' => '001C0D0001C0D0001C0D0001C0D00000', 'name' => 'Dark Phoenix +13+Luck', 'description' => 'Powerful bow'],
                ['hex' => '00780700780700780700780700780700', 'name' => 'Devastation Blade +13+Luck', 'description' => 'Devastating blade'],
                ['hex' => '00E1070E1070E1070E1070E107000000', 'name' => 'Dragon Soul Staff +11+Skill', 'description' => 'Dragon Staff'],
                ['hex' => '00B00700B00700B00700B00700B00700', 'name' => 'Imperial Sword +10+Luck+Skill', 'description' => 'Imperial Sword']
            ];
            file_put_contents(AUCTION_ITEMS_FILE, json_encode($defaultItems, JSON_PRETTY_PRINT));
            return $defaultItems;
        }
        $items = json_decode(file_get_contents(AUCTION_ITEMS_FILE), true) ?: [];
        
        // RANDOMIZE items order for more interesting auctions
        shuffle($items);
        
        return $items;
    }
}

// Auto-finalize expired auctions (replaces cron job)
function autoFinalizeAuctions() {
    global $conn;
    
    try {
        $auctions = getAuctionData();
        $bids = getBidsData();
        $history = getHistoryData();
    } catch (Exception $e) {
        error_log("Auction error: " . $e->getMessage());
        return;
    }
    
    $updated = false;
    
    foreach ($auctions as $key => $auction) {
        if ($auction['status'] === 'active' && strtotime($auction['endTime']) < time()) {
            // Find winner
            $auctionBids = array_filter($bids, function($bid) use ($auction) {
                return $bid['auctionId'] === $auction['id'];
            });
            
            $bidderTotals = [];
            foreach ($auctionBids as $bid) {
                if (!isset($bidderTotals[$bid['account']])) {
                    $bidderTotals[$bid['account']] = 0;
                }
                $bidderTotals[$bid['account']] += $bid['bidAmount'];
            }
            
            arsort($bidderTotals);
            $winner = key($bidderTotals);
            $winningBid = $winner ? $bidderTotals[$winner] : 0;
            
            // Deliver item to winner
            $delivered = isset($auction['delivered']) ? $auction['delivered'] : false;
            if ($winner && $winningBid > 0 && !$delivered) {
                try {
                    // Get account username from character name
                    $winnerEscaped = addslashes($winner);
                    $accountQuery = "SELECT AccountID FROM Character WHERE Name = '$winnerEscaped'";
                    $accountStmt = mssql_query($accountQuery);
                    
                    if ($accountStmt && $accountRow = mssql_fetch_array($accountStmt)) {
                        $accountID = $accountRow['AccountID'];
                        
                        // Get warehouse items
                        $accountEscaped = addslashes($accountID);
                        $warehouseQuery = "SELECT Items FROM warehouse WHERE AccountID = '$accountEscaped'";
                        $warehouseStmt = mssql_query($warehouseQuery);
                        
                        if ($warehouseStmt && $warehouseRow = mssql_fetch_array($warehouseStmt)) {
                            // Add item to vault (disconnect removed to prevent database corruption)
                            $items = bin2hex($warehouseRow['Items']);
                            $itemsArray = str_split($items, 32);
                            
                            for ($i = 0; $i < count($itemsArray); $i++) {
                                if (strtoupper(substr($itemsArray[$i], 0, 2)) === 'FF') {
                                    $itemsArray[$i] = str_pad($auction['itemHex'], 32, '0', STR_PAD_RIGHT);
                                    $newItems = implode('', $itemsArray);
                                    
                                    $updateQuery = "UPDATE warehouse SET Items = CONVERT(varbinary(max), 0x" . $newItems . "), DbVersion = DbVersion + 1 WHERE AccountID = '$accountEscaped'";
                                    $updateStmt = mssql_query($updateQuery);
                                    
                                    if ($updateStmt) {
                                        $delivered = true;
                                        
                                        if (function_exists('WebLog')) {
                                            try {
                                                WebLog('AuctionSystem', 'AuctionDelivery', "Item delivered: {$auction['itemName']} to $winner (account: $accountID)");
                                            } catch (Exception $e) {
                                                // Logging failed
                                            }
                                        }
                                    }
                                    break;
                                }
                            }
                        }
                    }
                } catch (Exception $e) {
                    error_log("Auction delivery error: " . $e->getMessage());
                }
            }
            
            // Add to history
            $history[] = [
                'id' => uniqid(),
                'auctionId' => $auction['id'],
                'itemName' => $auction['itemName'],
                'itemHex' => $auction['itemHex'],
                'winnerAccount' => $winner ?: null,
                'winningBid' => $winningBid,
                'totalBids' => count($auctionBids),
                'startTime' => $auction['startTime'],
                'endTime' => $auction['endTime'],
                'finalizedAt' => date('Y-m-d H:i:s'),
                'delivered' => $delivered
            ];
            
            $auctions[$key]['status'] = 'finalized';
            $auctions[$key]['delivered'] = $delivered;
            $updated = true;
        }
    }
    
    // Check if need new auction
    $hasActive = false;
    foreach ($auctions as $auction) {
        if ($auction['status'] === 'active') {
            $hasActive = true;
            break;
        }
    }
    
    // Create first auction if completely empty OR if no active auction
    if (!$hasActive) {
        $auctionItems = getAuctionItems();
        
        if (empty($auctionItems)) {
            // Fallback if config file is empty
            $auctionItems = [
                ['hex' => '00F90700F90700F90700F90700F90700', 'name' => 'Kris +9+Luck+Skill']
            ];
        }
        
        // Select a truly random item from the list
        $nextIndex = rand(0, count($auctionItems) - 1);
        $nextItem = $auctionItems[$nextIndex];
        
        $auctions[] = [
            'id' => uniqid('auction_'),
            'itemHex' => $nextItem['hex'],
            'itemName' => $nextItem['name'],
            'startTime' => date('Y-m-d H:i:s'),
            'endTime' => date('Y-m-d H:i:s', strtotime('+7 days')),
            'status' => 'active',
            'createdBy' => 'system',
            'createdAt' => date('Y-m-d H:i:s')
        ];
        $updated = true;
    }
    
    if ($updated) {
        saveAuctionData($auctions);
        saveHistoryData($history);
    }
}

// Auto-finalize BEFORE AJAX or HTML (skip if AJAX request)
if (!isset($_POST['action'])) {
    try {
        autoFinalizeAuctions();
    } catch (Exception $e) {
        error_log("Auto-finalize error: " . $e->getMessage());
    }
}

?>

<!-- Toast Container -->
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
    <div id="auctionToast" class="toast" role="alert">
        <div class="toast-header">
            <i class="fas fa-gavel me-2" style="color: #3b82f6;"></i>
            <strong class="me-auto">Auction Event</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body" id="toastMessage">
        </div>
    </div>
</div>

<style>
/* Auction-specific styles - scoped to avoid affecting sidebar */
#auctionContent .card,
#auctionHistory .card,
.auction-item-card,
.history-section .card {
    border-radius: 0 !important;
}

.auction-item-card .card-header,
.auction-item-card .card-body,
.history-section .card-header,
.history-section .card-body {
    border-radius: 0 !important;
}

.auction-item-card .toast,
.auction-item-card .toast-header,
.auction-item-card .btn,
.auction-item-card .form-control,
#auctionContent .btn,
#auctionContent .form-control {
    border-radius: 0 !important;
}

.auction-item-card {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(147, 51, 234, 0.1) 100%);
    border: 2px solid rgba(59, 130, 246, 0.3);
    padding: 30px;
    margin-bottom: 30px;
    text-align: center;
}

.auction-item-name {
    font-size: 32px;
    font-weight: bold;
    color: #FFE566;
    text-shadow: 0 0 10px rgba(255, 229, 102, 0.5);
    margin-bottom: 10px;
}

.auction-item-image {
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 30px auto;
}

.auction-item-image .item-info {
    transform: scale(2);
    transform-origin: center;
    padding: 30px;
    background: rgba(0, 0, 0, 0.4);
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 4px;
}

.auction-timer {
    font-size: 24px;
    color: #3b82f6;
    font-weight: bold;
    margin: 20px 0;
}

.auction-timer.ending-soon {
    color: #ff6b6b;
    animation: pulse 1s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.6; }
}

.auction-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin: 30px 0;
}

.auction-stat-card {
    background: rgba(30, 41, 59, 0.6);
    border: 1px solid rgba(59, 130, 246, 0.3);
    padding: 20px;
}

.auction-stat-label {
    font-size: 14px;
    color: #94a3b8;
    margin-bottom: 8px;
}

.auction-stat-value {
    font-size: 24px;
    font-weight: bold;
    color: #3b82f6;
}

.bid-input-container {
    display: flex;
    gap: 15px;
    justify-content: center;
    align-items: center;
    margin: 30px 0;
}

.bid-input {
    width: 200px;
    padding: 12px 20px;
    font-size: 18px;
    border: 2px solid rgba(59, 130, 246, 0.3);
    background: rgba(15, 23, 42, 0.8);
    color: #fff;
    text-align: center;
}

.bid-btn {
    padding: 12px 40px;
    font-size: 18px;
    font-weight: bold;
    background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
    border: none;
    color: #fff;
    cursor: pointer;
    transition: all 0.3s ease;
}

.bid-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(59, 130, 246, 0.4);
}

.bid-btn:disabled {
    background: #gray;
    cursor: not-allowed;
    opacity: 0.5;
}

.leaders-table {
    width: 100%;
    background: rgba(15, 23, 42, 0.6);
    overflow: hidden;
}

.leaders-table th {
    background: rgba(59, 130, 246, 0.2);
    padding: 15px;
    color: #3b82f6;
    font-weight: bold;
}

.leaders-table td {
    padding: 12px 15px;
    border-top: 1px solid rgba(59, 130, 246, 0.1);
}

.leaders-table tr:nth-child(even) {
    background: rgba(30, 41, 59, 0.3);
}

.rank-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 35px;
    height: 35px;
    font-weight: bold;
    font-size: 16px;
    text-align: center;
}

.rank-1 { 
    background: linear-gradient(135deg, #b8860b, #8b6914); 
    color: #fff; 
    border: 2px solid #FFD700;
    text-shadow: 0 2px 4px rgba(0,0,0,0.8);
}
.rank-2 { 
    background: linear-gradient(135deg, #6e7681, #4a5158); 
    color: #fff; 
    border: 2px solid #9ca3af;
    text-shadow: 0 2px 4px rgba(0,0,0,0.8);
}
.rank-3 { 
    background: linear-gradient(135deg, #92400e, #713f12); 
    color: #fff; 
    border: 2px solid #b45309;
    text-shadow: 0 2px 4px rgba(0,0,0,0.8);
}
.rank-other { 
    background: rgba(30, 41, 59, 0.8); 
    color: #94a3b8; 
    border: 1px solid rgba(59, 130, 246, 0.3);
    text-shadow: 0 1px 2px rgba(0,0,0,0.5);
}

.history-section {
    margin-top: 50px;
}

.history-item {
    background: rgba(30, 41, 59, 0.4);
    border-left: 4px solid #3b82f6;
    padding: 15px 20px;
    margin-bottom: 15px;
}

.history-item .winner {
    color: #FFE566;
    font-weight: bold;
}

/* Toast Notifications */
.toast {
    background: rgba(15, 23, 42, 0.95);
    border: 1px solid rgba(59, 130, 246, 0.3);
    color: #fff;
}

.toast-header {
    background: rgba(59, 130, 246, 0.2);
    color: #fff;
    border-bottom: 1px solid rgba(59, 130, 246, 0.3);
}

.toast-body {
    font-size: 14px;
}

.toast.success .toast-header {
    background: rgba(34, 197, 94, 0.2);
}

.toast.success .toast-header i {
    color: #22c55e !important;
}

.toast.error .toast-header {
    background: rgba(239, 68, 68, 0.2);
}

.toast.error .toast-header i {
    color: #ef4444 !important;
}

.no-auction-message {
    text-align: center;
    padding: 60px 20px;
    font-size: 18px;
    color: #94a3b8;
}
</style>

<div class="card">
    <div class="card-header">
        <h4 class="mb-0 text-uppercase fw-bold">
            <i class="fas fa-gavel me-2"></i>Auction Event
        </h4>
    </div>
    <div class="card-body">
        <div id="auctionContent">
            <div class="text-center">
                <i class="fas fa-spinner fa-spin fa-3x mb-3" style="color: #3b82f6;"></i>
                <p>Loading auction...</p>
            </div>
        </div>
    </div>
</div>

<!-- Auction Information -->
<div class="card mt-4">
    <div class="card-header" style="background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);">
        <h5 class="mb-0 text-white">
            <i class="fas fa-info-circle me-2"></i>How Auction Works
        </h5>
    </div>
    <div class="card-body" style="background: rgba(30, 41, 59, 0.4);">
        <div class="row">
            <div class="col-md-6 mb-3">
                <div style="padding: 18px; background: rgba(59, 130, 246, 0.1); border-left: 4px solid #3b82f6;">
                    <h6 style="color: #3b82f6; font-weight: bold; margin-bottom: 12px; font-size: 17px;">
                        <i class="fas fa-trophy me-2"></i>Winning & Delivery
                    </h6>
                    <p style="margin-bottom: 10px; line-height: 1.7; font-size: 15px;">
                        <i class="fas fa-check-circle me-2" style="color: #22c55e;"></i>
                        The prize is <strong>automatically delivered</strong> to your Vault in-game
                    </p>
                    <p style="margin-bottom: 0; line-height: 1.7; font-size: 15px;">
                        <i class="fas fa-sign-out-alt me-2" style="color: #FFE566;"></i>
                        <strong>LOGOUT</strong> from the game after winning to receive your item!
                    </p>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div style="padding: 18px; background: rgba(139, 92, 246, 0.1); border-left: 4px solid #8b5cf6;">
                    <h6 style="color: #8b5cf6; font-weight: bold; margin-bottom: 12px; font-size: 17px;">
                        <i class="fas fa-undo me-2"></i>Bid Refunds
                    </h6>
                    <p style="margin-bottom: 0; line-height: 1.7; font-size: 15px;">
                        <i class="fas fa-coins me-2" style="color: #FFE566;"></i>
                        After the auction ends, all bidders <strong>(except the winner)</strong> will receive their bids back
                    </p>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div style="padding: 18px; background: rgba(34, 197, 94, 0.1); border-left: 4px solid #22c55e;">
                    <h6 style="color: #22c55e; font-weight: bold; margin-bottom: 12px; font-size: 17px;">
                        <i class="fas fa-horse-head me-2"></i>Bidding Currency
                    </h6>
                    <p style="margin-bottom: 0; line-height: 1.7; font-size: 15px;">
                        <i class="fas fa-warehouse me-2" style="color: #3b82f6;"></i>
                        Bid with <strong>Horn of Dinorant</strong> which must be deposited in the website's <a href="?page=webbank/webbank" style="color: #3b82f6; text-decoration: underline;">WebBank</a>.
                    </p>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div style="padding: 18px; background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444;">
                    <h6 style="color: #ef4444; font-weight: bold; margin-bottom: 12px; font-size: 17px;">
                        <i class="fas fa-calendar-alt me-2"></i>Auction Schedule
                    </h6>
                    <p style="margin-bottom: 0; line-height: 1.7; font-size: 15px;">
                        <i class="fas fa-clock me-2" style="color: #FFE566;"></i>
                        A new auction starts automatically <strong>every 7 days.</strong>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Auction History -->
<div class="card mt-4 history-section">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-history me-2"></i>Past Auctions (Last 10)
        </h5>
    </div>
    <div class="card-body" id="auctionHistory">
        <div class="text-center text-muted">
            Loading history...
        </div>
    </div>
</div>

<script>
let auctionInterval;
let currentAuctionId = null;

// Toast notification function
function showToast(message, type = 'info') {
    const toastEl = document.getElementById('auctionToast');
    const toastBody = document.getElementById('toastMessage');
    
    // Remove previous type classes
    toastEl.classList.remove('success', 'error');
    
    // Add new type class
    if (type === 'success') {
        toastEl.classList.add('success');
        toastBody.innerHTML = '<i class="fas fa-check-circle me-2" style="color: #22c55e;"></i>' + message;
    } else if (type === 'error') {
        toastEl.classList.add('error');
        toastBody.innerHTML = '<i class="fas fa-exclamation-circle me-2" style="color: #ef4444;"></i>' + message;
    } else {
        toastBody.innerHTML = '<i class="fas fa-info-circle me-2" style="color: #3b82f6;"></i>' + message;
    }
    
    const toast = new bootstrap.Toast(toastEl, {
        autohide: true,
        delay: 4000
    });
    toast.show();
}

function loadAuctionData() {
    $.post('ajax/auction-ajax.php', {
        action: 'getAuctionData'
    }, function(response) {
        if (response.success) {
            currentAuctionId = response.auction.id;
            displayAuction(response);
        } else {
            $('#auctionContent').html(`
                <div class="no-auction-message">
                    <i class="fas fa-hourglass-half fa-4x mb-3" style="color: #64748b;"></i>
                    <p>${response.message}</p>
                    <small>Check back soon for the next auction!</small>
                </div>
            `);
        }
    }, 'json').fail(function(xhr, status, error) {
        $('#auctionContent').html('<div class="alert alert-danger">Failed to load auction data<br>Error: ' + error + '<br>Status: ' + status + '<br>Response: ' + (xhr.responseText || 'No response') + '</div>');
    });
}

function displayAuction(data) {
    const { auction, topBidders, userCredits, userTotalBid } = data;
    
    // Calculate hours, minutes, seconds remaining
    let timeRemaining = auction.timeRemaining;
    const hours = Math.floor(timeRemaining / 3600);
    const minutes = Math.floor((timeRemaining % 3600) / 60);
    const seconds = timeRemaining % 60;
    
    const timerClass = timeRemaining < 3600 ? 'ending-soon' : '';
    const timerText = `${hours}h ${minutes}m ${seconds}s`;
    
    // Initialize item tooltips after rendering (like in vault/market)
    if (typeof initVaultTooltips === 'function') {
        setTimeout(function() {
            initVaultTooltips();
        }, 100);
    }
    
    // Get highest bid
    const highestBid = topBidders.length > 0 ? topBidders[0].highestBid : 0;
    
    let html = `
        <div class="auction-item-card">
            <div class="auction-item-name">
                <i class="fas fa-crown me-2" style="color: #FFD700;"></i>
                ${auction.itemName}
            </div>
            ${auction.itemImage ? `
            <div class="auction-item-image">
                ${auction.itemImage}
            </div>
            ` : ''}
            <div class="auction-timer ${timerClass}" id="auctionTimer">
                <i class="fas fa-clock me-2"></i>
                Time Remaining: ${timerText}
            </div>
        </div>

        <div class="auction-stats">
            <div class="auction-stat-card">
                <div class="auction-stat-label">Your Horn of Dinorant</div>
                <div class="auction-stat-value">${userCredits.toLocaleString()}</div>
            </div>
            <div class="auction-stat-card">
                <div class="auction-stat-label">Your Total Bid</div>
                <div class="auction-stat-value" style="color: ${userTotalBid > 0 ? '#FFE566' : '#3b82f6'};">
                    ${userTotalBid.toLocaleString()}
                </div>
            </div>
            <div class="auction-stat-card">
                <div class="auction-stat-label">Highest Bid</div>
                <div class="auction-stat-value" style="color: #ff6b6b;">${highestBid.toLocaleString()}</div>
            </div>
        </div>

        <div class="bid-input-container">
            <input type="number" id="bidAmount" class="bid-input" placeholder="Horn of Dinorant to bid" min="5" step="5" value="5">
            <button class="bid-btn" onclick="placeBid()">
                <i class="fas fa-hand-holding-usd me-2"></i>Place Bid
            </button>
        </div>

        <h5 class="mt-4 mb-3">
            <i class="fas fa-trophy me-2" style="color: #FFD700;"></i>
            Auction Leaders
        </h5>
        <table class="leaders-table">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Player</th>
                    <th>Total Bid</th>
                    <th>Bids Count</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    if (topBidders.length > 0) {
        topBidders.forEach((bidder, index) => {
            const rank = index + 1;
            const rankClass = rank <= 3 ? `rank-${rank}` : 'rank-other';
            html += `
                <tr>
                    <td><span class="rank-badge ${rankClass}">${rank}</span></td>
                    <td><strong>${bidder.account}</strong></td>
                    <td style="color: #3b82f6; font-weight: bold;">${bidder.highestBid.toLocaleString()} Horn of Dinorant</td>
                    <td>${bidder.bidCount}</td>
                </tr>
            `;
        });
    } else {
        html += `
            <tr>
                <td colspan="4" class="text-center py-4" style="color: #fff;">
                    No bids yet. Be the first to bid!
                </td>
            </tr>
        `;
    }
    
    html += `
            </tbody>
        </table>
    `;
    
    $('#auctionContent').html(html);
    
    // Update timer every second
    clearInterval(auctionInterval);
    auctionInterval = setInterval(() => {
        auction.timeRemaining--;
        if (auction.timeRemaining <= 0) {
            clearInterval(auctionInterval);
            loadAuctionData(); // Reload to check if auction ended
        } else {
            const h = Math.floor(auction.timeRemaining / 3600);
            const m = Math.floor((auction.timeRemaining % 3600) / 60);
            const s = auction.timeRemaining % 60;
            const newTimerClass = auction.timeRemaining < 3600 ? 'auction-timer ending-soon' : 'auction-timer';
            $('#auctionTimer').attr('class', newTimerClass).html(`
                <i class="fas fa-clock me-2"></i>
                Time Remaining: ${h}h ${m}m ${s}s
            `);
        }
    }, 1000);
}

function placeBid() {
    const bidAmount = parseInt($('#bidAmount').val());
    
    if (!bidAmount || bidAmount <= 0) {
        showToast('Please enter a valid bid amount', 'error');
        return;
    }
    
    if (bidAmount < 5) {
        showToast('Minimum bid is 5 Horn of Dinorant', 'error');
        return;
    }
    
    $.post('ajax/auction-ajax.php', {
        action: 'placeBid',
        bidAmount: bidAmount
    }, function(response) {
        if (response.success) {
            showToast(response.message, 'success');
            loadAuctionData(); // Reload auction data
            $('#bidAmount').val(5); // Reset input
        } else {
            showToast(response.message, 'error');
        }
    }, 'json').fail(function() {
        showToast('Failed to place bid. Please try again.', 'error');
    });
}

function loadAuctionHistory() {
    $.post('ajax/auction-ajax.php', {
        action: 'getHistory'
    }, function(response) {
        if (response.success && response.history.length > 0) {
            let html = '';
            // Show only last 10 auctions
            const recentHistory = response.history.slice(0, 10);
            recentHistory.forEach(auction => {
                const date = new Date(auction.endTime).toLocaleDateString();
                html += `
                    <div class="history-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong>${auction.itemName}</strong>
                                <small class="ms-2" style="color: #fff;">${date}</small>
                            </div>
                            <div>
                                ${auction.winnerAccount ? 
                                    `<span style="color: #94a3b8;">Winner:</span> <span style="display: inline-block; padding: 4px 12px; background: linear-gradient(135deg, #b8860b, #8b6914); color: #fff; border: 2px solid #FFD700; font-weight: bold; text-shadow: 0 1px 3px rgba(0,0,0,0.8); margin: 0 8px;"><i class="fas fa-crown" style="color: #FFD700; margin-right: 6px;"></i>${auction.winnerAccount}</span> <span style="color: #3b82f6; font-weight: bold;">${auction.winningBid.toLocaleString()} Horn of Dinorant</span>` :
                                    '<span style="color: #fff;">No bids</span>'
                                }
                            </div>
                        </div>
                    </div>
                `;
            });
            $('#auctionHistory').html(html);
        } else {
            $('#auctionHistory').html('<div class="text-center" style="color: #fff;">No past auctions</div>');
        }
    }, 'json').fail(function(xhr, status, error) {
        $('#auctionHistory').html('<div class="text-center text-danger">Failed to load history<br>Error: ' + error + '</div>');
    });
}

// Load auction data on page load
$(document).ready(function() {
    loadAuctionData();
    loadAuctionHistory();
    
    // Refresh auction data every 30 seconds
    setInterval(loadAuctionData, 30000);
});
</script>
