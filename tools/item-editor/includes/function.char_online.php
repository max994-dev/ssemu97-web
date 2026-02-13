<?php

function char_online($charname)
{
    $account = mssql_fetch_row(mssql_query("select accountid from character where name='$charname'"));
    $connected = mssql_num_rows(mssql_query("SELECT * FROM MEMB_STAT WHERE memb___id='$account[0]' AND ConnectStat=1"));
    $accountchar = mssql_fetch_row(mssql_query("Select GameIDC From AccountCharacter where Id='$account[0]'"));

    if ($connected > 0 and strtoupper($accountchar[0]) == strtoupper($charname)) {
        return true;
    }

    return false;
}

?>