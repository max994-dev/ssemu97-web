<?php
/**
 * Auto-Routing System
 * Maps URL paths to file paths based on folder structure
 * 
 * Examples:
 * ?page=home → mods/home.php
 * ?page=webshop/buyItems → mods/webshop/buyItems.php
 * ?page=rankings/classes → mods/rankings/classes.php
 * ?page=character/character&name=CharName → mods/characters/character.php
 * ?page=guild/guild&name=GuildName → mods/game/guild.php
 * ?page=user/user&account=AccountName → mods/user/user.php
 * ?page=content/privacyPolicy → mods/content/privacyPolicy.php
 */

function getPagePathFromUrl() {
	// Handle backward compatibility: if page parameter exists, use it (for old URLs)
	if (isset($_GET['page']) && !empty($_GET['page'])) {
		$path = $_GET['page'];
		// Handle old tab parameter
		if (isset($_GET['tab']) && !empty($_GET['tab'])) {
			$path = $path . '/' . $_GET['tab'];
		}
		return $path;
	}
	
	// Get the request URI and remove query string
	$requestUri = $_SERVER['REQUEST_URI'];
	$parsedUrl = parse_url($requestUri);
	$path = isset($parsedUrl['path']) ? $parsedUrl['path'] : '/';
	
	// Get the script directory (where index.php is located)
	$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
	
	// If script is in root, scriptDir will be '/' or '.'
	// If script is in subdirectory, scriptDir will be '/subdir'
	if ($scriptDir === '/' || $scriptDir === '.') {
		// Script is in root, so path is already correct
		$path = trim($path, '/');
	} else {
		// Script is in subdirectory, remove the subdirectory from path
		$scriptDir = trim($scriptDir, '/');
		if (!empty($scriptDir) && strpos($path, '/' . $scriptDir . '/') === 0) {
			// Path starts with /subdir/, remove it
			$path = substr($path, strlen($scriptDir) + 1);
		} elseif (strpos($path, '/' . $scriptDir) === 0 && strlen($path) === strlen($scriptDir) + 1) {
			// Path is exactly /subdir
			$path = '';
		}
		$path = trim($path, '/');
	}
	
	// If path is empty or just '/', return empty (will default to home)
	return $path;
}

function routePage($pagePath) {
	// Sanitize page path
	$pagePath = preg_replace('/[^a-z0-9\/\-_]/i', '', $pagePath);
	
	// Handle special routes with parameters
	// ?page=character/character&name=CharName → mods/characters/character.php
	if ($pagePath === 'character/character' && isset($_GET['name']) && !empty($_GET['name'])) {
		$name = secure(urldecode($_GET['name']));
		return [
			'file' => BASE_PATH . '/mods/characters/character.php',
			'params' => ['name' => $name]
		];
	}
	
	// ?page=guild/guild&name=GuildName → mods/game/guild.php
	if ($pagePath === 'guild/guild' && isset($_GET['name']) && !empty($_GET['name'])) {
		$name = secure(urldecode($_GET['name']));
		return [
			'file' => BASE_PATH . '/mods/game/guild.php',
			'params' => ['name' => $name]
		];
	}
	
	// ?page=user/user&account=AccountName → mods/user/user.php
	if ($pagePath === 'user/user' && isset($_GET['account']) && !empty($_GET['account'])) {
		return [
			'file' => BASE_PATH . '/mods/user/user.php',
			'params' => ['account' => secure(urldecode($_GET['account']))]
		];
	}
	
	// Default to home if empty
	if (empty($pagePath) || $pagePath === 'home') {
		return [
			'file' => BASE_PATH . '/mods/home.php',
			'params' => []
		];
	}
	
	// Auto-route based on folder structure
	// Convert page path to file path: webshop/buyItems → mods/webshop/buyItems.php
	$pathParts = explode('/', $pagePath);
	$filePath = BASE_PATH . '/mods';
	
	// Filter out empty parts
	$pathParts = array_filter($pathParts, function($part) {
		return !empty($part);
	});
	
	foreach ($pathParts as $part) {
		$filePath .= '/' . $part;
	}
	
	// Try with .php extension first (e.g., mods/webshop/buyItems.php)
	$phpFile = $filePath . '.php';
	if (file_exists($phpFile)) {
		return [
			'file' => $phpFile,
			'params' => []
		];
	}
	
	// Try index.php in the directory (e.g., mods/webshop/index.php)
	$indexFile = $filePath . '/index.php';
	if (file_exists($indexFile)) {
		return [
			'file' => $indexFile,
			'params' => []
		];
	}
	
	// If directory exists but no file found, try to find index.php in parent
	if (is_dir($filePath)) {
		$parentIndex = $filePath . '/index.php';
		if (file_exists($parentIndex)) {
			return [
				'file' => $parentIndex,
				'params' => []
			];
		}
	}
	
	// If not found, default to home
	return [
		'file' => BASE_PATH . '/mods/home.php',
		'params' => []
	];
}
