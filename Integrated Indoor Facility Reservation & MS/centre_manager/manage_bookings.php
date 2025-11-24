<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole(['CentreManager']);

$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';
$centre_filter = $_GET['centre'] ?? '';

// Build query conditions
$where_conditions = ["1=1"];
$params = [];

if ($status_filter) {
    $where_conditions[] = "b.status = ?";
    $params[] = $status_filter;
}

if ($date_filter) {
    $where_conditions[] = "s.date = ?";
    $params[] = $date_filter;
}

if ($centre_filter) {
    $where_conditions[] = "ic.centre_id = ?";
    $params[] = $centre_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// Get bookings with details
$query = "SELECT 
    b.booking_id,
    b.status,
    b.total_amount,
    b.created_at,
    s.date,
    s.start_time,
    s.end_time,
    ic.name as centre_name,
    ic.location,
    u.name as user_name,
    u.email as user_email,
    u.phone as user_phone,
    p.status as payment_status
FROM bookings b
JOIN slots s ON b.slot_id = s.slot_id
JOIN indoor_centres ic ON s.centre_id = ic.centre_id
JOIN users u ON b.user_id = u.user_id
LEFT JOIN payments p ON b.booking_id = p.booking_id
WHERE $where_clause
ORDER BY s.date DESC, s.start_time DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get centres for filter
$centres_query = "SELECT centre_id, name FROM indoor_centres ORDER BY name";
$centres_stmt = $db->prepare($centres_query);
$centres_stmt->execute();
$centres = $centres_stmt->fetchAll(PDO::FETCH_ASSOC);

$user_name = getUserName();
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
                    <h2><i class="fas fa-calendar me-2"></i>Manage Bookings</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Confirmed" <?php echo $status_filter === 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="Cancelled" <?php echo $status_filter === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    <option value="Completed" <?php echo $status_filter === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="date" class="form-label">Date</label>
                                <input type="date" class="form-control" id="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="centre" class="form-label">Centre</label>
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
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                                <a href="manage_bookings.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Bookings Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Bookings (<?php echo count($bookings); ?> found)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($bookings)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-calendar fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No bookings found</h5>
                                <p class="text-muted">No bookings match your current filters.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Booking ID</th>
                                            <th>Customer</th>
                                            <th>Centre</th>
                                            <th>Date & Time</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Payment</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($bookings as $booking): ?>
                                            <tr>
                                                <td><strong>#<?php echo $booking['booking_id']; ?></strong></td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($booking['user_name']); ?></strong>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($booking['user_email']); ?></small>
                                                        <?php if ($booking['user_phone']): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($booking['user_phone']); ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($booking['centre_name']); ?></strong>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($booking['location']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <?php echo formatDate($booking['date']); ?>
                                                        <br><small class="text-muted">
                                                            <?php echo formatTime($booking['start_time']); ?> - 
                                                            <?php echo formatTime($booking['end_time']); ?>
                                                        </small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <strong class="text-success">Rs. <?php echo number_format($booking['total_amount'], 2); ?></strong>
                                                </td>
                                                <td>
                                                    <?php echo getStatusBadge($booking['status']); ?>
                                                </td>
                                                <td>
                                                    <?php if ($booking['payment_status']): ?>
                                                        <?php echo getPaymentStatusBadge($booking['payment_status']); ?>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">No Payment</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <?php if ($booking['status'] === 'Pending'): ?>
                                                            <button type="button" class="btn btn-sm btn-success" 
                                                                    onclick="updateBookingStatus(<?php echo $booking['booking_id']; ?>, 'Confirmed')">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-danger" 
                                                                    onclick="updateBookingStatus(<?php echo $booking['booking_id']; ?>, 'Cancelled')">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        <?php elseif ($booking['status'] === 'Confirmed'): ?>
                                                            <button type="button" class="btn btn-sm btn-info" 
                                                                    onclick="updateBookingStatus(<?php echo $booking['booking_id']; ?>, 'Completed')">
                                                                <i class="fas fa-flag-checkered"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                                onclick="viewBookingDetails(<?php echo $booking['booking_id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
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
    
    <script>
        function updateBookingStatus(bookingId, status) {
            if (confirm(`Are you sure you want to mark this booking as ${status}?`)) {
                // In a real application, you would send an AJAX request to update the status
                fetch('update_booking_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        booking_id: bookingId,
                        status: status
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error updating booking status');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error updating booking status');
                });
            }
        }
        
        function viewBookingDetails(bookingId) {
            // In a real application, you would open a modal or navigate to a details page
            alert(`View details for booking #${bookingId}`);
        }
    </script>
</body>
</html>
