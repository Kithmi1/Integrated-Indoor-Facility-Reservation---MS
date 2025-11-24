<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'config/database.php';

// If user is already logged in, redirect to dashboard
if (isLoggedIn()) {
    redirectToDashboard(getUserRole());
}

$database = new Database();
$db = $database->getConnection();

// Get featured centres
$query = "SELECT * FROM indoor_centres WHERE status = 'Open' ORDER BY created_at DESC LIMIT 6";
$stmt = $db->prepare($query);
$stmt->execute();
$featured_centres = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Indoor Hub - Integrated Indoor Facility Reservation & Management System</title>
    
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
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="centres.php">Centres</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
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
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section" style="margin-top: 76px; background: linear-gradient(135deg, rgba(0,123,255,0.2), rgba(0,86,179,0.1)), url('https://thafd.bing.com/th/id/OIP.EpxXQUi_i0TWV2gxfx0D-wHaE8?w=222&h=180&c=7&r=0&o=7&dpr=1.3&pid=1.7&rm=3'); background-size: cover; background-position: center; color: white; padding: 100px 0; position: relative;">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4 fade-in">
                        Book Your Indoor Sports Facility <span class="text-warning">Instantly</span>
                    </h1>
                    <p class="lead mb-4 fade-in">
                        The most comprehensive online reservation system for indoor sports facilities in Sri Lanka. 
                        Find, book, and manage your sports activities with ease.
                    </p>
                    <div class="fade-in">
                        <a href="centres.php" class="btn btn-warning btn-lg me-3">
                            <i class="fas fa-search me-2"></i>Find Centres
                        </a>
                        <a href="register.php" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-user-plus me-2"></i>Join Now
                        </a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="text-center fade-in">
                        <div class="hero-sports-icons">
                            <div class="row g-3">
                                <div class="col-4">
                                    <div class="sport-icon-card bg-white bg-opacity-10 p-3 rounded-3 backdrop-blur">
                                        <i class="fas fa-basketball-ball fa-3x text-warning mb-2"></i>
                                        <p class="small mb-0">Basketball</p>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="sport-icon-card bg-white bg-opacity-10 p-3 rounded-3 backdrop-blur">
                                        <i class="fas fa-volleyball-ball fa-3x text-warning mb-2"></i>
                                        <p class="small mb-0">Volleyball</p>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="sport-icon-card bg-white bg-opacity-10 p-3 rounded-3 backdrop-blur">
                                        <i class="fas fa-table-tennis fa-3x text-warning mb-2"></i>
                                        <p class="small mb-0">Table Tennis</p>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="sport-icon-card bg-white bg-opacity-10 p-3 rounded-3 backdrop-blur">
                                        <i class="fas fa-futbol fa-3x text-warning mb-2"></i>
                                        <p class="small mb-0">Futsal</p>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="sport-icon-card bg-white bg-opacity-10 p-3 rounded-3 backdrop-blur">
                                        <i class="fas fa-dumbbell fa-3x text-warning mb-2"></i>
                                        <p class="small mb-0">Fitness</p>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="sport-icon-card bg-white bg-opacity-10 p-3 rounded-3 backdrop-blur">
                                        <i class="fas fa-running fa-3x text-warning mb-2"></i>
                                        <p class="small mb-0">Training</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Floating animation elements -->
        <div class="floating-elements">
            <div class="floating-ball ball-1"></div>
            <div class="floating-ball ball-2"></div>
            <div class="floating-ball ball-3"></div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold text-gradient">Why Choose Indoor Hub?</h2>
                <p class="lead text-muted">Modern solutions for modern sports enthusiasts</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="text-center p-4">
                        <div class="feature-icon bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-calendar-check fa-2x"></i>
                        </div>
                        <h4>Real-Time Booking</h4>
                        <p class="text-muted">Check availability and book your favorite sports facilities instantly with our real-time booking system.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="text-center p-4">
                        <div class="feature-icon bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-users fa-2x"></i>
                        </div>
                        <h4>Professional Trainers</h4>
                        <p class="text-muted">Book professional coaches, referees, and fitness trainers along with your facility reservations.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="text-center p-4">
                        <div class="feature-icon bg-warning text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-credit-card fa-2x"></i>
                        </div>
                        <h4>Secure Payments</h4>
                        <p class="text-muted">Safe and secure online payments with multiple payment options for your convenience.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="text-center p-4">
                        <div class="feature-icon bg-info text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-mobile-alt fa-2x"></i>
                        </div>
                        <h4>Mobile Friendly</h4>
                        <p class="text-muted">Access our platform from any device - desktop, tablet, or mobile phone.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="text-center p-4">
                        <div class="feature-icon bg-danger text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-bell fa-2x"></i>
                        </div>
                        <h4>Smart Notifications</h4>
                        <p class="text-muted">Get instant notifications about your bookings, reminders, and important updates.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="text-center p-4">
                        <div class="feature-icon bg-secondary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-star fa-2x"></i>
                        </div>
                        <h4>Reviews & Ratings</h4>
                        <p class="text-muted">Read reviews and ratings from other users to make informed decisions.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Centres Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold text-gradient">Featured Sports Centres</h2>
                <p class="lead text-muted">Discover top-rated indoor sports facilities</p>
            </div>
            
            <div class="row g-4">
                <?php foreach ($featured_centres as $centre): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="facility-card h-100">
                        <div class="position-relative">
                            <img src="assets/images/centres/default.jpg" class="card-img-top" alt="<?php echo htmlspecialchars($centre['name']); ?>">
                            <div class="price-tag">
                                <?php echo formatCurrency($centre['price_per_slot']); ?>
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
                                    <?php echo htmlspecialchars(truncateText($centre['facilities'], 80)); ?>
                                </small>
                            </p>
                            <div class="d-grid">
                                <a href="centre_details.php?id=<?php echo $centre['centre_id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-eye me-1"></i>View Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-5">
                <a href="centres.php" class="btn btn-outline-primary btn-lg">
                    <i class="fas fa-th-large me-2"></i>View All Centres
                </a>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="py-5">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-number">50+</div>
                        <div class="stats-label">Sports Centres</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-number">1000+</div>
                        <div class="stats-label">Happy Customers</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-number">5000+</div>
                        <div class="stats-label">Bookings Made</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-number">24/7</div>
                        <div class="stats-label">Online Support</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5 bg-gradient-primary text-white">
        <div class="container text-center">
            <h2 class="display-5 fw-bold mb-4">Ready to Get Started?</h2>
            <p class="lead mb-4">Join thousands of sports enthusiasts who trust Indoor Hub for their facility bookings.</p>
            <a href="register.php" class="btn btn-warning btn-lg">
                <i class="fas fa-rocket me-2"></i>Start Booking Now
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4">
                    <h5><i class="fas fa-home me-2"></i>Indoor Hub</h5>
                    <p class="mb-3">Your trusted partner for indoor sports facility reservations across Sri Lanka.</p>
                    <div class="social-links">
                        <a href="#" class="me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#"><i class="fab fa-linkedin fa-lg"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="centres.php">Centres</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-4">
                    <h5>Contact Info</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-phone me-2"></i>+94 77 123 4567</li>
                        <li><i class="fas fa-envelope me-2"></i>info@indoorhub.lk</li>
                        <li><i class="fas fa-map-marker-alt me-2"></i>Colombo, Sri Lanka</li>
                    </ul>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row align-items-center">
                <div class="col-12 text-center">
                    <p class="mb-0">&copy; 2025 Indoor Hub. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Alert Container -->
    <div id="alertContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1100;"></div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
</body>
</html>
