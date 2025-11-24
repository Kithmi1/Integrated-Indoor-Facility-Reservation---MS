<?php
// Clear any existing session
session_start();
session_destroy();

// Start fresh session
session_start();

require_once 'includes/auth.php';

// Login as registered user for testing
loginUser(6, 'Registered User', 'user@indoorhub.com', 'RegisteredUser');

echo "<h2>Test Login Successful</h2>";
echo "<p>You are now logged in as: " . getUserName() . " (" . getUserRole() . ")</p>";
echo "<p><a href='user/dashboard.php'>Go to User Dashboard</a></p>";
echo "<p><a href='debug.php'>Check Session Debug</a></p>";
echo "<p><a href='logout.php'>Logout</a></p>";
?>
