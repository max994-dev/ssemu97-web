<?php
/**
 * Database Adapter Check
 * Detects available SQL Server connection methods
 */

function getAvailableDbAdapter()
{
    $adapters = [];
    
    // Check for sqlsrv extension (requires Microsoft ODBC Driver)
    if (extension_loaded('sqlsrv')) {
        $adapters[] = 'sqlsrv';
    }
    
    // Check for PDO_SQLSRV (also requires Microsoft ODBC Driver)
    if (extension_loaded('pdo_sqlsrv')) {
        $adapters[] = 'pdo_sqlsrv';
    }
    
    // Check for PDO_DBLIB (FreeTDS - common on Linux shared hosting)
    if (extension_loaded('pdo_dblib')) {
        $adapters[] = 'pdo_dblib';
    }
    
    // Check for PDO_ODBC (generic ODBC)
    if (extension_loaded('pdo_odbc')) {
        $adapters[] = 'pdo_odbc';
    }
    
    return $adapters;
}

function getPreferredDbAdapter()
{
    $adapters = getAvailableDbAdapter();
    
    // Priority order: sqlsrv > pdo_sqlsrv > pdo_dblib > pdo_odbc
    $priority = ['sqlsrv', 'pdo_sqlsrv', 'pdo_dblib', 'pdo_odbc'];
    
    foreach ($priority as $adapter) {
        if (in_array($adapter, $adapters)) {
            return $adapter;
        }
    }
    
    return null;
}
