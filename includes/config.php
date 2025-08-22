<?php
/**
 * Power House Contribution Management System
 * Configuration File
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'powerhouse_db');

// Site Configuration
define('SITE_NAME', 'Power House');
define('SITE_URL', 'http://localhost/powerhouse');
define('ADMIN_EMAIL', 'admin@powerhouse.com');

// Security Configuration
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('PASSWORD_MIN_LENGTH', 6);
define('SALT_LENGTH', 32);

// File Upload Configuration
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Pagination
define('DEFAULT_ITEMS_PER_PAGE', 25);

// Currency
define('CURRENCY_SYMBOL', 'KSh');
define('CURRENCY_CODE', 'KES');

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Timezone
date_default_timezone_set('Africa/Nairobi');

/**
 * Database Connection Class
 */
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
                DB_USER,
                DB_PASS,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                )
            );
        } catch(PDOException $e) {
            http_response_code(500);
            die("Database connection failed. Please contact the administrator.");
        }
    }
    
    public static function getInstance() {
        if (self::$instance == null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
}

/**
 * Security Helper Functions
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Session Management
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

function require_admin() {
    if (!is_logged_in() || $_SESSION['user_role'] !== 'admin') {
        flash_message('You are not authorized to access that page.', 'danger');
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

function logout_user() {
    session_destroy();
    header('Location: ' . SITE_URL . '/login.php');
    exit;
}

/**
 * Utility Functions
 */
function format_currency($amount) {
    return CURRENCY_SYMBOL . number_format($amount, 2);
}

function format_date($date) {
    return date('M j, Y', strtotime($date));
}

function format_datetime($datetime) {
    return date('M j, Y g:i A', strtotime($datetime));
}

function generate_receipt_number() {
    $prefix = 'PH';
    $timestamp = time();
    $random = str_pad(mt_rand(0, 999), 3, '0', STR_PAD_LEFT);
    return $prefix . date('Y') . $timestamp . $random;
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function flash_message($message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function get_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

/**
 * Get system setting
 */
function get_setting($key, $default = null) {
    static $settings_cache = [];
    
    if (isset($settings_cache[$key])) {
        return $settings_cache[$key];
    }
    
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        
        $value = $result ? $result['setting_value'] : $default;
        $settings_cache[$key] = $value;
        
        return $value;
    } catch (Exception $e) {
        return $default;
    }
}

// Initialize upload directory
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
?>
