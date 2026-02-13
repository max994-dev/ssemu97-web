<?php
require(__DIR__ . "/../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

// Get server statistics
$stats = statistics_cards();
$accountsFormatted = $stats['accountsFormatted'];
$charactersFormatted = $stats['charactersFormatted'];
$guildsFormatted = $stats['guildsFormatted'];
$onlineFormatted = $stats['onlineFormatted'];
$totalResets = $stats['totalResets'];
$maxResets = $stats['maxResets'];

// Get top 10 players by resets/levels
$top10Query = mssql_query("SELECT TOP 10 Name, cLevel, Resets, Class FROM Character WHERE CtlCode < 8 ORDER BY Resets DESC, cLevel DESC");
$top10Players = [];
while ($row = mssql_fetch_array($top10Query)) {
    $top10Players[] = $row;
}

// Get online players (top 10)
$onlineQuery = mssql_query("SELECT TOP 10 ms.memb___id, c.name, c.cLevel, c.resets, c.Class FROM MEMB_STAT AS ms 
    LEFT JOIN AccountCharacter AS ac ON ms.memb___id = ac.Id 
    LEFT JOIN Character AS c ON ac.GameIDC = c.Name
    WHERE ms.Connectstat=1 AND c.name IS NOT NULL ORDER BY c.resets DESC, c.cLevel DESC");
$onlinePlayers = [];
while ($row = mssql_fetch_array($onlineQuery)) {
    $onlinePlayers[] = $row;
}

// Get upcoming events
$events = [];
foreach ($blackmu['eventTimers'] as $eventKey => $event) {
    $intervals = [];
    if (is_array($event['start'])) {
        foreach ($event['start'] as $event_time) {
            if ($event_time == '00:00') {
                $intervals[] = strtotime('tomorrow ' . $event_time);
            } else {
                $intervals[] = strtotime($event_time);
            }
        }
    } else {
        for ($time = strtotime($event['start']); $time < strtotime('+1 day'); $time += $event['interval'] * 3600) {
            $intervals[] = $time;
        }
    }
    sort($intervals);

    foreach ($intervals as $int) {
        if ($int >= strtotime('now')) {
            $events[$eventKey] = [
                'name' => $event['name'],
                'next_time' => $int,
                'interval' => $event['interval']
            ];
            break;
        }
    }
}

// Sort events by next occurrence time
uasort($events, function ($a, $b) {
    return $a['next_time'] - $b['next_time'];
});

// Get first 5 events
$upcomingEvents = array_slice($events, 0, 5, true);

// Event image mapping
$eventImages = [
    'br' => 'battle royale.png',
    'bc' => 'blood castle.png',
    'invasions' => 'invasion.png',
];
?>

<!-- Homepage Container -->
<div>

    <!-- Hero Image Section -->
    <!-- <section class="hero-section">
        <div class="hero-image-container">
            <img src="<?= asset('images/hero_new.png') ?>" alt="Hero" class="hero-image" />
            <div class="hero-overlay">
                <div class="hero-overlay-content">
                    <img src="<?= asset('images/logo_new.png') ?>" alt="BlackMuHard" class="img-fluid hero-logo" />
                    <p class="hero-description">Experience the ultimate fantasy MMORPG adventure with epic battles,
                        legendary items, and endless possibilities.</p>
                </div>
            </div>
        </div>
    </section> -->

    <!-- Server Statistics Section -->
    <section >
        <div class="container-fluid">
            <div class="row">

                <!-- Right Column: Events -->
                <div class="col-12">
                    <div class="card h-100">
                        <div class="card-header">
                            <span>News</span>
                        </div>
                        <div class="card-body">
                            <?php
                            // Get news/events (placeholder for now - you can fetch from your news system)
                            $eventsList = [
                                ['title' => 'Welcome to our new server', 'author' => 'Daniel', 'date' => '12.05.2023', 'new' => true],
                            ];
                            ?>
                            <?php if (count($eventsList) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-dark mb-0">
                                        <thead>
                                            <tr>
                                                <th>Topic Title</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($eventsList as $event): ?>
                                                <tr>
                                                    <td>
                                                        <?= htmlspecialchars($event['title']) ?> By
                                                        <?= htmlspecialchars($event['author']) ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($event['new']): ?>
                                                            <span class="text-teal">[New]</span>
                                                        <?php endif; ?>
                                                        <?= htmlspecialchars($event['date']) ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                            <?php else: ?>
                                <p class="mb-0">No players online at the moment.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
            </div>

        </div>
    </section>

    


    <!-- Shop & Promotions Section -->
    <!-- <section class="py-5">
        <div class="container-fluid">
            <h2 class="text-center text-uppercase fw-bold mb-4"></h2>
            <div class="row g-4">

                <div class="col-7">
                    <div class="card h-100 webshop-card">
                        <div class="card-body d-flex align-items-center gap-4">

                            <div class="flex-grow-1">
                                <h3 class="mb-2"><i class="fas fa-shopping-cart me-2"></i>Webshop</h3>
                                <p class="mb-3">Get the best items, resets,</p>
                                <p class="mb-3">and upgrades for your character!</p>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="?page=webshop/buyItems" class="btn btn-primary">Buy Items</a>
                                    <a href="?page=webshop/buyResets" class="btn btn-primary">Buy Resets & Stats</a>
                                    <a href="?page=webshop/buyItems" class="btn btn-outline-primary">View All</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-5">
                    <div class="card h-100 market-card">
                        <div class="card-header">
                            <span>Market</span>
                        </div>
                        <div class="card-body">
                            <a href="?page=market/market" class="btn btn-primary">View Market</a>
                        </div>
                </div>
            </div>
        </div>
    </section> -->

</div>

<!-- Event Timer JavaScript -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Update event timers
        function updateEventTimers() {
            document.querySelectorAll('.event-timer-small').forEach(function (timer) {
                var eventTime = timer.getAttribute('data-event-time');
                if (!eventTime) return;

                var eventDate = new Date(eventTime).getTime();
                var now = new Date().getTime();
                var distance = eventDate - now;

                if (distance < 0) {
                    timer.textContent = 'Event Started!';
                    timer.classList.add('event-active');
                    return;
                }

                var days = Math.floor(distance / (1000 * 60 * 60 * 24));
                var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                var seconds = Math.floor((distance % (1000 * 60)) / 1000);

                var timeString = '';
                if (days > 0) timeString += days + 'd ';
                if (hours > 0) timeString += hours + 'h ';
                if (minutes > 0) timeString += minutes + 'm ';
                timeString += seconds + 's';

                timer.textContent = timeString;
            });
        }

        // Update every second
        updateEventTimers();
        setInterval(updateEventTimers, 1000);
    });
</script>