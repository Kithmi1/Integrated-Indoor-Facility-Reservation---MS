<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

requireRole(['Administrator']);

$database = new Database();
$db = $database->getConnection();

// Handle centre actions
$message = '';
$message_type = '';

if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'toggle_status':
                $centre_id = (int)$_POST['centre_id'];
                $new_status = $_POST['current_status'] === 'Open' ? 'Closed' : 'Open';
                
                $query = "UPDATE indoor_centres SET status = :status WHERE centre_id = :centre_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':status', $new_status);
                $stmt->bindParam(':centre_id', $centre_id);
                
                if ($stmt->execute()) {
                    $message = "Centre status updated successfully!";
                    $message_type = 'success';
                } else {
                    $message = "Error updating centre status.";
                    $message_type = 'danger';
                }
                break;
                
            case 'add_centre':
                $name = $_POST['name'];
                $location = $_POST['location'];
                $capacity = (int)$_POST['capacity'];
                $facilities = $_POST['facilities'];
                $price_per_slot = (float)$_POST['price_per_slot'];
                $manager_id = $_POST['manager_id'] ? (int)$_POST['manager_id'] : null;
                
                $query = "INSERT INTO indoor_centres (name, location, capacity, facilities, price_per_slot, manager_id, status) 
                         VALUES (:name, :location, :capacity, :facilities, :price_per_slot, :manager_id, 'Open')";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':location', $location);
                $stmt->bindParam(':capacity', $capacity);
                $stmt->bindParam(':facilities', $facilities);
                $stmt->bindParam(':price_per_slot', $price_per_slot);
                $stmt->bindParam(':manager_id', $manager_id);
                
                if ($stmt->execute()) {
                    $message = "Centre added successfully!";
                    $message_type = 'success';
                } else {
                    $message = "Error adding centre.";
                    $message_type = 'danger';
                }
                break;
        }
    }
}

// Get all centres with manager details
$query = "SELECT ic.*, u.name as manager_name 
          FROM indoor_centres ic 
          LEFT JOIN users u ON ic.manager_id = u.user_id 
          ORDER BY ic.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$centres = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get centre managers for dropdown
$managers_query = "SELECT user_id, name FROM users WHERE role = 'CentreManager' AND status = 'Active'";
$managers_stmt = $db->prepare($managers_query);
$managers_stmt->execute();
$managers = $managers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get centre statistics
$stats_query = "SELECT 
    COUNT(*) as total_centres,
    SUM(CASE WHEN status = 'Open' THEN 1 ELSE 0 END) as open_centres,
    SUM(CASE WHEN status = 'Closed' THEN 1 ELSE 0 END) as closed_centres,
    SUM(CASE WHEN status = 'Maintenance' THEN 1 ELSE 0 END) as maintenance_centres,
    AVG(price_per_slot) as avg_price
    FROM indoor_centres";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centres Management - Indoor Hub Admin</title>
    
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
                <i class="fas fa-user-shield me-2"></i>Admin Panel
            </h4>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="users.php">
                    <i class="fas fa-users"></i>Users Management
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="centres.php">
                    <i class="fas fa-building"></i>Centres Management
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="bookings.php">
                    <i class="fas fa-calendar-check"></i>Bookings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="reports.php">
                    <i class="fas fa-chart-bar"></i>Reports
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="feedback.php">
                    <i class="fas fa-comments"></i>Feedback
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="settings.php">
                    <i class="fas fa-cog"></i>Settings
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
            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-building me-2"></i>Centres Management</h2>
                        <div>
                            <button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#addCentreModal">
                                <i class="fas fa-plus me-2"></i>Add New Centre
                            </button>
                            <a href="../index.php" class="btn btn-outline-primary">
                                <i class="fas fa-home me-2"></i>Back to Site
                            </a>
                        </div>
                    </div>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['total_centres']; ?></h4>
                                            <p class="mb-0">Total Centres</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-building fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['open_centres']; ?></h4>
                                            <p class="mb-0">Open Centres</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-door-open fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-danger text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['closed_centres']; ?></h4>
                                            <p class="mb-0">Closed Centres</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-door-closed fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4>Rs. <?php echo number_format($stats['avg_price'], 0); ?></h4>
                                            <p class="mb-0">Avg. Price/Slot</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-rupee-sign fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Centres Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-table me-2"></i>All Centres</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Location</th>
                                            <th>Capacity</th>
                                            <th>Price/Slot</th>
                                            <th>Manager</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($centres as $centre): ?>
                                            <tr>
                                                <td><?php echo $centre['centre_id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($centre['name']); ?></strong>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($centre['facilities']); ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($centre['location']); ?></td>
                                                <td><?php echo $centre['capacity']; ?> people</td>
                                                <td>Rs. <?php echo number_format($centre['price_per_slot'], 2); ?></td>
                                                <td><?php echo htmlspecialchars($centre['manager_name'] ?? 'Not Assigned'); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $centre['status'] === 'Open' ? 'success' : 
                                                            ($centre['status'] === 'Closed' ? 'danger' : 'warning'); 
                                                    ?>">
                                                        <?php echo $centre['status']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="action" value="toggle_status">
                                                            <input type="hidden" name="centre_id" value="<?php echo $centre['centre_id']; ?>">
                                                            <input type="hidden" name="current_status" value="<?php echo $centre['status']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-<?php echo $centre['status'] === 'Open' ? 'warning' : 'success'; ?>" 
                                                                    onclick="return confirm('Are you sure you want to <?php echo $centre['status'] === 'Open' ? 'close' : 'open'; ?> this centre?')">
                                                                <i class="fas fa-<?php echo $centre['status'] === 'Open' ? 'pause' : 'play'; ?>"></i>
                                                            </button>
                                                        </form>
                                                        
                                                        <a href="../centre_details.php?id=<?php echo $centre['centre_id']; ?>" class="btn btn-sm btn-info">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        
                                        <?php if (empty($centres)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center">No centres found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Centre Modal -->
    <div class="modal fade" id="addCentreModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Centre</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_centre">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Centre Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="capacity" class="form-label">Capacity *</label>
                                    <input type="number" class="form-control" id="capacity" name="capacity" min="1" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="location" class="form-label">Location *</label>
                            <input type="text" class="form-control" id="location" name="location" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="facilities" class="form-label">Facilities</label>
                            <textarea class="form-control" id="facilities" name="facilities" rows="3" 
                                      placeholder="e.g., Basketball, Volleyball, Air Conditioning"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="price_per_slot" class="form-label">Price per Slot (Rs.) *</label>
                                    <input type="number" class="form-control" id="price_per_slot" name="price_per_slot" 
                                           step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="manager_id" class="form-label">Assign Manager</label>
                                    <select class="form-select" id="manager_id" name="manager_id">
                                        <option value="">Select Manager (Optional)</option>
                                        <?php foreach ($managers as $manager): ?>
                                            <option value="<?php echo $manager['user_id']; ?>">
                                                <?php echo htmlspecialchars($manager['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Centre</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
