<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Indoor Hub</title>
    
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
                        <a class="nav-link" href="centres.php">Centres</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="about.php">About</a>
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
            <h1 class="display-5 fw-bold text-gradient">About Indoor Hub</h1>
            <p class="lead text-muted">Your premier destination for indoor sports facility reservations in Sri Lanka</p>
        </div>

        <!-- Company Overview -->
        <div class="row mb-5">
            <div class="col-lg-6">
                <div class="about-content">
                    <h2 class="h3 mb-4">Our Story</h2>
                    <p class="text-muted mb-4">
                        Indoor Hub was founded in 2024 with a simple yet powerful vision: to make indoor sports facilities 
                        accessible to everyone in Sri Lanka. We recognized the growing need for quality indoor sports venues 
                        and the challenges people faced in finding and booking them.
                    </p>
                    <p class="text-muted mb-4">
                        Our platform connects sports enthusiasts with premium indoor facilities across the country, 
                        from basketball courts in Colombo to badminton halls in Kandy. We believe that everyone deserves 
                        access to quality sports infrastructure, regardless of their location or budget.
                    </p>
                    <p class="text-muted">
                        Today, we serve thousands of users monthly and partner with over 50 indoor sports facilities 
                        nationwide, making us Sri Lanka's leading indoor sports reservation platform.
                    </p>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="about-image">
                    <img src="assets/images/about-hero.jpg" alt="About Indoor Hub" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>

        <!-- Mission, Vision, Values -->
        <div class="row mb-5">
            <div class="col-md-4 mb-4">
                <div class="feature-card text-center h-100">
                    <div class="feature-icon mb-3">
                        <i class="fas fa-bullseye fa-3x text-primary"></i>
                    </div>
                    <h4 class="h5 mb-3">Our Mission</h4>
                    <p class="text-muted">
                        To democratize access to indoor sports facilities across Sri Lanka by providing a seamless, 
                        user-friendly platform that connects athletes with quality venues.
                    </p>
                </div>
            </div>
            
            <div class="col-md-4 mb-4">
                <div class="feature-card text-center h-100">
                    <div class="feature-icon mb-3">
                        <i class="fas fa-eye fa-3x text-success"></i>
                    </div>
                    <h4 class="h5 mb-3">Our Vision</h4>
                    <p class="text-muted">
                        To become the go-to platform for indoor sports in South Asia, fostering a vibrant sports 
                        community and promoting healthy, active lifestyles.
                    </p>
                </div>
            </div>
            
            <div class="col-md-4 mb-4">
                <div class="feature-card text-center h-100">
                    <div class="feature-icon mb-3">
                        <i class="fas fa-heart fa-3x text-danger"></i>
                    </div>
                    <h4 class="h5 mb-3">Our Values</h4>
                    <p class="text-muted">
                        Excellence, integrity, accessibility, and community. We're committed to providing outstanding 
                        service while building lasting relationships with our users and partners.
                    </p>
                </div>
            </div>
        </div>

        <!-- Why Choose Us -->
        <div class="section-divider mb-5">
            <h2 class="text-center mb-5">Why Choose Indoor Hub?</h2>
            
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div class="feature-item d-flex">
                        <div class="feature-icon me-3">
                            <i class="fas fa-search fa-2x text-primary"></i>
                        </div>
                        <div>
                            <h5>Easy Discovery</h5>
                            <p class="text-muted mb-0">
                                Find the perfect indoor facility with our advanced search and filtering options. 
                                Location, sport type, price range - we've got you covered.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6 mb-4">
                    <div class="feature-item d-flex">
                        <div class="feature-icon me-3">
                            <i class="fas fa-calendar-check fa-2x text-success"></i>
                        </div>
                        <div>
                            <h5>Instant Booking</h5>
                            <p class="text-muted mb-0">
                                Book your slot in seconds with our streamlined booking process. 
                                Real-time availability and instant confirmation.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6 mb-4">
                    <div class="feature-item d-flex">
                        <div class="feature-icon me-3">
                            <i class="fas fa-shield-alt fa-2x text-info"></i>
                        </div>
                        <div>
                            <h5>Secure Payments</h5>
                            <p class="text-muted mb-0">
                                Multiple payment options with bank-level security. 
                                Your financial information is always protected.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6 mb-4">
                    <div class="feature-item d-flex">
                        <div class="feature-icon me-3">
                            <i class="fas fa-star fa-2x text-warning"></i>
                        </div>
                        <div>
                            <h5>Quality Assurance</h5>
                            <p class="text-muted mb-0">
                                All our partner facilities are vetted for quality and safety. 
                                Read reviews from real users to make informed decisions.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6 mb-4">
                    <div class="feature-item d-flex">
                        <div class="feature-icon me-3">
                            <i class="fas fa-user-tie fa-2x text-purple"></i>
                        </div>
                        <div>
                            <h5>Professional Trainers</h5>
                            <p class="text-muted mb-0">
                                Access certified trainers for personalized coaching. 
                                Improve your skills with expert guidance.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6 mb-4">
                    <div class="feature-item d-flex">
                        <div class="feature-icon me-3">
                            <i class="fas fa-headset fa-2x text-dark"></i>
                        </div>
                        <div>
                            <h5>24/7 Support</h5>
                            <p class="text-muted mb-0">
                                Our dedicated support team is always here to help. 
                                Get assistance whenever you need it.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-section mb-5">
            <div class="row text-center">
                <div class="col-md-3 mb-4">
                    <div class="stat-item">
                        <div class="stat-number">50+</div>
                        <div class="stat-label">Partner Facilities</div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-item">
                        <div class="stat-number">10,000+</div>
                        <div class="stat-label">Happy Customers</div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-item">
                        <div class="stat-number">25,000+</div>
                        <div class="stat-label">Bookings Completed</div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-item">
                        <div class="stat-number">15</div>
                        <div class="stat-label">Cities Covered</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Team Section -->
        <div class="team-section mb-5">
            <h2 class="text-center mb-5">Meet Our Team</h2>
            
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="team-card text-center">
                        <div class="team-avatar mb-3">
                            <i class="fas fa-user-circle fa-5x text-primary"></i>
                        </div>
                        <h5>Saman Perera</h5>
                        <p class="text-muted mb-2">Chief Executive Officer</p>
                        <p class="small text-muted">
                            Sports enthusiast with 15+ years in technology and business development.
                        </p>
                        <div class="social-links">
                            <a href="#" class="text-muted me-2"><i class="fab fa-linkedin"></i></a>
                            <a href="#" class="text-muted me-2"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="text-muted"><i class="fab fa-facebook"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="team-card text-center">
                        <div class="team-avatar mb-3">
                            <i class="fas fa-user-circle fa-5x text-success"></i>
                        </div>
                        <h5>Priya Fernando</h5>
                        <p class="text-muted mb-2">Chief Technology Officer</p>
                        <p class="small text-muted">
                            Software architect passionate about creating user-friendly experiences.
                        </p>
                        <div class="social-links">
                            <a href="#" class="text-muted me-2"><i class="fab fa-linkedin"></i></a>
                            <a href="#" class="text-muted me-2"><i class="fab fa-github"></i></a>
                            <a href="#" class="text-muted"><i class="fab fa-twitter"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="team-card text-center">
                        <div class="team-avatar mb-3">
                            <i class="fas fa-user-circle fa-5x text-info"></i>
                        </div>
                        <h5>Kasun Silva</h5>
                        <p class="text-muted mb-2">Head of Operations</p>
                        <p class="small text-muted">
                            Operations expert focused on building strong partnerships with facilities.
                        </p>
                        <div class="social-links">
                            <a href="#" class="text-muted me-2"><i class="fab fa-linkedin"></i></a>
                            <a href="#" class="text-muted me-2"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="text-muted"><i class="fab fa-instagram"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Call to Action -->
        <div class="cta-section text-center">
            <div class="cta-card">
                <h3 class="mb-3">Ready to Get Started?</h3>
                <p class="text-muted mb-4">
                    Join thousands of sports enthusiasts who trust Indoor Hub for their facility needs.
                </p>
                <div class="cta-buttons">
                    <?php if (isLoggedIn()): ?>
                        <a href="centres.php" class="btn btn-primary btn-lg me-3">
                            <i class="fas fa-search me-2"></i>Find Facilities
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-primary btn-lg me-3">
                            <i class="fas fa-user-plus me-2"></i>Join Today
                        </a>
                        <a href="centres.php" class="btn btn-outline-primary btn-lg">
                            <i class="fas fa-search me-2"></i>Browse Facilities
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
</body>
</html>
