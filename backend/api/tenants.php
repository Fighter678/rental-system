<?php
/**
 * Tenant Management API
 */

require_once 'api_headers.php';
require_once '../config/config.php';

$database = new Database();
$conn = $database->getConnection();
$input = Utils::getJsonInput();

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {

    case 'add_tenant':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $required = ['property_id', 'full_name', 'email', 'phone', 'monthly_rent', 'lease_start_date'];
        $errors = Utils::validateRequired($input, $required);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        $stmt = $conn->prepare("INSERT INTO tenants (property_id, full_name, email, phone, monthly_rent, lease_start_date, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
        $stmt->bind_param("isssds", 
            $input['property_id'],
            $input['full_name'],
            $input['email'],
            $input['phone'],
            $input['monthly_rent'],
            $input['lease_start_date']
        );

        if ($stmt->execute()) {
            Response::success(
                ['tenant_id' => $conn->insert_id],
                'Tenant added successfully',
                201
            );
        } else {
            Response::error('Failed to add tenant');
        }
        break;

    case 'get_tenants':
        $query = "SELECT * FROM tenants WHERE status = 'active' ORDER BY created_at DESC";
        $result = $conn->query($query);

        $tenants = [];
        while ($row = $result->fetch_assoc()) {
            $tenants[] = $row;
        }

        Response::success(['tenants' => $tenants], 'Tenants retrieved successfully');
        break;

    case 'get_tenant':
        $tenantId = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($tenantId === 0) {
            Response::error('Tenant ID required');
        }

        $stmt = $conn->prepare("SELECT * FROM tenants WHERE id = ?");
        $stmt->bind_param("i", $tenantId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::notFound('Tenant not found');
        }

        $tenant = $result->fetch_assoc();
        Response::success(['tenant' => $tenant]);
        break;

    case 'update_tenant':
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            Response::error('Method not allowed', 405);
        }

        $tenantId = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($tenantId === 0) {
            Response::error('Tenant ID required');
        }

        $updateFields = [];
        $params = [];
        $types = '';

        if (isset($input['full_name'])) {
            $updateFields[] = 'full_name = ?';
            $params[] = $input['full_name'];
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
        if (isset($input['monthly_rent'])) {
            $updateFields[] = 'monthly_rent = ?';
            $params[] = $input['monthly_rent'];
            $types .= 'd';
        }
        if (isset($input['status'])) {
            $updateFields[] = 'status = ?';
            $params[] = $input['status'];
            $types .= 's';
        }

        if (empty($updateFields)) {
            Response::error('No fields to update');
        }

        $params[] = $tenantId;
        $types .= 'i';

        $query = "UPDATE tenants SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            Response::success(null, 'Tenant updated successfully');
        } else {
            Response::error('Failed to update tenant');
        }
        break;

    case 'delete_tenant':
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            Response::error('Method not allowed', 405);
        }

        $tenantId = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($tenantId === 0) {
            Response::error('Tenant ID required');
        }

        // Soft delete - set status to inactive
        $stmt = $conn->prepare("UPDATE tenants SET status = 'inactive' WHERE id = ?");
        $stmt->bind_param("i", $tenantId);

        if ($stmt->execute()) {
            Response::success(null, 'Tenant removed successfully');
        } else {
            Response::error('Failed to remove tenant');
        }
        break;

    default:
        Response::error('Invalid action', 400);
}

$database->closeConnection();
?>
