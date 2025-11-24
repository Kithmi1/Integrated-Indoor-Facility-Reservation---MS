<?php
require_once '../config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();

    // Find centre managers
    echo "=== Finding Centre Managers ===\n";
    $stmt = $pdo->query("SELECT user_id, name, email FROM users WHERE role = 'CentreManager'");
    $managers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($managers)) {
        echo "No centre managers found!\n";
        exit;
    }
    
    foreach ($managers as $manager) {
        echo "Manager: {$manager['name']} (ID: {$manager['user_id']}, Email: {$manager['email']})\n";
    }
    
    // Find centres
    echo "\n=== Finding Centres ===\n";
    $stmt = $pdo->query("SELECT centre_id, name, location FROM indoor_centres");
    $centres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($centres)) {
        echo "No centres found!\n";
        exit;
    }
    
    foreach ($centres as $centre) {
        echo "Centre: {$centre['name']} (ID: {$centre['centre_id']}, Location: {$centre['location']})\n";
    }
    
    // Assign first manager to first centre if not already assigned
    if (!empty($managers) && !empty($centres)) {
        $manager_id = $managers[0]['user_id'];
        $centre_id = $centres[0]['centre_id'];
        
        echo "\n=== Assigning Manager ===\n";
        
        // Update indoor_centres table
        $stmt = $pdo->prepare("UPDATE indoor_centres SET manager_id = ? WHERE centre_id = ?");
        $stmt->execute([$manager_id, $centre_id]);
        
        // Insert into centre_managers table
        $stmt = $pdo->prepare("INSERT IGNORE INTO centre_managers (user_id, centre_id) VALUES (?, ?)");
        $stmt->execute([$manager_id, $centre_id]);
        
        echo "✓ Assigned {$managers[0]['name']} to {$centres[0]['name']}\n";
        echo "✓ Manager can now access centre dashboard\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
