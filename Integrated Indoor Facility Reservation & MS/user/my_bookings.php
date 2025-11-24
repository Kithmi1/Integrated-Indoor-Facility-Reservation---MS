<?php
// Start session first to avoid cookie errors
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';
require_once '../classes/RegisteredUser.php';

// Require user role
if (!isLoggedIn() || getUserRole() !== 'RegisteredUser') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user = new RegisteredUser($db);

// Load user data
$user_id = getUserId();
$userData = [
    'user_id' => $user_id,
    'name' => getUserName(),
    'email' => getUserEmail(),
    'role' => getUserRole()
];
$user->loadUserData($userData);

// Get user's bookings with error handling
try {
    $my_bookings = $user->getMyBookings();
    if (!is_array($my_bookings)) {
        $my_bookings = [];
    }
} catch (Exception $e) {
    $my_bookings = [];
    error_log("Error getting user bookings: " . $e->getMessage());
}

$alert = getAlert();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Indoor Hub</title>
    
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
                <a class="nav-link active" href="my_bookings.php">
                    <i class="fas fa-calendar-check"></i>My Bookings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="trainers.php">
                    <i class="fas fa-dumbbell"></i>Find Trainers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="payment_history.php">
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
                <h2><i class="fas fa-calendar-check me-2"></i>My Bookings</h2>
                <a href="browse_centres.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>New Booking
                </a>
            </div>

            <!-- Alert Container -->
            <?php if ($alert): ?>
                <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo $alert['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Bookings Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">All Bookings (<?php echo count($my_bookings); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($my_bookings)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No bookings found</h4>
                            <p class="text-muted">You haven't made any bookings yet.</p>
                            <a href="browse_centres.php" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>Browse Centres
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Centre</th>
                                        <th>Date & Time</th>
                                        <th>Duration</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($my_bookings as $booking): ?>
                                        <tr>
                                            <td>
                                                <strong>#<?php echo $booking['booking_id']; ?></strong>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($booking['centre_name'] ?? 'N/A'); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    <?php echo htmlspecialchars($booking['location'] ?? 'N/A'); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <strong><?php echo formatDate($booking['date'] ?? date('Y-m-d')); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo formatTime($booking['start_time'] ?? '00:00'); ?> - 
                                                    <?php echo formatTime($booking['end_time'] ?? '00:00'); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php
                                                $start = strtotime($booking['start_time'] ?? '00:00');
                                                $end = strtotime($booking['end_time'] ?? '01:00');
                                                $duration = ($end - $start) / 3600;
                                                echo $duration . ' hour' . ($duration != 1 ? 's' : '');
                                                ?>
                                            </td>
                                            <td>
                                                <strong class="text-success">
                                                    <?php echo formatCurrency($booking['total_amount'] ?? 0, 'Rs.'); ?>
                                                </strong>
                                                <?php if (isset($booking['trainer_name']) && $booking['trainer_name']): ?>
                                                    <br><small class="text-muted">+Trainer</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo getStatusBadge($booking['status'] ?? 'Pending'); ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary" 
                                                            onclick="viewBookingDetails(<?php echo $booking['booking_id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if (($booking['status'] ?? '') == 'Pending' || ($booking['status'] ?? '') == 'Confirmed'): ?>
                                                        <button class="btn btn-outline-danger" 
                                                                onclick="cancelBooking(<?php echo $booking['booking_id']; ?>)">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if (($booking['status'] ?? '') == 'Completed'): ?>
                                                        <button class="btn btn-outline-warning" 
                                                                onclick="addFeedback(<?php echo $booking['booking_id']; ?>)">
                                                            <i class="fas fa-star"></i>
                                                        </button>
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

    <!-- Cancel Booking Modal -->
    <div class="modal fade" id="cancelBookingModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cancel Booking</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to cancel this booking?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Note:</strong> Cancellation policies may apply. Please check the terms and conditions.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Booking</button>
                    <button type="button" class="btn btn-danger" id="confirmCancelBtn">Cancel Booking</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let bookingToCancel = null;
        
        function cancelBooking(bookingId) {
            bookingToCancel = bookingId;
            const modal = new bootstrap.Modal(document.getElementById('cancelBookingModal'));
            modal.show();
        }
        
        function viewBookingDetails(bookingId) {
            // For now, just show an alert - you can implement a detailed view later
            alert('Viewing details for booking #' + bookingId);
        }
        
        function addFeedback(bookingId) {
            // Redirect to feedback page for this booking
            window.location.href = 'feedback.php?booking_id=' + bookingId;
        }
        
        document.getElementById('confirmCancelBtn').addEventListener('click', function() {
            if (bookingToCancel) {
                // Show loading state
                this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Cancelling...';
                this.disabled = true;
                
                fetch('cancel_booking.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ booking_id: bookingToCancel })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message || 'Failed to cancel booking.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                })
                .finally(() => {
                    bootstrap.Modal.getInstance(document.getElementById('cancelBookingModal')).hide();
                    this.innerHTML = 'Cancel Booking';
                    this.disabled = false;
                });
            }
        });
    </script>
</body>
</html>
