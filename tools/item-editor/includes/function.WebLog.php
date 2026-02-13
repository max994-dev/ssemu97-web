<?php
function WebLog($account, $script, $action, $additional = null)
{
    mssql_query("INSERT INTO WebLogs (time,account,script,action,IP,additional) VALUES ('" . time() . "','" . secure($account) . "','" . secure($script) . "','" . secure($action) . "','" . $_SERVER['REMOTE_ADDR'] . "','" . secure($additional) . "')");
}
