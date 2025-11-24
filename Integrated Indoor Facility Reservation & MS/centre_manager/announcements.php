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

// Create announcements table if it doesn't exist
try {
    $create_announcements = "CREATE TABLE IF NOT EXISTS announcements (
        announcement_id INT PRIMARY KEY AUTO_INCREMENT,
        centre_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        announcement_type ENUM('General', 'Maintenance', 'Event', 'Promotion', 'Emergency') DEFAULT 'General',
        priority ENUM('Low', 'Medium', 'High', 'Urgent') DEFAULT 'Medium',
        is_active TINYINT(1) DEFAULT 1,
        start_date DATE,
        end_date DATE,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE CASCADE
    )";
    $db->exec($create_announcements);
} catch (PDOException $e) {
    // Table might already exist
}

$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $title = trim($_POST['title']);
                $announcement_message = trim($_POST['message']);
                $type = $_POST['announcement_type'];
                $priority = $_POST['priority'];
                $start_date = $_POST['start_date'] ?: null;
                $end_date = $_POST['end_date'] ?: null;
                
                if ($title && $announcement_message) {
                    $insert_query = "INSERT INTO announcements (centre_id, title, message, announcement_type, priority, start_date, end_date, created_by) 
                                   VALUES (:centre_id, :title, :message, :type, :priority, :start_date, :end_date, :created_by)";
                    $stmt = $db->prepare($insert_query);
                    $stmt->bindParam(':centre_id', $centre_id);
                    $stmt->bindParam(':title', $title);
                    $stmt->bindParam(':message', $announcement_message);
                    $stmt->bindParam(':type', $type);
                    $stmt->bindParam(':priority', $priority);
                    $stmt->bindParam(':start_date', $start_date);
                    $stmt->bindParam(':end_date', $end_date);
                    $stmt->bindParam(':created_by', $user_id);
                    
                    if ($stmt->execute()) {
                        $message = 'Announcement created successfully!';
                        $message_type = 'success';
                    } else {
                        $message = 'Failed to create announcement.';
                        $message_type = 'danger';
                    }
                } else {
                    $message = 'Please fill in all required fields.';
                    $message_type = 'warning';
                }
                break;
                
            case 'toggle':
                $announcement_id = $_POST['announcement_id'];
                $is_active = $_POST['is_active'] == '1' ? 0 : 1;
                
                $toggle_query = "UPDATE announcements SET is_active = :is_active WHERE announcement_id = :id AND centre_id = :centre_id";
                $stmt = $db->prepare($toggle_query);
                $stmt->bindParam(':is_active', $is_active);
                $stmt->bindParam(':id', $announcement_id);
                $stmt->bindParam(':centre_id', $centre_id);
                
                if ($stmt->execute()) {
                    $message = 'Announcement ' . ($is_active ? 'activated' : 'deactivated') . ' successfully!';
                    $message_type = 'success';
                }
                break;
                
            case 'delete':
                $announcement_id = $_POST['announcement_id'];
                
                $delete_query = "DELETE FROM announcements WHERE announcement_id = :id AND centre_id = :centre_id";
                $stmt = $db->prepare($delete_query);
                $stmt->bindParam(':id', $announcement_id);
                $stmt->bindParam(':centre_id', $centre_id);
                
                if ($stmt->execute()) {
                    $message = 'Announcement deleted successfully!';
                    $message_type = 'success';
                }
                break;
        }
    }
}

// Get all announcements for this centre
$announcements_query = "SELECT a.*, u.name as created_by_name 
                       FROM announcements a 
                       JOIN users u ON a.created_by = u.user_id 
                       WHERE a.centre_id = :centre_id 
                       ORDER BY a.created_at DESC";
$stmt = $db->prepare($announcements_query);
$stmt->bindParam(':centre_id', $centre_id);
$stmt->execute();
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get active announcements count
$active_count_query = "SELECT COUNT(*) as count FROM announcements WHERE centre_id = :centre_id AND is_active = 1";
$stmt = $db->prepare($active_count_query);
$stmt->bindParam(':centre_id', $centre_id);
$stmt->execute();
$active_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements - Indoor Hub</title>
    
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
                        <h2><i class="fas fa-bullhorn me-2"></i>Manage Announcements</h2>
                        <p class="text-muted mb-0">Centre: <strong><?php echo htmlspecialchars($my_centre['name']); ?></strong></p>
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

                <!-- Summary -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h3><?php echo count($announcements); ?></h3>
                                <p class="mb-0">Total Announcements</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $active_count; ?></h3>
                                <p class="mb-0">Active Announcements</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h3><?php echo count($announcements) - $active_count; ?></h3>
                                <p class="mb-0">Inactive Announcements</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Add New Announcement -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-plus me-2"></i>Create New Announcement</h5>
                    </div>
                    <div class="card-body">
                        <form action="" method="POST">
                            <input type="hidden" name="action" value="add">
                            <div class="row">
                                <div class="col-md-8">
                                    <label for="title" class="form-label">Title</label>
                                    <input type="text" class="form-control" id="title" name="title" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="announcement_type" class="form-label">Type</label>
                                    <select class="form-select" id="announcement_type" name="announcement_type" required>
                                        <option value="General">General</option>
                                        <option value="Maintenance">Maintenance</option>
                                        <option value="Event">Event</option>
                                        <option value="Promotion">Promotion</option>
                                        <option value="Emergency">Emergency</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select class="form-select" id="priority" name="priority" required>
                                        <option value="Low">Low</option>
                                        <option value="Medium" selected>Medium</option>
                                        <option value="High">High</option>
                                        <option value="Urgent">Urgent</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="start_date" class="form-label">Start Date (Optional)</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date">
                                </div>
                                <div class="col-md-4">
                                    <label for="end_date" class="form-label">End Date (Optional)</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="message" class="form-label">Message</label>
                                <textarea class="form-control" id="message" name="message" rows="4" required placeholder="Enter your announcement message..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-bullhorn me-2"></i>Create Announcement
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Announcements List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>All Announcements</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($announcements)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Announcements Yet</h5>
                                <p class="text-muted">Create your first announcement using the form above.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($announcements as $announcement): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100 <?php echo $announcement['is_active'] ? '' : 'opacity-75'; ?>">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <div>
                                                <span class="badge bg-<?php echo $announcement['announcement_type'] == 'Emergency' ? 'danger' : ($announcement['announcement_type'] == 'Promotion' ? 'success' : 'primary'); ?>">
                                                    <?php echo htmlspecialchars($announcement['announcement_type']); ?>
                                                </span>
                                                <span class="badge bg-<?php echo $announcement['priority'] == 'Urgent' ? 'danger' : ($announcement['priority'] == 'High' ? 'warning' : 'secondary'); ?>">
                                                    <?php echo htmlspecialchars($announcement['priority']); ?>
                                                </span>
                                            </div>
                                            <span class="badge bg-<?php echo $announcement['is_active'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $announcement['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </div>
                                        <div class="card-body">
                                            <h6 class="card-title"><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                            <p class="card-text"><?php echo htmlspecialchars($announcement['message']); ?></p>
                                            <?php if ($announcement['start_date'] || $announcement['end_date']): ?>
                                            <div class="mb-2">
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php if ($announcement['start_date']): ?>
                                                        From: <?php echo date('M j, Y', strtotime($announcement['start_date'])); ?>
                                                    <?php endif; ?>
                                                    <?php if ($announcement['end_date']): ?>
                                                        To: <?php echo date('M j, Y', strtotime($announcement['end_date'])); ?>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                            <?php endif; ?>
                                            <small class="text-muted">
                                                Created by <?php echo htmlspecialchars($announcement['created_by_name']); ?> 
                                                on <?php echo date('M j, Y g:i A', strtotime($announcement['created_at'])); ?>
                                            </small>
                                        </div>
                                        <div class="card-footer d-flex justify-content-between">
                                            <form action="" method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="announcement_id" value="<?php echo $announcement['announcement_id']; ?>">
                                                <input type="hidden" name="is_active" value="<?php echo $announcement['is_active']; ?>">
                                                <button type="submit" class="btn btn-sm btn-<?php echo $announcement['is_active'] ? 'warning' : 'success'; ?>">
                                                    <i class="fas fa-<?php echo $announcement['is_active'] ? 'pause' : 'play'; ?> me-1"></i>
                                                    <?php echo $announcement['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                            </form>
                                            <form action="" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this announcement?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="announcement_id" value="<?php echo $announcement['announcement_id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash me-1"></i>Delete
                                                </button>
                                            </form>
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
