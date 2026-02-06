<?php
/**
 * Reminder Service
 * Handles automated payment reminders
 */

class ReminderService {
    private $conn;
    private $notificationService;

    public function __construct($database, NotificationService $notificationService) {
        $this->conn = $database;
        $this->notificationService = $notificationService;
    }

    /**
     * Process reminders - Called by cronjob daily
     */
    public function processReminders() {
        $results = [
            'upcoming_reminders' => 0,
            'due_reminders' => 0,
            'overdue_reminders' => 0,
            'errors' => []
        ];

        // Get all active tenants
        $stmt = $this->conn->prepare(
            "SELECT t.id, t.full_name, t.email, t.phone, t.monthly_rent, p.id as property_id
             FROM tenants t
             JOIN properties p ON t.property_id = p.id
             WHERE t.status = 'active'"
        );
        
        $stmt->execute();
        $tenants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($tenants as $tenant) {
            $reminders = $this->checkTenantPaymentStatus($tenant);
            $results['upcoming_reminders'] += $reminders['upcoming'] ?? 0;
            $results['due_reminders'] += $reminders['due'] ?? 0;
            $results['overdue_reminders'] += $reminders['overdue'] ?? 0;
        }

        return $results;
    }

    /**
     * Check payment status for a single tenant
     */
    private function checkTenantPaymentStatus($tenant) {
        $reminders = [];
        $today = date('Y-m-d');
        $currentMonth = date('Y-m');

        // Get current month's payment record
        $stmt = $this->conn->prepare(
            "SELECT * FROM payments 
             WHERE tenant_id = ? AND payment_month = ? 
             ORDER BY created_at DESC LIMIT 1"
        );
        $stmt->bind_param("is", $tenant['id'], $currentMonth);
        $stmt->execute();
        $currentPayment = $stmt->get_result()->fetch_assoc();

        // If no payment record exists, create one with next due date
        if (!$currentPayment) {
            $dueDate = $this->getNextDueDate($tenant['id']);
            $this->createPaymentRecord($tenant['id'], $tenant['monthly_rent'], $dueDate);
            $currentPayment = [
                'due_date' => $dueDate,
                'status' => 'pending'
            ];
        }

        $dueDate = $currentPayment['due_date'] ?? null;

        if (!$dueDate) {
            return $reminders;
        }

        $dueDateTime = strtotime($dueDate);
        $todayTime = strtotime($today);
        $daysUntilDue = ceil(($dueDateTime - $todayTime) / (60 * 60 * 24));

        // Check if payment is already made
        if ($currentPayment['status'] === 'completed') {
            return $reminders;
        }

        // UPCOMING REMINDER - 3 days before due date
        if ($daysUntilDue === 3 && $today < $dueDate) {
            $reminders['upcoming'] = 1;
            $this->sendUpcomingReminder($tenant, $daysUntilDue);
        }

        // DUE DATE REMINDER - On due date
        if ($today === $dueDate) {
            $reminders['due'] = 1;
            $this->sendDueReminder($tenant);
        }

        // OVERDUE REMINDER - After due date
        if ($today > $dueDate) {
            $reminders['overdue'] = 1;
            $this->sendOverdueReminder($tenant, $daysUntilDue);
            // Mark payment as overdue
            $this->markPaymentAsOverdue($tenant['id'], $currentMonth);
        }

        return $reminders;
    }

    /**
     * Send reminder 3 days before due date
     */
    private function sendUpcomingReminder($tenant, $daysUntilDue) {
        $subject = "Rent Payment Due in {$daysUntilDue} Days";
        
        $message = "Dear {$tenant['full_name']},\n\n";
        $message .= "This is a friendly reminder that your rent payment of " . number_format($tenant['monthly_rent'], 2) . " is due in {$daysUntilDue} days.\n\n";
        $message .= "Please make sure to submit your payment on time to avoid any penalties.\n\n";
        $message .= "Thank you,\nRental Management System";

        // Send via multiple channels
        if (!empty($tenant['email'])) {
            $this->notificationService->sendEmail($tenant['email'], $subject, $message, $tenant['id']);
        }
        if (!empty($tenant['phone'])) {
            $smsMessage = "Reminder: Rent payment of " . number_format($tenant['monthly_rent'], 2) . " due in {$daysUntilDue} days. Please pay on time.";
            $this->notificationService->sendSMS($tenant['phone'], $smsMessage, $tenant['id']);
        }

        $this->logReminder($tenant['id'], 'upcoming', $subject);
    }

    /**
     * Send reminder on due date
     */
    private function sendDueReminder($tenant) {
        $subject = "Rent Payment Due Today";
        
        $message = "Dear {$tenant['full_name']},\n\n";
        $message .= "Your rent payment of " . number_format($tenant['monthly_rent'], 2) . " is due today.\n\n";
        $message .= "Please submit your payment immediately to avoid late fees.\n\n";
        $message .= "Thank you,\nRental Management System";

        if (!empty($tenant['email'])) {
            $this->notificationService->sendEmail($tenant['email'], $subject, $message, $tenant['id']);
        }
        if (!empty($tenant['phone'])) {
            $smsMessage = "Rent payment of " . number_format($tenant['monthly_rent'], 2) . " is DUE TODAY. Please pay immediately.";
            $this->notificationService->sendSMS($tenant['phone'], $smsMessage, $tenant['id']);
        }

        $this->logReminder($tenant['id'], 'due', $subject);
    }

    /**
     * Send overdue reminder
     */
    private function sendOverdueReminder($tenant, $daysOverdue) {
        $subject = "Rent Payment Overdue - Immediate Action Required";
        
        $message = "Dear {$tenant['full_name']},\n\n";
        $message .= "Your rent payment of " . number_format($tenant['monthly_rent'], 2) . " is now {$daysOverdue} days overdue.\n\n";
        $message .= "Please submit your payment immediately to avoid further penalties and potential eviction.\n\n";
        $message .= "Contact your property manager if you need assistance.\n\n";
        $message .= "Urgent,\nRental Management System";

        if (!empty($tenant['email'])) {
            $this->notificationService->sendEmail($tenant['email'], $subject, $message, $tenant['id']);
        }
        if (!empty($tenant['phone'])) {
            $smsMessage = "URGENT: Rent payment is " . abs($daysOverdue) . " days overdue. Immediate payment required.";
            $this->notificationService->sendSMS($tenant['phone'], $smsMessage, $tenant['id']);
        }

        $this->logReminder($tenant['id'], 'overdue', $subject);
    }

    /**
     * Get next due date based on lease start date
     */
    private function getNextDueDate($tenantId) {
        $stmt = $this->conn->prepare("SELECT lease_start_date FROM tenants WHERE id = ?");
        $stmt->bind_param("i", $tenantId);
        $stmt->execute();
        $tenant = $stmt->get_result()->fetch_assoc();

        if ($tenant && $tenant['lease_start_date']) {
            $leaseStart = new DateTime($tenant['lease_start_date']);
            $dueDay = (int)$leaseStart->format('d');
            
            // Set due date to same day each month
            $today = new DateTime();
            $dueDate = new DateTime($today->format('Y-m-' . str_pad($dueDay, 2, '0', STR_PAD_LEFT)));
            
            // If due date has passed this month, set to next month
            if ($dueDate < $today) {
                $dueDate->modify('+1 month');
            }
            
            return $dueDate->format('Y-m-d');
        }

        // Default to 1st of next month if no lease start date
        $nextMonth = date('Y-m-01', strtotime('+1 month'));
        return $nextMonth;
    }

    /**
     * Create payment record for a tenant
     */
    private function createPaymentRecord($tenantId, $amount, $dueDate) {
        $paymentMonth = date('Y-m');
        $stmt = $this->conn->prepare(
            "INSERT INTO payments (tenant_id, amount, payment_month, due_date, status) 
             VALUES (?, ?, ?, ?, 'pending')"
        );
        $stmt->bind_param("idss", $tenantId, $amount, $paymentMonth, $dueDate);
        return $stmt->execute();
    }

    /**
     * Mark payment as overdue
     */
    private function markPaymentAsOverdue($tenantId, $paymentMonth) {
        $stmt = $this->conn->prepare(
            "UPDATE payments SET status = 'overdue' 
             WHERE tenant_id = ? AND payment_month = ? AND status = 'pending'"
        );
        $stmt->bind_param("is", $tenantId, $paymentMonth);
        return $stmt->execute();
    }

    /**
     * Log reminder sent
     */
    private function logReminder($tenantId, $type, $subject) {
        $stmt = $this->conn->prepare(
            "INSERT INTO reminder_logs (tenant_id, reminder_type, subject, sent_at) 
             VALUES (?, ?, ?, NOW())"
        );
        $stmt->bind_param("iss", $tenantId, $type, $subject);
        return $stmt->execute();
    }
}
?>
