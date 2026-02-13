<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
if (!defined('LANGUAGE_LOADED')) {
    language();
    define('LANGUAGE_LOADED', true);
}

// Get module name from URL
$module = isset($_GET['module']) ? secure($_GET['module']) : '';
$module = preg_replace('/[^a-zA-Z0-9]/', '', $module); // Sanitize

// Valid content modules
$validModules = ['privacyPolicy', 'contacts', 'downloads', 'statistics', 'monsterSpawns', 'questList', 'rules'];

// Default to privacyPolicy if invalid or empty
if (empty($module) || !in_array($module, $validModules)) {
    $module = 'privacyPolicy';
}

// Convert camelCase to Title Case for display
$title = preg_replace('/([A-Z])/', ' $1', $module);
$title = ucfirst(trim($title));

// Update page title via JavaScript (since PHP has already rendered the page structure)
echo '<script>
    if (typeof jQuery !== "undefined") {
        $(document).ready(function() {
            $("#title").html("' . htmlspecialchars($title) . '");
        });
    }
    document.title = "' . htmlspecialchars($title) . ' - ' . htmlspecialchars($blackmu['site']['title']) . '";
</script>';

// Load the content module
$moduleFile = __DIR__ . '/' . $module . '.php';
if (file_exists($moduleFile)) {
    include $moduleFile;
} else {
    echo '<div class="alert alert-danger">Content module not found: ' . htmlspecialchars($module) . '</div>';
}
?>

