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

// Create feedback table if it doesn't exist
try {
    $create_feedback = "CREATE TABLE IF NOT EXISTS feedback (
        feedback_id INT PRIMARY KEY AUTO_INCREMENT,
        centre_id INT NOT NULL,
        user_id INT NOT NULL,
        rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        comment TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
    )";
    $db->exec($create_feedback);
} catch (PDOException $e) {
    // Table might already exist
}

// Get all feedback for this centre
$feedback_query = "SELECT f.*, u.name as user_name, u.email as user_email 
                  FROM feedback f 
                  JOIN users u ON f.user_id = u.user_id 
                  WHERE f.centre_id = :centre_id 
                  ORDER BY f.created_at DESC";
$stmt = $db->prepare($feedback_query);
$stmt->bindParam(':centre_id', $centre_id);
$stmt->execute();
$feedback_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate average rating
$avg_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_feedback FROM feedback WHERE centre_id = :centre_id";
$stmt = $db->prepare($avg_query);
$stmt->bindParam(':centre_id', $centre_id);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
$avg_rating = $stats['avg_rating'] ? round($stats['avg_rating'], 1) : 0;
$total_feedback = $stats['total_feedback'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Management - Indoor Hub</title>
    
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
                        <h2><i class="fas fa-comments me-2"></i>Feedback Management</h2>
                        <p class="text-muted mb-0">Centre: <strong><?php echo htmlspecialchars($my_centre['name']); ?></strong></p>
                    </div>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <!-- Feedback Summary -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $total_feedback; ?></h3>
                                <p class="mb-0">Total Feedback</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $avg_rating; ?> <i class="fas fa-star"></i></h3>
                                <p class="mb-0">Average Rating</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $avg_rating >= 4 ? 'Excellent' : ($avg_rating >= 3 ? 'Good' : 'Needs Improvement'); ?></h3>
                                <p class="mb-0">Overall Rating</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Feedback List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>All Feedback</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($feedback_list)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Feedback Yet</h5>
                                <p class="text-muted">Feedback from customers will appear here once they start reviewing your centre.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Customer</th>
                                            <th>Rating</th>
                                            <th>Comment</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($feedback_list as $feedback): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($feedback['user_name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($feedback['user_email']); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                    <?php endfor; ?>
                                                    <br>
                                                    <small class="text-muted"><?php echo $feedback['rating']; ?>/5</small>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="max-width: 300px;">
                                                    <?php if ($feedback['comment']): ?>
                                                        <p class="mb-0"><?php echo htmlspecialchars($feedback['comment']); ?></p>
                                                    <?php else: ?>
                                                        <em class="text-muted">No comment provided</em>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php echo date('M j, Y', strtotime($feedback['created_at'])); ?>
                                                    <br>
                                                    <?php echo date('g:i A', strtotime($feedback['created_at'])); ?>
                                                </small>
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

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
