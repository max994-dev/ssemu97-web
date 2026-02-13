<?php
// Admin check
if (!logged() || admin_code() < 1) {
    echo '<div class="alert alert-danger">Access denied - Admin only</div>';
    return;
}

// Define file paths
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

// Helper functions first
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
    return json_decode(file_get_contents(AUCTION_ITEMS_FILE), true) ?: [];
}

function hasActiveAuction($auctions) {
    foreach ($auctions as $auction) {
        if ($auction['status'] === 'active') {
            return true;
        }
    }
    return false;
}

// Auto-finalize function (same as in auction.php)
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
                                
                                if ($refundResult) {
                                    WebLog('AuctionSystem', 'BidRefund', "Refunded $totalBid Horn of Dinorant to $bidderAccount (account: $bidderAccountID) - Lost auction");
                                }
                            }
                        }
                    } catch (Exception $e) {
                        WebLog('AuctionSystem', 'RefundError', "Failed to refund $bidderAccount: " . $e->getMessage());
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
                        
                        // Get warehouse items
                        $accountEscaped = addslashes($accountID);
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
                                        WebLog('AuctionSystem', 'AuctionDelivery', "Item delivered: {$auction['itemName']} to $winner (account: $accountID)");
                                    }
                                    break;
                                }
                            }
                        }
                    }
                } catch (Exception $e) {
                    WebLog('AuctionSystem', 'AuctionError', 'Delivery error: ' . $e->getMessage());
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
                'delivered' => $delivered
            ];
            
            $auctions[$key]['status'] = 'finalized';
            $auctions[$key]['delivered'] = $delivered;
            $auctions[$key]['refunded'] = $refunded;
            $updated = true;
        }
    }
    
    if (!hasActiveAuction($auctions)) {
        $auctionItems = getAuctionItems();
        
        if (empty($auctionItems)) {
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

// Auto-finalize on page load
autoFinalizeAuctions();

// Load data
$auctions = getAuctionData();
$bids = getBidsData();
$history = getHistoryData();

// Find active auction
$activeAuction = null;
foreach ($auctions as $auction) {
    if ($auction['status'] === 'active') {
        $activeAuction = $auction;
        break;
    }
}
?>

<style>
.card, .card-header, .card-body, .btn, .table, .alert, .badge, .modal-content, .modal-header, .modal-body, .modal-footer {
    border-radius: 0 !important;
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header bg-primary">
                    <h4 class="mb-0 text-white"><i class="fas fa-gavel me-2"></i> Auction Event Administration</h4>
                </div>
                <div class="card-body">
                    
                    <!-- Current Auction Status -->
                    <div class="card mb-3" style="margin-top: 20px;">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-hammer me-2"></i> Current Auction Status</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($activeAuction): ?>
                                <?php
                                $auctionBids = array_filter($bids, function($bid) use ($activeAuction) {
                                    return $bid['auctionId'] === $activeAuction['id'];
                                });
                                
                                // Get item image using itemInfo function
                                $itemImage = '';
                                if (function_exists('itemInfo') && !empty($activeAuction['itemHex'])) {
                                    $itemInfoData = itemInfo($activeAuction['itemHex']);
                                    if ($itemInfoData && isset($itemInfoData['item'])) {
                                        $itemImage = $itemInfoData['item'];
                                    }
                                }
                                ?>
                                <table class="table table-dark table-sm mb-0" style="font-size: 15px;">
                                    <tr>
                                        <td style="width: 140px; font-weight: 600; color: #94a3b8;">ID:</td>
                                        <td><?= htmlspecialchars($activeAuction['id']) ?></td>
                                    </tr>
                                    <tr>
                                        <td style="width: 140px; font-weight: 600; color: #94a3b8; vertical-align: top;">Item Name:</td>
                                        <td>
                                            <strong style="color: #FFE566; font-size: 1.1em;"><?= htmlspecialchars($activeAuction['itemName']) ?></strong>
                                        </td>
                                    </tr>
                                    <?php if ($itemImage): ?>
                                    <tr>
                                        <td style="width: 140px; font-weight: 600; color: #94a3b8; vertical-align: top;">Item Preview:</td>
                                        <td>
                                            <div style="margin-top: 5px; padding: 10px; background: rgba(0, 0, 0, 0.4); border: 1px solid rgba(59, 130, 246, 0.3); border-radius: 4px; display: inline-block;">
                                                <div style="transform: scale(1.5); transform-origin: center; display: inline-block; padding: 10px;">
                                                    <?= $itemImage ?>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td style="width: 140px; font-weight: 600; color: #94a3b8;">Start Time:</td>
                                        <td><?= $activeAuction['startTime'] ?></td>
                                    </tr>
                                    <tr>
                                        <td style="width: 140px; font-weight: 600; color: #94a3b8;">End Time:</td>
                                        <td><?= $activeAuction['endTime'] ?></td>
                                    </tr>
                                    <tr>
                                        <td style="width: 140px; font-weight: 600; color: #94a3b8;">Status:</td>
                                        <td><span class="badge bg-success"><?= ucfirst($activeAuction['status']) ?></span></td>
                                    </tr>
                                    <tr>
                                        <td style="width: 140px; font-weight: 600; color: #94a3b8;">Total Bids:</td>
                                        <td><strong style="color: #3b82f6;"><?= count($auctionBids) ?></strong></td>
                                    </tr>
                                </table>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i> No active auction found
                                </div>
                                <button type="button" class="btn btn-primary" onclick="startAuction()">
                                    <i class="fas fa-play me-2"></i> Start New Auction
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recent Bids -->
                    <div class="card mb-3">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i> Recent Bids (Last 20)</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $recentBids = array_slice(array_reverse($bids), 0, 20);
                            if (!empty($recentBids)):
                            ?>
                                <table class="table table-dark table-striped table-sm" style="font-size: 15px;">
                                    <thead>
                                        <tr>
                                            <th>Time</th>
                                            <th>Account</th>
                                            <th>Auction ID</th>
                                            <th>Bid Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentBids as $bid): ?>
                                        <tr>
                                            <td><?= $bid['bidTime'] ?></td>
                                            <td><strong><?= htmlspecialchars($bid['account']) ?></strong></td>
                                            <td><small><?= htmlspecialchars($bid['auctionId']) ?></small></td>
                                            <td><span class="text-primary"><strong><?= $bid['bidAmount'] ?> Horn of Dinorant</strong></span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <div class="text-center py-3" style="color: #fff;">No bids yet</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Auction History -->
                    <div class="card mb-3">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-history me-2"></i> Auction History (Last 10)</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $recentHistory = array_slice(array_reverse($history), 0, 10);
                            if (!empty($recentHistory)):
                            ?>
                                <table class="table table-dark table-striped table-sm" style="font-size: 15px;">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>Winner</th>
                                            <th>Winning Bid</th>
                                            <th>Total Bids</th>
                                            <th>Ended</th>
                                            <th>Delivered</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentHistory as $row): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($row['itemName']) ?></strong></td>
                                            <td><?= $row['winnerAccount'] ? htmlspecialchars($row['winnerAccount']) : '<em class="text-danger">No winner</em>' ?></td>
                                            <td><span class="text-primary"><strong><?= $row['winningBid'] ?> Horn of Dinorant</strong></span></td>
                                            <td><?= $row['totalBids'] ?></td>
                                            <td><?= date('Y-m-d H:i', strtotime($row['endTime'])) ?></td>
                                            <td>
                                                <?php if ($row['delivered']): ?>
                                                    <span class="badge bg-success">✓ Yes</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">✗ No</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <div class="text-center text-muted py-3">No auction history yet</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Admin Tools -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-tools me-2"></i> Admin Tools</h5>
                        </div>
                        <div class="card-body">
                            <div id="adminMessage"></div>
                            <button type="button" class="btn btn-success me-2" onclick="testBid()" <?= !$activeAuction ? 'disabled' : '' ?>>
                                <i class="fas fa-vial me-2"></i> Place Test Bid (5 Horn of Dinorant)
                            </button>
                            <button type="button" class="btn btn-warning me-2" onclick="endAuction()" <?= !$activeAuction ? 'disabled' : '' ?>>
                                <i class="fas fa-stop me-2"></i> End Current Auction
                            </button>
                            <a href="?page=events/auction" class="btn btn-info" target="_blank">
                                <i class="fas fa-external-link-alt me-2"></i> View Live Auction Page
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
function startAuction() {
    if (!confirm('Start a new auction now?')) return;
    
    $.post('ajax/auction-ajax.php', {
        action: 'startAuction'
    }, function(response) {
        if (response.success) {
            showMessage('success', response.message);
            setTimeout(() => location.reload(), 1500);
        } else {
            showMessage('danger', response.message);
        }
    }, 'json').fail(function() {
        showMessage('danger', 'Failed to start auction');
    });
}

function endAuction() {
    if (!$('#confirmModal').length) {
        $('body').append(`
            <div class="modal fade" id="confirmModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Confirm Action</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            End current auction now?
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-danger" id="confirmYes">End Auction</button>
                        </div>
                    </div>
                </div>
            </div>
        `);
    }
    
    const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
    modal.show();
    
    $('#confirmYes').off('click').on('click', function() {
        modal.hide();
        $.post('ajax/auction-ajax.php', {
            action: 'endAuction'
        }, function(response) {
            if (response.success) {
                showMessage('success', response.message);
                setTimeout(() => location.reload(), 1500);
            } else {
                showMessage('danger', response.message);
            }
        }, 'json').fail(function() {
            showMessage('danger', 'Failed to end auction');
        });
    });
}

function testBid() {
    $.post('ajax/auction-ajax.php', {
        action: 'testBid'
    }, function(response) {
        if (response.success) {
            showMessage('success', response.message);
            setTimeout(() => location.reload(), 1500);
        } else {
            showMessage('danger', response.message);
        }
    }, 'json').fail(function() {
        showMessage('danger', 'Failed to place test bid');
    });
}

function showMessage(type, message) {
    const html = `
        <div class="alert alert-${type} alert-dismissible fade show">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    $('#adminMessage').html(html);
}

// Initialize item tooltips on page load
$(document).ready(function() {
    if (typeof initVaultTooltips === 'function') {
        setTimeout(function() {
            initVaultTooltips();
        }, 500);
    }
});
</script>
