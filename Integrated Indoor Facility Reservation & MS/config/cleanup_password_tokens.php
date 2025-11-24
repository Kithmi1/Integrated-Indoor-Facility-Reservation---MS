<?php
/**
 * Cleanup Script for Password Reset Tokens
 * Run this script periodically to clean up expired tokens
 */

require_once 'database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Delete expired tokens
    $cleanup_query = "DELETE FROM password_resets WHERE expires_at < NOW()";
    $result = $db->exec($cleanup_query);
    
    echo "Cleanup completed. Removed {$result} expired password reset tokens.\n";
    
} catch (PDOException $e) {
    echo "Error during cleanup: " . $e->getMessage() . "\n";
}
?>
