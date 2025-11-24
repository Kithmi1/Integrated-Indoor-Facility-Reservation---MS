<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

// If user is already logged in, redirect to dashboard
if (isLoggedIn()) {
    redirectToDashboard(getUserRole());
}

$error_message = '';
$success_message = '';

if ($_POST) {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error_message = 'Please fill in all fields.';
    } elseif (!validateEmail($email)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            $query = "SELECT * FROM users WHERE email = :email AND status = 'Active'";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $user['password'])) {
                    // Login successful
                    loginUser($user['user_id'], $user['name'], $user['email'], $user['role']);
                    redirectToDashboard($user['role']);
                } else {
                    $error_message = 'Invalid email or password.';
                }
            } else {
                $error_message = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            $error_message = 'Login failed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Indoor Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    
    <style>
        .login-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 900px;
            width: 100%;
        }
        
        .login-form-side {
            padding: 3rem;
        }
        
        .login-image-side {
            background: linear-gradient(rgba(0,123,255,0.8), rgba(0,86,179,0.8)), url('assets/images/login-bg.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 3rem;
        }
        
        .brand-logo {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .form-control {
            padding: 0.75rem 1rem;
            border-radius: 10px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
        }
        
        .btn-login {
            padding: 0.75rem;
            border-radius: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .input-group-text {
            border-radius: 10px 0 0 10px;
            border: 2px solid #e9ecef;
            border-right: none;
        }
        
        .input-group .form-control {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="login-card">
                        <div class="row g-0">
                            <!-- Login Form Side -->
                            <div class="col-lg-6">
                                <div class="login-form-side">
                                    <div class="text-center mb-4">
                                        <div class="brand-logo">
                                            <i class="fas fa-home me-2"></i>Indoor Hub
                                        </div>
                                        <h4 class="text-muted">Welcome Back!</h4>
                                        <p class="text-muted">Sign in to your account to continue</p>
                                    </div>
                                    
                                    <?php if ($error_message): ?>
                                        <div class="alert alert-danger" role="alert">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            <?php echo $error_message; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($success_message): ?>
                                        <div class="alert alert-success" role="alert">
                                            <i class="fas fa-check-circle me-2"></i>
                                            <?php echo $success_message; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <form method="POST" data-validate="true">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email Address</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="fas fa-envelope"></i>
                                                </span>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : 'admin@indoorhub.com'; ?>" 
                                                       placeholder="Enter your email" required>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="password" class="form-label">Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="fas fa-lock"></i>
                                                </span>
                                                <input type="password" class="form-control" id="password" name="password" 
                                                       value="admin123"
                                                       placeholder="Enter your password" required>
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                                    <i class="fas fa-eye" id="toggleIcon"></i>
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3 form-check">
                                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                            <label class="form-check-label" for="remember">
                                                Remember me
                                            </label>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary btn-login">
                                                <i class="fas fa-sign-in-alt me-2"></i>Sign In
                                            </button>
                                        </div>
                                    </form>
                                    
                                    <div class="text-center mt-4">
                                        <p class="mb-2">
                                            <a href="forgot_password.php" class="text-decoration-none">
                                                Forgot your password?
                                            </a>
                                        </p>
                                        <p class="mb-0">
                                            Don't have an account? 
                                            <a href="register.php" class="text-decoration-none fw-bold">
                                                Sign up here
                                            </a>
                                        </p>
                                    </div>
                                    
                                    <div class="text-center mt-4">
                                        <a href="index.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-arrow-left me-2"></i>Back to Home
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Image Side -->
                            <div class="col-lg-6 d-none d-lg-block">
                                <div class="login-image-side">
                                    <div>
                                        <h2 class="display-6 fw-bold mb-4">
                                            Join Our Community
                                        </h2>
                                        <p class="lead mb-4">
                                            Connect with thousands of sports enthusiasts and discover amazing indoor facilities across Sri Lanka.
                                        </p>
                                        <div class="row text-center">
                                            <div class="col-4">
                                                <i class="fas fa-users fa-2x mb-2"></i>
                                                <div class="h5">1000+</div>
                                                <small>Users</small>
                                            </div>
                                            <div class="col-4">
                                                <i class="fas fa-building fa-2x mb-2"></i>
                                                <div class="h5">50+</div>
                                                <small>Centres</small>
                                            </div>
                                            <div class="col-4">
                                                <i class="fas fa-calendar-check fa-2x mb-2"></i>
                                                <div class="h5">5000+</div>
                                                <small>Bookings</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Demo Login Credentials Modal -->
    <div class="modal fade" id="demoCredentialsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Demo Login Credentials</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Role</th>
                                    <th>Email</th>
                                    <th>Password</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Administrator</td>
                                    <td>admin@indoorhub.com</td>
                                    <td>admin123</td>
                                </tr>
                                <tr>
                                    <td>Centre Manager</td>
                                    <td>manager@indoorhub.com</td>
                                    <td>manager123</td>
                                </tr>
                                <tr>
                                    <td>Trainer</td>
                                    <td>trainer@indoorhub.com</td>
                                    <td>trainer123</td>
                                </tr>
                                <tr>
                                    <td>Registered User</td>
                                    <td>user@indoorhub.com</td>
                                    <td>user123</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Demo Credentials Button -->
    <div class="position-fixed bottom-0 end-0 p-3">
        <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#demoCredentialsModal">
            <i class="fas fa-info-circle me-1"></i>Demo Credentials
        </button>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    
    <script>
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
