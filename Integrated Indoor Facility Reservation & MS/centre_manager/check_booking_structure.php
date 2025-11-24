<?php
require_once '../config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();

    echo "=== Checking bookings table structure ===\n";
    $stmt = $pdo->query("DESCRIBE bookings");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $column) {
        echo $column['Field'] . " (" . $column['Type'] . ") - " . $column['Key'] . "\n";
    }
    
    echo "\n=== Checking indoor_centres table structure ===\n";
    $stmt = $pdo->query("DESCRIBE indoor_centres");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $column) {
        echo $column['Field'] . " (" . $column['Type'] . ") - " . $column['Key'] . "\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
