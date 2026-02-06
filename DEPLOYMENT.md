# Deployment Guide

## Production Deployment Checklist

### Pre-Deployment

- [ ] Change all default passwords
- [ ] Update JWT secret in config
- [ ] Set up HTTPS certificate
- [ ] Review security settings
- [ ] Configure firewall rules
- [ ] Set up backups
- [ ] Test on staging environment
- [ ] Enable error logging
- [ ] Create database backup plan
- [ ] Document deployment procedure

### Server Requirements

- PHP 7.4+ with MySQLi extension
- MySQL 5.7+ or MariaDB
- 1GB RAM minimum
- 10GB disk space
- SSL certificate
- Backup storage

### Deployment Steps

#### 1. Upload Files to Server

```bash
# Using SCP
scp -r rental-system-main user@server.com:/var/www/html/

# Using Git
git clone <repository> /var/www/html/rental-system-main
cd /var/www/html/rental-system-main
```

#### 2. Set Proper Permissions

```bash
# Set directory permissions
sudo chown -R www-data:www-data /var/www/html/rental-system-main
sudo chmod -R 755 /var/www/html/rental-system-main

# Set specific directories
sudo chmod -R 775 /var/www/html/rental-system-main/backend/uploads
sudo chmod -R 775 /var/www/html/rental-system-main/backend/config
```

#### 3. Configure PHP

Update `/etc/php/7.4/apache2/php.ini`:

```ini
; Security settings
expose_php = Off
display_errors = Off
log_errors = On
error_log = /var/log/php-errors.log

; Upload settings
upload_max_filesize = 5M
post_max_size = 5M

; Session settings
session.name = rental_system
session.cookie_secure = On
session.cookie_httponly = On
session.cookie_samesite = "Strict"
session.gc_maxlifetime = 3600

; Performance
max_execution_time = 30
memory_limit = 256M
```

#### 4. Configure Apache/Nginx

**Apache Configuration** (`/etc/apache2/sites-available/rental-system.conf`):

```apache
<VirtualHost *:80>
    ServerName rental.example.com
    ServerAlias www.rental.example.com
    
    Redirect permanent / https://rental.example.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName rental.example.com
    ServerAlias www.rental.example.com
    
    SSLEngine on
    SSLCertificateFile /etc/ssl/certs/your-cert.crt
    SSLCertificateKeyFile /etc/ssl/private/your-key.key
    
    DocumentRoot /var/www/html/rental-system-main
    
    <Directory /var/www/html/rental-system-main>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
        
        <IfModule mod_rewrite.c>
            RewriteEngine On
            RewriteBase /
            RewriteCond %{REQUEST_FILENAME} !-f
            RewriteCond %{REQUEST_FILENAME} !-d
            RewriteRule . /index.html [L]
        </IfModule>
    </Directory>
    
    # Security headers
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
    Header set Strict-Transport-Security "max-age=31536000; includeSubDomains"
    
    ErrorLog ${APACHE_LOG_DIR}/rental-error.log
    CustomLog ${APACHE_LOG_DIR}/rental-access.log combined
</VirtualHost>
```

Enable the site:
```bash
sudo a2ensite rental-system
sudo a2enmod rewrite
sudo a2enmod headers
sudo systemctl restart apache2
```

**Nginx Configuration** (`/etc/nginx/sites-available/rental-system`):

```nginx
server {
    listen 80;
    server_name rental.example.com www.rental.example.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name rental.example.com www.rental.example.com;
    
    ssl_certificate /etc/ssl/certs/your-cert.crt;
    ssl_certificate_key /etc/ssl/private/your-key.key;
    
    root /var/www/html/rental-system-main;
    index index.html index.php;
    
    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "no-referrer-when-downgrade" always;
    add_header Content-Security-Policy "default-src 'self' http: https: data: blob: 'unsafe-inline'" always;
    
    location / {
        try_files $uri $uri/ /index.html;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_intercept_errors on;
    }
    
    location ~ /\. {
        deny all;
        access_log off;
        log_not_found off;
    }
    
    access_log /var/log/nginx/rental-access.log;
    error_log /var/log/nginx/rental-error.log;
}
```

Enable the site:
```bash
sudo ln -s /etc/nginx/sites-available/rental-system /etc/nginx/sites-enabled/
sudo systemctl restart nginx
```

#### 5. Configure MySQL

```bash
# Log in to MySQL
mysql -u root -p

# Create user with limited privileges
CREATE USER 'rental_prod'@'localhost' IDENTIFIED BY 'complex-password-123';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX ON rental_system.* TO 'rental_prod'@'localhost';
FLUSH PRIVILEGES;

# Or for remote connection
CREATE USER 'rental_prod'@'192.168.1.%' IDENTIFIED BY 'complex-password-123';
GRANT SELECT, INSERT, UPDATE, DELETE ON rental_system.* TO 'rental_prod'@'192.168.1.%';
FLUSH PRIVILEGES;

# Exit
EXIT;
```

#### 6. Update Configuration Files

Edit `/backend/config/Database.php`:

```php
private $db_user = 'rental_prod';
private $db_pass = 'complex-password-123';
private $db_name = 'rental_system';
```

Edit `/backend/config/config.php`:

```php
// Change JWT secret
define('JWT_SECRET', 'production-secret-key-here-minimum-32-chars');

// Set proper session timeout
define('SESSION_TIMEOUT', 3600);

// Disable debug mode
ini_set('display_errors', 0);
error_reporting(E_ALL);
```

#### 7. Create Database

```bash
mysql -u rental_prod -p rental_system < database-backup.sql

# Or initialize fresh
cd /var/www/html/rental-system-main/backend
php init_db.php
```

#### 8. Set Up SSL Certificate

Using Let's Encrypt:

```bash
sudo apt-get install certbot python3-certbot-apache

# For Apache
sudo certbot --apache -d rental.example.com -d www.rental.example.com

# For Nginx
sudo certbot --nginx -d rental.example.com -d www.rental.example.com

# Auto-renewal
sudo systemctl enable certbot.timer
sudo systemctl start certbot.timer
```

#### 9. Enable Backups

```bash
# Create backup script
cat > /usr/local/bin/backup-rental-system.sh << 'EOF'
#!/bin/bash

BACKUP_DIR="/backups/rental-system"
DATE=$(date +%Y%m%d_%H%M%S)

# Create backup directory
mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u rental_prod -p$DB_PASSWORD rental_system > $BACKUP_DIR/db_$DATE.sql

# Backup files
tar -czf $BACKUP_DIR/files_$DATE.tar.gz /var/www/html/rental-system-main

# Keep only last 30 days
find $BACKUP_DIR -name "*.sql" -mtime +30 -delete
find $BACKUP_DIR -name "*.tar.gz" -mtime +30 -delete

echo "Backup completed: $DATE" >> /var/log/backup.log
EOF

chmod +x /usr/local/bin/backup-rental-system.sh
```

Add to crontab:

```bash
sudo crontab -e

# Add line to run daily at 2 AM
0 2 * * * /usr/local/bin/backup-rental-system.sh
```

#### 10. Enable Monitoring

```bash
# Monitor error logs
tail -f /var/log/php-errors.log
tail -f /var/log/apache2/rental-error.log

# Monitor activity logs
tail -f /var/www/html/rental-system-main/backend/uploads/activity.log
```

### Post-Deployment Verification

```bash
# 1. Verify PHP
php -v

# 2. Check MySQL connection
mysql -u rental_prod -p -h localhost -e "SELECT 1"

# 3. Verify file permissions
ls -la /var/www/html/rental-system-main/backend/uploads

# 4. Test API endpoint
curl https://rental.example.com/backend/api/payments.php?action=get_dashboard_stats

# 5. Check SSL certificate
curl -I https://rental.example.com
```

### Security Hardening

#### 1. Firewall Configuration

```bash
sudo ufw enable
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw status
```

#### 2. Hide PHP Version

Edit `/etc/apache2/conf-enabled/security.conf`:

```apache
ServerTokens Prod
ServerSignature Off
```

#### 3. Disable Directory Listing

Add to `.htaccess`:

```apache
<FilesMatch "^\.">
    Order allow,deny
    Deny from all
</FilesMatch>

Options -Indexes
```

#### 4. Protect Sensitive Files

```apache
<FilesMatch "(config|\.env|\.git)">
    Order allow,deny
    Deny from all
</FilesMatch>
```

#### 5. Set Up Fail2Ban

```bash
sudo apt-get install fail2ban

# Create config
sudo cp /etc/fail2ban/jail.conf /etc/fail2ban/jail.local

# Edit and customize
sudo systemctl restart fail2ban
```

### Monitoring and Maintenance

#### 1. Log Rotation

Create `/etc/logrotate.d/rental-system`:

```
/var/www/html/rental-system-main/backend/uploads/activity.log {
    daily
    rotate 30
    compress
    delaycompress
    missingok
    notifempty
    create 0640 www-data www-data
}
```

#### 2. Performance Monitoring

```bash
# Install New Relic or similar
# Monitor CPU, Memory, Disk usage
# Set up alerts for threshold breaches
```

#### 3. Regular Maintenance

- [ ] Update PHP monthly
- [ ] Update MySQL/MariaDB monthly
- [ ] Check disk space weekly
- [ ] Review error logs weekly
- [ ] Test backups monthly
- [ ] Update security patches immediately
- [ ] Review access logs for suspicious activity

### Troubleshooting Production Issues

#### 503 Service Unavailable
```bash
# Check if services are running
sudo systemctl status apache2
sudo systemctl status mysql

# Check error logs
tail -f /var/log/apache2/rental-error.log
```

#### Database Connection Error
```bash
# Verify MySQL is running
sudo systemctl status mysql

# Test connection
mysql -u rental_prod -p -h localhost rental_system

# Check credentials
grep "private \$db_user" /var/www/html/rental-system-main/backend/config/Database.php
```

#### High CPU Usage
```bash
# Monitor processes
top

# Check slow queries
mysql> SET GLOBAL slow_query_log = 'ON';
mysql> SET GLOBAL long_query_time = 2;

# Review logs
tail -f /var/log/mysql/slow.log
```

### Rollback Procedure

```bash
# Stop the application
sudo systemctl stop apache2

# Restore from backup
mysql -u rental_prod -p rental_system < /backups/rental-system/db_YYYYMMDD_HHMMSS.sql
tar -xzf /backups/rental-system/files_YYYYMMDD_HHMMSS.tar.gz -C /

# Restart application
sudo systemctl start apache2
```

---

## Environment Variables Alternative

For enhanced security, use environment variables:

Create `.env` file (not in version control):

```
DB_HOST=localhost
DB_USER=rental_prod
DB_PASS=complex-password
DB_NAME=rental_system
JWT_SECRET=production-secret-key
APP_ENV=production
APP_DEBUG=false
```

Then load in `config.php`:

```php
$env = parse_ini_file(__DIR__ . '/../.env');
define('DB_HOST', $env['DB_HOST']);
define('DB_USER', $env['DB_USER']);
```

---

## Monitoring Endpoints

Set up uptime monitoring:

```
Primary: https://rental.example.com/index.html
API: https://rental.example.com/backend/api/payments.php?action=get_dashboard_stats
```

Configure alerts for:
- HTTP 5xx errors
- Response time > 2 seconds
- Downtime > 5 minutes

---

**Deployment completed!** Your rental system is now live and secure.

For support, refer to the main README.md and ARCHITECTURE.md files.
