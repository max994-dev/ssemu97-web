<?php
require_once 'config.php';

echo "<h2>Генериране на правилни Auction Items от AllItems таблица</h2>";
echo "<style>
body { background: #0f172a; color: #fff; font-family: Arial; padding: 20px; }
.json-output { background: #1e293b; padding: 20px; border: 2px solid #22c55e; margin-top: 20px; }
textarea { width: 100%; height: 400px; background: #000; color: #22c55e; font-family: monospace; font-size: 12px; padding: 10px; border: 1px solid #22c55e; }
table { width: 100%; border-collapse: collapse; margin: 20px 0; }
th, td { padding: 10px; border: 1px solid #3b82f6; text-align: left; font-size: 12px; }
th { background: #1e293b; }
.success { color: #22c55e; }
.error { color: #ef4444; }
</style>";

// Define armor names to search
$armorNames = [
    'Bronze Helm', 'Bronze Armor', 'Bronze Gloves', 'Bronze Pants', 'Bronze Boots',
    'Leather Helm', 'Leather Armor', 'Leather Gloves', 'Leather Pants', 'Leather Boots',
    'Vine Helm', 'Vine Armor', 'Vine Gloves', 'Vine Pants', 'Vine Boots',
    'Pad Helm', 'Pad Armor', 'Pad Gloves', 'Pad Pants', 'Pad Boots',
    'Scale Helm', 'Scale Armor', 'Scale Gloves', 'Scale Pants', 'Scale Boots',
    'Bone Helm', 'Bone Armor', 'Bone Gloves', 'Bone Pants', 'Bone Boots',
    'Silk Helm', 'Silk Armor', 'Silk Gloves', 'Silk Pants', 'Silk Boots',
    'Skull Shield', 'Plate Shield', 'Elven Shield'
];

// Available option combinations
$optionCombinations = [
    ['opts' => ['Defense success rate +10%', 'Reflect Damage +5%'], 'value' => 6, 'short' => 'Def+10%/Ref+5%'],
    ['opts' => ['Defense success rate +10%', 'Damage Decrease +4%'], 'value' => 10, 'short' => 'Def+10%/DmgDec+4%'],
    ['opts' => ['Defense success rate +10%', 'Increase Max HP +4%'], 'value' => 34, 'short' => 'Def+10%/HP+4%'],
    ['opts' => ['Reflect Damage +5%', 'Damage Decrease +4%'], 'value' => 12, 'short' => 'Ref+5%/DmgDec+4%'],
    ['opts' => ['Reflect Damage +5%', 'Increase Max HP +4%'], 'value' => 36, 'short' => 'Ref+5%/HP+4%'],
    ['opts' => ['Damage Decrease +4%', 'Increase Max HP +4%'], 'value' => 40, 'short' => 'DmgDec+4%/HP+4%']
];

echo "<h3>Търсене в AllItems таблица...</h3>";
echo "<table>";
echo "<tr><th>Предмет</th><th>ID</th><th>Type</th><th>Опции</th><th>HEX Code</th></tr>";

$generatedItems = [];
$foundCount = 0;
$notFoundCount = 0;

foreach ($armorNames as $itemName) {
    $itemNameEscaped = addslashes($itemName);
    $query = mssql_query("SELECT TOP 1 id, type, name FROM AllItems WHERE name = '$itemNameEscaped'");
    
    if ($query && mssql_num_rows($query) > 0) {
        $item = mssql_fetch_array($query);
        $id = intval($item['id']);
        $type = intval($item['type']);
        $name = $item['name'];
        
        // Level +11 with Luck
        $level = 11;
        $secondByte = ($level * 8) + 4; // 92 (0x5C)
        
        // First byte calculation
        $firstByte = $id;
        $needsHighBit = false;
        if ($type >= 8) {
            $firstByte += ($type - 8) * 32;
            $needsHighBit = true;
        } else {
            $firstByte += $type * 32;
        }
        
        // Durability max
        $durability = 255;
        
        // GENERATE ALL 6 OPTION COMBINATIONS (not just 1 random)
        foreach ($optionCombinations as $combo) {
            // Random serial (LOWERCASE hex as MU Server expects)
            $serial = sprintf("%08x", rand(0x10000000, 0xFFFFFFFF));
            
            // Excellent byte
            $excellentByte = $combo['value'];
            if ($needsHighBit) {
                $excellentByte += 128;
            }
            
            // Build HEX (32 chars) - ALL LOWERCASE as MU Server expects
            $hexCode = sprintf("%02x", $firstByte) . 
                       sprintf("%02x", $secondByte) . 
                       sprintf("%02x", $durability) . 
                       $serial . 
                       sprintf("%02x", $excellentByte) . 
                       "00" . 
                       "00000000000000";
            
            // Add to array with SHORT option name
            $generatedItems[] = [
                'hex' => $hexCode,
                'name' => $name . " +11+L+" . $combo['short'],
                'description' => $name . " +11 with Luck and options: " . implode(", ", $combo['opts'])
            ];
            
            // Display in table
            echo "<tr>";
            echo "<td><strong>" . htmlspecialchars($name) . "</strong></td>";
            echo "<td>" . $id . "</td>";
            echo "<td>" . $type . "</td>";
            echo "<td style='font-size: 11px;'>" . $combo['short'] . "</td>";
            echo "<td style='font-family: monospace; font-size: 10px;'>" . $hexCode . "</td>";
            echo "</tr>";
            
            $foundCount++;
        }
    } else {
        echo "<tr style='background: rgba(239, 68, 68, 0.2);'>";
        echo "<td colspan='5' class='error'><strong>✗ Не е намерен:</strong> " . htmlspecialchars($itemName) . "</td>";
        echo "</tr>";
        $notFoundCount++;
    }
}

echo "</table>";

echo "<h3>";
echo "<span class='success'>✓ Намерени: $foundCount</span> | ";
if ($notFoundCount > 0) {
    echo "<span class='error'>✗ Не са намерени: $notFoundCount</span>";
}
echo "</h3>";

if ($foundCount > 0) {
    echo "<div class='json-output'>";
    echo "<h3 class='success'>✓ Генерирани $foundCount предмета от базата данни!</h3>";
    echo "<h4>Копирайте JSON-а и го поставете в:</h4>";
    echo "<p><strong style='color: #FFE566;'>private_html/data/auction-items.json</strong></p>";
    echo "<textarea id='jsonOutput' onclick='this.select()'>";
    echo json_encode($generatedItems, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    echo "</textarea>";
    echo "<button onclick='copyToClipboard()' style='padding: 10px 20px; background: #22c55e; color: #000; border: none; cursor: pointer; font-weight: bold; margin-top: 10px;'>КОПИРАЙ JSON</button>";
    echo "</div>";
}

echo "<script>
function copyToClipboard() {
    var textarea = document.getElementById('jsonOutput');
    textarea.select();
    document.execCommand('copy');
    alert('JSON копиран! Сега го поставете в auction-items.json');
}
</script>";
?>
