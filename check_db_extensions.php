<?php
/**
 * Database Extension Diagnostic Script
 * Run this file to check what SQL Server connection methods are available
 * Upload this to your Sovahost server and access it via browser
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>SQL Server Extension Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #007bff; }
        .available { color: #28a745; font-weight: bold; }
        .unavailable { color: #dc3545; font-weight: bold; }
        .info { background: #e7f3ff; padding: 10px; border-radius: 3px; margin: 10px 0; }
        ul { margin: 10px 0; padding-left: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>SQL Server PHP Extension Diagnostic</h1>
        
        <div class="section">
            <h2>Available Extensions</h2>
            
            <?php
            $extensions = [
                'sqlsrv' => 'SQL Server Driver (requires Microsoft ODBC Driver)',
                'pdo_sqlsrv' => 'PDO SQL Server Driver (requires Microsoft ODBC Driver)',
                'pdo_dblib' => 'PDO DBLIB/FreeTDS (works without Microsoft ODBC Driver)',
                'pdo_odbc' => 'PDO ODBC (generic ODBC support)',
                'pdo' => 'PDO Extension (base PDO support)'
            ];
            
            foreach ($extensions as $ext => $description) {
                $loaded = extension_loaded($ext);
                $class = $loaded ? 'available' : 'unavailable';
                $status = $loaded ? '✓ Available' : '✗ Not Available';
                echo "<p><span class='$class'>$status</span>: <strong>$ext</strong> - $description</p>";
            }
            ?>
        </div>
        
        <div class="section">
            <h2>Recommended Solution</h2>
            
            <?php
            if (extension_loaded('pdo_dblib')) {
                echo "<div class='info'>";
                echo "<h3>✓ Good News!</h3>";
                echo "<p><strong>PDO_DBLIB is available</strong> - This means you can use FreeTDS to connect to SQL Server without Microsoft ODBC Driver.</p>";
                echo "<p>Your hosting provider has FreeTDS installed. You can modify your code to use PDO_DBLIB instead.</p>";
                echo "</div>";
            } elseif (extension_loaded('pdo') && extension_loaded('pdo_odbc')) {
                echo "<div class='info'>";
                echo "<h3>Alternative Available</h3>";
                echo "<p><strong>PDO_ODBC is available</strong> - However, you'll still need an ODBC driver configured on the server.</p>";
                echo "<p>Contact Sovahost support to check if they have an ODBC driver for SQL Server configured.</p>";
                echo "</div>";
            } else {
                echo "<div class='info' style='background: #fff3cd;'>";
                echo "<h3>⚠ No Compatible Extensions Found</h3>";
                echo "<p>Your server doesn't have the necessary PHP extensions for SQL Server.</p>";
                echo "<p><strong>Next Steps:</strong></p>";
                echo "<ul>";
                echo "<li>Contact Sovahost support and request installation of <strong>PDO_DBLIB</strong> extension (FreeTDS)</li>";
                echo "<li>Ask if they can install the <strong>php-pdo-dblib</strong> package</li>";
                echo "<li>Alternatively, ask if they support SQL Server connections and what method they recommend</li>";
                echo "</ul>";
                echo "</div>";
            }
            ?>
        </div>
        
        <div class="section">
            <h2>PHP Information</h2>
            <p><strong>PHP Version:</strong> <?php echo PHP_VERSION; ?></p>
            <p><strong>Operating System:</strong> <?php echo PHP_OS; ?></p>
            <p><strong>Server API:</strong> <?php echo php_sapi_name(); ?></p>
        </div>
        
        <div class="section">
            <h2>All Loaded Extensions</h2>
            <p>Here are all PHP extensions currently loaded:</p>
            <ul>
                <?php
                $loaded = get_loaded_extensions();
                sort($loaded);
                foreach ($loaded as $ext) {
                    echo "<li>$ext</li>";
                }
                ?>
            </ul>
        </div>
    </div>
</body>
</html>
