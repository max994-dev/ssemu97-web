<?php
date_default_timezone_set('Europe/Sofia');
session_start();
require(__DIR__ . "/../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Check login
if (!logged()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$acc = $_SESSION['username'];

// Get first character name for this account
$charQuery = mssql_query("SELECT TOP 1 Name FROM Character WHERE AccountID = '" . addslashes($acc) . "' ORDER BY cLevel DESC");
$charRow = mssql_fetch_array($charQuery);
$characterName = $charRow ? $charRow['Name'] : $acc;

// Define file paths
define('AUCTION_CURRENT_FILE', BASE_PATH . '/data/auction-current.json');
define('AUCTION_BIDS_FILE', BASE_PATH . '/data/auction-bids.json');
define('AUCTION_HISTORY_FILE', BASE_PATH . '/data/auction-history.json');
define('AUCTION_ITEMS_FILE', BASE_PATH . '/data/auction-items.json');

// Helper functions
function getAuctionData() {
    if (!file_exists(AUCTION_CURRENT_FILE)) {
        file_put_contents(AUCTION_CURRENT_FILE, '[]');
    }
    return json_decode(file_get_contents(AUCTION_CURRENT_FILE), true) ?: [];
}

function saveAuctionData($data) {
    file_put_contents(AUCTION_CURRENT_FILE, json_encode($data, JSON_PRETTY_PRINT));
}

function getBidsData() {
    if (!file_exists(AUCTION_BIDS_FILE)) {
        file_put_contents(AUCTION_BIDS_FILE, '[]');
    }
    return json_decode(file_get_contents(AUCTION_BIDS_FILE), true) ?: [];
}

function saveBidsData($data) {
    file_put_contents(AUCTION_BIDS_FILE, json_encode($data, JSON_PRETTY_PRINT));
}

function getHistoryData() {
    if (!file_exists(AUCTION_HISTORY_FILE)) {
        file_put_contents(AUCTION_HISTORY_FILE, '[]');
    }
    return json_decode(file_get_contents(AUCTION_HISTORY_FILE), true) ?: [];
}

function saveHistoryData($data) {
    file_put_contents(AUCTION_HISTORY_FILE, json_encode($data, JSON_PRETTY_PRINT));
}

function getAuctionItems() {
    if (!file_exists(AUCTION_ITEMS_FILE)) {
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

function hasActiveAuction($auctions) {
    foreach ($auctions as $auction) {
        if ($auction['status'] === 'active') {
            return true;
        }
    }
    return false;
}

// Auto-finalize function - processes ended auctions and delivers items
function autoFinalizeAuctions() {
    global $conn;
    
    $auctions = getAuctionData();
    $bids = getBidsData();
    $history = getHistoryData();
    
    $updated = false;
    
    foreach ($auctions as $key => $auction) {
        if ($auction['status'] === 'active' && strtotime($auction['endTime']) < time()) {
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
            
            // Refund all losing bidders (return their Horn of Dinorant)
            $refunded = isset($auction['refunded']) ? $auction['refunded'] : false;
            if (!$refunded && count($bidderTotals) > 0) {
                foreach ($bidderTotals as $bidderAccount => $totalBid) {
                    // Skip the winner - they keep their bid deducted
                    if ($bidderAccount === $winner) {
                        continue;
                    }
                    
                    // Return Horn of Dinorant to losing bidder
                    try {
                        // Get the actual account ID from character name
                        $bidderEscaped = addslashes($bidderAccount);
                        $accountQuery = "SELECT AccountID FROM Character WHERE Name = '$bidderEscaped'";
                        $accountStmt = mssql_query($accountQuery);
                        
                        if ($accountStmt && $accountRow = mssql_fetch_array($accountStmt)) {
                            $bidderAccountID = $accountRow['AccountID'];
                            
                            // Add Horn of Dinorant back to their WebBank
                            if (function_exists('bankAddItem')) {
                                $refundResult = bankAddItem($bidderAccountID, $totalBid, 'dinorant');
                                
                                if ($refundResult && function_exists('WebLog')) {
                                    WebLog('AuctionSystem', 'BidRefund', "Refunded $totalBid Horn of Dinorant to $bidderAccount (account: $bidderAccountID) - Lost auction");
                                }
                            }
                        }
                    } catch (Exception $e) {
                        if (function_exists('WebLog')) {
                            WebLog('AuctionSystem', 'RefundError', "Failed to refund $bidderAccount: " . $e->getMessage());
                        }
                    }
                }
                $refunded = true;
            }
            
            $delivered = isset($auction['delivered']) ? $auction['delivered'] : false;
            if ($winner && $winningBid > 0 && !$delivered) {
                try {
                    // Get account username from character name
                    $winnerEscaped = addslashes($winner);
                    $accountQuery = "SELECT AccountID FROM Character WHERE Name = '$winnerEscaped'";
                    $accountStmt = mssql_query($accountQuery);
                    
                    if ($accountStmt && $accountRow = mssql_fetch_array($accountStmt)) {
                        $accountID = $accountRow['AccountID'];
                        
                        // CRITICAL: Check if player is currently ONLINE (prevents warehouse overwrite)
                        // When player has vault open, server caches warehouse in RAM
                        // If we update DB while player online, server will overwrite our changes when vault closes
                        $accountEscaped = addslashes($accountID);
                        $onlineCheck = "SELECT ConnectStat FROM MEMB_STAT WHERE memb___id = '$accountEscaped'";
                        $onlineStmt = mssql_query($onlineCheck);
                        $isOnline = false;
                        
                        if ($onlineStmt && $onlineRow = mssql_fetch_array($onlineStmt)) {
                            // ConnectStat: 0 = offline, 1 = online
                            $isOnline = ($onlineRow['ConnectStat'] == 1);
                        }
                        
                        // If player is online, skip delivery and keep auction pending
                        if ($isOnline) {
                            if (function_exists('WebLog')) {
                                WebLog('AuctionSystem', 'AuctionPending', "Delivery delayed: Winner $winner (account: $accountID) is ONLINE. Waiting for logout...");
                            }
                            // Don't mark as delivered, will retry next time
                            continue; // Skip this auction, will try again on next check
                        }
                        
                        // Get warehouse items
                        $warehouseQuery = "SELECT Items FROM warehouse WHERE AccountID = '$accountEscaped'";
                        $warehouseStmt = mssql_query($warehouseQuery);
                        
                        // If warehouse doesn't exist, create it
                        if (!$warehouseStmt || mssql_num_rows($warehouseStmt) == 0) {
                            // Create empty warehouse with 120 slots (lowercase ff as MU Server expects)
                            $emptyWarehouse = str_repeat('ffffffffffffffffffffffffffffffff', 120);
                            $createQuery = "INSERT INTO warehouse (AccountID, Items, DbVersion) VALUES ('$accountEscaped', CONVERT(varbinary(max), 0x" . $emptyWarehouse . "), 1)";
                            mssql_query($createQuery);
                            
                            // Re-query to get the created warehouse
                            $warehouseStmt = mssql_query($warehouseQuery);
                        }
                        
                        if ($warehouseStmt && $warehouseRow = mssql_fetch_array($warehouseStmt)) {
                            // Add item to vault
                            $items = bin2hex($warehouseRow['Items']);
                            $itemsArray = str_split($items, 32);
                            
                            // Ensure itemHex is exactly 32 characters (use lowercase as MU Server expects)
                            $itemHex = strtolower($auction['itemHex']);
                            if (strlen($itemHex) != 32) {
                                // Pad with zeros if needed (shouldn't happen with our generated items)
                                $itemHex = str_pad(substr($itemHex, 0, 32), 32, '0', STR_PAD_RIGHT);
                            }
                            
                            for ($i = 0; $i < count($itemsArray); $i++) {
                                // Check if slot is empty (starts with ff - lowercase)
                                if (substr($itemsArray[$i], 0, 2) === 'ff') {
                                    $itemsArray[$i] = $itemHex;
                                    $newItems = implode('', $itemsArray);
                                    
                                    // Update warehouse with new items and increment DbVersion to force server reload
                                    $updateQuery = "UPDATE warehouse SET Items = CONVERT(varbinary(max), 0x" . $newItems . "), DbVersion = DbVersion + 1 WHERE AccountID = '$accountEscaped'";
                                    $updateStmt = mssql_query($updateQuery);
                                    
                                    if ($updateStmt) {
                                        $delivered = true;
                                        
                                        if (function_exists('WebLog')) {
                                            WebLog('AuctionSystem', 'AuctionDelivery', "Item delivered: {$auction['itemName']} to $winner (account: $accountID) - PLAYER MUST RELOG TO RECEIVE");
                                        }
                                    }
                                    break;
                                }
                            }
                        }
                    }
                } catch (Exception $e) {
                    if (function_exists('WebLog')) {
                        WebLog('AuctionSystem', 'AuctionError', 'Delivery error: ' . $e->getMessage());
                    }
                }
            }
            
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
                'delivered' => $delivered,
                'deliveryNote' => $delivered 
                    ? 'Item delivered to vault. LOGOUT and LOGIN to receive it!' 
                    : ($winner ? 'Delivery pending - winner is currently online. Please logout to receive item.' : 'No bids placed')
            ];
            
            $auctions[$key]['status'] = 'finalized';
            $auctions[$key]['delivered'] = $delivered;
            $auctions[$key]['refunded'] = $refunded;
            $updated = true;
        }
    }
    
    if ($updated) {
        saveAuctionData($auctions);
        saveHistoryData($history);
    }
}

$action = isset($_POST['action']) ? $_POST['action'] : '';

// Debug endpoint
if ($action === 'debug') {
    $debug = [
        'php_version' => phpversion(),
        'json_files_exist' => [
            'current' => file_exists(AUCTION_CURRENT_FILE),
            'bids' => file_exists(AUCTION_BIDS_FILE),
            'history' => file_exists(AUCTION_HISTORY_FILE)
        ],
        'json_files_writable' => [
            'current' => is_writable(AUCTION_CURRENT_FILE),
            'bids' => is_writable(AUCTION_BIDS_FILE),
            'history' => is_writable(AUCTION_HISTORY_FILE)
        ],
        'functions_exist' => [
            'getCredits' => function_exists('getCredits'),
            'reduceCredits' => function_exists('reduceCredits'),
            'WebLog' => function_exists('WebLog'),
            'mssql_query' => function_exists('mssql_query')
        ],
        'session_username' => $acc,
        'auctions_count' => count(getAuctionData()),
        'bids_count' => count(getBidsData()),
        'history_count' => count(getHistoryData())
    ];
    echo json_encode(['success' => true, 'debug' => $debug]);
    exit;
}

// Get auction data
if ($action === 'getAuctionData') {
    try {
        $auctions = getAuctionData();
        
        $activeAuction = null;
        foreach ($auctions as $auction) {
            if ($auction['status'] === 'active') {
                $activeAuction = $auction;
                break;
            }
        }
        
        if ($activeAuction) {
            $auctionId = $activeAuction['id'];
            
            $allBids = getBidsData();
            $auctionBids = array_filter($allBids, function($bid) use ($auctionId) {
                return $bid['auctionId'] === $auctionId;
            });
            
            $bidderTotals = [];
            foreach ($auctionBids as $bid) {
                if (!isset($bidderTotals[$bid['account']])) {
                    $bidderTotals[$bid['account']] = ['total' => 0, 'count' => 0];
                }
                $bidderTotals[$bid['account']]['total'] += $bid['bidAmount'];
                $bidderTotals[$bid['account']]['count']++;
            }
            
            uasort($bidderTotals, function($a, $b) {
                return $b['total'] - $a['total'];
            });
            
            $topBidders = [];
            $count = 0;
            foreach ($bidderTotals as $account => $data) {
                if ($count >= 5) break;
                $topBidders[] = [
                    'account' => $account,
                    'highestBid' => $data['total'],
                    'bidCount' => $data['count']
                ];
                $count++;
            }
            
            $userTotalBid = isset($bidderTotals[$characterName]) ? $bidderTotals[$characterName]['total'] : 0;
            
            $userCredits = 0;
            if (function_exists('bankGetItemCount')) {
                try {
                    $userCredits = bankGetItemCount($acc, 'dinorant');
                } catch (Exception $e) {
                    $userCredits = 0;
                }
            }
            
            $endTime = strtotime($activeAuction['endTime']);
            $now = time();
            $timeRemaining = max(0, $endTime - $now);
            
            // Get item image using itemInfo function
            $itemImage = '';
            if (function_exists('itemInfo') && !empty($activeAuction['itemHex'])) {
                $itemInfoData = itemInfo($activeAuction['itemHex']);
                if ($itemInfoData && isset($itemInfoData['item'])) {
                    $itemImage = $itemInfoData['item'];
                }
            }
            
            echo json_encode([
                'success' => true,
                'auction' => [
                    'id' => $activeAuction['id'],
                    'itemName' => $activeAuction['itemName'],
                    'endTime' => $activeAuction['endTime'],
                    'timeRemaining' => $timeRemaining,
                    'itemImage' => $itemImage
                ],
                'topBidders' => $topBidders,
                'userCredits' => $userCredits,
                'userTotalBid' => $userTotalBid
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No active auction. Admin must start one!'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    exit;
}

// Place bid
if ($action === 'placeBid') {
    try {
        $bidAmount = isset($_POST['bidAmount']) ? intval($_POST['bidAmount']) : 0;
        
        if ($bidAmount <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid bid amount']);
            exit;
        }
        
        $auctions = getAuctionData();
        $activeAuction = null;
        foreach ($auctions as $auction) {
            if ($auction['status'] === 'active') {
                $activeAuction = $auction;
                break;
            }
        }
        
        if (!$activeAuction) {
            echo json_encode(['success' => false, 'message' => 'No active auction']);
            exit;
        }
        
        if (strtotime($activeAuction['endTime']) < time()) {
            echo json_encode(['success' => false, 'message' => 'Auction has ended']);
            exit;
        }
        
        $userCredits = 0;
        if (function_exists('bankGetItemCount')) {
            try {
                $userCredits = bankGetItemCount($acc, 'dinorant');
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Horn of Dinorant system error']);
                exit;
            }
        }
        
        if ($userCredits < $bidAmount) {
            echo json_encode(['success' => false, 'message' => 'Not enough Horn of Dinorant']);
            exit;
        }
        
        $bids = getBidsData();
        $newBid = [
            'id' => uniqid(),
            'auctionId' => $activeAuction['id'],
            'account' => $characterName,
            'bidAmount' => $bidAmount,
            'bidTime' => date('Y-m-d H:i:s')
        ];
        $bids[] = $newBid;
        saveBidsData($bids);
        
        if (function_exists('bankReduceItem')) {
            try {
                bankReduceItem($acc, $bidAmount, 'dinorant');
            } catch (Exception $e) {
                // Continue
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Bid placed successfully!']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Get history
if ($action === 'getHistory') {
    try {
        $history = getHistoryData();
        $history = array_slice(array_reverse($history), 0, 10);
        
        echo json_encode([
            'success' => true,
            'history' => $history
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    exit;
}

// Admin action - Start new auction
if ($action === 'startAuction') {
    if (!admin_code() || admin_code() < 1) {
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }
    
    try {
        $auctions = getAuctionData();
        $newAuction = [
            'id' => uniqid('auction_'),
            'itemHex' => '00F90700F90700F90700F90700F90700',
            'itemName' => 'Kris +9+Luck+Skill',
            'startTime' => date('Y-m-d H:i:s'),
            'endTime' => date('Y-m-d H:i:s', strtotime('+7 days')),
            'status' => 'active',
            'createdBy' => $acc,
            'createdAt' => date('Y-m-d H:i:s')
        ];
        $auctions[] = $newAuction;
        saveAuctionData($auctions);
        
        echo json_encode(['success' => true, 'message' => 'Auction started successfully!']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Admin action - End current auction
if ($action === 'endAuction') {
    if (!admin_code() || admin_code() < 1) {
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }
    
    try {
        $auctions = getAuctionData();
        foreach ($auctions as $key => $auction) {
            if ($auction['status'] === 'active') {
                $auctions[$key]['endTime'] = date('Y-m-d H:i:s');
            }
        }
        saveAuctionData($auctions);
        
        // Process the auction immediately to deliver the item
        autoFinalizeAuctions();
        
        echo json_encode(['success' => true, 'message' => 'Auction ended and processed successfully!']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Admin action - Place test bid
if ($action === 'testBid') {
    if (!admin_code() || admin_code() < 1) {
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }
    
    try {
        $auctions = getAuctionData();
        $activeAuction = null;
        foreach ($auctions as $auction) {
            if ($auction['status'] === 'active') {
                $activeAuction = $auction;
                break;
            }
        }
        
        if (!$activeAuction) {
            echo json_encode(['success' => false, 'message' => 'No active auction']);
            exit;
        }
        
        $bids = getBidsData();
        $newBid = [
            'id' => uniqid(),
            'auctionId' => $activeAuction['id'],
            'account' => $acc,
            'bidAmount' => 5,
            'bidTime' => date('Y-m-d H:i:s')
        ];
        $bids[] = $newBid;
        saveBidsData($bids);
        
        if (function_exists('bankReduceItem')) {
            try {
                bankReduceItem($acc, 5, 'dinorant');
            } catch (Exception $e) {
                // Continue
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Test bid placed!']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action']);
