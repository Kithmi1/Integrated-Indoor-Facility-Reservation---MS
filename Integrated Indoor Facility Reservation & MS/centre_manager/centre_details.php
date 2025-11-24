<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole(['CentreManager']);

$user_id = getUserId();
$database = new Database();
$db = $database->getConnection();

// Get centre manager's centre
$centre_query = "SELECT * FROM indoor_centres WHERE manager_id = :manager_id";
$centre_stmt = $db->prepare($centre_query);
$centre_stmt->bindParam(':manager_id', $user_id);
$centre_stmt->execute();
$my_centre = $centre_stmt->fetch(PDO::FETCH_ASSOC);

if (!$my_centre) {
    header('Location: dashboard.php');
    exit();
}

$centre_id = $my_centre['centre_id'];
$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $location = trim($_POST['location']);
    $capacity = (int)$_POST['capacity'];
    $facilities = trim($_POST['facilities']);
    $price_per_slot = (float)$_POST['price_per_slot'];
    $status = $_POST['status'];
    
    if ($name && $location && $capacity > 0 && $price_per_slot > 0) {
        $update_query = "UPDATE indoor_centres 
                        SET name = :name, location = :location, capacity = :capacity, 
                            facilities = :facilities, price_per_slot = :price_per_slot, 
                            status = :status, updated_at = NOW()
                        WHERE centre_id = :centre_id";
        
        $stmt = $db->prepare($update_query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':location', $location);
        $stmt->bindParam(':capacity', $capacity);
        $stmt->bindParam(':facilities', $facilities);
        $stmt->bindParam(':price_per_slot', $price_per_slot);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':centre_id', $centre_id);
        
        if ($stmt->execute()) {
            $message = 'Centre details updated successfully!';
            $message_type = 'success';
            // Refresh centre data
            $centre_stmt->execute();
            $my_centre = $centre_stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $message = 'Failed to update centre details.';
            $message_type = 'danger';
        }
    } else {
        $message = 'Please fill in all required fields with valid values.';
        $message_type = 'warning';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Centre Details - Indoor Hub</title>
    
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
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-dashboard me-1"></i>Dashboard
                </a>
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user me-1"></i><?php echo htmlspecialchars(getUserName()); ?>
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
                    <div>
                        <h2><i class="fas fa-edit me-2"></i>Edit Centre Details</h2>
                        <p class="text-muted mb-0">Centre ID: <strong>#<?php echo $centre_id; ?></strong></p>
                    </div>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-lg-8">
                        <!-- Edit Form -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-building me-2"></i>Centre Information</h5>
                            </div>
                            <div class="card-body">
                                <form action="" method="POST">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="name" class="form-label">Centre Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($my_centre['name']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                                <select class="form-select" id="status" name="status" required>
                                                    <option value="Open" <?php echo $my_centre['status'] == 'Open' ? 'selected' : ''; ?>>Open</option>
                                                    <option value="Maintenance" <?php echo $my_centre['status'] == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                                    <option value="Closed" <?php echo $my_centre['status'] == 'Closed' ? 'selected' : ''; ?>>Closed</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="location" class="form-label">Location <span class="text-danger">*</span></label>
                                        <textarea class="form-control" id="location" name="location" rows="2" required><?php echo htmlspecialchars($my_centre['location']); ?></textarea>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="capacity" class="form-label">Capacity (people) <span class="text-danger">*</span></label>
                                                <input type="number" class="form-control" id="capacity" name="capacity" value="<?php echo $my_centre['capacity']; ?>" min="1" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="price_per_slot" class="form-label">Price per Slot (Rs.) <span class="text-danger">*</span></label>
                                                <input type="number" class="form-control" id="price_per_slot" name="price_per_slot" value="<?php echo $my_centre['price_per_slot']; ?>" step="0.01" min="0" required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="facilities" class="form-label">Facilities Available</label>
                                        <textarea class="form-control" id="facilities" name="facilities" rows="3" placeholder="e.g., Basketball, Volleyball, Badminton, Air Conditioning, Parking"><?php echo htmlspecialchars($my_centre['facilities']); ?></textarea>
                                        <div class="form-text">List all facilities and amenities available at your centre.</div>
                                    </div>

                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Update Centre Details
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <!-- Centre Summary -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Current Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <strong>Centre Name:</strong>
                                    <p class="mb-2"><?php echo htmlspecialchars($my_centre['name']); ?></p>
                                </div>

                                <div class="mb-3">
                                    <strong>Status:</strong>
                                    <br>
                                    <span class="badge bg-<?php echo $my_centre['status'] == 'Open' ? 'success' : ($my_centre['status'] == 'Maintenance' ? 'warning' : 'danger'); ?>">
                                        <?php echo $my_centre['status']; ?>
                                    </span>
                                </div>

                                <div class="mb-3">
                                    <strong>Location:</strong>
                                    <p class="mb-2"><?php echo htmlspecialchars($my_centre['location']); ?></p>
                                </div>

                                <div class="mb-3">
                                    <strong>Capacity:</strong>
                                    <p class="mb-2"><?php echo $my_centre['capacity']; ?> people</p>
                                </div>

                                <div class="mb-3">
                                    <strong>Price per Slot:</strong>
                                    <p class="mb-2">Rs. <?php echo number_format($my_centre['price_per_slot'], 2); ?></p>
                                </div>

                                <?php if ($my_centre['facilities']): ?>
                                <div class="mb-3">
                                    <strong>Facilities:</strong>
                                    <p class="mb-2"><?php echo htmlspecialchars($my_centre['facilities']); ?></p>
                                </div>
                                <?php endif; ?>

                                <div class="mb-3">
                                    <strong>Created:</strong>
                                    <p class="mb-2"><?php echo date('M j, Y', strtotime($my_centre['created_at'])); ?></p>
                                </div>

                                <div class="mb-0">
                                    <strong>Last Updated:</strong>
                                    <p class="mb-0"><?php echo date('M j, Y g:i A', strtotime($my_centre['updated_at'])); ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="upload_photos.php" class="btn btn-outline-primary">
                                        <i class="fas fa-camera me-2"></i>Upload Photos
                                    </a>
                                    <a href="manage_slots.php" class="btn btn-outline-info">
                                        <i class="fas fa-clock me-2"></i>Manage Time Slots
                                    </a>
                                    <a href="bookings.php" class="btn btn-outline-success">
                                        <i class="fas fa-calendar-check me-2"></i>View Bookings
                                    </a>
                                    <a href="feedback.php" class="btn btn-outline-warning">
                                        <i class="fas fa-comments me-2"></i>View Feedback
                                    </a>
                                </div>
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
