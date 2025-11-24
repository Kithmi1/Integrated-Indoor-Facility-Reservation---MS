<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole(['Trainer']);

$database = new Database();
$db = $database->getConnection();

$trainer_id = getUserId();
$success_message = '';
$error_message = '';

// Get current trainer data
$trainer_query = "SELECT t.*, u.name, u.email, u.phone 
                  FROM trainers t 
                  JOIN users u ON t.trainer_id = u.user_id 
                  WHERE t.trainer_id = ?";
$trainer_stmt = $db->prepare($trainer_query);
$trainer_stmt->execute([$trainer_id]);
$trainer_data = $trainer_stmt->fetch(PDO::FETCH_ASSOC);

// Get available centres for dropdown
$centres_query = "SELECT centre_id, name FROM indoor_centres WHERE status = 'Open' ORDER BY name";
$centres_stmt = $db->prepare($centres_query);
$centres_stmt->execute();
$centres = $centres_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        try {
            $name = sanitizeInput($_POST['name']);
            $email = sanitizeInput($_POST['email']);
            $phone = sanitizeInput($_POST['phone']);
            $specialization = sanitizeInput($_POST['specialization']);
            $availability_schedule = sanitizeInput($_POST['availability_schedule']);
            $hourly_rate = (float)$_POST['hourly_rate'];
            $centre_id = !empty($_POST['centre_id']) ? (int)$_POST['centre_id'] : null;
            
            // Update users table
            $update_user_query = "UPDATE users SET name = ?, email = ?, phone = ? WHERE user_id = ?";
            $update_user_stmt = $db->prepare($update_user_query);
            $update_user_stmt->execute([$name, $email, $phone, $trainer_id]);
            
            // Update trainers table
            $update_trainer_query = "UPDATE trainers SET 
                                    specialization = ?, 
                                    availability_schedule = ?, 
                                    hourly_rate = ?, 
                                    centre_id = ?
                                    WHERE trainer_id = ?";
            $update_trainer_stmt = $db->prepare($update_trainer_query);
            $update_trainer_stmt->execute([
                $specialization, $availability_schedule, $hourly_rate, $centre_id, $trainer_id
            ]);
            
            $success_message = "Profile updated successfully!";
            
            // Refresh trainer data
            $trainer_stmt->execute([$trainer_id]);
            $trainer_data = $trainer_stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            $error_message = "Error updating profile: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['change_password'])) {
        try {
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            if ($new_password !== $confirm_password) {
                throw new Exception("New passwords do not match");
            }
            
            // Verify current password
            $verify_query = "SELECT password FROM users WHERE user_id = ?";
            $verify_stmt = $db->prepare($verify_query);
            $verify_stmt->execute([$trainer_id]);
            $user_password = $verify_stmt->fetchColumn();
            
            if (!password_verify($current_password, $user_password)) {
                throw new Exception("Current password is incorrect");
            }
            
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_password_query = "UPDATE users SET password = ? WHERE user_id = ?";
            $update_password_stmt = $db->prepare($update_password_query);
            $update_password_stmt->execute([$hashed_password, $trainer_id]);
            
            $success_message = "Password changed successfully!";
            
        } catch (Exception $e) {
            $error_message = "Error changing password: " . $e->getMessage();
        }
    }
}

// Get trainer statistics
$stats_query = "SELECT 
    COUNT(DISTINCT b.user_id) as total_clients,
    COUNT(b.booking_id) as total_sessions,
    SUM(b.total_amount) as total_earnings,
    AVG(b.total_amount) as avg_session_rate
FROM bookings b
JOIN slots s ON b.slot_id = s.slot_id
WHERE b.trainer_id = ? AND b.status IN ('Confirmed', 'Completed')";

$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute([$trainer_id]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

$user_name = getUserName();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainer Profile - Indoor Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-home me-2"></i>Indoor Hub
            </a>
            
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($user_name); ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-user-cog me-2"></i>Trainer Profile</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <!-- Success/Error Messages -->
                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Profile Summary -->
                    <div class="col-lg-4">
                        <div class="card mb-4">
                            <div class="card-body text-center">
                                <div class="trainer-avatar mb-3" style="width: 120px; height: 120px; background: linear-gradient(45deg, #007bff, #0056b3); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                                    <i class="fas fa-user fa-3x text-white"></i>
                                </div>
                                <h4><?php echo htmlspecialchars($trainer_data['name']); ?></h4>
                                <p class="text-muted"><?php echo htmlspecialchars($trainer_data['specialization'] ?? 'General Trainer'); ?></p>
                                <div class="row text-center mt-4">
                                    <div class="col-6">
                                        <h5 class="text-primary"><?php echo $stats['total_clients'] ?? 0; ?></h5>
                                        <small class="text-muted">Clients</small>
                                    </div>
                                    <div class="col-6">
                                        <h5 class="text-success"><?php echo $stats['total_sessions'] ?? 0; ?></h5>
                                        <small class="text-muted">Sessions</small>
                                    </div>
                                </div>
                                <div class="row text-center mt-2">
                                    <div class="col-6">
                                        <h5 class="text-info">Rs. <?php echo number_format($stats['total_earnings'] ?? 0, 2); ?></h5>
                                        <small class="text-muted">Total Earnings</small>
                                    </div>
                                    <div class="col-6">
                                        <h5 class="text-warning">Rs. <?php echo number_format($stats['avg_session_rate'] ?? 0, 2); ?></h5>
                                        <small class="text-muted">Avg. Rate</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Stats -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Professional Info</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <strong>Specialization:</strong>
                                    <span class="float-end"><?php echo htmlspecialchars($trainer_data['specialization'] ?? 'Not specified'); ?></span>
                                </div>
                                <div class="mb-3">
                                    <strong>Hourly Rate:</strong>
                                    <span class="float-end text-success">Rs. <?php echo number_format($trainer_data['hourly_rate'] ?? 0, 2); ?></span>
                                </div>
                                <div class="mb-3">
                                    <strong>Primary Centre:</strong>
                                    <br><small class="text-muted">
                                        <?php 
                                        if ($trainer_data['centre_id']) {
                                            foreach ($centres as $centre) {
                                                if ($centre['centre_id'] == $trainer_data['centre_id']) {
                                                    echo htmlspecialchars($centre['name']);
                                                    break;
                                                }
                                            }
                                        } else {
                                            echo 'Not assigned';
                                        }
                                        ?>
                                    </small>
                                </div>
                                <div>
                                    <strong>Availability:</strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($trainer_data['availability_schedule'] ?? 'Not specified'); ?></small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Forms -->
                    <div class="col-lg-8">
                        <!-- Personal Information -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Personal Information</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="name" class="form-label">Full Name</label>
                                                <input type="text" class="form-control" id="name" name="name" 
                                                       value="<?php echo htmlspecialchars($trainer_data['name']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="email" class="form-label">Email</label>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                       value="<?php echo htmlspecialchars($trainer_data['email']); ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="phone" class="form-label">Phone</label>
                                                <input type="tel" class="form-control" id="phone" name="phone" 
                                                       value="<?php echo htmlspecialchars($trainer_data['phone'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="specialization" class="form-label">Specialization</label>
                                                <select class="form-control" id="specialization" name="specialization" required>
                                                    <option value="">Select Specialization</option>
                                                    <option value="Coach" <?php echo ($trainer_data['specialization'] == 'Coach') ? 'selected' : ''; ?>>Coach</option>
                                                    <option value="Referee" <?php echo ($trainer_data['specialization'] == 'Referee') ? 'selected' : ''; ?>>Referee</option>
                                                    <option value="Fitness" <?php echo ($trainer_data['specialization'] == 'Fitness') ? 'selected' : ''; ?>>Fitness</option>
                                                    <option value="Other" <?php echo ($trainer_data['specialization'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="availability_schedule" class="form-label">Availability Schedule</label>
                                        <textarea class="form-control" id="availability_schedule" name="availability_schedule" rows="3" 
                                                  placeholder="e.g., Mon-Fri 9AM-6PM, Sat 9AM-2PM"><?php echo htmlspecialchars($trainer_data['availability_schedule'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="hourly_rate" class="form-label">Hourly Rate (Rs.)</label>
                                                <input type="number" step="0.01" class="form-control" id="hourly_rate" name="hourly_rate" 
                                                       value="<?php echo $trainer_data['hourly_rate'] ?? ''; ?>" min="0">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="centre_id" class="form-label">Primary Centre</label>
                                                <select class="form-control" id="centre_id" name="centre_id">
                                                    <option value="">Select Centre</option>
                                                    <?php foreach ($centres as $centre): ?>
                                                        <option value="<?php echo $centre['centre_id']; ?>" 
                                                                <?php echo ($trainer_data['centre_id'] == $centre['centre_id']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($centre['name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Update Profile
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Change Password -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Change Password</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Current Password</label>
                                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="new_password" class="form-label">New Password</label>
                                                <input type="password" class="form-control" id="new_password" name="new_password" 
                                                       minlength="6" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                                       minlength="6" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" name="change_password" class="btn btn-warning">
                                        <i class="fas fa-key me-2"></i>Change Password
                                    </button>
                                </form>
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
        // Password confirmation validation
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');

        function validatePassword() {
            if (newPassword.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity("Passwords don't match");
            } else {
                confirmPassword.setCustomValidity('');
            }
        }

        newPassword.addEventListener('change', validatePassword);
        confirmPassword.addEventListener('keyup', validatePassword);
    </script>
</body>
</html>
