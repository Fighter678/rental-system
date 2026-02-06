<?php
/**
 * Notification Service
 * Handles sending notifications via Email, SMS, WhatsApp, and In-App
 */

class NotificationService {
    private $conn;
    private $mailConfig = [
        'from_email' => 'noreply@rentalsystem.com',
        'from_name' => 'Rental Payment System'
    ];

    public function __construct($database) {
        $this->conn = $database;
    }

    /**
     * Send Email Notification
     */
    public function sendEmail($to, $subject, $message, $tenantId = null) {
        // Using PHP mail function (configure SMTP in production)
        $headers = "From: " . $this->mailConfig['from_name'] . " <" . $this->mailConfig['from_email'] . ">\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        $htmlMessage = $this->formatHtmlEmail($message);
        
        $result = mail($to, $subject, $htmlMessage, $headers);

        if ($result) {
            $this->logNotification('email', $to, $subject, $message, 'sent', $tenantId);
        } else {
            $this->logNotification('email', $to, $subject, $message, 'failed', $tenantId);
        }

        return $result;
    }

    /**
     * Send SMS Notification (using Twilio or similar)
     * For demo: log to database
     */
    public function sendSMS($phone, $message, $tenantId = null) {
        // In production, integrate with Twilio, AWS SNS, or similar
        // For now, we'll log it for demonstration
        
        $stmt = $this->conn->prepare("INSERT INTO notifications (tenant_id, phone, notification_type, message, status) VALUES (?, ?, 'sms', ?, 'pending')");
        $stmt->bind_param("iss", $tenantId, $phone, $message);
        $result = $stmt->execute();

        $this->logNotification('sms', $phone, 'SMS Reminder', $message, $result ? 'queued' : 'failed', $tenantId);

        return $result;
    }

    /**
     * Send WhatsApp Notification
     * Integrate with WhatsApp Business API
     */
    public function sendWhatsApp($phone, $message, $tenantId = null) {
        // In production, integrate with WhatsApp Business API
        // For now, log to database as pending
        
        $stmt = $this->conn->prepare("INSERT INTO notifications (tenant_id, phone, notification_type, message, status) VALUES (?, ?, 'whatsapp', ?, 'pending')");
        $stmt->bind_param("iss", $tenantId, $phone, $message);
        $result = $stmt->execute();

        $this->logNotification('whatsapp', $phone, 'WhatsApp Message', $message, $result ? 'queued' : 'failed', $tenantId);

        return $result;
    }

    /**
     * Create In-App Notification
     */
    public function createInAppNotification($userId, $title, $message, $type = 'payment', $data = null) {
        $stmt = $this->conn->prepare(
            "INSERT INTO notifications (user_id, title, message, notification_type, data, is_read) 
             VALUES (?, ?, ?, ?, ?, false)"
        );
        
        $jsonData = $data ? json_encode($data) : null;
        $stmt->bind_param("issss", $userId, $title, $message, $type, $jsonData);
        
        return $stmt->execute();
    }

    /**
     * Log notification to database for tracking
     */
    private function logNotification($type, $recipient, $subject, $message, $status, $tenantId = null) {
        $stmt = $this->conn->prepare(
            "INSERT INTO notification_logs (tenant_id, notification_type, recipient, subject, message, status) 
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        
        $stmt->bind_param("isssss", $tenantId, $type, $recipient, $subject, $message, $status);
        return $stmt->execute();
    }

    /**
     * Format message as HTML email
     */
    private function formatHtmlEmail($message) {
        return "
        <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background-color: #2c3e50; color: white; padding: 20px; text-align: center; }
                    .content { padding: 20px; background-color: #f8f9fa; }
                    .footer { text-align: center; padding: 10px; font-size: 12px; color: #666; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>Rental Payment Reminder</h2>
                    </div>
                    <div class='content'>
                        " . nl2br(htmlspecialchars($message)) . "
                    </div>
                    <div class='footer'>
                        <p>&copy; 2026 Digital Rental Payment System. All rights reserved.</p>
                    </div>
                </div>
            </body>
        </html>";
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId) {
        $stmt = $this->conn->prepare("UPDATE notifications SET is_read = true WHERE id = ?");
        $stmt->bind_param("i", $notificationId);
        return $stmt->execute();
    }

    /**
     * Get unread notifications for user
     */
    public function getUnreadNotifications($userId) {
        $stmt = $this->conn->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = false ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
?>
