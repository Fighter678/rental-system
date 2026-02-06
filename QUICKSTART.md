# Quick Start Guide

## 5-Minute Setup

### Step 1: Create Database
```bash
mysql -u root -p
```

```sql
CREATE DATABASE rental_system;
CREATE USER 'rental_user'@'localhost' IDENTIFIED BY 'rental_password';
GRANT ALL PRIVILEGES ON rental_system.* TO 'rental_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Step 2: Update Database Config (Optional)
Edit `/backend/config/Database.php` if you used different credentials:
```php
private $db_user = 'rental_user';
private $db_pass = 'rental_password';
```

### Step 3: Initialize Database
```bash
cd /var/www/html/rental-system-main/backend
php init_db.php
```

### Step 4: Access the System
- **Admin:** http://localhost/rental-system-main/index.html
  - Username: `admin`
  - Password: `admin123`

- **Users:** http://localhost/rental-system-main/user_login.html
  - Sign up for a new account

## That's It!

The system is now ready to use. Start by:
1. Logging in as admin
2. Adding tenants and properties
3. Recording payments
4. Viewing dashboards and reports

## Important Notes

- Change the admin password immediately after first login
- The system uses PHP with MySQL database
- All data is stored securely with password hashing
- Session tokens expire after 1 hour

## API Base URL

The API is located at: `/rental-system-main/backend/api/`

Example API call:
```javascript
POST /rental-system-main/backend/api/auth.php?action=login
{
    "email": "user@example.com",
    "password": "password123"
}
```

## File Permissions

If you encounter permission issues:
```bash
chmod 755 /var/www/html/rental-system-main/backend
chmod 755 /var/www/html/rental-system-main/backend/uploads
chmod 644 /var/www/html/rental-system-main/backend/config/*.php
```

## Troubleshooting

**Can't connect to database?**
- Verify MySQL is running: `sudo service mysql status`
- Check credentials in Database.php
- Verify the database exists: `mysql -u root -p -e "SHOW DATABASES;"`

**Login not working?**
- Make sure you initialized the database with `php init_db.php`
- Try the default credentials (admin/admin123)

**API returning errors?**
- Check the browser console for error messages
- Verify the baseURL in `/backend/api.js` is correct
- Check PHP error logs

## Features Overview

### For Admins:
- Dashboard with statistics
- Manage tenants
- Record and track payments
- View payment history
- Generate reports

### For Users:
- Personal dashboard
- View rent payment status
- Payment history
- Update profile
- Change password

---

For detailed documentation, see [README.md](README.md)
