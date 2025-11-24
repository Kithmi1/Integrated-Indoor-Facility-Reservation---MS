<?php
session_start();

$message = '';
$message_type = '';

if ($_POST && isset($_POST['app_password'])) {
    $app_password = trim(str_replace(' ', '', $_POST['app_password'])); // Remove spaces
    
    if (strlen($app_password) === 16) {
        // Read the current email service file
        $file_path = 'config/email_service.php';
        $content = file_get_contents($file_path);
        
        // Replace the password
        $updated_content = str_replace(
            "const SMTP_PASSWORD = 'your-app-password';",
            "const SMTP_PASSWORD = '$app_password';",
            $content
        );
        
        // Write back to file
        if (file_put_contents($file_path, $updated_content)) {
            $message = 'Gmail App Password updated successfully! You can now test email sending.';
            $message_type = 'success';
        } else {
            $message = 'Failed to update configuration file. Check file permissions.';
            $message_type = 'danger';
        }
    } else {
        $message = 'Invalid app password. Gmail app passwords are exactly 16 characters long.';
        $message_type = 'danger';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Configuration Update - Indoor Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-cog me-2"></i>Email Configuration Update
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($message_type === 'success'): ?>
                            <div class="text-center">
                                <h6 class="text-success"><i class="fas fa-check-circle me-2"></i>Configuration Updated!</h6>
                                <p>Your Gmail app password has been configured. Now you can test email sending.</p>
                                
                                <div class="d-grid gap-2">
                                    <a href="test_email.php" class="btn btn-success">
                                        <i class="fas fa-paper-plane me-2"></i>Test Email Sending
                                    </a>
                                    <a href="admin/dashboard.php" class="btn btn-primary">
                                        <i class="fas fa-tachometer-alt me-2"></i>Go to Admin Dashboard
                                    </a>
                                    <a href="email_setup_guide.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Back to Setup Guide
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="app_password" class="form-label">
                                        <i class="fas fa-key me-2"></i>Gmail App Password
                                    </label>
                                    <input type="password" class="form-control" id="app_password" name="app_password" 
                                           placeholder="Enter your 16-character app password" required>
                                    <div class="form-text">
                                        Enter the 16-character app password from Gmail (spaces will be automatically removed)
                                    </div>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Update Configuration
                                    </button>
                                    <a href="email_setup_guide.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Back to Setup Guide
                                    </a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Help Section -->
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h6 class="card-title mb-0">
                            <i class="fas fa-question-circle me-2"></i>Need Help?
                        </h6>
                    </div>
                    <div class="card-body">
                        <p class="small mb-2"><strong>How to get Gmail App Password:</strong></p>
                        <ol class="small">
                            <li>Go to <a href="https://myaccount.google.com/apppasswords" target="_blank">Google App Passwords</a></li>
                            <li>Select "Mail" and "Other (Custom name)"</li>
                            <li>Enter "Indoor Hub" as the name</li>
                            <li>Copy the generated 16-character password</li>
                        </ol>
                        <div class="alert alert-warning alert-sm">
                            <small><i class="fas fa-shield-alt me-1"></i>Requires 2-Factor Authentication enabled on your Google account</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
