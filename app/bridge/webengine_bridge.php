<?php
/**
 * WebEngine CMS Bridge
 * Connects custom system with WebEngine CMS
 * 
 * Usage: Include this file after your config.php and before WebEngine initialization
 */

if (!defined('WEBENGINE_BRIDGE_LOADED')) {
    define('WEBENGINE_BRIDGE_LOADED', true);
    
    class WebEngineBridge {
        
        private static $webengineLoaded = false;
        private static $webenginePath = null;
        
        /**
         * Initialize WebEngine CMS
         * @param string $path Path to WebEngine installation
         */
        public static function init($path = '../webengine/') {
            if (self::$webengineLoaded) {
                return true;
            }
            
            self::$webenginePath = realpath(dirname(__FILE__) . '/../../' . $path);
            
            if (!file_exists(self::$webenginePath . '/includes/webengine.php')) {
                return false;
            }
            
            // Define access constant for WebEngine
            if (!defined('access')) {
                define('access', true);
            }
            
            // Load WebEngine
            require_once self::$webenginePath . '/includes/webengine.php';
            self::$webengineLoaded = true;
            
            return true;
        }
        
        /**
         * Sync user session between systems
         */
        public static function syncSession() {
            if (!self::$webengineLoaded) {
                return false;
            }
            
            global $handler;
            
            // If logged in custom system
            if (isset($_SESSION['username'])) {
                $username = $_SESSION['username'];
                
                // Set WebEngine session if handler available
                if (isset($handler) && method_exists($handler, 'setSession')) {
                    $handler->setSession($username);
                }
                
                // Store in WebEngine session
                $_SESSION['webengine_user'] = $username;
                $_SESSION['webengine_synced'] = true;
                
                return true;
            }
            
            return false;
        }
        
        /**
         * Check if user is logged in (either system)
         */
        public static function isLoggedIn() {
            // Check custom system
            if (isset($_SESSION['username']) && !empty($_SESSION['username'])) {
                return true;
            }
            
            // Check WebEngine
            if (self::$webengineLoaded) {
                global $handler;
                if (isset($handler) && method_exists($handler, 'isLoggedIn')) {
                    return $handler->isLoggedIn();
                }
            }
            
            return false;
        }
        
        /**
         * Get current username from either system
         */
        public static function getUsername() {
            // Try custom system first
            if (isset($_SESSION['username']) && !empty($_SESSION['username'])) {
                return $_SESSION['username'];
            }
            
            // Try WebEngine
            if (self::$webengineLoaded) {
                global $handler;
                if (isset($handler) && method_exists($handler, 'getUsername')) {
                    return $handler->getUsername();
                }
            }
            
            return null;
        }
        
        /**
         * Unified logout
         */
        public static function logout() {
            // Clear custom session
            if (isset($_SESSION['username'])) {
                unset($_SESSION['username']);
                unset($_SESSION['password']);
                unset($_SESSION['userId']);
            }
            
            // Clear WebEngine session
            if (self::$webengineLoaded) {
                global $handler;
                if (isset($handler) && method_exists($handler, 'logout')) {
                    $handler->logout();
                }
                unset($_SESSION['webengine_user']);
                unset($_SESSION['webengine_synced']);
            }
        }
        
        /**
         * Load WebEngine module
         */
        public static function loadModule($module, $subpage = '') {
            if (!self::$webengineLoaded) {
                return false;
            }
            
            global $handler;
            
            if (isset($handler) && method_exists($handler, 'loadModule')) {
                return $handler->loadModule($module, $subpage);
            }
            
            return false;
        }
        
        /**
         * Get WebEngine config value
         */
        public static function getConfig($key) {
            if (!self::$webengineLoaded) {
                return null;
            }
            
            global $handler;
            
            if (isset($handler) && method_exists($handler, 'config')) {
                return $handler->config($key);
            }
            
            return null;
        }
        
        /**
         * Check if WebEngine is loaded
         */
        public static function isLoaded() {
            return self::$webengineLoaded;
        }
        
        /**
         * Get WebEngine path
         */
        public static function getPath() {
            return self::$webenginePath;
        }
    }
}

