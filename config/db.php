<?php
// config/db.php - Database Configuration

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database credentials - UPDATE THESE
define('DB_HOST', 'localhost');
define('DB_USER', 'root');  // Your MySQL username
define('DB_PASS', '');      // Your MySQL password
define('DB_NAME', 'newsstream_pro');

// News API Configuration
define('NEWS_API_KEY', 'YOUR_NEWS_API_KEY_HERE'); // Get from https://newsapi.org
define('NEWS_API_URL', 'https://newsapi.org/v2/');

// Pagination
define('ITEMS_PER_PAGE', 12);

// Available categories
define('CATEGORIES', [
    'business' => 'Business',
    'technology' => 'Technology',
    'sports' => 'Sports',
    'health' => 'Health',
    'entertainment' => 'Entertainment',
    'science' => 'Science',
    'general' => 'General'
]);

class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            
            $this->conn = new PDO(
                $dsn,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                ]
            );
        } catch(PDOException $e) {
            // Log error and show user-friendly message
            error_log("Database Connection Error: " . $e->getMessage());
            die("Database connection failed. Please check your configuration. Error: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    // Prevent cloning
    private function __clone() {}
    
    // Prevent unserialization
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// Helper function to get database connection
function getDB() {
    return Database::getInstance()->getConnection();
}

// Test database connection (comment out after setup)
// try {
//     $test = getDB();
//     error_log("Database connection successful!");
// } catch (Exception $e) {
//     error_log("Database connection failed: " . $e->getMessage());
// }
?>
