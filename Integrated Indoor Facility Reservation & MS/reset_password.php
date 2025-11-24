<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ' . getRedirectURL());
    exit();
}

$message = '';
$message_type = '';
$valid_token = false;
$user_data = null;

// Check if token is provided
if (!isset($_GET['token']) || empty($_GET['token'])) {
    $message = 'Invalid or missing reset token.';
    $message_type = 'danger';
} else {
    $token = $_GET['token'];
    $hashed_token = hash('sha256', $token);
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Verify token and check expiration
        $query = "SELECT pr.user_id, pr.expires_at, u.name, u.email 
                  FROM password_resets pr 
                  JOIN users u ON pr.user_id = u.user_id 
                  WHERE pr.token = ? AND pr.expires_at > NOW() AND u.status = 'Active'";
        $stmt = $db->prepare($query);
        $stmt->execute([$hashed_token]);
        
        if ($stmt->rowCount() > 0) {
            $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
            $valid_token = true;
        } else {
            $message = 'Invalid or expired reset token. Please request a new password reset.';
            $message_type = 'danger';
        }
    } catch (PDOException $e) {
        $message = 'An error occurred. Please try again later.';
        $message_type = 'danger';
    }
}

// Handle password reset form submission
if ($_POST && $valid_token) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($new_password) || empty($confirm_password)) {
        $message = 'Please fill in all fields.';
        $message_type = 'danger';
    } elseif (strlen($new_password) < 6) {
        $message = 'Password must be at least 6 characters long.';
        $message_type = 'danger';
    } elseif ($new_password !== $confirm_password) {
        $message = 'Passwords do not match.';
        $message_type = 'danger';
    } else {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update user password
            $update_query = "UPDATE users SET password = ? WHERE user_id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$hashed_password, $user_data['user_id']]);
            
            // Delete used reset token
            $delete_query = "DELETE FROM password_resets WHERE user_id = ?";
            $delete_stmt = $db->prepare($delete_query);
            $delete_stmt->execute([$user_data['user_id']]);
            
            $message = 'Your password has been successfully reset! You can now login with your new password.';
            $message_type = 'success';
            $valid_token = false; // Hide the form after successful reset
            
        } catch (PDOException $e) {
            $message = 'An error occurred while resetting your password. Please try again.';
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
    <title>Reset Password - Indoor Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    
    <style>
        .reset-password-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            padding: 2rem 0;
        }
        
        .reset-password-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
        }
        
        .reset-password-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .reset-password-body {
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
        
        .password-strength {
            font-size: 0.875rem;
            margin-top: 0.5rem;
        }
        
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
    </style>
</head>
<body>
    <div class="reset-password-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="reset-password-card">
                        <!-- Header -->
                        <div class="reset-password-header">
                            <i class="fas fa-shield-alt fa-3x mb-3"></i>
                            <h3 class="mb-2">Reset Password</h3>
                            <?php if ($valid_token && $user_data): ?>
                                <p class="mb-0">Create a new password for <strong><?php echo htmlspecialchars($user_data['email']); ?></strong></p>
                            <?php else: ?>
                                <p class="mb-0">Set up your new password securely</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Body -->
                        <div class="reset-password-body">
                            <?php if ($message): ?>
                                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                                    <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : ($message_type === 'danger' ? 'exclamation-triangle' : 'info-circle'); ?> me-2"></i>
                                    <?php echo $message; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($valid_token): ?>
                                <form method="POST" id="resetForm">
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">New Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="fas fa-lock"></i>
                                            </span>
                                            <input type="password" class="form-control" id="new_password" name="new_password" 
                                                   placeholder="Enter new password" required minlength="6">
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('new_password', 'toggleIcon1')">
                                                <i class="fas fa-eye" id="toggleIcon1"></i>
                                            </button>
                                        </div>
                                        <div id="passwordStrength" class="password-strength"></div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="confirm_password" class="form-label">Confirm Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="fas fa-lock"></i>
                                            </span>
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                                   placeholder="Confirm new password" required minlength="6">
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password', 'toggleIcon2')">
                                                <i class="fas fa-eye" id="toggleIcon2"></i>
                                            </button>
                                        </div>
                                        <div id="passwordMatch" class="password-strength"></div>
                                    </div>
                                    
                                    <div class="d-grid mb-4">
                                        <button type="submit" class="btn btn-primary btn-reset" id="submitBtn" disabled>
                                            <i class="fas fa-shield-alt me-2"></i>Reset Password
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>
                            
                            <div class="text-center">
                                <?php if ($message_type === 'success'): ?>
                                    <p class="mb-3">
                                        <a href="login.php" class="text-decoration-none btn btn-outline-primary">
                                            <i class="fas fa-sign-in-alt me-2"></i>Login Now
                                        </a>
                                    </p>
                                <?php else: ?>
                                    <p class="mb-3">
                                        <a href="forgot_password.php" class="text-decoration-none">
                                            <i class="fas fa-arrow-left me-2"></i>Request New Reset Link
                                        </a>
                                    </p>
                                <?php endif; ?>
                                <p class="mb-0">
                                    Remember your password? 
                                    <a href="login.php" class="text-decoration-none fw-bold">
                                        Login here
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
    
    <script>
        function togglePassword(fieldId, iconId) {
            const field = document.getElementById(fieldId);
            const icon = document.getElementById(iconId);
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        function checkPasswordStrength(password) {
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            return strength;
        }
        
        function updatePasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            if (password.length === 0) {
                strengthDiv.innerHTML = '';
                return;
            }
            
            const strength = checkPasswordStrength(password);
            let message = '';
            let className = '';
            
            if (strength < 3) {
                message = 'Weak password';
                className = 'strength-weak';
            } else if (strength < 4) {
                message = 'Medium password';
                className = 'strength-medium';
            } else {
                message = 'Strong password';
                className = 'strength-strong';
            }
            
            strengthDiv.innerHTML = `<i class="fas fa-shield-alt me-1"></i>${message}`;
            strengthDiv.className = `password-strength ${className}`;
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('new_password').value;
            const confirm = document.getElementById('confirm_password').value;
            const matchDiv = document.getElementById('passwordMatch');
            const submitBtn = document.getElementById('submitBtn');
            
            if (confirm.length === 0) {
                matchDiv.innerHTML = '';
                submitBtn.disabled = true;
                return;
            }
            
            if (password === confirm) {
                matchDiv.innerHTML = '<i class="fas fa-check me-1"></i>Passwords match';
                matchDiv.className = 'password-strength strength-strong';
                submitBtn.disabled = password.length < 6;
            } else {
                matchDiv.innerHTML = '<i class="fas fa-times me-1"></i>Passwords do not match';
                matchDiv.className = 'password-strength strength-weak';
                submitBtn.disabled = true;
            }
        }
        
        // Add event listeners
        document.getElementById('new_password').addEventListener('input', function() {
            updatePasswordStrength();
            checkPasswordMatch();
        });
        
        document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);
    </script>
</body>
</html>
