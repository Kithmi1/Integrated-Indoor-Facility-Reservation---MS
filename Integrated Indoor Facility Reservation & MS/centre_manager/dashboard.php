<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole(['CentreManager']);

$user_name = getUserName();
$user_id = getUserId();
$user_role = getUserRole();

$database = new Database();
$db = $database->getConnection();

// Get centre manager's centre
$centre_query = "SELECT * FROM indoor_centres WHERE manager_id = :manager_id";
$centre_stmt = $db->prepare($centre_query);
$centre_stmt->bindParam(':manager_id', $user_id);
$centre_stmt->execute();
$my_centre = $centre_stmt->fetch(PDO::FETCH_ASSOC);

if (!$my_centre) {
    // No centre assigned to this manager
    $centre_id = null;
    $centre_name = "No Centre Assigned";
} else {
    $centre_id = $my_centre['centre_id'];
    $centre_name = $my_centre['name'];
}

// Get dashboard statistics for my centre only
$stats = [
    'total_bookings' => 0,
    'today_bookings' => 0,
    'pending_bookings' => 0,
    'total_revenue' => 0,
    'total_feedback' => 0,
    'total_trainers' => 0
];

if ($centre_id) {
    // Total bookings for my centre
    $booking_query = "SELECT COUNT(*) as count FROM bookings b 
                     JOIN slots s ON b.slot_id = s.slot_id 
                     WHERE s.centre_id = :centre_id";
    $stmt = $db->prepare($booking_query);
    $stmt->bindParam(':centre_id', $centre_id);
    $stmt->execute();
    $stats['total_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Today's bookings
    $today_query = "SELECT COUNT(*) as count FROM bookings b 
                   JOIN slots s ON b.slot_id = s.slot_id 
                   WHERE s.centre_id = :centre_id AND DATE(b.booking_datetime) = CURDATE()";
    $stmt = $db->prepare($today_query);
    $stmt->bindParam(':centre_id', $centre_id);
    $stmt->execute();
    $stats['today_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Pending bookings
    $pending_query = "SELECT COUNT(*) as count FROM bookings b 
                     JOIN slots s ON b.slot_id = s.slot_id 
                     WHERE s.centre_id = :centre_id AND b.status = 'Pending'";
    $stmt = $db->prepare($pending_query);
    $stmt->bindParam(':centre_id', $centre_id);
    $stmt->execute();
    $stats['pending_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Total revenue
    $revenue_query = "SELECT COALESCE(SUM(p.amount), 0) as total FROM payments p 
                     JOIN bookings b ON p.booking_id = b.booking_id 
                     JOIN slots s ON b.slot_id = s.slot_id 
                     WHERE s.centre_id = :centre_id AND p.status = 'Completed'";
    $stmt = $db->prepare($revenue_query);
    $stmt->bindParam(':centre_id', $centre_id);
    $stmt->execute();
    $stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Check if feedback table exists, if not create it
    try {
        $feedback_query = "SELECT COUNT(*) as count FROM feedback WHERE centre_id = :centre_id";
        $stmt = $db->prepare($feedback_query);
        $stmt->bindParam(':centre_id', $centre_id);
        $stmt->execute();
        $stats['total_feedback'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    } catch (PDOException $e) {
        // Feedback table doesn't exist, create it
        $create_feedback = "CREATE TABLE IF NOT EXISTS feedback (
            feedback_id INT PRIMARY KEY AUTO_INCREMENT,
            centre_id INT NOT NULL,
            user_id INT NOT NULL,
            rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
            comment TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
        )";
        $db->exec($create_feedback);
        $stats['total_feedback'] = 0;
    }

    // Total trainers
    $trainer_query = "SELECT COUNT(*) as count FROM trainers WHERE centre_id = :centre_id";
    $stmt = $db->prepare($trainer_query);
    $stmt->bindParam(':centre_id', $centre_id);
    $stmt->execute();
    $stats['total_trainers'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centre Manager Dashboard - Indoor Hub</title>
    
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
                    <div>
                        <h2><i class="fas fa-building me-2"></i>Centre Manager Dashboard</h2>
                        <p class="text-muted mb-0">Managing: <strong><?php echo htmlspecialchars($centre_name); ?></strong></p>
                    </div>
                    <span class="badge bg-success fs-6">Centre Manager</span>
                </div>
                
                <?php if (!$centre_id): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>No Centre Assigned!</strong> Please contact the administrator to assign a centre to your account.
                </div>
                <?php else: ?>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Welcome to your Centre Manager Dashboard! Manage your facility's bookings, trainers, feedback, and more.
                </div>

                <!-- Quick Stats -->
                <div class="row mb-4">
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card bg-primary text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo $stats['total_bookings']; ?></h4>
                                        <p class="mb-0 small">Total Bookings</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-calendar-check fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card bg-success text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo $stats['today_bookings']; ?></h4>
                                        <p class="mb-0 small">Today's Bookings</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-clock fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card bg-warning text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo $stats['pending_bookings']; ?></h4>
                                        <p class="mb-0 small">Pending Bookings</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-hourglass-half fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card bg-info text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4>Rs. <?php echo number_format($stats['total_revenue']); ?></h4>
                                        <p class="mb-0 small">Total Revenue</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-rupee-sign fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card bg-purple text-white h-100" style="background-color: #6f42c1 !important;">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo $stats['total_feedback']; ?></h4>
                                        <p class="mb-0 small">Feedback</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-comments fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card bg-dark text-white h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo $stats['total_trainers']; ?></h4>
                                        <p class="mb-0 small">Trainers</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-users fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Management Sections -->
                <div class="row">
                    <!-- Booking Management -->
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-calendar me-2"></i>Booking Management</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="bookings.php" class="btn btn-outline-primary">
                                        <i class="fas fa-list me-2"></i>View All Bookings
                                    </a>
                                    <a href="bookings.php?status=pending" class="btn btn-outline-warning">
                                        <i class="fas fa-clock me-2"></i>Pending Bookings
                                    </a>
                                    <a href="booking_calendar.php" class="btn btn-outline-info">
                                        <i class="fas fa-calendar-alt me-2"></i>Booking Calendar
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Trainer Management -->
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-users me-2"></i>Trainer Management</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="trainers.php" class="btn btn-outline-success">
                                        <i class="fas fa-list me-2"></i>Manage Trainers
                                    </a>
                                    <a href="trainer_sessions.php" class="btn btn-outline-primary">
                                        <i class="fas fa-clipboard-list me-2"></i>Session Reports
                                    </a>
                                    <a href="add_trainer.php" class="btn btn-outline-info">
                                        <i class="fas fa-plus me-2"></i>Add New Trainer
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Centre Management -->
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header bg-warning text-white">
                                <h5 class="mb-0"><i class="fas fa-building me-2"></i>Centre Management</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="centre_details.php" class="btn btn-outline-warning">
                                        <i class="fas fa-edit me-2"></i>Edit Centre Details
                                    </a>
                                    <a href="upload_photos.php" class="btn btn-outline-primary">
                                        <i class="fas fa-camera me-2"></i>Upload Photos
                                    </a>
                                    <a href="manage_slots.php" class="btn btn-outline-info">
                                        <i class="fas fa-clock me-2"></i>Manage Time Slots
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Feedback & Reports -->
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header text-white" style="background-color: #6f42c1;">
                                <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Reports & Feedback</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="feedback.php" class="btn btn-outline-primary">
                                        <i class="fas fa-comments me-2"></i>View Feedback
                                    </a>
                                    <a href="reports.php" class="btn btn-outline-success">
                                        <i class="fas fa-chart-line me-2"></i>Financial Reports
                                    </a>
                                    <a href="announcements.php" class="btn btn-outline-info">
                                        <i class="fas fa-bullhorn me-2"></i>Manage Announcements
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-bell me-2"></i>Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="text-muted">Recent Bookings</h6>
                                        <div class="list-group list-group-flush">
                                            <?php
                                            // Get recent bookings for this centre
                                            $recent_bookings_query = "SELECT b.*, u.name as user_name, s.date, s.start_time, s.end_time 
                                                                    FROM bookings b 
                                                                    JOIN users u ON b.user_id = u.user_id 
                                                                    JOIN slots s ON b.slot_id = s.slot_id 
                                                                    WHERE s.centre_id = :centre_id 
                                                                    ORDER BY b.booking_datetime DESC LIMIT 5";
                                            $stmt = $db->prepare($recent_bookings_query);
                                            $stmt->bindParam(':centre_id', $centre_id);
                                            $stmt->execute();
                                            $recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                            
                                            if (empty($recent_bookings)): ?>
                                                <div class="list-group-item">
                                                    <p class="mb-0 text-muted">No recent bookings</p>
                                                </div>
                                            <?php else: ?>
                                                <?php foreach ($recent_bookings as $booking): ?>
                                                <div class="list-group-item">
                                                    <div class="d-flex w-100 justify-content-between">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($booking['user_name']); ?></h6>
                                                        <small class="text-muted"><?php echo date('M j, Y', strtotime($booking['booking_datetime'])); ?></small>
                                                    </div>
                                                    <p class="mb-1"><?php echo date('M j, Y', strtotime($booking['date'])); ?> - <?php echo date('g:i A', strtotime($booking['start_time'])); ?></p>
                                                    <small class="text-muted">Status: <?php echo htmlspecialchars($booking['status']); ?></small>
                                                </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="text-muted">Recent Feedback</h6>
                                        <div class="list-group list-group-flush">
                                            <?php
                                            // Get recent feedback for this centre
                                            try {
                                                $recent_feedback_query = "SELECT f.*, u.name as user_name 
                                                                        FROM feedback f 
                                                                        JOIN users u ON f.user_id = u.user_id 
                                                                        WHERE f.centre_id = :centre_id 
                                                                        ORDER BY f.created_at DESC LIMIT 5";
                                                $stmt = $db->prepare($recent_feedback_query);
                                                $stmt->bindParam(':centre_id', $centre_id);
                                                $stmt->execute();
                                                $recent_feedback = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                
                                                if (empty($recent_feedback)): ?>
                                                    <div class="list-group-item">
                                                        <p class="mb-0 text-muted">No recent feedback</p>
                                                    </div>
                                                <?php else: ?>
                                                    <?php foreach ($recent_feedback as $feedback): ?>
                                                    <div class="list-group-item">
                                                        <div class="d-flex w-100 justify-content-between">
                                                            <h6 class="mb-1"><?php echo htmlspecialchars($feedback['user_name']); ?></h6>
                                                            <small class="text-muted"><?php echo date('M j, Y', strtotime($feedback['created_at'])); ?></small>
                                                        </div>
                                                        <div class="mb-1">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                            <?php endfor; ?>
                                                        </div>
                                                        <p class="mb-1"><?php echo htmlspecialchars(substr($feedback['comment'], 0, 100)); ?><?php echo strlen($feedback['comment']) > 100 ? '...' : ''; ?></p>
                                                    </div>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            <?php } catch (PDOException $e) { ?>
                                                <div class="list-group-item">
                                                    <p class="mb-0 text-muted">Feedback system not available</p>
                                                </div>
                                            <?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
</body>
</html>
