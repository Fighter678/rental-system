<?php
/**
 * Sample Data Insertion Script
 * Populates the database with sample data for testing
 */

require_once __DIR__ . '/config/Database.php';

$database = new Database();
$conn = $database->getConnection();

echo "Inserting sample data...\n\n";

// 1. Add sample users
$users = [
    ['John Doe', 'john@example.com', '555-0101', 'johndoe', 'password123'],
    ['Jane Smith', 'jane@example.com', '555-0102', 'janesmith', 'password123'],
    ['Mike Johnson', 'mike@example.com', '555-0103', 'mikej', 'password123'],
];

foreach ($users as $user) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $user[1]);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        $hashedPassword = password_hash($user[4], PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO users (fullname, email, phone, username, password) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $user[0], $user[1], $user[2], $user[3], $hashedPassword);
        $stmt->execute();
        echo "✓ Added user: {$user[0]}\n";
    }
}

// 2. Add sample properties
$properties = [
    ['Downtown Apartment Complex', '123 Main Street, City'],
    ['Suburban Housing Complex', '456 Oak Avenue, Suburb'],
    ['Beach View Apartments', '789 Coastal Road, Beach City'],
];

$propertyIds = [];
foreach ($properties as $property) {
    $stmt = $conn->prepare("SELECT id FROM properties WHERE property_name = ?");
    $stmt->bind_param("s", $property[0]);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt = $conn->prepare("INSERT INTO properties (property_name, address, property_type) VALUES (?, ?, 'apartment')");
        $stmt->bind_param("ss", $property[0], $property[1]);
        $stmt->execute();
        $propertyIds[] = $conn->lastInsertId();
        echo "✓ Added property: {$property[0]}\n";
    } else {
        $row = $result->fetch_assoc();
        $propertyIds[] = $row['id'];
    }
}

// 3. Add sample tenants
$tenants = [
    [1, 'John Doe', 'john@example.com', '555-0101', 1200.00, 1, '2023-01-15', '2025-01-14'],
    [1, 'Jane Smith', 'jane@example.com', '555-0102', 950.00, 2, '2023-06-01', '2025-05-31'],
    [2, 'Mike Johnson', 'mike@example.com', '555-0103', 1500.00, 3, '2023-03-10', '2025-03-09'],
    [2, 'Sarah Williams', 'sarah@example.com', '555-0104', 1100.00, null, '2023-09-01', '2025-08-31'],
    [3, 'Robert Brown', 'robert@example.com', '555-0105', 1800.00, null, '2023-11-15', '2025-11-14'],
];

foreach ($tenants as $tenant) {
    $stmt = $conn->prepare("SELECT id FROM tenants WHERE email = ? AND property_id = ?");
    $stmt->bind_param("si", $tenant[2], $tenant[1]);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        $stmt = $conn->prepare("INSERT INTO tenants (property_id, user_id, full_name, email, phone, monthly_rent, lease_start_date, lease_end_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')");
        $stmt->bind_param("iisssds", $tenant[1], $tenant[5], $tenant[2], $tenant[3], $tenant[4], $tenant[6], $tenant[7], $tenant[8]);
        $stmt->execute();
        $tenantId = $conn->lastInsertId();
        echo "✓ Added tenant: {$tenant[2]}\n";
    }
}

// 4. Add sample payments
$currentYear = date('Y');
$currentMonth = date('m');

for ($month = 1; $month <= 12; $month++) {
    $paymentMonth = sprintf("%04d-%02d", $currentYear, $month);
    $paymentDate = date('Y-m-d', strtotime("$paymentMonth-05"));
    
    // Payments for tenants
    $stmt = $conn->prepare("SELECT id FROM payments WHERE payment_month = ? LIMIT 1");
    $stmt->bind_param("s", $paymentMonth);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        // Get all tenants
        $tenantsResult = $conn->query("SELECT id, monthly_rent FROM tenants WHERE status = 'active'");
        
        while ($tenantRow = $tenantsResult->fetch_assoc()) {
            $referenceId = 'PAY-' . strtoupper(uniqid());
            $status = ($month < $currentMonth || ($month == $currentMonth && date('d') > 5)) ? 'completed' : 'pending';
            
            $stmt = $conn->prepare("INSERT INTO payments (tenant_id, amount, payment_month, payment_date, payment_method, status, reference_id) VALUES (?, ?, ?, ?, 'bank_transfer', ?, ?)");
            $stmt->bind_param("idsss", $tenantRow['id'], $tenantRow['monthly_rent'], $paymentMonth, $paymentDate, $status, $referenceId);
            $stmt->execute();
        }
        
        echo "✓ Added payments for: $paymentMonth\n";
    }
}

echo "\n✅ Sample data insertion complete!\n";
echo "You can now log in and test the system.\n";

$database->closeConnection();
?>
