<?php
require_once 'config/database.php';

try {
    $db = (new Database())->getConnection();
    
    echo "=== TRAINERS TABLE STRUCTURE ===\n";
    $result = $db->query('DESCRIBE trainers');
    while($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . ' - ' . $row['Type'] . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
