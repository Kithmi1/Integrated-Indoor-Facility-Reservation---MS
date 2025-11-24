<?php
/**
 * Session Management and Authentication
 * Indoor Hub - Integrated Indoor Facility Reservation & Management System
 */

// Start session only if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function startSession() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

function requireRole($allowed_roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        header("Location: ../unauthorized.php");
        exit();
    }
}

function loginUser($user_id, $name, $email, $role) {
    $_SESSION['user_id'] = $user_id;
    $_SESSION['name'] = $name;
    $_SESSION['email'] = $email;
    $_SESSION['role'] = $role;
    $_SESSION['login_time'] = time();
}

function logoutUser() {
    session_destroy();
    // Determine the correct path to login page based on current directory
    $base_path = dirname($_SERVER['SCRIPT_NAME']);
    if (strpos($base_path, '/admin') !== false) {
        $redirect_path = '../login.php';
    } else {
        $redirect_path = 'login.php';
    }
    header("Location: " . $redirect_path);
    exit();
}

function getUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

function getUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

function getUserName() {
    return isset($_SESSION['name']) ? $_SESSION['name'] : null;
}

function getUserEmail() {
    return isset($_SESSION['email']) ? $_SESSION['email'] : null;
}

function redirectToDashboard($role) {
    // Don't redirect if already on the correct dashboard
    $current_script = basename($_SERVER['SCRIPT_NAME']);
    $current_dir = basename(dirname($_SERVER['SCRIPT_NAME']));
    
    // Check if already on correct dashboard
    if (($role === 'Administrator' && $current_dir === 'admin' && $current_script === 'dashboard.php') ||
        ($role === 'CentreManager' && $current_dir === 'centre_manager' && $current_script === 'dashboard.php') ||
        ($role === 'Trainer' && $current_dir === 'trainer' && $current_script === 'dashboard.php') ||
        ($role === 'RegisteredUser' && $current_dir === 'user' && $current_script === 'dashboard.php')) {
        return; // Don't redirect if already on correct dashboard
    }
    
    // Determine base path for redirects
    $script_dir = dirname($_SERVER['SCRIPT_NAME']);
    $base_path = '';
    
    // If we're in a subdirectory, we need to go up
    if (strpos($script_dir, '/admin') !== false || strpos($script_dir, '/user') !== false) {
        $base_path = '../';
    }
    
    switch ($role) {
        case 'Administrator':
            header("Location: " . $base_path . "admin/dashboard.php");
            break;
        case 'CentreManager':
            header("Location: " . $base_path . "centre_manager/dashboard.php");
            break;
        case 'Trainer':
            header("Location: " . $base_path . "trainer/dashboard.php");
            break;
        case 'RegisteredUser':
            header("Location: " . $base_path . "user/dashboard.php");
            break;
        default:
            header("Location: " . $base_path . "index.php");
            break;
    }
    exit();
}

function checkSessionTimeout($timeout_duration = 3600) { // 1 hour default
    if (isset($_SESSION['login_time'])) {
        if (time() - $_SESSION['login_time'] > $timeout_duration) {
            logoutUser();
        }
    }
}

function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    return preg_match('/^[0-9]{10}$/', $phone);
}

function showAlert($message, $type = 'info') {
    $_SESSION['alert'] = [
        'message' => $message,
        'type' => $type
    ];
}

function getAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        return $alert;
    }
    return null;
}

function setAlert($message, $type = 'info') {
    showAlert($message, $type);
}
?>
