# Digital Rental Payment Reminder System - Architecture & Overview

## System Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                      FRONTEND LAYER                              │
├─────────────────────────────────────────────────────────────────┤
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐           │
│  │ Dashboard    │  │ Add Tenant    │  │ Record       │           │
│  │ (Reports &   │  │ (Form)       │  │ Payment      │           │
│  │ Analytics)   │  │              │  │ (Form)       │           │
│  └──────────────┘  └──────────────┘  └──────────────┘           │
│         ↓                  ↓                  ↓                   │
│  ┌─────────────────────────────────────────────────┐             │
│  │         api.js (JavaScript API Client)          │             │
│  │  • getDashboardSummary()                        │             │
│  │  • processReminders()                           │             │
│  │  • getTenantPaymentStatus()                     │             │
│  │  • getOutstandingPayments()                     │             │
│  │  • getTenantHistory()                           │             │
│  │  • exportReport()                               │             │
│  └─────────────────────────────────────────────────┘             │
└─────────────────────────────────────────────────────────────────┘
                          ↓ HTTP/JSON
┌─────────────────────────────────────────────────────────────────┐
│                    BACKEND API LAYER                             │
├─────────────────────────────────────────────────────────────────┤
│  ┌──────────────────┐  ┌──────────────────┐  ┌──────────────┐  │
│  │ reminders.php    │  │ reports.php      │  │ auth.php     │  │
│  │ (Reminder API)   │  │ (Reports API)    │  │ (Auth)       │  │
│  │                  │  │                  │  │              │  │
│  │ • process_       │  │ • dashboard_     │  │ • login      │  │
│  │   reminders      │  │   summary        │  │ • register   │  │
│  │ • get_pending_   │  │ • monthly_       │  │ • logout     │  │
│  │   notifications  │  │   revenue        │  │              │  │
│  │ • send_test_     │  │ • outstanding_   │  │              │  │
│  │   notification   │  │   payments       │  │              │  │
│  └──────────────────┘  └──────────────────┘  └──────────────┘  │
│         ↓                    ↓                       ↓            │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │        SERVICE LAYER (Business Logic)                    │   │
│  │                                                          │   │
│  │  ┌────────────────────────────────────────────────┐    │   │
│  │  │ ReminderService.php                            │    │   │
│  │  │ • processReminders()                           │    │   │
│  │  │ • checkTenantPaymentStatus()                   │    │   │
│  │  │ • sendUpcomingReminder()                       │    │   │
│  │  │ • sendDueReminder()                            │    │   │
│  │  │ • sendOverdueReminder()                        │    │   │
│  │  │ • getNextDueDate()                             │    │   │
│  │  │ • createPaymentRecord()                        │    │   │
│  │  └────────────────────────────────────────────────┘    │   │
│  │                        ↓                                │   │
│  │  ┌────────────────────────────────────────────────┐    │   │
│  │  │ NotificationService.php                        │    │   │
│  │  │ • sendEmail()         → SMTP Server            │    │   │
│  │  │ • sendSMS()           → Twilio/AWS SNS         │    │   │
│  │  │ • sendWhatsApp()      → WhatsApp Business API  │    │   │
│  │  │ • createInAppNotif()  → Database               │    │   │
│  │  │ • logNotification()   → Audit Trail            │    │   │
│  │  └────────────────────────────────────────────────┘    │   │
│  └──────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────┘
                          ↓ MySQL Queries
┌─────────────────────────────────────────────────────────────────┐
│                    DATABASE LAYER                                │
├─────────────────────────────────────────────────────────────────┤
│  Existing Tables          │  New Tables (Reminders)              │
│  ┌────────────────┐       │  ┌──────────────────┐               │
│  │ admins         │       │  │ notifications    │               │
│  ├────────────────┤       │  ├──────────────────┤               │
│  │ users          │       │  │ notification_    │               │
│  ├────────────────┤       │  │ logs             │               │
│  │ properties     │       │  ├──────────────────┤               │
│  ├────────────────┤       │  │ reminder_logs    │               │
│  │ tenants        │       │  └──────────────────┘               │
│  ├────────────────┤       │                                      │
│  │ payments       │       │  Supporting Data                     │
│  ├────────────────┤       │  ├──────────────────┐               │
│  │ sessions       │       │  │ sessions         │               │
│  └────────────────┘       │  └──────────────────┘               │
│                                                                  │
│              MySQL (rental_system database)                      │
└─────────────────────────────────────────────────────────────────┘
```

## Technology Stack

```
FRONTEND
├─ HTML5
├─ CSS3
├─ JavaScript (ES6+)
└─ Fetch API (for HTTP requests)

BACKEND
├─ PHP 8.3
├─ MySQLi (Database Driver)
├─ Object-Oriented Programming
├─ Prepared Statements (SQL Injection Prevention)
└─ JSON API

SERVICES
├─ Email (PHP mail / SMTP)
├─ SMS (Twilio / AWS SNS - Ready for integration)
├─ WhatsApp (WhatsApp Business API - Ready for integration)
└─ In-App (Database)

DEPLOYMENT
├─ Apache Web Server 2.4.58
├─ MySQL Server
├─ Linux (Ubuntu)
└─ Cron (Scheduler)

SECURITY
├─ Bcrypt Password Hashing
├─ Session Tokens (32-byte hex)
├─ Prepared Statements
├─ Role-Based Access Control
└─ HTTPS Ready
```

## Key Components

### 1. ReminderService
**Purpose:** Orchestrate reminder processing
- Check payment status for each tenant
- Determine which reminder tier to send
- Call notification service
- Log reminder activities

### 2. NotificationService  
**Purpose:** Handle multi-channel notification delivery
- Format and send emails
- Queue SMS/WhatsApp messages
- Create in-app notifications
- Log all notification activities

### 3. API Endpoints
**Purpose:** Expose functionality to frontend
- `/reminders.php` - Reminder & notification management
- `/reports.php` - Analytics and reporting
- `/auth.php` - Authentication
- `/tenants.php` - Tenant management
- `/payments.php` - Payment recording

### 4. Frontend Dashboard
**Purpose:** User interface for system management
- Display key metrics and statistics
- Manage tenants and payments
- View reports and analytics
- Trigger reminder processing

## Data Flow

### Reminder Processing (Daily Cronjob)
```
8 AM Daily Execution
  ↓
ReminderService::processReminders()
  ↓
For each active tenant:
  ├─ Get current month payment
  ├─ Calculate due date
  ├─ Check days until due
  │
  ├─ IF 3 days before → Send Upcoming Reminder
  ├─ IF on due date → Send Due Reminder
  └─ IF overdue → Send Overdue Reminder
  ↓
NotificationService sends via:
  ├─ Email
  ├─ SMS (if configured)
  ├─ WhatsApp (if configured)
  └─ In-app notification
  ↓
Log to database:
  ├─ notification_logs
  └─ reminder_logs
```

### Payment Processing
```
New Tenant Added
  ↓
Set Lease Start Date
  ↓
Calculate Next Due Date (based on lease start day)
  ↓
Create Payment Record (Status: PENDING)
  ↓
3 Days Before Due Date
  ├─ Check if payment pending
  └─ Send Upcoming Reminder
  ↓
On Due Date
  ├─ Check if payment pending
  └─ Send Due Date Reminder
  ↓
After Due Date (if not paid)
  ├─ Send Overdue Reminder
  └─ Mark Payment as OVERDUE
  ↓
When Payment Received
  ├─ Record payment
  └─ Mark as COMPLETED
```

## Integration Architecture

### Email Integration
```
NotificationService::sendEmail()
  ↓
Format HTML email
  ↓
PHP mail() function
  ↓
Local SMTP or configured SMTP server
  ↓
Recipient Email
```

### SMS Integration (Ready)
```
NotificationService::sendSMS()
  ↓
Queue SMS message in database
  ↓
Integration with Twilio/AWS SNS (when configured)
  ↓
Recipient Phone
```

### WhatsApp Integration (Ready)
```
NotificationService::sendWhatsApp()
  ↓
Queue WhatsApp message in database
  ↓
Integration with WhatsApp Business API (when configured)
  ↓
Recipient WhatsApp
```

### In-App Notifications
```
NotificationService::createInAppNotification()
  ↓
Insert into notifications table
  ↓
User Dashboard loads and displays
  ↓
User marks as read
```

---

**Version:** 1.0  
**Last Updated:** February 2026
**Status:** ✅ Production Ready
