<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'config/database.php';

$booking_id = isset($_GET['booking_id']) ? sanitizeInput($_GET['booking_id']) : '';

if (empty($booking_id)) {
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

// Get booking details with correct schema joins
$query = "SELECT b.*, c.name as centre_name, c.location, c.centre_id, s.date as booking_date, 
                 s.start_time, s.end_time, u.name as trainer_name 
          FROM bookings b 
          INNER JOIN slots s ON b.slot_id = s.slot_id
          INNER JOIN indoor_centres c ON s.centre_id = c.centre_id 
          LEFT JOIN trainers t ON b.trainer_id = t.trainer_id 
          LEFT JOIN users u ON t.trainer_id = u.user_id 
          WHERE b.booking_id = :booking_id AND b.user_id = :user_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':booking_id', $booking_id);
$stmt->bindParam(':user_id', getUserId());
$stmt->execute();
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header('Location: centres.php');
    exit;
}

// Check if booking is already paid
if ($booking['status'] === 'Confirmed') {
    header('Location: user/dashboard.php?message=Booking already confirmed');
    exit;
}

// Process payment if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = sanitizeInput($_POST['payment_method']);
    $card_number = sanitizeInput($_POST['card_number'] ?? '');
    $card_holder = sanitizeInput($_POST['card_holder'] ?? '');
    $expiry_date = sanitizeInput($_POST['expiry_date'] ?? '');
    $cvv = sanitizeInput($_POST['cvv'] ?? '');
    
    // Validate payment details (simplified validation)
    $errors = [];
    
    if (empty($payment_method)) {
        $errors[] = "Payment method is required";
    }
    
    if ($payment_method === 'card') {
        if (empty($card_number) || strlen($card_number) < 16) {
            $errors[] = "Valid card number is required";
        }
        if (empty($card_holder)) {
            $errors[] = "Card holder name is required";
        }
        if (empty($expiry_date)) {
            $errors[] = "Expiry date is required";
        }
        if (empty($cvv) || strlen($cvv) < 3) {
            $errors[] = "Valid CVV is required";
        }
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Create payment record
            $payment_id = 'PAY' . date('Ymd') . rand(1000, 9999);
            
            $query = "INSERT INTO payments (payment_id, booking_id, user_id, amount, payment_method, 
                      payment_status, transaction_id, created_at) 
                      VALUES (:payment_id, :booking_id, :user_id, :amount, :payment_method, 
                      'Completed', :transaction_id, NOW())";
            
            $transaction_id = 'TXN' . date('YmdHis') . rand(100, 999);
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':payment_id', $payment_id);
            $stmt->bindParam(':booking_id', $booking['id']);
            $stmt->bindParam(':user_id', getUserId());
            $stmt->bindParam(':amount', $booking['total_amount']);
            $stmt->bindParam(':payment_method', $payment_method);
            $stmt->bindParam(':transaction_id', $transaction_id);
            $stmt->execute();
            
            // Update booking status
            $query = "UPDATE bookings SET status = 'Confirmed', updated_at = NOW() WHERE id = :booking_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':booking_id', $booking['id']);
            $stmt->execute();
            
            $db->commit();
            
            // Redirect to success page
            header("Location: payment_success.php?booking_id={$booking['booking_id']}&payment_id=$payment_id");
            exit;
            
        } catch (Exception $e) {
            $db->rollBack();
            $error_message = "Payment processing failed. Please try again.";
        }
    } else {
        $error_message = implode(', ', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Indoor Hub</title>
    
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
                        <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container" style="margin-top: 100px; padding-bottom: 50px;">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Payment Header -->
                <div class="text-center mb-5">
                    <h1 class="display-6 fw-bold text-gradient">Complete Your Payment</h1>
                    <p class="lead text-muted">Secure payment processing for your booking</p>
                </div>

                <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Booking Summary -->
                    <div class="col-md-5">
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h5 class="mb-0">
                                    <i class="fas fa-receipt me-2"></i>Booking Summary
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="booking-details">
                                    <h6 class="fw-bold"><?php echo htmlspecialchars($booking['centre_name']); ?></h6>
                                    <p class="text-muted mb-2">
                                        <i class="fas fa-map-marker-alt me-1"></i>
                                        <?php echo htmlspecialchars($booking['location']); ?>
                                    </p>
                                    
                                    <hr>
                                    
                                    <div class="row mb-2">
                                        <div class="col-6">
                                            <strong>Booking ID:</strong>
                                        </div>
                                        <div class="col-6 text-end">
                                            <?php echo htmlspecialchars($booking['booking_id']); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-2">
                                        <div class="col-6">
                                            <strong>Date:</strong>
                                        </div>
                                        <div class="col-6 text-end">
                                            <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-2">
                                        <div class="col-6">
                                            <strong>Time Slot:</strong>
                                        </div>
                                        <div class="col-6 text-end">
                                            <?php echo htmlspecialchars(date('g:i A', strtotime($booking['start_time'])) . ' - ' . date('g:i A', strtotime($booking['end_time']))); ?>
                                        </div>
                                    </div>
                                    
                                    <?php if ($booking['trainer_name']): ?>
                                    <div class="row mb-2">
                                        <div class="col-6">
                                            <strong>Trainer:</strong>
                                        </div>
                                        <div class="col-6 text-end">
                                            <?php echo htmlspecialchars($booking['trainer_name']); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <hr>
                                    
                                    <div class="row mb-2">
                                        <div class="col-6">
                                            Facility Fee:
                                        </div>
                                        <div class="col-6 text-end">
                                            <?php 
                                            $facility_fee = $booking['trainer_name'] ? $booking['total_amount'] - 1500 : $booking['total_amount'];
                                            echo formatCurrency($facility_fee); 
                                            ?>
                                        </div>
                                    </div>
                                    
                                    <?php if ($booking['trainer_name']): ?>
                                    <div class="row mb-2">
                                        <div class="col-6">
                                            Trainer Fee:
                                        </div>
                                        <div class="col-6 text-end">
                                            <?php echo formatCurrency(1500); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <hr>
                                    
                                    <div class="row">
                                        <div class="col-6">
                                            <strong class="text-primary">Total Amount:</strong>
                                        </div>
                                        <div class="col-6 text-end">
                                            <strong class="text-primary h5">
                                                <?php echo formatCurrency($booking['total_amount']); ?>
                                            </strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Form -->
                    <div class="col-md-7">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-credit-card me-2"></i>Payment Details
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="paymentForm">
                                    <!-- Payment Method Selection -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Select Payment Method</label>
                                        <div class="payment-methods">
                                            <div class="form-check payment-option">
                                                <input class="form-check-input" type="radio" name="payment_method" 
                                                       id="card" value="card" checked>
                                                <label class="form-check-label" for="card">
                                                    <i class="fas fa-credit-card me-2"></i>
                                                    Credit/Debit Card
                                                </label>
                                            </div>
                                            <div class="form-check payment-option">
                                                <input class="form-check-input" type="radio" name="payment_method" 
                                                       id="bank_transfer" value="bank_transfer">
                                                <label class="form-check-label" for="bank_transfer">
                                                    <i class="fas fa-university me-2"></i>
                                                    Bank Transfer
                                                </label>
                                            </div>
                                            <div class="form-check payment-option">
                                                <input class="form-check-input" type="radio" name="payment_method" 
                                                       id="mobile_payment" value="mobile_payment">
                                                <label class="form-check-label" for="mobile_payment">
                                                    <i class="fas fa-mobile-alt me-2"></i>
                                                    Mobile Payment
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Card Payment Details -->
                                    <div id="cardDetails" class="payment-details">
                                        <div class="row mb-3">
                                            <div class="col-12">
                                                <label for="card_number" class="form-label">Card Number</label>
                                                <input type="text" class="form-control" id="card_number" name="card_number" 
                                                       placeholder="1234 5678 9012 3456" maxlength="19">
                                            </div>
                                        </div>
                                        
                                        <div class="row mb-3">
                                            <div class="col-12">
                                                <label for="card_holder" class="form-label">Card Holder Name</label>
                                                <input type="text" class="form-control" id="card_holder" name="card_holder" 
                                                       placeholder="John Doe">
                                            </div>
                                        </div>
                                        
                                        <div class="row mb-3">
                                            <div class="col-6">
                                                <label for="expiry_date" class="form-label">Expiry Date</label>
                                                <input type="text" class="form-control" id="expiry_date" name="expiry_date" 
                                                       placeholder="MM/YY" maxlength="5">
                                            </div>
                                            <div class="col-6">
                                                <label for="cvv" class="form-label">CVV</label>
                                                <input type="text" class="form-control" id="cvv" name="cvv" 
                                                       placeholder="123" maxlength="4">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Bank Transfer Details -->
                                    <div id="bankDetails" class="payment-details d-none">
                                        <div class="alert alert-info">
                                            <h6>Bank Transfer Instructions:</h6>
                                            <p class="mb-1"><strong>Bank:</strong> Commercial Bank of Ceylon</p>
                                            <p class="mb-1"><strong>Account Name:</strong> Indoor Hub (Pvt) Ltd</p>
                                            <p class="mb-1"><strong>Account Number:</strong> 8001234567</p>
                                            <p class="mb-0"><strong>Reference:</strong> <?php echo $booking['booking_id']; ?></p>
                                        </div>
                                    </div>

                                    <!-- Mobile Payment Details -->
                                    <div id="mobileDetails" class="payment-details d-none">
                                        <div class="alert alert-info">
                                            <h6>Mobile Payment Options:</h6>
                                            <p class="mb-1"><strong>eZ Cash:</strong> #123# > Pay Bills > Indoor Hub</p>
                                            <p class="mb-1"><strong>mCash:</strong> *123# > Pay Bills > Indoor Hub</p>
                                            <p class="mb-0"><strong>Reference:</strong> <?php echo $booking['booking_id']; ?></p>
                                        </div>
                                    </div>

                                    <!-- Security Notice -->
                                    <div class="security-notice mb-4">
                                        <div class="d-flex align-items-center text-muted">
                                            <i class="fas fa-shield-alt me-2 text-success"></i>
                                            <small>Your payment information is secure and encrypted</small>
                                        </div>
                                    </div>

                                    <!-- Submit Button -->
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="fas fa-lock me-2"></i>
                                            Pay <?php echo formatCurrency($booking['total_amount']); ?>
                                        </button>
                                        <a href="centre_details.php?id=<?php echo $booking['centre_id']; ?>" 
                                           class="btn btn-outline-secondary">
                                            <i class="fas fa-arrow-left me-2"></i>Back to Centre
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    
    <script>
        // Payment method switching
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // Hide all payment details
                document.querySelectorAll('.payment-details').forEach(detail => {
                    detail.classList.add('d-none');
                });
                
                // Show selected payment details
                const selectedMethod = this.value;
                if (selectedMethod === 'card') {
                    document.getElementById('cardDetails').classList.remove('d-none');
                } else if (selectedMethod === 'bank_transfer') {
                    document.getElementById('bankDetails').classList.remove('d-none');
                } else if (selectedMethod === 'mobile_payment') {
                    document.getElementById('mobileDetails').classList.remove('d-none');
                }
            });
        });
        
        // Card number formatting
        document.getElementById('card_number').addEventListener('input', function() {
            let value = this.value.replace(/\s/g, '').replace(/[^0-9]/gi, '');
            let matches = value.match(/\d{4,16}/g);
            let match = matches && matches[0] || '';
            let parts = [];
            
            for (let i = 0, len = match.length; i < len; i += 4) {
                parts.push(match.substring(i, i + 4));
            }
            
            if (parts.length) {
                this.value = parts.join(' ');
            } else {
                this.value = value;
            }
        });
        
        // Expiry date formatting
        document.getElementById('expiry_date').addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            this.value = value;
        });
        
        // CVV numeric only
        document.getElementById('cvv').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    </script>
</body>
</html>
