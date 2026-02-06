<?php
/**
 * User Profile API
 */

require_once 'api_headers.php';
require_once '../config/config.php';

$database = new Database();
$conn = $database->getConnection();
$input = Utils::getJsonInput();

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {

    case 'get_profile':
        $userId = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($userId === 0) {
            Response::error('User ID required');
        }

        $stmt = $conn->prepare("SELECT id, fullname, email, phone, username, created_at, updated_at FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::notFound('User not found');
        }

        $user = $result->fetch_assoc();
        Response::success(['user' => $user]);
        break;

    case 'update_profile':
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            Response::error('Method not allowed', 405);
        }

        $userId = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($userId === 0) {
            Response::error('User ID required');
        }

        $updateFields = [];
        $params = [];
        $types = '';

        if (isset($input['fullname'])) {
            $updateFields[] = 'fullname = ?';
            $params[] = $input['fullname'];
            $types .= 's';
        }
        if (isset($input['email'])) {
            $updateFields[] = 'email = ?';
            $params[] = $input['email'];
            $types .= 's';
        }
        if (isset($input['phone'])) {
            $updateFields[] = 'phone = ?';
            $params[] = $input['phone'];
            $types .= 's';
        }

        if (empty($updateFields)) {
            Response::error('No fields to update');
        }

        $params[] = $userId;
        $types .= 'i';

        $query = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            Response::success(null, 'Profile updated successfully');
        } else {
            Response::error('Failed to update profile');
        }
        break;

    case 'change_password':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $userId = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $currentPassword = $input['current_password'] ?? '';
        $newPassword = $input['new_password'] ?? '';

        if ($userId === 0) {
            Response::error('User ID required');
        }

        if (empty($currentPassword) || empty($newPassword)) {
            Response::error('Current password and new password required');
        }

        // Get current password hash
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::notFound('User not found');
        }

        $user = $result->fetch_assoc();

        if (!password_verify($currentPassword, $user['password'])) {
            Response::error('Current password is incorrect');
        }

        $hashedNewPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashedNewPassword, $userId);

        if ($stmt->execute()) {
            Response::success(null, 'Password changed successfully');
        } else {
            Response::error('Failed to change password');
        }
        break;

    case 'get_user_payments':
        $userId = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($userId === 0) {
            Response::error('User ID required');
        }

        // Get tenant associated with user
        $stmt = $conn->prepare("SELECT id FROM tenants WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::success(['payments' => []]);
            break;
        }

        $tenant = $result->fetch_assoc();
        $tenantId = $tenant['id'];

        // Get payments for this tenant
        $stmt = $conn->prepare("SELECT * FROM payments WHERE tenant_id = ? ORDER BY payment_date DESC");
        $stmt->bind_param("i", $tenantId);
        $stmt->execute();
        $result = $stmt->get_result();

        $payments = [];
        while ($row = $result->fetch_assoc()) {
            $payments[] = $row;
        }

        Response::success(['payments' => $payments]);
        break;

    case 'get_user_tenant_info':
        $userId = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($userId === 0) {
            Response::error('User ID required');
        }

        $stmt = $conn->prepare("SELECT t.*, p.property_name, p.address FROM tenants t JOIN properties p ON t.property_id = p.id WHERE t.user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::notFound('Tenant information not found');
        }

        $tenant = $result->fetch_assoc();
        Response::success(['tenant' => $tenant]);
        break;

    default:
        Response::error('Invalid action', 400);
}

$database->closeConnection();
?>
