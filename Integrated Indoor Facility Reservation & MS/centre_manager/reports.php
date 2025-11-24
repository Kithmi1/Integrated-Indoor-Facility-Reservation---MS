<?php
session_start();
require_once '../includes/auth.php';
require_once '../config/database.php';

// Check if user is logged in and is a centre manager
if (!isLoggedIn() || $_SESSION['user_role'] !== 'centre_manager') {
    header('Location: ../login.php');
    exit();
}

// Get centre manager's assigned centre
$stmt = $pdo->prepare("SELECT centre_id FROM centre_managers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$centre_assignment = $stmt->fetch();

if (!$centre_assignment) {
    die("You are not assigned to any centre. Please contact the administrator.");
}

$centre_id = $centre_assignment['centre_id'];

// Get centre details
$stmt = $pdo->prepare("SELECT * FROM centres WHERE id = ?");
$stmt->execute([$centre_id]);
$centre = $stmt->fetch();

// Get date range for reports
$date_from = $_GET['date_from'] ?? date('Y-m-01'); // First day of current month
$date_to = $_GET['date_to'] ?? date('Y-m-d'); // Today

// Get booking statistics
$booking_stats_query = "SELECT 
    COUNT(*) as total_bookings,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_bookings,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_bookings,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_bookings,
    SUM(amount) as total_revenue,
    AVG(amount) as average_booking_value
FROM bookings 
WHERE centre_id = ? AND DATE(booking_datetime) BETWEEN ? AND ?";

$booking_stats_stmt = $pdo->prepare($booking_stats_query);
$booking_stats_stmt->execute([$centre_id, $date_from, $date_to]);
$booking_stats = $booking_stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get daily bookings for chart
$daily_bookings_query = "SELECT 
    DATE(booking_datetime) as booking_date,
    COUNT(id) as bookings_count,
    SUM(amount) as daily_revenue
FROM bookings 
WHERE centre_id = ? AND DATE(booking_datetime) BETWEEN ? AND ?
GROUP BY DATE(booking_datetime)
ORDER BY DATE(booking_datetime)";

$daily_bookings_stmt = $pdo->prepare($daily_bookings_query);
$daily_bookings_stmt->execute([$centre_id, $date_from, $date_to]);
$daily_bookings = $daily_bookings_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get sport wise revenue
$sport_revenue_query = "SELECT 
    sport,
    COUNT(*) as bookings_count,
    SUM(amount) as revenue
FROM bookings 
WHERE centre_id = ? AND DATE(booking_datetime) BETWEEN ? AND ?
GROUP BY sport
ORDER BY revenue DESC";

$sport_revenue_stmt = $pdo->prepare($sport_revenue_query);
$sport_revenue_stmt->execute([$centre_id, $date_from, $date_to]);
$sport_revenue = $sport_revenue_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly comparison
$monthly_comparison_query = "SELECT 
    DATE_FORMAT(booking_datetime, '%Y-%m') as month,
    COUNT(*) as bookings_count,
    SUM(amount) as revenue
FROM bookings 
WHERE centre_id = ? AND booking_datetime >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
GROUP BY DATE_FORMAT(booking_datetime, '%Y-%m')
ORDER BY month";

$monthly_comparison_stmt = $pdo->prepare($monthly_comparison_query);
$monthly_comparison_stmt->execute([$centre_id]);
$monthly_comparison = $monthly_comparison_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Reports - <?php echo htmlspecialchars($centre['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 bg-dark text-white p-0">
                <div class="d-flex flex-column min-vh-100">
                    <div class="p-3">
                        <h5>Centre Manager</h5>
                        <small><?php echo htmlspecialchars($centre['name']); ?></small>
                    </div>
                    <nav class="nav flex-column p-3">
                        <a href="dashboard.php" class="nav-link text-white">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a href="bookings.php" class="nav-link text-white">
                            <i class="fas fa-calendar me-2"></i>Bookings
                        </a>
                        <a href="reports.php" class="nav-link text-white active">
                            <i class="fas fa-chart-line me-2"></i>Reports
                        </a>
                        <a href="trainers.php" class="nav-link text-white">
                            <i class="fas fa-users me-2"></i>Trainers
                        </a>
                        <a href="feedback.php" class="nav-link text-white">
                            <i class="fas fa-comments me-2"></i>Feedback
                        </a>
                        <a href="announcements.php" class="nav-link text-white">
                            <i class="fas fa-bullhorn me-2"></i>Announcements
                        </a>
                    </nav>
                    <div class="mt-auto p-3">
                        <a href="../logout.php" class="btn btn-outline-light btn-sm">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10">
                <div class="container-fluid py-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2><i class="fas fa-chart-line me-2"></i>Financial Reports</h2>
                            <p class="text-muted">Revenue and booking analytics for <?php echo htmlspecialchars($centre['name']); ?></p>
                        </div>
                    </div>

                    <!-- Date Filter -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <label for="date_from" class="form-label">From Date</label>
                                    <input type="date" class="form-control" id="date_from" name="date_from" 
                                           value="<?php echo htmlspecialchars($date_from); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="date_to" class="form-label">To Date</label>
                                    <input type="date" class="form-control" id="date_to" name="date_to" 
                                           value="<?php echo htmlspecialchars($date_to); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">&nbsp;</label>
                                    <div>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-filter me-2"></i>Filter Reports
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Summary Statistics -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card bg-primary text-white h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo number_format($booking_stats['total_bookings'] ?: 0); ?></h4>
                                            <p class="mb-0">Total Bookings</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-calendar fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card bg-success text-white h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4>Rs. <?php echo number_format($booking_stats['total_revenue'] ?: 0); ?></h4>
                                            <p class="mb-0">Total Revenue</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-rupee-sign fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card bg-info text-white h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4>Rs. <?php echo number_format($booking_stats['average_booking_value'] ?: 0); ?></h4>
                                            <p class="mb-0">Average Booking</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-chart-bar fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card bg-warning text-white h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo number_format($booking_stats['confirmed_bookings'] ?: 0); ?></h4>
                                            <p class="mb-0">Confirmed Bookings</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-check-circle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Row -->
                    <div class="row mb-4">
                        <div class="col-lg-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-chart-line me-2"></i>Daily Revenue Trend</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="dailyRevenueChart" height="100"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-chart-pie me-2"></i>Sport-wise Revenue</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="sportRevenueChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sport-wise Revenue Table -->
                    <div class="row mb-4">
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-table me-2"></i>Sport-wise Breakdown</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($sport_revenue)): ?>
                                    <p class="text-muted text-center">No bookings found for the selected period.</p>
                                    <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Sport</th>
                                                    <th>Bookings</th>
                                                    <th>Revenue</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($sport_revenue as $sport): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($sport['sport']); ?></td>
                                                    <td><?php echo number_format($sport['bookings_count']); ?></td>
                                                    <td>Rs. <?php echo number_format($sport['revenue']); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-calendar-alt me-2"></i>Monthly Comparison</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="monthlyComparisonChart" height="200"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Daily Revenue Chart
        const dailyRevenueCtx = document.getElementById('dailyRevenueChart').getContext('2d');
        new Chart(dailyRevenueCtx, {
            type: 'line',
            data: {
                labels: [<?php echo "'" . implode("','", array_column($daily_bookings, 'booking_date')) . "'"; ?>],
                datasets: [{
                    label: 'Revenue (Rs.)',
                    data: [<?php echo implode(',', array_column($daily_bookings, 'daily_revenue')); ?>],
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Sport Revenue Chart
        const sportRevenueCtx = document.getElementById('sportRevenueChart').getContext('2d');
        new Chart(sportRevenueCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php echo "'" . implode("','", array_column($sport_revenue, 'sport')) . "'"; ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($sport_revenue, 'revenue')); ?>],
                    backgroundColor: [
                        '#FF6384',
                        '#36A2EB',
                        '#FFCE56',
                        '#4BC0C0',
                        '#9966FF',
                        '#FF9F40'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true
            }
        });

        // Monthly Comparison Chart
        const monthlyComparisonCtx = document.getElementById('monthlyComparisonChart').getContext('2d');
        new Chart(monthlyComparisonCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo "'" . implode("','", array_column($monthly_comparison, 'month')) . "'"; ?>],
                datasets: [{
                    label: 'Revenue (Rs.)',
                    data: [<?php echo implode(',', array_column($monthly_comparison, 'revenue')); ?>],
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <!-- Date Range Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label for="date_from" class="form-label">From Date</label>
                                <input type="date" class="form-control" id="date_from" name="date_from" 
                                       value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="date_to" class="form-label">To Date</label>
                                <input type="date" class="form-control" id="date_to" name="date_to" 
                                       value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-2"></i>Generate Report
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-calendar-check fa-2x mb-2"></i>
                                <h4><?php echo number_format($booking_stats['total_bookings'] ?? 0); ?></h4>
                                <small>Total Bookings</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                                <h4>Rs. <?php echo number_format($booking_stats['total_revenue'] ?? 0, 2); ?></h4>
                                <small>Total Revenue</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-chart-line fa-2x mb-2"></i>
                                <h4>Rs. <?php echo number_format($booking_stats['average_booking_value'] ?? 0, 2); ?></h4>
                                <small>Avg. Booking Value</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-check-circle fa-2x mb-2"></i>
                                <h4><?php echo number_format($booking_stats['completed_bookings'] ?? 0); ?></h4>
                                <small>Completed Bookings</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Daily Bookings Chart -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Daily Bookings & Revenue</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="dailyChart" height="100"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Centre Performance -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Centre Performance</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($centre_revenue)): ?>
                                    <p class="text-muted text-center">No data available for the selected period.</p>
                                <?php else: ?>
                                    <?php foreach ($centre_revenue as $centre): ?>
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <small class="fw-bold"><?php echo htmlspecialchars($centre['centre_name']); ?></small>
                                                <small class="text-success">Rs. <?php echo number_format($centre['revenue'], 2); ?></small>
                                            </div>
                                            <div class="progress" style="height: 6px;">
                                                <?php 
                                                $max_revenue = max(array_column($centre_revenue, 'revenue'));
                                                $percentage = $max_revenue > 0 ? ($centre['revenue'] / $max_revenue) * 100 : 0;
                                                ?>
                                                <div class="progress-bar bg-success" style="width: <?php echo $percentage; ?>%"></div>
                                            </div>
                                            <small class="text-muted"><?php echo $centre['total_bookings']; ?> bookings</small>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Export Options -->
                <div class="card mt-4">
                    <div class="card-body">
                        <h5>Export Options</h5>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-success" onclick="exportToCSV()">
                                <i class="fas fa-file-csv me-2"></i>Export to CSV
                            </button>
                            <button type="button" class="btn btn-outline-danger" onclick="exportToPDF()">
                                <i class="fas fa-file-pdf me-2"></i>Export to PDF
                            </button>
                            <button type="button" class="btn btn-outline-primary" onclick="printReport()">
                                <i class="fas fa-print me-2"></i>Print Report
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Daily Bookings Chart
        const dailyData = <?php echo json_encode($daily_bookings); ?>;
        const ctx = document.getElementById('dailyChart').getContext('2d');
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: dailyData.map(item => item.date),
                datasets: [{
                    label: 'Bookings',
                    data: dailyData.map(item => item.bookings_count),
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    yAxisID: 'y'
                }, {
                    label: 'Revenue (Rs.)',
                    data: dailyData.map(item => item.daily_revenue),
                    borderColor: 'rgb(255, 99, 132)',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                }
            }
        });
        
        function exportToCSV() {
            const csvContent = [
                ['Centre', 'Bookings', 'Revenue'],
                ...<?php echo json_encode($centre_revenue); ?>.map(item => [
                    item.centre_name,
                    item.total_bookings,
                    item.revenue
                ])
            ].map(row => row.join(',')).join('\n');
            
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'centre_report.csv';
            a.click();
            window.URL.revokeObjectURL(url);
        }
        
        function exportToPDF() {
            alert('PDF export functionality would be implemented here');
        }
        
        function printReport() {
            window.print();
        }
    </script>
</body>
</html>
