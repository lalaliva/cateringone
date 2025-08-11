<?php
// config.php - Enhanced Configuration File for LUXE DINING
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'luxe_dining');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application configuration
define('APP_NAME', 'LUXE DINING');
define('APP_URL', 'C:\xampp\htdocs\robb-revisi\index.php'); // Development - Change this to your domain for production
define('APP_VERSION', '2.0.0');

// Midtrans Configuration Constants
define('MIDTRANS_SERVER_KEY', 'Mid-server-L2_tPqN4EG80NXyzXpNq57uU'); // Sandbox
define('MIDTRANS_CLIENT_KEY', 'Mid-client-0IyFNK6Org6jLgyk'); // Sandbox
define('MIDTRANS_IS_PRODUCTION', true); // Set true for production

// For Production:
// define('MIDTRANS_SERVER_KEY', 'Mid-server-YOUR_PRODUCTION_SERVER_KEY');
// define('MIDTRANS_CLIENT_KEY', 'Mid-client-YOUR_PRODUCTION_CLIENT_KEY');
// define('MIDTRANS_IS_PRODUCTION', true);

// Email configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'robipermanaalamsyah70@gmail.com');
define('SMTP_PASSWORD', 'your-app-password'); // Bukan password Gmail biasa!

// Upload configuration
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('UPLOAD_ALLOWED_TYPES', ['image/jpeg', 'image/jpg', 'image/png', 'image/gif']);
define('UPLOAD_DIR', 'uploads/');
define('PROFILE_UPLOAD_DIR', 'uploads/profiles/');

// Security configuration
define('SESSION_TIMEOUT', 3600); // 1 hour
define('PASSWORD_MIN_LENGTH', 6);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 300); // 5 minutes

// Pagination
define('ORDERS_PER_PAGE', 10);
define('ITEMS_PER_PAGE', 12);

// Currency settings
define('CURRENCY_SYMBOL', 'Rp');
define('CURRENCY_CODE', 'IDR');

// Debug and Error Configuration
define('DEBUG_MODE', true); // Set to false in production

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    ini_set('error_log', 'logs/debug.log');
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Time zone
date_default_timezone_set('Asia/Jakarta');

// Create upload directories if they don't exist
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

if (!is_dir(PROFILE_UPLOAD_DIR)) {
    mkdir(PROFILE_UPLOAD_DIR, 0755, true);
}

// Database connection
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci"
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please try again later.");
}

// Helper functions
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Alias for backward compatibility
function sanitizeInput($data) {
    return sanitize($data);
}

function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

function validateImageFile($file) {
    // Check if file was uploaded
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    // Validate file type
    $fileType = mime_content_type($file['tmp_name']);
    if (!in_array($fileType, UPLOAD_ALLOWED_TYPES)) {
        return ['success' => false, 'message' => 'Only JPG, PNG and GIF files are allowed'];
    }
    
    // Check file size
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        $maxSizeMB = UPLOAD_MAX_SIZE / (1024 * 1024);
        return ['success' => false, 'message' => "File size must be less than {$maxSizeMB}MB"];
    }
    
    return ['success' => true, 'message' => 'File is valid'];
}

function logActivity($userId, $action, $details = '') {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $userId,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    } catch (PDOException $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
}

function sendNotification($userId, $type, $title, $message) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $type, $title, $message]);
        return true;
    } catch (PDOException $e) {
        error_log("Notification error: " . $e->getMessage());
        return false;
    }
}

function getAppSettings() {
    return [
        'app_name' => APP_NAME,
        'app_url' => APP_URL,
        'app_version' => APP_VERSION,
        'currency_symbol' => CURRENCY_SYMBOL,
        'currency_code' => CURRENCY_CODE,
        'timezone' => date_default_timezone_get(),
        'upload_max_size' => UPLOAD_MAX_SIZE,
        'session_timeout' => SESSION_TIMEOUT
    ];
}

// Session management
function startSecureSession() {
    // Regenerate session ID periodically
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 300) { // 5 minutes
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
    
    // Check session timeout
    if (isset($_SESSION['last_activity']) && 
        (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
        session_start();
        return false;
    }
    
    $_SESSION['last_activity'] = time();
    return true;
}

// Initialize secure session
startSecureSession();

// CSRF protection
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generateRandomString(32);
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Rate limiting (basic implementation)
function checkRateLimit($identifier, $maxAttempts = 5, $timeWindow = 300) {
    $rateLimitFile = sys_get_temp_dir() . '/rate_limit_' . md5($identifier) . '.json';
    
    $data = [];
    if (file_exists($rateLimitFile)) {
        $data = json_decode(file_get_contents($rateLimitFile), true) ?: [];
    }
    
    $now = time();
    $attempts = array_filter($data, function($timestamp) use ($now, $timeWindow) {
        return ($now - $timestamp) < $timeWindow;
    });
    
    if (count($attempts) >= $maxAttempts) {
        return false;
    }
    
    $attempts[] = $now;
    file_put_contents($rateLimitFile, json_encode($attempts));
    
    return true;
}

// Clean up old rate limit files
function cleanupRateLimitFiles() {
    $tempDir = sys_get_temp_dir();
    $files = glob($tempDir . '/rate_limit_*.json');
    
    if ($files) {
        foreach ($files as $file) {
            if (time() - filemtime($file) > 3600) { // 1 hour
                unlink($file);
            }
        }
    }
}

// Application constants for UI
define('STATUS_COLORS', [
    'pending' => 'warning',
    'confirmed' => 'success',
    'preparing' => 'info',
    'on_delivery' => 'secondary',
    'delivered' => 'primary',
    'cancelled' => 'danger'
]);

define('NOTIFICATION_TYPES', [
    'order' => 'Order Update',
    'payment' => 'Payment',
    'profile' => 'Profile',
    'system' => 'System'
]);

// Menu categories
define('MENU_CATEGORIES', [
    'appetizer' => 'Appetizers',
    'main' => 'Main Course',
    'dessert' => 'Desserts',
    'beverage' => 'Beverages'
]);

// Default user avatar colors
define('AVATAR_COLORS', [
    '#D4AF37', '#FF6B6B', '#4ECDC4', '#45B7D1',
    '#96CEB4', '#FFEAA7', '#DDA0DD', '#98D8C8',
    '#F7DC6F', '#BB8FCE', '#85C1E9', '#82E0AA'
]);

// Get user avatar color based on user ID
function getUserAvatarColor($userId) {
    $colors = AVATAR_COLORS;
    return $colors[$userId % count($colors)];
}

// Application error handler
function handleError($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    $errorMessage = "[" . date('Y-m-d H:i:s') . "] ";
    $errorMessage .= "Error: [$errno] $errstr in $errfile on line $errline\n";
    
    // Create logs directory if it doesn't exist
    if (!is_dir('logs')) {
        mkdir('logs', 0755, true);
    }
    
    error_log($errorMessage, 3, 'logs/error.log');
    
    return true;
}

// Set custom error handler
set_error_handler('handleError');

// Exception handler
function handleException($exception) {
    $errorMessage = "[" . date('Y-m-d H:i:s') . "] ";
    $errorMessage .= "Uncaught exception: " . $exception->getMessage() . "\n";
    $errorMessage .= "Stack trace: " . $exception->getTraceAsString() . "\n";
    
    // Create logs directory if it doesn't exist
    if (!is_dir('logs')) {
        mkdir('logs', 0755, true);
    }
    
    error_log($errorMessage, 3, 'logs/error.log');
    
    if (DEBUG_MODE) {
        die('Uncaught exception: ' . $exception->getMessage());
    } else {
        die('An error occurred. Please try again later.');
    }
}

// Set custom exception handler
set_exception_handler('handleException');

// Create logs directory
if (!is_dir('logs')) {
    mkdir('logs', 0755, true);
}

// Clean up function to be called periodically
function performCleanup() {
    cleanupRateLimitFiles();
    // Add other cleanup tasks here
}

// Auto-cleanup (1% chance on each request)
if (rand(1, 100) === 1) {
    performCleanup();
}
?>