<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';
require_once '../config/email_service.php';
require_once '../classes/Administrator.php';

// Require admin role
requireRole(['Administrator']);

$database = new Database();
$db = $database->getConnection();
$admin = new Administrator($db);

// Get dashboard statistics
$query = "SELECT 
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM indoor_centres) as total_centres,
    (SELECT COUNT(*) FROM bookings) as total_bookings,
    (SELECT SUM(amount) FROM payments WHERE status = 'Paid') as total_revenue";
$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent bookings
$recentBookingsQuery = "SELECT b.*, u.name as user_name, ic.name as centre_name, s.date, s.start_time
                       FROM bookings b
                       JOIN users u ON b.user_id = u.user_id
                       JOIN slots s ON b.slot_id = s.slot_id
                       JOIN indoor_centres ic ON s.centre_id = ic.centre_id
                       ORDER BY b.created_at DESC LIMIT 5";
$recentStmt = $db->prepare($recentBookingsQuery);
$recentStmt->execute();
$recent_bookings = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submissions
$message = '';
$message_type = '';

if ($_POST && isset($_POST['action']) && $_POST['action'] === 'add_centre_manager') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $phone = trim($_POST['phone']);
    
    // Validate inputs
    if (empty($name) || empty($email) || empty($password)) {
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
                
                // Insert new centre manager
                $insert_query = "INSERT INTO users (name, email, password, role, phone, status) VALUES (?, ?, ?, 'CentreManager', ?, 'Active')";
                $insert_stmt = $db->prepare($insert_query);
                
                if ($insert_stmt->execute([$name, $email, $hashed_password, $phone])) {
                    // Send welcome email
                    $emailService = new EmailService();
                    $emailResult = $emailService->sendWelcomeEmail($email, $name, 'CentreManager', $password);
                    
                    if ($emailResult['success']) {
                        $message = "Centre Manager added successfully! 
                                  <div class='mt-3 p-3 bg-light rounded border'>
                                  <h6><i class='fas fa-envelope me-2 text-success'></i>Automatic Email Sent!</h6>
                                  <p class='mb-2'>✅ Welcome email with login credentials sent to: <strong>$email</strong></p>
                                  <div class='mt-2'>
                                      <small class='text-muted'>The Centre Manager will receive their login details via email and can start using the system immediately.</small>
                                  </div>
                                  </div>";
                        $message_type = 'success';
                    } else {
                        $message = "Centre Manager added successfully, but email delivery failed. 
                                  <div class='mt-3 p-3 bg-warning rounded border'>
                                  <h6><i class='fas fa-exclamation-triangle me-2'></i>Manual Sharing Required</h6>
                                  <strong>Email:</strong> $email<br>
                                  <strong>Password:</strong> $password<br>
                                  <button class='btn btn-sm btn-primary mt-2' onclick=\"copyDashboardCredentials('$name', '$email', '$password')\">
                                      <i class='fas fa-copy me-1'></i>Copy Credentials
                                  </button>
                                  </div>";
                        $message_type = 'warning';
                    }
                    
                    // Refresh stats
                    $stmt->execute();
                    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $message = "Error adding Centre Manager.";
                    $message_type = 'danger';
                }
            } catch (PDOException $e) {
                $message = "Error adding Centre Manager: " . $e->getMessage();
                $message_type = 'danger';
            }
        }
    }
}

// Get alert for any notification
$alert = getAlert();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Indoor Hub</title>
    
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
                <a class="nav-link active" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="users.php">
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
                <a class="nav-link" href="payments.php">
                    <i class="fas fa-credit-card"></i>Payments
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
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Dashboard</h1>
                <p class="text-muted">Welcome back, <?php echo getUserName(); ?>!</p>
            </div>
            <div>
                <button class="btn btn-outline-primary d-lg-none" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Alert Container -->
        <div id="alertContainer">
            <?php if ($alert): ?>
                <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo $alert['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                    <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stats-card bg-gradient-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-number"><?php echo number_format($stats['total_users']); ?></div>
                            <div class="stats-label">Total Users</div>
                        </div>
                        <div>
                            <i class="fas fa-users fa-3x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="stats-card bg-gradient-success text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-number"><?php echo number_format($stats['total_centres']); ?></div>
                            <div class="stats-label">Sports Centres</div>
                        </div>
                        <div>
                            <i class="fas fa-building fa-3x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="stats-card bg-gradient-info text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-number"><?php echo number_format($stats['total_bookings']); ?></div>
                            <div class="stats-label">Total Bookings</div>
                        </div>
                        <div>
                            <i class="fas fa-calendar-check fa-3x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="stats-card bg-gradient-warning text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-number"><?php echo formatCurrency($stats['total_revenue'] ?? 0); ?></div>
                            <div class="stats-label">Total Revenue</div>
                        </div>
                        <div>
                            <i class="fas fa-money-bill-wave fa-3x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="row">
            <div class="col-lg-8">
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                        <h5 class="mb-0">Recent Bookings</h5>
                        <a href="bookings.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>User</th>
                                    <th>Centre</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_bookings as $booking): ?>
                                <tr>
                                    <td>#<?php echo $booking['booking_id']; ?></td>
                                    <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['centre_name']); ?></td>
                                    <td><?php echo formatDate($booking['date']); ?></td>
                                    <td><?php echo formatTime($booking['start_time']); ?></td>
                                    <td><?php echo getStatusBadge($booking['status']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($recent_bookings)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        No recent bookings found
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="stats-card">
                    <h5 class="mb-3">Quick Actions</h5>
                    
                    <div class="d-grid gap-2">
                        <a href="centres.php?action=add" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Add New Centre
                        </a>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addCentreManagerModal">
                            <i class="fas fa-user-tie me-2"></i>Add Centre Manager
                        </button>
                        <a href="users.php" class="btn btn-outline-primary">
                            <i class="fas fa-users me-2"></i>Manage Users
                        </a>
                        <a href="reports.php" class="btn btn-outline-success">
                            <i class="fas fa-chart-bar me-2"></i>Generate Reports
                        </a>
                        <a href="settings.php" class="btn btn-outline-secondary">
                            <i class="fas fa-cog me-2"></i>System Settings
                        </a>
                    </div>
                </div>
                
                <div class="stats-card mt-4">
                    <h5 class="mb-3">System Status</h5>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Database Status</span>
                            <span class="badge bg-success">Online</span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Server Load</span>
                            <span class="badge bg-warning">Moderate</span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Last Backup</span>
                            <span class="text-muted">2 hours ago</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Charts (Placeholder) -->
        <div class="row mt-4">
            <div class="col-lg-6">
                <div class="stats-card">
                    <h5 class="mb-3">Booking Trends</h5>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-chart-line fa-3x mb-3"></i>
                        <p>Chart will be implemented here</p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="stats-card">
                    <h5 class="mb-3">Revenue Analytics</h5>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-chart-pie fa-3x mb-3"></i>
                        <p>Chart will be implemented here</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Centre Manager Modal -->
    <div class="modal fade" id="addCentreManagerModal" tabindex="-1" aria-labelledby="addCentreManagerModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addCentreManagerModalLabel">
                        <i class="fas fa-user-tie me-2"></i>Add Centre Manager
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_centre_manager">
                        
                        <div class="mb-3">
                            <label for="cm_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="cm_name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="cm_email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="cm_email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="cm_password" class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="cm_password" name="password" required minlength="6">
                            <div class="form-text">Minimum 6 characters</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="cm_phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="cm_phone" name="phone" placeholder="07XXXXXXXX">
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Centre Manager Permissions:</strong><br>
                            • Manage assigned centres<br>
                            • View and manage bookings<br>
                            • Generate reports<br>
                            • Manage centre settings
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Important:</strong> After creating the account, you will see the login credentials. 
                            Please copy and share them with the Centre Manager as no email will be sent automatically.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-plus me-2"></i>Add Centre Manager
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
    
    <script>
        // Auto-refresh dashboard every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);
        
        function copyDashboardCredentials(name, email, password) {
            const credentials = `Indoor Hub - Centre Manager Account Details
            
Name: ${name}
Role: Centre Manager
Email: ${email}
Password: ${password}

Login URL: ${window.location.origin}/Integrated Indoor Facility Reservation & MS/login.php

Instructions:
- Use the email and password provided to login
- Change your password after first login
- You can manage centres, bookings, and generate reports
- Contact admin if you face any issues`;

            navigator.clipboard.writeText(credentials).then(function() {
                alert('Centre Manager credentials copied to clipboard! You can now share them.');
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
