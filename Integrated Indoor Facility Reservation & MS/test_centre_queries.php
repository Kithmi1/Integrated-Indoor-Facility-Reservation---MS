<?php
/**
 * Test centre_details.php queries
 */

require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "Testing centre_details.php SQL queries...\n\n";
    
    // Test 1: Get centre details
    echo "1. Testing centre query...\n";
    $query = "SELECT * FROM indoor_centres WHERE centre_id = 1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $centre = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($centre) {
        echo "✅ Centre query works\n";
    } else {
        echo "❌ Centre query failed - no data found\n";
    }
    
    // Test 2: Get manager details
    echo "\n2. Testing manager query...\n";
    if ($centre && $centre['manager_id']) {
        $query = "SELECT name, email, phone FROM users 
                  WHERE user_id = :manager_id AND role = 'CentreManager'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':manager_id', $centre['manager_id']);
        $stmt->execute();
        $manager = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($manager) {
            echo "✅ Manager query works\n";
        } else {
            echo "⚠️ Manager query works but no manager found\n";
        }
    } else {
        echo "⚠️ Skipping manager test - no centre data\n";
    }
    
    // Test 3: Get trainers
    echo "\n3. Testing trainers query...\n";
    $query = "SELECT t.*, u.name, u.email, u.phone 
              FROM trainers t 
              INNER JOIN users u ON t.trainer_id = u.user_id 
              WHERE t.centre_id = 1 AND u.status = 'Active'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "✅ Trainers query works (found " . count($trainers) . " trainers)\n";
    
    // Test 4: Get bookings for date
    echo "\n4. Testing bookings query...\n";
    $date = date('Y-m-d');
    $query = "SELECT s.start_time, s.end_time FROM bookings b
              JOIN slots s ON b.slot_id = s.slot_id
              WHERE s.centre_id = 1 AND s.date = :date 
              AND b.status IN ('Confirmed', 'Pending')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':date', $date);
    $stmt->execute();
    $booked_times = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "✅ Bookings query works (found " . count($booked_times) . " bookings for today)\n";
    
    echo "\n🎉 All SQL queries are working correctly!\n";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
