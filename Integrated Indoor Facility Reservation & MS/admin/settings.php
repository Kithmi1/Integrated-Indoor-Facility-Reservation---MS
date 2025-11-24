<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

requireRole(['Administrator']);

$database = new Database();
$db = $database->getConnection();

// Handle settings updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_general':
                // Update general settings
                $site_name = $_POST['site_name'];
                $site_email = $_POST['site_email'];
                $site_phone = $_POST['site_phone'];
                $site_address = $_POST['site_address'];
                
                // In a real application, you would store these in a settings table
                $success_message = "General settings updated successfully!";
                break;
                
            case 'update_booking':
                $advance_booking_days = $_POST['advance_booking_days'];
                $cancellation_hours = $_POST['cancellation_hours'];
                $booking_confirmation = $_POST['booking_confirmation'];
                
                $success_message = "Booking settings updated successfully!";
                break;
                
            case 'update_payment':
                $payment_gateway = $_POST['payment_gateway'];
                $currency = $_POST['currency'];
                $tax_rate = $_POST['tax_rate'];
                
                $success_message = "Payment settings updated successfully!";
                break;
                
            case 'update_notifications':
                $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
                $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;
                $booking_reminders = isset($_POST['booking_reminders']) ? 1 : 0;
                
                $success_message = "Notification settings updated successfully!";
                break;
        }
    }
}

// Get current settings (in a real app, these would come from database)
$settings = [
    'general' => [
        'site_name' => 'Indoor Hub',
        'site_email' => 'info@indoorhub.com',
        'site_phone' => '+91 1234567890',
        'site_address' => '123 Sports Complex, City, State 560001'
    ],
    'booking' => [
        'advance_booking_days' => 30,
        'cancellation_hours' => 24,
        'booking_confirmation' => 'automatic'
    ],
    'payment' => [
        'payment_gateway' => 'razorpay',
        'currency' => 'INR',
        'tax_rate' => 18
    ],
    'notifications' => [
        'email_notifications' => true,
        'sms_notifications' => false,
        'booking_reminders' => true
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Indoor Hub Admin</title>
    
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
                <a class="nav-link" href="feedback.php">
                    <i class="fas fa-comments"></i>Feedback
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="settings.php">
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
                        <h2><i class="fas fa-cog me-2"></i>System Settings</h2>
                        <a href="../index.php" class="btn btn-outline-primary">
                            <i class="fas fa-home me-2"></i>Back to Site
                        </a>
                    </div>

                    <div class="row">
                        <!-- Settings Navigation -->
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-header">
                                    <h6>Settings Categories</h6>
                                </div>
                                <div class="list-group list-group-flush">
                                    <a href="#general" class="list-group-item list-group-item-action active" 
                                       onclick="showSettingsTab('general', this)">
                                        <i class="fas fa-building me-2"></i>General
                                    </a>
                                    <a href="#booking" class="list-group-item list-group-item-action" 
                                       onclick="showSettingsTab('booking', this)">
                                        <i class="fas fa-calendar me-2"></i>Booking
                                    </a>
                                    <a href="#payment" class="list-group-item list-group-item-action" 
                                       onclick="showSettingsTab('payment', this)">
                                        <i class="fas fa-credit-card me-2"></i>Payment
                                    </a>
                                    <a href="#notifications" class="list-group-item list-group-item-action" 
                                       onclick="showSettingsTab('notifications', this)">
                                        <i class="fas fa-bell me-2"></i>Notifications
                                    </a>
                                    <a href="#security" class="list-group-item list-group-item-action" 
                                       onclick="showSettingsTab('security', this)">
                                        <i class="fas fa-shield-alt me-2"></i>Security
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Settings Content -->
                        <div class="col-md-9">
                            <!-- General Settings -->
                            <div id="general-settings" class="settings-tab active">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-building me-2"></i>General Settings</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="update_general">
                                            
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <label for="site_name" class="form-label">Site Name</label>
                                                    <input type="text" class="form-control" id="site_name" name="site_name" 
                                                           value="<?php echo htmlspecialchars($settings['general']['site_name']); ?>" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="site_email" class="form-label">Contact Email</label>
                                                    <input type="email" class="form-control" id="site_email" name="site_email" 
                                                           value="<?php echo htmlspecialchars($settings['general']['site_email']); ?>" required>
                                                </div>
                                            </div>
                                            
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <label for="site_phone" class="form-label">Contact Phone</label>
                                                    <input type="tel" class="form-control" id="site_phone" name="site_phone" 
                                                           value="<?php echo htmlspecialchars($settings['general']['site_phone']); ?>" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="site_address" class="form-label">Address</label>
                                                    <input type="text" class="form-control" id="site_address" name="site_address" 
                                                           value="<?php echo htmlspecialchars($settings['general']['site_address']); ?>" required>
                                                </div>
                                            </div>
                                            
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Save General Settings
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Booking Settings -->
                            <div id="booking-settings" class="settings-tab">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-calendar me-2"></i>Booking Settings</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="update_booking">
                                            
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <label for="advance_booking_days" class="form-label">Advance Booking Days</label>
                                                    <input type="number" class="form-control" id="advance_booking_days" name="advance_booking_days" 
                                                           value="<?php echo $settings['booking']['advance_booking_days']; ?>" min="1" max="365" required>
                                                    <div class="form-text">Maximum days in advance users can book</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="cancellation_hours" class="form-label">Cancellation Hours</label>
                                                    <input type="number" class="form-control" id="cancellation_hours" name="cancellation_hours" 
                                                           value="<?php echo $settings['booking']['cancellation_hours']; ?>" min="1" max="168" required>
                                                    <div class="form-text">Minimum hours before slot to allow cancellation</div>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="booking_confirmation" class="form-label">Booking Confirmation</label>
                                                <select class="form-select" id="booking_confirmation" name="booking_confirmation" required>
                                                    <option value="automatic" <?php echo $settings['booking']['booking_confirmation'] === 'automatic' ? 'selected' : ''; ?>>
                                                        Automatic Confirmation
                                                    </option>
                                                    <option value="manual" <?php echo $settings['booking']['booking_confirmation'] === 'manual' ? 'selected' : ''; ?>>
                                                        Manual Confirmation Required
                                                    </option>
                                                </select>
                                            </div>
                                            
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Save Booking Settings
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Settings -->
                            <div id="payment-settings" class="settings-tab">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-credit-card me-2"></i>Payment Settings</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="update_payment">
                                            
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <label for="payment_gateway" class="form-label">Payment Gateway</label>
                                                    <select class="form-select" id="payment_gateway" name="payment_gateway" required>
                                                        <option value="razorpay" <?php echo $settings['payment']['payment_gateway'] === 'razorpay' ? 'selected' : ''; ?>>
                                                            Razorpay
                                                        </option>
                                                        <option value="payu" <?php echo $settings['payment']['payment_gateway'] === 'payu' ? 'selected' : ''; ?>>
                                                            PayU
                                                        </option>
                                                        <option value="stripe" <?php echo $settings['payment']['payment_gateway'] === 'stripe' ? 'selected' : ''; ?>>
                                                            Stripe
                                                        </option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="currency" class="form-label">Currency</label>
                                                    <select class="form-select" id="currency" name="currency" required>
                                                        <option value="INR" <?php echo $settings['payment']['currency'] === 'INR' ? 'selected' : ''; ?>>
                                                            Indian Rupee (₹)
                                                        </option>
                                                        <option value="USD" <?php echo $settings['payment']['currency'] === 'USD' ? 'selected' : ''; ?>>
                                                            US Dollar ($)
                                                        </option>
                                                        <option value="EUR" <?php echo $settings['payment']['currency'] === 'EUR' ? 'selected' : ''; ?>>
                                                            Euro (€)
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="tax_rate" class="form-label">Tax Rate (%)</label>
                                                <input type="number" class="form-control" id="tax_rate" name="tax_rate" 
                                                       value="<?php echo $settings['payment']['tax_rate']; ?>" min="0" max="50" step="0.01" required>
                                                <div class="form-text">Tax percentage to be added to bookings</div>
                                            </div>
                                            
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Save Payment Settings
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Notification Settings -->
                            <div id="notifications-settings" class="settings-tab">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-bell me-2"></i>Notification Settings</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="update_notifications">
                                            
                                            <div class="mb-3">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="email_notifications" 
                                                           name="email_notifications" <?php echo $settings['notifications']['email_notifications'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="email_notifications">
                                                        Email Notifications
                                                    </label>
                                                    <div class="form-text">Send email notifications for bookings and updates</div>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="sms_notifications" 
                                                           name="sms_notifications" <?php echo $settings['notifications']['sms_notifications'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="sms_notifications">
                                                        SMS Notifications
                                                    </label>
                                                    <div class="form-text">Send SMS notifications for important updates</div>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="booking_reminders" 
                                                           name="booking_reminders" <?php echo $settings['notifications']['booking_reminders'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="booking_reminders">
                                                        Booking Reminders
                                                    </label>
                                                    <div class="form-text">Send reminders before scheduled bookings</div>
                                                </div>
                                            </div>
                                            
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Save Notification Settings
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Security Settings -->
                            <div id="security-settings" class="settings-tab">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-shield-alt me-2"></i>Security Settings</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-4">
                                            <h6>Password Policy</h6>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="require_uppercase" checked disabled>
                                                        <label class="form-check-label" for="require_uppercase">
                                                            Require uppercase letters
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="require_numbers" checked disabled>
                                                        <label class="form-check-label" for="require_numbers">
                                                            Require numbers
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="require_special" checked disabled>
                                                        <label class="form-check-label" for="require_special">
                                                            Require special characters
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="min_length" checked disabled>
                                                        <label class="form-check-label" for="min_length">
                                                            Minimum 8 characters
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <h6>Session Settings</h6>
                                            <p class="text-muted">Current session timeout: 30 minutes</p>
                                            <p class="text-muted">Remember me duration: 30 days</p>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <h6>Two-Factor Authentication</h6>
                                            <p class="text-muted">Two-factor authentication is currently disabled for all users.</p>
                                            <button type="button" class="btn btn-outline-primary" disabled>
                                                <i class="fas fa-mobile-alt me-2"></i>Configure 2FA (Coming Soon)
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function showSettingsTab(tabName, element) {
            // Hide all tabs
            document.querySelectorAll('.settings-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all nav items
            document.querySelectorAll('.list-group-item-action').forEach(item => {
                item.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName + '-settings').classList.add('active');
            
            // Add active class to clicked nav item
            element.classList.add('active');
        }
    </script>

    <style>
        .settings-tab {
            display: none;
        }
        
        .settings-tab.active {
            display: block;
        }
        
        .list-group-item-action:hover {
            background-color: #f8f9fa;
        }
        
        .list-group-item-action.active {
            background-color: #0d6efd;
            color: white;
        }
        
        .form-check-input:disabled {
            opacity: 0.5;
        }
    </style>
</body>
</html>
