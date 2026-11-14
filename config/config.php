<?php
// config/config.php
session_start();

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Time zone
date_default_timezone_set('Africa/Kampala');

// Site configuration
define('SITE_NAME', 'MoFPED Resource Centre');
define('SITE_URL', 'http://localhost/mofped-resource-centre');
define('SITE_ADMIN_EMAIL', 'admin@mofped.go.ug');

// Upload directories
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('RESOURCE_DIR', UPLOAD_DIR . 'resources/');
define('THUMBNAIL_DIR', UPLOAD_DIR . 'thumbnails/');
define('TUTORIAL_DIR', UPLOAD_DIR . 'tutorials/');

// Create directories if they don't exist
$directories = [UPLOAD_DIR, RESOURCE_DIR, THUMBNAIL_DIR, TUTORIAL_DIR];
foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}

// Security settings
define('CSRF_TOKEN_NAME', 'csrf_token');
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes

// Pagination
define('ITEMS_PER_PAGE', 12);

// File upload settings
define('MAX_FILE_SIZE', 10485760); // 10MB
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png']);

// Email configuration (SMTP)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-password');
define('SMTP_SECURE', 'tls');

// Load configuration from database
require_once __DIR__ . '/database.php';

function loadSystemSettings() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value, setting_type FROM system_settings");
        $settings = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $value = $row['setting_value'];
            if ($row['setting_type'] === 'boolean') {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } elseif ($row['setting_type'] === 'number') {
                $value = intval($value);
            } elseif ($row['setting_type'] === 'json') {
                $value = json_decode($value, true);
            }
            $settings[$row['setting_key']] = $value;
        }
        return $settings;
    } catch (PDOException $e) {
        return [];
    }
}

$system_settings = loadSystemSettings();
define('MAINTENANCE_MODE', $system_settings['maintenance_mode'] ?? false);
?>