<?php
/**
 * Properties Management API
 */

require_once 'api_headers.php';
require_once '../config/config.php';

$database = new Database();
$conn = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {

    case 'get_properties':
        // Get all properties
        $query = "SELECT id, property_name, address, property_type FROM properties ORDER BY created_at DESC";
        $result = $conn->query($query);

        $properties = [];
        while ($row = $result->fetch_assoc()) {
            $properties[] = $row;
        }

        Response::success(['properties' => $properties], 'Properties retrieved successfully');
        break;

    case 'get_property':
        $propertyId = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($propertyId === 0) {
            Response::error('Property ID required');
        }

        $stmt = $conn->prepare("SELECT * FROM properties WHERE id = ?");
        $stmt->bind_param("i", $propertyId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::notFound('Property not found');
        }

        $property = $result->fetch_assoc();
        Response::success(['property' => $property]);
        break;

    case 'add_property':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $input = Utils::getJsonInput();
        $required = ['property_name', 'address', 'property_type'];
        $errors = Utils::validateRequired($input, $required);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        $stmt = $conn->prepare("INSERT INTO properties (property_name, address, property_type) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", 
            $input['property_name'],
            $input['address'],
            $input['property_type']
        );

        if ($stmt->execute()) {
            Response::success(
                ['property_id' => $conn->insert_id],
                'Property added successfully',
                201
            );
        } else {
            Response::error('Failed to add property');
        }
        break;

    case 'update_property':
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            Response::error('Method not allowed', 405);
        }

        $input = Utils::getJsonInput();
        $propertyId = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($propertyId === 0) {
            Response::error('Property ID required');
        }

        $stmt = $conn->prepare("UPDATE properties SET property_name = ?, address = ?, property_type = ? WHERE id = ?");
        $stmt->bind_param("sssi", 
            $input['property_name'],
            $input['address'],
            $input['property_type'],
            $propertyId
        );

        if ($stmt->execute()) {
            Response::success([], 'Property updated successfully');
        } else {
            Response::error('Failed to update property');
        }
        break;

    case 'delete_property':
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            Response::error('Method not allowed', 405);
        }

        $propertyId = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($propertyId === 0) {
            Response::error('Property ID required');
        }

        $stmt = $conn->prepare("DELETE FROM properties WHERE id = ?");
        $stmt->bind_param("i", $propertyId);

        if ($stmt->execute()) {
            Response::success([], 'Property deleted successfully');
        } else {
            Response::error('Failed to delete property');
        }
        break;

    default:
        Response::error('Invalid action');
}
?>
