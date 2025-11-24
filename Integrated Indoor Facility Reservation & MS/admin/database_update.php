<?php
require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Database Schema Verification and Update</h2>";
    
    // Check if slots table exists
    $query = "SHOW TABLES LIKE 'slots'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        echo "<p>Creating slots table...</p>";
        
        $createSlots = "CREATE TABLE slots (
            slot_id INT PRIMARY KEY AUTO_INCREMENT,
            centre_id INT NOT NULL,
            date DATE NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            status ENUM('Available', 'Pending', 'Booked', 'Cancelled') DEFAULT 'Available',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE CASCADE
        )";
        
        $db->exec($createSlots);
        echo "<p style='color: green;'>✅ Slots table created successfully!</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Slots table already exists.</p>";
    }
    
    // Check bookings table structure
    $query = "DESCRIBE bookings";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hasSlotId = false;
    $hasOldColumns = false;
    
    foreach ($columns as $column) {
        if ($column['Field'] == 'slot_id') {
            $hasSlotId = true;
        }
        if (in_array($column['Field'], ['centre_id', 'booking_date', 'time_slot'])) {
            $hasOldColumns = true;
        }
    }
    
    echo "<h3>Bookings Table Analysis:</h3>";
    echo "<p>Has slot_id column: " . ($hasSlotId ? "✅ Yes" : "❌ No") . "</p>";
    echo "<p>Has old schema columns: " . ($hasOldColumns ? "⚠️ Yes (needs migration)" : "✅ No") . "</p>";
    
    if (!$hasSlotId) {
        echo "<p>Adding slot_id column to bookings table...</p>";
        $db->exec("ALTER TABLE bookings ADD COLUMN slot_id INT AFTER booking_id");
        $db->exec("ALTER TABLE bookings ADD FOREIGN KEY (slot_id) REFERENCES slots(slot_id) ON DELETE CASCADE");
        echo "<p style='color: green;'>✅ Added slot_id column to bookings table!</p>";
    }
    
    // Check if special_requests column exists (schema shows special_requests, not special_requirements)
    $hasSpecialRequests = false;
    foreach ($columns as $column) {
        if ($column['Field'] == 'special_requests') {
            $hasSpecialRequests = true;
            break;
        }
    }
    
    if (!$hasSpecialRequests) {
        echo "<p>Adding special_requests column...</p>";
        $db->exec("ALTER TABLE bookings ADD COLUMN special_requests TEXT AFTER total_amount");
        echo "<p style='color: green;'>✅ Added special_requests column!</p>";
    }
    
    // Show current table structure
    echo "<h3>Current Bookings Table Structure:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    $query = "DESCRIBE bookings";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Recommendations:</h3>";
    echo "<ul>";
    echo "<li>✅ Database schema has been verified and updated</li>";
    echo "<li>✅ Booking process should now work correctly</li>";
    echo "<li>ℹ️ Test the booking process to ensure everything works</li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Database Schema Update</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
</body>
</html>
