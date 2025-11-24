<?php
require_once 'User.php';

/**
 * RegisteredUser Class - Regular users who can make bookings
 */
class RegisteredUser extends User {
    private $regUserID;
    private $paymentHistory;
    private $bookingHistory;

    public function __construct($db) {
        parent::__construct($db);
    }

    public function getDashboardUrl() {
        return '../user/dashboard.php';
    }

    public function getPermissions() {
        return ['view_centres', 'make_bookings', 'view_own_bookings', 'submit_feedback'];
    }

    public function searchCentres($location = '', $sport_type = '', $date = '', $price_range = '') {
        try {
            $query = "SELECT * FROM indoor_centres WHERE status = 'Open'";
            $params = [];
            
            if (!empty($location)) {
                $query .= " AND location LIKE :location";
                $params[':location'] = "%$location%";
            }
            
            if (!empty($sport_type)) {
                $query .= " AND facilities LIKE :sport_type";
                $params[':sport_type'] = "%$sport_type%";
            }
            
            if (!empty($price_range)) {
                list($min, $max) = explode('-', $price_range);
                $query .= " AND price_per_slot BETWEEN :min_price AND :max_price";
                $params[':min_price'] = $min;
                $params[':max_price'] = $max;
            }
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getAvailableSlots($centre_id, $date) {
        try {
            $query = "SELECT * FROM slots 
                     WHERE centre_id = :centre_id AND date = :date AND status = 'Available'
                     ORDER BY start_time";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':centre_id', $centre_id);
            $stmt->bindParam(':date', $date);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function createBooking($slot_id, $trainer_id = null, $special_requests = '') {
        try {
            $this->db->beginTransaction();
            
            // Get slot and centre information
            $slotQuery = "SELECT s.*, ic.price_per_slot 
                         FROM slots s 
                         JOIN indoor_centres ic ON s.centre_id = ic.centre_id 
                         WHERE s.slot_id = :slot_id AND s.status = 'Available'";
            $slotStmt = $this->db->prepare($slotQuery);
            $slotStmt->bindParam(':slot_id', $slot_id);
            $slotStmt->execute();
            
            if ($slotStmt->rowCount() == 0) {
                $this->db->rollBack();
                return false;
            }
            
            $slot = $slotStmt->fetch(PDO::FETCH_ASSOC);
            $total_amount = $slot['price_per_slot'];
            
            // Add trainer cost if applicable
            if ($trainer_id) {
                $trainerQuery = "SELECT hourly_rate FROM trainers WHERE trainer_id = :trainer_id";
                $trainerStmt = $this->db->prepare($trainerQuery);
                $trainerStmt->bindParam(':trainer_id', $trainer_id);
                $trainerStmt->execute();
                $trainer = $trainerStmt->fetch(PDO::FETCH_ASSOC);
                $total_amount += $trainer['hourly_rate'];
            }
            
            // Create booking
            $bookingQuery = "INSERT INTO bookings (user_id, slot_id, trainer_id, total_amount, special_requests, type) 
                           VALUES (:user_id, :slot_id, :trainer_id, :total_amount, :special_requests, :type)";
            $bookingStmt = $this->db->prepare($bookingQuery);
            $bookingStmt->bindParam(':user_id', $this->user_id);
            $bookingStmt->bindParam(':slot_id', $slot_id);
            $bookingStmt->bindParam(':trainer_id', $trainer_id);
            $bookingStmt->bindParam(':total_amount', $total_amount);
            $bookingStmt->bindParam(':special_requests', $special_requests);
            
            $type = $trainer_id ? 'Both' : 'Facility';
            $bookingStmt->bindParam(':type', $type);
            
            if (!$bookingStmt->execute()) {
                $this->db->rollBack();
                return false;
            }
            
            $booking_id = $this->db->lastInsertId();
            
            // Update slot status
            $updateSlotQuery = "UPDATE slots SET status = 'Pending' WHERE slot_id = :slot_id";
            $updateSlotStmt = $this->db->prepare($updateSlotQuery);
            $updateSlotStmt->bindParam(':slot_id', $slot_id);
            $updateSlotStmt->execute();
            
            $this->db->commit();
            return $booking_id;
            
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function getMyBookings() {
        try {
            $query = "SELECT b.*, s.date, s.start_time, s.end_time, 
                     ic.name as centre_name, ic.location,
                     t.name as trainer_name, tr.specialization,
                     p.status as payment_status
                     FROM bookings b
                     JOIN slots s ON b.slot_id = s.slot_id
                     JOIN indoor_centres ic ON s.centre_id = ic.centre_id
                     LEFT JOIN trainers tr ON b.trainer_id = tr.trainer_id
                     LEFT JOIN users t ON tr.trainer_id = t.user_id
                     LEFT JOIN payments p ON b.booking_id = p.booking_id
                     WHERE b.user_id = :user_id
                     ORDER BY s.date DESC, s.start_time DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $this->user_id);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function cancelBooking($booking_id) {
        try {
            $this->db->beginTransaction();
            
            // Get booking details
            $bookingQuery = "SELECT * FROM bookings WHERE booking_id = :booking_id AND user_id = :user_id";
            $bookingStmt = $this->db->prepare($bookingQuery);
            $bookingStmt->bindParam(':booking_id', $booking_id);
            $bookingStmt->bindParam(':user_id', $this->user_id);
            $bookingStmt->execute();
            
            if ($bookingStmt->rowCount() == 0) {
                $this->db->rollBack();
                return false;
            }
            
            $booking = $bookingStmt->fetch(PDO::FETCH_ASSOC);
            
            // Update booking status
            $updateBookingQuery = "UPDATE bookings SET status = 'Cancelled' WHERE booking_id = :booking_id";
            $updateBookingStmt = $this->db->prepare($updateBookingQuery);
            $updateBookingStmt->bindParam(':booking_id', $booking_id);
            $updateBookingStmt->execute();
            
            // Release slot
            $updateSlotQuery = "UPDATE slots SET status = 'Available' WHERE slot_id = :slot_id";
            $updateSlotStmt = $this->db->prepare($updateSlotQuery);
            $updateSlotStmt->bindParam(':slot_id', $booking['slot_id']);
            $updateSlotStmt->execute();
            
            $this->db->commit();
            return true;
            
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function submitFeedback($centre_id, $trainer_id = null, $booking_id = null, $rating, $comment) {
        try {
            $query = "INSERT INTO feedback (user_id, centre_id, trainer_id, booking_id, rating, comment) 
                     VALUES (:user_id, :centre_id, :trainer_id, :booking_id, :rating, :comment)";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $this->user_id);
            $stmt->bindParam(':centre_id', $centre_id);
            $stmt->bindParam(':trainer_id', $trainer_id);
            $stmt->bindParam(':booking_id', $booking_id);
            $stmt->bindParam(':rating', $rating);
            $stmt->bindParam(':comment', $comment);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>
