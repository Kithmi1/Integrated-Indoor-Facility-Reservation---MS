<?php
require_once 'database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Create password_resets table if it doesn't exist
    $create_table_query = "
    CREATE TABLE IF NOT EXISTS password_resets (
        user_id INT PRIMARY KEY,
        token VARCHAR(255) NOT NULL,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
    )";
    
    $db->exec($create_table_query);
    
    echo "Password reset table created successfully!<br>";
    
    // Clean up expired tokens
    $cleanup_query = "DELETE FROM password_resets WHERE expires_at < NOW()";
    $db->exec($cleanup_query);
    
    echo "Expired tokens cleaned up!<br>";
    echo "Forgot password functionality is now ready to use.";
    
} catch (PDOException $e) {
    echo "Error setting up password reset functionality: " . $e->getMessage();
}
?>
