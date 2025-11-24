<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole(['CentreManager']);

$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_centre') {
        $centre_id = $_POST['centre_id'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $facilities = trim($_POST['facilities'] ?? '');
        $capacity = intval($_POST['capacity'] ?? 0);
        $price_per_slot = floatval($_POST['price_per_slot'] ?? 0);
        $status = $_POST['status'] ?? '';
        
        if (empty($centre_id) || empty($name) || empty($location)) {
            $error_message = 'Please fill in all required fields.';
        } else {
            try {
                $query = "UPDATE indoor_centres SET 
                         name = ?, location = ?, facilities = ?, 
                         capacity = ?, price_per_slot = ?, status = ?
                         WHERE centre_id = ?";
                
                $stmt = $db->prepare($query);
                $stmt->execute([
                    $name, $location, $facilities, $capacity,
                    $price_per_slot, $status, $centre_id
                ]);
                
                $success_message = 'Centre settings updated successfully!';
            } catch (Exception $e) {
                $error_message = 'Error updating centre: ' . $e->getMessage();
            }
        }
    }
}

// Get all centres
$centres_query = "SELECT * FROM indoor_centres ORDER BY name";
$centres_stmt = $db->prepare($centres_query);
$centres_stmt->execute();
$centres = $centres_stmt->fetchAll(PDO::FETCH_ASSOC);

$user_name = getUserName();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centre Settings - Indoor Hub</title>
    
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
                    <h2><i class="fas fa-cog me-2"></i>Centre Settings</h2>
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

                <!-- Centres List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Manage Centres</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($centres)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No centres found</h5>
                                <p class="text-muted">Add a new centre to get started.</p>
                                <a href="add_centre.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add New Centre
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Centre Name</th>
                                            <th>Location</th>
                                            <th>Capacity</th>
                                            <th>Price/Slot</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($centres as $centre): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($centre['name']); ?></strong>
                                                    <?php if (!empty($centre['facilities'])): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($centre['facilities'], 0, 50)); ?>...</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($centre['location']); ?></td>
                                                <td><?php echo $centre['capacity']; ?> people</td>
                                                <td>Rs. <?php echo number_format($centre['price_per_slot'], 2); ?></td>
                                                <td>
                                                    <?php echo getStatusBadge($centre['status']); ?>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-primary" 
                                                            onclick="editCentre(<?php echo htmlspecialchars(json_encode($centre)); ?>)">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </button>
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

    <!-- Edit Centre Modal -->
    <div class="modal fade" id="editCentreModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Centre</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_centre">
                        <input type="hidden" name="centre_id" id="edit_centre_id">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_name" class="form-label">Centre Name *</label>
                                <input type="text" class="form-control" id="edit_name" name="name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_location" class="form-label">Location *</label>
                                <input type="text" class="form-control" id="edit_location" name="location" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_facilities" class="form-label">Facilities</label>
                            <textarea class="form-control" id="edit_facilities" name="facilities" rows="3"></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="edit_capacity" class="form-label">Capacity</label>
                                <input type="number" class="form-control" id="edit_capacity" name="capacity" min="1">
                            </div>
                            <div class="col-md-4">
                                <label for="edit_price_per_slot" class="form-label">Price per Slot (Rs.)</label>
                                <input type="number" class="form-control" id="edit_price_per_slot" name="price_per_slot" min="0" step="0.01">
                            </div>
                            <div class="col-md-4">
                                <label for="edit_status" class="form-label">Status</label>
                                <select class="form-select" id="edit_status" name="status">
                                    <option value="Open">Open</option>
                                    <option value="Closed">Closed</option>
                                    <option value="Maintenance">Maintenance</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Centre
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function editCentre(centre) {
            document.getElementById('edit_centre_id').value = centre.centre_id;
            document.getElementById('edit_name').value = centre.name;
            document.getElementById('edit_location').value = centre.location;
            document.getElementById('edit_facilities').value = centre.facilities || '';
            document.getElementById('edit_capacity').value = centre.capacity;
            document.getElementById('edit_price_per_slot').value = centre.price_per_slot;
            document.getElementById('edit_status').value = centre.status;
            
            const modal = new bootstrap.Modal(document.getElementById('editCentreModal'));
            modal.show();
        }
    </script>
</body>
</html>
