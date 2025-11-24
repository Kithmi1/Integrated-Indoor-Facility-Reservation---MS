<?php
/**
 * Create Demo Users Script
 * This script creates demo users for testing the system
 */

require_once 'database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Hash passwords for demo users
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $manager_password = password_hash('manager123', PASSWORD_DEFAULT);
    $trainer_password = password_hash('trainer123', PASSWORD_DEFAULT);
    $user_password = password_hash('user123', PASSWORD_DEFAULT);
    
    // Clear existing demo users first (optional)
    $emails = ['admin@indoorhub.com', 'manager@indoorhub.com', 'trainer@indoorhub.com', 'user@indoorhub.com'];
    $delete_query = "DELETE FROM users WHERE email IN ('" . implode("','", $emails) . "')";
    $db->exec($delete_query);
    
    // Insert demo users
    $demo_users = [
        [
            'name' => 'System Administrator',
            'email' => 'admin@indoorhub.com',
            'password' => $admin_password,
            'role' => 'Administrator',
            'phone' => '0771234567'
        ],
        [
            'name' => 'Centre Manager',
            'email' => 'manager@indoorhub.com',
            'password' => $manager_password,
            'role' => 'CentreManager',
            'phone' => '0771234568'
        ],
        [
            'name' => 'Sports Trainer',
            'email' => 'trainer@indoorhub.com',
            'password' => $trainer_password,
            'role' => 'Trainer',
            'phone' => '0771234569'
        ],
        [
            'name' => 'Registered User',
            'email' => 'user@indoorhub.com',
            'password' => $user_password,
            'role' => 'RegisteredUser',
            'phone' => '0771234570'
        ]
    ];
    
    $insert_query = "INSERT INTO users (name, email, password, role, phone, status) VALUES (?, ?, ?, ?, ?, 'Active')";
    $stmt = $db->prepare($insert_query);
    
    foreach ($demo_users as $user) {
        $stmt->execute([
            $user['name'],
            $user['email'],
            $user['password'],
            $user['role'],
            $user['phone']
        ]);
    }
    
    echo "Demo users created successfully!\n\n";
    echo "Demo Login Credentials:\n";
    echo "=======================\n";
    foreach ($demo_users as $user) {
        $plain_password = '';
        switch ($user['email']) {
            case 'admin@indoorhub.com':
                $plain_password = 'admin123';
                break;
            case 'manager@indoorhub.com':
                $plain_password = 'manager123';
                break;
            case 'trainer@indoorhub.com':
                $plain_password = 'trainer123';
                break;
            case 'user@indoorhub.com':
                $plain_password = 'user123';
                break;
        }
        echo "Role: {$user['role']}\n";
        echo "Email: {$user['email']}\n";
        echo "Password: {$plain_password}\n";
        echo "---\n";
    }
    
} catch (PDOException $e) {
    echo "Error creating demo users: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
