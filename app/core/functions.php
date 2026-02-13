<?php

include_once realpath(dirname(__FILE__) . "/../../config.php");

function secure($var)
{
    return str_replace(";", "", str_replace("'", "", stripslashes($var)));
}

function getMaxResets()
{
    global $blackmu;

    $siteConfigurations = mssql_fetch_assoc(mssql_query("select maxResets from SiteConfigurations"));

    if ($siteConfigurations['maxResets'] > 0) {
        return $siteConfigurations['maxResets'];
    }

    return $blackmu['reset_system']['max_resets'];
}

function online_before($account)
{
    $row = mssql_fetch_row(mssql_query("select disconnecttm from memb_stat where memb___id='$account'"));

    if (empty($row[0])) {
        $result = "N/A";
    } else {
        $dcTime = strtotime($row[0]);
        $time = time() - $dcTime;

        $minutes = floor($time / 60) % 60;
        $hours = floor($time / 3600) % 24;
        $days = floor($time / 86400);

        if ($minutes == 1) {
            $minutes .= " minute";
        } else {
            if ($minutes > 1) {
                $minutes .= " minutes";
            } else {
                $minutes = "";
            }
        }

        if ($hours == 1) {
            $hours .= " hour";
        } else {
            if ($hours > 1) {
                $hours .= " hours";
            } else {
                $hours = "";
            }
        }

        if ($days == 1) {
            $days .= " day";
        } else {
            if ($days > 1) {
                $days .= " days";
            } else {
                $days = "";
            }
        }

        $result = "$days $hours $minutes";
        if (strlen($result) <= 2) {
            $result = "less than minute";
        }
    }

    return $result;
}

function language()
{
    if (!session_id()) {
        session_start();
    }

    // Only send headers if they haven't been sent yet
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }

    if (!isset($_SESSION['lang'])) {
        if (!isset($_COOKIE['lang'])) {
            include_once dirname(__FILE__) . "/../services/GeoIP2.php";
            $GeoIP2 = new GeoIP2();

            if ($GeoIP2->getCountry($_SERVER['REMOTE_ADDR']) == 'Bulgaria') {
                setcookie("lang", "bg", time() + 31536000);
                $_SESSION['lang'] = 'bg';
            } else {
                setcookie("lang", "us", time() + 31536000);
                $_SESSION['lang'] = 'us';
            }
        } else {
            if ($_COOKIE['lang'] == 'bg') {
                $_SESSION['lang'] = 'bg';
            } else {
                if ($_COOKIE['lang'] == 'es') {
                    $_SESSION['lang'] = 'es';
                } else {
                    $_SESSION['lang'] = 'us';
                }
            }
        }
    }

    if ($_SESSION['lang'] == 'bg') {
        require realpath(dirname(__FILE__) . "/../../resources/lang/bulgarian.php");
    } else {
        if ($_SESSION['lang'] == 'es') {
            require realpath(dirname(__FILE__) . "/../../resources/lang/spanish.php");
        } else {
            require realpath(dirname(__FILE__) . "/../../resources/lang/english.php");
        }
    }
}


function decode_map($value)
{
    $map = array(
        0 => "Lorencia",
        1 => "Dungeon",
        2 => "Davias",
        3 => "Noria",
        4 => "Losttower",
        5 => "Exile",
        6 => "Arena",
        7 => "Atlans",
        8 => "Tarkan",
        10 => "Icarus",
        11 => "Blood Castle 1",
        12 => "Blood Castle 2",
        13 => "Blood Castle 3",
        14 => "Blood Castle 4",
        15 => "Blood Castle 5",
        16 => "Blood Castle 6",
        17 => "Blood Castle 7",
        18 => "Chaos Castle 1",
        19 => "Chaos Castle 2",
        20 => "Chaos Castle 3",
        21 => "Chaos Castle 4",
        22 => "Chaos Castle 5",
        23 => "Chaos Castle 6",
        24 => "Kalima",
        25 => "Kalima 2",
        26 => "Kalima 3",
        27 => "Kalima 4",
        28 => "Kalima 5",
        29 => "Kalima 6",
        36 => "Kalima 7",
        31 => "Land Of Trials",
        33 => "Aida",
        34 => "Crywolf",
        37 => "Kantru",
        45 => "Illusion Temple 1",
        46 => "Illusion Temple 2",
        47 => "Illusion Temple 3",
        48 => "Illusion Temple 4",
        49 => "Illusion Temple 5",
        50 => "Illusion Temple 6",
        41 => "Barracks Of Balgass",
        42 => "Refuge",
        40 => "Silent Map",
        51 => "Elbeland",
        57 => "LaCleon",
        80 => "Kalrutan",
        81 => "Kalrutan 2"
    );
    return isset($map[$value]) ? $map[$value] : "Unknown";
}

function decode_class($value)
{
    $class = array(
        0 => "Dark Wizard",
        1 => "Soul Master",
        2 => "Grand Master",
        3 => "Grand Master",
        16 => "Dark Knight",
        17 => "Blade Knight",
        18 => "Blade Master",
        19 => "Blade Master",
        32 => "Elf",
        33 => "Muse Elf",
        34 => "High Elf",
        35 => "High Elf",
        48 => "Magic Gladiator",
        50 => "Duel Master",
        64 => "Dark Lord",
        66 => "Lord Emperor",
        80 => "Summoner",
        81 => "Bloody Summoner",
        82 => "Dimension Master",
        83 => "Dimension Master"
    );
    return isset($class[$value]) ? $class[$value] : "Unknown";
}

function decode_pklevel($value)
{
    $pklevel = array(
        1 => "Hero Level 2",
        2 => "Hero Level 1",
        3 => "Commoner",
        4 => "1st Degree Murder",
        5 => "PKiller",
        6 => "Phonomania"
    );

    return isset($pklevel[$value]) ? $pklevel[$value] : "Unknown";
}

function decode_status($value)
{
    $status = array(
        0 => "Normal",
        1 => "Blocked",
        8 => "GM",
        32 => "GM"
    );

    return isset($status[$value]) ? $status[$value] : "Unknown";
}

function decodeQuest($character)
{
    $value = strtoupper(substr(bin2hex($character['Quest']), 0, 2));
    $quest = [
        'FF' => ['id' => 0, 'type' => 'noQuest'],
        'FD' => ['id' => 1, 'type' => '1stQuestInProgress'],
        'FE' => ['id' => 2, 'type' => '1stQuestCompleted'],
        'F6' => ['id' => 3, 'type' => '2ndQuestInProgress'],
        'FA' => ['id' => 4, 'type' => '2ndQuestCompleted'],
        'DA' => ['id' => 5, 'type' => 'ringOfHonorInProgress'],
        'EA' => ['id' => 6, 'type' => 'ringOfHonorCompleted'],
        '6A' => ['id' => 7, 'type' => 'darkStoneInProgress'],
        'AA' => ['id' => 8, 'type' => 'darkStoneCompleted']
    ];

    return isset($quest[$value]) ? $quest[$value] : $quest['FF'];
}

function char_online($charname)
{
    $account = mssql_fetch_row(mssql_query("select accountid from character where name='$charname'"));
    if ($account === false || $account === null || !isset($account[0])) {
        return 0;
    }
    $connected = mssql_num_rows(mssql_query("SELECT * FROM MEMB_STAT WHERE memb___id='$account[0]' AND ConnectStat=1"));
    $accountchar = mssql_fetch_row(mssql_query("Select GameIDC From AccountCharacter where Id='$account[0]'"));
    if ($connected > 0 && $accountchar !== false && $accountchar !== null && isset($accountchar[0]) && strtoupper($accountchar[0]) == strtoupper($charname)) {
        return 1;
    } else {
        return 0;
    }
}

function acc_online($account)
{
    if (mssql_num_rows(mssql_query("SELECT * FROM MEMB_STAT WHERE memb___id='$account' AND ConnectStat=1")) > 0) {
        return 1;
    } else {
        return 0;
    }
}

function statistics()
{
    global $blackmu;

    $accounts = mssql_fetch_row(mssql_query("SELECT count(*) FROM MEMB_INFO"));
    $accounts = $accounts[0];
    $online = mssql_fetch_row(mssql_query("SELECT count(*) FROM MEMB_STAT WHERE ConnectStat='1'"));
    $online = $online[0] * $blackmu['fakeonline'];
    $characters = mssql_fetch_row(mssql_query("SELECT count(*) FROM Character"));
    $characters = $characters[0];
    $guilds = mssql_fetch_row(mssql_query("SELECT count(*) FROM Guild"));
    $guilds = $guilds[0];

    $gms_online = 0;
    $gm = mssql_query("SELECT name FROM Character WHERE CtlCode = '" . $blackmu['admin_ctlcode'] . "' AND HIDDEN < 1");
    $gms = mssql_num_rows($gm);

    for ($i = 0; $i < $gms; ++$i) {
        $gmon = mssql_fetch_row($gm);
        if (char_online($gmon[0])) {
            $gms_online = ++$gms_online;
        }
    }

    $status_done = "<span class='status_offline'>Offline</span>";

    if ($online > 0) {
        $status_done = "<span class='status_online'>Online</span>";
    }

    // if ($check=@fsockopen($blackmu['ip'],$blackmu['gsport'],$ERROR_NO,$ERROR_STR,(float)0.5)) 
    // 	{ 
    // 	fclose($check); 
    // 	$status_done = "<span class='status_online'>Online</span>"; 
    // 	}
    // else 
    // 	{ 
    // 	$status_done = "<span class='status_offline'>Offline</span>"; 
    // 	} 


    echo "<table width='232' class='table table-dark' border='0'>
            <tr class='alt1'><td>" . text_server_name . "</td><td> $blackmu[name]</td></tr>
            <tr class='alt1'><td>" . text_server_version . "</td><td> $blackmu[version]</td></tr>
            <tr class='alt1'><td>" . text_server_experience . "</td><td> $blackmu[experience]</td></tr>
            <tr class='alt1'><td>" . text_items_drop . "</td><td> $blackmu[drops]</td></tr>
            <tr class='alt1'><td>" . text_server_status . "</td><td> $status_done</td></tr>
            <tr class='alt1'><td>" . text_total_accounts . "</td><td> $accounts</td></tr>
            <tr class='alt1'><td>" . text_total_characters . "</td><td> $characters</td></tr>
            <tr class='alt1'><td>" . text_total_guilds . "</td><td> $guilds</td></tr>
            <tr class='alt1'><td>" . text_total_online . "</td><td> <font color='#96E100'>$online</font></td></tr>
            <tr class='alt1'><td>" . text_total_admins . "</td><td> <font color='#96E100'>$gms_online</font>/<font color='#9d0a0e'>$gms</font></td></tr>
            <tr class='alt1'><td>" . text_maxres . "</td><td>" . getMaxResets() . "</td></tr>
         </table>";
}

function statistics_cards()
{
    global $blackmu;
    
    $cacheKey = 'statistics_cards';
    $cached = cache_get($cacheKey, 60);
    if ($cached !== false) {
        return $cached;
    }

    $accounts = mssql_fetch_row(mssql_query("SELECT count(*) FROM MEMB_INFO"));
    $accounts = $accounts[0];
    $online = mssql_fetch_row(mssql_query("SELECT count(*) FROM MEMB_STAT WHERE ConnectStat='1'"));
    $online = $online[0] * $blackmu['fakeonline'];
    $characters = mssql_fetch_row(mssql_query("SELECT count(*) FROM Character"));
    $characters = $characters[0];
    $guilds = mssql_fetch_row(mssql_query("SELECT count(*) FROM Guild"));
    $guilds = $guilds[0];

    // Get total resets
    $resets = mssql_fetch_row(mssql_query("SELECT SUM(Resets) FROM Character"));
    $totalResets = $resets[0] ? number_format($resets[0]) : '0';

    // Get total event points
    $eventPoints = mssql_fetch_row(mssql_query("SELECT SUM(eventPoints) FROM Character WHERE eventPoints > 0"));
    $totalEventPoints = $eventPoints[0] ? number_format($eventPoints[0]) : '0';

    // Get online admins
    $gms_online = 0;
    $gm = mssql_query("SELECT name FROM Character WHERE CtlCode = '" . $blackmu['admin_ctlcode'] . "' AND HIDDEN < 1");
    $gms = mssql_num_rows($gm);
    for ($i = 0; $i < $gms; ++$i) {
        $gmon = mssql_fetch_row($gm);
        if (char_online($gmon[0])) {
            $gms_online = ++$gms_online;
        }
    }

    $maxResets = getMaxResets();

    // Format numbers
    $accountsFormatted = number_format($accounts);
    $charactersFormatted = number_format($characters);
    $guildsFormatted = number_format($guilds);
    $onlineFormatted = number_format($online);

    // Calculate server uptime (based on oldest character creation date)
    // Format: "online since X days" or "online since X hours"
    $serverUptime = 'N/A';
    $oldestCharQuery = mssql_query("SELECT MIN(MDate) as oldestDate FROM Character WHERE MDate IS NOT NULL AND MDate > 0");
    if ($oldestCharQuery && mssql_num_rows($oldestCharQuery) > 0) {
        $oldestCharRow = mssql_fetch_assoc($oldestCharQuery);
        if ($oldestCharRow && $oldestCharRow['oldestDate']) {
            $serverStartTime = strtotime($oldestCharRow['oldestDate']);
            $currentTime = time();
            $uptimeSeconds = $currentTime - $serverStartTime;
            
            if ($uptimeSeconds > 0) {
                $days = floor($uptimeSeconds / 86400);
                $hours = floor(($uptimeSeconds % 86400) / 3600);
                
                if ($days > 0) {
                    $serverUptime = '' . $days . ($days == 1 ? ' day' : ' days');
                } elseif ($hours > 0) {
                    $serverUptime = '' . $hours . ($hours == 1 ? ' hour' : ' hours');
                } else {
                    $minutes = floor($uptimeSeconds / 60);
                    $serverUptime = '' . $minutes . ($minutes == 1 ? ' minute' : ' minutes');
                }
            }
        }
    }

    $result = array(
        'accountsFormatted' => $accountsFormatted,
        'charactersFormatted' => $charactersFormatted,
        'guildsFormatted' => $guildsFormatted,
        'onlineFormatted' => $onlineFormatted,
        'totalResets' => $totalResets,
        'totalEventPoints' => $totalEventPoints,
        'gms_online' => $gms_online,
        'gms' => $gms,
        'maxResets' => $maxResets,
        'serverUptime' => $serverUptime,
    );
    
    cache_set($cacheKey, $result, 60);
    return $result;
}

function logged()
{
    global $blackmu;

    if (!session_id()) {
        session_start();
    }

    $query = mssql_query("select memb___id,memb__pwd from memb_info where memb___id='$_SESSION[username]' and memb__pwd='$_SESSION[password]'");

    if (mssql_num_rows($query) < 1) {
        unset($_SESSION["username"]);
        unset($_SESSION["password"]);
        unset($_SESSION["userId"]);
        unset($_SESSION["admin_code"]);
        return false;
    } else {
        return true;
    }
}

function getAccountsByFbId($fbId)
{
    $accounts = [];
    $query = mssql_query("select memb___id, memb_guid from memb_info where fbId='" . secure($fbId) . "'");
    while ($result = mssql_fetch_array($query)) {
        $accounts[] = [
            'username' => $result['memb___id'],
            'userId' => $result['memb_guid']
        ];
    }

    return $accounts;
}

function is_admin()
{
    global $blackmu;

    if (logged() && mssql_num_rows(mssql_query("SELECT name FROM character WHERE accountid='" . secure($_SESSION["username"]) . "' AND ctlcode >=8")) > 0) {
        return true;
    } else {
        return false;
    }
}

function admin_code()
{
    if (!session_id()) {
        session_start();
    }

    if (!is_admin()) {
        return 0;
    }

    $admincode = mssql_fetch_row(mssql_query("SELECT TOP 1 admincode FROM character WHERE accountid='" . secure($_SESSION["username"]) . "' AND CtlCode >=8 ORDER BY adminlevel DESC"));

    if (isset($_SESSION["admin_code"]) && strlen($_SESSION["admin_code"]) == 10 && $admincode !== false && $admincode !== null && isset($admincode[0]) && $_SESSION["admin_code"] == $admincode[0]) {
        $adminlevel = mssql_fetch_row(mssql_query("SELECT TOP 1 adminlevel FROM character WHERE accountid='" . secure($_SESSION["username"]) . "' ORDER BY adminlevel DESC"));
        if ($adminlevel !== false && $adminlevel !== null && isset($adminlevel[0])) {
            return (int)$adminlevel[0];
        }
    }

    unset($_SESSION["admin_code"]);
    return false;
}

function isDupedRena($code)
{
    $serial = substr($code, 6, 8);
    if (mssql_num_rows(mssql_query("select serial from ImportedRena where serial='$serial'")) > 0 || $serial == "00000000") {
        return true;
    }
    return false;
}

function dupedRenaCount($char)
{
    $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Inventory] FROM [Character] WHERE [Name]='" . $char . "'"))[0]));

    $br = 0;
    // Inventory: 1728 bytes / 16 bytes = 108 slots * 32 hex per slot
    for ($i = 0; $i < 108; $i++) {
        if (substr($items, $i * 32, 4) == "D500" && isDupedRena(substr($items, $i * 32, 32))) {
            $br++;
            $items = substr_replace($items, "FFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF", $i * 32, 32); // 32 hex chars per slot
        }
    }
    $new_warehouse = mssql_query("update [Character] set [Inventory]=0x$items, DbVersion=DbVersion+1 where [Name]='$char'");
    return $br;
}

function rena($char, $del = false)
{
    $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Inventory] FROM [Character] WHERE [Name]='" . $char . "'"))[0]));

    $br = 0;
    // Inventory: 108 slots * 32 hex per slot
    for ($i = 0; $i < 108; $i++) {
        // if(substr($items,$i*32,4) == "D500" && (!isDupedRena(substr($items,$i*32,32)) || !$del)){
        if (substr($items, $i * 32, 4) == "D500") {
            $br++;
            if ($del) {
                // mssql_query("insert into ImportedRena (serial) values ('".(substr($items,$i*32+6,8))."')");
                $items = substr_replace($items, "FFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF", $i * 32, 32); // 32 hex chars per slot
            }
        }
    }

    if ($del) {
        $new_warehouse = mssql_query("update [Character] set [Inventory]=0x$items, DbVersion=DbVersion+1 where [Name]='$char'");
    }

    return $br;
}

function isDupedStone($code)
{
    $serial = substr($code, 6, 8);
    if (mssql_num_rows(mssql_query("select serial from ImportedStone where serial='$serial'")) > 0 || $serial == "00000000") {
        return true;
    }
    return false;
}

function dupedStoneCount($char)
{
    $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Inventory] FROM [Character] WHERE [Name]='" . $char . "'"))[0]));

    $br = 0;
    // Inventory: 54 slots
    for ($i = 0; $i < 54; $i++) {
        if (substr($items, $i * 64, 4) == "D508" && isDupedStone(substr($items, $i * 64, 64))) {
            $br++;
            $items = substr_replace($items, "FFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF", $i * 64, 64);
        }
    }
    $new_warehouse = mssql_query("update [Character] set [Inventory]=0x$items, DbVersion=DbVersion+1 where [Name]='$char'");
    return $br;
}

function stones($char, $del = false)
{
    $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Inventory] FROM [Character] WHERE [Name]='" . $char . "'"))[0]));

    $br = 0;
    // Inventory: 108 slots * 32 hex per slot
    for ($i = 0; $i < 108; $i++) {
        // if(substr($items,$i*32,4)=="D508" && (!isDupedStone(substr($items,$i*32,32)) || !$del)){
        if (substr($items, $i * 32, 4) == "D508") {
            $br++;
            if ($del) {
                // mssql_query("insert into ImportedStone (serial) values ('".(substr($items,$i*32+6,8))."')");
                $items = substr_replace($items, "FFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF", $i * 32, 32); // 32 hex chars per slot
            }
        }
    }

    if ($del) {
        $new_warehouse = mssql_query("update [Character] set [Inventory]=0x$items, DbVersion=DbVersion+1 where [Name]='$char'");
    }

    return $br;
}

function check_item($account, $itemhex)
{
    $check = substr($itemhex, 6, 8);

    $br = 0;

    $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Items] FROM [warehouse] WHERE [AccountID]='" . $account . "'"))[0]));

    // Warehouse: 120 slots * 32 hex per slot
    for ($i = 1; $i <= 120; $i++) {
        $code = substr($items, ($i - 1) * 32, 32); // 32 hex chars per slot
        if (substr($code, 0, 2) != "FF") {
            $ItemSerial = substr($code, 6, 8);
            if ($ItemSerial == $check) {
                $br++;
            }
        }
    }

    $query = mssql_query("select name from character where accountid='$account'");

    while ($row = mssql_fetch_row($query)) {
        $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Inventory] FROM [Character] WHERE [Name]='" . $row[0] . "'"))[0]));

        // Inventory: 108 slots * 32 hex per slot
        for ($i = 1; $i <= 108; $i++) {
            $code = substr($items, ($i - 1) * 32, 32); // 32 hex chars per slot
            if (substr($code, 0, 2) != "FF") {
                $ItemSerial = substr($code, 6, 8);
                if ($ItemSerial == $check) {
                    $br++;
                }
            }
        }
    }

    return $br;
}

function check_item_all($itemhex)
{
    $br = 0;
    $query = mssql_query("SELECT memb___id FROM memb_info");
    while ($row = mssql_fetch_row($query)) {
        $br += check_item($row[0], "$itemhex");
    }
    return $br;
}


function check_item_account($account)
{
    ini_set('memory_limit', '128M');
    set_time_limit(0);
    $query = mssql_query("select memb___id from memb_info where memb___id!='$account'");
    while ($row = mssql_fetch_row($query)) {

        $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Items] FROM [warehouse] WHERE [AccountID]='" . $row[0] . "'"))[0]));

        if ($items) {
            // Warehouse: 120 slots * 32 hex per slot
            for ($i = 1; $i <= 120; $i++) {
                $code = substr($items, ($i - 1) * 32, 32); // 32 hex chars per slot
                if (substr($code, 0, 2) != "FF") {
                    $ItemSerial = substr($code, 6, 8);
                    if ($ItemSerial == "00000000") {
                        continue;
                    }
                    $items_array["$ItemSerial"] = array("account" => "$row[0]", "itemhex" => "$code", "where" => "0");
                }
            }
        }

        $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Items] FROM [ExtWareHouse] WHERE [AccountID]='" . $row[0] . "'"))[0]));

        if ($items) {
            // Warehouse: 60 slots
            for ($i = 1; $i <= 60; $i++) {
                $code = substr($items, ($i - 1) * 64, 64);
                if (substr($code, 0, 2) != "FF") {
                    $ItemSerial = substr($code, 6, 8);
                    if ($ItemSerial == "00000000") {
                        continue;
                    }
                    $items_array["$ItemSerial"] = array("account" => "$row[0]", "itemhex" => "$code", "where" => "1");
                }
            }
        }

        $query2 = mssql_query("select name from character where accountid='$row[0]'");

        while ($row2 = mssql_fetch_row($query2)) {
            $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Inventory] FROM [Character] WHERE [Name]='" . $row2[0] . "'"))[0]));

            if ($items) {
                // Inventory: 86 slots total
                for ($i = 1; $i <= 86; $i++) {
                    $code = substr($items, ($i - 1) * 64, 64);
                    if (substr($code, 0, 2) != "FF") {
                        $ItemSerial = substr($code, 6, 8);
                        if ($ItemSerial == "00000000") {
                            continue;
                        }
                        $items_array["$ItemSerial"] = array(
                            "account" => "$row[0]",
                            "itemhex" => "$code",
                            "where" => "$row2[0]"
                        );
                    }
                }
            }
        }
    }

    $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Items] FROM [warehouse] WHERE [AccountID]='" . $account . "'"))[0]));

    if ($items) {
        for ($i = 1; $i <= 96; $i++) {
            $code = substr($items, ($i - 1) * 64, 64);
            if (substr($code, 0, 2) != "FF") {
                $ItemSerial = substr($code, 6, 8);
                if ($ItemSerial == "00000000") {
                    continue;
                }
                if (isset($items_array["$ItemSerial"])) {
                    $duped_items[] = array("itemhex" => "$code", "where" => "0");
                } else {
                    $items_array["$ItemSerial"] = array("account" => "$account", "itemhex" => "$code", "where" => "0");
                }
            }
        }
    }

    $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Items] FROM [ExtWareHouse] WHERE [AccountID]='" . $account . "'"))[0]));

    if ($items) {
        for ($i = 1; $i <= 96; $i++) {
            $code = substr($items, ($i - 1) * 64, 64);
            if (substr($code, 0, 2) != "FF") {
                $ItemSerial = substr($code, 6, 8);
                if ($ItemSerial == "00000000") {
                    continue;
                }
                if (isset($items_array["$ItemSerial"])) {
                    $duped_items[] = array("itemhex" => "$code", "where" => "1");
                } else {
                    $items_array["$ItemSerial"] = array("account" => "$account", "itemhex" => "$code", "where" => "1");
                }
            }
        }
    }

    $query = mssql_query("select name from character where accountid='$account'");

    while ($row = mssql_fetch_row($query)) {
        $items = strtoupper(bin2hex(mssql_fetch_row(mssql_query("SELECT [Inventory] FROM [Character] WHERE [Name]='" . $row[0] . "'"))[0]));

        if ($items) {
            for ($i = 1; $i <= 76; $i++) {
                $code = substr($items, ($i - 1) * 64, 64);
                if (substr($code, 0, 2) != "FF") {
                    $ItemSerial = substr($code, 6, 8);
                    if ($ItemSerial == "00000000") {
                        continue;
                    }
                    if (isset($items_array["$ItemSerial"])) {
                        $duped_items[] = array("itemhex" => "$code", "where" => "$row[0]");
                    } else {
                        $items_array["$ItemSerial"] = array(
                            "account" => "$account",
                            "itemhex" => "$code",
                            "where" => "$row[0]"
                        );
                    }
                }
            }
        }
    }

    return $duped_items;
}

function WebLog($account, $script, $action, $additional = null)
{
    mssql_query("INSERT INTO WebLogs (time,account,script,action,IP,additional) VALUES ('" . time() . "','" . secure($account) . "','" . secure($script) . "','" . secure($action) . "','" . $_SERVER['REMOTE_ADDR'] . "','" . secure($additional) . "')");
}

function array_sort($array, $on, $order = 'asc')
{
    $new_array = array();
    $sortable_array = array();

    if (count($array) > 0) {
        foreach ($array as $k => $v) {
            if (is_array($v)) {
                foreach ($v as $k2 => $v2) {
                    if ($k2 == $on) {
                        $sortable_array[$k] = $v2;
                    }
                }
            } else {
                $sortable_array[$k] = $v;
            }
        }

        switch (strtolower(trim($order))) {
            case 'asc':
                asort($sortable_array);
                break;
            case 'desc':
                arsort($sortable_array);
                break;
        }

        foreach ($sortable_array as $k => $v) {
            $new_array[$k] = $array[$k];
        }
    }

    return $new_array;
}

function isGM($acc)
{
    return mssql_num_rows(mssql_query("select Name from character where accountid='$acc' and (ctlcode='32' or ctlcode='8')")) > 0 ? true : false;
}

function canUseWebshop($acc)
{
    $acc = secure($acc);
    $sms = mssql_fetch_row(mssql_query("SELECT sms FROM MEMB_SMS WHERE memb___id='" . $acc . "'"));
    $smsValue = ($sms !== false && $sms !== null && isset($sms[0])) ? (int)$sms[0] : 0;
    $isExc = mssql_num_rows(mssql_query("SELECT memb___id FROM memb_info WHERE memb___id='" . $acc . "' AND exception='1'"));
    $hasGR = mssql_num_rows(mssql_query("SELECT name FROM character WHERE accountId='" . $acc . "' AND GrandResets > 0"));

    return ($smsValue > 0 || isGM($acc) || $isExc || $hasGR);
}

function canUseMarket($acc)
{
    global $blackmu;

    $acc = secure($acc);
    $hasResets = mssql_num_rows(mssql_query("SELECT name FROM character WHERE accountId='" . $acc . "' AND resets >= " . $blackmu['market']['requiredResets']));

    return $hasResets > 0;
}

function getCredits($acc)
{
    $acc = secure($acc);
    // $credits = mssql_fetch_row(mssql_query("exec xcredits '$acc','0'"));
    $credits = mssql_fetch_row(mssql_query("select credits from memb_credits where memb___id='$acc'"));
    
    return (int)($credits[0] ?? 11);
}

function setCredits($acc, $credits)
{
    mssql_query("UPDATE memb_credits SET credits = " . intval($credits) . " WHERE memb___id = '" . secure($acc) . "'");
}

function addCredits($acc, $credits)
{
    setCredits($acc, getCredits($acc) + abs($credits));
}

function reduceCredits($acc, $credits)
{
    setCredits($acc, getCredits($acc) - abs($credits));
}

function updateCredits($acc, $newCredits)
{
    $newCredits = intval($newCredits);
    $creditsDifference = $newCredits - getCredits($acc);

    if ($creditsDifference > 0) {
        addCredits($acc, $creditsDifference);
        WebLog(
            $_SESSION["username"],
            "ManageCredits",
            "Added " . number_format($creditsDifference) . " credits to account " . $acc . ". New credits balance is " . number_format($newCredits) . "."
        );
    } else {
        if ($creditsDifference < 0) {
            reduceCredits($acc, $creditsDifference);
            WebLog(
                $_SESSION["username"],
                "ManageCredits",
                "Removed " . number_format(abs($creditsDifference)) . " credits from account " . $acc . ". New credits balance is " . number_format($newCredits) . "."
            );
        }
    }
}

function getRena($acc)
{
    $acc = secure($acc);
    $array = mssql_fetch_array(mssql_query("select rena from memb_info where memb___id='$acc'"));

    if ($array === false || $array === null || !isset($array['rena'])) {
        return 0;
    }
    
    return (int)$array['rena'];
}

function setRena($acc, $rena)
{
    mssql_query("UPDATE memb_info SET rena = " . intval($rena) . " WHERE memb___id = '" . secure($acc) . "'");
}

function addRena($acc, $rena)
{
    setRena($acc, getRena($acc) + abs($rena));
}

function reduceRena($acc, $rena)
{
    setRena($acc, getRena($acc) - abs($rena));
}

function getCharacterBaseClass($classId)
{
    if ($classId >= 0 && $classId <= 2) {
        return 'SM';
    }

    if ($classId >= 16 && $classId <= 18) {
        return 'BK';
    }

    if ($classId >= 32 && $classId <= 34) {
        return 'ELF';
    }

    if ($classId >= 48 && $classId <= 50) {
        return 'MG';
    }

    if ($classId >= 64 && $classId <= 66) {
        return 'DL';
    }
}

/**
 * Get character image path based on class ID
 * Returns the path to the character image file
 */
function getCharacterImage($classId , $head = false)
{
    $classId = (int) $classId;
    $url = 'images/characters/';
    if ($head) {
        $url = 'images/character_heads/';
    }
    
    if ($classId >= 0 && $classId <= 3) {
        // Soul Master classes
        if ($classId <= 1) {
            return $url . 'sm1.png';
        } elseif ($classId == 2) {
            return $url . 'sm2.png';
        } else {
            return $url . 'sm3.png';
        }
    } elseif ($classId >= 16 && $classId <= 19) {
        // Blade Knight classes
        if ($classId <= 17) {
            return $url . 'bk1.png';
        } elseif ($classId == 18) {
            return $url . 'bk2.png';
        } else {
            return $url . 'bk3.png';
        }
    } elseif ($classId >= 32 && $classId <= 35) {
        // Elf classes
        if ($classId <= 33) {
            return $url . 'elf1.png';
        } elseif ($classId == 34) {
            return $url . 'elf2.png';
        } else {
            return $url . 'elf3.png';
        }
    } elseif ($classId >= 48 && $classId <= 50) {
        // Magic Gladiator classes
        if ($classId <= 49) {
            return $url . 'mg1.png';
        } else {
            return $url . 'mg2.png';
        }
    } elseif ($classId >= 64 && $classId <= 66) {
        // Dark Lord classes
        if ($classId <= 65) {
            return $url . 'dl1.png';
        } else {
            return $url . 'dl2.png';
        }
    } elseif ($classId >= 80 && $classId <= 83) {
        // Summoner classes
        if ($classId <= 81) {
            return $url . 'sum1.png';
        } elseif ($classId == 82) {
            return $url . 'sum2.png';
        } else {
            return $url . 'sum3.png';
        }
    } elseif ($classId >= 96 && $classId <= 99) {
        // Rage Fighter classes
        if ($classId <= 97) {
            return $url . 'rf1.png';
        } else {
            return $url . 'rf2.png';
        }
    }
    
    // Default fallback
    return $url . 'sm1.png';
}

function getAvailableCharacterColumns()
{
    global $blackmu;
    return $blackmu['characters']['availableColumns'];
}

function getCharacterDetails($acc, $name, $requiredColumns = null)
{
    $availableColumns = getAvailableCharacterColumns();

    if (is_array($requiredColumns) && count($requiredColumns) > 0) {
        $availableColumns = array_map('strtolower', $availableColumns);

        $requiredColumns = array_filter($requiredColumns, function ($column) use ($availableColumns) {
            return in_array(strtolower($column), $availableColumns);
        });
    } elseif (!$requiredColumns) {
        $requiredColumns = $availableColumns;
    }

    if (is_array($requiredColumns)) {
        $columnsString = '[' . join('],[', $requiredColumns) . ']';
    } else {
        $columnsString = '[' . $requiredColumns . ']';
    }

    $result = mssql_fetch_assoc(mssql_query("SELECT " . $columnsString . " FROM [Character] WHERE [Name] ='" . secure($name) . "' AND [AccountID]='" . secure($acc) . "'"));

    if (is_array($requiredColumns)) {
        return $result;
    }

    return $result[$requiredColumns];
}

function updateCharacterDetails($acc, $name, $data)
{
    $availableColumns = array_map('strtolower', getAvailableCharacterColumns());

    $data = array_filter($data, function ($key) use ($availableColumns) {
        return in_array(strtolower($key), $availableColumns);
    }, ARRAY_FILTER_USE_KEY);

    $keyValuePairs = [];

    foreach ($data as $key => $value) {
        $keyValuePairs[] = "[" . secure($key) . "]='" . secure($value) . "'";
    }

    $columnsString = join(',', $keyValuePairs);

    mssql_query("update character set " . $columnsString . " WHERE Name='" . secure($name) . "' and accountid='" . secure($acc) . "'");
}

function getAccountDetails($acc)
{
    return mssql_fetch_assoc(mssql_query("SELECT * from memb_info where memb___id ='" . secure($acc) . "'"));
}

function characterExists($name)
{
    $row = mssql_fetch_row(mssql_query("SELECT [Name] FROM [Character] WHERE [Name] ='" . secure($name) . "'"));
    return ($row !== false && $row !== null && isset($row[0]) && $row[0]) ? true : false;
}

function hasGuild($name)
{
    $row = mssql_fetch_row(mssql_query("SELECT [Name] FROM [GuildMember] WHERE [Name] ='" . secure($name) . "'"));
    return ($row !== false && $row !== null && isset($row[0]) && $row[0]) ? true : false;
}

function isGuildMaster($name)
{
    $row = mssql_fetch_row(mssql_query("SELECT [G_Master] FROM [Guild] WHERE [G_Master] ='" . secure($name) . "'"));
    return ($row !== false && $row !== null && isset($row[0]) && $row[0]) ? true : false;
}

function resetCharacterStats($acc, $name)
{
    global $blackmu;

    $character = getCharacterDetails($acc, $name);

    if (!$character) {
        return false;
    }

    $baseClass = getCharacterBaseClass($character['Class']);
    $resetSystemConfig = $blackmu['reset_system'];
    $defaultStats = $resetSystemConfig['defaultStats'][$baseClass];
    $questPoints = $resetSystemConfig['questPoints'][$baseClass];
    $maxBonusPoints = $resetSystemConfig['max_bonus_points'][$baseClass];
    $pointsPerLevel = $resetSystemConfig['points_per_level'][$baseClass];
    $bonusPoints = $resetSystemConfig['bonus_points'][$baseClass];

    if ($resetSystemConfig['reset_stats']) {
        $levelUpPoints = $character['Resets'] * $bonusPoints + ($character['cLevel'] - 1) * $pointsPerLevel + $resetSystemConfig['points_for_new_char'];
    } else {
        $levelUpPoints = (399 * $character['Resets'] + ($character['cLevel'] - 1)) * $pointsPerLevel + $resetSystemConfig['points_for_new_char'];
    }

    if ($maxBonusPoints && $levelUpPoints > $maxBonusPoints) {
        $levelUpPoints = $maxBonusPoints;
    }

    if ($questPoints) {
        $quest = decodeQuest($character);

        if ($quest['id'] >= 2) {
            $levelUpPoints += $questPoints['1stQuest'];
        }

        if ($quest['id'] >= 4) {
            $levelUpPoints += $questPoints['2ndQuest'];
        }

        if ($quest['id'] >= 6) {
            $levelUpPoints += $questPoints['ringOfHonor'];
        }
    }

    updateCharacterDetails($acc, $name, [
        'Strength' => $defaultStats['str'],
        'Dexterity' => $defaultStats['agi'],
        'Vitality' => $defaultStats['vit'],
        'Energy' => $defaultStats['ene'],
        'Leadership' => $defaultStats['cmd'],
        'LevelUpPoint' => $levelUpPoints
    ]);

    mssql_query("UPDATE CharacterStats SET Strength=" . intval($defaultStats['str']) . ",
        Dexterity=" . intval($defaultStats['agi']) . ",
        Vitality=" . intval($defaultStats['vit']) . ",
        Energy=" . intval($defaultStats['ene']) . ",
        Leadership=" . intval($defaultStats['cmd']) . "
        WHERE Name='" . $character['Name'] . "'
    ");
}

function addStatsForResets($acc, $name, $resetsCount)
{
    global $blackmu;

    $character = getCharacterDetails($acc, $name);

    if (!$character) {
        return false;
    }

    $baseClass = getCharacterBaseClass($character['Class']);
    $resetSystemConfig = $blackmu['reset_system'];
    $pointsPerLevel = $resetSystemConfig['points_per_level'][$baseClass];
    $bonusPoints = $resetSystemConfig['bonus_points'][$baseClass];

    if ($resetSystemConfig['reset_stats']) {
        $levelUpPoints = $character['LevelUpPoint'] + $bonusPoints * $resetsCount;
    } else {
        $levelUpPoints = $character['LevelUpPoint'] + 399 * $pointsPerLevel * $resetsCount;
    }

    mssql_query("UPDATE Character SET LevelUpPoint = " . $levelUpPoints . " WHERE Name = '" . secure($name) . "' AND AccountID = '" . secure($acc) . "'");
}

function getCharacterStats($name)
{
    $query = mssql_query("SELECT * FROM CharacterStats WHERE Name='" . secure($name) . "'");

    $stats = [];

    while ($result = mssql_fetch_array($query)) {
        $stats[] = $result;
    }

    return $stats;
}

function activateCharacterStats($acc, $name, $statsId)
{
    $statsId = intval($statsId);
    $stats = mssql_fetch_array(mssql_query("SELECT * FROM CharacterStats WHERE Name='" . secure($name) . "' AND Id=" . $statsId));

    if (!$stats) {
        return false;
    }

    $character = getCharacterDetails($acc, $name, ['Strength', 'Dexterity', 'Vitality', 'Energy', 'Leadership', 'LevelUpPoint']);

    if (!$character) {
        return false;
    }

    syncCharacterStats($acc, $name);

    $statsAllPoints = intval($stats['Strength']) + intval($stats['Dexterity']) + intval($stats['Vitality']) + intval($stats['Energy']) + intval($stats['Leadership']);
    $characterAllPoints = intval($character['Strength']) + intval($character['Dexterity']) + intval($character['Vitality']) + intval($character['Energy']) + intval($character['Leadership']) + intval($character['LevelUpPoint']);
    $newLevelUpPoint = $characterAllPoints - $statsAllPoints;

    if ($newLevelUpPoint < 0) {
        return false;
    }

    updateCharacterDetails($acc, $name, [
        'Strength' => $stats['Strength'],
        'Dexterity' => $stats['Dexterity'],
        'Vitality' => $stats['Vitality'],
        'Energy' => $stats['Energy'],
        'Leadership' => $stats['Leadership'],
        'LevelUpPoint' => $newLevelUpPoint,
        'StatsId' => $statsId
    ]);

    return true;
}

function syncCharacterStats($acc, $name)
{
    $character = getCharacterDetails($acc, $name, ['Strength', 'Dexterity', 'Vitality', 'Energy', 'Leadership', 'StatsId']);

    if (!$character || !$character['StatsId']) {
        return;
    }

    mssql_query("
        UPDATE CharacterStats SET Strength=" . intval($character['Strength']) . ",
        Dexterity=" . intval($character['Dexterity']) . ",
        Vitality=" . intval($character['Vitality']) . ",
        Energy=" . intval($character['Energy']) . ",
        Leadership=" . intval($character['Leadership']) . "
        WHERE Id=" . intval($character['StatsId']) . "
    ");
}

function isDoubleStatsActive($characterData)
{
    if ($characterData && $characterData['StatsId'] && $characterData['StatsExpiry'] > time()) {
        return true;
    }

    return false;
}

function getTimeLeft($endTime)
{
    $timeLeft = $endTime - time();
    $days = floor($timeLeft / 24 / 3600);
    $hours = $timeLeft / 3600 % 24;
    $minutes = floor($timeLeft % 3600 / 60);
    $fragments = [];

    if ($days > 0) {
        $fragments[] = $days . ' days';
    }

    if ($hours > 0) {
        $fragments[] = $hours . ' hours';
    }

    if ($minutes > 0) {
        $fragments[] = $minutes . ' minutes';
    }

    return join(' ', $fragments);
}

function hasRightsToManageAccount($acc)
{
    if (!$acc) {
        return false;
    }

    // Always allow managing your own account
    if (isset($_SESSION['username']) && $acc == $_SESSION['username']) {
        return true;
    }

    $acclevel = mssql_fetch_row(mssql_query("SELECT adminlevel FROM character WHERE accountid='" . secure($acc) . "' AND ctlcode >= 8 ORDER BY adminlevel DESC"));

    // If target account is NOT an admin/GM (no ctlcode>=8 row), allow managing it
    if ($acclevel === false || $acclevel === null || !isset($acclevel[0])) {
        return true;
    }

    // Target is admin/GM: only allow if current admin_code is higher
    if (floatval(admin_code()) > floatval($acclevel[0])) {
        return true;
    }

    return false;
}

function getAccountCharacterFreeSlot($account)
{
    $accountCharacter = mssql_fetch_assoc(mssql_query("SELECT * FROM AccountCharacter WHERE Id='" . $account . "'"));
    $slot = '';

    if ($accountCharacter) {
        for ($i = 1; $i <= 5; $i++) {
            $slot = 'GameID' . $i;

            if (strlen(trim($accountCharacter[$slot])) === 0) {
                break;
            }

            $slot = '';
        }
    }

    return $slot;
}

function getHoFColor($name)
{
    $totalWinsRow = mssql_fetch_row(mssql_query("SELECT COUNT(*) FROM EventWins WHERE name='" . secure($name) . "' AND event='hof'"));
    $totalWins = ($totalWinsRow !== false && $totalWinsRow !== null && isset($totalWinsRow[0])) ? (int)$totalWinsRow[0] : 0;

    if ($totalWins >= 1) {
        return 'text-warning fw-bold';
    }
    
    return '';
}

/**
 * Update items database (AllItems table) from an MU Item.txt file.
 *
 * Expected file format: sections separated by a line with only a number (the item "type"),
 * followed by item rows and an "end" line. Comment lines start with //.
 *
 * We update only the columns that the website relies on for rendering and requirements:
 * - id, type, name, X, Y, stickLevel
 * - skill, hasOption
 * - class (bitmask from DW/DK/FE/MG flags when present)
 * - str/agi/nrg (requirements when present)
 *
 * Returns stats: ['updated' => int, 'inserted' => int, 'skipped' => int]
 */
function updateItemData($filePath, $diffLimit = 0)
{
    if (!$filePath || !file_exists($filePath)) {
        throw new Exception('Items file not found.');
    }

    $lines = @file($filePath, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new Exception('Unable to read items file.');
    }

    $currentType = null;
    $updated = 0;
    $inserted = 0;
    $skipped = 0;
    $diff = [];
    $skippedSamples = [];

    $diffLimit = (int)$diffLimit;

    $recordSkip = function ($reason, $line) use (&$skippedSamples) {
        if (count($skippedSamples) >= 5) {
            return;
        }
        $skippedSamples[] = [
            'reason' => (string)$reason,
            'line' => (string)$line,
        ];
    };

    $fetchRow = function ($type, $id) {
        $q = mssql_query(
            "SELECT TOP 1 id,type,name,[X],[Y],stickLevel,skill,hasOption,class,[str],agi,nrg " .
            "FROM AllItems WHERE type='" . (int)$type . "' AND id='" . (int)$id . "'"
        );
        if (!$q) {
            return null;
        }
        $r = mssql_fetch_assoc($q);
        return $r ?: null;
    };

    foreach ($lines as $rawLine) {
        $line = trim($rawLine);
        // Strip UTF-8 BOM / zero-width characters that can appear at the start of files/lines
        // (e.g. "﻿" before // comments or before the first numeric section header)
        $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
        $line = ltrim($line, "\xEF\xBB\xBF\xE2\x80\x8B\xE2\x80\x8C\xE2\x80\x8D\xEF\xBB\xBF");
        if ($line === '' || strpos($line, '//') === 0) {
            continue;
        }

        // Section header: just a number (item type)
        if (preg_match('/^\d+$/', $line)) {
            $currentType = (int)$line;
            continue;
        }

        if (strcasecmp($line, 'end') === 0) {
            continue;
        }

        if ($currentType === null) {
            $skipped++;
            $recordSkip('No section type set yet (expected a line with only a number before item rows). This can happen if the first type line has a BOM/hidden chars.', $line);
            continue;
        }

        // Tokenize respecting quoted item name
        // Example tokens: 0 0 0 1 2 1 1 1 "Kris" 6 6 11 ...
        if (!preg_match_all('/"([^"]*)"|(\S+)/', $line, $matches)) {
            $skipped++;
            $recordSkip('Tokenization failed (line format not recognized).', $line);
            continue;
        }

        $tokens = [];
        $count = count($matches[0]);
        for ($i = 0; $i < $count; $i++) {
            $tokens[] = ($matches[1][$i] !== '') ? $matches[1][$i] : $matches[2][$i];
        }

        // Need at least: id, slot, skill, width, height, haveSerial, haveOption, dropItem, name, level
        if (count($tokens) < 10) {
            $skipped++;
            $recordSkip('Not enough tokens (expected at least 10: id ... "Name" level ...).', $line);
            continue;
        }

        $id = (int)$tokens[0];
        $skill = (int)$tokens[2];
        $x = (int)$tokens[3];
        $y = (int)$tokens[4];
        $hasOption = (int)$tokens[6];
        $name = (string)$tokens[8];
        $stickLevel = (int)$tokens[9];

        // Default: no requirements / no class restriction
        $reqStr = null;
        $reqDex = null;
        $reqEne = null;
        $classMask = 0;

        // Try to detect DW/DK/FE/MG flags at the end (when present)
        // Many MU Item.txt formats end with: Attr DW DK FE MG
        $tCount = count($tokens);
        if ($tCount >= 14) {
            $dw = $tokens[$tCount - 4];
            $dk = $tokens[$tCount - 3];
            $fe = $tokens[$tCount - 2];
            $mg = $tokens[$tCount - 1];

            if (is_numeric($dw) && is_numeric($dk) && is_numeric($fe) && is_numeric($mg)) {
                $dw = (int)$dw;
                $dk = (int)$dk;
                $fe = (int)$fe;
                $mg = (int)$mg;

                // Build MU bitmask used by getEquippableClasses()
                if ($dw > 0) {
                    $classMask += 1;   // Dark Wizard bit
                }
                if ($dk > 0) {
                    $classMask += 16;  // Dark Knight bit
                }
                if ($fe > 0) {
                    $classMask += 32;  // Elf bit
                }
                if ($mg > 0) {
                    $classMask += 48;  // Magic Gladiator bit
                }

                // Try to parse requirements right before Attr (ReqLevel, ReqStr, ReqDex, ReqEne)
                $reqLevelIdx = $tCount - 9;
                $reqStrIdx = $tCount - 8;
                $reqDexIdx = $tCount - 7;
                $reqEneIdx = $tCount - 6;

                if ($reqLevelIdx >= 0 && is_numeric($tokens[$reqStrIdx]) && is_numeric($tokens[$reqDexIdx]) && is_numeric($tokens[$reqEneIdx])) {
                    $reqStr = (int)$tokens[$reqStrIdx];
                    $reqDex = (int)$tokens[$reqDexIdx];
                    $reqEne = (int)$tokens[$reqEneIdx];
                }
            }
        }

        // Escape for SQL
        $safeName = str_replace("'", "''", $name);

        // Fetch current row (also lets us skip no-op updates, so counts reflect real DB changes)
        $currentRow = $fetchRow($currentType, $id);

        $shouldCaptureDiff = ($diffLimit > 0 && count($diff) < $diffLimit);
        $before = $shouldCaptureDiff ? $currentRow : null;

        if ($currentRow) {
            // If nothing would change, skip writing (and don't increment updated)
            $same =
                ((string)($currentRow['name'] ?? '') === (string)$name) &&
                ((string)($currentRow['X'] ?? '') === (string)(int)$x) &&
                ((string)($currentRow['Y'] ?? '') === (string)(int)$y) &&
                ((string)($currentRow['skill'] ?? '') === (string)(int)$skill) &&
                ((string)($currentRow['hasOption'] ?? '') === (string)(int)$hasOption) &&
                ((string)($currentRow['class'] ?? '') === (string)(int)$classMask) &&
                ((string)($currentRow['str'] ?? '') === (string)($reqStr === null ? '' : (int)$reqStr)) &&
                ((string)($currentRow['agi'] ?? '') === (string)($reqDex === null ? '' : (int)$reqDex)) &&
                ((string)($currentRow['nrg'] ?? '') === (string)($reqEne === null ? '' : (int)$reqEne));

            if ($same) {
                continue;
            }

            $updateSql = "UPDATE AllItems SET "
                . "name='" . $safeName . "', "
                . "stickLevel=" . (int)$stickLevel . ", "
                . "X=" . (int)$x . ", "
                . "Y=" . (int)$y . ", "
                . "skill=" . (int)$skill . ", "
                . "hasOption=" . (int)$hasOption . ", "
                . "class=" . (int)$classMask . ", "
                . "str=" . ($reqStr === null ? "NULL" : (int)$reqStr) . ", "
                . "agi=" . ($reqDex === null ? "NULL" : (int)$reqDex) . ", "
                . "nrg=" . ($reqEne === null ? "NULL" : (int)$reqEne)
                . " WHERE type='" . (int)$currentType . "' AND id='" . (int)$id . "'";

            mssql_query($updateSql);
            $updated++;
            
            // Also update InventoryEdit table if matching row exists
            $updateInventoryEditSql = "UPDATE InventoryEdit SET "
                . "name='" . $safeName . "', "
                . "stickLevel=" . (int)$stickLevel . ", "
                . "X=" . (int)$x . ", "
                . "Y=" . (int)$y . ", "
                . "skill=" . (int)$skill . ", "
                . "hasOption=" . (int)$hasOption . ", "
                . "class=" . (int)$classMask . ", "
                . "str=" . ($reqStr === null ? "NULL" : (int)$reqStr) . ", "
                . "agi=" . ($reqDex === null ? "NULL" : (int)$reqDex) . ", "
                . "nrg=" . ($reqEne === null ? "NULL" : (int)$reqEne)
                . " WHERE type='" . (int)$currentType . "' AND id='" . (int)$id . "'";
            
            mssql_query($updateInventoryEditSql);
        } else {
            // Insert minimal required fields + what we know from Item.txt
            $insertSql = "INSERT INTO AllItems (id, type, name, category, X, Y, stickLevel, skill, hasOption, class, str, agi, nrg) VALUES ("
                . (int)$id . ", "
                . (int)$currentType . ", "
                . "'" . $safeName . "', "
                . "0, "
                . (int)$x . ", "
                . (int)$y . ", "
                . (int)$stickLevel . ", "
                . (int)$skill . ", "
                . (int)$hasOption . ", "
                . (int)$classMask . ", "
                . ($reqStr === null ? "NULL" : (int)$reqStr) . ", "
                . ($reqDex === null ? "NULL" : (int)$reqDex) . ", "
                . ($reqEne === null ? "NULL" : (int)$reqEne)
                . ")";

            mssql_query($insertSql);
            $inserted++;
            
            // Also update or insert into InventoryEdit table
            // First check if row exists
            $checkInvEdit = mssql_query("SELECT TOP 1 uid FROM InventoryEdit WHERE type='" . (int)$currentType . "' AND id='" . (int)$id . "'");
            $invEditExists = mssql_fetch_assoc($checkInvEdit);
            
            if ($invEditExists) {
                // Update existing row
                $updateInventoryEditSql = "UPDATE InventoryEdit SET "
                    . "name='" . $safeName . "', "
                    . "stickLevel=" . (int)$stickLevel . ", "
                    . "X=" . (int)$x . ", "
                    . "Y=" . (int)$y . ", "
                    . "skill=" . (int)$skill . ", "
                    . "hasOption=" . (int)$hasOption . ", "
                    . "class=" . (int)$classMask . ", "
                    . "str=" . ($reqStr === null ? "NULL" : (int)$reqStr) . ", "
                    . "agi=" . ($reqDex === null ? "NULL" : (int)$reqDex) . ", "
                    . "nrg=" . ($reqEne === null ? "NULL" : (int)$reqEne)
                    . " WHERE type='" . (int)$currentType . "' AND id='" . (int)$id . "'";
                
                mssql_query($updateInventoryEditSql);
            } else {
                // Insert new row with default values for required fields
                $insertInventoryEditSql = "INSERT INTO InventoryEdit (id, type, ex_type, name, credits, X, Y, stickLevel, skill, hasOption, optionType, class, str, agi, nrg, category, maxitop, maxitlv, maxitxl, cansellitem, groupid) VALUES ("
                    . (int)$id . ", "
                    . (int)$currentType . ", "
                    . "0, " // ex_type default
                    . "'" . $safeName . "', "
                    . "0, " // credits default
                    . (int)$x . ", "
                    . (int)$y . ", "
                    . (int)$stickLevel . ", "
                    . (int)$skill . ", "
                    . (int)$hasOption . ", "
                    . "0, " // optionType default
                    . (int)$classMask . ", "
                    . ($reqStr === null ? "NULL" : (int)$reqStr) . ", "
                    . ($reqDex === null ? "NULL" : (int)$reqDex) . ", "
                    . ($reqEne === null ? "NULL" : (int)$reqEne) . ", "
                    . "NULL, " // category
                    . "0, " // maxitop default
                    . "0, " // maxitlv default
                    . "0, " // maxitxl default
                    . "1, " // cansellitem default
                    . "0" // groupid default
                    . ")";
                
                mssql_query($insertInventoryEditSql);
            }
        }

        if ($shouldCaptureDiff) {
            $after = $fetchRow($currentType, $id);
            // Only show if something actually exists after (insert/update succeeded)
            if ($after) {
                $changed = false;
                if (!$before) {
                    $changed = true;
                } else {
                    // Compare only the columns we display
                    $keys = ['name', 'X', 'Y', 'skill', 'hasOption', 'class', 'str', 'agi', 'nrg'];
                    foreach ($keys as $k) {
                        $beforeVal = $before[$k] ?? null;
                        $afterVal = $after[$k] ?? null;
                        if ((string)$beforeVal !== (string)$afterVal) {
                            $changed = true;
                            break;
                        }
                    }
                }

                if ($changed) {
                    $diff[] = [
                        'action' => $before ? 'updated' : 'inserted',
                        'type' => (int)$currentType,
                        'id' => (int)$id,
                        'stickLevel' => (int)$stickLevel,
                        'before' => $before,
                        'after' => $after,
                    ];
                }
            }
        }
    }

    return [
        'updated' => $updated,
        'inserted' => $inserted,
        'skipped' => $skipped,
        'diff' => $diff,
        'diffLimit' => $diffLimit,
        'skippedSamples' => $skippedSamples,
    ];
}

function getHofBadge($name)
{
    $totalWinsRow = mssql_fetch_row(mssql_query("SELECT COUNT(*) FROM EventWins WHERE name='" . secure($name) . "' AND event='hof'"));
    $totalWins = ($totalWinsRow !== false && $totalWinsRow !== null && isset($totalWinsRow[0])) ? (int)$totalWinsRow[0] : 0;

    if ($totalWins == 1) {
        return 'fas fa-angle-up text-warning';
    }
    elseif ($totalWins == 2) {
        return 'fas fa-angles-up text-warning';
    }
    elseif ($totalWins == 3) {
        return 'fas fa-star text-warning';
    }
    elseif ($totalWins == 4) {
        return 'fas fa-trophy text-warning';
    }
    elseif ($totalWins >= 5) {
        return 'fas fa-crown text-warning';
    }

    return '';
}
function hasRightsToManageCharacter($character)
{
    if (!$character) {
        return false;
    }

    $acclevel = mssql_fetch_row(mssql_query("SELECT adminlevel, accountId FROM character WHERE name='" . secure($character) . "' AND ctlcode >= 8 ORDER BY adminlevel DESC"));

    if (($acclevel !== false && $acclevel !== null && isset($acclevel[0]) && floatval(admin_code()) > floatval($acclevel[0])) || ($acclevel !== false && $acclevel !== null && isset($acclevel[1]) && $acclevel[1] == $_SESSION['username'])) {
        return true;
    }

    return false;
}

function formatOrdinal($number)
{
    if ($number % 100 >= 11 && $number % 100 <= 13) {
        return $number . 'th';
    }

    $ends = array('th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th');

    return $number . $ends[$number % 10];
}

function httpsOn()
{
    // Check REQUEST_SCHEME first (most reliable, PHP 5.4+)
    if (isset($_SERVER['REQUEST_SCHEME']) && $_SERVER['REQUEST_SCHEME'] === 'https') {
        return true;
    }

    // Check HTTP_X_FORWARDED_PROTO (for reverse proxies/load balancers)
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        return true;
    }

    // Check HTTPS server variable
    if (isset($_SERVER['HTTPS']) && ($_SERVER['HTTPS'] === 'on' || $_SERVER['HTTPS'] === '1')) {
        return true;
    }

    // Check SERVER_PORT (443 = HTTPS)
    if (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) {
        return true;
    }

    return false;
}

function getBaseUrl()
{
    $protocol = 'http';

    if (httpsOn()) {
        $protocol = 'https';
    }

    // Get the directory path (e.g., /test.devilmu.org or /)
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);

    // Normalize the path
    // If dirname returns '/' (root), use empty string
    // Otherwise, ensure it starts with / and doesn't end with /
    if ($scriptDir === '/' || $scriptDir === '\\' || $scriptDir === '.') {
        $scriptDir = '';
    } else {
        $scriptDir = rtrim($scriptDir, '/\\');
        $scriptDir = '/' . ltrim($scriptDir, '/\\');
    }

    return $protocol . '://' . $_SERVER['SERVER_NAME'] . $scriptDir . '/';
}

function redirect($url, $statusCode = 302)
{
    header("Location: " . $url, true, $statusCode);
    exit();
}

function formatStats($value)
{
    global $blackmu;

    if ($blackmu['ranking']['hideCharacterStats']) {
        return '*hidden*';
    }

    return number_format(round($value));
}

function joinListOfItems($array)
{
    $last = array_slice($array, -1);
    $first = join(', ', array_slice($array, 0, -1));
    $both = array_filter(array_merge(array($first), $last), 'strlen');
    return join(' and ', $both);
}

function validateDate($date, $format = 'Y-m-d')
{
    $d = DateTime::createFromFormat($format, $date);
    // The Y ( 4 digits year ) returns TRUE for any integer with any number of digits so changing the comparison from == to === fixes the issue.
    return $d && $d->format($format) === $date;
}
