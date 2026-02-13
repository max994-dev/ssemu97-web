<?php
// Temporary debug script to check class values in database
require_once 'config.php';

echo "<h2>Item Class Values Debug</h2>";
echo "<p>This will show actual class values from your database to fix the tooltip logic.</p>";

// Get ALL items with their class values (no limit)
$query = mssql_query("
    SELECT 
        name, 
        type, 
        id, 
        [class] as classValue,
        CASE 
            WHEN [class] = 0 THEN '??? (Maybe all classes or DK/BK)'
            WHEN [class] = 1 THEN 'DW + SM (Bit 0)'
            WHEN [class] = 16 THEN 'DK + BK (Bit 4)'
            WHEN [class] = 32 THEN 'Elf + ME (Bit 5)'
            WHEN [class] = 49 THEN 'DW+SM + DK+BK + Elf+ME (Bits 0,4,5)'
            WHEN [class] = 64 THEN 'Magic Gladiator (Bit 6)'
            ELSE 'Multiple classes - see binary'
        END as guessedClass
    FROM AllItems 
    WHERE [class] IS NOT NULL 
    ORDER BY [class], type, id
");

echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
echo "<tr>
    <th>Item Name</th>
    <th>Type</th>
    <th>ID</th>
    <th>Class Value</th>
    <th>Binary</th>
    <th>Guessed Classes</th>
</tr>";

while ($item = mssql_fetch_assoc($query)) {
    $classValue = (int)$item['classValue'];
    $binary = decbin($classValue);
    $binary = str_pad($binary, 8, '0', STR_PAD_LEFT); // Pad to 8 bits
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($item['name']) . "</td>";
    echo "<td>" . $item['type'] . "</td>";
    echo "<td>" . $item['id'] . "</td>";
    echo "<td><strong>" . $classValue . "</strong></td>";
    echo "<td>" . $binary . "</td>";
    echo "<td>" . $item['guessedClass'] . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<hr>";
echo "<h3>Common Class Values Found:</h3>";
$distinctQuery = mssql_query("
    SELECT DISTINCT [class] as classValue, COUNT(*) as itemCount
    FROM AllItems 
    WHERE [class] IS NOT NULL
    GROUP BY [class]
    ORDER BY [class]
");

echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
echo "<tr><th>Class Value</th><th>Binary</th><th>Item Count</th><th>Bits Set</th></tr>";

while ($row = mssql_fetch_assoc($distinctQuery)) {
    $classValue = (int)$row['classValue'];
    $binary = str_pad(decbin($classValue), 8, '0', STR_PAD_LEFT);
    
    $bitsSet = [];
    if ($classValue & 1) $bitsSet[] = "Bit 0 (DW/SM)";
    if ($classValue & 2) $bitsSet[] = "Bit 1";
    if ($classValue & 4) $bitsSet[] = "Bit 2";
    if ($classValue & 8) $bitsSet[] = "Bit 3";
    if ($classValue & 16) $bitsSet[] = "Bit 4 (DK/BK)";
    if ($classValue & 32) $bitsSet[] = "Bit 5 (Elf/ME)";
    if ($classValue & 64) $bitsSet[] = "Bit 6 (MG)";
    if ($classValue & 128) $bitsSet[] = "Bit 7";
    
    echo "<tr>";
    echo "<td><strong>" . $classValue . "</strong></td>";
    echo "<td>" . $binary . "</td>";
    echo "<td>" . $row['itemCount'] . "</td>";
    echo "<td>" . (empty($bitsSet) ? "None" : implode(", ", $bitsSet)) . "</td>";
    echo "</tr>";
}

echo "</table>";
?>
