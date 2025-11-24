<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

requireRole(['Administrator']);

$database = new Database();
$db = $database->getConnection();

// Handle feedback status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_status':
                $feedback_id = $_POST['feedback_id'];
                $status = $_POST['status'];
                
                $update_query = "UPDATE feedback SET status = :status WHERE feedback_id = :feedback_id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(':status', $status);
                $update_stmt->bindParam(':feedback_id', $feedback_id);
                
                if ($update_stmt->execute()) {
                    $success_message = "Feedback status updated successfully!";
                } else {
                    $error_message = "Error updating feedback status.";
                }
                break;
                
            case 'add_response':
                $feedback_id = $_POST['feedback_id'];
                $response = $_POST['admin_response'];
                
                $response_query = "UPDATE feedback SET admin_response = :response, status = 'Responded', responded_at = NOW() WHERE feedback_id = :feedback_id";
                $response_stmt = $db->prepare($response_query);
                $response_stmt->bindParam(':response', $response);
                $response_stmt->bindParam(':feedback_id', $feedback_id);
                
                if ($response_stmt->execute()) {
                    $success_message = "Response added successfully!";
                } else {
                    $error_message = "Error adding response.";
                }
                break;
        }
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$rating_filter = isset($_GET['rating']) ? $_GET['rating'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build feedback query
$feedback_query = "SELECT f.*, u.name as user_name, u.email as user_email, ic.name as centre_name 
                   FROM feedback f
                   LEFT JOIN users u ON f.user_id = u.user_id
                   LEFT JOIN indoor_centres ic ON f.centre_id = ic.centre_id
                   WHERE 1=1";

$params = [];

if (!empty($status_filter)) {
    $feedback_query .= " AND f.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($rating_filter)) {
    $feedback_query .= " AND f.rating = :rating";
    $params[':rating'] = $rating_filter;
}

if (!empty($search)) {
    $feedback_query .= " AND (u.name LIKE :search OR ic.name LIKE :search OR f.comment LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$feedback_query .= " ORDER BY f.created_at DESC";

$feedback_stmt = $db->prepare($feedback_query);
foreach ($params as $key => $value) {
    $feedback_stmt->bindValue($key, $value);
}
$feedback_stmt->execute();
$feedbacks = $feedback_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get feedback statistics
$stats_query = "SELECT 
    COUNT(*) as total_feedback,
    AVG(rating) as average_rating,
    COUNT(CASE WHEN status = 'Pending' THEN 1 END) as pending_count,
    COUNT(CASE WHEN status = 'Responded' THEN 1 END) as responded_count,
    COUNT(CASE WHEN rating >= 4 THEN 1 END) as positive_count,
    COUNT(CASE WHEN rating <= 2 THEN 1 END) as negative_count
    FROM feedback";

$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Management - Indoor Hub Admin</title>
    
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
                <a class="nav-link" href="centres.php">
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
                <a class="nav-link active" href="feedback.php">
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
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-comments me-2"></i>Feedback Management</h2>
                        <a href="../index.php" class="btn btn-outline-primary">
                            <i class="fas fa-home me-2"></i>Back to Site
                        </a>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['total_feedback']; ?></h4>
                                            <p class="mb-0">Total Feedback</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-comments fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4><?php echo $stats['pending_count']; ?></h4>
                                            <p class="mb-0">Pending</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-clock fa-2x"></i>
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
                                            <h4><?php echo number_format($stats['average_rating'], 1); ?></h4>
                                            <p class="mb-0">Avg. Rating</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-star fa-2x"></i>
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
                                            <h4><?php echo $stats['positive_count']; ?></h4>
                                            <p class="mb-0">Positive (4-5★)</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-thumbs-up fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filter and Search -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">All Status</option>
                                        <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="Responded" <?php echo $status_filter === 'Responded' ? 'selected' : ''; ?>>Responded</option>
                                        <option value="Closed" <?php echo $status_filter === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="rating" class="form-label">Rating</label>
                                    <select class="form-select" id="rating" name="rating">
                                        <option value="">All Ratings</option>
                                        <option value="5" <?php echo $rating_filter === '5' ? 'selected' : ''; ?>>5 Stars</option>
                                        <option value="4" <?php echo $rating_filter === '4' ? 'selected' : ''; ?>>4 Stars</option>
                                        <option value="3" <?php echo $rating_filter === '3' ? 'selected' : ''; ?>>3 Stars</option>
                                        <option value="2" <?php echo $rating_filter === '2' ? 'selected' : ''; ?>>2 Stars</option>
                                        <option value="1" <?php echo $rating_filter === '1' ? 'selected' : ''; ?>>1 Star</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="search" class="form-label">Search</label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           placeholder="Search by user, centre, or comment..." value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search"></i> Filter
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Feedback List -->
                    <div class="card">
                        <div class="card-header">
                            <h5>Feedback List (<?php echo count($feedbacks); ?> items)</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($feedbacks)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No feedback found</h5>
                                    <p class="text-muted">No feedback matches your current filters.</p>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($feedbacks as $feedback): ?>
                                        <div class="col-md-6 mb-4">
                                            <div class="card feedback-card">
                                                <div class="card-header d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($feedback['user_name'] ?? 'Anonymous'); ?></strong>
                                                        <?php if ($feedback['centre_name']): ?>
                                                            <small class="text-muted">- <?php echo htmlspecialchars($feedback['centre_name']); ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="d-flex align-items-center">
                                                        <!-- Star Rating -->
                                                        <div class="me-2">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                            <?php endfor; ?>
                                                        </div>
                                                        <!-- Status Badge -->
                                                        <span class="badge <?php 
                                                            echo $feedback['status'] === 'Pending' ? 'bg-warning' : 
                                                                ($feedback['status'] === 'Responded' ? 'bg-success' : 'bg-secondary'); 
                                                        ?>">
                                                            <?php echo $feedback['status']; ?>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="card-body">
                                                    <p class="card-text"><?php echo htmlspecialchars($feedback['comment']); ?></p>
                                                    
                                                    <?php if ($feedback['admin_response']): ?>
                                                        <div class="mt-3 p-3 bg-light rounded">
                                                            <strong>Admin Response:</strong>
                                                            <p class="mb-0 mt-2"><?php echo htmlspecialchars($feedback['admin_response']); ?></p>
                                                            <small class="text-muted">
                                                                Responded on: <?php echo date('M j, Y g:i A', strtotime($feedback['responded_at'])); ?>
                                                            </small>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="mt-3 d-flex justify-content-between align-items-center">
                                                        <small class="text-muted">
                                                            <?php echo date('M j, Y g:i A', strtotime($feedback['created_at'])); ?>
                                                        </small>
                                                        <div>
                                                            <?php if ($feedback['status'] !== 'Responded'): ?>
                                                                <button class="btn btn-sm btn-primary" 
                                                                        onclick="showResponseModal(<?php echo $feedback['feedback_id']; ?>, '<?php echo addslashes($feedback['user_name']); ?>')">
                                                                    <i class="fas fa-reply"></i> Respond
                                                                </button>
                                                            <?php endif; ?>
                                                            
                                                            <div class="btn-group">
                                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                                                        type="button" data-bs-toggle="dropdown">
                                                                    Status
                                                                </button>
                                                                <ul class="dropdown-menu">
                                                                    <li>
                                                                        <form method="POST" style="display: inline;">
                                                                            <input type="hidden" name="action" value="update_status">
                                                                            <input type="hidden" name="feedback_id" value="<?php echo $feedback['feedback_id']; ?>">
                                                                            <input type="hidden" name="status" value="Pending">
                                                                            <button type="submit" class="dropdown-item">Pending</button>
                                                                        </form>
                                                                    </li>
                                                                    <li>
                                                                        <form method="POST" style="display: inline;">
                                                                            <input type="hidden" name="action" value="update_status">
                                                                            <input type="hidden" name="feedback_id" value="<?php echo $feedback['feedback_id']; ?>">
                                                                            <input type="hidden" name="status" value="Closed">
                                                                            <button type="submit" class="dropdown-item">Closed</button>
                                                                        </form>
                                                                    </li>
                                                                </ul>
                                                            </div>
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
    </div>

    <!-- Response Modal -->
    <div class="modal fade" id="responseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Respond to Feedback</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_response">
                        <input type="hidden" name="feedback_id" id="response_feedback_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Responding to feedback from: <span id="response_user_name" class="fw-bold"></span></label>
                        </div>
                        
                        <div class="mb-3">
                            <label for="admin_response" class="form-label">Your Response</label>
                            <textarea class="form-control" id="admin_response" name="admin_response" 
                                      rows="4" placeholder="Enter your response to this feedback..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Send Response</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function showResponseModal(feedbackId, userName) {
            document.getElementById('response_feedback_id').value = feedbackId;
            document.getElementById('response_user_name').textContent = userName;
            document.getElementById('admin_response').value = '';
            
            var modal = new bootstrap.Modal(document.getElementById('responseModal'));
            modal.show();
        }
    </script>

    <style>
        .feedback-card {
            transition: all 0.3s ease;
        }
        
        .feedback-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</body>
</html>
