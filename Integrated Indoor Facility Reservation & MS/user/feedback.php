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
$success_message = '';
$error_message = '';

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $centre_id = $_POST['centre_id'] ?? '';
    $trainer_id = $_POST['trainer_id'] ?: null;
    $booking_id = $_POST['booking_id'] ?: null;
    $rating = $_POST['rating'] ?? '';
    $comment = trim($_POST['comment'] ?? '');
    
    if (empty($centre_id) || empty($rating) || empty($comment)) {
        $error_message = 'Please fill in all required fields.';
    } elseif ($rating < 1 || $rating > 5) {
        $error_message = 'Rating must be between 1 and 5 stars.';
    } else {
        try {
            $query = "INSERT INTO feedback (user_id, centre_id, trainer_id, booking_id, rating, comment, status, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, 'Active', NOW())";
            $stmt = $db->prepare($query);
            $stmt->execute([$user_id, $centre_id, $trainer_id, $booking_id, $rating, $comment]);
            
            $success_message = 'Thank you for your feedback! It has been submitted successfully.';
        } catch (Exception $e) {
            $error_message = 'An error occurred while submitting your feedback.';
            error_log("Feedback submission error: " . $e->getMessage());
        }
    }
}

// Get user's previous feedback
$feedback_query = "SELECT 
    f.feedback_id,
    f.rating,
    f.comment,
    f.created_at,
    f.admin_response,
    ic.name as centre_name,
    u.name as trainer_name,
    b.booking_id
FROM feedback f
JOIN indoor_centres ic ON f.centre_id = ic.centre_id
LEFT JOIN trainers t ON f.trainer_id = t.trainer_id
LEFT JOIN users u ON t.trainer_id = u.user_id
LEFT JOIN bookings b ON f.booking_id = b.booking_id
WHERE f.user_id = ?
ORDER BY f.created_at DESC";

$feedback_stmt = $db->prepare($feedback_query);
$feedback_stmt->execute([$user_id]);
$user_feedback = $feedback_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's completed bookings for feedback submission
$bookings_query = "SELECT 
    b.booking_id,
    s.date,
    s.start_time,
    s.end_time,
    ic.centre_id,
    ic.name as centre_name,
    t.trainer_id,
    u.name as trainer_name
FROM bookings b
JOIN slots s ON b.slot_id = s.slot_id
JOIN indoor_centres ic ON s.centre_id = ic.centre_id
LEFT JOIN trainers t ON b.trainer_id = t.trainer_id
LEFT JOIN users u ON t.trainer_id = u.user_id
WHERE b.user_id = ? AND b.status = 'Completed'
AND b.booking_id NOT IN (SELECT booking_id FROM feedback WHERE user_id = ? AND booking_id IS NOT NULL)
ORDER BY s.date DESC";

$bookings_stmt = $db->prepare($bookings_query);
$bookings_stmt->execute([$user_id, $user_id]);
$available_bookings = $bookings_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all centres for general feedback
$centres_query = "SELECT centre_id, name FROM indoor_centres WHERE status = 'Open' ORDER BY name";
$centres_stmt = $db->prepare($centres_query);
$centres_stmt->execute();
$centres = $centres_stmt->fetchAll(PDO::FETCH_ASSOC);

$alert = getAlert();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reviews - Indoor Hub</title>
    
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
                <a class="nav-link" href="payment_history.php">
                    <i class="fas fa-credit-card"></i>Payment History
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="feedback.php">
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
                <h2><i class="fas fa-star me-2"></i>My Reviews & Feedback</h2>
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
            
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- Submit New Feedback -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Submit New Review</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="feedback_type" class="form-label">Review Type</label>
                                    <select class="form-select" id="feedback_type" onchange="toggleFeedbackType()">
                                        <option value="booking">For a specific booking</option>
                                        <option value="general">General centre review</option>
                                    </select>
                                </div>
                                
                                <!-- Booking-based feedback -->
                                <div id="bookingFeedback">
                                    <div class="mb-3">
                                        <label for="booking_select" class="form-label">Select Booking</label>
                                        <select class="form-select" id="booking_select" name="booking_id" onchange="updateBookingDetails()">
                                            <option value="">Choose a completed booking...</option>
                                            <?php foreach ($available_bookings as $booking): ?>
                                                <option value="<?php echo $booking['booking_id']; ?>" 
                                                        data-centre="<?php echo $booking['centre_id']; ?>"
                                                        data-trainer="<?php echo $booking['trainer_id']; ?>">
                                                    <?php echo htmlspecialchars($booking['centre_name']); ?>
                                                    <?php if ($booking['trainer_name']): ?>
                                                        - with <?php echo htmlspecialchars($booking['trainer_name']); ?>
                                                    <?php endif; ?>
                                                    (<?php echo formatDate($booking['date']); ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- General feedback -->
                                <div id="generalFeedback" style="display: none;">
                                    <div class="mb-3">
                                        <label for="centre_select" class="form-label">Select Centre</label>
                                        <select class="form-select" id="centre_select" name="centre_id">
                                            <option value="">Choose a centre...</option>
                                            <?php foreach ($centres as $centre): ?>
                                                <option value="<?php echo $centre['centre_id']; ?>">
                                                    <?php echo htmlspecialchars($centre['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <input type="hidden" id="centre_id" name="centre_id">
                                <input type="hidden" id="trainer_id" name="trainer_id">
                                
                                <div class="mb-3">
                                    <label class="form-label">Rating *</label>
                                    <div class="star-rating">
                                        <input type="radio" id="star5" name="rating" value="5">
                                        <label for="star5" title="5 stars"><i class="fas fa-star"></i></label>
                                        <input type="radio" id="star4" name="rating" value="4">
                                        <label for="star4" title="4 stars"><i class="fas fa-star"></i></label>
                                        <input type="radio" id="star3" name="rating" value="3">
                                        <label for="star3" title="3 stars"><i class="fas fa-star"></i></label>
                                        <input type="radio" id="star2" name="rating" value="2">
                                        <label for="star2" title="2 stars"><i class="fas fa-star"></i></label>
                                        <input type="radio" id="star1" name="rating" value="1">
                                        <label for="star1" title="1 star"><i class="fas fa-star"></i></label>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="comment" class="form-label">Your Review *</label>
                                    <textarea class="form-control" id="comment" name="comment" rows="4" 
                                              placeholder="Share your experience..." required></textarea>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" name="submit_feedback" class="btn btn-primary">
                                        <i class="fas fa-paper-plane me-2"></i>Submit Review
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Previous Feedback -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">My Previous Reviews (<?php echo count($user_feedback); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($user_feedback)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-star fa-3x text-muted mb-3"></i>
                                    <h6 class="text-muted">No reviews yet</h6>
                                    <p class="text-muted">Your submitted reviews will appear here.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($user_feedback as $feedback): ?>
                                    <div class="card mb-3">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($feedback['centre_name']); ?></h6>
                                                    <?php if ($feedback['trainer_name']): ?>
                                                        <small class="text-muted">Trainer: <?php echo htmlspecialchars($feedback['trainer_name']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-end">
                                                    <div class="stars mb-1">
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                        <?php endfor; ?>
                                                    </div>
                                                    <small class="text-muted"><?php echo formatDateTime($feedback['created_at']); ?></small>
                                                </div>
                                            </div>
                                            
                                            <p class="mb-2"><?php echo nl2br(htmlspecialchars($feedback['comment'])); ?></p>
                                            
                                            <?php if ($feedback['admin_response']): ?>
                                                <div class="alert alert-light mt-3">
                                                    <strong>Management Response:</strong><br>
                                                    <?php echo nl2br(htmlspecialchars($feedback['admin_response'])); ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($feedback['booking_id']): ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    Related to booking #<?php echo $feedback['booking_id']; ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <style>
        .star-rating {
            direction: rtl;
            display: inline-block;
            padding: 20px;
        }
        
        .star-rating input {
            display: none;
        }
        
        .star-rating label {
            color: #ddd;
            font-size: 20px;
            padding: 0 5px;
            cursor: pointer;
        }
        
        .star-rating input:checked ~ label,
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #ffc107;
        }
    </style>
    
    <script>
        function toggleFeedbackType() {
            const type = document.getElementById('feedback_type').value;
            const bookingDiv = document.getElementById('bookingFeedback');
            const generalDiv = document.getElementById('generalFeedback');
            
            if (type === 'booking') {
                bookingDiv.style.display = 'block';
                generalDiv.style.display = 'none';
            } else {
                bookingDiv.style.display = 'none';
                generalDiv.style.display = 'block';
            }
        }
        
        function updateBookingDetails() {
            const select = document.getElementById('booking_select');
            const option = select.options[select.selectedIndex];
            
            if (option.value) {
                document.getElementById('centre_id').value = option.dataset.centre;
                document.getElementById('trainer_id').value = option.dataset.trainer || '';
            } else {
                document.getElementById('centre_id').value = '';
                document.getElementById('trainer_id').value = '';
            }
        }
        
        // Update centre_id for general feedback
        document.getElementById('centre_select').addEventListener('change', function() {
            document.getElementById('centre_id').value = this.value;
            document.getElementById('trainer_id').value = '';
        });
    </script>
</body>
</html>
