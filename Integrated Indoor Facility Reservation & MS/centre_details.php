<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'config/database.php';

$centre_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : '';

if (!$centre_id) {
    header('Location: centres.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get centre details
$query = "SELECT * FROM indoor_centres WHERE centre_id = :centre_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':centre_id', $centre_id);
$stmt->execute();
$centre = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$centre) {
    header('Location: centres.php');
    exit;
}

// Get centre manager details
$query = "SELECT name, email, phone FROM users 
          WHERE user_id = :manager_id AND role = 'CentreManager'";
$stmt = $db->prepare($query);
$stmt->bindParam(':manager_id', $centre['manager_id']);
$stmt->execute();
$manager = $stmt->fetch(PDO::FETCH_ASSOC);

// Get trainers for this centre
$query = "SELECT t.*, u.name, u.email, u.phone 
          FROM trainers t 
          INNER JOIN users u ON t.trainer_id = u.user_id 
          WHERE t.centre_id = :centre_id AND u.status = 'Active'";
$stmt = $db->prepare($query);
$stmt->bindParam(':centre_id', $centre_id);
$stmt->execute();
$trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available time slots for today and next 7 days
$available_slots = [];
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime("+$i days"));
    
    $query = "SELECT s.start_time, s.end_time FROM bookings b
              JOIN slots s ON b.slot_id = s.slot_id
              WHERE s.centre_id = :centre_id AND s.date = :date 
              AND b.status IN ('Confirmed', 'Pending')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':centre_id', $centre_id);
    $stmt->bindParam(':date', $date);
    $stmt->execute();
    $booked_times = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $all_slots = [];
    for ($hour = 8; $hour <= 21; $hour++) {
        $slot_start = sprintf('%02d:00:00', $hour);
        $slot_end = sprintf('%02d:00:00', $hour + 1);
        $time_slot = sprintf('%02d:00-%02d:00', $hour, $hour + 1);

        $conflict = false;
        foreach ($booked_times as $b) {
            if (!(strtotime($slot_end) <= strtotime($b['start_time']) || strtotime($slot_start) >= strtotime($b['end_time']))) {
                $conflict = true;
                break;
            }
        }
        
        if (!$conflict) {
            $all_slots[] = $time_slot;
        }
    }
    $available_slots[$date] = $all_slots;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($centre['name']); ?> - Indoor Hub</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark header fixed-top">
<div class="container">
    <a class="navbar-brand" href="index.php">
        <i class="fas fa-home me-2"></i>Indoor Hub
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav me-auto">
            <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
            <li class="nav-item"><a class="nav-link" href="centres.php">Centres</a></li>
            <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
            <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
        </ul>
        <ul class="navbar-nav">
        <?php if (isLoggedIn()): ?>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                    <i class="fas fa-user me-1"></i><?php echo getUserName(); ?>
                </a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="<?php echo getUserRole(); ?>/dashboard.php">Dashboard</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                </ul>
            </li>
        <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a></li>
            <li class="nav-item"><a class="nav-link" href="register.php"><i class="fas fa-user-plus me-1"></i>Register</a></li>
        <?php endif; ?>
        </ul>
    </div>
</div>
</nav>

<div class="container" style="margin-top:100px; padding-bottom:50px;">
<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="centres.php">Centres</a></li>
        <li class="breadcrumb-item active"><?php echo htmlspecialchars($centre['name']); ?></li>
    </ol>
</nav>

<div class="row">
<div class="col-lg-8">
<!-- Centre Details -->
<div class="facility-card mb-4">
    <div class="position-relative">
        <img src="assets/images/centres/default.jpg" class="card-img-top" alt="<?php echo htmlspecialchars($centre['name']); ?>">
        <div class="price-tag"><?php echo formatCurrency($centre['price_per_slot']); ?> per slot</div>
        <div class="position-absolute top-0 start-0 m-3"><?php echo getStatusBadge($centre['status']); ?></div>
    </div>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h1 class="h2 mb-1"><?php echo htmlspecialchars($centre['name']); ?></h1>
                <p class="text-muted mb-0"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($centre['location']); ?></p>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-6"><p class="mb-1"><i class="fas fa-users me-2 text-primary"></i><strong>Capacity:</strong> <?php echo $centre['capacity']; ?> people</p></div>
            <div class="col-md-6"><p class="mb-1"><i class="fas fa-clock me-2 text-primary"></i><strong>Operating Hours:</strong> 8:00 AM - 10:00 PM</p></div>
        </div>
        <div class="mb-3">
            <h6 class="fw-bold mb-2">Available Facilities:</h6>
            <div class="facilities-tags">
                <?php 
                $facilities = explode(',', $centre['facilities']);
                foreach ($facilities as $facility): ?>
                    <span class="badge bg-light text-dark me-2 mb-1"><?php echo trim(htmlspecialchars($facility)); ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="mb-3">
            <h6 class="fw-bold mb-2">Description:</h6>
            <p class="text-muted"><?php echo htmlspecialchars($centre['description'] ?? 'A premium indoor sports facility.'); ?></p>
        </div>
    </div>
</div>

<!-- Trainers -->
<?php if(!empty($trainers)): ?>
<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0"><i class="fas fa-user-tie me-2"></i>Available Trainers</h5></div>
    <div class="card-body"><div class="row">
    <?php foreach($trainers as $trainer): ?>
        <div class="col-md-6 mb-3">
            <div class="trainer-card p-3 border rounded d-flex align-items-center">
                <i class="fas fa-user-circle fa-3x text-primary me-3"></i>
                <div>
                    <h6 class="mb-1"><?php echo htmlspecialchars($trainer['name']); ?></h6>
                    <p class="text-muted mb-1"><i class="fas fa-dumbbell me-1"></i><?php echo htmlspecialchars($trainer['specialization']); ?></p>
                    <p class="text-muted mb-0"><i class="fas fa-award me-1"></i><?php echo $trainer['experience_years']; ?> years experience</p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div></div>
</div>
<?php endif; ?>

<!-- Manager Contact -->
<?php if($manager): ?>
<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0"><i class="fas fa-address-book me-2"></i>Contact Information</h5></div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p class="mb-2"><i class="fas fa-user me-2 text-primary"></i><strong>Manager:</strong> <?php echo htmlspecialchars($manager['name']); ?></p>
                <p class="mb-2"><i class="fas fa-envelope me-2 text-primary"></i><strong>Email:</strong> <?php echo htmlspecialchars($manager['email']); ?></p>
            </div>
            <div class="col-md-6">
                <p class="mb-2"><i class="fas fa-phone me-2 text-primary"></i><strong>Phone:</strong> <?php echo htmlspecialchars($manager['phone']); ?></p>
                <p class="mb-2"><i class="fas fa-map-marker-alt me-2 text-primary"></i><strong>Address:</strong> <?php echo htmlspecialchars($centre['location']); ?></p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
</div>

<!-- Booking Sidebar -->
<div class="col-lg-4">
<div class="booking-sidebar">
<div class="card sticky-top" style="top:120px;">
<div class="card-header bg-primary text-white"><h5 class="mb-0"><i class="fas fa-calendar-plus me-2"></i>Book This Facility</h5></div>
<div class="card-body">
<?php if(isLoggedIn() && getUserRole() === 'RegisteredUser'): ?>
<form id="bookingForm" action="process_booking.php" method="POST">
    <input type="hidden" name="centre_id" value="<?php echo $centre_id; ?>">
    <div class="mb-3">
        <label for="booking_date" class="form-label">Select Date</label>
        <input type="date" class="form-control" id="booking_date" name="booking_date" min="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" required>
    </div>
    <div class="mb-3">
        <label for="time_slot" class="form-label">Available Time Slots</label>
        <select class="form-select" id="time_slot" name="time_slot" required>
            <option value="">Select a date first</option>
        </select>
    </div>
    <div class="mb-3">
        <label for="trainer_id" class="form-label">Select Trainer (Optional)</label>
        <select class="form-select" id="trainer_id" name="trainer_id">
            <option value="">No trainer needed</option>
            <?php foreach($trainers as $trainer): ?>
                <option value="<?php echo $trainer['trainer_id']; ?>"><?php echo htmlspecialchars($trainer['name']); ?> - <?php echo htmlspecialchars($trainer['specialization']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label for="special_requirements" class="form-label">Special Requirements</label>
        <textarea class="form-control" id="special_requirements" name="special_requirements" rows="3" placeholder="Any special requirements or notes..."></textarea>
    </div>
    <div class="booking-summary mb-3">
        <div class="d-flex justify-content-between"><span>Facility Fee:</span><span class="fw-bold"><?php echo formatCurrency($centre['price_per_slot']); ?></span></div>
        <div class="d-flex justify-content-between"><span>Trainer Fee:</span><span class="trainer-fee fw-bold">LKR 0</span></div>
        <hr>
        <div class="d-flex justify-content-between"><span class="fw-bold">Total:</span><span class="total-amount fw-bold text-primary"><?php echo formatCurrency($centre['price_per_slot']); ?></span></div>
    </div>
    <div class="d-grid">
        <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-credit-card me-2"></i>Proceed to Payment</button>
    </div>
</form>
<?php else: ?>
<div class="text-center">
    <i class="fas fa-sign-in-alt fa-3x text-info mb-3"></i>
    <h6>Login Required</h6>
    <p class="text-muted mb-3">Please login to book this facility.</p>
    <div class="d-grid gap-2">
        <a href="login.php" class="btn btn-primary"><i class="fas fa-sign-in-alt me-2"></i>Login</a>
        <a href="register.php" class="btn btn-outline-primary"><i class="fas fa-user-plus me-2"></i>Register</a>
    </div>
</div>
<?php endif; ?>
</div></div>
</div>

</div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const availableSlots = <?php echo json_encode($available_slots); ?>;
const facilityPrice = <?php echo $centre['price_per_slot']; ?>;

document.getElementById('booking_date').addEventListener('change', function() {
    const selectedDate = this.value;
    const timeSlotSelect = document.getElementById('time_slot');
    timeSlotSelect.innerHTML = '<option value="">Select time slot</option>';
    if (selectedDate && availableSlots[selectedDate]) {
        availableSlots[selectedDate].forEach(slot => {
            const option = document.createElement('option');
            option.value = slot;
            option.textContent = slot;
            timeSlotSelect.appendChild(option);
        });
    }
});

document.getElementById('trainer_id').addEventListener('change', function() {
    const trainerFee = this.value ? 1500 : 0;
    const totalAmount = facilityPrice + trainerFee;
    document.querySelector('.trainer-fee').textContent = 'LKR ' + trainerFee.toLocaleString();
    document.querySelector('.total-amount').textContent = 'LKR ' + totalAmount.toLocaleString();
});

<?php if ($action === 'book'): ?>
document.getElementById('booking_date').value = '<?php echo date('Y-m-d'); ?>';
document.getElementById('booking_date').dispatchEvent(new Event('change'));
<?php endif; ?>
</script>
</body>
</html>
