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

// Get filter parameters
$specialization_filter = $_GET['specialization'] ?? '';
$centre_filter = $_GET['centre'] ?? '';
$rate_min = $_GET['rate_min'] ?? '';
$rate_max = $_GET['rate_max'] ?? '';
$search = $_GET['search'] ?? '';

// Build query for trainers
$where_conditions = ["1=1"];
$params = [];

if ($specialization_filter) {
    $where_conditions[] = "t.specialization = ?";
    $params[] = $specialization_filter;
}

if ($centre_filter) {
    $where_conditions[] = "t.centre_id = ?";
    $params[] = $centre_filter;
}

if ($rate_min) {
    $where_conditions[] = "t.hourly_rate >= ?";
    $params[] = $rate_min;
}

if ($rate_max) {
    $where_conditions[] = "t.hourly_rate <= ?";
    $params[] = $rate_max;
}

if ($search) {
    $where_conditions[] = "u.name LIKE ?";
    $params[] = "%$search%";
}

$where_clause = implode(' AND ', $where_conditions);

// Get trainers with user information
$query = "SELECT 
    t.trainer_id,
    t.specialization,
    t.hourly_rate,
    t.availability_schedule,
    u.name,
    u.email,
    u.phone,
    ic.name as centre_name,
    ic.location as centre_location
FROM trainers t
JOIN users u ON t.trainer_id = u.user_id
LEFT JOIN indoor_centres ic ON t.centre_id = ic.centre_id
WHERE $where_clause
ORDER BY u.name";

$stmt = $db->prepare($query);
$stmt->execute($params);
$trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get centres for filter dropdown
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
    <title>Find Trainers - Indoor Hub</title>
    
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
                <a class="nav-link active" href="trainers.php">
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
                <h2><i class="fas fa-dumbbell me-2"></i>Find Trainers</h2>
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

            <!-- Search and Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search Trainer</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Trainer name..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="specialization" class="form-label">Specialization</label>
                            <select class="form-select" id="specialization" name="specialization">
                                <option value="">All Types</option>
                                <option value="Coach" <?php echo $specialization_filter === 'Coach' ? 'selected' : ''; ?>>Coach</option>
                                <option value="Referee" <?php echo $specialization_filter === 'Referee' ? 'selected' : ''; ?>>Referee</option>
                                <option value="Fitness" <?php echo $specialization_filter === 'Fitness' ? 'selected' : ''; ?>>Fitness</option>
                                <option value="Other" <?php echo $specialization_filter === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-2">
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
                        <div class="col-md-2">
                            <label for="rate_min" class="form-label">Min Rate ($)</label>
                            <input type="number" class="form-control" id="rate_min" name="rate_min" 
                                   min="0" step="5" value="<?php echo htmlspecialchars($rate_min); ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="rate_max" class="form-label">Max Rate ($)</label>
                            <input type="number" class="form-control" id="rate_max" name="rate_max" 
                                   min="0" step="5" value="<?php echo htmlspecialchars($rate_max); ?>">
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                    
                    <?php if (!empty(array_filter([$search, $specialization_filter, $centre_filter, $rate_min, $rate_max]))): ?>
                        <div class="mt-3">
                            <a href="trainers.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times me-1"></i>Clear Filters
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Results Count -->
            <div class="mb-3">
                <h5>Found <?php echo count($trainers); ?> trainer(s)</h5>
            </div>

            <!-- Trainers Grid -->
            <?php if (empty($trainers)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-dumbbell fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No trainers found</h5>
                    <p class="text-muted">Try adjusting your search criteria or browse all trainers.</p>
                    <a href="trainers.php" class="btn btn-primary">
                        <i class="fas fa-refresh me-2"></i>View All Trainers
                    </a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($trainers as $trainer): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="trainer-avatar me-3" style="width: 60px; height: 60px; background: linear-gradient(45deg, #28a745, #20c997); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-user fa-lg text-white"></i>
                                        </div>
                                        <div>
                                            <h5 class="card-title mb-1"><?php echo htmlspecialchars($trainer['name']); ?></h5>
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($trainer['specialization']); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="text-muted">Hourly Rate:</span>
                                            <span class="h5 text-success mb-0">$<?php echo number_format($trainer['hourly_rate'], 2); ?></span>
                                        </div>
                                        
                                        <?php if ($trainer['centre_name']): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted">Based at:</span>
                                                <span class="fw-bold"><?php echo htmlspecialchars($trainer['centre_name']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($trainer['phone']): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted">Contact:</span>
                                                <span><?php echo htmlspecialchars($trainer['phone']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($trainer['availability_schedule']): ?>
                                        <div class="mb-3">
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo htmlspecialchars(substr($trainer['availability_schedule'], 0, 50)); ?>
                                                <?php if (strlen($trainer['availability_schedule']) > 50): ?>...<?php endif; ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-footer bg-transparent">
                                    <div class="d-grid gap-2">
                                        <button type="button" class="btn btn-primary" 
                                                onclick="contactTrainer(<?php echo $trainer['trainer_id']; ?>, '<?php echo htmlspecialchars($trainer['name']); ?>')">
                                            <i class="fas fa-envelope me-2"></i>Contact Trainer
                                        </button>
                                        <button type="button" class="btn btn-outline-success" 
                                                onclick="viewTrainerDetails(<?php echo $trainer['trainer_id']; ?>)">
                                            <i class="fas fa-info-circle me-2"></i>View Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Contact Trainer Modal -->
    <div class="modal fade" id="contactModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Contact Trainer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="contactForm">
                        <input type="hidden" id="trainer_id" name="trainer_id">
                        <div class="mb-3">
                            <label for="trainer_name" class="form-label">Trainer</label>
                            <input type="text" class="form-control" id="trainer_name" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="subject" class="form-label">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="preferred_date" class="form-label">Preferred Date (Optional)</label>
                            <input type="date" class="form-control" id="preferred_date" name="preferred_date">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="sendMessage()">
                        <i class="fas fa-paper-plane me-2"></i>Send Message
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Trainer Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Trainer Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="trainerDetailsContent">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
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
        function contactTrainer(trainerId, trainerName) {
            document.getElementById('trainer_id').value = trainerId;
            document.getElementById('trainer_name').value = trainerName;
            
            const modal = new bootstrap.Modal(document.getElementById('contactModal'));
            modal.show();
        }
        
        function sendMessage() {
            const form = document.getElementById('contactForm');
            const formData = new FormData(form);
            
            // In a real application, you would send this to a server endpoint
            alert('Message sent successfully! The trainer will contact you soon.');
            
            const modal = bootstrap.Modal.getInstance(document.getElementById('contactModal'));
            modal.hide();
            
            // Reset form
            form.reset();
        }
        
        function viewTrainerDetails(trainerId) {
            const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
            modal.show();
            
            // Simulate loading trainer details
            setTimeout(() => {
                document.getElementById('trainerDetailsContent').innerHTML = `
                    <div class="row">
                        <div class="col-md-4 text-center">
                            <div class="trainer-avatar-large mx-auto mb-3" style="width: 120px; height: 120px; background: linear-gradient(45deg, #28a745, #20c997); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-user fa-3x text-white"></i>
                            </div>
                            <h4>John Doe</h4>
                            <span class="badge bg-primary mb-3">Fitness Coach</span>
                        </div>
                        <div class="col-md-8">
                            <h6>Experience & Qualifications</h6>
                            <ul>
                                <li>5+ years of personal training experience</li>
                                <li>Certified Fitness Trainer (CFT)</li>
                                <li>Specialized in strength training and cardio</li>
                                <li>Former professional athlete</li>
                            </ul>
                            
                            <h6>Availability</h6>
                            <p class="text-muted">Monday to Friday: 6:00 AM - 8:00 PM<br>
                            Saturday: 7:00 AM - 6:00 PM<br>
                            Sunday: Closed</p>
                            
                            <h6>Training Areas</h6>
                            <div>
                                <span class="badge bg-secondary me-2">Weight Training</span>
                                <span class="badge bg-secondary me-2">Cardio Fitness</span>
                                <span class="badge bg-secondary me-2">Nutrition Advice</span>
                                <span class="badge bg-secondary me-2">Sports Conditioning</span>
                            </div>
                        </div>
                    </div>
                `;
            }, 500);
        }
    </script>
</body>
</html>
