<?php
// Database Configuration
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');          // Change in production
define('DB_NAME', 'careplus_db');
define('DB_PORT', 3307);        // Custom port for XAMPP
define('DB_CHARSET', 'utf8mb4'); // Support for full Unicode

// Security Configuration
define('SECURE_SESSION', true);
define('SESSION_LIFETIME', 3600);   // 1 hour
define('HASH_ALGO', PASSWORD_ARGON2ID);
define('HASH_OPTIONS', [
    'memory_cost' => 65536,        // 64MB
    'time_cost' => 4,              // 4 iterations
    'threads' => 2                 // 2 parallel threads
]);

// Application Configuration
define('APP_NAME', 'Care+');
define('APP_VERSION', '1.0.0');
define('TIMEZONE', 'Asia/Colombo');
define('DEBUG_MODE', true);        // Set to false in production

// Logging Configuration
define('LOG_PATH', __DIR__ . '/../logs');
define('LOG_LEVEL', 'debug');      // debug, info, warning, error, critical
define('LOG_MAX_FILES', 30);       // Keep logs for 30 days

// Notification Configuration
define('SMTP_ENABLED', false);     // Enable when SMTP is configured
define('SMTP_HOST', '');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_FROM', '');
define('SMTP_FROM_NAME', 'Care+');

define('SMS_ENABLED', false);      // Enable when SMS gateway is configured
define('SMS_API_KEY', '');
define('SMS_API_SECRET', '');
define('SMS_FROM', 'Care+');

// Emergency Configuration
define('EMERGENCY_CHECK_INTERVAL', 30);  // Seconds
define('AMBULANCE_SERVICE_ENABLED', false);
define('AMBULANCE_API_KEY', '');

// File Upload Configuration
define('UPLOAD_PATH', __DIR__ . '/../uploads');
define('MAX_UPLOAD_SIZE', 5242880);      // 5MB
define('ALLOWED_FILE_TYPES', [
    'image/jpeg',
    'image/png',
    'image/gif',
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
]);

// Cache Configuration
define('CACHE_ENABLED', true);
define('CACHE_PATH', __DIR__ . '/../cache');
define('CACHE_PREFIX', 'careplus_');
define('CACHE_LIFETIME', 3600);           // 1 hour

// Default pagination settings
define('ITEMS_PER_PAGE', 10);
define('MAX_PAGINATION_LINKS', 5);

// Time settings
date_default_timezone_set(TIMEZONE);

// Error reporting
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Initialize database connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    
    if ($conn->connect_error) {
        throw new Exception("
            <div style='font-family: Arial; padding: 20px; background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; border-radius: 5px; margin: 20px;'>
                <h3>Database Connection Failed</h3>
                <p><strong>Error:</strong> " . htmlspecialchars($conn->connect_error) . "</p>
                <p><strong>Solutions:</strong></p>
                <ol>
                    <li>Check if MySQL is running in XAMPP on port " . DB_PORT . "</li>
                    <li>Confirm the port number in XAMPP > MySQL > Config > my.ini</li>
                    <li>Use phpMyAdmin to check if the database <code>" . DB_NAME . "</code> exists</li>
                    <li>Verify the database credentials in the configuration file</li>
                </ol>
            </div>
        ");
    }
    
    // Set charset
    $conn->set_charset(DB_CHARSET);
    
    // Set timezone
    $conn->query("SET time_zone = '" . $conn->real_escape_string(date('P')) . "'");
    
    // Set SQL mode for stricter queries
    $conn->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    
} catch (Exception $e) {
    if (DEBUG_MODE) {
        die($e->getMessage());
    } else {
        error_log($e->getMessage());
        die("A system error occurred. Please try again later.");
    }
}
