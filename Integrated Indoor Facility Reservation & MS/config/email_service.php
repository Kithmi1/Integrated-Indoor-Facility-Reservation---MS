<?php
/**
 * Email Configuration
 * Configure SMTP settings for sending automated notifications
 */

class EmailConfig {
    // SMTP Configuration
    const SMTP_HOST = 'smtp.gmail.com';
    const SMTP_PORT = 587;
    const SMTP_USERNAME = 'example@gmail.com'; // Your Gmail
    const SMTP_PASSWORD = 'your-app-password';    // Replace with Gmail App Password
    const SMTP_ENCRYPTION = 'tls';
    
    // Email Settings
    const FROM_EMAIL = 'example@gmail.com';  // Use your Gmail as sender
    const FROM_NAME = 'Indoor Hub System';
    const REPLY_TO = 'example@gmail.com';
    
    // Email Templates
    const TEMPLATES_PATH = __DIR__ . '/email_templates/';
    
    // System Settings
    const SITE_URL = 'http://localhost/Integrated%20Indoor%20Facility%20Reservation%20&%20MS';
    const SITE_NAME = 'Indoor Hub';
    const SUPPORT_EMAIL = 'support@indoorhub.lk';
}

/**
 * Email Service Class
 * Handles sending automated notifications
 */
class EmailService {
    private $config;
    
    public function __construct() {
        $this->config = new EmailConfig();
    }
    
    /**
     * Send welcome email with login credentials
     */
    public function sendWelcomeEmail($userEmail, $userName, $userRole, $password) {
        $subject = "Welcome to Indoor Hub - Your Account Details";
        
        $template = $this->getWelcomeEmailTemplate($userName, $userEmail, $userRole, $password);
        
        return $this->sendEmail($userEmail, $userName, $subject, $template);
    }
    
    /**
     * Send password reset email
     */
    public function sendPasswordResetEmail($userEmail, $userName, $resetToken) {
        $subject = "Indoor Hub - Password Reset Request";
        
        $resetLink = EmailConfig::SITE_URL . "/reset_password.php?token=" . $resetToken;
        $template = $this->getPasswordResetTemplate($userName, $resetLink);
        
        return $this->sendEmail($userEmail, $userName, $subject, $template);
    }
    
    /**
     * Send booking confirmation email
     */
    public function sendBookingConfirmation($userEmail, $userName, $bookingDetails) {
        $subject = "Booking Confirmation - Indoor Hub";
        
        $template = $this->getBookingConfirmationTemplate($userName, $bookingDetails);
        
        return $this->sendEmail($userEmail, $userName, $subject, $template);
    }
    
    /**
     * Core email sending function
     */
    private function sendEmail($toEmail, $toName, $subject, $htmlBody) {
        // Check if SMTP is configured
        if ($this->isTestMode()) {
            return $this->logEmail($toEmail, $toName, $subject, $htmlBody);
        }
        
        // Try to send real email using mail() function
        return $this->sendRealEmail($toEmail, $toName, $subject, $htmlBody);
    }
    
    /**
     * Send real email using PHP mail() function
     */
    private function sendRealEmail($toEmail, $toName, $subject, $htmlBody) {
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . EmailConfig::FROM_NAME . ' <' . EmailConfig::FROM_EMAIL . '>',
            'Reply-To: ' . EmailConfig::REPLY_TO,
            'X-Mailer: PHP/' . phpversion()
        ];
        
        $to = "$toName <$toEmail>";
        $headers_string = implode("\r\n", $headers);
        
        // Try to send email
        $result = mail($to, $subject, $htmlBody, $headers_string);
        
        if ($result) {
            // Also log successful emails
            $this->logEmail($toEmail, $toName, $subject, $htmlBody);
            
            return [
                'success' => true,
                'message' => 'Email sent successfully via PHP mail()',
                'email' => $toEmail
            ];
        } else {
            // Log failed attempt
            $this->logEmail($toEmail, $toName, $subject, "EMAIL SEND FAILED: " . $htmlBody);
            
            return [
                'success' => false,
                'error' => 'Failed to send email via PHP mail() function. Check server mail configuration.',
                'email' => $toEmail
            ];
        }
    }
    
    /**
     * Check if in test mode (no SMTP configured)
     */
    private function isTestMode() {
        return EmailConfig::SMTP_PASSWORD === 'your-app-password';
    }
    
    /**
     * Log email for testing/development
     */
    private function logEmail($toEmail, $toName, $subject, $htmlBody) {
        $logDir = __DIR__ . '/email_logs/';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }
        
        $logFile = $logDir . 'email_log_' . date('Y-m-d') . '.html';
        
        $emailLog = "
        <div style='border: 1px solid #ddd; margin: 20px 0; padding: 20px; background: #f9f9f9;'>
            <h3>Email Sent: " . date('Y-m-d H:i:s') . "</h3>
            <p><strong>To:</strong> $toName &lt;$toEmail&gt;</p>
            <p><strong>Subject:</strong> $subject</p>
            <div style='border: 1px solid #ccc; padding: 15px; background: white;'>
                $htmlBody
            </div>
        </div>";
        
        file_put_contents($logFile, $emailLog, FILE_APPEND | LOCK_EX);
        
        return [
            'success' => true,
            'message' => 'Email logged successfully (Test Mode)',
            'log_file' => $logFile
        ];
    }
    
    /**
     * Simulate email sending for demo
     */
    private function simulateEmailSending($toEmail, $toName, $subject, $htmlBody) {
        // Simulate some processing time
        usleep(500000); // 0.5 seconds
        
        return [
            'success' => true,
            'message' => 'Email sent successfully',
            'email' => $toEmail
        ];
    }
    
    /**
     * Get welcome email template
     */
    private function getWelcomeEmailTemplate($userName, $userEmail, $userRole, $password) {
        $loginUrl = EmailConfig::SITE_URL . '/login.php';
        $supportEmail = EmailConfig::SUPPORT_EMAIL;
        $siteName = EmailConfig::SITE_NAME;
        
        $roleDescriptions = [
            'CentreManager' => 'Centre Manager - You can manage facilities, bookings, and generate reports.',
            'Trainer' => 'Trainer - You can manage training sessions, clients, and your schedule.',
            'RegisteredUser' => 'Registered User - You can book facilities and training sessions.'
        ];
        
        $roleDescription = $roleDescriptions[$userRole] ?? $userRole;
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Welcome to $siteName</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #007bff, #0056b3); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0;'>
                <h1 style='margin: 0; font-size: 28px;'>🏢 Welcome to $siteName</h1>
                <p style='margin: 10px 0 0 0; font-size: 18px;'>Your account has been created successfully!</p>
            </div>
            
            <div style='background: white; padding: 30px; border: 1px solid #ddd; border-top: none;'>
                <h2 style='color: #007bff; margin-top: 0;'>Hello $userName,</h2>
                
                <p>Welcome to Indoor Hub! Your account has been created and you can now access our platform.</p>
                
                <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #007bff; margin: 20px 0;'>
                    <h3 style='margin-top: 0; color: #007bff;'>🔑 Your Login Credentials</h3>
                    <p style='margin: 10px 0;'><strong>Email:</strong> $userEmail</p>
                    <p style='margin: 10px 0;'><strong>Password:</strong> <code style='background: #e9ecef; padding: 2px 6px; border-radius: 4px;'>$password</code></p>
                    <p style='margin: 10px 0;'><strong>Role:</strong> $roleDescription</p>
                </div>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$loginUrl' style='background: #007bff; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>
                        🚀 Login to Your Account
                    </a>
                </div>
                
                <div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                    <h4 style='margin-top: 0; color: #856404;'>🔒 Security Instructions</h4>
                    <ul style='margin: 10px 0; padding-left: 20px;'>
                        <li>Change your password after first login</li>
                        <li>Keep your login credentials secure</li>
                        <li>Never share your password with others</li>
                        <li>Contact support if you face any issues</li>
                    </ul>
                </div>
                
                <div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                    <h4 style='margin-top: 0; color: #155724;'>📞 Need Help?</h4>
                    <p style='margin: 5px 0;'>If you have any questions or need assistance:</p>
                    <ul style='margin: 10px 0; padding-left: 20px;'>
                        <li>Email us at: <a href='mailto:$supportEmail' style='color: #007bff;'>$supportEmail</a></li>
                        <li>Login URL: <a href='$loginUrl' style='color: #007bff;'>$loginUrl</a></li>
                    </ul>
                </div>
                
                <hr style='border: none; border-top: 1px solid #ddd; margin: 30px 0;'>
                
                <p style='text-align: center; color: #666; font-size: 14px;'>
                    Thank you for joining Indoor Hub!<br>
                    <strong>The Indoor Hub Team</strong>
                </p>
            </div>
            
            <div style='background: #f8f9fa; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; border: 1px solid #ddd; border-top: none;'>
                <p style='margin: 0; color: #666; font-size: 12px;'>
                    This is an automated message. Please do not reply to this email.<br>
                    © " . date('Y') . " Indoor Hub. All rights reserved.
                </p>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Get password reset email template
     */
    private function getPasswordResetTemplate($userName, $resetLink) {
        $siteName = EmailConfig::SITE_NAME;
        $supportEmail = EmailConfig::SUPPORT_EMAIL;
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Password Reset - $siteName</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #dc3545, #bd2130); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0;'>
                <h1 style='margin: 0; font-size: 28px;'>🔒 Password Reset Request</h1>
                <p style='margin: 10px 0 0 0; font-size: 18px;'>$siteName</p>
            </div>
            
            <div style='background: white; padding: 30px; border: 1px solid #ddd; border-top: none;'>
                <h2 style='color: #dc3545; margin-top: 0;'>Hello $userName,</h2>
                
                <p>We received a request to reset your password for your Indoor Hub account.</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$resetLink' style='background: #dc3545; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>
                        🔑 Reset Your Password
                    </a>
                </div>
                
                <div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                    <p style='margin: 0;'><strong>Important:</strong> This link will expire in 1 hour for security reasons.</p>
                </div>
                
                <p>If you didn't request this password reset, you can safely ignore this email. Your password will remain unchanged.</p>
                
                <p>If you need assistance, please contact us at <a href='mailto:$supportEmail' style='color: #007bff;'>$supportEmail</a></p>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Get booking confirmation template
     */
    private function getBookingConfirmationTemplate($userName, $bookingDetails) {
        $siteName = EmailConfig::SITE_NAME;
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Booking Confirmation - $siteName</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #28a745, #1e7e34); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0;'>
                <h1 style='margin: 0; font-size: 28px;'>✅ Booking Confirmed</h1>
                <p style='margin: 10px 0 0 0; font-size: 18px;'>$siteName</p>
            </div>
            
            <div style='background: white; padding: 30px; border: 1px solid #ddd; border-top: none;'>
                <h2 style='color: #28a745; margin-top: 0;'>Hello $userName,</h2>
                
                <p>Your booking has been confirmed! Here are the details:</p>
                
                <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #28a745; margin: 20px 0;'>
                    <h3 style='margin-top: 0; color: #28a745;'>📅 Booking Details</h3>
                    <!-- Booking details would be inserted here -->
                    <p>Booking details will be displayed here based on the booking information passed to the function.</p>
                </div>
                
                <p>We look forward to seeing you at our facility!</p>
            </div>
        </body>
        </html>";
    }
}
?>
