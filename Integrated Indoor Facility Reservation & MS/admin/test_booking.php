<?php
require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>🧪 Booking Process Test</h2>";
    
    // Test 1: Check if we can create a slot
    echo "<h3>Test 1: Creating a test slot</h3>";
    
    $centre_id = 1; // Assuming centre ID 1 exists
    $test_date = date('Y-m-d', strtotime('+1 day'));
    $test_time = '10:00:00';
    $end_time = '11:00:00';
    
    // Check if centre exists
    $query = "SELECT name FROM indoor_centres WHERE centre_id = :centre_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':centre_id', $centre_id);
    $stmt->execute();
    $centre = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$centre) {
        echo "<p style='color: red;'>❌ Centre ID $centre_id does not exist. Please create a centre first.</p>";
    } else {
        echo "<p style='color: green;'>✅ Centre found: " . $centre['name'] . "</p>";
        
        // Try to create a slot
        $query = "INSERT INTO slots (centre_id, date, start_time, end_time, status) 
                  VALUES (:centre_id, :date, :start_time, :end_time, 'Available')
                  ON DUPLICATE KEY UPDATE slot_id = slot_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':centre_id', $centre_id);
        $stmt->bindParam(':date', $test_date);
        $stmt->bindParam(':start_time', $test_time);
        $stmt->bindParam(':end_time', $end_time);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✅ Test slot created/verified for $test_date at $test_time</p>";
            
            // Get the slot ID
            $query = "SELECT slot_id FROM slots WHERE centre_id = :centre_id AND date = :date AND start_time = :start_time";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':centre_id', $centre_id);
            $stmt->bindParam(':date', $test_date);
            $stmt->bindParam(':start_time', $test_time);
            $stmt->execute();
            $slot = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($slot) {
                echo "<p>Slot ID: " . $slot['slot_id'] . "</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Failed to create test slot</p>";
        }
    }
    
    // Test 2: Check if we can query bookings correctly
    echo "<h3>Test 2: Testing booking queries</h3>";
    
    $query = "SELECT b.booking_id, b.status, s.date, s.start_time, c.name as centre_name
              FROM bookings b
              INNER JOIN slots s ON b.slot_id = s.slot_id
              INNER JOIN indoor_centres c ON s.centre_id = c.centre_id
              LIMIT 5";
    
    try {
        $stmt = $db->prepare($query);
        $stmt->execute();
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p style='color: green;'>✅ Booking query works correctly!</p>";
        echo "<p>Found " . count($bookings) . " bookings</p>";
        
        if (count($bookings) > 0) {
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>Booking ID</th><th>Status</th><th>Date</th><th>Time</th><th>Centre</th></tr>";
            foreach ($bookings as $booking) {
                echo "<tr>";
                echo "<td>" . $booking['booking_id'] . "</td>";
                echo "<td>" . $booking['status'] . "</td>";
                echo "<td>" . $booking['date'] . "</td>";
                echo "<td>" . $booking['start_time'] . "</td>";
                echo "<td>" . $booking['centre_name'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Booking query failed: " . $e->getMessage() . "</p>";
    }
    
    // Test 3: Show table structures
    echo "<h3>Test 3: Current Table Structures</h3>";
    
    $tables = ['bookings', 'slots', 'indoor_centres'];
    foreach ($tables as $table) {
        echo "<h4>$table table:</h4>";
        $query = "DESCRIBE $table";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' cellpadding='3'>";
        echo "<tr><th>Field</th><th>Type</th><th>Key</th></tr>";
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>" . $column['Field'] . "</td>";
            echo "<td>" . $column['Type'] . "</td>";
            echo "<td>" . $column['Key'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h3>✅ Database Test Complete!</h3>";
    echo "<p><a href='../centres.php'>Test Booking Process</a> | <a href='dashboard.php'>Back to Admin</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Booking Process Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        h2 { color: #333; }
        h3 { color: #666; border-bottom: 1px solid #eee; padding-bottom: 5px; }
    </style>
</head>
<body>
</body>
</html>
