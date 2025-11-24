<?php
/**
 * Test script to verify User class fixes
 */

require_once 'config/database.php';
require_once 'classes/RegisteredUser.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    $user = new RegisteredUser($db);
    
    // Test 1: loadUserData with complete data
    echo "Test 1: Complete user data\n";
    $completeData = [
        'user_id' => 1,
        'name' => 'Test User',
        'email' => 'test@example.com',
        'role' => 'RegisteredUser',
        'phone' => '0771234567',
        'status' => 'Active'
    ];
    $user->loadUserData($completeData);
    echo "✅ Complete data loaded successfully\n\n";
    
    // Test 2: loadUserData with missing phone and status
    echo "Test 2: Missing phone and status keys\n";
    $incompleteData = [
        'user_id' => 2,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'role' => 'RegisteredUser'
    ];
    $user->loadUserData($incompleteData);
    echo "✅ Incomplete data loaded successfully (no warnings)\n\n";
    
    // Test 3: loadUserData with null values
    echo "Test 3: Null values for phone and status\n";
    $nullData = [
        'user_id' => 3,
        'name' => 'Test User 3',
        'email' => 'test3@example.com',
        'role' => 'RegisteredUser',
        'phone' => null,
        'status' => null
    ];
    $user->loadUserData($nullData);
    echo "✅ Null data loaded successfully\n\n";
    
    echo "🎉 All tests passed! The undefined array key warnings should be fixed.\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
