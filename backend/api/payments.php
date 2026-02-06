<?php
/**
 * Payment API Endpoints
 */

require_once 'api_headers.php';
require_once '../config/config.php';

$database = new Database();
$conn = $database->getConnection();
$input = Utils::getJsonInput();

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {

    case 'record_payment':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $required = ['tenant_id', 'amount', 'payment_date', 'payment_method'];
        $errors = Utils::validateRequired($input, $required);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // Get current month if not specified
        $paymentMonth = $input['payment_month'] ?? date('Y-m');
        $referenceId = 'PAY-' . strtoupper(uniqid());

        $stmt = $conn->prepare("INSERT INTO payments (tenant_id, user_id, amount, payment_month, payment_date, payment_method, status, reference_id) VALUES (?, ?, ?, ?, ?, ?, 'completed', ?)");
        $userId = $input['user_id'] ?? null;
        $status = 'completed';
        $stmt->bind_param("iidssss", 
            $input['tenant_id'],
            $userId,
            $input['amount'],
            $paymentMonth,
            $input['payment_date'],
            $input['payment_method'],
            $referenceId
        );

        if ($stmt->execute()) {
            Response::success(
                ['payment_id' => $conn->insert_id, 'reference_id' => $referenceId],
                'Payment recorded successfully',
                201
            );
        } else {
            Response::error('Failed to record payment');
        }
        break;

    case 'get_payments':
        $tenantId = isset($_GET['tenant_id']) ? intval($_GET['tenant_id']) : null;
        $status = isset($_GET['status']) ? $_GET['status'] : null;

        $query = "SELECT p.*, t.full_name, t.email FROM payments p JOIN tenants t ON p.tenant_id = t.id WHERE 1=1";
        
        if ($tenantId) {
            $query .= " AND p.tenant_id = " . intval($tenantId);
        }
        if ($status) {
            $query .= " AND p.status = '" . $conn->escape_string($status) . "'";
        }

        $query .= " ORDER BY p.created_at DESC";
        $result = $conn->query($query);

        $payments = [];
        while ($row = $result->fetch_assoc()) {
            $payments[] = $row;
        }

        Response::success(['payments' => $payments]);
        break;

    case 'get_payment':
        $paymentId = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($paymentId === 0) {
            Response::error('Payment ID required');
        }

        $stmt = $conn->prepare("SELECT p.*, t.full_name, t.email FROM payments p JOIN tenants t ON p.tenant_id = t.id WHERE p.id = ?");
        $stmt->bind_param("i", $paymentId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::notFound('Payment not found');
        }

        $payment = $result->fetch_assoc();
        Response::success(['payment' => $payment]);
        break;

    case 'get_payment_history':
        $tenantId = isset($_GET['tenant_id']) ? intval($_GET['tenant_id']) : 0;

        if ($tenantId === 0) {
            Response::error('Tenant ID required');
        }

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

    case 'update_payment_status':
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            Response::error('Method not allowed', 405);
        }

        $paymentId = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $status = $input['status'] ?? '';

        if ($paymentId === 0) {
            Response::error('Payment ID required');
        }

        if (empty($status)) {
            Response::error('Status required');
        }

        $stmt = $conn->prepare("UPDATE payments SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $paymentId);

        if ($stmt->execute()) {
            Response::success(null, 'Payment status updated');
        } else {
            Response::error('Failed to update payment');
        }
        break;

    case 'get_dashboard_stats':
        // Total payments
        $result = $conn->query("SELECT COUNT(*) as total, SUM(amount) as sum FROM payments WHERE status = 'completed'");
        $row = $result->fetch_assoc();
        $totalPayments = $row['total'] ?? 0;
        $totalAmount = $row['sum'] ?? 0;

        // Pending payments
        $result = $conn->query("SELECT COUNT(*) as pending FROM payments WHERE status = 'pending'");
        $row = $result->fetch_assoc();
        $pendingPayments = $row['pending'] ?? 0;

        // Overdue payments
        $result = $conn->query("SELECT COUNT(*) as overdue FROM payments WHERE status = 'overdue'");
        $row = $result->fetch_assoc();
        $overduePayments = $row['overdue'] ?? 0;

        Response::success([
            'total_payments' => $totalPayments,
            'total_amount' => $totalAmount,
            'pending_payments' => $pendingPayments,
            'overdue_payments' => $overduePayments
        ]);
        break;

    default:
        Response::error('Invalid action', 400);
}

$database->closeConnection();
?>
