<?php
require(__DIR__ . "/../../../config.php");

$stats = statistics_cards();
$accountsFormatted = $stats['accountsFormatted'];
$charactersFormatted = $stats['charactersFormatted'];
$guildsFormatted = $stats['guildsFormatted'];
$onlineFormatted = $stats['onlineFormatted'];

// Get first/next event (will be handled by JavaScript timer)
$firstEvent = reset($blackmu['eventTimers']);
$firstEventKey = key($blackmu['eventTimers']);

// Event image mapping
$eventImages = [
    'br' => 'battle royale.png',
    'bc' => 'blood castle.png',
    'invasions' => 'invasion.png',
];

// Get top 3 rankings for display
$top3Query = mssql_query("SELECT TOP 3 Name, cLevel, Resets FROM Character WHERE CtlCode < 8 ORDER BY Resets DESC, cLevel DESC");
$top3Players = [];
while ($row = mssql_fetch_array($top3Query)) {
    $top3Players[] = $row;
}
?>

<!-- Full-Screen Hero Container (100vh, no scroll) -->
<div class="homepage-fullscreen-hero">
    <!-- Hero Background Image -->
    <div class="hero-bg-image"></div>
    <div class="hero-overlay-dark"></div>
    
    <!-- Topbar exists above this (existing header) -->
    
    <!-- Quick Stats Widget (Top-Left Corner) -->
    <div class="hero-widget hero-quick-stats">
        <div class="widget-title"><i class="fas fa-chart-bar me-2"></i>STATS</div>
        <div class="widget-stat-item">
            <span class="widget-stat-icon"><i class="fas fa-users"></i></span>
            <span class="widget-stat-value"><?= $accountsFormatted ?></span>
        </div>
        <div class="widget-stat-item">
            <span class="widget-stat-icon"><i class="fas fa-user-ninja"></i></span>
            <span class="widget-stat-value"><?= $charactersFormatted ?></span>
        </div>
        <div class="widget-stat-item">
            <span class="widget-stat-icon"><i class="fas fa-building"></i></span>
            <span class="widget-stat-value"><?= $guildsFormatted ?></span>
        </div>
    </div>
    
    <!-- Server Info Widget (Top-Right Corner) -->
    <div class="hero-widget hero-server-info">
        <div class="widget-title"><i class="fas fa-server me-2"></i>SERVER</div>
        <div class="widget-info-item">Exp: <?= $blackmu['experience'] ?></div>
        <div class="widget-info-item">Drops: <?= $blackmu['drops'] ?></div>
        <div class="widget-info-item">Ver: <?= $blackmu['version'] ?></div>
    </div>
    
    <!-- Active Event Card (Below Center - Left) -->
    <div class="event-card hero-event-card" data-event-key="<?= $firstEventKey; ?>">
        <?php
        $eventImage = isset($eventImages[$firstEventKey]) ? $eventImages[$firstEventKey] : null;
        $eventImagePath = $eventImage ? "assets/images/events/" . $eventImage : null;
        ?>
        <?php if ($eventImagePath): ?>
            <div class="event-card-image">
                <img src="<?= $eventImagePath ?>" alt="<?= $firstEvent['name']; ?>" />
            </div>
        <?php else: ?>
            <div class="event-icon"><i class="fas fa-fire"></i></div>
        <?php endif; ?>
        <div class="event-name"><?= $firstEvent['name']; ?></div>
        <div class="event-timer event-<?= $firstEventKey; ?>" data-event-interval="<?= $firstEvent['interval']; ?>"></div>
        <div class="event-status" data-status="upcoming"><i class="fas fa-hourglass-half me-2"></i>Upcoming</div>
        <a href="#!events" class="hero-card-link">View All Events →</a>
    </div>
    
    <!-- Webshop Card (Below Center - Right) -->
    <div class="hero-webshop-card">
        <div class="webshop-card-image">
            <div class="webshop-image-placeholder"><i class="fas fa-shopping-cart"></i></div>
        </div>
        <div class="webshop-card-title">WEBSHOP</div>
        <div class="webshop-quick-links">
            <a href="#!webshop#buyItems" class="webshop-link-item"><i class="fas fa-shopping-cart me-2"></i>Buy Items</a>
            <a href="#!webshop#buyResets" class="webshop-link-item"><i class="fas fa-redo me-2"></i>Buy Resets</a>
            <a href="#!webshop#buyDoubleStats" class="webshop-link-item"><i class="fas fa-bolt me-2"></i>Buy Stats</a>
        </div>
        <a href="#!webshop" class="hero-card-link">View All →</a>
    </div>
    
    <!-- Online Players Bar (Horizontal - Left Side) -->
    <div class="hero-bar-card hero-online-bar">
        <div class="bar-content">
            <span class="bar-icon"><i class="fas fa-circle text-success"></i></span>
            <span class="bar-label">ONLINE:</span>
            <span class="bar-value"><?= $onlineFormatted ?> Players</span>
        </div>
        <a href="#!game#online" class="bar-link">View All Online →</a>
    </div>
    
    <!-- Top 3 Rankings Bar (Horizontal - Centered Bottom) -->
    <div class="hero-bar-card hero-rankings-bar">
        <div class="bar-content">
            <span class="bar-icon"><i class="fas fa-trophy"></i></span>
            <span class="bar-label">TOP 3:</span>
            <?php if (count($top3Players) > 0): ?>
                <span class="rankings-list">
                    <?php foreach ($top3Players as $index => $player): ?>
                        <span class="ranking-item">
                            <?php 
                            $medalIcons = [
                                '<i class="fas fa-medal text-warning"></i>',
                                '<i class="fas fa-medal text-secondary"></i>',
                                '<i class="fas fa-medal" style="color: #cd7f32;"></i>'
                            ];
                            echo $medalIcons[$index];
                            ?> <?= htmlspecialchars($player['Name']) ?> (Lv.<?= $player['cLevel'] ?>)
                        </span>
                    <?php endforeach; ?>
                </span>
            <?php else: ?>
                <span class="bar-value">No rankings available</span>
            <?php endif; ?>
        </div>
        <a href="#!rankings#classes" class="bar-link">View Full Rankings →</a>
    </div>
</div>
