<?php
/**
 * Global Configuration File
 */

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define paths
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('API_PATH', ROOT_PATH . '/api');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('CONFIG_PATH', ROOT_PATH . '/config');

// Set headers for API responses
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Session settings
session_start();

// JWT Secret (In production, use environment variables)
define('JWT_SECRET', 'your-secret-key-change-in-production');
define('SESSION_TIMEOUT', 3600); // 1 hour

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'rental_system');

// Application settings
define('APP_NAME', 'Digital Rental System');
define('APP_VERSION', '1.0.0');

// File upload settings
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// Include required files
require_once CONFIG_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/Response.php';
require_once INCLUDES_PATH . '/Utils.php';
?>
