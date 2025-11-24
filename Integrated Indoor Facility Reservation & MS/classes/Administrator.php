<?php
require_once 'User.php';

/**
 * Administrator Class - Manages entire system
 */
class Administrator extends User {
    private $adminPrivileges;

    public function __construct($db) {
        parent::__construct($db);
        $this->adminPrivileges = [
            'manage_users', 'manage_centres', 'view_all_bookings', 
            'generate_reports', 'system_settings'
        ];
    }

    public function getDashboardUrl() {
        return '../admin/dashboard.php';
    }

    public function getPermissions() {
        return $this->adminPrivileges;
    }

    public function getAllUsers() {
        try {
            $query = "SELECT user_id, name, email, role, phone, status, created_at FROM users ORDER BY created_at DESC";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getAllCentres() {
        try {
            $query = "SELECT ic.*, u.name as manager_name 
                     FROM indoor_centres ic 
                     LEFT JOIN users u ON ic.manager_id = u.user_id 
                     ORDER BY ic.created_at DESC";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function createCentre($name, $location, $capacity, $facilities, $price_per_slot, $manager_id = null) {
        try {
            $query = "INSERT INTO indoor_centres (name, location, capacity, facilities, price_per_slot, manager_id) 
                     VALUES (:name, :location, :capacity, :facilities, :price_per_slot, :manager_id)";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':location', $location);
            $stmt->bindParam(':capacity', $capacity);
            $stmt->bindParam(':facilities', $facilities);
            $stmt->bindParam(':price_per_slot', $price_per_slot);
            $stmt->bindParam(':manager_id', $manager_id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateUserStatus($user_id, $status) {
        try {
            $query = "UPDATE users SET status = :status WHERE user_id = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':user_id', $user_id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function deleteUser($user_id) {
        try {
            $query = "DELETE FROM users WHERE user_id = :user_id AND role != 'Administrator'";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function generateSystemReport($type, $date_from = null, $date_to = null) {
        try {
            $reportData = [];
            
            switch ($type) {
                case 'Usage':
                    $query = "SELECT ic.name as centre_name, COUNT(b.booking_id) as total_bookings,
                             SUM(CASE WHEN b.status = 'Completed' THEN 1 ELSE 0 END) as completed_bookings
                             FROM indoor_centres ic 
                             LEFT JOIN slots s ON ic.centre_id = s.centre_id
                             LEFT JOIN bookings b ON s.slot_id = b.slot_id";
                    if ($date_from && $date_to) {
                        $query .= " WHERE s.date BETWEEN :date_from AND :date_to";
                    }
                    $query .= " GROUP BY ic.centre_id";
                    break;
                
                case 'Revenue':
                    $query = "SELECT ic.name as centre_name, SUM(p.amount) as total_revenue,
                             COUNT(p.payment_id) as total_payments
                             FROM indoor_centres ic 
                             LEFT JOIN slots s ON ic.centre_id = s.centre_id
                             LEFT JOIN bookings b ON s.slot_id = b.slot_id
                             LEFT JOIN payments p ON b.booking_id = p.booking_id
                             WHERE p.status = 'Paid'";
                    if ($date_from && $date_to) {
                        $query .= " AND p.transaction_date BETWEEN :date_from AND :date_to";
                    }
                    $query .= " GROUP BY ic.centre_id";
                    break;
            }
            
            $stmt = $this->db->prepare($query);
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
