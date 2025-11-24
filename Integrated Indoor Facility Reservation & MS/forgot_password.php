<?php
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'config/email_service.php';

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ' . getRedirectURL());
    exit();
}

$message = '';
$message_type = '';

if ($_POST) {
    $email = sanitizeInput($_POST['email']);
    
    if (empty($email)) {
        $message = 'Please enter your email address.';
        $message_type = 'danger';
    } elseif (!validateEmail($email)) {
        $message = 'Please enter a valid email address.';
        $message_type = 'danger';
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Check if email exists
            $query = "SELECT user_id, name, email FROM users WHERE email = ? AND status = 'Active'";
            $stmt = $db->prepare($query);
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Generate reset token
                $reset_token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token expires in 1 hour
                
                // Store reset token in database
                $insert_query = "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)
                               ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at), created_at = CURRENT_TIMESTAMP";
                $insert_stmt = $db->prepare($insert_query);
                $insert_stmt->execute([$user['user_id'], hash('sha256', $reset_token), $expires_at]);
                
                // Send password reset email using EmailService
                $emailService = new EmailService();
                $emailResult = $emailService->sendPasswordResetEmail($email, $user['name'], $reset_token);
                
                if ($emailResult['success']) {
                    $message = "Password reset instructions have been sent to your email address. Please check your inbox and follow the instructions to reset your password.";
                    $message_type = 'success';
                } else {
                    // Fallback for testing - show demo link if email fails
                    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $reset_token;
                    $message = "Password reset token generated, but email delivery failed. 
                              <br><br><strong>Demo Link for Testing:</strong> <a href='$reset_link' class='alert-link'>Click here to reset your password</a>
                              <br><small class='text-muted'>In production, this link would be sent via email. Email error: " . $emailResult['error'] . "</small>";
                    $message_type = 'warning';
                }
            } else {
                // Don't reveal if email exists for security
                $message = "If that email address exists in our system, you will receive password reset instructions.";
                $message_type = 'info';
            }
        } catch (PDOException $e) {
            $message = 'An error occurred. Please try again later.';
            $message_type = 'danger';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Indoor Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    
    <style>
        .forgot-password-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            padding: 2rem 0;
        }
        
        .forgot-password-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
        }
        
        .forgot-password-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .forgot-password-body {
            padding: 2rem;
        }
        
        .btn-reset {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .input-group-text {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
        }
        
        .form-control {
            border: 1px solid #dee2e6;
            border-radius: 0 10px 10px 0;
            padding: 12px 15px;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
    </style>
</head>
<body>
    <div class="forgot-password-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="forgot-password-card">
                        <!-- Header -->
                        <div class="forgot-password-header">
                            <i class="fas fa-key fa-3x mb-3"></i>
                            <h3 class="mb-2">Forgot Password?</h3>
                            <p class="mb-0">No worries! Enter your email and we'll send you reset instructions.</p>
                        </div>
                        
                        <!-- Body -->
                        <div class="forgot-password-body">
                            <?php if ($message): ?>
                                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                                    <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : ($message_type === 'danger' ? 'exclamation-triangle' : 'info-circle'); ?> me-2"></i>
                                    <?php echo $message; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <div class="mb-4">
                                    <label for="email" class="form-label">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="fas fa-envelope"></i>
                                        </span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                               placeholder="Enter your registered email" required>
                                    </div>
                                </div>
                                
                                <div class="d-grid mb-4">
                                    <button type="submit" class="btn btn-primary btn-reset">
                                        <i class="fas fa-paper-plane me-2"></i>Send Reset Instructions
                                    </button>
                                </div>
                            </form>
                            
                            <div class="text-center">
                                <p class="mb-3">
                                    <a href="login.php" class="text-decoration-none">
                                        <i class="fas fa-arrow-left me-2"></i>Back to Login
                                    </a>
                                </p>
                                <p class="mb-0">
                                    Don't have an account? 
                                    <a href="register.php" class="text-decoration-none fw-bold">
                                        Sign up here
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <a href="index.php" class="btn btn-outline-light">
                            <i class="fas fa-home me-2"></i>Back to Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
