<?php
/**
 * Configuration Template
 * Copy this file and customize it for your environment
 * This file shows all available configuration options
 */

// =====================================================
// DATABASE CONFIGURATION
// =====================================================

// MySQL Database Host
define('DB_HOST_TEMPLATE', 'localhost');

// MySQL Database User
define('DB_USER_TEMPLATE', 'rental_user');

// MySQL Database Password
define('DB_PASS_TEMPLATE', 'rental_password');

// MySQL Database Name
define('DB_NAME_TEMPLATE', 'rental_system');

// =====================================================
// APPLICATION SETTINGS
// =====================================================

// Application Name
define('APP_NAME_TEMPLATE', 'Digital Rental System');

// Application Version
define('APP_VERSION_TEMPLATE', '1.0.0');

// Application URL (without trailing slash)
define('APP_URL_TEMPLATE', 'http://localhost/rental-system-main');

// =====================================================
// SECURITY SETTINGS
// =====================================================

// JWT Secret Key (change this in production!)
define('JWT_SECRET_TEMPLATE', 'your-secret-key-change-in-production');

// Session Timeout (in seconds)
define('SESSION_TIMEOUT_TEMPLATE', 3600); // 1 hour

// Password Hash Algorithm (PASSWORD_BCRYPT recommended)
define('PASSWORD_ALGO_TEMPLATE', PASSWORD_BCRYPT);

// Enable CORS (set to false in production if possible)
define('ENABLE_CORS_TEMPLATE', true);

// =====================================================
// FILE UPLOAD SETTINGS
// =====================================================

// Maximum File Size (in bytes)
define('MAX_FILE_SIZE_TEMPLATE', 5242880); // 5MB

// Allowed File Types
define('ALLOWED_FILE_TYPES_TEMPLATE', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);

// Upload Directory (relative to backend)
define('UPLOAD_DIR_TEMPLATE', 'uploads/');

// =====================================================
// EMAIL SETTINGS (for future implementation)
// =====================================================

// Email Service Provider
define('EMAIL_PROVIDER_TEMPLATE', 'smtp'); // 'smtp' or 'sendmail'

// SMTP Host
define('SMTP_HOST_TEMPLATE', 'smtp.gmail.com');

// SMTP Port
define('SMTP_PORT_TEMPLATE', 587);

// SMTP Username
define('SMTP_USER_TEMPLATE', 'your-email@gmail.com');

// SMTP Password
define('SMTP_PASS_TEMPLATE', 'your-app-password');

// From Email Address
define('FROM_EMAIL_TEMPLATE', 'noreply@rentalsystem.com');

// From Name
define('FROM_NAME_TEMPLATE', 'Rental System');

// =====================================================
// PAYMENT GATEWAY SETTINGS (for future implementation)
// =====================================================

// Stripe API Key
define('STRIPE_PUBLIC_KEY_TEMPLATE', 'pk_test_xxx');
define('STRIPE_SECRET_KEY_TEMPLATE', 'sk_test_xxx');

// PayPal Settings
define('PAYPAL_CLIENT_ID_TEMPLATE', 'your_client_id');
define('PAYPAL_SECRET_TEMPLATE', 'your_secret');
define('PAYPAL_MODE_TEMPLATE', 'sandbox'); // 'sandbox' or 'live'

// =====================================================
// LOGGING SETTINGS
// =====================================================

// Enable Activity Logging
define('ENABLE_LOGGING_TEMPLATE', true);

// Log File Path (relative to backend)
define('LOG_FILE_TEMPLATE', 'uploads/activity.log');

// Log Level (0 = errors only, 1 = warnings, 2 = all)
define('LOG_LEVEL_TEMPLATE', 2);

// =====================================================
// SMS SETTINGS (for future implementation)
// =====================================================

// SMS Provider ('twilio' or 'nexmo')
define('SMS_PROVIDER_TEMPLATE', 'twilio');

// Twilio Account SID
define('TWILIO_SID_TEMPLATE', 'your_sid');

// Twilio Auth Token
define('TWILIO_TOKEN_TEMPLATE', 'your_token');

// Twilio From Number
define('TWILIO_FROM_TEMPLATE', '+1234567890');

// =====================================================
// ADMIN SETTINGS
// =====================================================

// Default Admin Username
define('DEFAULT_ADMIN_TEMPLATE', 'admin');

// Default Admin Email
define('DEFAULT_ADMIN_EMAIL_TEMPLATE', 'admin@rentalsystem.com');

// =====================================================
// FEATURE FLAGS
// =====================================================

// Enable User Registration
define('ENABLE_REGISTRATION_TEMPLATE', true);

// Enable Email Verification
define('ENABLE_EMAIL_VERIFICATION_TEMPLATE', false);

// Enable Payment Gateway
define('ENABLE_PAYMENT_GATEWAY_TEMPLATE', false);

// Enable SMS Notifications
define('ENABLE_SMS_TEMPLATE', false);

// Enable Email Notifications
define('ENABLE_EMAIL_TEMPLATE', false);

// =====================================================
// TIME ZONE
// =====================================================

// Server Time Zone
define('TIMEZONE_TEMPLATE', 'UTC');

// =====================================================
// USAGE INSTRUCTIONS
// =====================================================

/*
 * HOW TO USE THIS FILE:
 *
 * 1. Copy the database configuration values from this file
 * 2. Edit /backend/config/Database.php with your credentials
 * 3. Edit /backend/config/config.php with other settings
 * 4. For production, use environment variables:
 *
 *    Example using .env file:
 *    DB_HOST=localhost
 *    DB_USER=rental_user
 *    DB_PASS=secure_password
 *    DB_NAME=rental_system
 *
 *    Then load in config.php:
 *    define('DB_HOST', getenv('DB_HOST'));
 *
 * 5. Never commit actual passwords to version control
 * 6. Always use strong, unique passwords in production
 * 7. Keep this template for reference
 */
?>
