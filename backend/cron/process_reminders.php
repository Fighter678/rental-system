#!/usr/bin/env php
<?php
/**
 * Cronjob Script for Processing Payment Reminders
 * 
 * Schedule this to run daily using crontab:
 * 0 8 * * * /usr/bin/php /var/www/html/rental-system-main/backend/cron/process_reminders.php >> /var/www/html/rental-system-main/backend/logs/reminders.log 2>&1
 * 
 * This sends reminders 3 days before, on, and after the due date
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Get script directory
$scriptDir = dirname(__FILE__);
$baseDir = dirname(dirname($scriptDir));

// Include required files
require_once $baseDir . '/config/Database.php';
require_once $baseDir . '/classes/NotificationService.php';
require_once $baseDir . '/classes/ReminderService.php';

// Create database connection
try {
    $database = new Database();
    $conn = $database->getConnection();
} catch (Exception $e) {
    logError("Database connection failed: " . $e->getMessage());
    exit(1);
}

// Create services
$notificationService = new NotificationService($conn);
$reminderService = new ReminderService($conn, $notificationService);

// Log start
log_message("Starting reminder processing at " . date('Y-m-d H:i:s'));

try {
    // Process all reminders
    $results = $reminderService->processReminders();
    
    // Log results
    log_message("Reminders processed:");
    log_message("  - Upcoming reminders sent: " . ($results['upcoming_reminders'] ?? 0));
    log_message("  - Due date reminders sent: " . ($results['due_reminders'] ?? 0));
    log_message("  - Overdue reminders sent: " . ($results['overdue_reminders'] ?? 0));
    
    if (!empty($results['errors'])) {
        foreach ($results['errors'] as $error) {
            logError($error);
        }
    }
    
    log_message("Reminder processing completed successfully");
    
} catch (Exception $e) {
    logError("Error processing reminders: " . $e->getMessage());
    exit(1);
}

// Close database connection
$database->closeConnection();

/**
 * Log a message to file
 */
function log_message($message) {
    $logFile = dirname(__FILE__) . '/../logs/reminders.log';
    
    // Create logs directory if it doesn't exist
    if (!is_dir(dirname($logFile))) {
        mkdir(dirname($logFile), 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] INFO: {$message}\n";
    
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    echo $logEntry;
}

/**
 * Log an error to file
 */
function logError($message) {
    $logFile = dirname(__FILE__) . '/../logs/reminders.log';
    
    // Create logs directory if it doesn't exist
    if (!is_dir(dirname($logFile))) {
        mkdir(dirname($logFile), 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] ERROR: {$message}\n";
    
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    echo $logEntry;
}

exit(0);
?>
