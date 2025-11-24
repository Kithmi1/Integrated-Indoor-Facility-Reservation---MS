<?php
echo "Project is accessible!<br>";
echo "Current path: " . __DIR__ . "<br>";
echo "Document root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "Script name: " . $_SERVER['SCRIPT_NAME'] . "<br>";
echo "<br><a href='index.php'>Go to Index</a><br>";
echo "<a href='login.php'>Go to Login</a><br>";
echo "<a href='admin/dashboard.php'>Go to Admin Dashboard</a><br>";
?>
