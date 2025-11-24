<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'config/database.php';

// Check if user is logged in and is a registered user
if (!isLoggedIn() || getUserRole() !== 'RegisteredUser') {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $centre_id = (int)$_POST['centre_id'];
    $booking_date = sanitizeInput($_POST['booking_date']);
    $time_slot = sanitizeInput($_POST['time_slot']);
    $trainer_id = !empty($_POST['trainer_id']) ? (int)$_POST['trainer_id'] : null;
    $special_requirements = sanitizeInput($_POST['special_requirements']);
    $user_id = getUserId();
    
    // Validate inputs
    $errors = [];
    
    if (empty($centre_id)) {
        $errors[] = "Centre ID is required";
    }
    
    if (empty($booking_date)) {
        $errors[] = "Booking date is required";
    } elseif (strtotime($booking_date) < strtotime(date('Y-m-d'))) {
        $errors[] = "Booking date cannot be in the past";
    }
    
    if (empty($time_slot)) {
        $errors[] = "Time slot is required";
    }
    
    // Process time slot format (e.g., "10:00-11:00" to "10:00:00" and "11:00:00")
    if (strpos($time_slot, '-') !== false) {
        $time_parts = explode('-', $time_slot);
        $start_time = trim($time_parts[0]) . ':00';
        $end_time = trim($time_parts[1]) . ':00';
    } else {
        $start_time = $time_slot . ':00';
        $end_time = date('H:i:s', strtotime($start_time . ' +1 hour'));
    }
    
    // Check if the time slot is still available
    if (empty($errors)) {
        // First, find or create the slot for this date/time/centre combination
        $query = "SELECT slot_id FROM slots 
                  WHERE centre_id = :centre_id AND date = :booking_date 
                  AND start_time = :start_time";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':centre_id', $centre_id);
        $stmt->bindParam(':booking_date', $booking_date);
        $stmt->bindParam(':start_time', $start_time);
        $stmt->execute();
        $slot = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$slot) {
            // Create a new slot if it doesn't exist
            $query = "INSERT INTO slots (centre_id, date, start_time, end_time, status) 
                      VALUES (:centre_id, :booking_date, :start_time, :end_time, 'Available')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':centre_id', $centre_id);
            $stmt->bindParam(':booking_date', $booking_date);
            $stmt->bindParam(':start_time', $start_time);
            $stmt->bindParam(':end_time', $end_time);
            $stmt->execute();
            $slot_id = $db->lastInsertId();
        } else {
            $slot_id = $slot['slot_id'];
            
            // Check if this slot is already booked
            $query = "SELECT COUNT(*) FROM bookings 
                      WHERE slot_id = :slot_id AND status IN ('Confirmed', 'Pending')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':slot_id', $slot_id);
            $stmt->execute();
            
            if ($stmt->fetchColumn() > 0) {
                $errors[] = "This time slot is no longer available";
            }
        }
    }
    
    // Get centre details for pricing
    if (empty($errors)) {
        $query = "SELECT name, price_per_slot FROM indoor_centres WHERE centre_id = :centre_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':centre_id', $centre_id);
        $stmt->execute();
        $centre = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$centre) {
            $errors[] = "Centre not found";
        }
    }
    
    // Calculate total amount
    $facility_fee = $centre['price_per_slot'];
    $trainer_fee = $trainer_id ? 1500 : 0; // LKR 1500 for trainer
    $total_amount = $facility_fee + $trainer_fee;
    
    // If no errors, create the booking
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Insert booking using the correct schema
            $query = "INSERT INTO bookings (user_id, slot_id, trainer_id, special_requests, total_amount, status, type) 
                      VALUES (:user_id, :slot_id, :trainer_id, :special_requests, :total_amount, 'Pending', :type)";
            
            $booking_type = $trainer_id ? 'Both' : 'Facility';
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':slot_id', $slot_id);
            $stmt->bindParam(':trainer_id', $trainer_id);
            $stmt->bindParam(':special_requests', $special_requirements);
            $stmt->bindParam(':total_amount', $total_amount);
            $stmt->bindParam(':type', $booking_type);
            $stmt->execute();
            
            $booking_db_id = $db->lastInsertId();
            
            // Update slot status to Booked
            $query = "UPDATE slots SET status = 'Booked' WHERE slot_id = :slot_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':slot_id', $slot_id);
            $stmt->execute();
            
            $db->commit();
            
            // Redirect to payment page using the database booking ID
            header("Location: payment.php?booking_id=$booking_db_id");
            exit;
            
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "Error creating booking: " . $e->getMessage();
        }
    }
    
    // If there are errors, redirect back with error message
    if (!empty($errors)) {
        $error_message = implode(', ', $errors);
        header("Location: centre_details.php?id=$centre_id&error=" . urlencode($error_message));
        exit;
    }
} else {
    // If not POST request, redirect to centres page
    header('Location: centres.php');
    exit;
}
?>
