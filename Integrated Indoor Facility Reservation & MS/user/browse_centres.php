<?php
// Start session first to avoid cookie errors
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

// Require user role
if (!isLoggedIn() || getUserRole() !== 'RegisteredUser') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get search parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$location = isset($_GET['location']) ? $_GET['location'] : '';
$date = isset($_GET['date']) ? $_GET['date'] : '';
$min_price = isset($_GET['min_price']) ? (int)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (int)$_GET['max_price'] : 10000;

// Build query
$query = "SELECT * FROM indoor_centres WHERE status = 'Open'";
$params = [];

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR facilities LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($location)) {
    $query .= " AND location LIKE ?";
    $params[] = "%$location%";
}

if ($min_price > 0 || $max_price < 10000) {
    $query .= " AND price_per_slot BETWEEN ? AND ?";
    $params[] = $min_price;
    $params[] = $max_price;
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$centres = $stmt->fetchAll(PDO::FETCH_ASSOC);

$alert = getAlert();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Centres - Indoor Hub</title>
    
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
                <i class="fas fa-user me-2"></i>User Panel
            </h4>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="browse_centres.php">
                    <i class="fas fa-search"></i>Browse Centres
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="my_bookings.php">
                    <i class="fas fa-calendar-check"></i>My Bookings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="trainers.php">
                    <i class="fas fa-dumbbell"></i>Find Trainers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="payment_history.php">
                    <i class="fas fa-credit-card"></i>Payment History
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="feedback.php">
                    <i class="fas fa-star"></i>My Reviews
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="profile.php">
                    <i class="fas fa-user-edit"></i>Profile Settings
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
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-search me-2"></i>Browse Centres</h2>
                <a href="dashboard.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>

            <!-- Alert Container -->
            <?php if ($alert): ?>
                <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo $alert['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Search Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Centre name or facilities..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="location" class="form-label">Location</label>
                            <select class="form-select" id="location" name="location">
                                <option value="">All Locations</option>
                                <option value="Colombo" <?php echo $location === 'Colombo' ? 'selected' : ''; ?>>Colombo</option>
                                <option value="Kandy" <?php echo $location === 'Kandy' ? 'selected' : ''; ?>>Kandy</option>
                                <option value="Galle" <?php echo $location === 'Galle' ? 'selected' : ''; ?>>Galle</option>
                                <option value="Negombo" <?php echo $location === 'Negombo' ? 'selected' : ''; ?>>Negombo</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="min_price" class="form-label">Min Price</label>
                            <input type="number" class="form-control" id="min_price" name="min_price" 
                                   placeholder="0" value="<?php echo $min_price; ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="max_price" class="form-label">Max Price</label>
                            <input type="number" class="form-control" id="max_price" name="max_price" 
                                   placeholder="10000" value="<?php echo $max_price; ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Search
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Centres Grid -->
            <div class="row">
                <?php if (empty($centres)): ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-search fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No centres found</h4>
                            <p class="text-muted">Try adjusting your search criteria</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($centres as $centre): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card h-100 centre-card">
                                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                    <i class="fas fa-building fa-3x text-muted"></i>
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($centre['name']); ?></h5>
                                    <p class="card-text text-muted">
                                        <i class="fas fa-map-marker-alt me-1"></i>
                                        <?php echo htmlspecialchars($centre['location']); ?>
                                    </p>
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <i class="fas fa-users me-1"></i>Capacity: <?php echo $centre['capacity']; ?>
                                        </small>
                                    </p>
                                    <p class="card-text">
                                        <?php echo htmlspecialchars(substr($centre['facilities'], 0, 100)); ?>
                                        <?php if (strlen($centre['facilities']) > 100): ?>...<?php endif; ?>
                                    </p>
                                </div>
                                <div class="card-footer d-flex justify-content-between align-items-center">
                                    <div class="price">
                                        <strong class="text-success">
                                            <?php echo formatCurrency($centre['price_per_slot'], 'Rs.'); ?>/slot
                                        </strong>
                                    </div>
                                    <div>
                                        <a href="../centre_details.php?id=<?php echo $centre['centre_id']; ?>" 
                                           class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye me-1"></i>View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Pagination would go here if needed -->
            <div class="text-center mt-4">
                <p class="text-muted">Showing <?php echo count($centres); ?> centre(s)</p>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <style>
        .centre-card {
            transition: transform 0.2s ease-in-out;
        }
        
        .centre-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</body>
</html>
