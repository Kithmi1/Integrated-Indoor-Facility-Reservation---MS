<?php
require_once 'User.php';

/**
 * CentreManager Class - Manages a specific indoor centre
 */
class CentreManager extends User {
    private $centreManagerID;
    private $assignedCentre;

    public function __construct($db) {
        parent::__construct($db);
    }

    public function getDashboardUrl() {
        return '../centre_manager/dashboard.php';
    }

    public function getPermissions() {
        return ['manage_centre', 'view_bookings', 'manage_trainers', 'view_feedback', 'generate_reports'];
    }

    public function getAssignedCentre() {
        try {
            $query = "SELECT * FROM indoor_centres WHERE manager_id = :manager_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':manager_id', $this->user_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $this->assignedCentre = $stmt->fetch(PDO::FETCH_ASSOC);
                return $this->assignedCentre;
            }
            return null;
        } catch (PDOException $e) {
            return null;
        }
    }

    public function updateCentreDetails($name, $location, $capacity, $facilities, $price_per_slot, $status) {
        try {
            $centre = $this->getAssignedCentre();
            if (!$centre) return false;
            
            $query = "UPDATE indoor_centres 
                     SET name = :name, location = :location, capacity = :capacity, 
                         facilities = :facilities, price_per_slot = :price_per_slot, status = :status
                     WHERE centre_id = :centre_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':location', $location);
            $stmt->bindParam(':capacity', $capacity);
            $stmt->bindParam(':facilities', $facilities);
            $stmt->bindParam(':price_per_slot', $price_per_slot);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':centre_id', $centre['centre_id']);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getCentreBookings($date_from = null, $date_to = null) {
        try {
            $centre = $this->getAssignedCentre();
            if (!$centre) return [];
            
            $query = "SELECT b.*, s.date, s.start_time, s.end_time,
                     u.name as user_name, u.email, u.phone,
                     t.name as trainer_name, tr.specialization,
                     p.status as payment_status, p.amount
                     FROM bookings b
                     JOIN slots s ON b.slot_id = s.slot_id
                     JOIN users u ON b.user_id = u.user_id
                     LEFT JOIN trainers tr ON b.trainer_id = tr.trainer_id
                     LEFT JOIN users t ON tr.trainer_id = t.user_id
                     LEFT JOIN payments p ON b.booking_id = p.booking_id
                     WHERE s.centre_id = :centre_id";
            
            if ($date_from && $date_to) {
                $query .= " AND s.date BETWEEN :date_from AND :date_to";
            }
            
            $query .= " ORDER BY s.date DESC, s.start_time DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':centre_id', $centre['centre_id']);
            
            if ($date_from && $date_to) {
                $stmt->bindParam(':date_from', $date_from);
                $stmt->bindParam(':date_to', $date_to);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function updateBookingStatus($booking_id, $status) {
        try {
            $centre = $this->getAssignedCentre();
            if (!$centre) return false;
            
            // Verify booking belongs to this centre
            $verifyQuery = "SELECT b.booking_id FROM bookings b
                           JOIN slots s ON b.slot_id = s.slot_id
                           WHERE b.booking_id = :booking_id AND s.centre_id = :centre_id";
            $verifyStmt = $this->db->prepare($verifyQuery);
            $verifyStmt->bindParam(':booking_id', $booking_id);
            $verifyStmt->bindParam(':centre_id', $centre['centre_id']);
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

    public function createSlots($date, $slots_data) {
        try {
            $centre = $this->getAssignedCentre();
            if (!$centre) return false;
            
            $this->db->beginTransaction();
            
            foreach ($slots_data as $slot) {
                $query = "INSERT INTO slots (centre_id, date, start_time, end_time) 
                         VALUES (:centre_id, :date, :start_time, :end_time)";
                $stmt = $this->db->prepare($query);
                $stmt->bindParam(':centre_id', $centre['centre_id']);
                $stmt->bindParam(':date', $date);
                $stmt->bindParam(':start_time', $slot['start_time']);
                $stmt->bindParam(':end_time', $slot['end_time']);
                
                if (!$stmt->execute()) {
                    $this->db->rollBack();
                    return false;
                }
            }
            
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function getCentreTrainers() {
        try {
            $centre = $this->getAssignedCentre();
            if (!$centre) return [];
            
            $query = "SELECT t.*, u.name, u.email, u.phone, u.status
                     FROM trainers t
                     JOIN users u ON t.trainer_id = u.user_id
                     WHERE t.centre_id = :centre_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':centre_id', $centre['centre_id']);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function addTrainer($user_id, $specialization, $hourly_rate) {
        try {
            $centre = $this->getAssignedCentre();
            if (!$centre) return false;
            
            $this->db->beginTransaction();
            
            // Update user role to Trainer
            $updateUserQuery = "UPDATE users SET role = 'Trainer' WHERE user_id = :user_id";
            $updateUserStmt = $this->db->prepare($updateUserQuery);
            $updateUserStmt->bindParam(':user_id', $user_id);
            $updateUserStmt->execute();
            
            // Add trainer record
            $addTrainerQuery = "INSERT INTO trainers (trainer_id, specialization, centre_id, hourly_rate) 
                               VALUES (:trainer_id, :specialization, :centre_id, :hourly_rate)";
            $addTrainerStmt = $this->db->prepare($addTrainerQuery);
            $addTrainerStmt->bindParam(':trainer_id', $user_id);
            $addTrainerStmt->bindParam(':specialization', $specialization);
            $addTrainerStmt->bindParam(':centre_id', $centre['centre_id']);
            $addTrainerStmt->bindParam(':hourly_rate', $hourly_rate);
            
            if ($addTrainerStmt->execute()) {
                $this->db->commit();
                return true;
            }
            
            $this->db->rollBack();
            return false;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function getCentreFeedback() {
        try {
            $centre = $this->getAssignedCentre();
            if (!$centre) return [];
            
            $query = "SELECT f.*, u.name as user_name, ic.name as centre_name
                     FROM feedback f
                     JOIN users u ON f.user_id = u.user_id
                     LEFT JOIN indoor_centres ic ON f.centre_id = ic.centre_id
                     WHERE f.centre_id = :centre_id
                     ORDER BY f.date DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':centre_id', $centre['centre_id']);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function generateCentreReport($type, $date_from = null, $date_to = null) {
        try {
            $centre = $this->getAssignedCentre();
            if (!$centre) return [];
            
            $reportData = [];
            
            switch ($type) {
                case 'Usage':
                    $query = "SELECT DATE(s.date) as booking_date, 
                             COUNT(b.booking_id) as total_bookings,
                             SUM(CASE WHEN b.status = 'Completed' THEN 1 ELSE 0 END) as completed_bookings,
                             SUM(CASE WHEN b.status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled_bookings
                             FROM slots s
                             LEFT JOIN bookings b ON s.slot_id = b.slot_id
                             WHERE s.centre_id = :centre_id";
                    if ($date_from && $date_to) {
                        $query .= " AND s.date BETWEEN :date_from AND :date_to";
                    }
                    $query .= " GROUP BY DATE(s.date) ORDER BY booking_date DESC";
                    break;
                
                case 'Revenue':
                    $query = "SELECT DATE(p.transaction_date) as payment_date,
                             SUM(p.amount) as daily_revenue,
                             COUNT(p.payment_id) as total_payments
                             FROM payments p
                             JOIN bookings b ON p.booking_id = b.booking_id
                             JOIN slots s ON b.slot_id = s.slot_id
                             WHERE s.centre_id = :centre_id AND p.status = 'Paid'";
                    if ($date_from && $date_to) {
                        $query .= " AND p.transaction_date BETWEEN :date_from AND :date_to";
                    }
                    $query .= " GROUP BY DATE(p.transaction_date) ORDER BY payment_date DESC";
                    break;
            }
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':centre_id', $centre['centre_id']);
            if ($date_from && $date_to) {
                $stmt->bindParam(':date_from', $date_from);
                $stmt->bindParam(':date_to', $date_to);
            }
            $stmt->execute();
            $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Save report
            $saveQuery = "INSERT INTO reports (generated_by, report_type, report_data) 
                         VALUES (:generated_by, :report_type, :report_data)";
            $saveStmt = $this->db->prepare($saveQuery);
            $saveStmt->bindParam(':generated_by', $this->user_id);
            $saveStmt->bindParam(':report_type', $type);
            $saveStmt->bindParam(':report_data', json_encode($reportData));
            $saveStmt->execute();
            
            return $reportData;
        } catch (PDOException $e) {
            return [];
        }
    }
}
?>
