<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Setup Guide - Indoor Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="card-title mb-0">
                            <i class="fas fa-envelope-open-text me-2"></i>Gmail Email Setup Guide
                        </h4>
                        <small>Configure your Gmail account to send automatic notifications</small>
                    </div>
                    <div class="card-body">
                        
                        <!-- Current Status -->
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Current Configuration Status</h6>
                            <p class="mb-0">Email address: <strong>manodyakithmini@gmail.com</strong> ✅</p>
                            <p class="mb-0">Status: <span class="badge bg-warning">Needs Gmail App Password</span></p>
                        </div>

                        <!-- Step-by-step Guide -->
                        <h5 class="mb-3"><i class="fas fa-list-ol me-2"></i>Setup Steps</h5>
                        
                        <!-- Step 1 -->
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><span class="badge bg-primary me-2">1</span>Enable 2-Factor Authentication on Gmail</h6>
                            </div>
                            <div class="card-body">
                                <ol>
                                    <li>Go to <a href="https://myaccount.google.com" target="_blank">Google Account Settings</a></li>
                                    <li>Click on "Security" in the left sidebar</li>
                                    <li>Under "Signing in to Google", click on "2-Step Verification"</li>
                                    <li>Follow the steps to enable 2-factor authentication</li>
                                </ol>
                                <div class="alert alert-warning">
                                    <small><i class="fas fa-exclamation-triangle me-2"></i>2-Factor Authentication is required to create App Passwords</small>
                                </div>
                            </div>
                        </div>

                        <!-- Step 2 -->
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><span class="badge bg-primary me-2">2</span>Generate Gmail App Password</h6>
                            </div>
                            <div class="card-body">
                                <ol>
                                    <li>Go to <a href="https://myaccount.google.com/apppasswords" target="_blank">Google App Passwords</a></li>
                                    <li>Select "Mail" from the app dropdown</li>
                                    <li>Select "Other" from the device dropdown</li>
                                    <li>Type "Indoor Hub System" as the device name</li>
                                    <li>Click "Generate"</li>
                                    <li>Copy the 16-character app password (it will look like: <code>abcd efgh ijkl mnop</code>)</li>
                                </ol>
                                <div class="alert alert-success">
                                    <small><i class="fas fa-shield-alt me-2"></i>This app password is used instead of your regular Gmail password for security</small>
                                </div>
                            </div>
                        </div>

                        <!-- Step 3 -->
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><span class="badge bg-primary me-2">3</span>Update Email Configuration</h6>
                            </div>
                            <div class="card-body">
                                <p>Replace the app password in your email configuration:</p>
                                <div class="bg-dark text-light p-3 rounded">
                                    <code>
                                        // File: config/email_service.php<br>
                                        const SMTP_PASSWORD = 'your-16-character-app-password'; // Replace this
                                    </code>
                                </div>
                                <div class="mt-3">
                                    <button class="btn btn-warning btn-sm" onclick="showPasswordForm()">
                                        <i class="fas fa-key me-2"></i>Update App Password Now
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Password Update Form -->
                        <div id="passwordForm" class="card mb-3" style="display: none;">
                            <div class="card-header bg-success text-white">
                                <h6 class="mb-0"><i class="fas fa-edit me-2"></i>Update App Password</h6>
                            </div>
                            <div class="card-body">
                                <form action="update_email_config.php" method="POST">
                                    <div class="mb-3">
                                        <label for="app_password" class="form-label">Gmail App Password</label>
                                        <input type="password" class="form-control" id="app_password" name="app_password" 
                                               placeholder="Enter your 16-character app password" required>
                                        <div class="form-text">Example: abcd efgh ijkl mnop (spaces will be automatically removed)</div>
                                    </div>
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-save me-2"></i>Update Configuration
                                    </button>
                                    <button type="button" class="btn btn-secondary" onclick="hidePasswordForm()">
                                        Cancel
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Step 4 -->
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><span class="badge bg-primary me-2">4</span>Test Email Functionality</h6>
                            </div>
                            <div class="card-body">
                                <p>After updating the app password, test the email system:</p>
                                <div class="d-flex gap-2">
                                    <a href="test_email.php" class="btn btn-primary">
                                        <i class="fas fa-paper-plane me-2"></i>Test Email Service
                                    </a>
                                    <a href="admin/dashboard.php" class="btn btn-success">
                                        <i class="fas fa-user-plus me-2"></i>Create Test User
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Troubleshooting -->
                        <div class="card">
                            <div class="card-header bg-warning">
                                <h6 class="mb-0"><i class="fas fa-tools me-2"></i>Troubleshooting</h6>
                            </div>
                            <div class="card-body">
                                <h6>Common Issues:</h6>
                                <ul>
                                    <li><strong>App Password not working:</strong> Make sure 2-factor authentication is enabled first</li>
                                    <li><strong>Emails not sending:</strong> Check XAMPP mail configuration or use PHPMailer library</li>
                                    <li><strong>Permission denied:</strong> Ensure Gmail allows "Less secure app access" (if not using app passwords)</li>
                                </ul>
                                
                                <h6 class="mt-3">Alternative Solutions:</h6>
                                <div class="alert alert-info">
                                    <p class="mb-2"><strong>For Local Development:</strong></p>
                                    <p class="mb-0">If Gmail setup is complex, the system will log emails to files in <code>email_logs/</code> directory for testing purposes.</p>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showPasswordForm() {
            document.getElementById('passwordForm').style.display = 'block';
            document.getElementById('app_password').focus();
        }
        
        function hidePasswordForm() {
            document.getElementById('passwordForm').style.display = 'none';
        }
    </script>
</body>
</html>
