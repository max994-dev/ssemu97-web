<?php

require(__DIR__ . "/../../config.php");

include_once(BASE_PATH . "/app/core/functions.php");

language();

// Temporary VIP badge function (until functions.php is updated on server)
if (!function_exists('get_vip_badge')) {
    function get_vip_badge($accountID) {
        $vipQuery = mssql_query("SELECT ISNULL(AccountLevel, 0) as VipLevel FROM MEMB_INFO WHERE memb___id = '$accountID'");
        
        if ($vipQuery && mssql_num_rows($vipQuery) > 0) {
            $vipRow = mssql_fetch_assoc($vipQuery);
            $vipLevel = intval($vipRow['VipLevel']);
            
            if ($vipLevel > 0) {
                $vipColors = ['', '#FFB366', '#E8E8E8', '#FFE566'];
                $vipBgColors = ['', 'rgba(255, 179, 102, 0.2)', 'rgba(232, 232, 232, 0.2)', 'rgba(255, 229, 102, 0.2)'];
                
                $vipColor = $vipColors[$vipLevel];
                $vipBgColor = $vipBgColors[$vipLevel];
                
                return '<span class="vip-badge" style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 12px; background: ' . $vipBgColor . '; border: 1px solid ' . $vipColor . '; font-size: 11px; font-weight: bold; color: ' . $vipColor . ';">
                    <i class="fas fa-crown" style="font-size: 10px;"></i>
                    VIP
                </span>';
            }
        }
        
        return '';
    }
}



// Initialize GeoIP2 if not already available

if (!isset($GeoIP2)) {

    try {

        include_once BASE_PATH . "/app/services/GeoIP2.php";

        $GeoIP2 = new GeoIP2();

    } catch (Exception $e) {

        $GeoIP2 = null;

    }

}



?>



<div class="card">

    <div class="card-header">

        <h6 class="mb-0 text-uppercase fw-bold">Online Players</h6>

    </div>

    <div class="card-body">

        <table class="table table-dark table-striped">

            <thead>

                <tr>

                    <td>#</td>

                    <td><?= text_character ?></td>

                    <td>VIP</td>

                    <td><?= text_level ?></td>

                    <td><?= text_resets ?></td>

                    <td><?= text_class ?></td>

                    <td><?= text_country ?></td>

                </tr>

            </thead>

            <tbody>

                <?php





                $query = mssql_query("SELECT ms.memb___id, ms.IP, mi.overrideCountry, c.name, c.class, c.MapNumber, c.clevel, c.resets, (select count(*) from EventWins where event='hof' and name=c.name) as hofWins FROM MEMB_STAT AS ms 

    LEFT JOIN MEMB_INFO AS mi ON ms.memb___id COLLATE Chinese_PRC_CI_AS = mi.memb___id 

    LEFT JOIN AccountCharacter AS ac ON ms.memb___id = ac.Id 

    LEFT JOIN Character AS c ON ac.GameIDC = c.Name

    WHERE Connectstat=1 ORDER BY ConnectTM DESC");



                for ($i = 0; $i < mssql_num_rows($query); ++$i) {

                    $row = mssql_fetch_assoc($query);
                    
                    // Get VIP badge
                    $vipBadge = get_vip_badge($row['memb___id']);



                    ?>

                    <tr>

                        <td><?= ($i + 1) ?>.</td>

                        <td><a href="?page=character/character&name=<?= urlencode($row['name']) ?>" class="<?= getHoFColor($row['name']) ?>"><?= $row['name'] ?></a></td>

                        <td><?= $vipBadge; ?></td>

                        <td><?= $row['clevel'] ?></td>

                        <td><?= $row['resets'] ?></td>

                        <td><?= decode_class($row['class']) ?></td>

                        <td><?php

                        $country = '';

                        if (!empty($row['overrideCountry'])) {

                            $country = $row['overrideCountry'];

                        } elseif (!empty($row['IP']) && $GeoIP2 !== null) {

                            try {

                                $countryResult = $GeoIP2->getCountry($row['IP']);

                                $country = $countryResult !== false ? $countryResult : '';

                            } catch (Exception $e) {

                                $country = '';

                            }

                        }

                        echo htmlspecialchars($country);

                        ?>

                        </td>

                    </tr>

                    <?php

                }



                if ($blackmu['fakeonline'] > 1) {

                    //Fake users online

                    $realonline = $i;

                    $max_guid = mssql_fetch_row(mssql_query("SELECT TOP 1 memb_guid FROM memb_info ORDER BY memb_guid DESC"));

                    $min_guid = mssql_fetch_row(mssql_query("SELECT TOP 1 memb_guid FROM memb_info ORDER BY memb_guid ASC"));

                    $zaeti_guid = array();

                    while ($i < $blackmu['fakeonline'] * $realonline) {

                        $memb_guid = rand($min_guid[0], $max_guid[0]);

                        $memb___id = mssql_query("select memb___id from memb_info where memb_guid='$memb_guid'");

                        while (mssql_num_rows($memb___id) < 1 or in_array($memb_guid, $zaeti_guid)) {

                            $memb_guid = rand($min_guid[0], $max_guid[0]);

                            $memb___id = mssql_query("select memb___id from memb_info where memb_guid='$memb_guid'");

                        }

                        $row = mssql_fetch_row($memb___id);

                        if (mssql_num_rows(mssql_query("select connectstat from memb_stat where memb___id='$row[0]' and connectstat='1'")) >= 1) {

                            continue;

                        }





                        $charname = mssql_fetch_row(mssql_query("Select GameIDC From AccountCharacter where Id='$row[0]'"));

                        $charinfo = mssql_fetch_row(mssql_query("Select Name,Class,MapNumber,clevel,Resets From Character where Name='$charname[0]'"));

                        if ($charinfo[3] < 10 or strlen($charinfo[0]) < 1) {

                            continue;

                        }

                        if ($i % 2 == 0) {

                            $class = "alt1";

                        } else {

                            $class = "alt2";

                        }

                        $i++;

                        $zaeti_guid[] = $memb_guid;

                        ?>

                        <tr class="<?= $class ?>">

                            <td><?= ($i + 1) ?>.</td>

                            <td><?= $charinfo[0] ?></td>

                            <td><?= $charinfo[3] ?></td>

                            <td><?= $charinfo[4] ?></td>

                            <td><?= decode_class($charinfo[1]) ?></td>

                            <td><?php

                            // For fake users, charinfo[2] is MapNumber, not country

                            // We don't have IP for fake users, so just show empty or use a default

                            echo '';

                            ?>

                            </td>

                        </tr>

                        <?php

                    }

                    //End of fake users

                }





                ?>

            </tbody>

        </table>

    </div>

</div>