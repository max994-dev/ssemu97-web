<?php
if (!class_exists('mssqlQuery')) {
    class mssqlQuery
    {
        private $data = [];
        private $rowsCount = 0;
        private $fieldsCount = null;

        public function __construct($resource)
        {
            if ($resource) {
                while ($data = sqlsrv_fetch_array($resource)) {
                    $this->addData($data);
                }

                sqlsrv_free_stmt($resource);
            }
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
                    foreach ($data as $key => $value) {
                        if (is_numeric($key)) {
                            $this->fieldsCount++;
                        }
                    }
                }
            }

            return $this->fieldsCount;
        }

        private function addData($data)
        {
            $this->rowsCount++;
            $this->data[] = $data;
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

            if ($resultType == SQLSRV_FETCH_NUMERIC) {
                foreach ($data as $key => $value) {
                    if (!is_numeric($key)) {
                        unset($data[$key]);
                    }
                }
            } else {
                if ($resultType == SQLSRV_FETCH_ASSOC) {
                    foreach ($data as $key => $value) {
                        if (is_numeric($key)) {
                            unset($data[$key]);
                        }
                    }
                }
            }

            return $data;
        }
    }
}


if (!function_exists('mssql_connect')) {
    function mssql_connect($servername, $username, $password, $newLink = false)
    {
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

if (!function_exists('mssql_pconnect')) {
    function mssql_pconnect($servername, $username, $password, $newLink = false)
    {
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

if (!function_exists('mssql_close')) {
    function mssql_close($linkIdentifier = null)
    {
        sqlsrv_close($GLOBALS['_sqlsrvConnection']);
        $GLOBALS['_sqlsrvConnection'] = null;
    }
}

if (!function_exists('mssql_select_db')) {
    function mssql_select_db($databaseName, $linkIdentifier = null)
    {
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

if (!function_exists('mssql_query')) {
    function mssql_query($query, $linkIdentifier = null, $batchSize = 0)
    {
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

        return new mssqlQuery($resource);
    }
}

if (!function_exists('mssql_fetch_array')) {
    function mssql_fetch_array($mssqlQuery, $resultType = SQLSRV_FETCH_BOTH)
    {
        if (!$mssqlQuery instanceof mssqlQuery) {
            return null;
        }

        switch ($resultType) {
            case 'MSSQL_BOTH' :
                $resultType = SQLSRV_FETCH_BOTH;
                break;
            case 'MSSQL_NUM':
                $resultType = SQLSRV_FETCH_NUMERIC;
                break;
            case 'MSSQL_ASSOC':
                $resultType = SQLSRV_FETCH_ASSOC;
                break;
        }

        return $mssqlQuery->shiftData($resultType);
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
        preg_match('/^\[Microsoft.*SQL.*Server\](.*)$/i', sqlsrv_errors(SQLSRV_ERR_ALL)[0]['message'], $matches);
        return $matches[1];
    }
}

if (!function_exists('mssql_result')) {
    function mssql_result($mssqlQuery, $row = 0, $field = 0)
    {
        if (!$mssqlQuery instanceof mssqlQuery) {
            return null;
        }

        return $mssqlQuery->getData()[$row][$field];
    }
}