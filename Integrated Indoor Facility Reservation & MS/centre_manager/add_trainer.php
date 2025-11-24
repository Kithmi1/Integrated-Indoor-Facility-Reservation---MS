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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $specialization = trim($_POST['specialization']);
        $experience = (int)$_POST['experience'];
        $hourly_rate = (float)$_POST['hourly_rate'];
        $bio = trim($_POST['bio']);
        
        // Basic validation
        if (empty($name) || empty($email) || empty($phone) || empty($specialization)) {
            throw new Exception("Please fill in all required fields.");
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Please enter a valid email address.");
        }
        
        // Check if email already exists
        $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            throw new Exception("A user with this email already exists.");
        }
        
        // Create user account first
        $password = bin2hex(random_bytes(8)); // Generate random password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'Trainer')");
        $stmt->execute([$name, $email, $hashed_password]);
        $user_id = $db->lastInsertId();
        
        // Add trainer details
        $stmt = $db->prepare("
            INSERT INTO trainers (user_id, centre_id, phone, specialization, experience_years, hourly_rate, bio, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        $stmt->execute([$user_id, $centre_id, $phone, $specialization, $experience, $hourly_rate, $bio]);
        
        $message = "Trainer added successfully! Temporary password: $password (Please ask them to change it on first login)";
        
        // Clear form data
        $_POST = [];
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get sports available at this centre for specialization options
$stmt = $db->prepare("SELECT DISTINCT b.type FROM bookings b JOIN slots s ON b.slot_id = s.slot_id WHERE s.centre_id = ? ORDER BY b.type");
$stmt->execute([$centre_id]);
$sports = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Default sports if none found
if (empty($sports)) {
    $sports = ['Badminton', 'Basketball', 'Cricket', 'Football', 'Tennis', 'Volleyball'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Trainer - <?php echo htmlspecialchars($centre['name']); ?></title>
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
                        <a href="trainers.php" class="nav-link text-white">
                            <i class="fas fa-users me-2"></i>Trainers
                        </a>
                        <a href="add_trainer.php" class="nav-link text-white active">
                            <i class="fas fa-user-plus me-2"></i>Add Trainer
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
                            <h2><i class="fas fa-user-plus me-2"></i>Add New Trainer</h2>
                            <p class="text-muted">Add a new trainer to <?php echo htmlspecialchars($centre['name']); ?></p>
                        </div>
                        <a href="trainers.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Trainers
                        </a>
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

                    <!-- Add Trainer Form -->
                    <div class="row">
                        <div class="col-lg-8 mx-auto">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-user-plus me-2"></i>Trainer Information</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="row">
                                            <!-- Personal Information -->
                                            <div class="col-md-6">
                                                <h6 class="border-bottom pb-2 mb-3">Personal Information</h6>
                                                
                                                <div class="mb-3">
                                                    <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="name" name="name" 
                                                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                                    <input type="email" class="form-control" id="email" name="email" 
                                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                                    <div class="form-text">This will be used for login credentials</div>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" required>
                                                </div>
                                            </div>

                                            <!-- Professional Information -->
                                            <div class="col-md-6">
                                                <h6 class="border-bottom pb-2 mb-3">Professional Information</h6>
                                                
                                                <div class="mb-3">
                                                    <label for="specialization" class="form-label">Specialization <span class="text-danger">*</span></label>
                                                    <select class="form-select" id="specialization" name="specialization" required>
                                                        <option value="">Choose specialization...</option>
                                                        <?php foreach ($sports as $sport): ?>
                                                        <option value="<?php echo htmlspecialchars($sport); ?>" 
                                                                <?php echo (isset($_POST['specialization']) && $_POST['specialization'] === $sport) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($sport); ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                        <option value="General Fitness">General Fitness</option>
                                                        <option value="Other">Other</option>
                                                    </select>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="experience" class="form-label">Experience (Years)</label>
                                                    <input type="number" class="form-control" id="experience" name="experience" min="0" max="50"
                                                           value="<?php echo isset($_POST['experience']) ? $_POST['experience'] : '0'; ?>">
                                                </div>

                                                <div class="mb-3">
                                                    <label for="hourly_rate" class="form-label">Hourly Rate (Rs.)</label>
                                                    <input type="number" class="form-control" id="hourly_rate" name="hourly_rate" 
                                                           min="0" step="0.01" value="<?php echo isset($_POST['hourly_rate']) ? $_POST['hourly_rate'] : '500'; ?>">
                                                    <div class="form-text">Leave as 0 if not applicable</div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Bio -->
                                        <div class="row">
                                            <div class="col-12">
                                                <h6 class="border-bottom pb-2 mb-3">Additional Information</h6>
                                                
                                                <div class="mb-3">
                                                    <label for="bio" class="form-label">Bio/Description</label>
                                                    <textarea class="form-control" id="bio" name="bio" rows="4" 
                                                              placeholder="Enter trainer's bio, certifications, achievements, etc."><?php echo isset($_POST['bio']) ? htmlspecialchars($_POST['bio']) : ''; ?></textarea>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Submit Button -->
                                        <div class="row">
                                            <div class="col-12">
                                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                                    <button type="reset" class="btn btn-secondary me-md-2">
                                                        <i class="fas fa-undo me-2"></i>Reset Form
                                                    </button>
                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="fas fa-save me-2"></i>Add Trainer
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Important Notes -->
                    <div class="row mt-4">
                        <div class="col-lg-8 mx-auto">
                            <div class="card border-warning">
                                <div class="card-header bg-warning text-dark">
                                    <h6><i class="fas fa-exclamation-triangle me-2"></i>Important Notes</h6>
                                </div>
                                <div class="card-body">
                                    <ul class="mb-0">
                                        <li>A temporary password will be generated automatically for the trainer</li>
                                        <li>Please ask the trainer to change their password on first login</li>
                                        <li>The trainer will have access to their training session management</li>
                                        <li>You can edit trainer details anytime from the Trainers page</li>
                                        <li>Trainers can be deactivated if needed without deleting their data</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
