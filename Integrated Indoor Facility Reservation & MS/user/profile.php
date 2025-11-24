<?php
// Start session first to avoid cookie errors
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

// Require user role
if (!isLoggedIn() || getUserRole() !== 'RegisteredUser') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get user data
$user_id = getUserId();
$query = "SELECT * FROM users WHERE user_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$user_id]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($name) || empty($email)) {
        $error_message = 'Name and email are required.';
    } elseif (!validateEmail($email)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        try {
            // Check if email is already taken by another user
            $email_check = "SELECT user_id FROM users WHERE email = ? AND user_id != ?";
            $email_stmt = $db->prepare($email_check);
            $email_stmt->execute([$email, $user_id]);
            
            if ($email_stmt->rowCount() > 0) {
                $error_message = 'Email address is already taken.';
            } else {
                // Update basic info
                $update_query = "UPDATE users SET name = ?, email = ?, phone = ?, updated_at = NOW() WHERE user_id = ?";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->execute([$name, $email, $phone, $user_id]);
                
                // Update session data
                $_SESSION['name'] = $name;
                $_SESSION['email'] = $email;
                
                // Handle password change
                if (!empty($new_password)) {
                    if (empty($current_password)) {
                        $error_message = 'Current password is required to change password.';
                    } elseif (!password_verify($current_password, $user_data['password'])) {
                        $error_message = 'Current password is incorrect.';
                    } elseif ($new_password !== $confirm_password) {
                        $error_message = 'New passwords do not match.';
                    } elseif (strlen($new_password) < 6) {
                        $error_message = 'New password must be at least 6 characters long.';
                    } else {
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $password_update = "UPDATE users SET password = ? WHERE user_id = ?";
                        $password_stmt = $db->prepare($password_update);
                        $password_stmt->execute([$hashed_password, $user_id]);
                        
                        $success_message = 'Profile updated successfully, including password!';
                    }
                } else {
                    $success_message = 'Profile updated successfully!';
                }
                
                // Refresh user data
                $stmt->execute([$user_id]);
                $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        } catch (Exception $e) {
            $error_message = 'An error occurred while updating your profile.';
            error_log("Profile update error: " . $e->getMessage());
        }
    }
}

$alert = getAlert();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings - Indoor Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="p-3">
            <h4 class="text-white">
                <i class="fas fa-user me-2"></i>User Panel
            </h4>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="browse_centres.php">
                    <i class="fas fa-search"></i>Browse Centres
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="my_bookings.php">
                    <i class="fas fa-calendar-check"></i>My Bookings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="trainers.php">
                    <i class="fas fa-dumbbell"></i>Find Trainers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="payment_history.php">
                    <i class="fas fa-credit-card"></i>Payment History
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="feedback.php">
                    <i class="fas fa-star"></i>My Reviews
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="profile.php">
                    <i class="fas fa-user-edit"></i>Profile Settings
                </a>
            </li>
            <li class="nav-item mt-3">
                <a class="nav-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i>Logout
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-user-edit me-2"></i>Profile Settings</h2>
                <a href="dashboard.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>

            <!-- Alert Messages -->
            <?php if ($alert): ?>
                <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo $alert['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- Profile Form -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Personal Information</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label">Full Name *</label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?php echo htmlspecialchars($user_data['name'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email Address *</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="role" class="form-label">Account Type</label>
                                        <input type="text" class="form-control" id="role" 
                                               value="<?php echo htmlspecialchars($user_data['role'] ?? ''); ?>" readonly>
                                    </div>
                                </div>
                                
                                <hr class="my-4">
                                
                                <h6 class="mb-3">Change Password (Optional)</h6>
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label for="current_password" class="form-label">Current Password</label>
                                        <input type="password" class="form-control" id="current_password" name="current_password">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="new_password" class="form-label">New Password</label>
                                        <input type="password" class="form-control" id="new_password" name="new_password">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                    </div>
                                </div>
                                
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Update Profile
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Summary -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Account Summary</h5>
                        </div>
                        <div class="card-body text-center">
                            <div class="profile-pic-large mx-auto mb-3" style="width: 100px; height: 100px; background: linear-gradient(45deg, #007bff, #0056b3); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-user fa-3x text-white"></i>
                            </div>
                            <h5><?php echo htmlspecialchars($user_data['name'] ?? ''); ?></h5>
                            <p class="text-muted"><?php echo htmlspecialchars($user_data['email'] ?? ''); ?></p>
                            <span class="badge bg-primary"><?php echo htmlspecialchars($user_data['role'] ?? ''); ?></span>
                            
                            <hr class="my-3">
                            
                            <div class="row text-center">
                                <div class="col-6">
                                    <h6 class="text-muted mb-1">Member Since</h6>
                                    <small><?php echo formatDate($user_data['created_at'] ?? date('Y-m-d')); ?></small>
                                </div>
                                <div class="col-6">
                                    <h6 class="text-muted mb-1">Status</h6>
                                    <?php echo getStatusBadge($user_data['status'] ?? 'Active'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h5 class="mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="my_bookings.php" class="btn btn-outline-primary">
                                    <i class="fas fa-calendar-check me-2"></i>View My Bookings
                                </a>
                                <a href="payment_history.php" class="btn btn-outline-success">
                                    <i class="fas fa-credit-card me-2"></i>Payment History
                                </a>
                                <a href="feedback.php" class="btn btn-outline-warning">
                                    <i class="fas fa-star me-2"></i>My Reviews
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const currentPassword = document.getElementById('current_password').value;
            
            if (newPassword && !currentPassword) {
                e.preventDefault();
                alert('Please enter your current password to change your password.');
                return;
            }
            
            if (newPassword && newPassword !== confirmPassword) {
                e.preventDefault();
                alert('New passwords do not match.');
                return;
            }
            
            if (newPassword && newPassword.length < 6) {
                e.preventDefault();
                alert('New password must be at least 6 characters long.');
                return;
            }
        });
    </script>
</body>
</html>
