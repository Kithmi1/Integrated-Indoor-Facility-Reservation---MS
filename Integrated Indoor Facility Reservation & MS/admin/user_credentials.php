<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

requireRole(['Administrator']);

// This page displays user credentials for manual sharing
// Used when admins need to provide login details to new users

$user_data = null;
if (isset($_GET['user_id']) && is_numeric($_GET['user_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT user_id, name, email, role, created_at FROM users WHERE user_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_GET['user_id']]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Credentials - Indoor Hub Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        .credentials-card {
            max-width: 600px;
            margin: 2rem auto;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .credentials-header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
        }
        
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
            .card { box-shadow: none !important; border: 1px solid #000 !important; }
        }
    </style>
</head>
<body class="bg-light">
    <div class="container">
        <div class="credentials-card card">
            <div class="credentials-header card-header text-center">
                <h3><i class="fas fa-building me-2"></i>Indoor Hub</h3>
                <h5>User Account Information</h5>
            </div>
            
            <div class="card-body">
                <?php if ($user_data): ?>
                    <div class="text-center mb-4">
                        <i class="fas fa-user-circle fa-4x text-primary"></i>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">FULL NAME</h6>
                            <p class="h5"><?php echo htmlspecialchars($user_data['name']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">USER ROLE</h6>
                            <p class="h5">
                                <?php 
                                $role_display = [
                                    'CentreManager' => 'Centre Manager',
                                    'Trainer' => 'Trainer',
                                    'RegisteredUser' => 'Registered User'
                                ];
                                echo $role_display[$user_data['role']] ?? $user_data['role'];
                                ?>
                            </p>
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="alert alert-info">
                        <h6><i class="fas fa-key me-2"></i>LOGIN CREDENTIALS</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Email:</strong><br>
                                <code class="fs-6"><?php echo htmlspecialchars($user_data['email']); ?></code>
                            </div>
                            <div class="col-md-6">
                                <strong>Password:</strong><br>
                                <code class="fs-6">Provided during account creation</code>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6><i class="fas fa-info-circle me-2"></i>IMPORTANT INSTRUCTIONS</h6>
                        <ul class="mb-0">
                            <li>Login at: <strong><?php echo $_SERVER['HTTP_HOST']; ?>/Integrated Indoor Facility Reservation & MS/login.php</strong></li>
                            <li>Change your password after first login</li>
                            <li>Contact admin if you face any login issues</li>
                            <li>Keep these credentials secure and confidential</li>
                        </ul>
                    </div>
                    
                    <div class="row text-center text-muted">
                        <div class="col-12">
                            <small>Account Created: <?php echo date('F j, Y \a\t g:i A', strtotime($user_data['created_at'])); ?></small>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <div class="text-center">
                        <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                        <h4>User Not Found</h4>
                        <p>The requested user credentials could not be found.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="card-footer text-center no-print">
                <button onclick="window.print()" class="btn btn-primary me-2">
                    <i class="fas fa-print me-2"></i>Print Credentials
                </button>
                <button onclick="copyCredentials()" class="btn btn-success me-2">
                    <i class="fas fa-copy me-2"></i>Copy to Clipboard
                </button>
                <a href="users.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Users
                </a>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function copyCredentials() {
            <?php if ($user_data): ?>
            const credentials = `Indoor Hub - User Account Details
            
Name: <?php echo htmlspecialchars($user_data['name']); ?>
Role: <?php echo $role_display[$user_data['role']] ?? $user_data['role']; ?>
Email: <?php echo htmlspecialchars($user_data['email']); ?>

Login URL: <?php echo $_SERVER['HTTP_HOST']; ?>/Integrated Indoor Facility Reservation & MS/login.php

Instructions:
- Use the email and password provided to login
- Change your password after first login
- Contact admin if you face any issues`;

            navigator.clipboard.writeText(credentials).then(function() {
                alert('Credentials copied to clipboard!');
            }, function() {
                alert('Failed to copy credentials. Please copy manually.');
            });
            <?php endif; ?>
        }
    </script>
</body>
</html>
