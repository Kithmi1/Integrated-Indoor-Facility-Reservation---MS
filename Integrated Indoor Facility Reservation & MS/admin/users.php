<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../config/email_service.php';

requireRole(['Administrator']);

$database = new Database();
$db = $database->getConnection();

// Handle user actions
$message = '';
$message_type = '';

if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'toggle_status':
                $user_id = (int)$_POST['user_id'];
                $new_status = $_POST['current_status'] === 'Active' ? 'Inactive' : 'Active';
                
                $query = "UPDATE users SET status = :status WHERE user_id = :user_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':status', $new_status);
                $stmt->bindParam(':user_id', $user_id);
                
                if ($stmt->execute()) {
                    $message = "User status updated successfully!";
                    $message_type = 'success';
                } else {
                    $message = "Error updating user status.";
                    $message_type = 'danger';
                }
                break;
                
            case 'delete_user':
                $user_id = (int)$_POST['user_id'];
                
                // Don't allow deleting administrators
                $check_query = "SELECT role FROM users WHERE user_id = :user_id";
                $check_stmt = $db->prepare($check_query);
                $check_stmt->bindParam(':user_id', $user_id);
                $check_stmt->execute();
                $user_role = $check_stmt->fetchColumn();
                
                if ($user_role !== 'Administrator') {
                    $query = "DELETE FROM users WHERE user_id = :user_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':user_id', $user_id);
                    
                    if ($stmt->execute()) {
                        $message = "User deleted successfully!";
                        $message_type = 'success';
                    } else {
                        $message = "Error deleting user.";
                        $message_type = 'danger';
                    }
                } else {
                    $message = "Cannot delete administrator accounts.";
                    $message_type = 'warning';
                }
                break;
                
            case 'add_user':
                $name = trim($_POST['name']);
                $email = trim($_POST['email']);
                $password = $_POST['password'];
                $role = $_POST['role'];
                $phone = trim($_POST['phone']);
                
                // Validate inputs
                if (empty($name) || empty($email) || empty($password) || empty($role)) {
                    $message = "Please fill in all required fields.";
                    $message_type = 'danger';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $message = "Please enter a valid email address.";
                    $message_type = 'danger';
                } elseif (strlen($password) < 6) {
                    $message = "Password must be at least 6 characters long.";
                    $message_type = 'danger';
                } else {
                    // Check if email already exists
                    $check_query = "SELECT user_id FROM users WHERE email = ?";
                    $check_stmt = $db->prepare($check_query);
                    $check_stmt->execute([$email]);
                    
                    if ($check_stmt->rowCount() > 0) {
                        $message = "Email address already exists.";
                        $message_type = 'danger';
                    } else {
                        try {
                            // Hash password
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                            
                            // Insert new user
                            $insert_query = "INSERT INTO users (name, email, password, role, phone, status) VALUES (?, ?, ?, ?, ?, 'Active')";
                            $insert_stmt = $db->prepare($insert_query);
                            
                            if ($insert_stmt->execute([$name, $email, $hashed_password, $role, $phone])) {
                                // Send welcome email
                                $emailService = new EmailService();
                                $emailResult = $emailService->sendWelcomeEmail($email, $name, $role, $password);
                                
                                if ($emailResult['success']) {
                                    $message = "User added successfully! 
                                              <div class='mt-3 p-3 bg-success text-white rounded border'>
                                              <h6><i class='fas fa-envelope me-2'></i>Automatic Email Notification Sent!</h6>
                                              <div class='row text-white'>
                                                  <div class='col-md-6'><strong>Name:</strong> $name</div>
                                                  <div class='col-md-6'><strong>Role:</strong> $role</div>
                                                  <div class='col-md-6'><strong>Email:</strong> $email</div>
                                                  <div class='col-md-6'><strong>Status:</strong> Email Delivered ✅</div>
                                              </div>
                                              <div class='mt-2'>
                                                  <small>The user will receive a welcome email with login instructions and can start using the system immediately.</small>
                                              </div>
                                              </div>";
                                    $message_type = 'success';
                                } else {
                                    $message = "User added successfully, but email delivery failed! 
                                              <div class='mt-3 p-3 bg-warning rounded border'>
                                              <h6><i class='fas fa-exclamation-triangle me-2'></i>Manual Sharing Required</h6>
                                              <div class='row'>
                                                  <div class='col-md-6'><strong>Name:</strong> $name</div>
                                                  <div class='col-md-6'><strong>Role:</strong> $role</div>
                                                  <div class='col-md-6'><strong>Email:</strong> $email</div>
                                                  <div class='col-md-6'><strong>Password:</strong> $password</div>
                                              </div>
                                              <div class='mt-2'>
                                                  <button class='btn btn-sm btn-primary me-2' onclick=\"copyToClipboard('$name', '$email', '$password', '$role')\">
                                                      <i class='fas fa-copy me-1'></i>Copy Credentials
                                                  </button>
                                                  <small class='text-muted'>Please share these credentials manually as email delivery failed.</small>
                                              </div>
                                              </div>";
                                    $message_type = 'warning';
                                }
                            } else {
                                $message = "Error adding user.";
                                $message_type = 'danger';
                            }
                        } catch (PDOException $e) {
                            $message = "Error adding user: " . $e->getMessage();
                            $message_type = 'danger';
                        }
                    }
                }
                break;
        }
    }
}

// Get all users with search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$query = "SELECT * FROM users WHERE 1=1";

if (!empty($search)) {
    $search_param = '%' . $search . '%';
    $query .= " AND (name LIKE ? OR email LIKE ?)";
}

if (!empty($role_filter)) {
    $query .= " AND role = ?";
}

if (!empty($status_filter)) {
    $query .= " AND status = ?";
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);

// Bind parameters in order
$param_index = 1;
if (!empty($search)) {
    $search_param = '%' . $search . '%';
    $stmt->bindValue($param_index++, $search_param);
    $stmt->bindValue($param_index++, $search_param);
}

if (!empty($role_filter)) {
    $stmt->bindValue($param_index++, $role_filter);
}

if (!empty($status_filter)) {
    $stmt->bindValue($param_index++, $status_filter);
}

try {
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    $users = [];
}

// Get user statistics
$stats_query = "SELECT 
    COUNT(*) as total_users,
    SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active_users,
    SUM(CASE WHEN role = 'RegisteredUser' THEN 1 ELSE 0 END) as regular_users,
    SUM(CASE WHEN role = 'Trainer' THEN 1 ELSE 0 END) as trainers,
    SUM(CASE WHEN role = 'CentreManager' THEN 1 ELSE 0 END) as managers
    FROM users";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management - Indoor Hub Admin</title>
    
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
                <i class="fas fa-user-shield me-2"></i>Admin Panel
            </h4>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="users.php">
                    <i class="fas fa-users"></i>Users Management
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="centres.php">
                    <i class="fas fa-building"></i>Centres Management
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="bookings.php">
                    <i class="fas fa-calendar-check"></i>Bookings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="reports.php">
                    <i class="fas fa-chart-bar"></i>Reports
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="feedback.php">
                    <i class="fas fa-comments"></i>Feedback
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="settings.php">
                    <i class="fas fa-cog"></i>Settings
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
            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-users me-2"></i>Users Management</h2>
                        <div>
                            <button type="button" class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#addUserModal">
                                <i class="fas fa-plus me-2"></i>Add User
                            </button>
                            <a href="../index.php" class="btn btn-outline-primary">
                                <i class="fas fa-home me-2"></i>Back to Site
                            </a>
                        </div>
                    </div>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Info Card -->
                    <div class="alert alert-info mb-4" role="alert">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>User Management:</strong> Add and manage Centre Managers, Trainers, and Registered Users. 
                        Centre Managers can manage facilities and bookings, Trainers can handle training sessions, and Registered Users can book facilities.
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['total_users']; ?></h4>
                                            <p class="mb-0">Total Users</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-users fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['active_users']; ?></h4>
                                            <p class="mb-0">Active Users</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-user-check fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['trainers']; ?></h4>
                                            <p class="mb-0">Trainers</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-dumbbell fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['managers']; ?></h4>
                                            <p class="mb-0">Managers</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-user-tie fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filter -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <label for="search" class="form-label">Search Users</label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?php echo htmlspecialchars($search); ?>" 
                                           placeholder="Search by name or email">
                                </div>
                                <div class="col-md-3">
                                    <label for="role" class="form-label">Filter by Role</label>
                                    <select class="form-select" id="role" name="role">
                                        <option value="">All Roles</option>
                                        <option value="Administrator" <?php echo $role_filter === 'Administrator' ? 'selected' : ''; ?>>Administrator</option>
                                        <option value="CentreManager" <?php echo $role_filter === 'CentreManager' ? 'selected' : ''; ?>>Centre Manager</option>
                                        <option value="Trainer" <?php echo $role_filter === 'Trainer' ? 'selected' : ''; ?>>Trainer</option>
                                        <option value="RegisteredUser" <?php echo $role_filter === 'RegisteredUser' ? 'selected' : ''; ?>>Registered User</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="status" class="form-label">Filter by Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">All Status</option>
                                        <option value="Active" <?php echo $status_filter === 'Active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="Inactive" <?php echo $status_filter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search"></i> Search
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Users Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-table me-2"></i>All Users</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Phone</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td><?php echo $user['user_id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $user['role'] === 'Administrator' ? 'danger' : 
                                                            ($user['role'] === 'CentreManager' ? 'warning' : 
                                                            ($user['role'] === 'Trainer' ? 'info' : 'secondary')); 
                                                    ?>">
                                                        <?php echo $user['role']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $user['status'] === 'Active' ? 'success' : 'secondary'; ?>">
                                                        <?php echo $user['status']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="user_credentials.php?user_id=<?php echo $user['user_id']; ?>" 
                                                           class="btn btn-sm btn-info" title="View Credentials">
                                                            <i class="fas fa-key"></i>
                                                        </a>
                                                        
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="action" value="toggle_status">
                                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                            <input type="hidden" name="current_status" value="<?php echo $user['status']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-<?php echo $user['status'] === 'Active' ? 'warning' : 'success'; ?>" 
                                                                    onclick="return confirm('Are you sure you want to <?php echo $user['status'] === 'Active' ? 'deactivate' : 'activate'; ?> this user?')"
                                                                    title="<?php echo $user['status'] === 'Active' ? 'Deactivate' : 'Activate'; ?> User">
                                                                <i class="fas fa-<?php echo $user['status'] === 'Active' ? 'pause' : 'play'; ?>"></i>
                                                            </button>
                                                        </form>
                                                        
                                                        <?php if ($user['role'] !== 'Administrator'): ?>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="action" value="delete_user">
                                                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-danger" 
                                                                        onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        
                                        <?php if (empty($users)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center">No users found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addUserModalLabel">
                        <i class="fas fa-user-plus me-2"></i>Add New User
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_user">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="password" name="password" required minlength="6">
                                    <div class="form-text">Minimum 6 characters</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" placeholder="07XXXXXXXX">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="role" class="form-label">User Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="">Select Role</option>
                                <option value="CentreManager">Centre Manager</option>
                                <option value="Trainer">Trainer</option>
                                <option value="RegisteredUser">Registered User</option>
                            </select>
                            <div class="form-text">
                                <strong>Centre Manager:</strong> Can manage centres, bookings, and reports<br>
                                <strong>Trainer:</strong> Can manage training sessions and clients<br>
                                <strong>Registered User:</strong> Can book facilities and training sessions
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> The new user will receive their login credentials and can change their password after first login.
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Important:</strong> After creating the account, you will see the login credentials on this page. 
                            Please copy and share them with the user as no email notification will be sent automatically.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-plus me-2"></i>Add User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function copyToClipboard(name, email, password, role) {
            const credentials = `Indoor Hub - User Account Details
            
Name: ${name}
Role: ${role}
Email: ${email}
Password: ${password}

Login URL: ${window.location.origin}/Integrated Indoor Facility Reservation & MS/login.php

Instructions:
- Use the email and password provided to login
- Change your password after first login
- Contact admin if you face any issues`;

            navigator.clipboard.writeText(credentials).then(function() {
                alert('Credentials copied to clipboard! You can now paste and share them.');
            }, function() {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = credentials;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                alert('Credentials copied to clipboard!');
            });
        }
    </script>
</body>
</html>
