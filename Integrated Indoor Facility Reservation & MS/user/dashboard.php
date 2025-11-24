<?php
// Start session first to avoid cookie errors
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';
require_once '../classes/RegisteredUser.php';

// Require user role - but don't redirect if already on this page
if (!isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}

if (getUserRole() !== 'RegisteredUser') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user = new RegisteredUser($db);

// Load user data from database
$user_id = getUserId();
$query = "SELECT * FROM users WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

if ($userData) {
    $user->loadUserData($userData);
} else {
    // Fallback to session data
    $userData = [
        'user_id' => getUserId(),
        'name' => getUserName(),
        'email' => getUserEmail(),
        'role' => getUserRole(),
        'phone' => '',  // Default empty phone
        'status' => 'Active'  // Default active status
    ];
    $user->loadUserData($userData);
}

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

// Get recent centres with error handling
try {
    $query = "SELECT * FROM indoor_centres WHERE status = 'Open' ORDER BY created_at DESC LIMIT 3";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $recent_centres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!is_array($recent_centres)) {
        $recent_centres = [];
    }
} catch (Exception $e) {
    $recent_centres = [];
    error_log("Error getting recent centres: " . $e->getMessage());
}

// Get alert for any notification
$alert = getAlert();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - Indoor Hub</title>
    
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
                <a class="nav-link active" href="dashboard.php">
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
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">My Dashboard</h1>
                <p class="text-muted">Welcome back, <?php echo getUserName(); ?>!</p>
            </div>
            <div>
                <button class="btn btn-outline-primary d-lg-none" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Alert Container -->
        <div id="alertContainer">
            <?php if ($alert): ?>
                <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo $alert['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Action Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <a href="browse_centres.php" class="text-decoration-none">
                    <div class="stats-card bg-gradient-primary text-white h-100">
                        <div class="text-center">
                            <i class="fas fa-search fa-3x mb-3"></i>
                            <h5>Browse Centres</h5>
                            <p class="mb-0">Find and book facilities</p>
                        </div>
                    </div>
                </a>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <a href="my_bookings.php" class="text-decoration-none">
                    <div class="stats-card bg-gradient-success text-white h-100">
                        <div class="text-center">
                            <i class="fas fa-calendar-check fa-3x mb-3"></i>
                            <h5>My Bookings</h5>
                            <p class="mb-0"><?php echo count($my_bookings); ?> active bookings</p>
                        </div>
                    </div>
                </a>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <a href="trainers.php" class="text-decoration-none">
                    <div class="stats-card bg-gradient-info text-white h-100">
                        <div class="text-center">
                            <i class="fas fa-dumbbell fa-3x mb-3"></i>
                            <h5>Find Trainers</h5>
                            <p class="mb-0">Book professional trainers</p>
                        </div>
                    </div>
                </a>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <a href="payment_history.php" class="text-decoration-none">
                    <div class="stats-card bg-gradient-warning text-white h-100">
                        <div class="text-center">
                            <i class="fas fa-credit-card fa-3x mb-3"></i>
                            <h5>Payments</h5>
                            <p class="mb-0">View payment history</p>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Main Content Row -->
        <div class="row">
            <!-- Recent Bookings -->
            <div class="col-lg-8">
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                        <h5 class="mb-0">Recent Bookings</h5>
                        <a href="my_bookings.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Centre</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                    <th>Amount</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $recent_bookings = array_slice($my_bookings, 0, 5);
                                foreach ($recent_bookings as $booking): 
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($booking['centre_name']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($booking['location']); ?></small>
                                    </td>
                                    <td><?php echo formatDate($booking['date']); ?></td>
                                    <td><?php echo formatTime($booking['start_time']) . ' - ' . formatTime($booking['end_time']); ?></td>
                                    <td><?php echo getStatusBadge($booking['status']); ?></td>
                                    <td><?php echo formatCurrency($booking['total_amount'], 'Rs.'); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="booking_details.php?id=<?php echo $booking['booking_id']; ?>" 
                                               class="btn btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($booking['status'] == 'Pending' || $booking['status'] == 'Confirmed'): ?>
                                            <button class="btn btn-outline-danger" 
                                                    onclick="cancelBooking(<?php echo $booking['booking_id']; ?>)">
                                                <i class="fas fa-times"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($my_bookings)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="fas fa-calendar-times fa-3x mb-3"></i>
                                        <br>
                                        No bookings found. <a href="browse_centres.php">Start booking now!</a>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar Content -->
            <div class="col-lg-4">
                <!-- Profile Summary -->
                <div class="stats-card mb-4">
                    <div class="text-center">
                        <div class="profile-pic-large mx-auto mb-3" style="width: 80px; height: 80px; background: linear-gradient(45deg, #007bff, #0056b3); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-user fa-2x text-white"></i>
                        </div>
                        <h5><?php echo getUserName(); ?></h5>
                        <p class="text-muted mb-3"><?php echo getUserEmail(); ?></p>
                        <a href="profile.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-edit me-1"></i>Edit Profile
                        </a>
                    </div>
                </div>
                
                <!-- Quick Booking -->
                <div class="stats-card mb-4">
                    <h5 class="mb-3">Quick Booking</h5>
                    <form id="quickSearchForm">
                        <div class="mb-3">
                            <label for="location" class="form-label">Location</label>
                            <select class="form-select" id="location" name="location">
                                <option value="">All Locations</option>
                                <option value="Colombo">Colombo</option>
                                <option value="Kandy">Kandy</option>
                                <option value="Galle">Galle</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="date" name="date" 
                                   value="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i>Search Centres
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Featured Centres -->
                <div class="stats-card">
                    <h5 class="mb-3">Featured Centres</h5>
                    <?php foreach ($recent_centres as $centre): ?>
                    <div class="border-bottom pb-2 mb-2">
                        <h6 class="mb-1"><?php echo htmlspecialchars($centre['name']); ?></h6>
                        <p class="text-muted mb-1 small">
                            <i class="fas fa-map-marker-alt me-1"></i>
                            <?php echo htmlspecialchars($centre['location']); ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge bg-success"><?php echo formatCurrency($centre['price_per_slot'], 'Rs.'); ?></span>
                            <a href="../centre_details.php?id=<?php echo $centre['centre_id']; ?>" 
                               class="btn btn-sm btn-outline-primary">View</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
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
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
    
    <script>
        let bookingToCancel = null;
        
        function cancelBooking(bookingId) {
            bookingToCancel = bookingId;
            const modal = new bootstrap.Modal(document.getElementById('cancelBookingModal'));
            modal.show();
        }
        
        document.getElementById('confirmCancelBtn').addEventListener('click', function() {
            if (bookingToCancel) {
                // Show loading state
                this.innerHTML = '<span class="loading-spinner"></span> Cancelling...';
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
                        showAlert('Booking cancelled successfully!', 'success');
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        showAlert(data.message || 'Failed to cancel booking.', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred. Please try again.', 'danger');
                })
                .finally(() => {
                    bootstrap.Modal.getInstance(document.getElementById('cancelBookingModal')).hide();
                    this.innerHTML = 'Cancel Booking';
                    this.disabled = false;
                });
            }
        });
        
        // Quick search form
        document.getElementById('quickSearchForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const params = new URLSearchParams(formData);
            window.location.href = 'browse_centres.php?' + params.toString();
        });
    </script>
</body>
</html>
