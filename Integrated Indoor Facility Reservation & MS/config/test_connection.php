<?php
/**
 * Database Connection Test
 * Simple script to test if database connection is working
 */

require_once 'database.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        // Test query
        $stmt = $conn->prepare("SELECT 1 as test");
        $stmt->execute();
        $result = $stmt->fetch();
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Database connection successful',
            'config' => $database->getConfig(),
            'test_query' => $result ? 'passed' : 'failed'
        ]);
    } else {
        throw new Exception('Failed to get database connection');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'config' => (new Database())->getConfig()
    ]);
}
?>
