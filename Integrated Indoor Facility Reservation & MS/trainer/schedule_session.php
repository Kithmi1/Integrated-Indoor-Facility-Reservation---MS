<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole(['Trainer']);

$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// Get trainer ID
$trainer_id = getUserId();

// Get trainer info
$trainer_query = "SELECT t.*, u.name, u.email FROM trainers t 
                 JOIN users u ON t.trainer_id = u.user_id 
                 WHERE t.trainer_id = ?";
$trainer_stmt = $db->prepare($trainer_query);
$trainer_stmt->execute([$trainer_id]);
$trainer_info = $trainer_stmt->fetch(PDO::FETCH_ASSOC);

// Handle session scheduling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $centre_id = $_POST['centre_id'] ?? '';
    $date = $_POST['date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $session_type = $_POST['session_type'] ?? '';
    $max_participants = $_POST['max_participants'] ?? 1;
    $notes = trim($_POST['notes'] ?? '');
    
    if (empty($centre_id) || empty($date) || empty($start_time) || empty($end_time)) {
        $error_message = 'Please fill in all required fields.';
    } elseif (strtotime($start_time) >= strtotime($end_time)) {
        $error_message = 'End time must be after start time.';
    } else {
        try {
            // Create a slot for the session
            $slot_query = "INSERT INTO slots (centre_id, date, start_time, end_time, status, created_at) 
                          VALUES (?, ?, ?, ?, 'Available', NOW())";
            $slot_stmt = $db->prepare($slot_query);
            $slot_stmt->execute([$centre_id, $date, $start_time, $end_time]);
            
            $success_message = 'Training session scheduled successfully!';
            
            // Clear form
            $_POST = [];
        } catch (Exception $e) {
            $error_message = 'Error scheduling session: ' . $e->getMessage();
        }
    }
}

// Get centres for dropdown
$centres_query = "SELECT centre_id, name, location FROM indoor_centres WHERE status = 'Open' ORDER BY name";
$centres_stmt = $db->prepare($centres_query);
$centres_stmt->execute();
$centres = $centres_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming sessions
$sessions_query = "SELECT s.*, ic.name as centre_name, ic.location,
                   COUNT(b.booking_id) as bookings_count
                   FROM slots s
                   JOIN indoor_centres ic ON s.centre_id = ic.centre_id
                   LEFT JOIN bookings b ON s.slot_id = b.slot_id AND b.trainer_id = ?
                   WHERE s.date >= CURDATE()
                   GROUP BY s.slot_id
                   ORDER BY s.date, s.start_time
                   LIMIT 10";
$sessions_stmt = $db->prepare($sessions_query);
$sessions_stmt->execute([$trainer_id]);
$upcoming_sessions = $sessions_stmt->fetchAll(PDO::FETCH_ASSOC);

$user_name = getUserName();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Session - Indoor Hub</title>
    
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
                    <h2><i class="fas fa-calendar-plus me-2"></i>Schedule Training Session</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <!-- Alert Messages -->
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
                    <!-- Schedule Form -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">New Training Session</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="centre_id" class="form-label">Training Centre *</label>
                                            <select class="form-select" id="centre_id" name="centre_id" required>
                                                <option value="">Select Centre</option>
                                                <?php foreach ($centres as $centre): ?>
                                                    <option value="<?php echo $centre['centre_id']; ?>" 
                                                            <?php echo ($_POST['centre_id'] ?? '') == $centre['centre_id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($centre['name']); ?> - <?php echo htmlspecialchars($centre['location']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="date" class="form-label">Session Date *</label>
                                            <input type="date" class="form-control" id="date" name="date" 
                                                   min="<?php echo date('Y-m-d'); ?>" 
                                                   value="<?php echo htmlspecialchars($_POST['date'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <label for="start_time" class="form-label">Start Time *</label>
                                            <input type="time" class="form-control" id="start_time" name="start_time" 
                                                   value="<?php echo htmlspecialchars($_POST['start_time'] ?? ''); ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="end_time" class="form-label">End Time *</label>
                                            <input type="time" class="form-control" id="end_time" name="end_time" 
                                                   value="<?php echo htmlspecialchars($_POST['end_time'] ?? ''); ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="session_type" class="form-label">Session Type</label>
                                            <select class="form-select" id="session_type" name="session_type">
                                                <option value="Personal Training">Personal Training</option>
                                                <option value="Group Training">Group Training</option>
                                                <option value="Sports Coaching">Sports Coaching</option>
                                                <option value="Fitness Class">Fitness Class</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="max_participants" class="form-label">Max Participants</label>
                                            <input type="number" class="form-control" id="max_participants" name="max_participants" 
                                                   min="1" max="50" value="<?php echo htmlspecialchars($_POST['max_participants'] ?? '1'); ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="notes" class="form-label">Session Notes</label>
                                        <textarea class="form-control" id="notes" name="notes" rows="3" 
                                                  placeholder="Any special instructions or requirements..."><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="dashboard.php" class="btn btn-secondary me-md-2">Cancel</a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-calendar-plus me-2"></i>Schedule Session
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Trainer Info & Upcoming Sessions -->
                    <div class="col-lg-4">
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5 class="mb-0">Trainer Profile</h5>
                            </div>
                            <div class="card-body text-center">
                                <div class="trainer-avatar mx-auto mb-3" style="width: 80px; height: 80px; background: linear-gradient(45deg, #28a745, #20c997); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-dumbbell fa-2x text-white"></i>
                                </div>
                                <h6><?php echo htmlspecialchars($trainer_info['name'] ?? 'Trainer'); ?></h6>
                                <span class="badge bg-success"><?php echo htmlspecialchars($trainer_info['specialization'] ?? 'Trainer'); ?></span>
                                <?php if ($trainer_info['hourly_rate']): ?>
                                    <p class="mt-2 mb-0">
                                        <strong>Rate:</strong> Rs. <?php echo number_format($trainer_info['hourly_rate'], 2); ?>/hour
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Upcoming Sessions</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($upcoming_sessions)): ?>
                                    <p class="text-muted text-center">No upcoming sessions scheduled.</p>
                                <?php else: ?>
                                    <?php foreach ($upcoming_sessions as $session): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                                            <div>
                                                <small class="fw-bold"><?php echo formatDate($session['date']); ?></small>
                                                <br><small class="text-muted">
                                                    <?php echo formatTime($session['start_time']); ?> - <?php echo formatTime($session['end_time']); ?>
                                                </small>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($session['centre_name']); ?></small>
                                            </div>
                                            <span class="badge bg-<?php echo $session['bookings_count'] > 0 ? 'success' : 'warning'; ?>">
                                                <?php echo $session['bookings_count']; ?> bookings
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
