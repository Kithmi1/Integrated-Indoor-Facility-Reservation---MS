<?php
/**
 * Database Setup Script
 * Run this file to create the database and tables
 */

require_once 'database.php';

// Display setup information
echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Indoor Hub - Database Setup</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
    <link href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css' rel='stylesheet'>
</head>
<body class='bg-light'>
    <div class='container mt-5'>
        <div class='row justify-content-center'>
            <div class='col-md-8'>
                <div class='card shadow'>
                    <div class='card-header bg-primary text-white'>
                        <h3 class='mb-0'><i class='fas fa-database me-2'></i>Indoor Hub Database Setup</h3>
                    </div>
                    <div class='card-body'>";

try {
    // Initialize database class
    $database = new Database();
    
    echo "<div class='alert alert-info'>
            <i class='fas fa-info-circle me-2'></i>
            Starting database setup process...
          </div>";
    
    // Step 1: Create database
    echo "<div class='setup-step mb-3'>
            <h5><i class='fas fa-plus-circle text-primary me-2'></i>Step 1: Creating Database</h5>";
    
    if ($database->createDatabase()) {
        echo "<div class='alert alert-success'>
                <i class='fas fa-check me-2'></i>
                Database 'indoor_hub_db' created successfully!
              </div>";
    } else {
        echo "<div class='alert alert-warning'>
                <i class='fas fa-exclamation-triangle me-2'></i>
                Database already exists or creation failed.
              </div>";
    }
    echo "</div>";
    
    // Step 2: Test connection
    echo "<div class='setup-step mb-3'>
            <h5><i class='fas fa-plug text-success me-2'></i>Step 2: Testing Connection</h5>";
    
    if ($database->testConnection()) {
        echo "<div class='alert alert-success'>
                <i class='fas fa-check me-2'></i>
                Database connection successful!
              </div>";
    } else {
        throw new Exception("Database connection failed!");
    }
    echo "</div>";
    
    // Step 3: Execute schema
    echo "<div class='setup-step mb-3'>
            <h5><i class='fas fa-table text-info me-2'></i>Step 3: Creating Tables</h5>";
    
    $schemaFile = __DIR__ . '/schema.sql';
    if ($database->executeSqlFile($schemaFile)) {
        echo "<div class='alert alert-success'>
                <i class='fas fa-check me-2'></i>
                Database tables created successfully!
              </div>";
    } else {
        echo "<div class='alert alert-danger'>
                <i class='fas fa-times me-2'></i>
                Failed to create tables. Please check the schema.sql file.
              </div>";
    }
    echo "</div>";
    
    // Step 4: Setup complete
    echo "<div class='alert alert-success text-center'>
            <h4><i class='fas fa-check-circle me-2'></i>Setup Complete!</h4>
            <p class='mb-3'>Your Indoor Hub database has been set up successfully.</p>
            <a href='../index.php' class='btn btn-primary btn-lg'>
                <i class='fas fa-home me-2'></i>Go to Homepage
            </a>
          </div>";
    
    // Display configuration info
    $config = $database->getConfig();
    echo "<div class='mt-4'>
            <h5>Database Configuration:</h5>
            <ul class='list-group list-group-flush'>
                <li class='list-group-item d-flex justify-content-between'>
                    <span><strong>Host:</strong></span>
                    <span>{$config['host']}</span>
                </li>
                <li class='list-group-item d-flex justify-content-between'>
                    <span><strong>Database:</strong></span>
                    <span>{$config['database']}</span>
                </li>
                <li class='list-group-item d-flex justify-content-between'>
                    <span><strong>Username:</strong></span>
                    <span>{$config['username']}</span>
                </li>
            </ul>
          </div>";

} catch (Exception $e) {
    echo "<div class='alert alert-danger'>
            <h5><i class='fas fa-exclamation-triangle me-2'></i>Setup Failed!</h5>
            <p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
            <hr>
            <h6>Troubleshooting Steps:</h6>
            <ul>
                <li>Make sure XAMPP MySQL service is running</li>
                <li>Check database credentials in config/database.php</li>
                <li>Ensure MySQL port 3306 is available</li>
                <li>Check file permissions</li>
            </ul>
          </div>";
}

echo "          </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>";
?>
