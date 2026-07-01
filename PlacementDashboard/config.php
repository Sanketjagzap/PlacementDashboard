<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'placement_dashboard');
define('DB_CHARSET', 'utf8mb4');

// Application configuration
define('APP_NAME', 'Placement Dashboard');
define('APP_VERSION', '1.0.0');

// Security configuration
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set timezone
date_default_timezone_set('Asia/Kolkata');
?>