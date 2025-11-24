<?php
require_once '../config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();

    echo "=== Checking slots table structure ===\n";
    $stmt = $pdo->query("DESCRIBE slots");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $column) {
        echo $column['Field'] . " (" . $column['Type'] . ") - " . $column['Key'] . "\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
