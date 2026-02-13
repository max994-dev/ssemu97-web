<?PHP

if (in_array($_SERVER['REMOTE_ADDR'], array("87.120.176.216", "194.12.244.114", "35.234.105.159"))) {

    require "../../../config.php";

    $item = intval($_REQUEST["item"]);
    $fromnum = $_REQUEST["fromnum"];
    $extid = $_REQUEST["extid"];
    $servID = $_REQUEST["servID"];

    $service = mssql_fetch_assoc(mssql_query("SELECT credits FROM Mobio_SMS_Services WHERE servId = " . intval($servID)));

    if ($service['credits'] > 0) {
        //Promotion begin
        if ($blackmu['promotion']['enabled']) {
            $service['credits'] = round($service['credits'] * $blackmu['promotion']['multiplier']); // 30% more credits
        }
        //Promotion end

        $accountDetails = mssql_fetch_assoc(mssql_query("SELECT memb___id FROM memb_info WHERE memb_guid = " . $item));

        if ($accountDetails['memb___id']) {
            // Add credits: ensure record exists, then update (matches XCredits stored procedure logic)
            mssql_query("IF ((SELECT COUNT(*) FROM MEMB_CREDITS WHERE memb___id='" . $accountDetails['memb___id'] . "') != 1) INSERT INTO MEMB_CREDITS (memb___id, credits) VALUES ('" . $accountDetails['memb___id'] . "', 0); UPDATE MEMB_CREDITS SET credits = credits + " . $service['credits'] . " WHERE memb___id = '" . $accountDetails['memb___id'] . "'");
            // Add SMS: ensure record exists, then update
            mssql_query("IF NOT EXISTS (SELECT 1 FROM MEMB_SMS WHERE memb___id='" . $accountDetails['memb___id'] . "') INSERT INTO MEMB_SMS (memb___id, sms) VALUES ('" . $accountDetails['memb___id'] . "', 0); UPDATE MEMB_SMS SET sms = sms + 1 WHERE memb___id = '" . $accountDetails['memb___id'] . "'");

            $accountCredits = mssql_fetch_assoc(mssql_query("SELECT credits FROM memb_credits WHERE memb___id = '" . $accountDetails['memb___id'] . "'"));

            $sms_reply = "Uspeshno zakupihte " . $service['credits'] . " kredita za akaunt " . $accountDetails['memb___id'] . ". Tekushtite krediti v akaunta sa " . $accountCredits['credits'] . ". -- www.devilmu.org";
        } else {
            $sms_reply = "Greshka! Tekstat na izprateniya sms e nepravilen! Molya svarzhete se s administrator. -- www.devilmu.org";
        }
    } else {
        $sms_reply = "Greshka! Nepravilna usluga $servID. Molya svarzhete se s administrator. -- www.devilmu.org";
    }

    file("http://mobio.bg/paynotify/pnsendsms.php?servID=$servID&tonum=$fromnum&extid=$extid&message=" . urlencode($sms_reply));
} else {
    echo "Access Denied!";
}
