<?php
/**
 * Admin Dashboard API
 */

require_once 'api_headers.php';
require_once '../config/config.php';

$database = new Database();
$conn = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {

    case 'get_dashboard_stats':
        // Total tenants
        $result = $conn->query("SELECT COUNT(*) as total FROM tenants WHERE status = 'active'");
        $row = $result->fetch_assoc();
        $totalTenants = $row['total'] ?? 0;

        // Total completed payments
        $result = $conn->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed'");
        $row = $result->fetch_assoc();
        $totalPayments = $row['total'] ?? 0;

        // Pending payments
        $result = $conn->query("SELECT COUNT(*) as count, SUM(amount) as amount FROM payments WHERE status = 'pending'");
        $row = $result->fetch_assoc();
        $pendingCount = $row['count'] ?? 0;
        $pendingAmount = $row['amount'] ?? 0;

        // Overdue payments
        $result = $conn->query("SELECT COUNT(*) as count, SUM(amount) as amount FROM payments WHERE status = 'overdue'");
        $row = $result->fetch_assoc();
        $overdueCount = $row['count'] ?? 0;
        $overdueAmount = $row['amount'] ?? 0;

        Response::success([
            'total_tenants' => $totalTenants,
            'total_payments' => $totalPayments,
            'pending_payments' => ['count' => $pendingCount, 'amount' => $pendingAmount],
            'overdue_payments' => ['count' => $overdueCount, 'amount' => $overdueAmount]
        ]);
        break;

    case 'get_recent_payments':
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;

        $query = "SELECT p.*, t.full_name FROM payments p JOIN tenants t ON p.tenant_id = t.id ORDER BY p.created_at DESC LIMIT " . $limit;
        $result = $conn->query($query);

        $payments = [];
        while ($row = $result->fetch_assoc()) {
            $payments[] = $row;
        }

        Response::success(['payments' => $payments]);
        break;

    case 'get_property_stats':
        $query = "SELECT p.id, p.property_name, COUNT(t.id) as tenant_count, SUM(t.monthly_rent) as total_rent FROM properties p LEFT JOIN tenants t ON p.id = t.property_id AND t.status = 'active' GROUP BY p.id ORDER BY p.property_name";
        $result = $conn->query($query);

        $properties = [];
        while ($row = $result->fetch_assoc()) {
            $properties[] = $row;
        }

        Response::success(['properties' => $properties]);
        break;

    case 'generate_report':
        $reportType = isset($_GET['type']) ? $_GET['type'] : 'monthly';
        $month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

        if ($reportType === 'monthly') {
            $query = "SELECT p.*, t.full_name, t.email FROM payments p JOIN tenants t ON p.tenant_id = t.id WHERE p.payment_month = '" . $conn->escape_string($month) . "' ORDER BY p.created_at DESC";
        } else {
            $query = "SELECT p.*, t.full_name, t.email FROM payments p JOIN tenants t ON p.tenant_id = t.id WHERE YEAR(p.payment_date) = YEAR(NOW()) ORDER BY p.created_at DESC";
        }

        $result = $conn->query($query);

        $report = [];
        $totalAmount = 0;
        while ($row = $result->fetch_assoc()) {
            $report[] = $row;
            $totalAmount += $row['amount'];
        }

        Response::success([
            'report_type' => $reportType,
            'period' => $month,
            'data' => $report,
            'total_amount' => $totalAmount,
            'record_count' => count($report)
        ]);
        break;

    default:
        Response::error('Invalid action', 400);
}

$database->closeConnection();
?>
