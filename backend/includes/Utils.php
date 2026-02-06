<?php
/**
 * Utility Functions
 */

class Utils {

    /**
     * Get JSON from request body
     */
    public static function getJsonInput() {
        $input = file_get_contents('php://input');
        return json_decode($input, true);
    }

    /**
     * Validate email
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    /**
     * Validate phone
     */
    public static function validatePhone($phone) {
        return preg_match('/^[\d\-\+\(\)]{10,}$/', $phone);
    }

    /**
     * Hash password
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Generate unique token
     */
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Format currency
     */
    public static function formatCurrency($amount) {
        return '$' . number_format($amount, 2);
    }

    /**
     * Format date
     */
    public static function formatDate($date, $format = 'M d, Y') {
        return date($format, strtotime($date));
    }

    /**
     * Calculate payment status
     */
    public static function getPaymentStatus($paymentDate, $dueDate) {
        $today = date('Y-m-d');
        
        if ($today < $dueDate && $paymentDate === null) {
            return 'pending';
        } elseif ($today > $dueDate && $paymentDate === null) {
            return 'overdue';
        } else {
            return 'completed';
        }
    }

    /**
     * Sanitize input
     */
    public static function sanitizeInput($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Get client IP
     */
    public static function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return $ip;
    }

    /**
     * Log activity
     */
    public static function logActivity($userId, $action, $details = null) {
        $ip = self::getClientIP();
        $timestamp = date('Y-m-d H:i:s');
        $log = "$timestamp - User: $userId - Action: $action - IP: $ip - Details: " . json_encode($details) . "\n";
        
        $logFile = UPLOADS_PATH . '/activity.log';
        file_put_contents($logFile, $log, FILE_APPEND);
    }

    /**
     * Validate required fields
     */
    public static function validateRequired($data, $required) {
        $errors = [];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            }
        }
        
        return $errors;
    }
}
?>
