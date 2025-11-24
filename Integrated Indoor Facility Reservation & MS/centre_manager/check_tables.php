<?php
require_once '../config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();

    echo "=== Checking existing tables ===\n";
    
    // Show all tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Existing tables:\n";
    foreach ($tables as $table) {
        echo "- $table\n";
    }
    
    echo "\n=== Checking centres table structure ===\n";
    if (in_array('centres', $tables)) {
        $stmt = $pdo->query("DESCRIBE centres");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($columns as $column) {
            echo $column['Field'] . " (" . $column['Type'] . ")\n";
        }
    } else {
        echo "centres table does not exist!\n";
    }
    
    echo "\n=== Checking users table structure ===\n";
    if (in_array('users', $tables)) {
        $stmt = $pdo->query("DESCRIBE users");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($columns as $column) {
            echo $column['Field'] . " (" . $column['Type'] . ")\n";
        }
    } else {
        echo "users table does not exist!\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
