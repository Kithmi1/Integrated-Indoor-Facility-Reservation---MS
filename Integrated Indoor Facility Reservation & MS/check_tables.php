<?php
require_once 'config/database.php';

try {
    $db = (new Database())->getConnection();
    
    echo "=== BOOKINGS TABLE STRUCTURE ===\n";
    $result = $db->query('DESCRIBE bookings');
    while($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . ' - ' . $row['Type'] . "\n";
    }
    
    echo "\n=== SLOTS TABLE STRUCTURE ===\n";
    $result = $db->query('DESCRIBE slots');
    while($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . ' - ' . $row['Type'] . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
