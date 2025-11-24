<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole(['CentreManager']);

$user_name = getUserName();
$user_id = getUserId();
$user_role = getUserRole();

$database = new Database();
$db = $database->getConnection();

// Get centre manager's centre
$centre_query = "SELECT * FROM indoor_centres WHERE manager_id = :manager_id";
$centre_stmt = $db->prepare($centre_query);
$centre_stmt->bindParam(':manager_id', $user_id);
$centre_stmt->execute();
$my_centre = $centre_stmt->fetch(PDO::FETCH_ASSOC);

if (!$my_centre) {
    die("You are not assigned to any centre. Please contact the administrator.");
}

$centre_id = $my_centre['centre_id'];
$centre = $my_centre;

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_slot':
                    $start_time = $_POST['start_time'];
                    $end_time = $_POST['end_time'];
                    $sport = $_POST['sport'];
                    $price = (float)$_POST['price'];
                    $days = $_POST['days'] ?? [];
                    
                    if (empty($days)) {
                        throw new Exception("Please select at least one day.");
                    }
                    
                    // Create slots for each selected day
                    $stmt = $db->prepare("
                        INSERT INTO time_slots (centre_id, day_of_week, start_time, end_time, sport, price, status) 
                        VALUES (?, ?, ?, ?, ?, ?, 'active')
                    ");
                    
                    foreach ($days as $day) {
                        $stmt->execute([$centre_id, $day, $start_time, $end_time, $sport, $price]);
                    }
                    
                    $message = "Time slots added successfully!";
                    break;
                    
                case 'update_slot':
                    $slot_id = (int)$_POST['slot_id'];
                    $start_time = $_POST['start_time'];
                    $end_time = $_POST['end_time'];
                    $sport = $_POST['sport'];
                    $price = (float)$_POST['price'];
                    $status = $_POST['status'];
                    
                    $stmt = $db->prepare("
                        UPDATE time_slots 
                        SET start_time = ?, end_time = ?, sport = ?, price = ?, status = ?
                        WHERE id = ? AND centre_id = ?
                    ");
                    $stmt->execute([$start_time, $end_time, $sport, $price, $status, $slot_id, $centre_id]);
                    
                    $message = "Time slot updated successfully!";
                    break;
                    
                case 'delete_slot':
                    $slot_id = (int)$_POST['slot_id'];
                    
                    $stmt = $db->prepare("DELETE FROM time_slots WHERE id = ? AND centre_id = ?");
                    $stmt->execute([$slot_id, $centre_id]);
                    
                    $message = "Time slot deleted successfully!";
                    break;
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get existing time slots
$stmt = $db->prepare("
    SELECT ts.*, 
           CASE ts.day_of_week 
               WHEN 0 THEN 'Sunday'
               WHEN 1 THEN 'Monday'
               WHEN 2 THEN 'Tuesday'
               WHEN 3 THEN 'Wednesday'
               WHEN 4 THEN 'Thursday'
               WHEN 5 THEN 'Friday'
               WHEN 6 THEN 'Saturday'
           END as day_name
    FROM time_slots ts 
    WHERE ts.centre_id = ? 
    ORDER BY ts.day_of_week, ts.start_time
");
$stmt->execute([$centre_id]);
$time_slots = $stmt->fetchAll();

// Get sports available at this centre
$stmt = $db->prepare("SELECT DISTINCT b.type FROM bookings b JOIN slots s ON b.slot_id = s.slot_id WHERE s.centre_id = ? ORDER BY b.type");
$stmt->execute([$centre_id]);
$sports = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Default sports if none found
if (empty($sports)) {
    $sports = ['Badminton', 'Basketball', 'Cricket', 'Football', 'Tennis', 'Volleyball'];
}

$days = [
    0 => 'Sunday',
    1 => 'Monday', 
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Time Slots - <?php echo htmlspecialchars($centre['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 bg-dark text-white p-0">
                <div class="d-flex flex-column min-vh-100">
                    <div class="p-3">
                        <h5>Centre Manager</h5>
                        <small><?php echo htmlspecialchars($centre['name']); ?></small>
                    </div>
                    <nav class="nav flex-column p-3">
                        <a href="dashboard.php" class="nav-link text-white">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a href="bookings.php" class="nav-link text-white">
                            <i class="fas fa-calendar me-2"></i>Bookings
                        </a>
                        <a href="centre_details.php" class="nav-link text-white">
                            <i class="fas fa-building me-2"></i>Centre Details
                        </a>
                        <a href="manage_slots.php" class="nav-link text-white active">
                            <i class="fas fa-clock me-2"></i>Time Slots
                        </a>
                        <a href="trainers.php" class="nav-link text-white">
                            <i class="fas fa-users me-2"></i>Trainers
                        </a>
                        <a href="feedback.php" class="nav-link text-white">
                            <i class="fas fa-comments me-2"></i>Feedback
                        </a>
                        <a href="announcements.php" class="nav-link text-white">
                            <i class="fas fa-bullhorn me-2"></i>Announcements
                        </a>
                    </nav>
                    <div class="mt-auto p-3">
                        <a href="../logout.php" class="btn btn-outline-light btn-sm">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10">
                <div class="container-fluid py-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2><i class="fas fa-clock me-2"></i>Manage Time Slots</h2>
                            <p class="text-muted">Configure available booking times for <?php echo htmlspecialchars($centre['name']); ?></p>
                        </div>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSlotModal">
                            <i class="fas fa-plus me-2"></i>Add Time Slot
                        </button>
                    </div>

                    <!-- Messages -->
                    <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Time Slots -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-list me-2"></i>Current Time Slots</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($time_slots)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-clock fa-3x text-muted mb-3"></i>
                                <h5>No Time Slots Configured</h5>
                                <p class="text-muted">Click "Add Time Slot" to create your first booking time slot.</p>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Day</th>
                                            <th>Time</th>
                                            <th>Sport</th>
                                            <th>Price</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($time_slots as $slot): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($slot['day_name']); ?></td>
                                            <td>
                                                <?php 
                                                echo date('g:i A', strtotime($slot['start_time'])) . ' - ' . 
                                                     date('g:i A', strtotime($slot['end_time'])); 
                                                ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($slot['sport']); ?></td>
                                            <td>Rs. <?php echo number_format($slot['price']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $slot['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($slot['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                        onclick="editSlot(<?php echo $slot['id']; ?>, '<?php echo $slot['start_time']; ?>', '<?php echo $slot['end_time']; ?>', '<?php echo $slot['sport']; ?>', <?php echo $slot['price']; ?>, '<?php echo $slot['status']; ?>')">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form method="POST" class="d-inline" 
                                                      onsubmit="return confirm('Are you sure you want to delete this time slot?')">
                                                    <input type="hidden" name="action" value="delete_slot">
                                                    <input type="hidden" name="slot_id" value="<?php echo $slot['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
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
    </div>

    <!-- Add Slot Modal -->
    <div class="modal fade" id="addSlotModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add Time Slot</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_slot">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="start_time" class="form-label">Start Time</label>
                                    <input type="time" class="form-control" id="start_time" name="start_time" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="end_time" class="form-label">End Time</label>
                                    <input type="time" class="form-control" id="end_time" name="end_time" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="sport" class="form-label">Sport</label>
                            <select class="form-select" id="sport" name="sport" required>
                                <option value="">Choose sport...</option>
                                <?php foreach ($sports as $sport): ?>
                                <option value="<?php echo htmlspecialchars($sport); ?>"><?php echo htmlspecialchars($sport); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="price" class="form-label">Price (Rs.)</label>
                            <input type="number" class="form-control" id="price" name="price" min="0" step="0.01" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Days</label>
                            <div class="row">
                                <?php foreach ($days as $day_num => $day_name): ?>
                                <div class="col-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="day_<?php echo $day_num; ?>" 
                                               name="days[]" value="<?php echo $day_num; ?>">
                                        <label class="form-check-label" for="day_<?php echo $day_num; ?>">
                                            <?php echo $day_name; ?>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Time Slot</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Slot Modal -->
    <div class="modal fade" id="editSlotModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Time Slot</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_slot">
                        <input type="hidden" name="slot_id" id="edit_slot_id">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_start_time" class="form-label">Start Time</label>
                                    <input type="time" class="form-control" id="edit_start_time" name="start_time" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_end_time" class="form-label">End Time</label>
                                    <input type="time" class="form-control" id="edit_end_time" name="end_time" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="edit_sport" class="form-label">Sport</label>
                            <select class="form-select" id="edit_sport" name="sport" required>
                                <option value="">Choose sport...</option>
                                <?php foreach ($sports as $sport): ?>
                                <option value="<?php echo htmlspecialchars($sport); ?>"><?php echo htmlspecialchars($sport); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="edit_price" class="form-label">Price (Rs.)</label>
                            <input type="number" class="form-control" id="edit_price" name="price" min="0" step="0.01" required>
                        </div>

                        <div class="mb-3">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-select" id="edit_status" name="status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Time Slot</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editSlot(id, startTime, endTime, sport, price, status) {
            document.getElementById('edit_slot_id').value = id;
            document.getElementById('edit_start_time').value = startTime;
            document.getElementById('edit_end_time').value = endTime;
            document.getElementById('edit_sport').value = sport;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_status').value = status;
            
            new bootstrap.Modal(document.getElementById('editSlotModal')).show();
        }
    </script>
</body>
</html>
