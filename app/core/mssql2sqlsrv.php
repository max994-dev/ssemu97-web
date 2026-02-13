<?php
/**
 * SQL Server Database Connection Adapter
 * Supports multiple backends:
 * - Windows: sqlsrv extension (requires Microsoft ODBC Driver)
 * - Linux: PDO_DBLIB/FreeTDS (works without Microsoft ODBC Driver)
 */

// Define constants for compatibility
if (!defined('SQLSRV_FETCH_ASSOC')) {
    define('SQLSRV_FETCH_ASSOC', 2);
}
if (!defined('SQLSRV_FETCH_NUMERIC')) {
    define('SQLSRV_FETCH_NUMERIC', 1);
}
if (!defined('SQLSRV_FETCH_BOTH')) {
    define('SQLSRV_FETCH_BOTH', 3);
}

// Detect which backend to use
$GLOBALS['_dbBackend'] = null;
if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
    // Windows: Use sqlsrv if available
    if (extension_loaded('sqlsrv')) {
        $GLOBALS['_dbBackend'] = 'sqlsrv';
    }
} else {
    // Linux/Unix: Prefer PDO_DBLIB (FreeTDS) if available
    if (extension_loaded('pdo_dblib')) {
        $GLOBALS['_dbBackend'] = 'pdo_dblib';
    } elseif (extension_loaded('sqlsrv')) {
        // Fallback to sqlsrv if available (uncommon on Linux)
        $GLOBALS['_dbBackend'] = 'sqlsrv';
    }
}

// If no backend found, try sqlsrv as last resort
if ($GLOBALS['_dbBackend'] === null && extension_loaded('sqlsrv')) {
    $GLOBALS['_dbBackend'] = 'sqlsrv';
}

// Query result wrapper class for PDO_DBLIB
if (!class_exists('mssqlQuery')) {
    class mssqlQuery
    {
        private $data = [];
        private $rowsCount = 0;
        private $fieldsCount = null;
        private $backend;

        public function __construct($resource, $backend = 'sqlsrv')
        {
            $this->backend = $backend;
            
            if ($backend === 'pdo_dblib') {
                // PDO statement
                if ($resource && $resource instanceof PDOStatement) {
                    $this->data = $resource->fetchAll(PDO::FETCH_ASSOC);
                    $this->rowsCount = count($this->data);
                    if ($this->rowsCount > 0) {
                        $this->fieldsCount = count($this->data[0]);
                    }
                }
            } else {
                // sqlsrv resource
                if ($resource) {
                    while ($data = sqlsrv_fetch_array($resource, SQLSRV_FETCH_ASSOC)) {
                        $this->addData($data);
                    }
                    sqlsrv_free_stmt($resource);
                }
            }
        }

        private function addData($data)
        {
            $this->rowsCount++;
            $this->data[] = $data;
        }

        public function getRowsCount()
        {
            return $this->rowsCount;
        }

        public function getFieldsCount()
        {
            if ($this->fieldsCount === null) {
                $this->fieldsCount = 0;
                $data = reset($this->data);
                if ($data) {
                    $this->fieldsCount = count($data);
                }
            }
            return $this->fieldsCount;
        }

        public function getData()
        {
            return $this->data;
        }

        public function shiftData($resultType = SQLSRV_FETCH_BOTH)
        {
            $data = array_shift($this->data);
            if (!$data) {
                return false;
            }

            // Convert ASSOC to numeric if needed (for sqlsrv compatibility)
            if ($resultType == SQLSRV_FETCH_NUMERIC || $resultType == 'MSSQL_NUM') {
                return array_values($data);
            } elseif ($resultType == SQLSRV_FETCH_ASSOC || $resultType == 'MSSQL_ASSOC') {
                return $data;
            } else {
                // BOTH: return with both numeric and associative keys
                return array_merge(array_values($data), $data);
            }
        }
    }
}

// Connection functions
if (!function_exists('mssql_connect')) {
    function mssql_connect($servername, $username, $password, $newLink = false)
    {
        $backend = $GLOBALS['_dbBackend'];
        
        if ($backend === 'pdo_dblib') {
            // Use PDO_DBLIB (FreeTDS)
            if (empty($GLOBALS['_sqlsrvConnection'])) {
                try {
                    // Extract port from servername if present (e.g., "host,1433")
                    $host = $servername;
                    $port = 1433;
                    if (strpos($servername, ',') !== false) {
                        list($host, $port) = explode(',', $servername, 2);
                        $port = (int)trim($port);
                    }
                    
                    // Store connection info for database selection
                    $GLOBALS['_dbConnectionInfo'] = [
                        'host' => $host,
                        'port' => $port,
                        'username' => $username,
                        'password' => $password
                    ];
                    
                    // Connect to tempdb initially (database will be selected via mssql_select_db)
                    $dsn = "dblib:host=$host:$port;dbname=tempdb";
                    $GLOBALS['_sqlsrvConnection'] = new PDO($dsn, $username, $password, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_TIMEOUT => 30
                    ]);
                } catch (PDOException $e) {
                    echo "Connection Error: " . $e->getMessage() . "<br />";
                    return false;
                }
            }
            return $GLOBALS['_sqlsrvConnection'];
        } else {
            // Use sqlsrv (Windows/default)
            if (empty($GLOBALS['_sqlsrvConnection'])) {
                $connectionInfo = [
                    "CharacterSet" => "UTF-8",
                    "UID" => $username,
                    "PWD" => $password,
                    "ReturnDatesAsStrings" => true
                ];
                $GLOBALS['_sqlsrvConnection'] = sqlsrv_connect($servername, $connectionInfo);
                if ($GLOBALS['_sqlsrvConnection'] === false) {
                    foreach (sqlsrv_errors() as $error) {
                        echo "SQLSTATE: " . $error['SQLSTATE'] . "<br />";
                        echo "code: " . $error['code'] . "<br />";
                        echo "message: " . $error['message'] . "<br />";
                    }
                }
            }
            return $GLOBALS['_sqlsrvConnection'];
        }
    }
}

if (!function_exists('mssql_pconnect')) {
    function mssql_pconnect($servername, $username, $password, $newLink = false)
    {
        // PDO handles connection pooling, so pconnect is same as connect
        return mssql_connect($servername, $username, $password, $newLink);
    }
}

if (!function_exists('mssql_close')) {
    function mssql_close($linkIdentifier = null)
    {
        $backend = $GLOBALS['_dbBackend'];
        if ($backend === 'pdo_dblib') {
            $GLOBALS['_sqlsrvConnection'] = null;
        } else {
            if ($GLOBALS['_sqlsrvConnection']) {
                sqlsrv_close($GLOBALS['_sqlsrvConnection']);
            }
            $GLOBALS['_sqlsrvConnection'] = null;
        }
    }
}

if (!function_exists('mssql_select_db')) {
    function mssql_select_db($databaseName, $linkIdentifier = null)
    {
        $backend = $GLOBALS['_dbBackend'];
        if ($backend === 'pdo_dblib') {
            // For PDO_DBLIB, we need to reconnect with the database name in DSN
            if (!isset($GLOBALS['_dbConnectionInfo'])) {
                return false; // Connection not established yet
            }
            $info = $GLOBALS['_dbConnectionInfo'];
            try {
                $host = $info['host'];
                $port = $info['port'];
                $dsn = "dblib:host=$host:$port;dbname=" . $databaseName;
                $GLOBALS['_sqlsrvConnection'] = new PDO($dsn, $info['username'], $info['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 30
                ]);
                $GLOBALS['_dbConnectionInfo']['database'] = $databaseName;
                return true;
            } catch (PDOException $e) {
                echo "Database Selection Error: " . $e->getMessage() . "<br />";
                return false;
            }
        } else {
            // Use sqlsrv (Windows/default) - USE statement works
            $query = "USE " . $databaseName;
            $resource = sqlsrv_query($GLOBALS['_sqlsrvConnection'], $query);
            if ($resource === false) {
                if (($errors = sqlsrv_errors()) != null) {
                    foreach ($errors as $error) {
                        echo "SQLSTATE: " . $error['SQLSTATE'] . "<br />";
                        echo "code: " . $error['code'] . "<br />";
                        echo "message: " . $error['message'] . "<br />";
                    }
                }
            }
            return $resource;
        }
    }
}

if (!function_exists('mssql_query')) {
    function mssql_query($query, $linkIdentifier = null, $batchSize = 0)
    {
        $backend = $GLOBALS['_dbBackend'];
        
        if ($backend === 'pdo_dblib') {
            try {
                if (preg_match('/^\s*exec/i', $query)) {
                    $query = 'SET NOCOUNT ON;' . $query;
                }
                $stmt = $GLOBALS['_sqlsrvConnection']->prepare($query);
                $stmt->execute();
                return new mssqlQuery($stmt, 'pdo_dblib');
            } catch (PDOException $e) {
                echo "Query Error: " . $e->getMessage() . "<br />";
                echo "Query: " . htmlspecialchars($query) . "<br />";
                return new mssqlQuery(null, 'pdo_dblib');
            }
        } else {
            if (preg_match('/^\s*exec/i', $query)) {
                $query = 'SET NOCOUNT ON;' . $query;
            }
            $resource = sqlsrv_query($GLOBALS['_sqlsrvConnection'], $query);
            if ($resource === false) {
                if (($errors = sqlsrv_errors()) != null) {
                    foreach ($errors as $error) {
                        echo "SQLSTATE: " . $error['SQLSTATE'] . "<br />";
                        echo "code: " . $error['code'] . "<br />";
                        echo "message: " . $error['message'] . "<br />";
                    }
                }
            }
            return new mssqlQuery($resource, 'sqlsrv');
        }
    }
}

if (!function_exists('mssql_fetch_array')) {
    function mssql_fetch_array($mssqlQuery, $resultType = SQLSRV_FETCH_BOTH)
    {
        if (!$mssqlQuery instanceof mssqlQuery) {
            return null;
        }

        // Map constants for compatibility
        if (defined('MSSQL_BOTH') && $resultType === MSSQL_BOTH) {
            $resultType = SQLSRV_FETCH_BOTH;
        } elseif (defined('MSSQL_NUM') && $resultType === MSSQL_NUM) {
            $resultType = SQLSRV_FETCH_NUMERIC;
        } elseif (defined('MSSQL_ASSOC') && $resultType === MSSQL_ASSOC) {
            $resultType = SQLSRV_FETCH_ASSOC;
        }

        switch ($resultType) {
            case 'MSSQL_BOTH':
            case SQLSRV_FETCH_BOTH:
                return $mssqlQuery->shiftData(SQLSRV_FETCH_BOTH);
            case 'MSSQL_NUM':
            case SQLSRV_FETCH_NUMERIC:
                return $mssqlQuery->shiftData(SQLSRV_FETCH_NUMERIC);
            case 'MSSQL_ASSOC':
            case SQLSRV_FETCH_ASSOC:
            default:
                return $mssqlQuery->shiftData(SQLSRV_FETCH_ASSOC);
        }
    }
}

if (!function_exists('mssql_fetch_assoc')) {
    function mssql_fetch_assoc($mssqlQuery)
    {
        if (!$mssqlQuery instanceof mssqlQuery) {
            return null;
        }
        return $mssqlQuery->shiftData(SQLSRV_FETCH_ASSOC);
    }
}

if (!function_exists('mssql_fetch_row')) {
    function mssql_fetch_row($mssqlQuery)
    {
        if (!$mssqlQuery instanceof mssqlQuery) {
            return null;
        }
        return $mssqlQuery->shiftData(SQLSRV_FETCH_NUMERIC);
    }
}

if (!function_exists('mssql_num_rows')) {
    function mssql_num_rows($mssqlQuery)
    {
        if (!$mssqlQuery instanceof mssqlQuery) {
            return null;
        }
        return $mssqlQuery->getRowsCount();
    }
}

if (!function_exists('mssql_num_fields')) {
    function mssql_num_fields($mssqlQuery)
    {
        if (!$mssqlQuery instanceof mssqlQuery) {
            return null;
        }
        return $mssqlQuery->getFieldsCount();
    }
}

if (!function_exists('mssql_fetch_object')) {
    function mssql_fetch_object($mssqlQuery)
    {
        if (!$mssqlQuery instanceof mssqlQuery) {
            return null;
        }
        return (object)$mssqlQuery->shiftData(SQLSRV_FETCH_ASSOC);
    }
}

if (!function_exists('mssql_get_last_message')) {
    function mssql_get_last_message()
    {
        $backend = $GLOBALS['_dbBackend'];
        if ($backend === 'pdo_dblib') {
            // PDO doesn't have a direct equivalent, return empty
            return '';
        } else {
            $errors = sqlsrv_errors(SQLSRV_ERR_ALL);
            if ($errors && count($errors) > 0) {
                preg_match('/^\[Microsoft.*SQL.*Server\](.*)$/i', $errors[0]['message'], $matches);
                return isset($matches[1]) ? $matches[1] : $errors[0]['message'];
            }
            return '';
        }
    }
}

if (!function_exists('mssql_result')) {
    function mssql_result($mssqlQuery, $row = 0, $field = 0)
    {
        if (!$mssqlQuery instanceof mssqlQuery) {
            return null;
        }
        $data = $mssqlQuery->getData();
        if (isset($data[$row])) {
            if (is_numeric($field)) {
                $values = array_values($data[$row]);
                return isset($values[$field]) ? $values[$field] : null;
            } else {
                return isset($data[$row][$field]) ? $data[$row][$field] : null;
            }
        }
        return null;
    }
}
