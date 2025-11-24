<?php
require_once 'config/email_service.php';

// Test email functionality
if ($_POST) {
    $test_email = trim($_POST['test_email']);
    $test_name = trim($_POST['test_name']);
    $test_type = $_POST['test_type'];
    
    $emailService = new EmailService();
    
    if ($test_type === 'welcome') {
        $result = $emailService->sendWelcomeEmail($test_email, $test_name, 'Centre Manager', 'TestPassword123');
    } elseif ($test_type === 'reset') {
        $result = $emailService->sendPasswordResetEmail($test_email, $test_name, 'test_token_123');
    }
    
    $message = $result['success'] ? 'Email sent successfully!' : 'Email failed: ' . $result['error'];
    $message_type = $result['success'] ? 'success' : 'danger';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Email Service - Indoor Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-envelope me-2"></i>Email Service Test
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($message)): ?>
                            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="test_email" class="form-label">Test Email Address</label>
                                <input type="email" class="form-control" id="test_email" name="test_email" required>
                                <div class="form-text">Enter the email address to send test emails to</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="test_name" class="form-label">Test Name</label>
                                <input type="text" class="form-control" id="test_name" name="test_name" required>
                                <div class="form-text">Enter a test name for the email recipient</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="test_type" class="form-label">Email Type</label>
                                <select class="form-select" id="test_type" name="test_type" required>
                                    <option value="">Select email type to test</option>
                                    <option value="welcome">Welcome Email (New User)</option>
                                    <option value="reset">Password Reset Email</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Send Test Email
                            </button>
                            
                            <a href="admin/dashboard.php" class="btn btn-secondary ms-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                            </a>
                        </form>
                        
                        <hr class="my-4">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6><i class="fas fa-info-circle me-2"></i>Email Configuration</h6>
                                <p class="small text-muted">
                                    The email service is configured to use Gmail SMTP. 
                                    Make sure to update the SMTP settings in 
                                    <code>config/email_service.php</code> with your actual credentials.
                                </p>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-cog me-2"></i>Test Mode</h6>
                                <p class="small text-muted">
                                    In test mode, emails are logged to files instead of being sent. 
                                    Check the <code>email_logs/</code> directory for test email content.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php
                // Show recent email logs if they exist
                $log_dir = 'email_logs';
                if (is_dir($log_dir)) {
                    $log_files = glob($log_dir . '/*.txt');
                    if (!empty($log_files)) {
                        // Sort by modification time, newest first
                        usort($log_files, function($a, $b) {
                            return filemtime($b) - filemtime($a);
                        });
                        
                        echo '<div class="card shadow mt-4">';
                        echo '<div class="card-header bg-info text-white">';
                        echo '<h6 class="card-title mb-0"><i class="fas fa-file-alt me-2"></i>Recent Email Logs</h6>';
                        echo '</div>';
                        echo '<div class="card-body">';
                        
                        foreach (array_slice($log_files, 0, 5) as $log_file) {
                            $filename = basename($log_file);
                            $modified = date('Y-m-d H:i:s', filemtime($log_file));
                            echo '<div class="border rounded p-2 mb-2">';
                            echo '<small class="text-muted">' . $modified . '</small><br>';
                            echo '<strong>' . $filename . '</strong>';
                            echo '</div>';
                        }
                        
                        echo '</div>';
                        echo '</div>';
                    }
                }
                ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
