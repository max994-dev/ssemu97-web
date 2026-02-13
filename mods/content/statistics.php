<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

if ($fp = @fsockopen($blackmu['ip'], $blackmu['gsport'], $ERROR_NO, $ERROR_STR, (float) 0.5)) {
    fclose($fp);
    $serstats = "<img src='assets/images/Online.gif' alt='' />";
} else {
    $serstats = "<img src='assets/images/Offline.gif' alt='' />";
}

//Basic information
$totalchars = mssql_fetch_row(mssql_query("SELECT count(*) FROM Character"));
$totalacc = mssql_fetch_row(mssql_query("SELECT count(*) FROM MEMB_INFO"));
$totalguilds = mssql_fetch_row(mssql_query("SELECT count(*) FROM Guild"));
$online = mssql_fetch_row(mssql_query("SELECT count(*) FROM MEMB_STAT WHERE Connectstat='1'"));
$bannchar = mssql_fetch_row(mssql_query("SELECT count(*) FROM Character WHERE CtlCode='1'"));
$bannacc = mssql_fetch_row(mssql_query("SELECT count(*) FROM MEMB_INFO WHERE bloc_code ='1'"));
$gm = mssql_query("SELECT * FROM Character WHERE CtlCode = 8");
$gms = mssql_num_rows($gm);
$gmon = mssql_fetch_array($gm);
$gmsonline = mssql_num_rows(mssql_query("SELECT * FROM MEMB_STAT WHERE memb___id='$gmon[AccountID]' AND ConnectStat=1"));
$load = substr(100 * $online[0] / 500, 0, 5);

$online[0] *= $blackmu['fakeonline'];

//Character Information
$dwchar = mssql_query("SELECT count(*) FROM Character WHERE Class = '0'");
$dw = mssql_result($dwchar, 0, 0);
$dws = substr(100 * $dw / $totalchars[0], 0, 5);
$dkchar = mssql_query("SELECT count(*) FROM Character WHERE Class = '16'");
$dk = mssql_result($dkchar, 0, 0);
$dks = substr(100 * $dk / $totalchars[0], 0, 5);
$elfchar = mssql_query("SELECT count(*) FROM Character WHERE Class = '32'");
$elf = mssql_result($elfchar, 0, 0);
$elfs = substr(100 * $elf / $totalchars[0], 0, 5);
$bkchar = mssql_query("SELECT count(*) FROM Character WHERE Class = '17'");
$bk = mssql_result($bkchar, 0, 0);
$bks = substr(100 * $bk / $totalchars[0], 0, 5);
$smchar = mssql_query("SELECT count(*) FROM Character WHERE Class = '1'");
$sm = mssql_result($smchar, 0, 0);
$sms = substr(100 * $sm / $totalchars[0], 0, 5);
$mechar = mssql_query("SELECT count(*) FROM Character WHERE Class = 33");
$me = mssql_result($mechar, 0, 0);
$mes = substr(100 * $me / $totalchars[0], 0, 5);
$mgchar = mssql_query("SELECT count(*) FROM Character WHERE Class = '48'");
$mg = mssql_result($mgchar, 0, 0);
$mgs = substr(100 * $mg / $totalchars[0], 0, 5);
$dlchar = mssql_query("SELECT count(*) FROM Character WHERE Class = '64'");
$dl = mssql_result($dlchar, 0, 0);
$dls = substr(100 * $dl / $totalchars[0], 0, 5);
$maxchar = mssql_query("SELECT count(*) FROM Character WHERE Strength>='32000' AND Dexterity>='32000' AND Vitality>='32000' AND Energy>='32000'");
$max = mssql_result($maxchar, 0, 0);
$maxs = substr(100 * $max / $totalchars[0], 0, 5);


for ($i = 0; $i <= 24; $i++) {
    if (decode_map($i) == "Unknown") {
        continue;
    }
    $row = mssql_fetch_row(mssql_query("SELECT count(*) FROM Character WHERE mapnumber = '$i'"));
    $map_info[$i] = $row[0];
    $map_info_[$i] = substr(100 * $row[0] / $totalchars[0], 0, 5);
}

//Tables
?>
<table class="table table-dark" cellspacing='2' cellpadding='2' border='0'>
    <tr class='head'>
        <td colspan=2 align=center><b><?= text_stats01 ?></b></td>
    </tr>
    <tr class='alt1'>
        <td width='80%'>Общо герои:</td>
        <td width='20%'><?= $totalchars[0] ?></td>
    </tr>
    <tr class='alt2'>
        <td>Общо акаунти:</td>
        <td><?= $totalacc[0] ?></td>
    </tr>
    <tr class='alt1'>
        <td>Общо гилдии:</td>
        <td><?= $totalguilds[0] ?></td>
    </tr>
    <tr class='alt2'>
        <td>Баннати герои:</td>
        <td><?= $bannchar[0] ?></td>
    </tr>
    <tr class='alt1'>
        <td>Баннати акаунти:</td>
        <td><?= $bannacc[0] ?></td>
    </tr>
    <tr class='alt2'>
        <td>Играчи в игра:</td>
        <td><?= $online[0] ?></td>
    </tr>
    <tr class='alt1'>
        <td>Администратори:</td>
        <td><?= $gmsonline ?>/<?= $gms ?></td>
    </tr>
    <tr class='alt2'>
        <td>Сървър статус:</td>
        <td><?= $serstats ?></td>
    </tr>
</table>
<br />

<table class="table table-dark" cellspacing='2' cellpadding='2' border='0' width='400'>
    <tr class='head'>
        <td colspan=3 align=center><b><?= text_stats02 ?></b></td>
    </tr>
    <tr class='alt1'>
        <td width='35%'>Server load</td>
        <td width='35%'><img src='assets/images/bar.jpg' width='<?= $load ?>%' height='8'></td>
        <td width='30%'><?= $load ?>% (<?= $online[0] ?>/300)</td>
    </tr>
    <tr class='alt2'>
        <td>Maximum Characters<font>
        </td>
        <td><img src='assets/images/bar.jpg' width='<?= $maxs ?>%' height='8'></td>
        <td><?= $maxs ?> %(<?= $max ?>)</td>
    </tr>
    <tr class='alt1'>
        <td>Dark Wizards</td>
        <td><img src='assets/images/bar.jpg' width='<?= $dws ?>%' height='8'></td>
        <td><?= $dws ?> % (<?= $dw ?>)</td>
    </tr>
    <tr class='alt2'>
        <td>Dark Knights</td>
        <td><img src='assets/images/bar.jpg' width='<?= $dks ?>%' height='8'></td>
        <td><?= $dks ?> % (<?= $dk ?>)</td>
    </tr>
    <tr class='alt1'>
        <td>Fairy Elves</td>
        <td><img src='assets/images/bar.jpg' width='<?= $elfs ?>%' height='8'></td>
        <td><?= $elfs ?> % (<?= $elf ?>)</td>
    </tr>
    <tr class='alt2'>
        <td>Blade Knights</td>
        <td><img src='assets/images/bar.jpg' width='<?= $bks ?>%' height='8'></td>
        <td><?= $bks ?> % (<?= $bk ?>)</td>
    </tr>
    <tr class='alt1'>
        <td>Soul Masters</td>
        <td><img src='assets/images/bar.jpg' width='<?= $sms ?>%' height='8'></td>
        <td><?= $sms ?> % (<?= $sm ?>)</td>
    </tr>
    <tr class='alt2'>
        <td>Muse Elves</td>
        <td><img src='assets/images/bar.jpg' width='<?= $mes ?>%' height='8'></td>
        <td><?= $mes ?> % (<?= $me ?>)</td>
    </tr>
    <tr class='alt1'>
        <td>Magic Gladiators</td>
        <td><img src='assets/images/bar.jpg' width='<?= $mgs ?>%' height='8'></td>
        <td><?= $mgs ?> % (<?= $mg ?>)</td>
    </tr>
    <tr class='alt2'>
        <td>Dark Lords</td>
        <td><img src='assets/images/bar.jpg' width='<?= $dls ?>%' height='8'></td>
        <td><?= $dls ?> % (<?= $dl ?>)</td>
    </tr>
</table>
<br />

<table class="table table-dark" cellspacing='2' cellpadding='2' border='0' width='400'>
    <tr class='head'>
        <td colspan=3 align=center><b><?= text_stats03 ?></b></td>
    </tr>
    <?php

    $i = 0;
    foreach ($map_info as $id => $value) {
        if ($i % 2 == 0) {
            $class = "alt1";
        } else {
            $class = "alt2";
        }

        ?>
        <tr class='<?= $class ?>'>
            <td width='35%'><?= decode_map($id) ?></td>
            <td width='35%'><img src='assets/images/bar.jpg' width='<?= $map_info_[$id] ?>%' height='8'></td>
            <td width='30%'><?= $map_info_[$id] ?> % (<?= $value ?>)</td>
        </tr>
        <?php
        $i++;
    }
    ?>
</table>