# Digital Rental Payment Reminder System - Quick Start Guide

## Getting Started in 5 Minutes

### Step 1: Verify System Installation ✅
The system has been installed and initialized. Check that you can:
1. Access: http://localhost/rental-system-main/
2. Login with: `admin` / `admin123`
3. See the dashboard with statistics

### Step 2: Add Tenant Information
1. Go to **Add Tenant** from sidebar
2. Fill in tenant details:
   - **Full Name** - Tenant name
   - **Email** - Required for email reminders
   - **Phone** - Required for SMS reminders
   - **Monthly Rent** - Amount due
   - **Lease Start Date** - Used to calculate due dates
3. Save tenant

### Step 3: Set Lease Start Date (Important!)
The system calculates payment due dates based on lease start date:
- If lease starts on **15th** → Payment due on **15th each month**
- If lease starts on **1st** → Payment due on **1st each month**

### Step 4: Record First Payment
1. Go to **Record Payment** 
2. Select tenant
3. Enter amount and date
4. Click Record

### Step 5: Test Notifications (Optional)
1. Go to Dashboard → **Quick Actions**
2. Click **Process Reminders**
3. Check if your email receives test notification

## Dashboard Overview

### Key Metrics (Top Section)
- **Total Tenants** - Number of active tenants
- **Monthly Revenue** - Total expected rent
- **Paid Payments** - Amount collected this month
- **Pending Payments** - Amount still due
- **Overdue Payments** - Overdue payments
- **Collection Rate** - % of payments received

### Quick Actions (Second Section)
- **Process Reminders** - Manually send reminders
- **View Tenant Status** - See payment status for all tenants
- **Outstanding Payments** - List of unpaid amounts
- **Export Report** - Download data as CSV

### Data Tables (Bottom Section)
- **Outstanding Payments** - Details of unpaid amounts
- **Tenant Status** - Current month payment status
- **Recent Payments** - Latest payment records

## Common Tasks

### Send Reminder to Specific Tenant
1. Dashboard → **View Tenant Status**
2. Find tenant in table
3. Or use API: `api.sendTestNotification(tenantId, 'email')`

### Check Overdue Payments
1. Dashboard → **Outstanding Payments**
2. Table shows days overdue
3. Color-coded by severity

### Export Payment Report
1. Dashboard → **Export Report**
2. Choose report type
3. File downloads as CSV

### Track Single Tenant History
1. Admin Dashboard → Reports section
2. Or use API: `api.getTenantHistory(tenantId)`

## Automated Reminders

### How Reminders Work
- **System automatically sends reminders at:**
  - 3 days before due date
  - On the due date
  - After due date (overdue)

- **Reminders are sent via:**
  - Email (if tenant has email)
  - SMS (if configured and tenant has phone)
  - In-app notification (always)

### Enable Automated Daily Processing
Run once to set up cronjob:
```bash
# 1. Make script executable
chmod +x /var/www/html/rental-system-main/backend/cron/process_reminders.php

# 2. Edit crontab
crontab -e

# 3. Add this line (runs daily at 8 AM):
0 8 * * * /usr/bin/php /var/www/html/rental-system-main/backend/cron/process_reminders.php >> /var/www/html/rental-system-main/backend/logs/reminders.log 2>&1

# 4. Verify it's set
crontab -l
```

### Check Reminder Logs
```bash
# View recent reminders sent
tail -f /var/www/html/rental-system-main/backend/logs/reminders.log
```

## API Usage Examples

### Get Dashboard Summary
```javascript
const summary = await api.getDashboardSummary();
console.log(summary.data.total_tenants);
console.log(summary.data.payment_percentage);
```

### Get Outstanding Payments
```javascript
const outstanding = await api.getOutstandingPayments();
outstanding.data.outstanding_payments.forEach(payment => {
    console.log(`${payment.full_name}: $${payment.amount} due`);
});
```

### Get Tenant Payment History
```javascript
const history = await api.getTenantHistory(tenantId);
history.data.history.forEach(payment => {
    console.log(`${payment.payment_month}: ${payment.status}`);
});
```

### Process All Reminders
```javascript
const result = await api.processReminders();
console.log(`Sent ${result.data.upcoming_reminders} upcoming reminders`);
```

### Send Test Email
```javascript
const result = await api.sendTestNotification(tenantId, 'email');
if (result.success) {
    console.log('Test email sent!');
}
```

## Email Configuration (Optional)

To enable actual email sending:

1. Edit `/backend/config/config.php`
2. Add SMTP settings:
```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
```

3. Or use SendGrid/Mailgun (update NotificationService.php)

## Troubleshooting

### Reminders Not Sending?
1. Check tenant has **email** and **phone** on file
2. Verify lease start date is set
3. Check logs: `tail /backend/logs/reminders.log`
4. Test manually: Dashboard → **Process Reminders**

### Dashboard Shows No Data?
1. Refresh the page (F5)
2. Check browser console for errors (F12)
3. Verify admin is logged in
4. Check database connection

### Collection Rate 0%?
1. Add test tenant with lease_start_date
2. Create test payment with status = 'completed'
3. Dashboard will calculate percentage

### Cronjob Not Running?
1. Verify it's set: `crontab -l`
2. Check logs: `tail /backend/logs/reminders.log`
3. Test manually: `php /backend/cron/process_reminders.php`
4. Contact system administrator

## Key Concepts

### Due Date
- Calculated from tenant's **lease_start_date**
- If lease starts on 15th → due on 15th every month
- Can be customized in settings

### Payment Status
- **Pending** - Not yet received
- **Completed** - Payment received and recorded
- **Overdue** - Past due date without payment
- **Failed** - Payment attempt failed

### Collection Rate
- % of expected payments received
- (Completed Payments / Total Expected) × 100
- Helps track payment performance

### Notification Types
- **Email** - HTML formatted reminders (requires SMTP)
- **SMS** - Text messages (requires Twilio/AWS SNS)
- **WhatsApp** - Chat messages (requires WhatsApp Business API)
- **In-App** - Dashboard notifications (always available)

## Best Practices

1. **Always enter complete tenant information**
   - Email for reminders
   - Phone for SMS
   - Lease start date for due dates

2. **Record payments promptly**
   - Mark as completed when received
   - Add payment method and reference
   - Attach receipts if available

3. **Review reports regularly**
   - Check outstanding payments weekly
   - Analyze collection rate monthly
   - Export reports for records

4. **Test notifications before relying on them**
   - Send test email/SMS to verify settings
   - Check logs for delivery status
   - Keep recipient contact info updated

5. **Keep system secure**
   - Change default admin password: `admin` → strong password
   - Backup database regularly
   - Keep PHP updated

## Support Resources

- **Setup Guide:** `/REMINDER_SYSTEM_GUIDE.md`
- **Implementation Details:** `/IMPLEMENTATION_SUMMARY.md`
- **API Documentation:** Check `api.js` for all available methods
- **Database:** MySQL `rental_system` database

## System Files Reference

| File | Purpose |
|------|---------|
| `/dashboard.html` | Main admin dashboard |
| `/backend/api.js` | JavaScript API client |
| `/backend/api/reminders.php` | Reminder API endpoints |
| `/backend/api/reports.php` | Reporting API endpoints |
| `/backend/classes/ReminderService.php` | Reminder processing logic |
| `/backend/classes/NotificationService.php` | Notification sending |
| `/backend/cron/process_reminders.php` | Daily cronjob script |
| `/backend/config/Database.php` | Database configuration |

## Quick Reference

### Add New Tenant
```
Dashboard → Add Tenant → Fill form → Save
```

### Record Payment
```
Dashboard → Record Payment → Select tenant → Enter amount → Save
```

### View Overdue
```
Dashboard → Outstanding Payments (click button)
```

### Export Data
```
Dashboard → Export Report → Choose type → Download CSV
```

### Send Test Reminder
```
Dashboard → Process Reminders → Check email
```

### View All Tenants
```
Dashboard → View Tenant Status (click button)
```

## Success Metrics

After setup, you should see:
- ✅ Tenants visible on dashboard
- ✅ Payment statistics updating
- ✅ Reminders showing in logs
- ✅ Emails being sent (if configured)
- ✅ Reports generating correctly

---

**Ready to use!** Start by adding your first tenant and see the system in action.

For detailed setup: See `/REMINDER_SYSTEM_GUIDE.md`
For technical details: See `/IMPLEMENTATION_SUMMARY.md`
