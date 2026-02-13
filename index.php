<?php
session_start();
header("Cache-control: private");

require(__DIR__ . "/config.php");


include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
if (!defined('LANGUAGE_LOADED')) {
	language();
	define('LANGUAGE_LOADED', true);
}

if (!httpsOn()) {
	redirect("https://" . $_SERVER["HTTP_HOST"] . $_SERVER["REQUEST_URI"], 301);
}

$baseUrl = getBaseUrl();
$isBG = $_SERVER["HTTP_CF_IPCOUNTRY"] === 'BG';

// Detect current language for UI (flag, etc.)
$currentLang = 'us';
if (!empty($_SESSION['lang'])) {
	$currentLang = $_SESSION['lang'];
} elseif (!empty($_COOKIE['lang'])) {
	$currentLang = $_COOKIE['lang'];
}

// ==========================================
// AUTO-ROUTING SYSTEM
// ==========================================
include_once(BASE_PATH . "/app/core/router.php");

// Get page path from URL (path-based routing)
$pagePath = getPagePathFromUrl();

// Route to file
$route = routePage($pagePath);
$routeFile = $route['file'];
$routeParams = $route['params'];

// Extract current page path for menu highlighting
$currentPagePath = $pagePath;

?>
<!DOCTYPE html>
<html>

<head>
	<base href="<?= $baseUrl ?>">
	<meta charset="utf-8" />
	<meta name="description" content="<?= $blackmu['site']['description'] ?>" />
	<meta name="keywords"
		content="Mu,Mu Online,MuOnline,Mu Bulgaria, Online,RPG Game,mu servers,online server,top mu servers,online game,best games,BG Server" />
	<meta name="google-site-verification" content="TdD6jFL2Ei87gqnEllW79TBytKN7Qy-7UfD_aa_bDEU" />
	<meta property="fb:app_id" content="1453216038335759" />
	<meta property="og:url" content="<?= $baseUrl ?>" />
	<meta property="og:type" content="website" />
	<meta property="og:image" content="<?= asset('images/logo_new.png') ?>" />
	<meta property="og:image:width" content="1200" />
	<meta property="og:image:height" content="373" />
	<meta property="og:title" content="<?= $blackmu['site']['title'] ?>" />
	<meta property="og:description" content="<?= $blackmu['site']['description'] ?>" />
	<link rel="icon" href="<?= asset('images/favicon.ico') ?>" type="image/gif">

	<link type="text/css" rel="stylesheet" href="<?= asset('css/bootstrap-5.3.8/bootstrap.min.css') ?>" />

	<?php
	static $assetVersions = null;
	if ($assetVersions === null) {
		$assetVersions = cache_get('asset_versions', 3600);
		if ($assetVersions === false) {
			$assetVersions = [
				'theme-reference.css' => filemtime('assets/css/theme-reference.css'),
				'style.css' => filemtime('assets/css/style.css'),
				'jquery-ui-overrides.css' => filemtime('assets/css/jquery-ui-overrides.css'),
				'search-autocomplete.js' => filemtime('assets/js/search-autocomplete.js'),
				'admin-code-form.js' => filemtime('assets/js/admin-code-form.js'),
				'admin-dropdown.js' => filemtime('assets/js/admin-dropdown.js'),
				'user-account-dropdown.js' => filemtime('assets/js/user-account-dropdown.js'),
				'bootstrap.bundle.js' => filemtime('assets/js/bootstrap-5.3.8/bootstrap.bundle.js'),
				'bootstrap-modals.js' => filemtime('assets/js/bootstrap-modals.js'),
				'menu-accordion.js' => filemtime('assets/js/menu-accordion.js'),
				'codes.js' => filemtime('assets/js/codes.js')
			];
			cache_set('asset_versions', $assetVersions, 3600);
		}
	}
	?>
	<link type="text/css" rel="stylesheet"
		href="<?= asset('css/theme-reference.css') ?>?v=<?php echo $assetVersions['theme-reference.css']; ?>" />
	<link type="text/css" rel="stylesheet"
		href="<?= asset('css/style.css') ?>?v=<?php echo $assetVersions['style.css']; ?>" />

	<link type="text/css" rel="stylesheet" href="<?= asset('js/jquery-ui-1.12.1/jquery-ui.min.css') ?>" />
	<link type="text/css" rel="stylesheet"
		href="<?= asset('css/jquery-ui-overrides.css') ?>?v=<?php echo $assetVersions['jquery-ui-overrides.css']; ?>" />
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
	<!-- Load jQuery early so tab content inline scripts can use it -->
	<script src="<?= asset('js/jquery-1.11.3.min.js') ?>" type="text/javascript"></script>

	<title>
		<?= $blackmu['site']['title'] ?>
	</title>
</head>

<body class="<?= $blackmu['hosts']['current']['alias'] ?>">

	<!-- Alert System Container -->
	<div id="alertContainer" class="alert-container"></div>

	<?php
	$cacheKey = 'top10_rankings';
	$cachedRankings = cache_get($cacheKey, 120);
	if ($cachedRankings !== false) {
		$top10Players = $cachedRankings['players'];
		$topGuilds = $cachedRankings['guilds'];
	} else {
		$top10Query = mssql_query("
			SELECT TOP 10 
				c.Name,
				c.cLevel,
				c.Resets,
				c.Class,
				c.pkcount,
				ISNULL(hof.hofWins, 0) AS hofWins,
				ISNULL(ms.ConnectStat, 0) AS status
			FROM Character AS c
			LEFT JOIN (
				SELECT name, COUNT(*) AS hofWins 
				FROM EventWins 
				WHERE event='hof' 
				GROUP BY name
			) AS hof ON hof.name = c.Name
			LEFT JOIN MEMB_STAT AS ms ON ms.memb___id = c.AccountID
			WHERE c.CtlCode < 8
			ORDER BY hofWins DESC, c.Resets DESC, c.cLevel DESC
		");
		$top10Players = [];
		while ($row = mssql_fetch_array($top10Query)) {
			$top10Players[] = $row;
		}

		$guildsQuery = mssql_query("SELECT TOP 10 G_Name, G_Score FROM Guild ORDER BY G_Score DESC");
		$topGuilds = [];
		while ($row = mssql_fetch_array($guildsQuery)) {
			$topGuilds[] = $row;
		}

		cache_set($cacheKey, ['players' => $top10Players, 'guilds' => $topGuilds], 120);
	}

	$cacheKeyEvents = 'upcoming_events';
	$upcomingEvents = cache_get($cacheKeyEvents, 60);
	if ($upcomingEvents === false) {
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
		uasort($events, function ($a, $b) {
			return $a['next_time'] - $b['next_time'];
		});
		$upcomingEvents = array_slice($events, 0, 5, true);
		cache_set($cacheKeyEvents, $upcomingEvents, 60);
	}

	// Prepare menu items with tree structure
	$menuTree = [
		['icon' => '<i class="fas fa-home"></i>', 'label' => 'Home', 'link' => '?page=home', 'children' => []],
		['icon' => '<i class="fas fa-university"></i>', 'label' => text_webbank, 'link' => '?page=webbank', 'children' => []],
	];
	
	// Add Buy VIP only for logged users
	if (logged()) {
		$menuTree[] = ['icon' => '<i class="fas fa-crown text-warning"></i>', 'label' => 'Buy VIP', 'link' => '?page=user/buyVip', 'children' => [], 'badge' => 'NEW'];
		$menuTree[] = ['icon' => '<i class="fas fa-gavel text-success"></i>', 'label' => 'Auction Event', 'link' => '?page=events/auction', 'children' => [], 'badge' => 'NEW'];
	}
	
	$menuTree = array_merge($menuTree, [
		[
			'icon' => '<i class="fas fa-crown"></i>',
			'label' => 'Hall of Fame',
			'link' => '?page=game/hof',
			'children' => [],
		],
		[
			'icon' => '<i class="fas fa-money-bill"></i>',
			'label' => 'Payments',
			'link' => null,
			'children' => [
				['icon' => '<i class="fas fa-wallet"></i>', 'label' => 'EasyPay', 'link' => '?page=user/easypay'],
				['icon' => '<i class="fas fa-credit-card"></i>', 'label' => 'Revolut', 'link' => '?page=user/revolut'],

			]
		],
		[
			'icon' => '<i class="fas fa-trophy"></i>',
			'label' => 'Ranking',
			'link' => null,
			'children' => [
				['icon' => '<i class="fas fa-user-shield"></i>', 'label' => 'Classes', 'link' => '?page=rankings/classes'],
				['icon' => '<i class="fas fa-building"></i>', 'label' => 'Guilds', 'link' => '?page=rankings/guilds'],
				['icon' => '<i class="fas fa-chart-bar"></i>', 'label' => 'Others', 'link' => '?page=rankings/others'],
				['icon' => '<i class="fas fa-user-shield"></i>', 'label' => 'Admin Staff', 'link' => '?page=user/adminStaff'],
				['icon' => '<i class="fas fa-circle text-success"></i>', 'label' => 'Online Users', 'link' => '?page=game/online'],
				['icon' => '<i class="fas fa-ban text-danger"></i>', 'label' => text_banned, 'link' => '?page=moderation/banned'],
				['icon' => '<i class="fas fa-exclamation-triangle text-warning"></i>', 'label' => text_warned, 'link' => '?page=moderation/warned'],
				['icon' => '<i class="fas fa-lock text-info"></i>', 'label' => text_blocked, 'link' => '?page=moderation/blocked'],
			]
		],
		[
			'icon' => '<i class="fas fa-shopping-cart"></i>',
			'label' => text_webshop,
			'link' => null,
			'children' => [
				['icon' => '<i class="fas fa-shopping-cart"></i>', 'label' => 'Buy Items', 'link' => '?page=webshop/buyItems'],
				['icon' => '<i class="fas fa-tools"></i>', 'label' => 'Scrap Items', 'link' => '?page=webshop/scrapSmelter'],
				['icon' => '<i class="fas fa-arrow-up"></i>', 'label' => 'Upgrade Items', 'link' => '?page=webshop/upgradeitem'],
				['icon' => '<i class="fas fa-redo"></i>', 'label' => 'Resets & Stats', 'link' => '?page=webshop/buyResets'],
				['icon' => '<i class="fas fa-pencil-alt"></i>', 'label' => 'Class & Name', 'link' => '?page=webshop/changeName'],
			]
		],
		[
			'icon' => '<i class="fas fa-calendar-alt"></i>',
			'label' => 'Events',
			'link' => null,
			'children' => [
				['icon' => '<i class="fas fa-clock"></i>', 'label' => 'Event Schedule', 'link' => '?page=events/upcoming'],
			]
		],
		[
			'icon' => '<i class="fas fa-shopping-basket"></i>',
			'label' => text_market,
			'link' => null,
			'children' => [
				['icon' => '<i class="fas fa-shopping-basket"></i>', 'label' => 'Market', 'link' => '?page=market/market'],
				['icon' => '<i class="fas fa-plus"></i>', 'label' => 'Add Item', 'link' => '?page=market/additemtomarket'],
				['icon' => '<i class="fas fa-box"></i>', 'label' => 'My Items', 'link' => '?page=market/itemsinmarket'],
			]
		],
		[
			'icon' => '<i class="fas fa-user"></i>',
			'label' => 'My Characters',
			'link' => null,
			'children' => [
				['icon' => '<i class="fas fa-user"></i>', 'label' => 'Overview', 'link' => '?page=characters/characters'],
				['icon' => '<i class="fas fa-plus"></i>', 'label' => 'Add Stats', 'link' => '?page=characters/addstats'],
				['icon' => '<i class="fas fa-redo"></i>', 'label' => 'Reset Char', 'link' => '?page=characters/resetchar'],
				['icon' => '<i class="fas fa-map-marker-alt"></i>', 'label' => 'Teleport', 'link' => '?page=characters/teleport'],
			]
		],
	]);

	// Add conditional webshop items
	if (isset($blackmu['webshop']['buyJewels']['enabled']) && $blackmu['webshop']['buyJewels']['enabled']) {
		$menuTree[7]['children'][] = ['icon' => '<i class="fas fa-gem"></i>', 'label' => 'Buy Jewels', 'link' => '?page=webshop/buyJewels'];
	}
	if (isset($blackmu['webshop']['buyZen']['enabled']) && $blackmu['webshop']['buyZen']['enabled']) {
		$menuTree[7]['children'][] = ['icon' => '<i class="fas fa-coins"></i>', 'label' => 'Buy Zen', 'link' => '?page=webshop/buyZen'];
	}
	$menuTree[7]['children'][] = ['icon' => '<i class="fas fa-bolt"></i>', 'label' => 'Get Ancient Item', 'link' => '?page=webshop/getAncientItem'];
	if (isset($blackmu['getUniqueItem']['enabled']) && $blackmu['getUniqueItem']['enabled']) {
		$menuTree[7]['children'][] = ['icon' => '<i class="fas fa-star"></i>', 'label' => 'Get Unique Item', 'link' => '?page=webshop/getUniqueItem'];
	}
	if (isset($blackmu['getPrestigeItem']['enabled']) && $blackmu['getPrestigeItem']['enabled']) {
		$menuTree[7]['children'][] = ['icon' => '<i class="fas fa-crown"></i>', 'label' => 'Get Prestige Item', 'link' => '?page=webshop/getPrestigeItem'];
	}
	if (isset($blackmu['getGodlikeItem']['enabled']) && $blackmu['getGodlikeItem']['enabled']) {
		$menuTree[7]['children'][] = ['icon' => '<i class="fas fa-gem"></i>', 'label' => 'Get Godlike Item', 'link' => '?page=webshop/getGodlikeItem'];
	}

	// Add user menu if logged in
	if (logged()) {
		$menuTree[] = [
			'icon' => '<i class="fas fa-user-circle"></i>',
			'label' => 'User',
			'link' => null,
			'children' => [
				['icon' => '<i class="fas fa-vote-yea"></i>', 'label' => 'Vote', 'link' => '?page=user/votehere'],
				['icon' => '<i class="fas fa-exchange-alt"></i>', 'label' => 'Stones', 'link' => '?page=user/stones'],
				['icon' => '<i class="fas fa-lock"></i>', 'label' => 'Change Password', 'link' => '?page=user/changepassword'],
			]
		];
	}

	// Add admin menu if admin
	if (is_admin()) {
		$adminChildren = [
			['icon' => '<i class="fas fa-crosshairs"></i>', 'label' => 'Characters', 'link' => '?page=admin/characters'],
		];
		if (admin_code() >= 1) {
			$adminChildren[] = ['icon' => '<i class="fas fa-users"></i>', 'label' => 'Accounts', 'link' => '?page=admin/accounts'];
			$adminChildren[] = ['icon' => '<i class="fas fa-crown text-warning"></i>', 'label' => 'VIP Management', 'link' => '?page=admin/vipManagement'];
			$adminChildren[] = ['icon' => '<i class="fas fa-gavel text-info"></i>', 'label' => 'Auction Admin', 'link' => '?page=admin/auction-admin'];
		}
		if (admin_code() >= 2) {
			$adminChildren[] = ['icon' => '<i class="fas fa-crown"></i>', 'label' => 'Admins', 'link' => '?page=admin/admins'];
		}
		$adminChildren[] = ['icon' => '<i class="fas fa-ban text-danger"></i>', 'label' => text_banned, 'link' => '?page=admin/banned'];
		$adminChildren[] = ['icon' => '<i class="fas fa-exclamation-triangle text-warning"></i>', 'label' => text_warned, 'link' => '?page=admin/warned'];
		if (admin_code() >= 1) {
			$adminChildren[] = ['icon' => '<i class="fas fa-lock text-info"></i>', 'label' => text_blocked, 'link' => '?page=admin/blocked'];
			$adminChildren[] = ['icon' => '<i class="fas fa-circle text-success"></i>', 'label' => text_online, 'link' => '?page=admin/online'];
		}
		if (admin_code() >= 2) {
			$adminChildren[] = ['icon' => '<i class="fas fa-gem"></i>', 'label' => 'Godlike Items', 'link' => '?page=admin/godlikeItems'];
			$adminChildren[] = ['icon' => '<i class="fas fa-star"></i>', 'label' => 'Unique Items', 'link' => '?page=admin/uniqueItems'];
			$adminChildren[] = ['icon' => '<i class="fas fa-crown"></i>', 'label' => 'Prestige Items', 'link' => '?page=admin/prestigeItems'];
			$adminChildren[] = ['icon' => '<i class="fas fa-cog"></i>', 'label' => 'Webbank Items', 'link' => '?page=admin/webbankItems'];
			$adminChildren[] = ['icon' => '<i class="fas fa-clipboard"></i>', 'label' => text_web_logs, 'link' => '?page=admin/weblogs'];
			$adminChildren[] = ['icon' => '<i class="fas fa-cog"></i>', 'label' => text_site_management, 'link' => '?page=admin/siteManagement'];
			$adminChildren[] = ['icon' => '<i class="fas fa-tools"></i>', 'label' => "Item Editor", 'link' => getBaseUrl() . 'tools/item-editor/'];

		}
		$menuTree[] = ['icon' => '<i class="fas fa-cog"></i>', 'label' => text_admin, 'link' => null, 'children' => $adminChildren];
	}

	// Add Content/Links menu (from footer)
	$menuTree[] = [
		'icon' => '<i class="fas fa-info-circle"></i>',
		'label' => text_information,
		'link' => null,
		'children' => [
			['icon' => '<i class="fas fa-shield-alt"></i>', 'label' => text_privacy_policy, 'link' => '?page=content/privacyPolicy'],
			['icon' => '<i class="fas fa-download"></i>', 'label' => text_downloads, 'link' => '?page=content/downloads'],
			['icon' => '<i class="fas fa-chart-line"></i>', 'label' => text_statistics, 'link' => '?page=content/statistics'],
			['icon' => '<i class="fas fa-dragon"></i>', 'label' => text_monster_spawns, 'link' => '?page=content/monsterSpawns'],
			['icon' => '<i class="fas fa-tasks"></i>', 'label' => text_quest_list, 'link' => '?page=content/questList'],
		]
	];

	// Add Community menu
	$menuTree[] = [
		'icon' => '<i class="fas fa-users"></i>',
		'label' => text_community,
		'link' => null,
		'children' => [
			['icon' => '<i class="fab fa-facebook"></i>', 'label' => text_facebook, 'link' => 'https://www.facebook.com/pages/DeviLMu-Easy/520790467991749', 'external' => true],
			['icon' => '<i class="fab fa-discord"></i>', 'label' => text_discord, 'link' => 'https://discord.gg/BPrJh2q', 'external' => true],
			['icon' => '<i class="fab fa-youtube"></i>', 'label' => text_youtube, 'link' => 'https://www.youtube.com/channel/UC5Uq-R9bgdXiM03V1d-60Lw', 'external' => true],
		]
	];

	// Get server statistics for right sidebar
	$stats = statistics_cards();
	$accountsFormatted = $stats['accountsFormatted'];
	$charactersFormatted = $stats['charactersFormatted'];
	$guildsFormatted = $stats['guildsFormatted'];
	$onlineFormatted = $stats['onlineFormatted'];
	$serverUptime = $stats['serverUptime'] ?? 'N/A';

	// Language flags
	$langFlag = 'us';
	if ($currentLang === 'bg') {
		$langFlag = 'bg';
	} elseif ($currentLang === 'es') {
		$langFlag = 'es';
	}
	?>

	<!-- Fixed Hero Image with Logo and Social Buttons -->
	<div class="hero-container position-fixed top-0 start-0 w-100" style="z-index: 1000;">
		<img src="<?= asset('images/hero_new.png') ?>" alt="Banner" class="hero-image w-100">
		<!-- Logo Overlay -->
		<div class="position-absolute start-50 top-50 translate-middle text-center">
			<img src="<?= asset('images/logo_new.png') ?>" alt="BlackMuHard" class="img-fluid hero-logo">
		</div>
		<!-- Mobile Menu Button (Left Side) -->
		<button class="btn btn-dark d-lg-none position-absolute top-0 start-0 m-3" type="button"
			data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar"
			style="z-index: 1001; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0,0,0,0.5);">
			<i class="fas fa-bars fs-5"></i>
		</button>
		<!-- Social Buttons Overlay (Right Side) -->
		<div class="position-absolute top-0 end-0 p-3 d-flex flex-column gap-2">
			<!-- Mobile Right Sidebar Button -->
			<button class="btn btn-dark d-xl-none rounded-circle" type="button" data-bs-toggle="offcanvas"
				data-bs-target="#mobileRightSidebar" aria-controls="mobileRightSidebar"
				style="width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0,0,0,0.5); z-index: 1001;">
				<i class="fas fa-chart-line fs-5"></i>
			</button>
			<a href="https://discord.gg/BPrJh2q" target="_blank" rel="noopener noreferrer"
				class="btn btn-sm btn-dark rounded-circle"
				style="width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0,0,0,0.5);">
				<i class="fab fa-discord fs-5"></i>
			</a>
			<a href="https://www.facebook.com/pages/DeviLMu-Easy/520790467991749" target="_blank"
				rel="noopener noreferrer" class="btn btn-sm btn-primary rounded-circle"
				style="width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0,0,0,0.5);">
				<i class="fab fa-facebook-f fs-5"></i>
			</a>
		</div>
	</div>
	<!-- Spacer to prevent content from going under fixed hero -->
	<div class="hero-spacer" style="height: 200px; flex-shrink: 0;"></div>

	<!-- Mobile Offcanvas Sidebar (Left) -->
	<div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="mobileSidebar"
		aria-labelledby="mobileSidebarLabel">
		<div class="offcanvas-header border-bottom border-secondary">
			<h5 class="offcanvas-title" id="mobileSidebarLabel"><?= text_menu ?></h5>
			<button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"
				aria-label="Close"></button>
		</div>
		<div class="offcanvas-body p-0">
			<div class="left-sidebar-content">
				<!-- Admin Code Form (if admin but not verified) -->
				<?php if (is_admin() && !admin_code()): ?>
					<div class="sidebar-section admin-code-section p-3">
						<div class="menu-title"><?= text_admin_access ?></div>
						<form id="adminCodeFormSidebarMobile" method="post">
							<div class="mb-2">
								<input type="text" class="form-control form-control-sm" name="admin_code"
									id="adminCodeInputSidebarMobile" placeholder="<?= text_enter_admin_code ?>"
									maxlength="10" required autocomplete="off" />
							</div>
							<button type="submit" class="btn btn-primary btn-sm w-100"><?= text_submit ?></button>
						</form>
					</div>
				<?php endif; ?>

				<!-- Login/Register Form -->
				<div class="sidebar-section login-section p-3">
					<?php include 'mods/auth/login.php'; ?>
				</div>

				<!-- Language Selector -->
				<div class="sidebar-section language-section p-3">
					<div class="dropdown">
						<button class="btn btn-sm w-100 dropdown-toggle" type="button" id="languageDropdownMobile"
							data-bs-toggle="dropdown">
							<img src="<?= asset('images/' . $langFlag . '.png') ?>" width="16" height="11" alt=""
								class="me-2" />
							<?= text_language ?>
						</button>
						<ul class="dropdown-menu" aria-labelledby="languageDropdownMobile">
							<li><a class="dropdown-item" href="mods/auth/change_lang.php?lang=bg" data-lang="bg">
									<img src="<?= asset('images/bg.png') ?>" width="20" height="14" alt=""
										class="me-2" /><?= text_bulgarian ?></a></li>
							<li><a class="dropdown-item" href="mods/auth/change_lang.php?lang=us" data-lang="us">
									<img src="<?= asset('images/us.png') ?>" width="20" height="14" alt=""
										class="me-2" /><?= text_english ?></a></li>
							<li><a class="dropdown-item" href="mods/auth/change_lang.php?lang=es" data-lang="es">
									<img src="<?= asset('images/es.png') ?>" width="20" height="14" alt=""
										class="me-2" /><?= text_spanish ?></a></li>
						</ul>
					</div>
				</div>

				<!-- Menu Items -->
				<div class="sidebar-section menu-section p-3">
					<div class="menu-title"><?= text_menu ?></div>
					<ul class="sidebar-menu tree-menu">
						<?php
						foreach ($menuTree as $item) {
							renderMenuItem($item, $currentPagePath);
						}
						?>
					</ul>
				</div>

				<!-- Rankings -->
				<div class="sidebar-section rankings-section p-3">
					<div class="menu-title">TOP 10</div>
					<div class="rankings-content">
						<!-- Top Players -->
						<div class="ranking-group mb-3">
							<div class="ranking-subtitle">Players</div>
							<?php if (count($top10Players) > 0): ?>
								<table class="table table-sm table-dark mb-0">
									<thead>
										<tr>
											<th>#</th>
											<th>On</th>
											<th>PK</th>
											<th>Name</th>
											<th>RR</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($top10Players as $index => $player): ?>
											<tr>
												<td><?= $index + 1 ?></td>
												<td>
													<?php
													if (char_online($player['Name'])) {
														$class = 'fa-circle text-success';
													} else {
														$class = 'fa-circle text-danger';
													}
													?>
													<span class="badge"
														title="Status: <?= char_online($player['Name']) ? 'Online' : 'Offline' ?>">
														<i class="fas <?= $class ?>"></i>
													</span>
												</td>
												<td>
													<?php
													$pkCount = isset($player['pkcount']) ? (int) $player['pkcount'] : 0;
													if ($pkCount >= 50): ?>
														<span class="badge" title="PK <?= $pkCount ?>+">
															<i class="fas fa-skull-crossbones"></i>
														</span>
													<?php elseif ($pkCount >= 20): ?>
														<span class="badge" title="PK <?= $pkCount ?>">
															<i class="fas fa-gavel"></i>
														</span>
													<?php elseif ($pkCount >= 1): ?>
														<span class="badge" title="PK <?= $pkCount ?>">
															<i class="fas fa-crosshairs"></i>
														</span>
													<?php else: ?>
														<span class="badge" title="No PK">
															<i class=""></i>
														</span>
													<?php endif; ?>
												</td>
												<td>
													<i class="<?= getHofBadge($player['Name']) ?> me-1"></i>
													<a href="?page=character/character&name=<?= urlencode($player['Name']) ?>"
														class="<?= getHoFColor($player['Name']) ?> character-link"><?= htmlspecialchars($player['Name']) ?></a>
												</td>
												<td><?= $player['Resets'] ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							<?php else: ?>
								<p class="small mb-0">No rankings available</p>
							<?php endif; ?>
						</div>

						<!-- Top Guilds -->
						<div class="ranking-group">
							<div class="ranking-subtitle">Guilds</div>
							<?php if (count($topGuilds) > 0): ?>
								<table class="table table-sm table-dark mb-0">
									<thead>
										<tr>
											<th>#</th>
											<th>Name</th>
											<th>Score</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($topGuilds as $index => $guild): ?>
											<tr>
												<td><?= $index + 1 ?></td>
												<td><a href="?page=guild/guild&name=<?= urlencode($guild['G_Name']) ?>"
														class="guild-link">
														<?= htmlspecialchars($guild['G_Name']) ?></a>
												</td>
												<td><?= number_format($guild['G_Score']) ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							<?php else: ?>
								<p class="small mb-0">No guilds available</p>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Mobile Offcanvas Sidebar (Right) -->
	<div class="offcanvas offcanvas-end d-xl-none" tabindex="-1" id="mobileRightSidebar"
		aria-labelledby="mobileRightSidebarLabel">
		<div class="offcanvas-header border-bottom border-secondary">
			<h5 class="offcanvas-title" id="mobileRightSidebarLabel">SERVER STATISTICS</h5>
			<button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"
				aria-label="Close"></button>
		</div>
		<div class="offcanvas-body p-0">
			<div class="right-sidebar-content">
				<!-- Server Statistics -->
				<div class="sidebar-section stats-section p-3">
					<div class="menu-title">SERVER STATISTICS</div>
					<div class="stats-list">
						<div class="stat-item">
							<i class="fas fa-star stat-icon"></i>
							<span class="stat-label">EXP:</span>
							<span class="stat-value">
								<?= $blackmu['experience'] ?>
							</span>
						</div>
						<div class="stat-item">
							<i class="fas fa-gem stat-icon"></i>
							<span class="stat-label">Drops:</span>
							<span class="stat-value text-warning"><?= $blackmu['drops'] ?></span>
						</div>
						<div class="stat-item">
							<i class="fas fa-users stat-icon"></i>
							<span class="stat-label">Online:</span>
							<span class="stat-value text-info"><?= $onlineFormatted ?></span>
						</div>
						<div class="stat-item">
							<i class="fas fa-user stat-icon"></i>
							<span class="stat-label">Accounts:</span>
							<span class="stat-value text-success"><?= $accountsFormatted ?></span>
						</div>
						<div class="stat-item">
							<i class="fas fa-user-ninja stat-icon"></i>
							<span class="stat-label">Characters:</span>
							<span class="stat-value"><?= $charactersFormatted ?></span>
						</div>
						<div class="stat-item">
							<i class="fas fa-building stat-icon"></i>
							<span class="stat-label">Guilds:</span>
							<span class="stat-value"><?= $guildsFormatted ?></span>
						</div>
						<div class="stat-item">
							<i class="fas fa-redo stat-icon"></i>
							<span class="stat-label">Max Resets:</span>
							<span class="stat-value"><?= getMaxResets() ?></span>
						</div>
						<div class="stat-item">
							<i class="fas fa-clock stat-icon"></i>
							<span class="stat-label">Online since: </span>
							<span class="stat-value"><?= $serverUptime ?></span>
						</div>
					</div>
				</div>
				<!-- Events -->
				<div class="sidebar-section events-section p-3">
					<div class="menu-title">UPCOMING EVENTS</div>
					<?php if (count($upcomingEvents) > 0): ?>
						<div class="events-list">
							<?php foreach ($upcomingEvents as $eventKey => $event):
								// Calculate all schedule times for this event
								$eventConfig = $blackmu['eventTimers'][$eventKey];
								$scheduleTimes = [];
								if (is_array($eventConfig['start'])) {
									foreach ($eventConfig['start'] as $event_time) {
										$scheduleTimes[] = $event_time;
									}
								} else {
									for ($time = strtotime($eventConfig['start']); $time < strtotime('+1 day'); $time += $eventConfig['interval'] * 3600) {
										$scheduleTimes[] = date('H:i', $time);
									}
								}
								$scheduleText = implode(', ', $scheduleTimes);
								?>
								<div class="event-item" data-bs-toggle="popover" data-bs-trigger="hover" data-bs-placement="top"
									data-bs-html="true"
									data-bs-content="<strong>Schedule:</strong><br><?= htmlspecialchars($scheduleText) ?><br><strong>Interval:</strong> <?= $eventConfig['interval'] ?>h">
									<div class="event-name"><?= htmlspecialchars(strip_tags($event['name'])) ?></div>
									<div class="event-timer event-<?= $eventKey ?>"
										data-event-interval="<?= $event['interval'] ?>"
										data-next-time="<?= $event['next_time'] ?>"></div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php else: ?>
						<p class="small mb-0">No upcoming events</p>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>

	<div class="three-column-layout">
		<!-- Left Sidebar (Desktop) -->
		<div class="left-sidebar d-none d-lg-block position-sticky">
			<!-- Admin Code Form (if admin but not verified) -->
			<?php if (is_admin() && !admin_code()): ?>
				<div class="sidebar-section admin-code-section">
					<div class="menu-title"><?= text_admin_access ?></div>
					<form id="adminCodeFormSidebar" method="post">
						<div class="mb-2">
							<input type="text" class="form-control form-control-sm" name="admin_code"
								id="adminCodeInputSidebar" placeholder="<?= text_enter_admin_code ?>" maxlength="10"
								required autocomplete="off" />
						</div>
						<button type="submit" class="btn btn-primary btn-sm w-100"><?= text_submit ?></button>
					</form>
				</div>
			<?php endif; ?>

			<!-- Login/Register Form -->
			<div class="sidebar-section login-section">
				<?php include 'mods/auth/login.php'; ?>
			</div>

			<!-- Language Selector -->
			<div class="sidebar-section language-section">
				<div class="dropdown">
					<button class="btn btn-sm w-100 dropdown-toggle" type="button" id="languageDropdown"
						data-bs-toggle="dropdown">
						<img src="<?= asset('images/' . $langFlag . '.png') ?>" width="16" height="11" alt=""
							class="me-2" />
						<?= text_language ?>
					</button>
					<ul class="dropdown-menu" aria-labelledby="languageDropdown">
						<li><a class="dropdown-item" href="mods/auth/change_lang.php?lang=bg" data-lang="bg">
								<img src="<?= asset('images/bg.png') ?>" width="20" height="14" alt=""
									class="me-2" /><?= text_bulgarian ?></a></li>
						<li><a class="dropdown-item" href="mods/auth/change_lang.php?lang=us" data-lang="us">
								<img src="<?= asset('images/us.png') ?>" width="20" height="14" alt=""
									class="me-2" /><?= text_english ?></a></li>
						<li><a class="dropdown-item" href="mods/auth/change_lang.php?lang=es" data-lang="es">
								<img src="<?= asset('images/es.png') ?>" width="20" height="14" alt=""
									class="me-2" /><?= text_spanish ?></a></li>
					</ul>
				</div>
			</div>

			<!-- Menu Items -->
			<div class="sidebar-section menu-section">
				<div class="menu-title"><?= text_menu ?></div>
				<ul class="sidebar-menu tree-menu">
					<?php
					function renderMenuItem($item, $currentPagePath)
					{
						$hasChildren = !empty($item['children']);
						$isActive = false;
						if ($item['link']) {
							// Extract page parameter from link
							$linkQuery = parse_url($item['link'], PHP_URL_QUERY);
							parse_str($linkQuery, $linkParams);
							$linkPath = isset($linkParams['page']) ? $linkParams['page'] : '';

							if ($item['link'] === '?page=home' && (empty($currentPagePath) || $currentPagePath === 'home')) {
								$isActive = true;
							} elseif ($linkPath && ($currentPagePath === $linkPath || strpos($currentPagePath, $linkPath . '/') === 0)) {
								$isActive = true;
							}
						}
						$isOpen = false;
						if ($hasChildren) {
							// Check if any child is active
							foreach ($item['children'] as $child) {
								if ($child['link']) {
									$childQuery = parse_url($child['link'], PHP_URL_QUERY);
									parse_str($childQuery, $childParams);
									$childPath = isset($childParams['page']) ? $childParams['page'] : '';
									if ($childPath && ($currentPagePath === $childPath || strpos($currentPagePath, $childPath . '/') === 0)) {
										$isOpen = true;
										$isActive = true;
										break;
									}
								}
							}
						}
						?>
						<li
							class="menu-item <?= $hasChildren ? 'has-children' : '' ?> <?= $isOpen ? 'open' : '' ?> <?= $isActive ? 'active' : '' ?>">
							<?php if ($hasChildren): ?>
								<span class="menu-parent-toggle" data-toggle="submenu">
									<span class="menu-icon"><?= $item['icon'] ?></span>
									<span class="menu-label"><?= $item['label'] ?></span>
									<i class="fas fa-chevron-down menu-arrow"></i>
								</span>
								<ul class="submenu <?= $isOpen ? 'show' : '' ?>">
									<?php foreach ($item['children'] as $child): ?>
										<?php
										$childActive = $child['link'] && strpos($_SERVER['REQUEST_URI'], $child['link']) !== false;
										?>
										<li class="submenu-item <?= $childActive ? 'active' : '' ?>">
											<a href="<?= $child['link'] ?>" class="submenu-link" <?= isset($child['external']) && $child['external'] ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
												<span class="submenu-icon"><?= $child['icon'] ?></span>
												<span class="submenu-label"><?= $child['label'] ?></span>
											</a>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php else: ?>
								<a href="<?= $item['link'] ?>" class="menu-link">
									<span class="menu-icon"><?= $item['icon'] ?></span>
									<span class="menu-label">
										<?= $item['label'] ?>
										<?php if (isset($item['badge'])): ?>
											<span class="new-badge"><?= $item['badge'] ?></span>
										<?php endif; ?>
									</span>
								</a>
							<?php endif; ?>
						</li>
						<?php
					}
					foreach ($menuTree as $item) {
						renderMenuItem($item, $currentPagePath);
					}
					?>
				</ul>
			</div>

			<!-- Rankings -->
			<div class="sidebar-section rankings-section">
				<div class="menu-title">TOP 10</div>
				<div class="rankings-content">
					<!-- Top Players -->
					<div class="ranking-group mb-3">
						<div class="ranking-subtitle">Players</div>
						<?php if (count($top10Players) > 0): ?>
							<table class="table table-sm table-dark mb-0">
								<thead>
									<tr>
										<th>#</th>
										<th>On</th>
										<th>PK</th>
										<th>Name</th>
										<th>RR</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($top10Players as $index => $player): ?>
										<tr>
											<td><?= $index + 1 ?></td>
											<td>
												<?php
												if (char_online($player['Name'])) {
													$class = 'fa-circle text-success';
												} else {
													$class = 'fa-circle text-danger';
												}
												?>
												<span class="badge"
													title="Status: <?= char_online($player['Name']) ? 'Online' : 'Offline' ?>">
													<i class="fas <?= $class ?>"></i>
												</span>
											</td>
											<td>
												<?php
												$pkCount = isset($player['pkcount']) ? (int) $player['pkcount'] : 0;
												if ($pkCount >= 50): ?>
													<span class="badge" title="PK <?= $pkCount ?>+">
														<i class="fas fa-skull-crossbones"></i>
													</span>
												<?php elseif ($pkCount >= 20): ?>
													<span class="badge" title="PK <?= $pkCount ?>">
														<i class="fas fa-gavel"></i>
													</span>
												<?php elseif ($pkCount >= 1): ?>
													<span class="badge" title="PK <?= $pkCount ?>">
														<i class="fas fa-crosshairs"></i>
													</span>
												<?php else: ?>
													<span class="badge" title="No PK">
														<i class=""></i>
													</span>
												<?php endif; ?>
											</td>
											<td>
												<i class="<?= getHofBadge($player['Name']) ?> me-1"></i>
												<a href="?page=character/character&name=<?= urlencode($player['Name']) ?>"
													class="<?= getHoFColor($player['Name']) ?> character-link"><?= htmlspecialchars($player['Name']) ?></a>
											</td>
											<td><?= $player['Resets'] ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php else: ?>
							<p class="small mb-0">No rankings available</p>
						<?php endif; ?>
					</div>

					<!-- Top Guilds -->
					<div class="ranking-group">
						<div class="ranking-subtitle">Guilds</div>
						<?php if (count($topGuilds) > 0): ?>
							<table class="table table-sm table-dark mb-0">
								<thead>
									<tr>
										<th>#</th>
										<th>Name</th>
										<th>Score</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($topGuilds as $index => $guild): ?>
										<tr>
											<td><?= $index + 1 ?></td>
											<td><a href="?page=guild/guild&name=<?= urlencode($guild['G_Name']) ?>"
													class="guild-link">
													<?= htmlspecialchars($guild['G_Name']) ?></a>
											</td>
											<td><?= number_format($guild['G_Score']) ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php else: ?>
							<p class="small mb-0">No guilds available</p>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
		<!-- Spacer to prevent content from scrolling under hero -->
		<!-- <div style="height: 200px; flex-shrink: 0;"></div> -->

		<!-- Main Content -->
		<div class="main-content flex-grow-1">
			<?php
			$cacheKeyHof = 'hof_winners';
			$hofWinners = cache_get($cacheKeyHof, 300);
			$hofDate = null;


			if ($hofWinners === false) {
				// Convert date to string format in SQL to avoid parsing issues
				$hofQuery = mssql_query("SELECT CONVERT(VARCHAR(23), MAX(date), 121) as date FROM EventWins WHERE event='hof'");
				if ($hofQuery) {
					$hofRow = mssql_fetch_assoc($hofQuery);
					if ($hofRow && isset($hofRow['date']) && $hofRow['date'] !== null && $hofRow['date'] !== '') {
						$hofDate = $hofRow['date'];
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
					} else {
						$hofDate = null;
					}
				}

				$hofActive = false;
				if ($hofDate) {
					$hofTimestamp = strtotime($hofDate);
					if ($hofTimestamp !== false) {
						$daysSinceHof = (time() - $hofTimestamp) / (60 * 60 * 24);
						if ($daysSinceHof <= 7) {
							$hofActive = true;
						}
					}
				}

				$hofWinners = [];
				if ($hofActive && $hofDate) {
					$hofDateEscaped = str_replace("'", "''", $hofDate);
					$hofWinnersQuery = mssql_query("
						SELECT c.name, c.class, ISNULL(winCounts.totalWins, 0) as totalWins 
						FROM EventWins as ew
						INNER JOIN Character as c ON c.name = ew.name
						LEFT JOIN (
							SELECT name, COUNT(*) as totalWins 
							FROM EventWins 
							WHERE event='hof' 
							GROUP BY name
						) AS winCounts ON winCounts.name = ew.name
						WHERE ew.date >= '$hofDateEscaped' AND ew.event='hof' AND c.ctlcode < '8'
						ORDER BY winCounts.totalWins DESC, c.name ASC
					");

					$seenClasses = array();
					if ($hofWinnersQuery && mssql_num_rows($hofWinnersQuery) > 0) {
						while ($winner = mssql_fetch_assoc($hofWinnersQuery)) {
							$baseClass = getCharacterBaseClass($winner['class']);
							if ($baseClass && !in_array($baseClass, $seenClasses)) {
								$seenClasses[] = $baseClass;
								$hofWinners[] = $winner;
								if (count($hofWinners) >= 5) {
									break;
								}
							}
						}
					}
				}
				cache_set($cacheKeyHof, $hofWinners, 300);

				$hofDateCache = cache_get('hof_date', 300);
				if ($hofDateCache === false) {
					cache_set('hof_date', $hofDate, 300);
				} else {
					$hofDate = $hofDateCache;
				}
			} else {
				$hofDateCache = cache_get('hof_date', 300);
				if ($hofDateCache !== false) {
					$hofDate = $hofDateCache;
				}
			}

			if (!empty($hofWinners)) {
				?>
				<div class="card mb-4 border-0 hof-card">
					<div class="card-header text-center">
						<h6 class="mb-0">
							<i class="fas fa-trophy me-2"></i>Hall of Fame - <?= date('jS M Y', strtotime($hofDate)) ?>
						</h6>
					</div>
					<div class="card-body">
						<div class="row d-flex justify-content-center">
							<?php foreach ($hofWinners as $winner):
								$class = getCharacterBaseClass($winner['class']);
								$rank = min($winner['totalWins'], 5);
								$name = $winner['name'];
								$characterImage = getCharacterImage($winner['class'], true);
								?>
								<div class="col-6 col-md-4 col-lg-3 d-flex justify-content-center">
									<div class="card text-center p-4">
										<div class="hof-character-head-container mt-2">
											<img src="<?= asset($characterImage) ?>" alt="<?= $class ?>"
												class="hof-character-head" />
										</div>
										<div>
											<i class="<?= getHofBadge($name) ?> me-1"></i>
											<a href="?page=character/character&name=<?= urlencode($name) ?>"
												class="<?= getHoFColor($name) ?> fw-bold">
												<?= htmlspecialchars($name) ?>
											</a>
										</div>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
				<?php
			}
			?>

			<?php
			// Include the routed file
			if (file_exists($routeFile)) {
				include $routeFile;
			} else {
				echo '<div class="alert alert-danger">';
				echo '<h5>Page not found</h5>';
				echo '<p><strong>Requested path:</strong> ' . htmlspecialchars($pagePath) . '</p>';
				echo '<p><strong>Resolved file:</strong> ' . htmlspecialchars($routeFile) . '</p>';
				echo '<p><strong>File exists:</strong> ' . (file_exists($routeFile) ? 'Yes' : 'No') . '</p>';
				echo '</div>';
			}
			?>
		</div>

		<!-- Right Sidebar -->
		<div class="right-sidebar d-none d-xl-block position-sticky">
			<!-- Server Statistics -->
			<div class="sidebar-section stats-section">
				<div class="menu-title">SERVER STATISTICS</div>
				<div class="stats-list">
					<div class="stat-item">
						<i class="fas fa-star stat-icon"></i>
						<span class="stat-label">EXP:</span>
						<span class="stat-value">
							<?= $blackmu['experience'] ?>
						</span>
					</div>
					<div class="stat-item">
						<i class="fas fa-gem stat-icon"></i>
						<span class="stat-label">Drops:</span>
						<span class="stat-value text-warning"><?= $blackmu['drops'] ?></span>
					</div>


					<div class="stat-item">
						<i class="fas fa-users stat-icon"></i>
						<span class="stat-label">Online:</span>
						<span class="stat-value text-info"><?= $onlineFormatted ?></span>
					</div>
					<div class="stat-item">
						<i class="fas fa-user stat-icon"></i>
						<span class="stat-label">Accounts:</span>
						<span class="stat-value text-success"><?= $accountsFormatted ?></span>
					</div>
					<div class="stat-item">
						<i class="fas fa-user-ninja stat-icon"></i>
						<span class="stat-label">Characters:</span>
						<span class="stat-value"><?= $charactersFormatted ?></span>
					</div>
					<div class="stat-item">
						<i class="fas fa-building stat-icon"></i>
						<span class="stat-label">Guilds:</span>
						<span class="stat-value"><?= $guildsFormatted ?></span>
					</div>
					<div class="stat-item">
						<i class="fas fa-redo stat-icon"></i>
						<span class="stat-label">Max Resets:</span>
						<span class="stat-value"><?= getMaxResets() ?></span>
					</div>
					<div class="stat-item">
						<i class="fas fa-clock stat-icon"></i>
						<span class="stat-label">Online since: </span>
						<span class="stat-value"><?= $serverUptime ?></span>
					</div>

				</div>
			</div>
			<!-- Events -->
			<div class="sidebar-section events-section">
				<div class="menu-title">UPCOMING EVENTS</div>
				<?php if (count($upcomingEvents) > 0): ?>
					<div class="events-list">
						<?php foreach ($upcomingEvents as $eventKey => $event):
							// Calculate all schedule times for this event
							$eventConfig = $blackmu['eventTimers'][$eventKey];
							$scheduleTimes = [];
							if (is_array($eventConfig['start'])) {
								foreach ($eventConfig['start'] as $event_time) {
									$scheduleTimes[] = $event_time;
								}
							} else {
								for ($time = strtotime($eventConfig['start']); $time < strtotime('+1 day'); $time += $eventConfig['interval'] * 3600) {
									$scheduleTimes[] = date('H:i', $time);
								}
							}
							$scheduleText = implode(', ', $scheduleTimes);
							?>
							<div class="event-item" data-bs-toggle="popover" data-bs-trigger="hover" data-bs-placement="left"
								data-bs-html="true"
								data-bs-content="<strong>Schedule:</strong><br><?= htmlspecialchars($scheduleText) ?><br><strong>Interval:</strong> <?= $eventConfig['interval'] ?>h">
								<div class="event-name"><?= htmlspecialchars(strip_tags($event['name'])) ?></div>
								<div class="event-timer event-<?= $eventKey ?>" data-event-interval="<?= $event['interval'] ?>"
									data-next-time="<?= $event['next_time'] ?>"></div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php else: ?>
					<p class="small mb-0">No upcoming events</p>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<?php include 'mods/auth/registerForm.php'; ?>


	<!-- jQuery already loaded in head -->
	<script src="<?= asset('js/jquery.countdown.min.js') ?>" type="text/javascript"></script>
	<script src="<?= asset('js/jquery-ui-1.12.1/jquery-ui.min.js') ?>" type="text/javascript"></script>
	<script src="<?= asset('js/search-autocomplete.js') ?>?v=<?php echo $assetVersions['search-autocomplete.js']; ?>"
		type="text/javascript"></script>
	<script src="<?= asset('js/admin-code-form.js') ?>?v=<?php echo $assetVersions['admin-code-form.js']; ?>"
		type="text/javascript"></script>
	<script src="<?= asset('js/admin-dropdown.js') ?>?v=<?php echo $assetVersions['admin-dropdown.js']; ?>"
		type="text/javascript"></script>
	<script
		src="<?= asset('js/user-account-dropdown.js') ?>?v=<?php echo $assetVersions['user-account-dropdown.js']; ?>"
		type="text/javascript"></script>
	<script
		src="<?= asset('js/bootstrap-5.3.8/bootstrap.bundle.js') ?>?v=<?php echo $assetVersions['bootstrap.bundle.js']; ?>"
		type="text/javascript"></script>
	<script src="<?= asset('js/bootstrap-modals.js') ?>?v=<?php echo $assetVersions['bootstrap-modals.js']; ?>"
		type="text/javascript"></script>
	<script src="<?= asset('js/menu-accordion.js') ?>?v=<?php echo $assetVersions['menu-accordion.js']; ?>"
		type="text/javascript"></script>
	<script src="<?= asset('js/codes.js') ?>?v=<?php echo $assetVersions['codes.js']; ?>"
		type="text/javascript"></script>

	<script>
		(function (i, s, o, g, r, a, m) {
			i['GoogleAnalyticsObject'] = r;
			i[r] = i[r] || function () {
				(i[r].q = i[r].q || []).push(arguments)
			}, i[r].l = 1 * new Date();
			a = s.createElement(o),
				m = s.getElementsByTagName(o)[0];
			a.async = 1;
			a.src = g;
			m.parentNode.insertBefore(a, m)
		})(window, document, 'script', 'https://www.google-analytics.com/analytics.js', 'ga');

		ga('create', 'UA-86136552-1', 'auto');
		ga('send', 'pageview');
	</script>

	<!-- Alert System -->
	<script>
		// Global alert function
		function showAlert(type, message, duration = 5000) {
			type = type || 'info';
			duration = duration || 5000;

			var alertContainer = document.getElementById('alertContainer');
			if (!alertContainer) {
				alertContainer = document.createElement('div');
				alertContainer.id = 'alertContainer';
				alertContainer.className = 'alert-container';
				document.body.appendChild(alertContainer);
			}

			var alertId = 'alert-' + Date.now();
			var alertClass = 'alert-' + type;
			var iconMap = {
				'success': 'fa-check-circle',
				'info': 'fa-info-circle',
				'warning': 'fa-exclamation-triangle',
				'danger': 'fa-times-circle'
			};
			var icon = iconMap[type] || iconMap['info'];

			var alertHtml = '<div id="' + alertId + '" class="alert-item ' + alertClass + '">' +
				'<div class="alert-content">' +
				'<i class="fas ' + icon + ' alert-icon"></i>' +
				'<span class="alert-message">' + escapeHtml(message) + '</span>' +
				'<button class="alert-close" onclick="closeAlert(\'' + alertId + '\')"><i class="fas fa-times"></i></button>' +
				'</div>' +
				'</div>';

			alertContainer.insertAdjacentHTML('beforeend', alertHtml);
			var alertElement = document.getElementById(alertId);
			setTimeout(function () {
				alertElement.classList.add('show');
			}, 10);

			if (duration > 0) {
				setTimeout(function () {
					closeAlert(alertId);
				}, duration);
			}
		}

		function closeAlert(alertId) {
			var alertElement = document.getElementById(alertId);
			if (alertElement) {
				alertElement.classList.remove('show');
				setTimeout(function () {
					if (alertElement.parentNode) {
						alertElement.parentNode.removeChild(alertElement);
					}
				}, 300);
			}
		}

		function escapeHtml(text) {
			var map = {
				'&': '&amp;',
				'<': '&lt;',
				'>': '&gt;',
				'"': '&quot;',
				"'": '&#039;'
			};
			return text.replace(/[&<>"']/g, function (m) { return map[m]; });
		}
	</script>

	<!-- Sidebar JavaScript -->
	<script>
		document.addEventListener('DOMContentLoaded', function () {
			// Admin code form handler (desktop sidebar)
			$('#adminCodeFormSidebar').on('submit', function (e) {
				e.preventDefault();
				var form = $(this);
				var input = $('#adminCodeInputSidebar');
				var code = input.val();

				$.post('mods/admin/admin_code.php', {
					admin_code: code
				}, function (data) {
					var response = typeof data === 'string' ? JSON.parse(data) : data;
					if (response && response.code === 'ok') {
						showAlert('success', 'Admin code accepted!');
						// Reload login section to update menu
						setTimeout(function () {
							$.get(window.location.href, function (html) {
								var $response = $(html);
								var $newLoginSection = $response.find('.login-section');
								var $newAdminSection = $response.find('.admin-code-section');
								var $newMenuSection = $response.find('.menu-section');
								if ($newLoginSection.length) {
									$('.login-section').replaceWith($newLoginSection);
								}
								if ($newAdminSection && $newAdminSection.length) {
									$('.admin-code-section').replaceWith($newAdminSection);
								} else {
									$('.admin-code-section').remove();
								}
								if ($newMenuSection.length) {
									$('.menu-section').replaceWith($newMenuSection);
									if (typeof initTreeMenu === 'function') {
										initTreeMenu();
									}
								}
							});
						}, 500);
					} else {
						showAlert('danger', response.message || 'Invalid admin code');
					}
				}, 'json').fail(function () {
					showAlert('danger', 'Error verifying admin code');
				});
			});

			// Admin code form handler (mobile sidebar)
			$('#adminCodeFormSidebarMobile').on('submit', function (e) {
				e.preventDefault();
				var form = $(this);
				var input = $('#adminCodeInputSidebarMobile');
				var code = input.val();

				$.post('mods/admin/admin_code.php', {
					admin_code: code
				}, function (data) {
					var response = typeof data === 'string' ? JSON.parse(data) : data;
					if (response && response.code === 'ok') {
						showAlert('success', 'Admin code accepted!');
						// Close mobile sidebar and reload page
						var offcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('mobileSidebar'));
						if (offcanvas) {
							offcanvas.hide();
						}
						setTimeout(function () {
							window.location.reload();
						}, 500);
					} else {
						showAlert('danger', response.message || 'Invalid admin code');
						input.val('');
					}
				}).fail(function () {
					showAlert('danger', 'Error submitting admin code');
				});
			});

			// Sidebar login form handler - AJAX submission using $.post
			$(document).on('submit', '#loginForm', function (e) {
				e.preventDefault();
				var form = $(this);

				$.post('mods/auth/login.php', form.serialize(), function (response) {
					if (typeof response === 'string') {
						try {
							response = JSON.parse(response);
						} catch (e) {
							showAlert('danger', 'An error occurred. Please try again.');
							return;
						}
					}

					if (response && response.code === 'ok') {
						// Login successful - reload page
						showAlert('success', 'Login successful!');
						setTimeout(function () {
							window.location.reload();
						}, 500);
					} else {
						var msg = (response && response.message) ? response.message : 'Login failed';
						showAlert('danger', msg);
					}
				}, 'json').fail(function (xhr) {
					var msg = 'An error occurred. Please try again.';
					try {
						var response = JSON.parse(xhr.responseText);
						if (response.message) msg = response.message;
					} catch (e) { }
					showAlert('danger', msg);
				});
			});

			// Logout form handler - AJAX submission using $.post
			$(document).on('submit', '#logoutForm', function (e) {
				e.preventDefault();
				var form = $(this);

				$.post('mods/auth/logout.php', form.serialize() + '&ajax=1', function (response) {
					if (typeof response === 'string') {
						try {
							response = JSON.parse(response);
						} catch (e) {
							window.location.reload();
							return;
						}
					}

					if (response && response.code === 'ok') {
						// Reload page to show login form
						window.location.reload();
					}
				}, 'json').fail(function () {
					// On error, reload anyway
					window.location.reload();
				});
			});

			// Account selection handler (for multiple accounts)
			$(document).on('click', '.selectAccount', function (e) {
				e.preventDefault();
				var userId = $(this).data('user-id');
				$('#selectAccountForm input[name="userId"]').val(userId);

				$.post('mods/auth/selectAccount.php', {
					userId: userId
				}, function (data) {
					var response = typeof data === 'string' ? JSON.parse(data) : data;
					if (response && response.code === 'ok') {
						// Reload login section to show user info
						$.get(window.location.href, function (html) {
							var $response = $(html);
							var $newLoginSection = $response.find('.login-section');
							if ($newLoginSection.length) {
								$('.login-section').replaceWith($newLoginSection);
								// Also update menu if user/admin menus should appear
								var $newMenuSection = $response.find('.menu-section');
								if ($newMenuSection.length) {
									$('.menu-section').replaceWith($newMenuSection);
									// Re-initialize tree menu
									initTreeMenu();
								}
							}
						});
					} else {
						showAlert('danger', response.message || 'Error selecting account');
					}
				}, 'json');
			});

			// Close mobile sidebar when menu link is clicked
			document.querySelectorAll('#mobileSidebar .menu-link, #mobileSidebar .submenu-link').forEach(function (link) {
				link.addEventListener('click', function () {
					var offcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('mobileSidebar'));
					if (offcanvas) {
						offcanvas.hide();
					}
				});
			});

			// Tree menu initialization function
			function initTreeMenu() {
				// Re-bind tree menu toggles
				document.querySelectorAll('.menu-parent-toggle').forEach(function (toggle) {
					toggle.addEventListener('click', function (e) {
						e.preventDefault();
						var menuItem = this.closest('.menu-item');
						var submenu = menuItem.querySelector('.submenu');

						if (menuItem.classList.contains('open')) {
							menuItem.classList.remove('open');
							submenu.classList.remove('show');
							this.querySelector('.menu-arrow').style.transform = 'rotate(0deg)';
						} else {
							// Close other open menus
							document.querySelectorAll('.menu-item.open').forEach(function (item) {
								item.classList.remove('open');
								item.querySelector('.submenu').classList.remove('show');
								item.querySelector('.menu-arrow').style.transform = 'rotate(0deg)';
							});
							menuItem.classList.add('open');
							submenu.classList.add('show');
							this.querySelector('.menu-arrow').style.transform = 'rotate(180deg)';
						}
					});
				});

				// Initialize open menus based on active items
				document.querySelectorAll('.menu-item.active').forEach(function (item) {
					if (item.classList.contains('has-children')) {
						item.classList.add('open');
						var submenu = item.querySelector('.submenu');
						if (submenu) {
							submenu.classList.add('show');
							var arrow = item.querySelector('.menu-arrow');
							if (arrow) arrow.style.transform = 'rotate(180deg)';
						}
					}
				});
			}

			// Initialize tree menu
			initTreeMenu();

			// Close mobile sidebar when menu link is clicked
			document.querySelectorAll('#mobileSidebar .menu-link, #mobileSidebar .submenu-link').forEach(function (link) {
				link.addEventListener('click', function () {
					var offcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('mobileSidebar'));
					if (offcanvas) {
						offcanvas.hide();
					}
				});
			});

			// Character link navigation
			document.querySelectorAll('.character-link').forEach(function (link) {
				link.addEventListener('click', function (e) {
					e.preventDefault();
					window.location.href = this.getAttribute('href');
				});
			});

			// Event timer updates
			function updateSidebarEventTimers() {
				document.querySelectorAll('.right-sidebar .event-timer, #mobileRightSidebar .event-timer').forEach(function (timer) {
					var nextTime = parseInt(timer.getAttribute('data-next-time'));
					if (!nextTime) return;

					var eventDate = new Date(nextTime * 1000).getTime();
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

			// Initialize Bootstrap popovers for events
			var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
			var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
				return new bootstrap.Popover(popoverTriggerEl);
			});

			// Update every second
			updateSidebarEventTimers();
			setInterval(updateSidebarEventTimers, 1000);
		});
	</script>

	<footer class="text-center py-1 position-fixed bottom-0 start-0 end-0 "
		style="z-index: 2000; height: 30px !important;">
		<label>
			Black Mu Hard - All Rights Reserved 2025-2026
		</label>
	</footer>
</body>

</html>