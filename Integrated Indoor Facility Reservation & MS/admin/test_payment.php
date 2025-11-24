<?php
require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>🔧 Payment System Test</h2>";
    
    // Test the payment query structure
    echo "<h3>Test 1: Payment Query Structure</h3>";
    
    $test_query = "SELECT b.booking_id, b.status, b.total_amount, c.name as centre_name, c.centre_id, 
                          s.date as booking_date, s.start_time, s.end_time, u.name as trainer_name
                   FROM bookings b 
                   INNER JOIN slots s ON b.slot_id = s.slot_id
                   INNER JOIN indoor_centres c ON s.centre_id = c.centre_id 
                   LEFT JOIN trainers t ON b.trainer_id = t.trainer_id 
                   LEFT JOIN users u ON t.trainer_id = u.user_id 
                   LIMIT 3";
    
    try {
        $stmt = $db->prepare($test_query);
        $stmt->execute();
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p style='color: green;'>✅ Payment query structure is correct!</p>";
        echo "<p>Found " . count($bookings) . " bookings to test with</p>";
        
        if (count($bookings) > 0) {
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>Booking ID</th><th>Centre</th><th>Date</th><th>Time</th><th>Amount</th><th>Test Link</th></tr>";
            foreach ($bookings as $booking) {
                $time_display = date('g:i A', strtotime($booking['start_time'])) . ' - ' . date('g:i A', strtotime($booking['end_time']));
                echo "<tr>";
                echo "<td>" . $booking['booking_id'] . "</td>";
                echo "<td>" . $booking['centre_name'] . "</td>";
                echo "<td>" . date('M d, Y', strtotime($booking['booking_date'])) . "</td>";
                echo "<td>" . $time_display . "</td>";
                echo "<td>LKR " . number_format($booking['total_amount'], 2) . "</td>";
                echo "<td><a href='../payment.php?booking_id=" . $booking['booking_id'] . "' target='_blank'>Test Payment</a></td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Query failed: " . $e->getMessage() . "</p>";
    }
    
    // Test 2: Check for missing columns
    echo "<h3>Test 2: Database Schema Check</h3>";
    
    $tables_to_check = [
        'bookings' => ['booking_id', 'slot_id', 'user_id', 'trainer_id', 'total_amount', 'status'],
        'slots' => ['slot_id', 'centre_id', 'date', 'start_time', 'end_time'],
        'indoor_centres' => ['centre_id', 'name', 'location', 'price_per_slot']
    ];
    
    foreach ($tables_to_check as $table => $required_columns) {
        echo "<h4>$table table:</h4>";
        $query = "DESCRIBE $table";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $existing_columns = array_column($columns, 'Field');
        
        foreach ($required_columns as $required_col) {
            if (in_array($required_col, $existing_columns)) {
                echo "<span style='color: green;'>✅ $required_col</span><br>";
            } else {
                echo "<span style='color: red;'>❌ Missing: $required_col</span><br>";
            }
        }
    }
    
    echo "<h3>✅ Test Complete!</h3>";
    echo "<p><a href='../centres.php'>Test Booking Flow</a> | <a href='dashboard.php'>Back to Admin</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment System Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; margin: 10px 0; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        h2 { color: #333; }
        h3 { color: #666; border-bottom: 1px solid #eee; padding-bottom: 5px; }
    </style>
</head>
<body>
</body>
</html>
