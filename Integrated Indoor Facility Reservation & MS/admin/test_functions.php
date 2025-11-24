<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

echo "<h2>🧪 Function Test</h2>";

// Test sanitizeInput function
echo "<h3>Testing sanitizeInput() function:</h3>";
if (function_exists('sanitizeInput')) {
    $test_input = "  Test <script>alert('test')</script> Input  ";
    $result = sanitizeInput($test_input);
    echo "<p>✅ sanitizeInput() function exists</p>";
    echo "<p><strong>Input:</strong> " . htmlspecialchars($test_input) . "</p>";
    echo "<p><strong>Output:</strong> " . htmlspecialchars($result) . "</p>";
} else {
    echo "<p style='color: red;'>❌ sanitizeInput() function not found</p>";
}

// Test validateEmail function  
echo "<h3>Testing validateEmail() function:</h3>";
if (function_exists('validateEmail')) {
    $test_emails = ['test@example.com', 'invalid-email', 'user@domain.co.uk'];
    echo "<p>✅ validateEmail() function exists</p>";
    foreach ($test_emails as $email) {
        $result = validateEmail($email);
        echo "<p><strong>$email:</strong> " . ($result ? '✅ Valid' : '❌ Invalid') . "</p>";
    }
} else {
    echo "<p style='color: red;'>❌ validateEmail() function not found</p>";
}

// Test getRedirectURL function
echo "<h3>Testing getRedirectURL() function:</h3>";
if (function_exists('getRedirectURL')) {
    echo "<p>✅ getRedirectURL() function exists</p>";
    // Note: This might not work properly without session data
    echo "<p>Function is available for use</p>";
} else {
    echo "<p style='color: red;'>❌ getRedirectURL() function not found</p>";
}

// Test other common functions
$functions_to_check = ['formatCurrency', 'getStatusBadge', 'getRoleDisplay'];
echo "<h3>Testing other common functions:</h3>";
foreach ($functions_to_check as $func) {
    if (function_exists($func)) {
        echo "<p>✅ $func() function exists</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ $func() function not found</p>";
    }
}

echo "<h3>✅ Function Test Complete!</h3>";
echo "<p><a href='../forgot_password.php'>Test Forgot Password Page</a> | <a href='dashboard.php'>Back to Admin</a></p>";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Function Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { color: #333; }
        h3 { color: #666; border-bottom: 1px solid #eee; padding-bottom: 5px; }
    </style>
</head>
<body>
</body>
</html>
