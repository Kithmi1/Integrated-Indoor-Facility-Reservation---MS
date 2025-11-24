<?php
require_once 'includes/auth.php';

// Test login for registered user
loginUser(6, 'Registered User', 'user@indoorhub.com', 'RegisteredUser');

echo "Logged in as Registered User. <br>";
echo "<a href='user/dashboard.php'>Go to User Dashboard</a><br>";
echo "<a href='debug.php'>Check Session</a><br>";
echo "<a href='logout.php'>Logout</a>";
?>
