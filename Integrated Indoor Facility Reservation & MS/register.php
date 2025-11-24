<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'config/database.php';

// If user is already logged in, redirect to dashboard
if (isLoggedIn()) {
    redirectToDashboard(getUserRole());
}

$error_message = '';
$success_message = '';

if ($_POST) {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = sanitizeInput($_POST['role']);
    
    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password) || empty($role)) {
        $error_message = 'Please fill in all fields.';
    } elseif (!validateEmail($email)) {
        $error_message = 'Please enter a valid email address.';
    } elseif (!validatePhone($phone)) {
        $error_message = 'Please enter a valid 10-digit phone number.';
    } elseif (strlen($password) < 6) {
        $error_message = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error_message = 'Passwords do not match.';
    } elseif (!in_array($role, ['RegisteredUser', 'Trainer'])) {
        $error_message = 'Please select a valid role.';
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Check if email already exists
            $checkQuery = "SELECT user_id FROM users WHERE email = :email";
            $checkStmt = $db->prepare($checkQuery);
            $checkStmt->bindParam(':email', $email);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() > 0) {
                $error_message = 'Email address is already registered.';
            } else {
                // Register user
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                $query = "INSERT INTO users (name, email, password, role, phone, status) 
                         VALUES (:name, :email, :password, :role, :phone, 'Active')";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':password', $hashedPassword);
                $stmt->bindParam(':role', $role);
                $stmt->bindParam(':phone', $phone);
                
                if ($stmt->execute()) {
                    $user_id = $db->lastInsertId();
                    
                    // If registering as trainer, create trainer record
                    if ($role === 'Trainer') {
                        $trainerQuery = "INSERT INTO trainers (trainer_id, specialization, hourly_rate) 
                                        VALUES (:trainer_id, 'Other', 1000.00)";
                        $trainerStmt = $db->prepare($trainerQuery);
                        $trainerStmt->bindParam(':trainer_id', $user_id);
                        $trainerStmt->execute();
                    }
                    
                    $success_message = 'Registration successful! You can now login with your credentials.';
                    
                    // Clear form data
                    unset($_POST);
                } else {
                    $error_message = 'Registration failed. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $error_message = 'Registration failed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Indoor Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    
    <style>
        .register-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem 0;
        }
        
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 1000px;
            width: 100%;
            margin: 2rem auto;
        }
        
        .register-form-side {
            padding: 3rem;
        }
        
        .register-image-side {
            background: linear-gradient(rgba(0,123,255,0.8), rgba(0,86,179,0.8)), url('assets/images/register-bg.jpg');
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
        
        .btn-register {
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
        
        .role-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .role-card:hover {
            border-color: var(--primary-color);
            background-color: rgba(0,123,255,0.05);
        }
        
        .role-card.selected {
            border-color: var(--primary-color);
            background-color: rgba(0,123,255,0.1);
        }
        
        .role-card input[type="radio"] {
            display: none;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-11">
                    <div class="register-card">
                        <div class="row g-0">
                            <!-- Registration Form Side -->
                            <div class="col-lg-7">
                                <div class="register-form-side">
                                    <div class="text-center mb-4">
                                        <div class="brand-logo">
                                            <i class="fas fa-home me-2"></i>Indoor Hub
                                        </div>
                                        <h4 class="text-muted">Create Your Account</h4>
                                        <p class="text-muted">Join our community of sports enthusiasts</p>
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
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="name" class="form-label">Full Name</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">
                                                            <i class="fas fa-user"></i>
                                                        </span>
                                                        <input type="text" class="form-control" id="name" name="name" 
                                                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" 
                                                               placeholder="Enter your full name" required>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="email" class="form-label">Email Address</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">
                                                            <i class="fas fa-envelope"></i>
                                                        </span>
                                                        <input type="email" class="form-control" id="email" name="email" 
                                                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                                               placeholder="Enter your email" required>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="phone" class="form-label">Phone Number</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="fas fa-phone"></i>
                                                </span>
                                                <input type="tel" class="form-control" id="phone" name="phone" 
                                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" 
                                                       placeholder="Enter 10-digit phone number" pattern="[0-9]{10}" required>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="password" class="form-label">Password</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">
                                                            <i class="fas fa-lock"></i>
                                                        </span>
                                                        <input type="password" class="form-control" id="password" name="password" 
                                                               placeholder="Minimum 6 characters" minlength="6" required>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="confirm_password" class="form-label">Confirm Password</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">
                                                            <i class="fas fa-lock"></i>
                                                        </span>
                                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                                               placeholder="Confirm your password" required>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label class="form-label">Account Type</label>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="role-card" onclick="selectRole('RegisteredUser')">
                                                        <input type="radio" name="role" value="RegisteredUser" id="user_role" 
                                                               <?php echo (isset($_POST['role']) && $_POST['role'] === 'RegisteredUser') ? 'checked' : ''; ?>>
                                                        <i class="fas fa-user fa-2x text-primary mb-2"></i>
                                                        <h6>Regular User</h6>
                                                        <small class="text-muted">Book facilities and trainers</small>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <div class="role-card" onclick="selectRole('Trainer')">
                                                        <input type="radio" name="role" value="Trainer" id="trainer_role"
                                                               <?php echo (isset($_POST['role']) && $_POST['role'] === 'Trainer') ? 'checked' : ''; ?>>
                                                        <i class="fas fa-dumbbell fa-2x text-success mb-2"></i>
                                                        <h6>Trainer/Coach</h6>
                                                        <small class="text-muted">Provide training services</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3 form-check">
                                            <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                                            <label class="form-check-label" for="terms">
                                                I agree to the <a href="terms.php" target="_blank">Terms of Service</a> 
                                                and <a href="privacy.php" target="_blank">Privacy Policy</a>
                                            </label>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary btn-register">
                                                <i class="fas fa-user-plus me-2"></i>Create Account
                                            </button>
                                        </div>
                                    </form>
                                    
                                    <div class="text-center mt-4">
                                        <p class="mb-0">
                                            Already have an account? 
                                            <a href="login.php" class="text-decoration-none fw-bold">
                                                Sign in here
                                            </a>
                                        </p>
                                    </div>
                                    
                                    <div class="text-center mt-3">
                                        <a href="index.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-arrow-left me-2"></i>Back to Home
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Image Side -->
                            <div class="col-lg-5 d-none d-lg-block">
                                <div class="register-image-side">
                                    <div>
                                        <h2 class="display-6 fw-bold mb-4">
                                            Start Your Journey
                                        </h2>
                                        <p class="lead mb-4">
                                            Join thousands of users who trust Indoor Hub for their sports facility needs.
                                        </p>
                                        <div class="mb-4">
                                            <div class="row text-center">
                                                <div class="col-12 mb-3">
                                                    <i class="fas fa-check-circle fa-lg me-2"></i>
                                                    <span>Real-time booking system</span>
                                                </div>
                                                <div class="col-12 mb-3">
                                                    <i class="fas fa-check-circle fa-lg me-2"></i>
                                                    <span>Professional trainers available</span>
                                                </div>
                                                <div class="col-12 mb-3">
                                                    <i class="fas fa-check-circle fa-lg me-2"></i>
                                                    <span>Secure payment processing</span>
                                                </div>
                                                <div class="col-12 mb-3">
                                                    <i class="fas fa-check-circle fa-lg me-2"></i>
                                                    <span>24/7 customer support</span>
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
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    
    <script>
        function selectRole(role) {
            // Remove selected class from all role cards
            document.querySelectorAll('.role-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked role card
            event.currentTarget.classList.add('selected');
            
            // Select the radio button
            document.getElementById(role.toLowerCase() === 'registereduser' ? 'user_role' : 'trainer_role').checked = true;
        }
        
        // Initialize role selection on page load
        document.addEventListener('DOMContentLoaded', function() {
            const selectedRole = document.querySelector('input[name="role"]:checked');
            if (selectedRole) {
                const roleCard = selectedRole.closest('.role-card');
                if (roleCard) {
                    roleCard.classList.add('selected');
                }
            }
        });
        
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>
