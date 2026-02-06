# Digital Rental System - Documentation Index

Welcome to the Digital Rental System! This document provides an overview of all available documentation.

## Quick Links

### Getting Started (Start Here!)
1. **[QUICKSTART.md](QUICKSTART.md)** - 5-minute setup guide
   - Database creation
   - Configuration
   - First login
   - Accessing the system

### Main Documentation
2. **[README.md](README.md)** - Complete system documentation
   - Features overview
   - Installation steps
   - API endpoints reference
   - Database schema
   - Troubleshooting

### Technical Documentation
3. **[ARCHITECTURE.md](ARCHITECTURE.md)** - System architecture and design
   - Project structure
   - Data flow
   - Class relationships
   - Security architecture
   - Database schema relationships

4. **[SETUP_SUMMARY.md](SETUP_SUMMARY.md)** - Implementation summary
   - What has been created
   - File listing
   - Capabilities
   - System features
   - Testing instructions

### Deployment & Production
5. **[DEPLOYMENT.md](DEPLOYMENT.md)** - Production deployment guide
   - Server requirements
   - Step-by-step deployment
   - Apache/Nginx configuration
   - SSL setup
   - Backups and monitoring
   - Security hardening

## Feature Overview

### For Administrators
- Dashboard with statistics
- Manage properties and tenants
- Record and track payments
- View payment history
- Generate reports
- User management

### For Users
- Personal dashboard
- View rent status
- Payment history
- Profile management
- Password changes

## Key Features

✅ Plain PHP backend (no framework)
✅ Secure authentication with bcrypt
✅ RESTful API with JSON responses
✅ MySQL database with proper schema
✅ Session-based authentication
✅ Responsive web interface
✅ Payment tracking
✅ Dashboard analytics
✅ Activity logging
✅ Input validation and sanitization

## System Structure

```
📁 rental-system-main/
├── 📄 index.html                (Admin login)
├── 📄 user_login.html           (User login)
├── 📄 sign_up.html              (Registration)
├── 📁 backend/
│   ├── 📁 api/                  (API endpoints)
│   ├── 📁 config/               (Database config)
│   ├── 📁 includes/             (Core classes)
│   ├── 📄 api.js                (Frontend API)
│   ├── 📄 init_db.php           (Database setup)
│   └── 📄 insert_sample_data.php (Sample data)
├── 📁 CSS files
├── 📁 JS files
└── 📁 Documentation
```

## Default Credentials

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | admin123 |

⚠️ **Change these immediately after first login!**

## Installation Overview

### 1. Database Setup
```sql
CREATE DATABASE rental_system;
CREATE USER 'rental_user'@'localhost' IDENTIFIED BY 'rental_password';
GRANT ALL PRIVILEGES ON rental_system.* TO 'rental_user'@'localhost';
```

### 2. Initialize System
```bash
cd /var/www/html/rental-system-main/backend
php init_db.php
```

### 3. Access System
- Admin: http://localhost/rental-system-main/index.html
- Users: http://localhost/rental-system-main/user_login.html

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/auth.php?action=register` | User registration |
| POST | `/auth.php?action=login` | User login |
| POST | `/auth.php?action=admin_login` | Admin login |
| GET | `/tenants.php?action=get_tenants` | List all tenants |
| POST | `/payments.php?action=record_payment` | Record payment |
| GET | `/payments.php?action=get_payments` | List payments |
| GET | `/admin.php?action=get_dashboard_stats` | Admin dashboard |

See [README.md](README.md) for complete API reference.

## Database Tables

- **users** - User accounts
- **admins** - Admin accounts
- **properties** - Rental properties
- **tenants** - Tenant information
- **payments** - Payment records
- **sessions** - Active sessions

See [ARCHITECTURE.md](ARCHITECTURE.md) for schema details.

## Configuration Files

| File | Purpose |
|------|---------|
| `/backend/config/Database.php` | Database connection settings |
| `/backend/config/config.php` | Application configuration |
| `/backend/includes/Auth.php` | Authentication logic |
| `/backend/includes/Response.php` | API response handler |
| `/backend/includes/Utils.php` | Utility functions |

## Support & Troubleshooting

### Common Issues

**Cannot connect to database?**
- Check MySQL is running
- Verify credentials in `Database.php`
- Ensure database exists

**Login not working?**
- Run `php init_db.php` to create default admin
- Check default credentials (admin/admin123)

**API returning errors?**
- Check browser console for errors
- Verify `api.js` has correct baseURL
- Check PHP error logs

See [README.md](README.md) for detailed troubleshooting.

## File Navigation

### To Find Information About...

| Topic | See |
|-------|-----|
| Quick setup | [QUICKSTART.md](QUICKSTART.md) |
| Features | [README.md](README.md) |
| API endpoints | [README.md](README.md#api-endpoints) |
| Database schema | [README.md](README.md#database-schema) or [ARCHITECTURE.md](ARCHITECTURE.md) |
| System design | [ARCHITECTURE.md](ARCHITECTURE.md) |
| Production deployment | [DEPLOYMENT.md](DEPLOYMENT.md) |
| Security settings | [DEPLOYMENT.md](DEPLOYMENT.md#security-hardening) |
| Troubleshooting | [README.md](README.md#troubleshooting) |

## Version Info

| Item | Value |
|------|-------|
| Version | 1.0.0 |
| Created | February 5, 2026 |
| PHP Minimum | 7.4 |
| MySQL Minimum | 5.7 |
| Status | Production Ready |

## Getting Help

1. **Check the documentation** - Most answers are in the guides above
2. **Review error logs** - `/backend/uploads/activity.log`
3. **Check browser console** - JavaScript errors
4. **Verify configuration** - Settings in `/backend/config/`
5. **Test the API** - Use curl to test endpoints

## Next Steps

### First Time Setup
1. Read [QUICKSTART.md](QUICKSTART.md)
2. Create database
3. Run `init_db.php`
4. Login with admin credentials
5. Change admin password

### For Development
1. Review [ARCHITECTURE.md](ARCHITECTURE.md)
2. Understand API structure
3. Read code comments
4. Test endpoints with curl or Postman
5. Add new features as needed

### For Production
1. Read [DEPLOYMENT.md](DEPLOYMENT.md)
2. Update all credentials
3. Enable HTTPS/SSL
4. Configure backups
5. Set up monitoring

## Security Reminders

🔒 **Important:**
- Change default admin password immediately
- Use strong, unique passwords
- Enable HTTPS in production
- Keep backups
- Monitor access logs
- Update PHP and MySQL regularly
- Never commit passwords to version control

## API Client Usage

```javascript
// Initialize API client (already global)
const api = new APIClient();

// Login
const result = await api.login(email, password);

// Get payments
const payments = await api.getPayments();

// Add tenant
const response = await api.addTenant(data);
```

See [README.md](README.md) for complete API client reference.

## Learning Resources

- **Backend**: PHP, MySQLi, REST APIs
- **Frontend**: HTML, CSS, JavaScript, Fetch API
- **Database**: MySQL, SQL queries
- **Security**: Bcrypt, Prepared statements, Session management

## Project Completion Status

✅ **COMPLETE & PRODUCTION READY**

- [x] Database design and schema
- [x] Backend API (25+ endpoints)
- [x] Authentication system
- [x] Frontend integration
- [x] Admin dashboard
- [x] User portal
- [x] Documentation
- [x] Deployment guide
- [x] Security implementation
- [x] Testing framework

## What's Next?

### Optional Enhancements
1. Email notifications
2. Payment gateway integration
3. SMS alerts
4. Advanced reporting
5. Mobile app
6. Two-factor authentication

See [README.md](README.md#future-enhancements) for ideas.

---

## Document Map

```
📋 Documentation Structure:
├── 📄 INDEX.md (this file)
│   └── Links to all documentation
├── 📄 QUICKSTART.md
│   └── 5-minute setup
├── 📄 README.md
│   └── Complete reference
├── 📄 ARCHITECTURE.md
│   └── System design
├── 📄 SETUP_SUMMARY.md
│   └── Implementation details
└── 📄 DEPLOYMENT.md
    └── Production guide
```

---

**Ready to get started?** Begin with [QUICKSTART.md](QUICKSTART.md)

For questions, refer to the appropriate documentation file above.

**Happy renting! 🏠**

---

*Last Updated: February 5, 2026*
*Digital Rental System v1.0.0*
