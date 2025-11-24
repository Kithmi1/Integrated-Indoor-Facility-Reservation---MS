<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole(['Trainer']);

$database = new Database();
$db = $database->getConnection();

$trainer_id = getUserId();

// Date range for reports (default to current month)
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Earnings summary
$earnings_query = "SELECT 
    COUNT(b.booking_id) as total_sessions,
    SUM(b.total_amount) as total_earnings,
    AVG(b.total_amount) as avg_session_value,
    COUNT(DISTINCT b.user_id) as unique_clients
FROM bookings b
JOIN slots s ON b.slot_id = s.slot_id
WHERE b.trainer_id = ? 
AND s.date BETWEEN ? AND ?
AND b.status IN ('Confirmed', 'Completed')";

$earnings_stmt = $db->prepare($earnings_query);
$earnings_stmt->execute([$trainer_id, $start_date, $end_date]);
$earnings_data = $earnings_stmt->fetch(PDO::FETCH_ASSOC);

// Monthly earnings trend (last 6 months)
$monthly_trend_query = "SELECT 
    DATE_FORMAT(s.date, '%Y-%m') as month,
    COUNT(b.booking_id) as sessions,
    SUM(b.total_amount) as earnings
FROM bookings b
JOIN slots s ON b.slot_id = s.slot_id
WHERE b.trainer_id = ? 
AND s.date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
AND b.status IN ('Confirmed', 'Completed')
GROUP BY DATE_FORMAT(s.date, '%Y-%m')
ORDER BY month ASC";

$monthly_stmt = $db->prepare($monthly_trend_query);
$monthly_stmt->execute([$trainer_id]);
$monthly_data = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);

// Daily schedule for selected period
$schedule_query = "SELECT 
    s.date,
    s.start_time,
    s.end_time,
    u.name as client_name,
    ic.name as centre_name,
    b.total_amount,
    b.status
FROM bookings b
JOIN slots s ON b.slot_id = s.slot_id
JOIN users u ON b.user_id = u.user_id
JOIN indoor_centres ic ON s.centre_id = ic.centre_id
WHERE b.trainer_id = ?
AND s.date BETWEEN ? AND ?
ORDER BY s.date ASC, s.start_time ASC";

$schedule_stmt = $db->prepare($schedule_query);
$schedule_stmt->execute([$trainer_id, $start_date, $end_date]);
$schedule_data = $schedule_stmt->fetchAll(PDO::FETCH_ASSOC);

// Top clients
$top_clients_query = "SELECT 
    u.name,
    u.email,
    COUNT(b.booking_id) as sessions,
    SUM(b.total_amount) as total_spent
FROM bookings b
JOIN slots s ON b.slot_id = s.slot_id
JOIN users u ON b.user_id = u.user_id
WHERE b.trainer_id = ?
AND s.date BETWEEN ? AND ?
AND b.status IN ('Confirmed', 'Completed')
GROUP BY u.user_id, u.name, u.email
ORDER BY total_spent DESC
LIMIT 5";

$top_clients_stmt = $db->prepare($top_clients_query);
$top_clients_stmt->execute([$trainer_id, $start_date, $end_date]);
$top_clients = $top_clients_stmt->fetchAll(PDO::FETCH_ASSOC);

// Centre performance
$centre_performance_query = "SELECT 
    ic.name as centre_name,
    COUNT(b.booking_id) as sessions,
    SUM(b.total_amount) as earnings
FROM bookings b
JOIN slots s ON b.slot_id = s.slot_id
JOIN indoor_centres ic ON s.centre_id = ic.centre_id
WHERE b.trainer_id = ?
AND s.date BETWEEN ? AND ?
AND b.status IN ('Confirmed', 'Completed')
GROUP BY ic.centre_id, ic.name
ORDER BY earnings DESC";

$centre_stmt = $db->prepare($centre_performance_query);
$centre_stmt->execute([$trainer_id, $start_date, $end_date]);
$centre_data = $centre_stmt->fetchAll(PDO::FETCH_ASSOC);

$user_name = getUserName();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Reports - Indoor Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <h2><i class="fas fa-chart-bar me-2"></i>Performance Reports</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <!-- Date Range Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row align-items-end">
                            <div class="col-md-4">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" 
                                       value="<?php echo $start_date; ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" 
                                       value="<?php echo $end_date; ?>">
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-2"></i>Generate Report
                                </button>
                                <button type="button" class="btn btn-outline-secondary" onclick="printReport()">
                                    <i class="fas fa-print me-2"></i>Print
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-calendar-check fa-2x mb-2"></i>
                                <h4><?php echo $earnings_data['total_sessions'] ?? 0; ?></h4>
                                <small>Total Sessions</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                                <h4>Rs. <?php echo number_format($earnings_data['total_earnings'] ?? 0, 2); ?></h4>
                                <small>Total Earnings</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-chart-line fa-2x mb-2"></i>
                                <h4>Rs. <?php echo number_format($earnings_data['avg_session_value'] ?? 0, 2); ?></h4>
                                <small>Avg. Session Value</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <h4><?php echo $earnings_data['unique_clients'] ?? 0; ?></h4>
                                <small>Unique Clients</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Monthly Earnings Chart -->
                    <div class="col-lg-8">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Monthly Earnings Trend</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="earningsChart" height="100"></canvas>
                            </div>
                        </div>

                        <!-- Session Schedule -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Session Schedule</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($schedule_data)): ?>
                                    <p class="text-muted text-center">No sessions scheduled for this period.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Time</th>
                                                    <th>Client</th>
                                                    <th>Centre</th>
                                                    <th>Status</th>
                                                    <th>Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($schedule_data as $session): ?>
                                                    <tr>
                                                        <td><?php echo formatDate($session['date']); ?></td>
                                                        <td>
                                                            <?php echo formatTime($session['start_time']); ?> - 
                                                            <?php echo formatTime($session['end_time']); ?>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($session['client_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($session['centre_name']); ?></td>
                                                        <td><?php echo getStatusBadge($session['status']); ?></td>
                                                        <td class="text-success">Rs. <?php echo number_format($session['total_amount'], 2); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Side Panel -->
                    <div class="col-lg-4">
                        <!-- Top Clients -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Top Clients</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($top_clients)): ?>
                                    <p class="text-muted text-center">No client data available.</p>
                                <?php else: ?>
                                    <?php foreach ($top_clients as $index => $client): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div>
                                                <div class="d-flex align-items-center">
                                                    <span class="badge bg-primary me-2"><?php echo $index + 1; ?></span>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($client['name']); ?></strong>
                                                        <br><small class="text-muted"><?php echo $client['sessions']; ?> sessions</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <strong class="text-success">Rs. <?php echo number_format($client['total_spent'], 2); ?></strong>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Centre Performance -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Centre Performance</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($centre_data)): ?>
                                    <p class="text-muted text-center">No centre data available.</p>
                                <?php else: ?>
                                    <?php foreach ($centre_data as $centre): ?>
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between">
                                                <strong><?php echo htmlspecialchars($centre['centre_name']); ?></strong>
                                                <span class="text-success">Rs. <?php echo number_format($centre['earnings'], 2); ?></span>
                                            </div>
                                            <small class="text-muted"><?php echo $centre['sessions']; ?> sessions</small>
                                            <div class="progress mt-1" style="height: 5px;">
                                                <div class="progress-bar" 
                                                     style="width: <?php echo ($centre['earnings'] / max(array_column($centre_data, 'earnings'))) * 100; ?>%"></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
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
        // Monthly Earnings Chart
        const monthlyData = <?php echo json_encode($monthly_data); ?>;
        const ctx = document.getElementById('earningsChart').getContext('2d');
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: monthlyData.map(item => {
                    const date = new Date(item.month + '-01');
                    return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
                }),
                datasets: [{
                    label: 'Earnings (Rs.)',
                    data: monthlyData.map(item => item.earnings),
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }, {
                    label: 'Sessions',
                    data: monthlyData.map(item => item.sessions),
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    borderWidth: 2,
                    fill: false,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Earnings (Rs.)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Sessions'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                },
                plugins: {
                    legend: {
                        display: true
                    }
                }
            }
        });

        function printReport() {
            window.print();
        }
    </script>

    <style>
        @media print {
            .navbar, .btn, .no-print {
                display: none !important;
            }
            .card {
                border: 1px solid #dee2e6 !important;
                box-shadow: none !important;
            }
        }
    </style>
</body>
</html>
