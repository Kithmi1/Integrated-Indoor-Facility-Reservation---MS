<?php
require_once '../config/database.php';

try {
    // Create database connection
    $database = new Database();
    $pdo = $database->getConnection();

    // Check if indoor_centres table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'indoor_centres'");
    if ($stmt->rowCount() == 0) {
        echo "⚠️ indoor_centres table doesn't exist. Creating it...\n";
        
        $create_centres = "
        CREATE TABLE indoor_centres (
            centre_id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            location VARCHAR(255) NOT NULL,
            description TEXT,
            facilities TEXT,
            contact_info VARCHAR(255),
            status ENUM('Active', 'Inactive') DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        $pdo->exec($create_centres);
        echo "✓ indoor_centres table created\n";
    }

    // Create time_slots table if it doesn't exist
    $create_time_slots = "
    CREATE TABLE IF NOT EXISTS time_slots (
        id INT AUTO_INCREMENT PRIMARY KEY,
        centre_id INT NOT NULL,
        day_of_week INT NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        sport VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE CASCADE
    )";
    
    $pdo->exec($create_time_slots);
    echo "✓ time_slots table created/verified\n";

    // Check if trainers table already exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'trainers'");
    if ($stmt->rowCount() > 0) {
        echo "ℹ️ trainers table already exists\n";
    } else {
        // Create trainers table if it doesn't exist
        $create_trainers = "
        CREATE TABLE trainers (
            trainer_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            centre_id INT NOT NULL,
            phone VARCHAR(15),
            specialization VARCHAR(100),
            experience_years INT DEFAULT 0,
            hourly_rate DECIMAL(10,2) DEFAULT 0,
            bio TEXT,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
            FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE CASCADE,
            UNIQUE KEY unique_user_centre (user_id, centre_id)
        )";
        
        $pdo->exec($create_trainers);
        echo "✓ trainers table created\n";
    }

    // Check if trainer_sessions table already exists  
    $stmt = $pdo->query("SHOW TABLES LIKE 'trainer_sessions'");
    if ($stmt->rowCount() > 0) {
        echo "ℹ️ trainer_sessions table already exists\n";
    } else {
        // Create trainer_sessions table if it doesn't exist
        $create_trainer_sessions = "
        CREATE TABLE trainer_sessions (
            session_id INT AUTO_INCREMENT PRIMARY KEY,
            trainer_id INT NOT NULL,
            centre_id INT NOT NULL,
            session_date DATE NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            sport VARCHAR(100) NOT NULL,
            client_name VARCHAR(100),
            session_type ENUM('individual', 'group') DEFAULT 'individual',
            participants INT DEFAULT 1,
            rate DECIMAL(10,2) NOT NULL,
            earnings DECIMAL(10,2) NOT NULL,
            status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (trainer_id) REFERENCES trainers(trainer_id) ON DELETE CASCADE,
            FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE CASCADE
        )";
        
        $pdo->exec($create_trainer_sessions);
        echo "✓ trainer_sessions table created\n";
    }

    // Create centre_managers table for centre manager assignments
    $create_centre_managers = "
    CREATE TABLE IF NOT EXISTS centre_managers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        centre_id INT NOT NULL,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_centre (user_id, centre_id)
    )";
    
    $pdo->exec($create_centre_managers);
    echo "✓ centre_managers table created/verified\n";

    echo "\nAll required tables have been created successfully!";

} catch (PDOException $e) {
    echo "Error creating tables: " . $e->getMessage();
}
?>
