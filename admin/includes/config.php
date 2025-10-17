<?php
// Prevent direct access
defined('BASE_PATH') or die('Direct access not allowed');

// Database configuration
const DB_HOST = 'localhost';
const DB_NAME = 'expertedu_cms';
const DB_USER = 'root'; // Change this to your database username
const DB_PASS = '';     // Change this to your database password

// Application paths
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/expert-educational-consultancy');
define('ADMIN_URL', BASE_URL . '/admin');
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/expert-educational-consultancy/uploads');

// Image settings
const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_IMAGE_SIZE = 5 * 1024 * 1024; // 5MB

// Session configuration
define('SESSION_NAME', 'expertedu_admin');
define('SESSION_LIFETIME', 86400); // 24 hours
// Use root path for session cookie to ensure it works across the entire site
define('SESSION_PATH', '/');

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Ensure no output before session start
if (session_status() === PHP_SESSION_NONE) {
    // Set session parameters before starting the session
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    $httponly = true;
    
    // Set session cookie parameters
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => SESSION_PATH,
        'domain' => $cookieParams['domain'],
        'secure' => $secure,
        'httponly' => $httponly,
        'samesite' => 'Lax' // Changed from 'Strict' to 'Lax' for better cross-page compatibility
    ]);
    
    // Set session name and start session
    session_name(SESSION_NAME);
    
    // Start the session
    if (!session_start()) {
        error_log('Failed to start session: ' . print_r(error_get_last(), true));
    }
    
    // Debug session info
    error_log('Session started - ID: ' . session_id() . ', Name: ' . session_name());
    
    // Ensure session is written immediately
    session_write_close();
    session_start();
    
    // Debug session info
    error_log('Session started. ID: ' . session_id() . ', Name: ' . session_name());
}

// Autoload classes
spl_autoload_register(function ($class) {
    $classFile = __DIR__ . '/classes/' . $class . '.class.php';
    if (file_exists($classFile)) {
        require_once $classFile;
    }
});

// Global functions
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect(ADMIN_URL . '/login.php');
    }
}

function logActivity($action, $entityType = null, $entityId = null, $description = null) {
    global $db;
    
    $adminId = $_SESSION['admin_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    try {
        $stmt = $db->prepare("
            INSERT INTO activity_logs 
            (admin_id, action_type, entity_type, entity_id, description, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$adminId, $action, $entityType, $entityId, $description, $ip, $userAgent]);
        return true;
    } catch (PDOException $e) {
        error_log("Failed to log activity: " . $e->getMessage());
        return false;
    }
}

// Database connection
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $db = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Check if database tables exist, if not, redirect to installer
$tablesExist = false;
try {
    $result = $db->query("SHOW TABLES LIKE 'admins'");
    $tablesExist = $result->rowCount() > 0;
} catch (PDOException $e) {
    // Table doesn't exist or other error
}

// If not on install page and tables don't exist, redirect to installer
if (basename($_SERVER['PHP_SELF']) !== 'install.php' && !$tablesExist) {
    header('Location: ' . ADMIN_URL . '/install.php');
    exit();
}

// Include helper functions
require_once __DIR__ . '/functions.php';
