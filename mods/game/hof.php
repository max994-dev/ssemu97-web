<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();
?>

<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0">Hall of Fame</h6>
    </div>
    <div class="card-body">
        <table class="table table-dark table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Class</th>
                    <th>Points</th>
                    <th>Wins</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Convert date to string format in SQL to avoid parsing issues
                $hofDateRow = mssql_fetch_assoc(mssql_query("SELECT CONVERT(VARCHAR(23), MAX(date), 121) as date FROM EventWins WHERE event='hof'"));
                $hofDate = null;
                if ($hofDateRow && isset($hofDateRow['date']) && $hofDateRow['date'] !== null && $hofDateRow['date'] !== '') {
                    $hofDate = $hofDateRow['date'];
                    if (is_object($hofDate) && method_exists($hofDate, 'format')) {
                        $hofDate = $hofDate->format('Y-m-d H:i:s');
                    } elseif (is_string($hofDate)) {
                        $timestamp = strtotime($hofDate);
                        if ($timestamp !== false && $timestamp > 0) {
                            $hofDate = date('Y-m-d H:i:s', $timestamp);
                        } else {
                            // Invalid date, set to null
                            $hofDate = null;
                        }
                    }
                }

                $query = mssql_query("
                    select distinct c.name, c.class, c.eventPoints, (select count(*) from EventWins where name=ew.name and event='hof') as totalWins 
                    from EventWins as ew, Character as c 
                    where c.name = ew.name and ew.event='hof' and c.ctlcode < '8'
                    order by totalWins desc
                ");

                $i = 0;
                if ($query && mssql_num_rows($query) > 0) {
                    while ($row = mssql_fetch_assoc($query)) {
                        $i++;
                        ?>
                        <tr>
                            <td><?= $i ?></td>
                            <td>
                                <i class="<?= getHofBadge($row['name']) ?> me-1"></i>
                                <a href="?page=character/character&name=<?= urlencode($row['name']) ?>"
                                    class="<?= getHoFColor($row['name']) ?>"><?= $row['name'] ?></a>
                            </td>
                            <td><?= decode_class($row['class']) ?></td>
                            <td><?= $row['eventPoints'] ?></td>
                            <td><?= $row['totalWins'] ?></td>
                        </tr>
                        <?php
                    }
                } else {
                    ?>
                    <tr>
                        <td colspan="5" class="text-center">No Hall of Fame data available.</td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h6 class="mb-0">Last 5 Hall of Fame Winners</h6>
    </div>
    <div class="card-body">
        <table class="table table-dark table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>BK</th>
                    <th>SM</th>
                    <th>ME</th>
                    <th>MG</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Get last 5 distinct HoF dates - convert to string format in SQL to avoid parsing issues
                $datesQuery = mssql_query("
                    SELECT DISTINCT TOP 5 CONVERT(VARCHAR(23), date, 121) as date 
                    FROM EventWins 
                    WHERE event='hof' 
                    ORDER BY date DESC
                ");

                $dates = array();
                if ($datesQuery && mssql_num_rows($datesQuery) > 0) {
                    while ($dateRow = mssql_fetch_assoc($datesQuery)) {
                        if ($dateRow && isset($dateRow['date']) && $dateRow['date'] !== null && $dateRow['date'] !== '') {
                            $dateValue = $dateRow['date'];
                            if (is_object($dateValue) && method_exists($dateValue, 'format')) {
                                $dateValue = $dateValue->format('Y-m-d');
                            } elseif (is_string($dateValue)) {
                                $timestamp = strtotime($dateValue);
                                if ($timestamp !== false && $timestamp > 0) {
                                    $dateValue = date('Y-m-d', $timestamp);
                                } else {
                                    // Invalid date, skip this entry
                                    continue;
                                }
                            }
                            if ($dateValue !== null) {
                                $dates[] = $dateValue;
                            }
                        }
                    }
                }

                $i = 0;
                foreach ($dates as $hofDate) {
                    $i++;
                    $hofDateEscaped = str_replace("'", "''", $hofDate);

                    // Get winner for each class for this date
                    // BK (Blade Knight) - classes 16-19
                    $bkWinner = null;
                    $bkQuery = mssql_query("
                        SELECT TOP 1 c.name 
                        FROM EventWins ew
                        INNER JOIN Character c ON ew.name = c.Name
                        WHERE ew.event='hof' and c.ctlcode < '8'
                        AND CAST(ew.date AS DATE) = CAST('" . $hofDateEscaped . "' AS DATE)
                        AND c.class >= 16 AND c.class <= 19
                        ORDER BY c.name
                    ");
                    if ($bkQuery && mssql_num_rows($bkQuery) > 0) {
                        $bkRow = mssql_fetch_assoc($bkQuery);
                        if ($bkRow && isset($bkRow['name'])) {
                            $bkWinner = $bkRow['name'];
                        }
                    }

                    // SM (Soul Master/Dark Wizard) - classes 0-3
                    $smWinner = null;
                    $smQuery = mssql_query("
                        SELECT TOP 1 c.name 
                        FROM EventWins ew
                        INNER JOIN Character c ON ew.name = c.Name
                        WHERE ew.event='hof' and c.ctlcode < '8'
                        AND CAST(ew.date AS DATE) = CAST('" . $hofDateEscaped . "' AS DATE)
                        AND c.class >= 0 AND c.class <= 3
                        ORDER BY c.name
                    ");
                    if ($smQuery && mssql_num_rows($smQuery) > 0) {
                        $smRow = mssql_fetch_assoc($smQuery);
                        if ($smRow && isset($smRow['name'])) {
                            $smWinner = $smRow['name'];
                        }
                    }

                    // ME (Muse Elf/Elf) - classes 32-35
                    $meWinner = null;
                    $meQuery = mssql_query("
                        SELECT TOP 1 c.name 
                        FROM EventWins ew
                        INNER JOIN Character c ON ew.name = c.Name
                        WHERE ew.event='hof' and c.ctlcode < '8'
                        AND CAST(ew.date AS DATE) = CAST('" . $hofDateEscaped . "' AS DATE)
                        AND c.class >= 32 AND c.class <= 35
                        ORDER BY c.name
                    ");
                    if ($meQuery && mssql_num_rows($meQuery) > 0) {
                        $meRow = mssql_fetch_assoc($meQuery);
                        if ($meRow && isset($meRow['name'])) {
                            $meWinner = $meRow['name'];
                        }
                    }

                    // MG (Magic Gladiator) - classes 48-50
                    $mgWinner = null;
                    $mgQuery = mssql_query("
                        SELECT TOP 1 c.name 
                        FROM EventWins ew
                        INNER JOIN Character c ON ew.name = c.Name
                        WHERE ew.event='hof' and c.ctlcode < '8'
                        AND CAST(ew.date AS DATE) = CAST('" . $hofDateEscaped . "' AS DATE)
                        AND c.class >= 48 AND c.class <= 50
                        ORDER BY c.name
                    ");
                    if ($mgQuery && mssql_num_rows($mgQuery) > 0) {
                        $mgRow = mssql_fetch_assoc($mgQuery);
                        if ($mgRow && isset($mgRow['name'])) {
                            $mgWinner = $mgRow['name'];
                        }
                    }
                    ?>
                    <tr>
                        <td><?= $i ?></td>
                        <td><?= date('d/m/Y', strtotime($hofDate)) ?></td>
                        <td>
                            <?php if ($bkWinner): ?>
                                <i class="<?= getHofBadge($bkWinner) ?> me-1"></i>
                                <a href="?page=character/character&name=<?= urlencode($bkWinner) ?>"
                                    class="<?= getHoFColor($bkWinner) ?>"><?= htmlspecialchars($bkWinner) ?></a>
                            <?php else: ?>
                                <span>-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($smWinner): ?>
                                <i class="<?= getHofBadge($smWinner) ?> me-1"></i>
                                <a href="?page=character/character&name=<?= urlencode($smWinner) ?>"
                                    class="<?= getHoFColor($smWinner) ?>"><?= htmlspecialchars($smWinner) ?></a>
                            <?php else: ?>
                                <span>-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($meWinner): ?>
                                <i class="<?= getHofBadge($meWinner) ?> me-1"></i>
                                <a href="?page=character/character&name=<?= urlencode($meWinner) ?>"
                                    class="<?= getHoFColor($meWinner) ?>"><?= htmlspecialchars($meWinner) ?></a>
                            <?php else: ?>
                                <span>-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($mgWinner): ?>
                                <i class="<?= getHofBadge($mgWinner) ?> me-1"></i>
                                <a href="?page=character/character&name=<?= urlencode($mgWinner) ?>"
                                    class="<?= getHoFColor($mgWinner) ?>"><?= htmlspecialchars($mgWinner) ?></a>
                            <?php else: ?>
                                <span>-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php
                }

                if (empty($dates)) {
                    ?>
                    <tr>
                        <td colspan="6" class="text-center">No Hall of Fame winners found</td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>
</div>