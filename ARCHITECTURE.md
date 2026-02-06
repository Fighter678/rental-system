# System Architecture

## Project Structure

```
/var/www/html/rental-system-main/
│
├── index.html ........................ Admin Login Page
├── user_login.html .................. User Login Page
├── sign_up.html ..................... User Registration
├── user_dashboard.html .............. User Dashboard
├── dashboard.html ................... Admin Dashboard
├── payment.html ..................... Record Payment
├── reports.html ..................... Reports Page
├── user_payments.html ............... User Payment History
├── user_profile.html ................ User Profile Page
├── add_tenant.html .................. Add Tenant Page
├── forgot_password.html ............. Password Reset
├── privacy_policy.html .............. Privacy Policy
├── terms_of_service.html ............ Terms of Service
│
├── CSS Files
│ ├── style.css ...................... Main stylesheet
│ ├── admin.css ...................... Admin styles
│ ├── user.css ....................... User styles
│ ├── user_dashboard.css ............. Dashboard styles
│ ├── user_profile.css ............... Profile styles
│ ├── services.css ................... Services styles
│
├── JavaScript Files
│ ├── admin.js ....................... Admin form handler
│ ├── user.js ........................ User form handler
│ ├── script.js ...................... Global scripts
│
├── Media
│ └── rent.png ....................... Logo/Banner image
│
├── README.md ........................ Full Documentation
├── QUICKSTART.md .................... Quick Start Guide
├── SETUP_SUMMARY.md ................. Implementation Summary
│
└── backend/
    │
    ├── api.js ....................... Frontend API Client
    │
    ├── config/
    │ ├── Database.php ............... Database Connection Class
    │ ├── config.php ................. Global Configuration
    │ └── config.template.php ........ Configuration Template
    │
    ├── includes/
    │ ├── Auth.php ................... Authentication Class
    │ ├── Response.php ............... Response Handler Class
    │ └── Utils.php .................. Utility Functions
    │
    ├── api/
    │ ├── auth.php ................... Auth Endpoints
    │ ├── tenants.php ................ Tenant Endpoints
    │ ├── payments.php ............... Payment Endpoints
    │ ├── users.php .................. User Endpoints
    │ └── admin.php .................. Admin Endpoints
    │
    ├── uploads/
    │ ├── activity.log ............... Activity Log
    │ └── [user files] ............... User Uploads
    │
    ├── init_db.php .................. Database Initialization
    └── insert_sample_data.php ....... Sample Data Insertion
```

## Data Flow Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                          FRONTEND LAYER                          │
│  HTML Pages + CSS + JavaScript (User Interface)                  │
└────────────────────────────┬────────────────────────────────────┘
                             │
                             ↓
                    ┌────────────────────┐
                    │   API Client       │
                    │  (backend/api.js)  │
                    └────────────────────┘
                             │
                             ↓ (HTTP Requests/JSON)
┌─────────────────────────────────────────────────────────────────┐
│                       API LAYER (REST)                           │
│  /backend/api/                                                   │
│  ├── auth.php (Authentication)                                   │
│  ├── tenants.php (Tenant Management)                             │
│  ├── payments.php (Payment Operations)                           │
│  ├── users.php (User Profiles)                                   │
│  └── admin.php (Admin Dashboard)                                 │
└────────────────────────────┬────────────────────────────────────┘
                             │
                             ↓ (Request Processing)
┌─────────────────────────────────────────────────────────────────┐
│                     BUSINESS LOGIC LAYER                         │
│  /backend/includes/                                              │
│  ├── Auth.php (Authentication Logic)                             │
│  ├── Response.php (Response Formatting)                          │
│  └── Utils.php (Utility Functions)                               │
└────────────────────────────┬────────────────────────────────────┘
                             │
                             ↓ (Database Queries)
┌─────────────────────────────────────────────────────────────────┐
│                    DATABASE ACCESS LAYER                         │
│  /backend/config/Database.php                                    │
│  - MySQLi Connection                                             │
│  - Prepared Statements                                           │
│  - Query Execution                                               │
└────────────────────────────┬────────────────────────────────────┘
                             │
                             ↓ (SQL)
┌─────────────────────────────────────────────────────────────────┐
│                      DATABASE LAYER                              │
│  MySQL Database (rental_system)                                  │
│  ├── Users Table                                                 │
│  ├── Admins Table                                                │
│  ├── Tenants Table                                               │
│  ├── Properties Table                                            │
│  ├── Payments Table                                              │
│  ├── Sessions Table                                              │
│  └── Indexes & Constraints                                       │
└─────────────────────────────────────────────────────────────────┘
```

## Request/Response Flow

### Example: User Login

```
1. USER ACTION
   └─ User enters email/password on /user_login.html

2. JAVASCRIPT HANDLER
   └─ user.js captures form submission

3. API CALL
   └─ api.login(email, password)

4. HTTP REQUEST
   ┌─────────────────────────────────────────┐
   │ POST /backend/api/auth.php?action=login │
   │ Content-Type: application/json          │
   │ {"email": "user@test.com",              │
   │  "password": "password123"}             │
   └─────────────────────────────────────────┘

5. API PROCESSING (auth.php)
   ├─ Extract email and password
   ├─ Call Auth::loginUser()
   ├─ Query database for user
   ├─ Verify password with bcrypt
   └─ Create session token if valid

6. DATABASE QUERY
   ┌──────────────────────────────────┐
   │ SELECT id, email, password,      │
   │        fullname FROM users       │
   │ WHERE email = ?                  │
   └──────────────────────────────────┘

7. SESSION CREATION
   ┌──────────────────────────────────┐
   │ INSERT INTO sessions             │
   │ (user_id, session_token,         │
   │  user_type, expires_at)          │
   │ VALUES (?, ?, ?, ?)              │
   └──────────────────────────────────┘

8. HTTP RESPONSE
   ┌──────────────────────────────────┐
   │ {"success": true,                │
   │  "message": "Login successful",  │
   │  "data": {                       │
   │    "user": {...},                │
   │    "session_token": "xxxxx"      │
   │  }}                              │
   └──────────────────────────────────┘

9. FRONTEND PROCESSING
   └─ Store session token in localStorage
   └─ Store user type and ID
   └─ Redirect to dashboard

10. AUTHENTICATED REQUESTS
    ├─ Session token sent with each request
    ├─ Backend verifies token validity
    └─ Process request if valid
```

## Class Relationships

```
┌──────────────────────────┐
│      Response            │
│  (API Response Handler)  │
├──────────────────────────┤
│ + success()              │
│ + error()                │
│ + validationError()      │
│ + unauthorized()         │
└──────────────────────────┘
           △
           │ used by
           │
    ┌──────────────┬──────────────┬──────────────┬──────────────┐
    │              │              │              │              │
┌───────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐    ┌─────────┐
│ Auth  │    │ Tenants  │    │ Payments │    │  Users   │    │  Admin  │
│ (API) │    │  (API)   │    │  (API)   │    │  (API)   │    │  (API)  │
└───────┘    └──────────┘    └──────────┘    └──────────┘    └─────────┘
    │              │              │              │              │
    └──────────────┴──────────────┴──────────────┴──────────────┘
                           │
                    uses → │
                           │
                ┌───────────────────────┐
                │   Auth Class          │
                │ (Authentication Logic)│
                ├───────────────────────┤
                │ + registerUser()      │
                │ + loginUser()         │
                │ + loginAdmin()        │
                │ + verifySession()     │
                │ + logout()            │
                └───────────────────────┘
                           │
                    uses → │
                           │
            ┌──────────────────────────┐
            │   Database Class         │
            │ (DB Connection & Queries)│
            ├──────────────────────────┤
            │ + connect()              │
            │ + query()                │
            │ + prepare()              │
            │ + escape()               │
            │ + initializeTables()     │
            └──────────────────────────┘
                           │
                  connects to →
                           │
                    ┌──────────────┐
                    │   MySQL      │
                    │  Database    │
                    │ (rental_    │
                    │  system DB) │
                    └──────────────┘
```

## Security Architecture

```
┌───────────────────────────────────────────────┐
│           SECURITY LAYERS                      │
├───────────────────────────────────────────────┤
│                                               │
│  1. INPUT VALIDATION                         │
│     └─ Utils::validateRequired()             │
│     └─ Utils::sanitizeInput()                │
│     └─ Email/Phone validation                │
│                                               │
│  2. SQL INJECTION PREVENTION                 │
│     └─ Prepared Statements                   │
│     └─ Parameter Binding                     │
│     └─ Type Casting                          │
│                                               │
│  3. PASSWORD SECURITY                        │
│     └─ Bcrypt Hashing                        │
│     └─ password_hash()                       │
│     └─ password_verify()                     │
│                                               │
│  4. SESSION MANAGEMENT                       │
│     └─ Unique Tokens (bin2hex)               │
│     └─ Expiration (1 hour)                   │
│     └─ Token Verification                    │
│                                               │
│  5. AUTHENTICATION                           │
│     └─ Role-based Access (admin/user)        │
│     └─ Session Validation                    │
│     └─ Automatic Logout                      │
│                                               │
│  6. LOGGING & MONITORING                     │
│     └─ Activity Logging                      │
│     └─ IP Tracking                           │
│     └─ Error Logging                         │
│                                               │
└───────────────────────────────────────────────┘
```

## Database Schema Relationships

```
                    ┌──────────────┐
                    │   ADMINS     │
                    ├──────────────┤
                    │ id (PK)      │
                    │ username     │
                    │ password     │
                    │ email        │
                    └──────────────┘

┌──────────────┐    ┌──────────────┐    ┌─────────────────┐
│ SESSIONS     │    │ USERS        │    │ PROPERTIES      │
├──────────────┤    ├──────────────┤    ├─────────────────┤
│ id (PK)      │    │ id (PK)      │    │ id (PK)         │
│ user_id(FK)──┼──→ │ id           │    │ property_name   │
│ token        │    │ fullname     │    │ address         │
│ user_type    │    │ email        │    └─────────────────┘
│ expires_at   │    │ phone        │           △
└──────────────┘    │ username     │           │
                    │ password     │           │
                    └──────────────┘       (FK)
                           △                  │
                           │            ┌─────────────┐
                      (FK) │            │  TENANTS    │
                           │            ├─────────────┤
                           │            │ id (PK)     │
                           └────────────│ property_id─┘
                                        │ user_id ───→ (FK) USERS
                                        │ full_name   │
                                        │ monthly_rent│
                                        │ status      │
                                        └─────────────┘
                                               △
                                              (FK)
                                               │
                                        ┌──────────────┐
                                        │  PAYMENTS    │
                                        ├──────────────┤
                                        │ id (PK)      │
                                        │ tenant_id ───┤
                                        │ user_id      │
                                        │ amount       │
                                        │ status       │
                                        │ created_at   │
                                        └──────────────┘
```

## API Response Structure

```
SUCCESS RESPONSE:
{
    "success": true,
    "message": "Operation completed",
    "data": {
        // Response data here
    }
}

ERROR RESPONSE:
{
    "success": false,
    "message": "Error description",
    "data": null
}

VALIDATION ERROR:
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "field_name": "Error message for field",
        "another_field": "Error message"
    }
}
```

## Authentication Flow

```
┌─────────────────┐
│  User Input     │
│ (Login Form)    │
└────────┬────────┘
         │
         ↓
┌─────────────────────────────┐
│  Frontend Validation        │
│  - Non-empty values         │
│  - Format validation        │
└────────┬────────────────────┘
         │
         ↓
┌─────────────────────────────┐
│  API Request                │
│  /auth.php?action=login     │
└────────┬────────────────────┘
         │
         ↓
┌─────────────────────────────┐
│  Backend Validation         │
│  - Input sanitization       │
│  - Email validation         │
└────────┬────────────────────┘
         │
         ↓
┌─────────────────────────────┐
│  Database Query             │
│  SELECT FROM users          │
│  WHERE email = ?            │
└────────┬────────────────────┘
         │
         ├─→ User not found
         │   └─→ Return error
         │
         ↓
┌─────────────────────────────┐
│  Password Verification      │
│  password_verify()          │
└────────┬────────────────────┘
         │
         ├─→ Password invalid
         │   └─→ Return error
         │
         ↓
┌─────────────────────────────┐
│  Create Session             │
│  - Generate token           │
│  - Set expiration           │
│  - Store in database        │
└────────┬────────────────────┘
         │
         ↓
┌─────────────────────────────┐
│  Return Token               │
│  - Store in localStorage    │
│  - Redirect to dashboard    │
└─────────────────────────────┘
```

---

This architecture ensures:
- **Separation of Concerns** - Each layer has specific responsibilities
- **Security** - Multiple validation layers and SQL injection prevention
- **Maintainability** - Well-organized, modular code
- **Scalability** - Easy to add new features or API endpoints
- **Performance** - Efficient database queries and caching

