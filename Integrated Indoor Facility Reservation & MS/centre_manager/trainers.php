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

// Get all trainers for this centre
$trainers_query = "SELECT t.*, u.name, u.email, u.phone, u.status
                  FROM trainers t
                  JOIN users u ON t.trainer_id = u.user_id
                  WHERE t.centre_id = :centre_id
                  ORDER BY u.name";
$stmt = $db->prepare($trainers_query);
$stmt->bindParam(':centre_id', $centre_id);
$stmt->execute();
$trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle trainer status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $trainer_id = $_POST['trainer_id'];
    $new_status = $_POST['status'];
    
    $update_query = "UPDATE users SET status = :status WHERE user_id = :trainer_id AND user_id IN (SELECT trainer_id FROM trainers WHERE centre_id = :centre_id)";
    $stmt = $db->prepare($update_query);
    $stmt->bindParam(':status', $new_status);
    $stmt->bindParam(':trainer_id', $trainer_id);
    $stmt->bindParam(':centre_id', $centre_id);
    
    if ($stmt->execute()) {
        header("Location: trainers.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Trainers - Indoor Hub</title>
    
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
                        <h2><i class="fas fa-users me-2"></i>Manage Trainers</h2>
                        <p class="text-muted mb-0">Centre: <strong><?php echo htmlspecialchars($my_centre['name']); ?></strong></p>
                    </div>
                    <div>
                        <a href="add_trainer.php" class="btn btn-success me-2">
                            <i class="fas fa-plus me-2"></i>Add Trainer
                        </a>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>

                <!-- Trainers List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Trainers (<?php echo count($trainers); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($trainers)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-user-tie fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Trainers Yet</h5>
                                <p class="text-muted">Add trainers to your centre to offer professional coaching services.</p>
                                <a href="add_trainer.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add First Trainer
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($trainers as $trainer): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card h-100">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0"><?php echo htmlspecialchars($trainer['name']); ?></h6>
                                            <span class="badge bg-<?php echo $trainer['status'] == 'Active' ? 'success' : 'secondary'; ?>">
                                                <?php echo $trainer['status']; ?>
                                            </span>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-2">
                                                <span class="badge bg-info"><?php echo htmlspecialchars($trainer['specialization']); ?></span>
                                            </div>
                                            <p class="card-text">
                                                <small class="text-muted">
                                                    <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($trainer['email']); ?>
                                                </small>
                                                <br>
                                                <?php if ($trainer['phone']): ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($trainer['phone']); ?>
                                                </small>
                                                <br>
                                                <?php endif; ?>
                                                <?php if ($trainer['hourly_rate']): ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-money-bill me-1"></i>Rs. <?php echo number_format($trainer['hourly_rate']); ?>/hour
                                                </small>
                                                <?php endif; ?>
                                            </p>
                                            <?php if ($trainer['availability_schedule']): ?>
                                            <div class="mb-2">
                                                <small class="text-muted">
                                                    <strong>Availability:</strong><br>
                                                    <?php echo htmlspecialchars($trainer['availability_schedule']); ?>
                                                </small>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="card-footer d-flex justify-content-between">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $trainer['trainer_id']; ?>">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#statusModal<?php echo $trainer['trainer_id']; ?>">
                                                <i class="fas fa-toggle-on me-1"></i>Status
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Status Update Modal -->
                                    <div class="modal fade" id="statusModal<?php echo $trainer['trainer_id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-sm">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Update Status</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="" method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="trainer_id" value="<?php echo $trainer['trainer_id']; ?>">
                                                        <div class="mb-3">
                                                            <label for="status" class="form-label">Status</label>
                                                            <select class="form-select" name="status" required>
                                                                <option value="Active" <?php echo $trainer['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                                                                <option value="Inactive" <?php echo $trainer['status'] == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="update_status" class="btn btn-primary">Update</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Edit Modal -->
                                    <div class="modal fade" id="editModal<?php echo $trainer['trainer_id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Trainer Details</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <strong>Name:</strong> <?php echo htmlspecialchars($trainer['name']); ?>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <strong>Specialization:</strong> <?php echo htmlspecialchars($trainer['specialization']); ?>
                                                        </div>
                                                    </div>
                                                    <hr>
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <strong>Email:</strong> <?php echo htmlspecialchars($trainer['email']); ?>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <strong>Phone:</strong> <?php echo htmlspecialchars($trainer['phone'] ?: 'Not provided'); ?>
                                                        </div>
                                                    </div>
                                                    <hr>
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <strong>Hourly Rate:</strong> Rs. <?php echo number_format($trainer['hourly_rate'] ?: 0); ?>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <strong>Status:</strong> <?php echo $trainer['status']; ?>
                                                        </div>
                                                    </div>
                                                    <?php if ($trainer['availability_schedule']): ?>
                                                    <hr>
                                                    <strong>Availability Schedule:</strong>
                                                    <p><?php echo htmlspecialchars($trainer['availability_schedule']); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    <a href="edit_trainer.php?id=<?php echo $trainer['trainer_id']; ?>" class="btn btn-primary">
                                                        <i class="fas fa-edit me-1"></i>Edit Trainer
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
