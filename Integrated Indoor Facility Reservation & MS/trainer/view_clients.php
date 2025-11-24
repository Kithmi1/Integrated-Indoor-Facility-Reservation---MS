<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole(['Trainer']);

$database = new Database();
$db = $database->getConnection();

$trainer_id = getUserId();

// Get trainer's clients (users who have booked sessions with this trainer)
$clients_query = "SELECT DISTINCT 
    u.user_id,
    u.name,
    u.email,
    u.phone,
    u.created_at as member_since,
    COUNT(b.booking_id) as total_sessions,
    MAX(s.date) as last_session_date,
    SUM(b.total_amount) as total_spent
FROM users u
JOIN bookings b ON u.user_id = b.user_id
JOIN slots s ON b.slot_id = s.slot_id
WHERE b.trainer_id = ? AND b.status IN ('Confirmed', 'Completed')
GROUP BY u.user_id, u.name, u.email, u.phone, u.created_at
ORDER BY MAX(s.date) DESC";

$clients_stmt = $db->prepare($clients_query);
$clients_stmt->execute([$trainer_id]);
$clients = $clients_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent bookings
$recent_bookings_query = "SELECT 
    b.booking_id,
    b.status,
    b.total_amount,
    s.date,
    s.start_time,
    s.end_time,
    u.name as client_name,
    u.email as client_email,
    ic.name as centre_name
FROM bookings b
JOIN slots s ON b.slot_id = s.slot_id
JOIN users u ON b.user_id = u.user_id
JOIN indoor_centres ic ON s.centre_id = ic.centre_id
WHERE b.trainer_id = ?
ORDER BY s.date DESC, s.start_time DESC
LIMIT 10";

$recent_stmt = $db->prepare($recent_bookings_query);
$recent_stmt->execute([$trainer_id]);
$recent_bookings = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

$user_name = getUserName();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Clients - Indoor Hub</title>
    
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
                    <h2><i class="fas fa-users me-2"></i>My Clients</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <h4><?php echo count($clients); ?></h4>
                                <small>Total Clients</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-calendar-check fa-2x mb-2"></i>
                                <h4><?php echo count($recent_bookings); ?></h4>
                                <small>Recent Sessions</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                                <h4>Rs. <?php echo number_format(array_sum(array_column($clients, 'total_spent')), 2); ?></h4>
                                <small>Total Earnings</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <i class="fas fa-chart-line fa-2x mb-2"></i>
                                <h4><?php echo array_sum(array_column($clients, 'total_sessions')); ?></h4>
                                <small>Total Sessions</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Clients List -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Client Directory</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($clients)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No clients yet</h5>
                                        <p class="text-muted">Clients who book training sessions with you will appear here.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Client</th>
                                                    <th>Contact</th>
                                                    <th>Sessions</th>
                                                    <th>Last Session</th>
                                                    <th>Total Spent</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($clients as $client): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <div class="client-avatar me-3" style="width: 40px; height: 40px; background: linear-gradient(45deg, #007bff, #0056b3); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                                    <i class="fas fa-user text-white"></i>
                                                                </div>
                                                                <div>
                                                                    <strong><?php echo htmlspecialchars($client['name']); ?></strong>
                                                                    <br><small class="text-muted">Member since <?php echo formatDate($client['member_since'], 'M Y'); ?></small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div>
                                                                <small><?php echo htmlspecialchars($client['email']); ?></small>
                                                                <?php if ($client['phone']): ?>
                                                                    <br><small class="text-muted"><?php echo htmlspecialchars($client['phone']); ?></small>
                                                                <?php endif; ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-primary"><?php echo $client['total_sessions']; ?> sessions</span>
                                                        </td>
                                                        <td>
                                                            <?php if ($client['last_session_date']): ?>
                                                                <?php echo formatDate($client['last_session_date']); ?>
                                                            <?php else: ?>
                                                                <span class="text-muted">-</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <strong class="text-success">Rs. <?php echo number_format($client['total_spent'], 2); ?></strong>
                                                        </td>
                                                        <td>
                                                            <div class="btn-group" role="group">
                                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                                        onclick="viewClientHistory(<?php echo $client['user_id']; ?>, '<?php echo htmlspecialchars($client['name']); ?>')">
                                                                    <i class="fas fa-history"></i>
                                                                </button>
                                                                <a href="mailto:<?php echo htmlspecialchars($client['email']); ?>" 
                                                                   class="btn btn-sm btn-outline-success">
                                                                    <i class="fas fa-envelope"></i>
                                                                </a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Recent Sessions</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_bookings)): ?>
                                    <p class="text-muted text-center">No recent sessions.</p>
                                <?php else: ?>
                                    <?php foreach ($recent_bookings as $booking): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-3 p-2 border rounded">
                                            <div>
                                                <strong><?php echo htmlspecialchars($booking['client_name']); ?></strong>
                                                <br><small class="text-muted">
                                                    <?php echo formatDate($booking['date']); ?> at 
                                                    <?php echo formatTime($booking['start_time']); ?>
                                                </small>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($booking['centre_name']); ?></small>
                                            </div>
                                            <div class="text-end">
                                                <?php echo getStatusBadge($booking['status']); ?>
                                                <br><small class="text-success">Rs. <?php echo number_format($booking['total_amount'], 2); ?></small>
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

    <!-- Client History Modal -->
    <div class="modal fade" id="clientHistoryModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Client Session History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="clientHistoryContent">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function viewClientHistory(clientId, clientName) {
            const modal = new bootstrap.Modal(document.getElementById('clientHistoryModal'));
            modal.show();
            
            document.querySelector('#clientHistoryModal .modal-title').textContent = 
                `Session History - ${clientName}`;
            
            // Simulate loading client history
            setTimeout(() => {
                document.getElementById('clientHistoryContent').innerHTML = `
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Centre</th>
                                    <th>Status</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>2024-01-15</td>
                                    <td>10:00 AM - 11:00 AM</td>
                                    <td>Main Sports Complex</td>
                                    <td><span class="badge bg-success">Completed</span></td>
                                    <td>Rs. 2,500.00</td>
                                </tr>
                                <tr>
                                    <td>2024-01-10</td>
                                    <td>2:00 PM - 3:00 PM</td>
                                    <td>Fitness Center</td>
                                    <td><span class="badge bg-success">Completed</span></td>
                                    <td>Rs. 2,000.00</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                `;
            }, 500);
        }
    </script>
</body>
</html>
