<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'config/database.php';

$booking_id = isset($_GET['booking_id']) ? sanitizeInput($_GET['booking_id']) : '';
$payment_id = isset($_GET['payment_id']) ? sanitizeInput($_GET['payment_id']) : '';

if (empty($booking_id) || empty($payment_id)) {
    header('Location: centres.php');
    exit;
}

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get booking and payment details with correct schema
$query = "SELECT b.*, c.name as centre_name, c.location, c.centre_id, s.date as booking_date,
                 s.start_time, s.end_time, u.name as trainer_name, p.payment_id, p.transaction_id, p.transaction_date as payment_date
          FROM bookings b 
          INNER JOIN slots s ON b.slot_id = s.slot_id
          INNER JOIN indoor_centres c ON s.centre_id = c.centre_id 
          INNER JOIN payments p ON b.booking_id = p.booking_id
          LEFT JOIN trainers t ON b.trainer_id = t.trainer_id 
          LEFT JOIN users u ON t.trainer_id = u.user_id 
          WHERE b.booking_id = :booking_id AND p.payment_id = :payment_id AND b.user_id = :user_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':booking_id', $booking_id);
$stmt->bindParam(':payment_id', $payment_id);
$stmt->bindParam(':user_id', getUserId());
$stmt->execute();
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header('Location: centres.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - Indoor Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark header fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-home me-2"></i>Indoor Hub
            </a>
            
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="user/dashboard.php">
                        <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container" style="margin-top: 100px; padding-bottom: 50px;">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Success Message -->
                <div class="text-center mb-5">
                    <div class="success-icon mb-4">
                        <i class="fas fa-check-circle fa-5x text-success"></i>
                    </div>
                    <h1 class="display-5 fw-bold text-success">Payment Successful!</h1>
                    <p class="lead text-muted">Your booking has been confirmed</p>
                </div>

                <!-- Booking Confirmation -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-check me-2"></i>Booking Confirmation
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-3"><?php echo htmlspecialchars($booking['centre_name']); ?></h6>
                                <p class="text-muted mb-2">
                                    <i class="fas fa-map-marker-alt me-2"></i>
                                    <?php echo htmlspecialchars($booking['location']); ?>
                                </p>
                                
                                <div class="booking-info">
                                    <div class="info-row">
                                        <span class="label">Booking ID:</span>
                                        <span class="value fw-bold"><?php echo htmlspecialchars($booking['booking_id']); ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Date:</span>
                                        <span class="value"><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Time:</span>
                                        <span class="value"><?php echo date('g:i A', strtotime($booking['start_time'])) . ' - ' . date('g:i A', strtotime($booking['end_time'])); ?></span>
                                    </div>
                                    <?php if ($booking['trainer_name']): ?>
                                    <div class="info-row">
                                        <span class="label">Trainer:</span>
                                        <span class="value"><?php echo htmlspecialchars($booking['trainer_name']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <div class="info-row">
                                        <span class="label">Status:</span>
                                        <span class="value">
                                            <span class="badge bg-success">Confirmed</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-3">Payment Details</h6>
                                
                                <div class="payment-info">
                                    <div class="info-row">
                                        <span class="label">Payment ID:</span>
                                        <span class="value fw-bold"><?php echo htmlspecialchars($booking['payment_id']); ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Transaction ID:</span>
                                        <span class="value"><?php echo htmlspecialchars($booking['transaction_id']); ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Payment Date:</span>
                                        <span class="value"><?php echo date('M d, Y H:i', strtotime($booking['payment_date'])); ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Amount Paid:</span>
                                        <span class="value fw-bold text-success"><?php echo formatCurrency($booking['total_amount']); ?></span>
                                    </div>
                                </div>
                                
                                <div class="mt-3">
                                    <span class="badge bg-success">
                                        <i class="fas fa-check me-1"></i>Payment Completed
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Important Information -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>Important Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="fw-bold">Before Your Visit:</h6>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-check text-success me-2"></i>Arrive 15 minutes before your slot</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Bring a valid ID for verification</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Wear appropriate sports attire</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Bring your own equipment if needed</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6 class="fw-bold">Cancellation Policy:</h6>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-clock text-warning me-2"></i>Free cancellation up to 24 hours before</li>
                                    <li><i class="fas fa-clock text-warning me-2"></i>50% refund for 12-24 hours notice</li>
                                    <li><i class="fas fa-times text-danger me-2"></i>No refund for less than 12 hours notice</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="d-grid">
                            <a href="user/dashboard.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
                            </a>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-grid">
                            <button onclick="window.print()" class="btn btn-outline-primary btn-lg">
                                <i class="fas fa-print me-2"></i>Print Receipt
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="row g-3 mt-2">
                    <div class="col-md-6">
                        <div class="d-grid">
                            <a href="centres.php" class="btn btn-outline-secondary">
                                <i class="fas fa-search me-2"></i>Book Another Facility
                            </a>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-grid">
                            <a href="contact.php" class="btn btn-outline-secondary">
                                <i class="fas fa-phone me-2"></i>Contact Support
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <style>
        @media print {
            .navbar, .btn, .d-grid {
                display: none !important;
            }
            
            .container {
                margin-top: 20px !important;
            }
            
            .card {
                border: 2px solid #000 !important;
                box-shadow: none !important;
            }
            
            .card-header {
                background-color: #f8f9fa !important;
                color: #000 !important;
                border-bottom: 1px solid #000 !important;
            }
            
            .success-icon {
                color: #000 !important;
            }
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .label {
            font-weight: 500;
            color: #6c757d;
        }
        
        .value {
            color: #333;
        }
        
        .success-icon {
            animation: bounceIn 1s ease-in-out;
        }
        
        @keyframes bounceIn {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.05); }
            70% { transform: scale(0.9); }
            100% { transform: scale(1); opacity: 1; }
        }
    </style>
</body>
</html>
