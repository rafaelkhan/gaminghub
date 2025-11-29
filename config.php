<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'gaminghub');
define('DB_USER', 'root');
define('DB_PASS', '');

// File upload configuration
define('UPLOAD_VIDEO_DIR', __DIR__ . '/uploads/videos/');
define('UPLOAD_AVATAR_DIR', __DIR__ . '/uploads/avatars/');
define('MAX_VIDEO_SIZE', 50 * 1024 * 1024); // 50 MB
define('MAX_AVATAR_SIZE', 2 * 1024 * 1024); // 2 MB

// Allowed file types
define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/webm']);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png']);

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

// Database connection
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    return $pdo;
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// Require admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}

// Create upload directories if they don't exist
if (!file_exists(UPLOAD_VIDEO_DIR)) {
    mkdir(UPLOAD_VIDEO_DIR, 0755, true);
}
if (!file_exists(UPLOAD_AVATAR_DIR)) {
    mkdir(UPLOAD_AVATAR_DIR, 0755, true);
}

// Security: Prevent execution in upload directories
file_put_contents(UPLOAD_VIDEO_DIR . '.htaccess', 'Options -ExecCGI\nAddHandler cgi-script .php .pl .py .jsp .asp .sh .cgi');
file_put_contents(UPLOAD_AVATAR_DIR . '.htaccess', 'Options -ExecCGI\nAddHandler cgi-script .php .pl .py .jsp .asp .sh .cgi');
?>

