<?php
require_once 'includes/auth.php';

// Start session
startSession();

// Destroy session and redirect
logoutUser();
?>
