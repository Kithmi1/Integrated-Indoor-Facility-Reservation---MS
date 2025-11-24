<?php
/**
 * Database Configuration Class
 * Handles database connection using PDO
 */

class Database {
    // Database configuration
    private $host = "localhost";
    private $db_name = "indoor_hub_db";
    private $username = "root";
    private $password = "";
    private $conn;

    /**
     * Get database connection
     * @return PDO|null
     */
    public function getConnection() {
        $this->conn = null;

        try {
            // Create PDO connection
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8",
                $this->username,
                $this->password
            );
            
            // Set PDO attributes
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            
        } catch(PDOException $exception) {
            // Log error and show user-friendly message
            error_log("Connection error: " . $exception->getMessage());
            
            // In production, you might want to redirect to an error page
            if (php_sapi_name() !== 'cli') {
                die("Database connection failed. Please try again later.");
            } else {
                die("Database connection failed: " . $exception->getMessage());
            }
        }

        return $this->conn;
    }

    /**
     * Close database connection
     */
    public function closeConnection() {
        $this->conn = null;
    }

    /**
     * Test database connection
     * @return bool
     */
    public function testConnection() {
        try {
            $connection = $this->getConnection();
            return $connection !== null;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get database configuration for setup
     * @return array
     */
    public function getConfig() {
        return [
            'host' => $this->host,
            'database' => $this->db_name,
            'username' => $this->username,
            'password' => $this->password
        ];
    }

    /**
     * Create database if it doesn't exist
     * @return bool
     */
    public function createDatabase() {
        try {
            // Connect without specifying database
            $conn = new PDO(
                "mysql:host=" . $this->host . ";charset=utf8",
                $this->username,
                $this->password
            );
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Create database
            $sql = "CREATE DATABASE IF NOT EXISTS `" . $this->db_name . "` 
                    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            $conn->exec($sql);

            return true;
        } catch(PDOException $exception) {
            error_log("Database creation error: " . $exception->getMessage());
            return false;
        }
    }

    /**
     * Execute SQL file
     * @param string $sqlFile
     * @return bool
     */
    public function executeSqlFile($sqlFile) {
        try {
            if (!file_exists($sqlFile)) {
                throw new Exception("SQL file not found: " . $sqlFile);
            }

            $conn = $this->getConnection();
            $sql = file_get_contents($sqlFile);
            
            // Split SQL file into individual statements
            $statements = array_filter(
                array_map('trim', explode(';', $sql)),
                function($statement) {
                    return !empty($statement) && !preg_match('/^--/', $statement);
                }
            );

            // Execute each statement
            foreach ($statements as $statement) {
                if (trim($statement)) {
                    $conn->exec($statement);
                }
            }

            return true;
        } catch (Exception $e) {
            error_log("SQL execution error: " . $e->getMessage());
            return false;
        }
    }
}

// Database connection helper function
function getDbConnection() {
    $database = new Database();
    return $database->getConnection();
}
?>
