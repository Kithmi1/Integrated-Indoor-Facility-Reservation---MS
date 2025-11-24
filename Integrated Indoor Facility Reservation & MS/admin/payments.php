<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

requireRole(['Administrator']);

$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status_filter = $_GET['status'] ?? '';
$payment_method_filter = $_GET['payment_method'] ?? '';

// Build query
$where_conditions = ["1=1"];
$params = [];

if ($date_from) {
    $where_conditions[] = "p.transaction_date >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where_conditions[] = "p.transaction_date <= ?";
    $params[] = $date_to;
}

if ($status_filter) {
    $where_conditions[] = "p.status = ?";
    $params[] = $status_filter;
}

if ($payment_method_filter) {
    $where_conditions[] = "p.payment_method = ?";
    $params[] = $payment_method_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// Get payment records with booking and user details
$query = "SELECT 
    p.payment_id,
    p.transaction_id,
    p.payment_method,
    p.amount,
    p.status,
    p.transaction_date,
    b.booking_id,
    u.name as user_name,
    u.email as user_email,
    c.name as centre_name,
    s.date as booking_date,
    s.start_time,
    s.end_time
FROM payments p
INNER JOIN bookings b ON p.booking_id = b.booking_id
INNER JOIN users u ON b.user_id = u.user_id
INNER JOIN slots s ON b.slot_id = s.slot_id
INNER JOIN indoor_centres c ON s.centre_id = c.centre_id
WHERE $where_clause
ORDER BY p.transaction_date DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get summary statistics
$stats_query = "SELECT 
    COUNT(*) as total_payments,
    SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END) as total_revenue,
    SUM(CASE WHEN status = 'Failed' THEN 1 ELSE 0 END) as failed_payments,
    SUM(CASE WHEN status = 'Refunded' THEN amount ELSE 0 END) as total_refunds
FROM payments p
WHERE $where_clause";

$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute($params);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management - Admin Dashboard</title>
    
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
                    <i class="fas fa-users"></i>User Management
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="bookings.php">
                    <i class="fas fa-calendar-check"></i>Bookings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="payments.php">
                    <i class="fas fa-credit-card"></i>Payments
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i>Logout
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">Payment Management</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Payments</li>
                    </ol>
                </nav>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="stats-card bg-gradient-primary text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stats-number"><?php echo number_format($stats['total_payments']); ?></div>
                                <div class="stats-label">Total Payments</div>
                            </div>
                            <div>
                                <i class="fas fa-credit-card fa-3x opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stats-card bg-gradient-success text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stats-number">LKR <?php echo number_format($stats['total_revenue'], 2); ?></div>
                                <div class="stats-label">Total Revenue</div>
                            </div>
                            <div>
                                <i class="fas fa-money-bill-wave fa-3x opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stats-card bg-gradient-danger text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stats-number"><?php echo number_format($stats['failed_payments']); ?></div>
                                <div class="stats-label">Failed Payments</div>
                            </div>
                            <div>
                                <i class="fas fa-exclamation-triangle fa-3x opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stats-card bg-gradient-warning text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stats-number">LKR <?php echo number_format($stats['total_refunds'], 2); ?></div>
                                <div class="stats-label">Total Refunds</div>
                            </div>
                            <div>
                                <i class="fas fa-undo fa-3x opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Filters</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <div class="row">
                            <div class="col-md-3">
                                <label for="date_from" class="form-label">From Date</label>
                                <input type="date" class="form-control" id="date_from" name="date_from" 
                                       value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="date_to" class="form-label">To Date</label>
                                <input type="date" class="form-control" id="date_to" name="date_to" 
                                       value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Statuses</option>
                                    <option value="Paid" <?php echo $status_filter === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                                    <option value="Unpaid" <?php echo $status_filter === 'Unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                                    <option value="Failed" <?php echo $status_filter === 'Failed' ? 'selected' : ''; ?>>Failed</option>
                                    <option value="Refunded" <?php echo $status_filter === 'Refunded' ? 'selected' : ''; ?>>Refunded</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="payment_method" class="form-label">Payment Method</label>
                                <select class="form-select" id="payment_method" name="payment_method">
                                    <option value="">All Methods</option>
                                    <option value="Card" <?php echo $payment_method_filter === 'Card' ? 'selected' : ''; ?>>Card</option>
                                    <option value="Mobile" <?php echo $payment_method_filter === 'Mobile' ? 'selected' : ''; ?>>Mobile</option>
                                    <option value="Cash" <?php echo $payment_method_filter === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                    <option value="Bank Transfer" <?php echo $payment_method_filter === 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                                </select>
                            </div>
                            <div class="col-md-2">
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

            <!-- Payments Table -->
            <div class="table-container">
                <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                    <h5 class="mb-0">Payment Records (<?php echo count($payments); ?> found)</h5>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-primary" onclick="printTable()">
                            <i class="fas fa-print me-2"></i>Print
                        </button>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped" id="paymentsTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Payment ID</th>
                                <th>Transaction ID</th>
                                <th>User</th>
                                <th>Centre</th>
                                <th>Booking Date</th>
                                <th>Time Slot</th>
                                <th>Method</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                                <tr>
                                    <td colspan="11" class="text-center py-4">
                                        <i class="fas fa-credit-card fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No payment records found</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td><span class="badge bg-primary"><?php echo $payment['payment_id']; ?></span></td>
                                        <td><?php echo htmlspecialchars($payment['transaction_id'] ?? 'N/A'); ?></td>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($payment['user_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($payment['user_email']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($payment['centre_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($payment['booking_date'])); ?></td>
                                        <td><?php echo date('g:i A', strtotime($payment['start_time'])) . ' - ' . date('g:i A', strtotime($payment['end_time'])); ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $payment['payment_method']; ?></span>
                                        </td>
                                        <td>
                                            <strong>LKR <?php echo number_format($payment['amount'], 2); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $payment['status'] === 'Paid' ? 'success' : 
                                                    ($payment['status'] === 'Failed' ? 'danger' : 
                                                    ($payment['status'] === 'Refunded' ? 'warning' : 'secondary')); 
                                            ?>">
                                                <?php echo $payment['status']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y H:i', strtotime($payment['transaction_date'])); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#paymentDetailsModal"
                                                        onclick="showPaymentDetails(<?php echo htmlspecialchars(json_encode($payment)); ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($payment['status'] === 'Paid'): ?>
                                                    <button class="btn btn-sm btn-outline-warning" 
                                                            onclick="refundPayment(<?php echo $payment['payment_id']; ?>)">
                                                        <i class="fas fa-undo"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Payment Details Modal -->
    <div class="modal fade" id="paymentDetailsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Payment Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="paymentDetailsContent">
                    <!-- Payment details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showPaymentDetails(payment) {
            const content = `
                <div class="row">
                    <div class="col-md-6">
                        <strong>Payment ID:</strong><br>
                        <span class="badge bg-primary">${payment.payment_id}</span>
                    </div>
                    <div class="col-md-6">
                        <strong>Transaction ID:</strong><br>
                        ${payment.transaction_id || 'N/A'}
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <strong>User:</strong><br>
                        ${payment.user_name}<br>
                        <small class="text-muted">${payment.user_email}</small>
                    </div>
                    <div class="col-md-6">
                        <strong>Centre:</strong><br>
                        ${payment.centre_name}
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <strong>Booking Date:</strong><br>
                        ${new Date(payment.booking_date).toLocaleDateString()}
                    </div>
                    <div class="col-md-6">
                        <strong>Time Slot:</strong><br>
                        ${new Date('1970-01-01T' + payment.start_time).toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true})} - 
                        ${new Date('1970-01-01T' + payment.end_time).toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true})}
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-4">
                        <strong>Payment Method:</strong><br>
                        <span class="badge bg-info">${payment.payment_method}</span>
                    </div>
                    <div class="col-md-4">
                        <strong>Amount:</strong><br>
                        <strong>LKR ${parseFloat(payment.amount).toLocaleString('en-US', {minimumFractionDigits: 2})}</strong>
                    </div>
                    <div class="col-md-4">
                        <strong>Status:</strong><br>
                        <span class="badge bg-${payment.status === 'Paid' ? 'success' : (payment.status === 'Failed' ? 'danger' : (payment.status === 'Refunded' ? 'warning' : 'secondary'))}">${payment.status}</span>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-12">
                        <strong>Transaction Date:</strong><br>
                        ${new Date(payment.transaction_date).toLocaleString()}
                    </div>
                </div>
            `;
            
            document.getElementById('paymentDetailsContent').innerHTML = content;
        }

        function refundPayment(paymentId) {
            if (confirm('Are you sure you want to refund this payment?')) {
                // Implement refund logic here
                alert('Refund functionality would be implemented here');
            }
        }

        function printTable() {
            const table = document.getElementById('paymentsTable');
            const content = table.outerHTML;
            const printWindow = window.open('', '', 'height=600,width=800');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Payment Records</title>
                        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
                    </head>
                    <body>
                        <div class="container mt-4">
                            <h2>Payment Records</h2>
                            <p>Generated on: ${new Date().toLocaleString()}</p>
                            ${content}
                        </div>
                        <script>window.print();</script>
                    </body>
                </html>
            `);
        }
    </script>
</body>
</html>
