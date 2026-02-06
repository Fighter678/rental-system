# Digital Rental Payment Reminder System - Complete Setup Guide

## Overview

The Digital Rental Payment Reminder System is an automated solution to help landlords manage rental payments, send timely reminders to tenants, and maintain accurate records. The system sends reminders at three critical points:

- **3 Days Before Due Date**: Upcoming payment reminder
- **On Due Date**: Payment due reminder  
- **After Due Date**: Overdue payment reminder

## Features

### 1. Automated Reminders
- Scheduled reminders via email, SMS, WhatsApp, and in-app notifications
- Daily cronjob processes payment status for all active tenants
- Customizable reminder messages
- Automatic overdue tracking

### 2. Notification Channels
- **Email**: HTML-formatted reminder emails
- **SMS**: Text message reminders (requires Twilio/AWS SNS integration)
- **WhatsApp**: Message-based notifications (requires WhatsApp Business API)
- **In-App**: Dashboard notifications stored in database

### 3. Payment Tracking
- Automatic payment record creation based on lease start date
- Payment status tracking: Pending, Completed, Overdue, Failed
- Payment history for each tenant
- Monthly payment summaries

### 4. Reporting & Analytics
- Dashboard summary with key metrics
- Monthly revenue reports
- Tenant payment status tracking
- Outstanding payments report
- Property-wise statistics
- Collection rate analysis
- Export reports as CSV

## Installation & Setup

### Step 1: Database Update

The system adds 4 new tables to the database. Run the database initialization:

```bash
php /var/www/html/rental-system-main/backend/init_db.php
```

This will create:
- `notifications` - Stores all notifications
- `notification_logs` - Logs for tracking
- `reminder_logs` - Reminder history

### Step 2: Configure Email Settings

Edit `/backend/config/config.php` to set your email configuration:

```php
// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('FROM_EMAIL', 'noreply@rentalsystem.com');
define('FROM_NAME', 'Rental Payment System');
```

### Step 3: Setup Cronjob for Automated Reminders

Make the cronjob script executable:

```bash
chmod +x /var/www/html/rental-system-main/backend/cron/process_reminders.php
```

Add to crontab (runs daily at 8 AM):

```bash
crontab -e
```

Add this line:

```
0 8 * * * /usr/bin/php /var/www/html/rental-system-main/backend/cron/process_reminders.php >> /var/www/html/rental-system-main/backend/logs/reminders.log 2>&1
```

Verify cronjob is set:

```bash
crontab -l
```

### Step 4: Create Logs Directory

```bash
mkdir -p /var/www/html/rental-system-main/backend/logs
chmod 755 /var/www/html/rental-system-main/backend/logs
```

### Step 5: Configure Tenant Contact Information

For reminders to work, ensure each tenant has:
- **Email address** - For email reminders
- **Phone number** - For SMS and WhatsApp reminders

Update tenant information:
- Admin Dashboard → Manage Tenants
- Edit each tenant and add email/phone

## API Endpoints

### Reminder Endpoints

#### Process All Reminders (Admin Only)
```
POST /backend/api/reminders.php?action=process_reminders
```

**Request:**
```json
{
    "session_token": "token",
    "user_type": "admin"
}
```

**Response:**
```json
{
    "success": true,
    "data": {
        "upcoming_reminders": 5,
        "due_reminders": 3,
        "overdue_reminders": 2
    }
}
```

#### Get Pending Notifications
```
POST /backend/api/reminders.php?action=get_pending_notifications
```

**Request:**
```json
{
    "session_token": "token",
    "user_type": "user",
    "user_id": 1
}
```

#### Send Test Notification (Admin Only)
```
POST /backend/api/reminders.php?action=send_test_notification
```

**Request:**
```json
{
    "session_token": "token",
    "user_type": "admin",
    "tenant_id": 1,
    "notification_method": "email"
}
```

**Methods:** `email`, `sms`, `whatsapp`

#### Get Reminder History
```
POST /backend/api/reminders.php?action=get_reminder_history
```

**Request:**
```json
{
    "session_token": "token",
    "user_type": "user",
    "tenant_id": 1
}
```

### Report Endpoints

#### Dashboard Summary
```
POST /backend/api/reports.php?action=dashboard_summary
```

**Response:**
```json
{
    "success": true,
    "data": {
        "total_tenants": 25,
        "total_monthly_rent": 50000,
        "paid_payments": {
            "count": 20,
            "total": 40000
        },
        "unpaid_payments": {
            "count": 5,
            "total": 10000
        },
        "overdue_payments": {
            "count": 2,
            "total": 4000
        },
        "payment_percentage": 80
    }
}
```

#### Tenant Payment Status
```
POST /backend/api/reports.php?action=tenant_payment_status
```

#### Outstanding Payments
```
POST /backend/api/reports.php?action=outstanding_payments
```

#### Tenant History
```
POST /backend/api/reports.php?action=tenant_history
```

**Request:**
```json
{
    "session_token": "token",
    "user_type": "admin",
    "tenant_id": 1
}
```

#### Property Statistics
```
POST /backend/api/reports.php?action=property_statistics
```

#### Collection Rate
```
POST /backend/api/reports.php?action=collection_rate
```

#### Export Report as CSV
```
GET /backend/api/reports.php?action=export_report&report_type=tenant_status&session_token=...&user_type=admin
```

**Report Types:** `tenant_status`, `outstanding`

## Frontend Integration

### JavaScript API Methods

All reminder and report methods are available through the global `api` object:

```javascript
// Process reminders
await api.processReminders();

// Get notifications
await api.getPendingNotifications(userId);

// Mark notification as read
await api.markNotificationRead(notificationId);

// Send test notification
await api.sendTestNotification(tenantId, 'email');

// Get dashboard summary
const summary = await api.getDashboardSummary();

// Get tenant payment status
const status = await api.getTenantPaymentStatus();

// Get outstanding payments
const outstanding = await api.getOutstandingPayments();

// Export report
api.exportReport('tenant_status');
```

### Example: Display Dashboard Summary

```javascript
async function loadDashboard() {
    const summary = await api.getDashboardSummary();
    
    if (summary.success) {
        document.getElementById('totalTenants').textContent = summary.data.total_tenants;
        document.getElementById('totalRent').textContent = 
            formatCurrency(summary.data.total_monthly_rent);
        document.getElementById('paidCount').textContent = summary.data.paid_payments.count;
        document.getElementById('unpaidCount').textContent = summary.data.unpaid_payments.count;
        document.getElementById('overdueCount').textContent = summary.data.overdue_payments.count;
        document.getElementById('collectionRate').textContent = 
            summary.data.payment_percentage + '%';
    }
}
```

### Example: Display Notifications

```javascript
async function loadNotifications() {
    const result = await api.getPendingNotifications(api.getUserId());
    
    if (result.success) {
        const container = document.getElementById('notifications');
        
        result.data.notifications.forEach(notif => {
            const div = document.createElement('div');
            div.className = 'notification';
            div.innerHTML = `
                <h4>${notif.title}</h4>
                <p>${notif.message}</p>
                <small>${formatDate(notif.created_at)}</small>
                <button onclick="markRead(${notif.id})">Mark as Read</button>
            `;
            container.appendChild(div);
        });
    }
}

async function markRead(notificationId) {
    await api.markNotificationRead(notificationId);
    loadNotifications(); // Refresh
}
```

## Email Configuration

For production, configure SMTP settings. Edit `/backend/config/config.php`:

```php
// Gmail Configuration Example
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-specific-password');

// Or use SendGrid
define('SENDGRID_API_KEY', 'sg.xxxxx');

// Or use Mailgun
define('MAILGUN_DOMAIN', 'mail.yourdomain.com');
define('MAILGUN_API_KEY', 'key-xxxxx');
```

## SMS Integration (Optional)

To enable SMS reminders, integrate with Twilio or AWS SNS.

### Twilio Integration

1. Sign up at https://www.twilio.com
2. Get your Account SID and Auth Token
3. Update `/backend/classes/NotificationService.php`:

```php
public function sendSMS($phone, $message, $tenantId = null) {
    require_once 'path/to/Twilio/autoload.php';
    
    $twilio = new \Twilio\Rest\Client(TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN);
    
    $twilio->messages->create(
        $phone,
        ['from' => TWILIO_PHONE]
    );
    
    $this->logNotification('sms', $phone, 'SMS Reminder', $message, 'sent', $tenantId);
}
```

## WhatsApp Integration (Optional)

Integrate with WhatsApp Business API (requires Business account):

1. Register at https://www.whatsapp.com/business/
2. Get API credentials
3. Update `/backend/classes/NotificationService.php` with WhatsApp API calls

## Monitoring & Logs

### Check Reminder Logs

```bash
tail -f /var/www/html/rental-system-main/backend/logs/reminders.log
```

### Monitor Database Logs

```sql
SELECT * FROM reminder_logs 
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
ORDER BY created_at DESC;

SELECT * FROM notification_logs 
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
ORDER BY created_at DESC;
```

## Troubleshooting

### Reminders Not Sending

1. **Check Cronjob:** `crontab -l`
2. **Check Logs:** `tail -f /backend/logs/reminders.log`
3. **Test Manually:**
   ```bash
   php /var/www/html/rental-system-main/backend/cron/process_reminders.php
   ```
4. **Verify Email Settings:** Check SMTP credentials
5. **Check Tenant Data:** Ensure tenants have email/phone

### No Payments Created

- Ensure tenants have valid `lease_start_date`
- Due date is calculated based on lease start date
- Payments are auto-created if missing

### Notifications Not Showing

1. Check database connection
2. Verify tenant has email/phone
3. Send test notification from admin panel
4. Check notification status in database

## Customization

### Change Reminder Days

Edit `/backend/classes/ReminderService.php`:

```php
// Change from 3 days to 5 days
if ($daysUntilDue === 5 && $today < $dueDate) {
```

### Change Email Format

Edit `NotificationService::formatHtmlEmail()`:

```php
private function formatHtmlEmail($message) {
    // Customize HTML template
}
```

### Change Due Date Calculation

Edit `ReminderService::getNextDueDate()`:

```php
private function getNextDueDate($tenantId) {
    // Modify due date logic
}
```

## Best Practices

1. **Always verify email/phone** for each tenant before sending reminders
2. **Test notifications** before enabling automated processing
3. **Monitor logs regularly** to catch issues early
4. **Backup database** regularly before running database updates
5. **Keep payment records accurate** - test with manual entries first
6. **Customize messages** to match your local requirements
7. **Set realistic due dates** based on tenant payment patterns

## Support & Maintenance

- Review logs weekly
- Test reminder system monthly
- Update tenant contact info regularly
- Archive old payment records quarterly
- Review collection rates and adjust strategy as needed

---

**Version:** 1.0  
**Last Updated:** February 2026  
**For Support:** Contact system administrator
