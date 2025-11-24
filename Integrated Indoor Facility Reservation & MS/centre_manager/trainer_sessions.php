<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole(['CentreManager']);

$user_id = getUserId();
$database = new Database();
$db = $database->getConnection();

// Get centre manager's centre
$centre_query = "SELECT * FROM indoor_centres WHERE manager_id = :manager_id";
$centre_stmt = $db->prepare($centre_query);
$centre_stmt->bindParam(':manager_id', $user_id);
$centre_stmt->execute();
$my_centre = $centre_stmt->fetch(PDO::FETCH_ASSOC);

if (!$my_centre) {
    header('Location: dashboard.php');
    exit();
}

$centre_id = $my_centre['centre_id'];

// Create trainer_sessions table if it doesn't exist
try {
    $create_sessions = "CREATE TABLE IF NOT EXISTS trainer_sessions (
        session_id INT PRIMARY KEY AUTO_INCREMENT,
        trainer_id INT NOT NULL,
        centre_id INT NOT NULL,
        booking_id INT,
        session_date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        session_type ENUM('Training', 'Coaching', 'Refereeing', 'Fitness') NOT NULL,
        participants INT DEFAULT 1,
        session_notes TEXT,
        earnings DECIMAL(10,2),
        status ENUM('Scheduled', 'Completed', 'Cancelled') DEFAULT 'Scheduled',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (trainer_id) REFERENCES trainers(trainer_id) ON DELETE CASCADE,
        FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE CASCADE,
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE SET NULL
    )";
    $db->exec($create_sessions);
} catch (PDOException $e) {
    // Table might already exist
}

// Get filter parameters
$date_filter = $_GET['date'] ?? '';
$trainer_filter = $_GET['trainer'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build query with filters
$where_conditions = ["ts.centre_id = :centre_id"];
$params = [':centre_id' => $centre_id];

if ($date_filter) {
    $where_conditions[] = "ts.session_date = :date_filter";
    $params[':date_filter'] = $date_filter;
}

if ($trainer_filter) {
    $where_conditions[] = "ts.trainer_id = :trainer_filter";
    $params[':trainer_filter'] = $trainer_filter;
}

if ($status_filter) {
    $where_conditions[] = "ts.status = :status_filter";
    $params[':status_filter'] = $status_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// Get trainer sessions
$sessions_query = "SELECT ts.*, u.name as trainer_name, t.specialization, t.hourly_rate
                  FROM trainer_sessions ts
                  JOIN trainers t ON ts.trainer_id = t.trainer_id
                  JOIN users u ON t.trainer_id = u.user_id
                  WHERE $where_clause
                  ORDER BY ts.session_date DESC, ts.start_time DESC";

$stmt = $db->prepare($sessions_query);
foreach ($params as $param => $value) {
    $stmt->bindValue($param, $value);
}
$stmt->execute();
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all trainers for filter dropdown
$trainers_query = "SELECT t.trainer_id, u.name as trainer_name 
                  FROM trainers t 
                  JOIN users u ON t.trainer_id = u.user_id 
                  WHERE t.centre_id = :centre_id";
$stmt = $db->prepare($trainers_query);
$stmt->bindParam(':centre_id', $centre_id);
$stmt->execute();
$trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary statistics
$stats_query = "SELECT 
                  COUNT(*) as total_sessions,
                  COUNT(CASE WHEN status = 'Completed' THEN 1 END) as completed_sessions,
                  COUNT(CASE WHEN status = 'Scheduled' THEN 1 END) as scheduled_sessions,
                  COALESCE(SUM(CASE WHEN status = 'Completed' THEN earnings END), 0) as total_earnings
                FROM trainer_sessions 
                WHERE centre_id = :centre_id";
$stmt = $db->prepare($stats_query);
$stmt->bindParam(':centre_id', $centre_id);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainer Session Reports - Indoor Hub</title>
    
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
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-dashboard me-1"></i>Dashboard
                </a>
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user me-1"></i><?php echo htmlspecialchars(getUserName()); ?>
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
                        <h2><i class="fas fa-clipboard-list me-2"></i>Trainer Session Reports</h2>
                        <p class="text-muted mb-0">Centre: <strong><?php echo htmlspecialchars($my_centre['name']); ?></strong></p>
                    </div>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <!-- Summary Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $stats['total_sessions']; ?></h3>
                                <p class="mb-0">Total Sessions</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $stats['completed_sessions']; ?></h3>
                                <p class="mb-0">Completed</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $stats['scheduled_sessions']; ?></h3>
                                <p class="mb-0">Scheduled</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h3>Rs. <?php echo number_format($stats['total_earnings']); ?></h3>
                                <p class="mb-0">Total Earnings</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filters</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-3">
                                    <label for="date" class="form-label">Date</label>
                                    <input type="date" class="form-control" id="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="trainer" class="form-label">Trainer</label>
                                    <select class="form-select" id="trainer" name="trainer">
                                        <option value="">All Trainers</option>
                                        <?php foreach ($trainers as $trainer): ?>
                                        <option value="<?php echo $trainer['trainer_id']; ?>" <?php echo $trainer_filter == $trainer['trainer_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($trainer['trainer_name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">All Status</option>
                                        <option value="Scheduled" <?php echo $status_filter == 'Scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                        <option value="Completed" <?php echo $status_filter == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="Cancelled" <?php echo $status_filter == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search me-2"></i>Filter
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Sessions Table -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Training Sessions</h5>
                        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addSessionModal">
                            <i class="fas fa-plus me-2"></i>Add Session
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($sessions)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Training Sessions Found</h5>
                                <p class="text-muted">Training session records will appear here once trainers start conducting sessions.</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSessionModal">
                                    <i class="fas fa-plus me-2"></i>Add First Session
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Date & Time</th>
                                            <th>Trainer</th>
                                            <th>Session Type</th>
                                            <th>Participants</th>
                                            <th>Earnings</th>
                                            <th>Status</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($sessions as $session): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo date('M j, Y', strtotime($session['session_date'])); ?></strong><br>
                                                <small class="text-muted">
                                                    <?php echo date('g:i A', strtotime($session['start_time'])); ?> - 
                                                    <?php echo date('g:i A', strtotime($session['end_time'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($session['trainer_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($session['specialization']); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo htmlspecialchars($session['session_type']); ?></span>
                                            </td>
                                            <td><?php echo $session['participants']; ?></td>
                                            <td>
                                                <?php if ($session['earnings']): ?>
                                                    <strong>Rs. <?php echo number_format($session['earnings']); ?></strong>
                                                <?php else: ?>
                                                    <em class="text-muted">Not set</em>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $status_class = '';
                                                switch ($session['status']) {
                                                    case 'Completed':
                                                        $status_class = 'bg-success';
                                                        break;
                                                    case 'Scheduled':
                                                        $status_class = 'bg-warning';
                                                        break;
                                                    case 'Cancelled':
                                                        $status_class = 'bg-danger';
                                                        break;
                                                }
                                                ?>
                                                <span class="badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($session['status']); ?></span>
                                            </td>
                                            <td>
                                                <?php if ($session['session_notes']): ?>
                                                    <small><?php echo htmlspecialchars(substr($session['session_notes'], 0, 50)); ?><?php echo strlen($session['session_notes']) > 50 ? '...' : ''; ?></small>
                                                <?php else: ?>
                                                    <em class="text-muted">No notes</em>
                                                <?php endif; ?>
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
        </div>
    </div>

    <!-- Add Session Modal -->
    <div class="modal fade" id="addSessionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Training Session</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="add_session.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="trainer_id" class="form-label">Trainer</label>
                            <select class="form-select" id="trainer_id" name="trainer_id" required>
                                <option value="">Select Trainer</option>
                                <?php foreach ($trainers as $trainer): ?>
                                <option value="<?php echo $trainer['trainer_id']; ?>">
                                    <?php echo htmlspecialchars($trainer['trainer_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label for="session_date" class="form-label">Date</label>
                                <input type="date" class="form-control" id="session_date" name="session_date" required>
                            </div>
                            <div class="col-md-6">
                                <label for="session_type" class="form-label">Session Type</label>
                                <select class="form-select" id="session_type" name="session_type" required>
                                    <option value="Training">Training</option>
                                    <option value="Coaching">Coaching</option>
                                    <option value="Refereeing">Refereeing</option>
                                    <option value="Fitness">Fitness</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label for="start_time" class="form-label">Start Time</label>
                                <input type="time" class="form-control" id="start_time" name="start_time" required>
                            </div>
                            <div class="col-md-6">
                                <label for="end_time" class="form-label">End Time</label>
                                <input type="time" class="form-control" id="end_time" name="end_time" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label for="participants" class="form-label">Participants</label>
                                <input type="number" class="form-control" id="participants" name="participants" min="1" value="1" required>
                            </div>
                            <div class="col-md-6">
                                <label for="earnings" class="form-label">Earnings (Rs.)</label>
                                <input type="number" class="form-control" id="earnings" name="earnings" step="0.01" min="0">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="session_notes" class="form-label">Session Notes</label>
                            <textarea class="form-control" id="session_notes" name="session_notes" rows="3" placeholder="Optional notes about the session..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Session</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
