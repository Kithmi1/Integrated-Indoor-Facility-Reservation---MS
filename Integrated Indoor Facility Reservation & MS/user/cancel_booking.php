<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

// Require user to be logged in as RegisteredUser
if (!isLoggedIn() || getUserRole() !== 'RegisteredUser') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $booking_id = isset($input['booking_id']) ? (int)$input['booking_id'] : 0;
    
    if (!$booking_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        exit();
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if booking belongs to the current user and can be cancelled
    $check_query = "SELECT b.*, s.date, s.start_time 
                    FROM bookings b 
                    JOIN slots s ON b.slot_id = s.slot_id 
                    WHERE b.booking_id = :booking_id AND b.user_id = :user_id 
                    AND b.status IN ('Pending', 'Confirmed')";
    
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':booking_id', $booking_id);
    $check_stmt->bindParam(':user_id', getUserId());
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Booking not found or cannot be cancelled']);
        exit();
    }
    
    $booking = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if booking is not too close to start time (e.g., 24 hours before)
    $booking_datetime = $booking['date'] . ' ' . $booking['start_time'];
    $booking_time = strtotime($booking_datetime);
    $current_time = time();
    $hours_until_booking = ($booking_time - $current_time) / 3600;
    
    if ($hours_until_booking < 24) {
        echo json_encode(['success' => false, 'message' => 'Cannot cancel booking less than 24 hours before start time']);
        exit();
    }
    
    // Cancel the booking
    $cancel_query = "UPDATE bookings SET status = 'Cancelled', updated_at = NOW() WHERE booking_id = :booking_id";
    $cancel_stmt = $db->prepare($cancel_query);
    $cancel_stmt->bindParam(':booking_id', $booking_id);
    
    if ($cancel_stmt->execute()) {
        // Log the cancellation
        logActivity(getUserId(), 'Booking Cancelled', "Cancelled booking ID: $booking_id");
        
        echo json_encode(['success' => true, 'message' => 'Booking cancelled successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to cancel booking']);
    }
    
} catch (Exception $e) {
    error_log("Cancel booking error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
?>
