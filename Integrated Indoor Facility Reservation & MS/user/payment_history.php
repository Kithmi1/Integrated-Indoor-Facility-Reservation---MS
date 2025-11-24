<?php
// Start session first to avoid cookie errors
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

// Require user role
if (!isLoggedIn() || getUserRole() !== 'RegisteredUser') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$user_id = getUserId();

// Get filter parameters
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build query
$where_conditions = ["b.user_id = ?"];
$params = [$user_id];

if ($date_from) {
    $where_conditions[] = "s.date >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where_conditions[] = "s.date <= ?";
    $params[] = $date_to;
}

if ($status_filter) {
    $where_conditions[] = "p.status = ?";
    $params[] = $status_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// Get payment history with booking details
$query = "SELECT 
    b.booking_id,
    s.date as booking_date,
    s.start_time,
    s.end_time,
    b.total_amount,
    b.status as booking_status,
    p.status as payment_status,
    p.transaction_date as payment_date,
    p.payment_method,
    b.created_at,
    ic.name as centre_name,
    ic.location
FROM bookings b
JOIN slots s ON b.slot_id = s.slot_id
JOIN indoor_centres ic ON s.centre_id = ic.centre_id
LEFT JOIN payments p ON b.booking_id = p.booking_id
WHERE $where_clause
ORDER BY b.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_spent = 0;
$paid_count = 0;
$pending_count = 0;

foreach ($payments as $payment) {
    if ($payment['payment_status'] === 'Paid') {
        $total_spent += $payment['total_amount'];
        $paid_count++;
    } elseif ($payment['payment_status'] === 'Unpaid') {
        $pending_count++;
    }
}

$alert = getAlert();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment History - Indoor Hub</title>
    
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
                <i class="fas fa-user me-2"></i>User Panel
            </h4>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="browse_centres.php">
                    <i class="fas fa-search"></i>Browse Centres
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="my_bookings.php">
                    <i class="fas fa-calendar-check"></i>My Bookings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="trainers.php">
                    <i class="fas fa-dumbbell"></i>Find Trainers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="payment_history.php">
                    <i class="fas fa-credit-card"></i>Payment History
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="feedback.php">
                    <i class="fas fa-star"></i>My Reviews
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="profile.php">
                    <i class="fas fa-user-edit"></i>Profile Settings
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
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-credit-card me-2"></i>Payment History</h2>
                <a href="dashboard.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>

            <!-- Alert Messages -->
            <?php if ($alert): ?>
                <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo $alert['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                            <h4>$<?php echo number_format($total_spent, 2); ?></h4>
                            <small>Total Spent</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-check-circle fa-2x mb-2"></i>
                            <h4><?php echo $paid_count; ?></h4>
                            <small>Paid Bookings</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-clock fa-2x mb-2"></i>
                            <h4><?php echo $pending_count; ?></h4>
                            <small>Unpaid Bookings</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <i class="fas fa-list fa-2x mb-2"></i>
                            <h4><?php echo count($payments); ?></h4>
                            <small>Total Transactions</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="date_from" class="form-label">Date From</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" 
                                   value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="date_to" class="form-label">Date To</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" 
                                   value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">Payment Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Status</option>
                                <option value="Paid" <?php echo $status_filter === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="Unpaid" <?php echo $status_filter === 'Unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                                <option value="Failed" <?php echo $status_filter === 'Failed' ? 'selected' : ''; ?>>Failed</option>
                                <option value="Refunded" <?php echo $status_filter === 'Refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-filter me-1"></i>Filter
                            </button>
                            <a href="payment_history.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i>Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Payment History Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Payment Transactions</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($payments)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-credit-card fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No payment history found</h5>
                            <p class="text-muted">Your payment transactions will appear here once you make bookings.</p>
                            <a href="browse_centres.php" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>Browse Centres
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped" id="paymentsTable">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Centre</th>
                                        <th>Date & Time</th>
                                        <th>Amount</th>
                                        <th>Payment Status</th>
                                        <th>Payment Method</th>
                                        <th>Payment Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $payment): ?>
                                        <tr>
                                            <td>
                                                <strong>#<?php echo $payment['booking_id']; ?></strong>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($payment['centre_name']); ?></strong>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($payment['location']); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <?php echo formatDate($payment['booking_date']); ?>
                                                    <br><small class="text-muted">
                                                        <?php echo formatTime($payment['start_time']); ?> - 
                                                        <?php echo formatTime($payment['end_time']); ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <strong class="text-success">$<?php echo number_format($payment['total_amount'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo getPaymentStatusBadge($payment['payment_status']); ?>
                                            </td>
                                            <td>
                                                <?php if ($payment['payment_method']): ?>
                                                    <span class="badge bg-secondary">
                                                        <i class="fas fa-credit-card me-1"></i>
                                                        <?php echo ucfirst($payment['payment_method']); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($payment['payment_date']): ?>
                                                    <?php echo formatDateTime($payment['payment_date']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                                            onclick="viewReceipt(<?php echo $payment['booking_id']; ?>)">
                                                        <i class="fas fa-receipt"></i>
                                                    </button>
                                                    <?php if ($payment['payment_status'] === 'Unpaid'): ?>
                                                        <a href="../payment.php?booking_id=<?php echo $payment['booking_id']; ?>" 
                                                           class="btn btn-sm btn-success">
                                                            <i class="fas fa-credit-card"></i>
                                                        </a>
                                                    <?php endif; ?>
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

    <!-- Receipt Modal -->
    <div class="modal fade" id="receiptModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Payment Receipt</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="receiptContent">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="printReceipt()">
                        <i class="fas fa-print me-1"></i>Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function viewReceipt(bookingId) {
            const modal = new bootstrap.Modal(document.getElementById('receiptModal'));
            modal.show();
            
            // Simulate loading receipt data
            document.getElementById('receiptContent').innerHTML = `
                <div class="text-center mb-3">
                    <h4>Indoor Hub</h4>
                    <p class="text-muted">Payment Receipt</p>
                </div>
                <hr>
                <div class="row">
                    <div class="col-6"><strong>Booking ID:</strong></div>
                    <div class="col-6">#${bookingId}</div>
                </div>
                <div class="row">
                    <div class="col-6"><strong>Date:</strong></div>
                    <div class="col-6">${new Date().toLocaleDateString()}</div>
                </div>
                <div class="row">
                    <div class="col-6"><strong>Status:</strong></div>
                    <div class="col-6"><span class="badge bg-success">Paid</span></div>
                </div>
                <hr>
                <div class="text-center">
                    <p class="text-muted">Thank you for your payment!</p>
                </div>
            `;
        }
        
        function printReceipt() {
            const content = document.getElementById('receiptContent').innerHTML;
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Payment Receipt</title>
                        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
                    </head>
                    <body>
                        <div class="container mt-4">${content}</div>
                        <script>window.print();</script>
                    </body>
                </html>
            `);
        }
    </script>
</body>
</html>
