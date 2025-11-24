<?php
session_start();

echo "<h2>Session Debug Info</h2>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "Session Status: " . session_status() . "\n";
echo "Session Data:\n";
print_r($_SESSION);
echo "</pre>";

echo "<h3>Test Links:</h3>";
echo '<a href="login.php">Login Page</a><br>';
echo '<a href="user/dashboard.php">User Dashboard</a><br>';
echo '<a href="admin/dashboard.php">Admin Dashboard</a><br>';
echo '<a href="logout.php">Logout</a><br>';
?>
