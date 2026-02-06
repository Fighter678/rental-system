<?php
/**
 * Reminder API Endpoints
 * Handles payment reminders and notification management
 */

require_once 'api_headers.php';
require_once '../config/config.php';
require_once '../classes/NotificationService.php';
require_once '../classes/ReminderService.php';

$database = new Database();
$conn = $database->getConnection();
$input = Utils::getJsonInput();

// Check authentication
if (!isset($input['session_token']) || !isset($input['user_type'])) {
    Response::error('Unauthorized', 401);
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {

    case 'process_reminders':
        // Admin only - process all reminders
        if ($input['user_type'] !== 'admin') {
            Response::error('Access denied', 403);
        }

        $notificationService = new NotificationService($conn);
        $reminderService = new ReminderService($conn, $notificationService);
        
        $results = $reminderService->processReminders();
        Response::success($results, 'Reminders processed successfully');
        break;

    case 'get_pending_notifications':
        // Get unread notifications for user
        if (!isset($input['user_id'])) {
            Response::validationError(['user_id' => 'User ID is required']);
        }

        $stmt = $conn->prepare(
            "SELECT id, title, message, notification_type, data, is_read, created_at 
             FROM notifications 
             WHERE user_id = ? AND is_read = false 
             ORDER BY created_at DESC LIMIT 20"
        );
        $stmt->bind_param("i", $input['user_id']);
        $stmt->execute();
        
        $notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        Response::success(['notifications' => $notifications, 'count' => count($notifications)]);
        break;

    case 'mark_notification_read':
        // Mark notification as read
        if (!isset($input['notification_id'])) {
            Response::validationError(['notification_id' => 'Notification ID is required']);
        }

        $stmt = $conn->prepare("UPDATE notifications SET is_read = true WHERE id = ?");
        $stmt->bind_param("i", $input['notification_id']);
        
        if ($stmt->execute()) {
            Response::success([], 'Notification marked as read');
        } else {
            Response::error('Failed to update notification', 500);
        }
        break;

    case 'mark_all_read':
        // Mark all notifications as read for a user
        if (!isset($input['user_id'])) {
            Response::validationError(['user_id' => 'User ID is required']);
        }

        $stmt = $conn->prepare("UPDATE notifications SET is_read = true WHERE user_id = ? AND is_read = false");
        $stmt->bind_param("i", $input['user_id']);
        
        if ($stmt->execute()) {
            Response::success([], 'All notifications marked as read');
        } else {
            Response::error('Failed to update notifications', 500);
        }
        break;

    case 'delete_notification':
        // Delete a notification
        if (!isset($input['notification_id'])) {
            Response::validationError(['notification_id' => 'Notification ID is required']);
        }

        $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ?");
        $stmt->bind_param("i", $input['notification_id']);
        
        if ($stmt->execute()) {
            Response::success([], 'Notification deleted');
        } else {
            Response::error('Failed to delete notification', 500);
        }
        break;

    case 'get_reminder_history':
        // Get reminder history for a tenant
        if (!isset($input['tenant_id'])) {
            Response::validationError(['tenant_id' => 'Tenant ID is required']);
        }

        $stmt = $conn->prepare(
            "SELECT id, reminder_type, subject, sent_at, created_at 
             FROM reminder_logs 
             WHERE tenant_id = ? 
             ORDER BY sent_at DESC LIMIT 50"
        );
        $stmt->bind_param("i", $input['tenant_id']);
        $stmt->execute();
        
        $reminders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        Response::success(['reminders' => $reminders, 'total' => count($reminders)]);
        break;

    case 'send_test_notification':
        // Admin only - send test notification to a tenant
        if ($input['user_type'] !== 'admin') {
            Response::error('Access denied', 403);
        }

        $required = ['tenant_id', 'notification_method'];
        $errors = Utils::validateRequired($input, $required);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // Get tenant details
        $stmt = $conn->prepare("SELECT full_name, email, phone FROM tenants WHERE id = ?");
        $stmt->bind_param("i", $input['tenant_id']);
        $stmt->execute();
        $tenant = $stmt->get_result()->fetch_assoc();

        if (!$tenant) {
            Response::error('Tenant not found', 404);
        }

        $notificationService = new NotificationService($conn);
        $result = false;
        $method = $input['notification_method'];

        switch ($method) {
            case 'email':
                if ($tenant['email']) {
                    $result = $notificationService->sendEmail(
                        $tenant['email'],
                        'Test Notification',
                        "This is a test notification from the Rental Payment System.\n\nIf you received this, the email notification system is working correctly."
                    );
                }
                break;

            case 'sms':
                if ($tenant['phone']) {
                    $result = $notificationService->sendSMS(
                        $tenant['phone'],
                        'This is a test SMS from the Rental Payment System. The notification system is working correctly.',
                        $input['tenant_id']
                    );
                }
                break;

            case 'whatsapp':
                if ($tenant['phone']) {
                    $result = $notificationService->sendWhatsApp(
                        $tenant['phone'],
                        'This is a test WhatsApp message from the Rental Payment System.',
                        $input['tenant_id']
                    );
                }
                break;

            default:
                Response::error('Invalid notification method', 400);
        }

        if ($result) {
            Response::success([], 'Test notification sent successfully');
        } else {
            Response::error('Failed to send test notification', 500);
        }
        break;

    case 'get_notification_settings':
        // Get notification settings for a tenant
        if (!isset($input['tenant_id'])) {
            Response::validationError(['tenant_id' => 'Tenant ID is required']);
        }

        $stmt = $conn->prepare(
            "SELECT id, email, phone FROM tenants WHERE id = ?"
        );
        $stmt->bind_param("i", $input['tenant_id']);
        $stmt->execute();
        
        $tenant = $stmt->get_result()->fetch_assoc();
        
        if (!$tenant) {
            Response::error('Tenant not found', 404);
        }

        $settings = [
            'tenant_id' => $input['tenant_id'],
            'email_enabled' => !empty($tenant['email']),
            'email' => $tenant['email'] ?? 'Not provided',
            'sms_enabled' => !empty($tenant['phone']),
            'phone' => $tenant['phone'] ?? 'Not provided',
            'whatsapp_enabled' => !empty($tenant['phone']),
            'in_app_enabled' => true
        ];

        Response::success($settings);
        break;

    default:
        Response::error('Action not found', 404);
}

$database->closeConnection();
?>
