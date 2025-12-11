<?php
$host     = "sql210.infinityfree.com";
$user     = "if0_40252865";
$password = "TNAtracker123"; // Don't commit real password to Git!
$database = "if0_40252865_user_db";

error_reporting(E_ALL);

// Development mode - show errors
// Production mode - hide errors
if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_ADDR'] === '127.0.0.1') {
    ini_set('display_errors', 1);  // Show errors in development
    ini_set('log_errors', 1);
} else {
    ini_set('display_errors', 0);  // Hide errors in production
    ini_set('log_errors', 1);
}

// Error log location - InfinityFree specific
$error_log_path = $_SERVER['DOCUMENT_ROOT'] . '/php-errors.log';
ini_set('error_log', $error_log_path);


// Database Connection
try {
    // Create connection with error reporting
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    
    // Create connection with options for InfinityFree
    $con = new mysqli($host, $user, $password, $database);
    
    if ($con->connect_error) {
        throw new Exception("Database connection failed: " . $con->connect_error);
    }
    
    // Set character encoding
    if (!$con->set_charset("utf8mb4")) {
        throw new Exception("Error loading character set utf8mb4: " . $con->error);
    }
    
    // Set timezone for Philippines
    date_default_timezone_set('Asia/Manila');
    
    // Set SQL mode (optional, InfinityFree might have strict mode)
    $con->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    
} catch (Exception $e) {
    // Log error
    error_log(date('[Y-m-d H:i:s] ') . $e->getMessage());
    
    // User-friendly error message
    if (ini_get('display_errors')) {
        die("<h1>Database Connection Error</h1><p>" . htmlspecialchars($e->getMessage()) . "</p>");
    } else {
        die("<h1>Service Temporarily Unavailable</h1><p>We're experiencing technical difficulties. Please try again later.</p>");
    }
}

/**
 * Sanitize input for database
 */
function sanitize_input($data) {
    global $con;
    
    if (empty($data) && $data !== '0') {
        return '';
    }
    
    // Trim whitespace
    $data = trim($data);
    
    // Remove slashes if magic quotes are on
    if (function_exists('get_magic_quotes_gpc') && get_magic_quotes_gpc()) {
        $data = stripslashes($data);
    }
    
    // Escape for SQL
    $data = mysqli_real_escape_string($con, $data);
    
    return $data;
}

/**
 * Sanitize output for HTML display
 */
function sanitize_output($data) {
    return htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Execute parameterized query
 */
function execute_query($sql, $params = []) {
    global $con;
    
    $stmt = $con->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $con->error);
    }
    
    if (!empty($params)) {
        $types = str_repeat('s', count($params)); // Default all to string for safety
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    return $stmt;
}

/**
 * Close database connection
 */
function close_db_connection() {
    global $con;
    if (isset($con) && $con instanceof mysqli) {
        $con->close();
        $con = null;
    }
}

// Register shutdown function
register_shutdown_function('close_db_connection');

/**
 * Check if user is logged in (common function)
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Redirect to login if not authenticated
 */
function require_login() {
    if (!is_logged_in()) {
        header("Location: login_register.php");
        exit();
    }
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>