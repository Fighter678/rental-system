<?php
/**
 * Database Initialization Script
 * Run this once to set up database tables
 */

require_once __DIR__ . '/config/Database.php';

$database = new Database();

echo "Initializing database tables...\n";
$database->initializeTables();
echo "Database tables created successfully!\n";

// Add default admin
$conn = $database->getConnection();
$adminUsername = 'admin';
$adminPassword = password_hash('admin123', PASSWORD_BCRYPT);
$adminEmail = 'admin@rentalsystem.com';

$stmt = $conn->prepare("SELECT id FROM admins WHERE username = ?");
$stmt->bind_param("s", $adminUsername);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    $stmt = $conn->prepare("INSERT INTO admins (username, password, email) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $adminUsername, $adminPassword, $adminEmail);
    $stmt->execute();
    echo "Default admin created - Username: admin, Password: admin123\n";
} else {
    echo "Admin already exists\n";
}

// Add sample property
$propertyName = 'Downtown Apartment Complex';
$address = '123 Main Street, City';
$stmt = $conn->prepare("SELECT id FROM properties WHERE property_name = ?");
$stmt->bind_param("s", $propertyName);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    $stmt = $conn->prepare("INSERT INTO properties (property_name, address, property_type) VALUES (?, ?, 'apartment')");
    $stmt->bind_param("ss", $propertyName, $address);
    $stmt->execute();
    echo "Sample property created\n";
}

echo "\n✓ Database initialization complete!\n";
echo "Access the system at: http://localhost/rental-system-main/index.html\n";

$database->closeConnection();
?>
