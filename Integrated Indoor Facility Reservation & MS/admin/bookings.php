<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

requireRole(['Administrator']);

$database = new Database();
$db = $database->getConnection();

// Handle booking actions
$message = '';
$message_type = '';

if ($_POST) {
    if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
        $booking_id = (int)$_POST['booking_id'];
        $new_status = $_POST['new_status'];
        
        $query = "UPDATE bookings SET status = :status WHERE booking_id = :booking_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':status', $new_status);
        $stmt->bindParam(':booking_id', $booking_id);
        
        if ($stmt->execute()) {
            $message = "Booking status updated successfully!";
            $message_type = 'success';
        } else {
            $message = "Error updating booking status.";
            $message_type = 'danger';
        }
    }
}

// Get filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$centre_filter = isset($_GET['centre']) ? $_GET['centre'] : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

// Get all bookings with user, centre, and slot details
$query = "SELECT b.*, u.name as user_name, u.email as user_email, 
                 ic.name as centre_name, s.date as booking_date, 
                 s.start_time, s.end_time
          FROM bookings b
          INNER JOIN users u ON b.user_id = u.user_id
          INNER JOIN slots s ON b.slot_id = s.slot_id
          INNER JOIN indoor_centres ic ON s.centre_id = ic.centre_id
          WHERE 1=1";

$params = [];

if (!empty($status_filter)) {
    $query .= " AND b.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($centre_filter)) {
    $query .= " AND ic.centre_id = :centre_id";
    $params[':centre_id'] = $centre_filter;
}

if (!empty($date_filter)) {
    $query .= " AND s.date = :date";
    $params[':date'] = $date_filter;
}

$query .= " ORDER BY b.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get centres for filter dropdown
$centres_query = "SELECT centre_id, name FROM indoor_centres ORDER BY name";
$centres_stmt = $db->prepare($centres_query);
$centres_stmt->execute();
$centres = $centres_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get booking statistics
$stats_query = "SELECT 
    COUNT(*) as total_bookings,
    SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed_bookings,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_bookings,
    SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled_bookings,
    SUM(total_amount) as total_revenue
    FROM bookings";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings Management - Indoor Hub Admin</title>
    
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
                <a class="nav-link active" href="bookings.php">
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
                        <h2><i class="fas fa-calendar-check me-2"></i>Bookings Management</h2>
                        <a href="../index.php" class="btn btn-outline-primary">
                            <i class="fas fa-home me-2"></i>Back to Site
                        </a>
                    </div>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['total_bookings']; ?></h4>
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
                                            <h4><?php echo $stats['confirmed_bookings']; ?></h4>
                                            <p class="mb-0">Confirmed</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-check-circle fa-2x"></i>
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
                                            <h4><?php echo $stats['pending_bookings']; ?></h4>
                                            <p class="mb-0">Pending</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-clock fa-2x"></i>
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
                                            <h4>Rs. <?php echo number_format($stats['total_revenue'], 0); ?></h4>
                                            <p class="mb-0">Total Revenue</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-rupee-sign fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label for="status" class="form-label">Filter by Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">All Status</option>
                                        <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="Confirmed" <?php echo $status_filter === 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="Cancelled" <?php echo $status_filter === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        <option value="Completed" <?php echo $status_filter === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="centre" class="form-label">Filter by Centre</label>
                                    <select class="form-select" id="centre" name="centre">
                                        <option value="">All Centres</option>
                                        <?php foreach ($centres as $centre): ?>
                                            <option value="<?php echo $centre['centre_id']; ?>" 
                                                    <?php echo $centre_filter == $centre['centre_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($centre['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="date" class="form-label">Filter by Date</label>
                                    <input type="date" class="form-control" id="date" name="date" 
                                           value="<?php echo htmlspecialchars($date_filter); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search"></i> Filter
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Bookings Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-table me-2"></i>All Bookings</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>User</th>
                                            <th>Centre</th>
                                            <th>Date & Time</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Booked On</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($bookings as $booking): ?>
                                            <tr>
                                                <td>#<?php echo $booking['booking_id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($booking['user_name']); ?></strong>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($booking['user_email']); ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($booking['centre_name']); ?></td>
                                                <td>
                                                    <strong><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></strong>
                                                    <br><?php echo date('g:i A', strtotime($booking['start_time'])) . ' - ' . date('g:i A', strtotime($booking['end_time'])); ?>
                                                </td>
                                                <td>Rs. <?php echo number_format($booking['total_amount'], 2); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $booking['status'] === 'Confirmed' ? 'success' : 
                                                            ($booking['status'] === 'Pending' ? 'warning' : 
                                                            ($booking['status'] === 'Cancelled' ? 'danger' : 'info')); 
                                                    ?>">
                                                        <?php echo $booking['status']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M j, Y g:i A', strtotime($booking['created_at'])); ?></td>
                                                <td>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" 
                                                                data-bs-toggle="dropdown">
                                                            Actions
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <?php if ($booking['status'] === 'Pending'): ?>
                                                                <li>
                                                                    <form method="POST" class="d-inline">
                                                                        <input type="hidden" name="action" value="update_status">
                                                                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                                                        <input type="hidden" name="new_status" value="Confirmed">
                                                                        <button type="submit" class="dropdown-item text-success">
                                                                            <i class="fas fa-check me-2"></i>Confirm
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                                <li>
                                                                    <form method="POST" class="d-inline">
                                                                        <input type="hidden" name="action" value="update_status">
                                                                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                                                        <input type="hidden" name="new_status" value="Cancelled">
                                                                        <button type="submit" class="dropdown-item text-danger" 
                                                                                onclick="return confirm('Are you sure you want to cancel this booking?')">
                                                                            <i class="fas fa-times me-2"></i>Cancel
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                            <?php endif; ?>
                                                            
                                                            <?php if ($booking['status'] === 'Confirmed'): ?>
                                                                <li>
                                                                    <form method="POST" class="d-inline">
                                                                        <input type="hidden" name="action" value="update_status">
                                                                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                                                        <input type="hidden" name="new_status" value="Completed">
                                                                        <button type="submit" class="dropdown-item text-info">
                                                                            <i class="fas fa-flag-checkered me-2"></i>Mark Complete
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                            <?php endif; ?>
                                                            
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <a class="dropdown-item" href="#" onclick="showBookingDetails(<?php echo htmlspecialchars(json_encode($booking)); ?>)">
                                                                    <i class="fas fa-eye me-2"></i>View Details
                                                                </a>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        
                                        <?php if (empty($bookings)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center">No bookings found.</td>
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

    <!-- Booking Details Modal -->
    <div class="modal fade" id="bookingDetailsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Booking Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="bookingDetailsContent">
                    <!-- Content will be populated by JavaScript -->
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
        function showBookingDetails(booking) {
            const content = `
                <table class="table table-borderless">
                    <tr><td><strong>Booking ID:</strong></td><td>#${booking.booking_id}</td></tr>
                    <tr><td><strong>User:</strong></td><td>${booking.user_name} (${booking.user_email})</td></tr>
                    <tr><td><strong>Centre:</strong></td><td>${booking.centre_name}</td></tr>
                    <tr><td><strong>Date:</strong></td><td>${new Date(booking.booking_date).toLocaleDateString()}</td></tr>
                    <tr><td><strong>Time:</strong></td><td>${booking.start_time} - ${booking.end_time}</td></tr>
                    <tr><td><strong>Type:</strong></td><td>${booking.type}</td></tr>
                    <tr><td><strong>Amount:</strong></td><td>Rs. ${parseFloat(booking.total_amount).toLocaleString()}</td></tr>
                    <tr><td><strong>Status:</strong></td><td><span class="badge bg-${booking.status === 'Confirmed' ? 'success' : booking.status === 'Pending' ? 'warning' : booking.status === 'Cancelled' ? 'danger' : 'info'}">${booking.status}</span></td></tr>
                    <tr><td><strong>Booked On:</strong></td><td>${new Date(booking.created_at).toLocaleString()}</td></tr>
                    ${booking.special_requests ? `<tr><td><strong>Special Requests:</strong></td><td>${booking.special_requests}</td></tr>` : ''}
                </table>
            `;
            
            document.getElementById('bookingDetailsContent').innerHTML = content;
            const modal = new bootstrap.Modal(document.getElementById('bookingDetailsModal'));
            modal.show();
        }
    </script>
</body>
</html>
