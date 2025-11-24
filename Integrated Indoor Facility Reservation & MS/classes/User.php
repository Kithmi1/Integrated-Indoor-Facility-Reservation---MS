<?php
/**
 * Abstract User Class - Base class for all user types
 * Indoor Hub - Integrated Indoor Facility Reservation & Management System
 */

abstract class User {
    protected $user_id;
    protected $name;
    protected $email;
    protected $password;
    protected $role;
    protected $phone;
    protected $status;
    protected $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // Abstract methods to be implemented by subclasses
    abstract public function getDashboardUrl();
    abstract public function getPermissions();

    // Common user methods
    public function register($name, $email, $password, $role, $phone) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users (name, email, password, role, phone, status) 
                     VALUES (:name, :email, :password, :role, :phone, 'Active')";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password', $hashedPassword);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':phone', $phone);
            
            if ($stmt->execute()) {
                return $this->db->lastInsertId();
            }
            return false;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function login($email, $password) {
        try {
            $query = "SELECT * FROM users WHERE email = :email AND status = 'Active'";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                if (password_verify($password, $user['password'])) {
                    $this->loadUserData($user);
                    return true;
                }
            }
            return false;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function loadUserData($userData) {
        $this->user_id = $userData['user_id'];
        $this->name = $userData['name'];
        $this->email = $userData['email'];
        $this->role = $userData['role'];
        $this->phone = $userData['phone'] ?? '';
        $this->status = $userData['status'] ?? 'Active';
    }

    public function updateProfile($name, $phone) {
        try {
            $query = "UPDATE users SET name = :name, phone = :phone WHERE user_id = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':user_id', $this->user_id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function changePassword($currentPassword, $newPassword) {
        try {
            // Verify current password
            $query = "SELECT password FROM users WHERE user_id = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $this->user_id);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!password_verify($currentPassword, $user['password'])) {
                return false;
            }
            
            // Update password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateQuery = "UPDATE users SET password = :password WHERE user_id = :user_id";
            $updateStmt = $this->db->prepare($updateQuery);
            $updateStmt->bindParam(':password', $hashedPassword);
            $updateStmt->bindParam(':user_id', $this->user_id);
            
            return $updateStmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    // Getters
    public function getUserId() { return $this->user_id; }
    public function getName() { return $this->name; }
    public function getEmail() { return $this->email; }
    public function getRole() { return $this->role; }
    public function getPhone() { return $this->phone; }
    public function getStatus() { return $this->status; }
}
?>
