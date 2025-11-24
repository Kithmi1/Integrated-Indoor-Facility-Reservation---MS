<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get search parameters
$location = isset($_GET['location']) ? sanitizeInput($_GET['location']) : '';
$sport_type = isset($_GET['sport_type']) ? sanitizeInput($_GET['sport_type']) : '';
$date = isset($_GET['date']) ? sanitizeInput($_GET['date']) : '';
$price_range = isset($_GET['price_range']) ? sanitizeInput($_GET['price_range']) : '';

// Build search query
$query = "SELECT * FROM indoor_centres WHERE status = 'Open'";
$params = [];

if (!empty($location)) {
    $query .= " AND location LIKE :location";
    $params[':location'] = "%$location%";
}

if (!empty($sport_type)) {
    $query .= " AND facilities LIKE :sport_type";
    $params[':sport_type'] = "%$sport_type%";
}

if (!empty($price_range)) {
    list($min, $max) = explode('-', $price_range);
    $query .= " AND price_per_slot BETWEEN :min_price AND :max_price";
    $params[':min_price'] = $min;
    $params[':max_price'] = $max;
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$centres = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sports Centres - Indoor Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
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
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="centres.php">Centres</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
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
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">
                                <i class="fas fa-user-plus me-1"></i>Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container" style="margin-top: 100px; padding-bottom: 50px;">
        <!-- Page Header -->
        <div class="text-center mb-5">
            <h1 class="display-5 fw-bold text-gradient">Indoor Sports Centres</h1>
            <p class="lead text-muted">Discover and book amazing indoor sports facilities across Sri Lanka</p>
        </div>

        <!-- Search Filters -->
        <div class="search-container">
            <form method="GET" class="row g-3">
                <div class="col-lg-3 col-md-6">
                    <label for="location" class="form-label">Location</label>
                    <select class="form-select" name="location" id="location">
                        <option value="">All Locations</option>
                        <option value="Colombo" <?php echo $location === 'Colombo' ? 'selected' : ''; ?>>Colombo</option>
                        <option value="Kandy" <?php echo $location === 'Kandy' ? 'selected' : ''; ?>>Kandy</option>
                        <option value="Galle" <?php echo $location === 'Galle' ? 'selected' : ''; ?>>Galle</option>
                        <option value="Negombo" <?php echo $location === 'Negombo' ? 'selected' : ''; ?>>Negombo</option>
                    </select>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <label for="sport_type" class="form-label">Sport Type</label>
                    <select class="form-select" name="sport_type" id="sport_type">
                        <option value="">All Sports</option>
                        <option value="Basketball" <?php echo $sport_type === 'Basketball' ? 'selected' : ''; ?>>Basketball</option>
                        <option value="Volleyball" <?php echo $sport_type === 'Volleyball' ? 'selected' : ''; ?>>Volleyball</option>
                        <option value="Badminton" <?php echo $sport_type === 'Badminton' ? 'selected' : ''; ?>>Badminton</option>
                        <option value="Futsal" <?php echo $sport_type === 'Futsal' ? 'selected' : ''; ?>>Futsal</option>
                        <option value="Table Tennis" <?php echo $sport_type === 'Table Tennis' ? 'selected' : ''; ?>>Table Tennis</option>
                    </select>
                </div>
                
                <div class="col-lg-2 col-md-6">
                    <label for="date" class="form-label">Date</label>
                    <input type="date" class="form-control" name="date" id="date" 
                           value="<?php echo $date; ?>" min="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="col-lg-2 col-md-6">
                    <label for="price_range" class="form-label">Price Range</label>
                    <select class="form-select" name="price_range" id="price_range">
                        <option value="">All Prices</option>
                        <option value="0-1000" <?php echo $price_range === '0-1000' ? 'selected' : ''; ?>>Under LKR 1,000</option>
                        <option value="1000-2000" <?php echo $price_range === '1000-2000' ? 'selected' : ''; ?>>LKR 1,000 - 2,000</option>
                        <option value="2000-3000" <?php echo $price_range === '2000-3000' ? 'selected' : ''; ?>>LKR 2,000 - 3,000</option>
                        <option value="3000-5000" <?php echo $price_range === '3000-5000' ? 'selected' : ''; ?>>LKR 3,000 - 5,000</option>
                        <option value="5000-99999" <?php echo $price_range === '5000-99999' ? 'selected' : ''; ?>>Above LKR 5,000</option>
                    </select>
                </div>
                
                <div class="col-lg-2 col-md-12">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i>Search
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Results -->
        <div class="row mb-3">
            <div class="col-md-6">
                <p class="text-muted mb-0">
                    <?php echo count($centres); ?> centre(s) found
                </p>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-secondary active" id="gridView">
                        <i class="fas fa-th-large"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" id="listView">
                        <i class="fas fa-list"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Centres Grid -->
        <div class="row" id="centresContainer">
            <?php foreach ($centres as $centre): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="facility-card h-100">
                    <div class="position-relative">
                        <img src="assets/images/centres/default.jpg" class="card-img-top" alt="<?php echo htmlspecialchars($centre['name']); ?>">
                        <div class="price-tag">
                            <?php echo formatCurrency($centre['price_per_slot']); ?>
                        </div>
                        <div class="position-absolute top-0 start-0 m-2">
                            <?php echo getStatusBadge($centre['status']); ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($centre['name']); ?></h5>
                        <p class="text-muted mb-2">
                            <i class="fas fa-map-marker-alt me-1"></i>
                            <?php echo htmlspecialchars($centre['location']); ?>
                        </p>
                        <p class="text-muted mb-2">
                            <i class="fas fa-users me-1"></i>
                            Capacity: <?php echo $centre['capacity']; ?> people
                        </p>
                        <p class="card-text mb-3">
                            <small class="text-muted">
                                <i class="fas fa-list me-1"></i>
                                <?php echo htmlspecialchars(truncateText($centre['facilities'], 60)); ?>
                            </small>
                        </p>
                        
                        <div class="d-grid gap-2">
                            <a href="centre_details.php?id=<?php echo $centre['centre_id']; ?>" 
                               class="btn btn-primary">
                                <i class="fas fa-eye me-1"></i>View Details
                            </a>
                            <?php if (isLoggedIn() && getUserRole() === 'RegisteredUser'): ?>
                            <a href="centre_details.php?id=<?php echo $centre['centre_id']; ?>&action=book" 
                               class="btn btn-outline-success">
                                <i class="fas fa-calendar-plus me-1"></i>Book Now
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($centres)): ?>
            <div class="col-12">
                <div class="text-center py-5">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No centres found</h4>
                    <p class="text-muted">Try adjusting your search criteria</p>
                    <a href="centres.php" class="btn btn-primary">
                        <i class="fas fa-refresh me-1"></i>Clear Filters
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    
    <script>
        // View toggle functionality
        document.getElementById('gridView').addEventListener('click', function() {
            this.classList.add('active');
            document.getElementById('listView').classList.remove('active');
            // Grid view is default - no changes needed
        });
        
        document.getElementById('listView').addEventListener('click', function() {
            this.classList.add('active');
            document.getElementById('gridView').classList.remove('active');
            // Convert to list view
            const container = document.getElementById('centresContainer');
            container.classList.add('list-view');
        });
    </script>
</body>
</html>
