<?php
/**
 * Common Functions and Utilities
 * Indoor Hub - Integrated Indoor Facility Reservation & Management System
 */

function formatDate($date, $format = 'Y-m-d') {
    return date($format, strtotime($date));
}

function formatTime($time, $format = 'H:i') {
    return date($format, strtotime($time));
}

function formatDateTime($datetime, $format = 'Y-m-d H:i:s') {
    return date($format, strtotime($datetime));
}

function formatCurrency($amount, $currency = 'LKR') {
    return $currency . ' ' . number_format($amount, 2);
}

function getStatusBadge($status) {
    $badges = [
        'Active' => 'success',
        'Inactive' => 'secondary',
        'Pending' => 'warning',
        'Confirmed' => 'success',
        'Cancelled' => 'danger',
        'Completed' => 'info',
        'Available' => 'success',
        'Booked' => 'primary',
        'Paid' => 'success',
        'Unpaid' => 'warning',
        'Refunded' => 'secondary',
        'Open' => 'success',
        'Closed' => 'danger',
        'Maintenance' => 'warning'
    ];
    
    $class = isset($badges[$status]) ? $badges[$status] : 'secondary';
    return "<span class='badge bg-{$class}'>{$status}</span>";
}

function getRoleDisplay($role) {
    $roles = [
        'Administrator' => 'Administrator',
        'CentreManager' => 'Centre Manager',
        'Trainer' => 'Trainer/Coach/Referee',
        'RegisteredUser' => 'Registered User',
        'Visitor' => 'Visitor'
    ];
    
    return isset($roles[$role]) ? $roles[$role] : $role;
}

function uploadFile($file, $upload_dir, $allowed_types = ['jpg', 'jpeg', 'png', 'gif']) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return false;
    }
    
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return false;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return false;
        default:
            return false;
    }
    
    if ($file['size'] > 5000000) { // 5MB max
        return false;
    }
    
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    
    $allowed_mimes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif'
    ];
    
    $ext = array_search($mime, $allowed_mimes, true);
    if ($ext === false || !in_array($ext, $allowed_types)) {
        return false;
    }
    
    $filename = sprintf('%s.%s', sha1_file($file['tmp_name']), $ext);
    $filepath = $upload_dir . '/' . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return false;
    }
    
    return $filename;
}

function deleteFile($filepath) {
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

function generateSlug($string) {
    return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string)));
}

function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

function isValidDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function isValidTime($time, $format = 'H:i') {
    $t = DateTime::createFromFormat($format, $time);
    return $t && $t->format($format) === $time;
}

function sendNotification($user_id, $message, $type = 'System') {
    try {
        require_once '../config/database.php';
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "INSERT INTO notifications (user_id, message, type) VALUES (:user_id, :message, :type)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':message', $message);
        $stmt->bindParam(':type', $type);
        
        return $stmt->execute();
    } catch (Exception $e) {
        return false;
    }
}

function getNotifications($user_id, $limit = 10) {
    try {
        require_once '../config/database.php';
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM notifications WHERE user_id = :user_id 
                 ORDER BY created_at DESC LIMIT :limit";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function markNotificationAsRead($notification_id) {
    try {
        require_once '../config/database.php';
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "UPDATE notifications SET is_read = TRUE WHERE notification_id = :notification_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':notification_id', $notification_id);
        
        return $stmt->execute();
    } catch (Exception $e) {
        return false;
    }
}

function logActivity($user_id, $action, $details = '') {
    try {
        require_once '../config/database.php';
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "INSERT INTO activity_logs (user_id, action, details, created_at) 
                 VALUES (:user_id, :action, :details, NOW())";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':details', $details);
        
        return $stmt->execute();
    } catch (Exception $e) {
        return false;
    }
}

function getPaymentStatusBadge($status) {
    $badges = [
        'Paid' => 'success',
        'Unpaid' => 'warning',
        'Failed' => 'danger',
        'Refunded' => 'secondary'
    ];
    
    $class = isset($badges[$status]) ? $badges[$status] : 'secondary';
    return "<span class='badge bg-{$class}'>{$status}</span>";
}

function getRedirectURL() {
    if (isset($_SESSION['user_role'])) {
        switch ($_SESSION['user_role']) {
            case 'Administrator':
                return 'admin/dashboard.php';
            case 'CentreManager':
                return 'centre_manager/dashboard.php';
            case 'Trainer':
                return 'trainer/dashboard.php';
            case 'RegisteredUser':
                return 'user/dashboard.php';
            default:
                return 'index.php';
        }
    }
    return 'index.php';
}
?>
