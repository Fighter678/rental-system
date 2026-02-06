<?php
/**
 * Database Configuration and Connection Class
 * Handles all database operations with MySQLi
 */

class Database {
    private $host = 'localhost';
    private $db_user = 'root';
    private $db_pass = '87654321';
    private $db_name = 'rental_system';
    private $conn;

    // Constructor - Create connection
    public function __construct() {
        $this->connect();
    }

    // Create database connection
    public function connect() {
        $this->conn = new mysqli(
            $this->host,
            $this->db_user,
            $this->db_pass,
            $this->db_name
        );

        // Check connection
        if ($this->conn->connect_error) {
            die(json_encode([
                'success' => false,
                'message' => 'Database connection failed: ' . $this->conn->connect_error
            ]));
        }

        $this->conn->set_charset("utf8mb4");
        return $this->conn;
    }

    // Get connection
    public function getConnection() {
        return $this->conn;
    }

    // Close connection
    public function closeConnection() {
        if ($this->conn) {
            $this->conn->close();
        }
    }

    // Execute query
    public function query($sql) {
        return $this->conn->query($sql);
    }

    // Prepare statement
    public function prepare($sql) {
        return $this->conn->prepare($sql);
    }

    // Escape string
    public function escape($string) {
        return $this->conn->real_escape_string($string);
    }

    // Get last insert ID
    public function lastInsertId() {
        return $this->conn->insert_id;
    }

    // Get affected rows
    public function affectedRows() {
        return $this->conn->affected_rows;
    }

    // Initialize database tables
    public function initializeTables() {
        $queries = [
            // Admins table
            "CREATE TABLE IF NOT EXISTS admins (
                id INT PRIMARY KEY AUTO_INCREMENT,
                username VARCHAR(100) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                email VARCHAR(100),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",

            // Users table
            "CREATE TABLE IF NOT EXISTS users (
                id INT PRIMARY KEY AUTO_INCREMENT,
                fullname VARCHAR(150) NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                phone VARCHAR(20),
                username VARCHAR(100) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )",

            // Properties table
            "CREATE TABLE IF NOT EXISTS properties (
                id INT PRIMARY KEY AUTO_INCREMENT,
                property_name VARCHAR(150) NOT NULL,
                address TEXT NOT NULL,
                property_type VARCHAR(50),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",

            // Tenants table
            "CREATE TABLE IF NOT EXISTS tenants (
                id INT PRIMARY KEY AUTO_INCREMENT,
                property_id INT NOT NULL,
                user_id INT,
                full_name VARCHAR(150) NOT NULL,
                email VARCHAR(100),
                phone VARCHAR(20),
                monthly_rent DECIMAL(10, 2) NOT NULL,
                lease_start_date DATE,
                lease_end_date DATE,
                status ENUM('active', 'inactive', 'evicted') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (property_id) REFERENCES properties(id),
                FOREIGN KEY (user_id) REFERENCES users(id)
            )",

            // Payments table
            "CREATE TABLE IF NOT EXISTS payments (
                id INT PRIMARY KEY AUTO_INCREMENT,
                tenant_id INT NOT NULL,
                user_id INT,
                amount DECIMAL(10, 2) NOT NULL,
                payment_month VARCHAR(7),
                payment_date DATE NOT NULL,
                due_date DATE,
                payment_method VARCHAR(50),
                status ENUM('pending', 'completed', 'failed', 'overdue') DEFAULT 'pending',
                reference_id VARCHAR(100),
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (tenant_id) REFERENCES tenants(id),
                FOREIGN KEY (user_id) REFERENCES users(id)
            )",

            // Sessions table
            "CREATE TABLE IF NOT EXISTS sessions (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                session_token VARCHAR(255) UNIQUE NOT NULL,
                user_type ENUM('admin', 'user') NOT NULL,
                expires_at TIMESTAMP,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )",

            // Notifications table
            "CREATE TABLE IF NOT EXISTS notifications (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT,
                tenant_id INT,
                title VARCHAR(255),
                message TEXT,
                notification_type ENUM('email', 'sms', 'whatsapp', 'in_app') DEFAULT 'in_app',
                phone VARCHAR(20),
                data JSON,
                is_read BOOLEAN DEFAULT false,
                status ENUM('pending', 'sent', 'failed', 'queued') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (tenant_id) REFERENCES tenants(id)
            )",

            // Notification logs table
            "CREATE TABLE IF NOT EXISTS notification_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                tenant_id INT,
                notification_type VARCHAR(50),
                recipient VARCHAR(255),
                subject VARCHAR(255),
                message TEXT,
                status VARCHAR(50),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (tenant_id) REFERENCES tenants(id)
            )",

            // Reminder logs table
            "CREATE TABLE IF NOT EXISTS reminder_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                tenant_id INT,
                reminder_type ENUM('upcoming', 'due', 'overdue') DEFAULT 'upcoming',
                subject VARCHAR(255),
                sent_at TIMESTAMP,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (tenant_id) REFERENCES tenants(id)
            )"
        ];

        foreach ($queries as $query) {
            if (!$this->conn->query($query)) {
                echo "Error creating table: " . $this->conn->error . "\n";
            }
        }
    }
}
?>
