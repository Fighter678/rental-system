<?php
/**
 * Reports API Endpoints
 * Generates various reports for dashboard and analysis
 */

require_once 'api_headers.php';
require_once '../config/config.php';

$database = new Database();
$conn = $database->getConnection();
$input = Utils::getJsonInput();

// Check authentication
if (!isset($input['session_token']) || !isset($input['user_type'])) {
    Response::error('Unauthorized', 401);
}

// Admin only
if ($input['user_type'] !== 'admin') {
    Response::error('Access denied', 403);
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {

    case 'dashboard_summary':
        // Get dashboard summary statistics
        
        // Total tenants
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tenants WHERE status = 'active'");
        $stmt->execute();
        $totalTenants = $stmt->get_result()->fetch_assoc()['total'];

        // Total monthly rent
        $stmt = $conn->prepare("SELECT SUM(monthly_rent) as total FROM tenants WHERE status = 'active'");
        $stmt->execute();
        $totalMonthlyRent = $stmt->get_result()->fetch_assoc()['total'];

        // Current month payments - completed
        $currentMonth = date('Y-m');
        $stmt = $conn->prepare(
            "SELECT COUNT(*) as count, SUM(amount) as total 
             FROM payments 
             WHERE payment_month = ? AND status = 'completed'"
        );
        $stmt->bind_param("s", $currentMonth);
        $stmt->execute();
        $paidPayments = $stmt->get_result()->fetch_assoc();

        // Current month payments - pending
        $stmt = $conn->prepare(
            "SELECT COUNT(*) as count, SUM(amount) as total 
             FROM payments 
             WHERE payment_month = ? AND status IN ('pending', 'overdue')"
        );
        $stmt->bind_param("s", $currentMonth);
        $stmt->execute();
        $unpaidPayments = $stmt->get_result()->fetch_assoc();

        // Overdue payments
        $stmt = $conn->prepare(
            "SELECT COUNT(*) as count, SUM(amount) as total 
             FROM payments 
             WHERE status = 'overdue'"
        );
        $stmt->execute();
        $overduePayments = $stmt->get_result()->fetch_assoc();

        $summary = [
            'total_tenants' => (int)$totalTenants,
            'total_monthly_rent' => (float)$totalMonthlyRent ?? 0,
            'paid_payments' => [
                'count' => (int)$paidPayments['count'] ?? 0,
                'total' => (float)$paidPayments['total'] ?? 0
            ],
            'unpaid_payments' => [
                'count' => (int)$unpaidPayments['count'] ?? 0,
                'total' => (float)$unpaidPayments['total'] ?? 0
            ],
            'overdue_payments' => [
                'count' => (int)$overduePayments['count'] ?? 0,
                'total' => (float)$overduePayments['total'] ?? 0
            ],
            'payment_percentage' => $totalTenants > 0 ? round(($paidPayments['count'] / $totalTenants) * 100, 2) : 0,
            'current_month' => $currentMonth
        ];

        Response::success($summary);
        break;

    case 'monthly_revenue':
        // Get monthly revenue report
        $stmt = $conn->prepare(
            "SELECT DATE_FORMAT(payment_month, '%Y-%m') as month, 
                    COUNT(*) as payments_count, 
                    SUM(amount) as total_amount
             FROM payments
             WHERE status = 'completed'
             GROUP BY DATE_FORMAT(payment_month, '%Y-%m')
             ORDER BY month DESC
             LIMIT 12"
        );
        $stmt->execute();
        $revenues = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        Response::success(['revenues' => $revenues, 'total_records' => count($revenues)]);
        break;

    case 'tenant_payment_status':
        // Get payment status for all tenants
        $currentMonth = date('Y-m');
        
        $stmt = $conn->prepare(
            "SELECT 
                t.id,
                t.full_name,
                t.email,
                t.phone,
                t.monthly_rent,
                COALESCE(p.amount, 0) as payment_amount,
                COALESCE(p.status, 'not_recorded') as payment_status,
                COALESCE(p.due_date, DATE_FORMAT(NOW(), '%Y-%m-01')) as due_date,
                t.status as tenant_status
             FROM tenants t
             LEFT JOIN payments p ON t.id = p.tenant_id AND p.payment_month = ?
             WHERE t.status = 'active'
             ORDER BY t.full_name"
        );
        $stmt->bind_param("s", $currentMonth);
        $stmt->execute();
        $tenantStatus = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        Response::success([
            'tenants' => $tenantStatus,
            'month' => $currentMonth,
            'total_tenants' => count($tenantStatus)
        ]);
        break;

    case 'outstanding_payments':
        // Get list of outstanding (unpaid) payments
        $stmt = $conn->prepare(
            "SELECT 
                p.id,
                t.full_name,
                t.email,
                p.amount,
                p.payment_month,
                p.due_date,
                p.status,
                DATEDIFF(NOW(), p.due_date) as days_overdue
             FROM payments p
             JOIN tenants t ON p.tenant_id = t.id
             WHERE p.status IN ('pending', 'overdue')
             ORDER BY p.due_date ASC"
        );
        $stmt->execute();
        $outstanding = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        Response::success([
            'outstanding_payments' => $outstanding,
            'total_count' => count($outstanding),
            'total_amount' => array_sum(array_column($outstanding, 'amount'))
        ]);
        break;

    case 'tenant_history':
        // Get payment history for a specific tenant
        if (!isset($input['tenant_id'])) {
            Response::validationError(['tenant_id' => 'Tenant ID is required']);
        }

        $stmt = $conn->prepare(
            "SELECT 
                id,
                amount,
                payment_month,
                payment_date,
                due_date,
                payment_method,
                status,
                reference_id,
                created_at
             FROM payments
             WHERE tenant_id = ?
             ORDER BY payment_date DESC
             LIMIT 24"
        );
        $stmt->bind_param("i", $input['tenant_id']);
        $stmt->execute();
        $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Calculate statistics
        $totalPaid = 0;
        $totalDue = 0;
        $paidCount = 0;

        foreach ($history as $payment) {
            if ($payment['status'] === 'completed') {
                $totalPaid += $payment['amount'];
                $paidCount++;
            } else {
                $totalDue += $payment['amount'];
            }
        }

        Response::success([
            'history' => $history,
            'statistics' => [
                'total_paid' => $totalPaid,
                'total_due' => $totalDue,
                'paid_count' => $paidCount,
                'unpaid_count' => count($history) - $paidCount,
                'payment_percentage' => count($history) > 0 ? round(($paidCount / count($history)) * 100, 2) : 0
            ]
        ]);
        break;

    case 'property_statistics':
        // Get statistics for each property
        $stmt = $conn->prepare(
            "SELECT 
                p.id,
                p.property_name,
                COUNT(DISTINCT t.id) as total_units,
                COUNT(DISTINCT CASE WHEN t.status = 'active' THEN t.id END) as active_units,
                SUM(CASE WHEN t.status = 'active' THEN t.monthly_rent ELSE 0 END) as monthly_revenue,
                COUNT(DISTINCT CASE WHEN pay.status = 'completed' AND pay.payment_month = DATE_FORMAT(NOW(), '%Y-%m') THEN pay.id END) as paid_units,
                COUNT(DISTINCT CASE WHEN pay.status IN ('pending', 'overdue') AND pay.payment_month = DATE_FORMAT(NOW(), '%Y-%m') THEN pay.id END) as unpaid_units
             FROM properties p
             LEFT JOIN tenants t ON p.id = t.property_id
             LEFT JOIN payments pay ON t.id = pay.tenant_id
             GROUP BY p.id, p.property_name
             ORDER BY p.property_name"
        );
        $stmt->execute();
        $propertyStats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        Response::success(['properties' => $propertyStats]);
        break;

    case 'collection_rate':
        // Calculate collection rate over time
        $stmt = $conn->prepare(
            "SELECT 
                DATE_FORMAT(payment_month, '%Y-%m') as month,
                COUNT(*) as total_expected_payments,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_payments,
                ROUND((COUNT(CASE WHEN status = 'completed' THEN 1 END) / COUNT(*)) * 100, 2) as collection_rate
             FROM payments
             GROUP BY DATE_FORMAT(payment_month, '%Y-%m')
             ORDER BY month DESC
             LIMIT 12"
        );
        $stmt->execute();
        $collectionRates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        Response::success(['collection_rates' => $collectionRates]);
        break;

    case 'export_report':
        // Export report as CSV
        if (!isset($input['report_type'])) {
            Response::validationError(['report_type' => 'Report type is required']);
        }

        $reportType = $input['report_type'];
        $filename = 'rental_report_' . $reportType . '_' . date('Y-m-d') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');

        switch ($reportType) {
            case 'tenant_status':
                fputcsv($output, ['Tenant Name', 'Email', 'Phone', 'Monthly Rent', 'Payment Status', 'Due Date', 'Days Overdue']);
                
                $stmt = $conn->prepare(
                    "SELECT t.full_name, t.email, t.phone, t.monthly_rent, p.status, p.due_date,
                            DATEDIFF(NOW(), p.due_date) as days_overdue
                     FROM tenants t
                     LEFT JOIN payments p ON t.id = p.tenant_id AND p.payment_month = DATE_FORMAT(NOW(), '%Y-%m')
                     WHERE t.status = 'active'"
                );
                $stmt->execute();
                $results = $stmt->get_result();
                
                while ($row = $results->fetch_assoc()) {
                    fputcsv($output, array_values($row));
                }
                break;

            case 'outstanding':
                fputcsv($output, ['Tenant', 'Amount', 'Month', 'Due Date', 'Status', 'Days Overdue']);
                
                $stmt = $conn->prepare(
                    "SELECT t.full_name, p.amount, p.payment_month, p.due_date, p.status,
                            DATEDIFF(NOW(), p.due_date) as days_overdue
                     FROM payments p
                     JOIN tenants t ON p.tenant_id = t.id
                     WHERE p.status IN ('pending', 'overdue')
                     ORDER BY p.due_date"
                );
                $stmt->execute();
                $results = $stmt->get_result();
                
                while ($row = $results->fetch_assoc()) {
                    fputcsv($output, array_values($row));
                }
                break;
        }

        fclose($output);
        exit;

    default:
        Response::error('Action not found', 404);
}

$database->closeConnection();
?>
