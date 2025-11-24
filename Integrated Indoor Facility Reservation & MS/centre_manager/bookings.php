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

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';

// Build query with filters
$where_conditions = ["s.centre_id = :centre_id"];
$params = [':centre_id' => $centre_id];

if ($status_filter) {
    $where_conditions[] = "b.status = :status_filter";
    $params[':status_filter'] = $status_filter;
}

if ($date_filter) {
    $where_conditions[] = "s.date = :date_filter";
    $params[':date_filter'] = $date_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// Get bookings for this centre
$bookings_query = "SELECT b.*, u.name as user_name, u.email as user_email, s.date, s.start_time, s.end_time,
                          t.trainer_id, tu.name as trainer_name
                  FROM bookings b
                  JOIN users u ON b.user_id = u.user_id
                  JOIN slots s ON b.slot_id = s.slot_id
                  LEFT JOIN trainers t ON b.trainer_id = t.trainer_id
                  LEFT JOIN users tu ON t.trainer_id = tu.user_id
                  WHERE $where_clause
                  ORDER BY s.date DESC, s.start_time DESC";

$stmt = $db->prepare($bookings_query);
foreach ($params as $param => $value) {
    $stmt->bindValue($param, $value);
}
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $booking_id = $_POST['booking_id'];
    $new_status = $_POST['status'];
    
    $update_query = "UPDATE bookings SET status = :status WHERE booking_id = :booking_id AND slot_id IN (SELECT slot_id FROM slots WHERE centre_id = :centre_id)";
    $stmt = $db->prepare($update_query);
    $stmt->bindParam(':status', $new_status);
    $stmt->bindParam(':booking_id', $booking_id);
    $stmt->bindParam(':centre_id', $centre_id);
    
    if ($stmt->execute()) {
        header("Location: bookings.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Indoor Hub</title>
    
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
                        <h2><i class="fas fa-calendar-check me-2"></i>Manage Bookings</h2>
                        <p class="text-muted mb-0">Centre: <strong><?php echo htmlspecialchars($my_centre['name']); ?></strong></p>
                    </div>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filters</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-4">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">All Status</option>
                                        <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="Confirmed" <?php echo $status_filter == 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="Cancelled" <?php echo $status_filter == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        <option value="Completed" <?php echo $status_filter == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="date" class="form-label">Date</label>
                                    <input type="date" class="form-control" id="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                                </div>
                                <div class="col-md-4">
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

                <!-- Bookings List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Bookings (<?php echo count($bookings); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($bookings)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Bookings Found</h5>
                                <p class="text-muted">No bookings match your current filter criteria.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Booking ID</th>
                                            <th>Customer</th>
                                            <th>Date & Time</th>
                                            <th>Trainer</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td>
                                                <strong>#<?php echo $booking['booking_id']; ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($booking['booking_datetime'])); ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($booking['user_name']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($booking['user_email']); ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo date('M j, Y', strtotime($booking['date'])); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo date('g:i A', strtotime($booking['start_time'])); ?> - 
                                                    <?php echo date('g:i A', strtotime($booking['end_time'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if ($booking['trainer_name']): ?>
                                                    <span class="badge bg-info"><?php echo htmlspecialchars($booking['trainer_name']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">No trainer</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong>Rs. <?php echo number_format($booking['total_amount'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <?php
                                                $status_class = '';
                                                switch ($booking['status']) {
                                                    case 'Confirmed':
                                                        $status_class = 'bg-success';
                                                        break;
                                                    case 'Pending':
                                                        $status_class = 'bg-warning';
                                                        break;
                                                    case 'Cancelled':
                                                        $status_class = 'bg-danger';
                                                        break;
                                                    case 'Completed':
                                                        $status_class = 'bg-info';
                                                        break;
                                                }
                                                ?>
                                                <span class="badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($booking['status']); ?></span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#statusModal<?php echo $booking['booking_id']; ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $booking['booking_id']; ?>">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>

                                                <!-- Status Update Modal -->
                                                <div class="modal fade" id="statusModal<?php echo $booking['booking_id']; ?>" tabindex="-1">
                                                    <div class="modal-dialog modal-sm">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Update Status</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form action="" method="POST">
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                                                    <div class="mb-3">
                                                                        <label for="status" class="form-label">New Status</label>
                                                                        <select class="form-select" name="status" required>
                                                                            <option value="Pending" <?php echo $booking['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                                            <option value="Confirmed" <?php echo $booking['status'] == 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                                            <option value="Cancelled" <?php echo $booking['status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                                            <option value="Completed" <?php echo $booking['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <button type="submit" name="update_status" class="btn btn-primary">Update</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Detail Modal -->
                                                <div class="modal fade" id="detailModal<?php echo $booking['booking_id']; ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Booking Details</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <strong>Booking ID:</strong> #<?php echo $booking['booking_id']; ?>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <strong>Status:</strong> <?php echo $booking['status']; ?>
                                                                    </div>
                                                                </div>
                                                                <hr>
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <strong>Customer:</strong> <?php echo htmlspecialchars($booking['user_name']); ?>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <strong>Email:</strong> <?php echo htmlspecialchars($booking['user_email']); ?>
                                                                    </div>
                                                                </div>
                                                                <hr>
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <strong>Date:</strong> <?php echo date('M j, Y', strtotime($booking['date'])); ?>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <strong>Time:</strong> <?php echo date('g:i A', strtotime($booking['start_time'])); ?> - <?php echo date('g:i A', strtotime($booking['end_time'])); ?>
                                                                    </div>
                                                                </div>
                                                                <hr>
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <strong>Total Amount:</strong> Rs. <?php echo number_format($booking['total_amount'], 2); ?>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <strong>Booking Type:</strong> <?php echo $booking['type']; ?>
                                                                    </div>
                                                                </div>
                                                                <?php if ($booking['special_requests']): ?>
                                                                <hr>
                                                                <strong>Special Requests:</strong>
                                                                <p><?php echo htmlspecialchars($booking['special_requests']); ?></p>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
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
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
