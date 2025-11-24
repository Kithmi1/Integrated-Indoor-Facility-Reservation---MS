<?php
require_once 'User.php';

/**
 * Trainer Class - Coaches, Referees, and Fitness Trainers
 */
class Trainer extends User {
    private $trainerID;
    private $specialization;
    private $availabilitySchedule;
    private $hourlyRate;
    private $centreId;

    public function __construct($db) {
        parent::__construct($db);
    }

    public function getDashboardUrl() {
        return '../trainer/dashboard.php';
    }

    public function getPermissions() {
        return ['manage_availability', 'view_bookings', 'accept_reject_sessions', 'view_feedback'];
    }

    public function getTrainerDetails() {
        try {
            $query = "SELECT t.*, ic.name as centre_name, ic.location
                     FROM trainers t
                     LEFT JOIN indoor_centres ic ON t.centre_id = ic.centre_id
                     WHERE t.trainer_id = :trainer_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':trainer_id', $this->user_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $details = $stmt->fetch(PDO::FETCH_ASSOC);
                $this->trainerID = $details['trainer_id'];
                $this->specialization = $details['specialization'];
                $this->availabilitySchedule = $details['availability_schedule'];
                $this->hourlyRate = $details['hourly_rate'];
                $this->centreId = $details['centre_id'];
                return $details;
            }
            return null;
        } catch (PDOException $e) {
            return null;
        }
    }

    public function updateAvailability($availability_schedule) {
        try {
            $query = "UPDATE trainers SET availability_schedule = :availability_schedule 
                     WHERE trainer_id = :trainer_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':availability_schedule', $availability_schedule);
            $stmt->bindParam(':trainer_id', $this->user_id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateTrainerProfile($specialization, $hourly_rate, $availability_schedule) {
        try {
            $query = "UPDATE trainers 
                     SET specialization = :specialization, 
                         hourly_rate = :hourly_rate, 
                         availability_schedule = :availability_schedule
                     WHERE trainer_id = :trainer_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':specialization', $specialization);
            $stmt->bindParam(':hourly_rate', $hourly_rate);
            $stmt->bindParam(':availability_schedule', $availability_schedule);
            $stmt->bindParam(':trainer_id', $this->user_id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getTrainerBookings($status = null) {
        try {
            $query = "SELECT b.*, s.date, s.start_time, s.end_time,
                     u.name as user_name, u.email, u.phone,
                     ic.name as centre_name, ic.location,
                     p.status as payment_status, p.amount
                     FROM bookings b
                     JOIN slots s ON b.slot_id = s.slot_id
                     JOIN users u ON b.user_id = u.user_id
                     JOIN indoor_centres ic ON s.centre_id = ic.centre_id
                     LEFT JOIN payments p ON b.booking_id = p.booking_id
                     WHERE b.trainer_id = :trainer_id";
            
            if ($status) {
                $query .= " AND b.status = :status";
            }
            
            $query .= " ORDER BY s.date DESC, s.start_time DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':trainer_id', $this->user_id);
            
            if ($status) {
                $stmt->bindParam(':status', $status);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function acceptBooking($booking_id) {
        try {
            // Verify booking belongs to this trainer
            $verifyQuery = "SELECT * FROM bookings WHERE booking_id = :booking_id AND trainer_id = :trainer_id";
            $verifyStmt = $this->db->prepare($verifyQuery);
            $verifyStmt->bindParam(':booking_id', $booking_id);
            $verifyStmt->bindParam(':trainer_id', $this->user_id);
            $verifyStmt->execute();
            
            if ($verifyStmt->rowCount() == 0) return false;
            
            $query = "UPDATE bookings SET status = 'Confirmed' WHERE booking_id = :booking_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':booking_id', $booking_id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function rejectBooking($booking_id, $reason = '') {
        try {
            $this->db->beginTransaction();
            
            // Get booking details
            $bookingQuery = "SELECT * FROM bookings WHERE booking_id = :booking_id AND trainer_id = :trainer_id";
            $bookingStmt = $this->db->prepare($bookingQuery);
            $bookingStmt->bindParam(':booking_id', $booking_id);
            $bookingStmt->bindParam(':trainer_id', $this->user_id);
            $bookingStmt->execute();
            
            if ($bookingStmt->rowCount() == 0) {
                $this->db->rollBack();
                return false;
            }
            
            $booking = $bookingStmt->fetch(PDO::FETCH_ASSOC);
            
            // Update booking status
            $updateQuery = "UPDATE bookings SET status = 'Cancelled', special_requests = :reason 
                           WHERE booking_id = :booking_id";
            $updateStmt = $this->db->prepare($updateQuery);
            $updateStmt->bindParam(':reason', $reason);
            $updateStmt->bindParam(':booking_id', $booking_id);
            $updateStmt->execute();
            
            // Release slot
            $slotQuery = "UPDATE slots SET status = 'Available' WHERE slot_id = :slot_id";
            $slotStmt = $this->db->prepare($slotQuery);
            $slotStmt->bindParam(':slot_id', $booking['slot_id']);
            $slotStmt->execute();
            
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function getTrainerFeedback() {
        try {
            $query = "SELECT f.*, u.name as user_name, b.booking_id,
                     s.date, s.start_time, s.end_time, ic.name as centre_name
                     FROM feedback f
                     JOIN users u ON f.user_id = u.user_id
                     LEFT JOIN bookings b ON f.booking_id = b.booking_id
                     LEFT JOIN slots s ON b.slot_id = s.slot_id
                     LEFT JOIN indoor_centres ic ON s.centre_id = ic.centre_id
                     WHERE f.trainer_id = :trainer_id
                     ORDER BY f.date DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':trainer_id', $this->user_id);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getAvailableTrainers($centre_id, $specialization = null) {
        try {
            $query = "SELECT t.*, u.name, u.email, u.phone
                     FROM trainers t
                     JOIN users u ON t.trainer_id = u.user_id
                     WHERE t.centre_id = :centre_id AND u.status = 'Active'";
            
            if ($specialization) {
                $query .= " AND t.specialization = :specialization";
            }
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':centre_id', $centre_id);
            
            if ($specialization) {
                $stmt->bindParam(':specialization', $specialization);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function updateSessionStatus($booking_id, $status) {
        try {
            // Verify booking belongs to this trainer
            $verifyQuery = "SELECT * FROM bookings WHERE booking_id = :booking_id AND trainer_id = :trainer_id";
            $verifyStmt = $this->db->prepare($verifyQuery);
            $verifyStmt->bindParam(':booking_id', $booking_id);
            $verifyStmt->bindParam(':trainer_id', $this->user_id);
            $verifyStmt->execute();
            
            if ($verifyStmt->rowCount() == 0) return false;
            
            $query = "UPDATE bookings SET status = :status WHERE booking_id = :booking_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':booking_id', $booking_id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    // Getters
    public function getTrainerID() { return $this->trainerID; }
    public function getSpecialization() { return $this->specialization; }
    public function getAvailabilitySchedule() { return $this->availabilitySchedule; }
    public function getHourlyRate() { return $this->hourlyRate; }
    public function getCentreId() { return $this->centreId; }
}
?>
