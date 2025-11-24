<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

requireRole(['Administrator']);

$database = new Database();
$db = $database->getConnection();

// Get date range for reports
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // First day of current month
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d'); // Today

// Revenue Report
$revenue_query = "SELECT 
    DATE(b.created_at) as booking_date,
    COUNT(b.booking_id) as total_bookings,
    SUM(b.total_amount) as daily_revenue
    FROM bookings b 
    WHERE DATE(b.created_at) BETWEEN :start_date AND :end_date
    AND b.status IN ('Confirmed', 'Completed')
    GROUP BY DATE(b.created_at)
    ORDER BY booking_date DESC";

$revenue_stmt = $db->prepare($revenue_query);
$revenue_stmt->bindParam(':start_date', $start_date);
$revenue_stmt->bindParam(':end_date', $end_date);
$revenue_stmt->execute();
$revenue_data = $revenue_stmt->fetchAll(PDO::FETCH_ASSOC);

// Centre Performance
$centre_query = "SELECT 
    ic.name as centre_name,
    COUNT(b.booking_id) as total_bookings,
    SUM(b.total_amount) as total_revenue,
    AVG(b.total_amount) as avg_booking_value
    FROM indoor_centres ic
    LEFT JOIN slots s ON ic.centre_id = s.centre_id
    LEFT JOIN bookings b ON s.slot_id = b.slot_id 
    WHERE DATE(b.created_at) BETWEEN :start_date AND :end_date
    AND b.status IN ('Confirmed', 'Completed')
    GROUP BY ic.centre_id, ic.name
    ORDER BY total_revenue DESC";

$centre_stmt = $db->prepare($centre_query);
$centre_stmt->bindParam(':start_date', $start_date);
$centre_stmt->bindParam(':end_date', $end_date);
$centre_stmt->execute();
$centre_performance = $centre_stmt->fetchAll(PDO::FETCH_ASSOC);

// User Activity Report
$user_query = "SELECT 
    u.name,
    u.email,
    u.role,
    COUNT(b.booking_id) as total_bookings,
    SUM(b.total_amount) as total_spent
    FROM users u
    LEFT JOIN bookings b ON u.user_id = b.user_id
    WHERE DATE(b.created_at) BETWEEN :start_date AND :end_date
    AND b.status IN ('Confirmed', 'Completed')
    GROUP BY u.user_id
    HAVING total_bookings > 0
    ORDER BY total_spent DESC
    LIMIT 10";

$user_stmt = $db->prepare($user_query);
$user_stmt->bindParam(':start_date', $start_date);
$user_stmt->bindParam(':end_date', $end_date);
$user_stmt->execute();
$top_users = $user_stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary Statistics
$summary_query = "SELECT 
    COUNT(DISTINCT b.booking_id) as total_bookings,
    COUNT(DISTINCT b.user_id) as unique_users,
    SUM(b.total_amount) as total_revenue,
    AVG(b.total_amount) as avg_booking_value
    FROM bookings b
    WHERE DATE(b.created_at) BETWEEN :start_date AND :end_date
    AND b.status IN ('Confirmed', 'Completed')";

$summary_stmt = $db->prepare($summary_query);
$summary_stmt->bindParam(':start_date', $start_date);
$summary_stmt->bindParam(':end_date', $end_date);
$summary_stmt->execute();
$summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Indoor Hub Admin</title>
    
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
                <a class="nav-link active" href="reports.php">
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
                        <h2><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</h2>
                        <a href="../index.php" class="btn btn-outline-primary">
                            <i class="fas fa-home me-2"></i>Back to Site
                        </a>
                    </div>

                    <!-- Date Range Filter -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <label for="start_date" class="form-label">Start Date</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date" 
                                           value="<?php echo $start_date; ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="end_date" class="form-label">End Date</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date" 
                                           value="<?php echo $end_date; ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search"></i> Generate Report
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Summary Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $summary['total_bookings'] ?? 0; ?></h4>
                                            <p class="mb-0">Total Bookings</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-calendar-check fa-2x"></i>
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
                                            <h4>Rs. <?php echo number_format($summary['total_revenue'] ?? 0, 0); ?></h4>
                                            <p class="mb-0">Total Revenue</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-rupee-sign fa-2x"></i>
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
                                            <h4><?php echo $summary['unique_users'] ?? 0; ?></h4>
                                            <p class="mb-0">Active Users</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-users fa-2x"></i>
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
                                            <h4>Rs. <?php echo number_format($summary['avg_booking_value'] ?? 0, 0); ?></h4>
                                            <p class="mb-0">Avg. Booking Value</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-chart-line fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Daily Revenue Chart -->
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-chart-line me-2"></i>Daily Revenue Trend</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Bookings</th>
                                                    <th>Revenue</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($revenue_data as $day): ?>
                                                    <tr>
                                                        <td><?php echo date('M j, Y', strtotime($day['booking_date'])); ?></td>
                                                        <td><?php echo $day['total_bookings']; ?></td>
                                                        <td>Rs. <?php echo number_format($day['daily_revenue'], 2); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                
                                                <?php if (empty($revenue_data)): ?>
                                                    <tr>
                                                        <td colspan="3" class="text-center">No data available for selected period.</td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Top Users -->
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-star me-2"></i>Top 10 Users</h5>
                                </div>
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($top_users as $index => $user): ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                                    <br><small class="text-muted"><?php echo $user['total_bookings']; ?> bookings</small>
                                                </div>
                                                <span class="badge bg-primary rounded-pill">
                                                    Rs. <?php echo number_format($user['total_spent'], 0); ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <?php if (empty($top_users)): ?>
                                            <div class="text-center text-muted">No user data available.</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Centre Performance -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-building me-2"></i>Centre Performance</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Centre Name</th>
                                                    <th>Total Bookings</th>
                                                    <th>Total Revenue</th>
                                                    <th>Avg. Booking Value</th>
                                                    <th>Performance</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($centre_performance as $centre): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($centre['centre_name']); ?></td>
                                                        <td><?php echo $centre['total_bookings']; ?></td>
                                                        <td>Rs. <?php echo number_format($centre['total_revenue'], 2); ?></td>
                                                        <td>Rs. <?php echo number_format($centre['avg_booking_value'], 2); ?></td>
                                                        <td>
                                                            <div class="progress" style="height: 20px;">
                                                                <?php 
                                                                $max_revenue = !empty($centre_performance) ? max(array_column($centre_performance, 'total_revenue')) : 1;
                                                                $percentage = $max_revenue > 0 ? ($centre['total_revenue'] / $max_revenue) * 100 : 0;
                                                                ?>
                                                                <div class="progress-bar bg-success" role="progressbar" 
                                                                     style="width: <?php echo $percentage; ?>%">
                                                                    <?php echo round($percentage, 1); ?>%
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                
                                                <?php if (empty($centre_performance)): ?>
                                                    <tr>
                                                        <td colspan="5" class="text-center">No centre performance data available.</td>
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
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
