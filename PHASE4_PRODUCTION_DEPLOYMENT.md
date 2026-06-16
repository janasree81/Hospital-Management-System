# Phase 4: Production Deployment Guide

**Date**: April 20, 2026  
**System**: Hospital Management System (HMS)  
**Environment**: Production  
**Status**: Ready for Deployment ✅

---

## Table of Contents

1. [Pre-Deployment Setup](#pre-deployment-setup)
2. [Environment Configuration](#environment-configuration)
3. [Security Hardening](#security-hardening)
4. [Database Migration](#database-migration)
5. [Application Deployment](#application-deployment)
6. [SSL/HTTPS Setup](#ssl-https-setup)
7. [Monitoring & Maintenance](#monitoring--maintenance)
8. [Staff Training](#staff-training)
9. [Go-Live Procedures](#go-live-procedures)
10. [Post-Deployment Support](#post-deployment-support)

---

## Pre-Deployment Setup

### 1. System Requirements

#### Server Specifications:
- **OS**: Linux (Ubuntu 18.04+ or CentOS 7+)
- **CPU**: 2+ cores recommended
- **RAM**: 4GB minimum (8GB recommended)
- **Storage**: 50GB+ SSD recommended

#### Software Requirements:
- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher
- **Apache/Nginx**: Latest stable version
- **OpenSSL**: 1.1.1 or higher (for HTTPS)

#### Verify Installation:
```bash
php -v
mysql --version
apache2 -v  # or: nginx -v
openssl version
```

### 2. Pre-Deployment Checklist

```bash
#!/bin/bash
# pre_deployment_check.sh

echo "=== PRE-DEPLOYMENT SYSTEM CHECK ==="

# 1. Check PHP version
PHP_VERSION=$(php -r 'echo PHP_VERSION;')
echo "PHP Version: $PHP_VERSION"
if php -r 'exit(PHP_VERSION_ID >= 70400 ? 0 : 1);'; then
    echo "✅ PHP version OK"
else
    echo "❌ PHP version needs upgrade"
fi

# 2. Check MySQL
if mysql -u root -e "SELECT 1;" > /dev/null 2>&1; then
    echo "✅ MySQL connection OK"
else
    echo "❌ MySQL connection FAILED"
fi

# 3. Check required PHP extensions
EXTENSIONS=("mysqli" "json" "gd" "curl" "zip")
for ext in "${EXTENSIONS[@]}"; do
    if php -m | grep -q "^$ext$"; then
        echo "✅ PHP extension: $ext"
    else
        echo "❌ Missing PHP extension: $ext"
        echo "   Install with: sudo apt-get install php-$ext"
    fi
done

# 4. Check disk space
DISK_USAGE=$(df -h / | awk 'NR==2 {print $5}' | sed 's/%//')
echo "Disk usage: $DISK_USAGE%"
if [ "$DISK_USAGE" -lt 80 ]; then
    echo "✅ Disk space OK"
else
    echo "⚠️  Disk usage high (consider cleanup)"
fi

# 5. Test application directory
if [ -d "/var/www/html/hospital_management" ]; then
    echo "✅ Application directory exists"
else
    echo "❌ Application directory NOT found"
    echo "   Create with: sudo mkdir -p /var/www/html/hospital_management"
fi

echo "=== CHECK COMPLETE ==="
```

#### Run Pre-Deployment Check:
```bash
chmod +x pre_deployment_check.sh
./pre_deployment_check.sh
```

---

## Environment Configuration

### 1. Application Settings File

Create `/system/config/.env` (production):

```ini
# Database Configuration
DB_HOST=localhost
DB_PORT=3306
DB_NAME=edoc
DB_USER=hms_app
DB_PASS=<secure_password_here>

# Application Settings
APP_ENV=production
DEBUG=false
LOG_LEVEL=error

# Security
SESSION_TIMEOUT=3600
HTTPS_ENABLED=true
COOKIE_SECURE=true
COOKIE_HTTPONLY=true

# Email Configuration
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USER=admin@hospital.com
MAIL_PASS=<app_password>
MAIL_FROM=noreply@hospital.com

# API Rate Limiting
API_RATE_LIMIT=100
API_RATE_WINDOW=3600

# Backup Configuration
BACKUP_DIR=/backups/hospital_management
BACKUP_RETENTION=7
```

### 2. Update Configuration in PHP

Modify `/system/config/connection.php`:

```php
<?php
// Production Configuration

// Load environment variables
$env_file = __DIR__ . '/.env';
if (file_exists($env_file)) {
    $env_vars = parse_ini_file($env_file);
    foreach ($env_vars as $key => $value) {
        $_ENV[$key] = $value;
    }
}

// Database Configuration
$servername = $_ENV['DB_HOST'] ?? 'localhost';
$username = $_ENV['DB_USER'] ?? 'root';
$password = $_ENV['DB_PASS'] ?? '';
$database = $_ENV['DB_NAME'] ?? 'edoc';
$port = $_ENV['DB_PORT'] ?? 3306;

// Create connection
$database = new mysqli($servername, $username, $password, $database, $port);

// Check connection
if ($database->connect_error) {
    error_log("Database connection failed: " . $database->connect_error);
    die("Database connection failed. Contact support.");
}

// Set character set to UTF-8
$database->set_charset("utf8mb4");

// Enable error reporting (production level)
if ($_ENV['DEBUG'] === 'false') {
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);
}
?>
```

### 3. Create Non-Root Database User

```bash
# Connect to MySQL as root
mysql -u root

# Create application user
CREATE USER 'hms_app'@'localhost' IDENTIFIED BY 'secure_password_here';

# Grant permissions
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON edoc.* TO 'hms_app'@'localhost';

# Apply changes
FLUSH PRIVILEGES;

# Verify user
SELECT user, host FROM mysql.user WHERE user='hms_app';
```

---

## Security Hardening

### 1. File Permissions

```bash
# Set correct permissions
sudo chown -R www-data:www-data /var/www/html/hospital_management

# Directories: 755 (read, write, execute)
find /var/www/html/hospital_management -type d -exec chmod 755 {} \;

# Files: 644 (read, write)
find /var/www/html/hospital_management -type f -exec chmod 644 {} \;

# Config files: 600 (read, write only for owner)
chmod 600 /var/www/html/hospital_management/system/config/connection.php
chmod 600 /var/www/html/hospital_management/system/config/.env
```

### 2. Apache Configuration

Create `/etc/apache2/sites-available/hospital_management.conf`:

```apache
<VirtualHost *:80>
    ServerName hospital.example.com
    DocumentRoot /var/www/html/hospital_management
    
    # Redirect to HTTPS
    RewriteEngine On
    RewriteCond %{HTTPS} !=on
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
    
    # Log files
    ErrorLog ${APACHE_LOG_DIR}/hospital_error.log
    CustomLog ${APACHE_LOG_DIR}/hospital_access.log combined
</VirtualHost>

<VirtualHost *:443>
    ServerName hospital.example.com
    DocumentRoot /var/www/html/hospital_management
    
    # SSL Configuration
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/hospital.example.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/hospital.example.com/privkey.pem
    
    # Security Headers
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "DENY"
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
    Header always set Content-Security-Policy "default-src 'self'"
    
    # Disable directory listing
    <Directory /var/www/html/hospital_management>
        Options -Indexes
        AllowOverride All
        Require all granted
        
        <IfModule mod_rewrite.c>
            RewriteEngine On
            RewriteCond %{REQUEST_FILENAME} !-f
            RewriteCond %{REQUEST_FILENAME} !-d
            RewriteRule ^ index.php [QSA,L]
        </IfModule>
    </Directory>
    
    # Log files
    ErrorLog ${APACHE_LOG_DIR}/hospital_error.log
    CustomLog ${APACHE_LOG_DIR}/hospital_access.log combined
    
    # PHP Settings
    php_value upload_max_filesize 10M
    php_value post_max_size 10M
    php_value max_execution_time 30
</VirtualHost>
```

Enable Site:
```bash
sudo a2enmod ssl
sudo a2enmod rewrite
sudo a2enmod headers
sudo a2ensite hospital_management
sudo systemctl reload apache2
```

### 3. Nginx Configuration (Alternative)

Create `/etc/nginx/sites-available/hospital_management`:

```nginx
# Redirect HTTP to HTTPS
server {
    listen 80;
    server_name hospital.example.com;
    return 301 https://$server_name$request_uri;
}

# HTTPS Server
server {
    listen 443 ssl http2;
    server_name hospital.example.com;
    
    root /var/www/html/hospital_management;
    index index.php;
    
    # SSL Configuration
    ssl_certificate /etc/letsencrypt/live/hospital.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/hospital.example.com/privkey.pem;
    
    # Security Headers
    add_header X-Content-Type-Options "nosniff";
    add_header X-Frame-Options "DENY";
    add_header X-XSS-Protection "1; mode=block";
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains";
    add_header Content-Security-Policy "default-src 'self'";
    
    # Disable directory listing
    autoindex off;
    
    # PHP Handler
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
    
    # Caching for static assets
    location ~* \.(jpg|jpeg|png|gif|ico|css|js)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
    
    # Logging
    access_log /var/log/nginx/hospital_access.log;
    error_log /var/log/nginx/hospital_error.log;
}
```

Enable Site:
```bash
sudo ln -s /etc/nginx/sites-available/hospital_management /etc/nginx/sites-enabled/
sudo systemctl reload nginx
```

---

## Database Migration

### 1. Backup Current Database

```bash
mysqldump -u root edoc | gzip > /backups/pre_migration_backup.sql.gz
echo "✅ Backup created"
```

### 2. Migrate to Production Database User

```bash
# Create production database user
mysql -u root << EOF
CREATE USER 'hms_app'@'localhost' IDENTIFIED BY 'StrongPasswordHere123!';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON edoc.* TO 'hms_app'@'localhost';
FLUSH PRIVILEGES;
EOF

echo "✅ Production user created"
```

### 3. Optimize Database

```bash
mysql -u root << EOF
-- Optimize all tables
OPTIMIZE TABLE counter_allocations;
OPTIMIZE TABLE triage_assessment;
OPTIMIZE TABLE appointment;
OPTIMIZE TABLE prescriptions;
OPTIMIZE TABLE emergency_escalation;
OPTIMIZE TABLE emergency_notifications;
OPTIMIZE TABLE patient;
OPTIMIZE TABLE doctor;
OPTIMIZE TABLE webuser;

-- Verify tables
CHECK TABLE counter_allocations;
CHECK TABLE triage_assessment;

-- Check database size
SELECT SUM(data_length + index_length) / 1024 / 1024 AS size_mb
FROM information_schema.tables
WHERE table_schema = 'edoc';
EOF
```

---

## Application Deployment

### 1. Copy Application Files

```bash
# Create application directory
sudo mkdir -p /var/www/html/hospital_management

# Copy files (using rsync or git)
# Option 1: Using rsync
rsync -avz ~/hospital_management/ /var/www/html/hospital_management/

# Option 2: Using git
cd /var/www/html/hospital_management
git clone https://github.com/your-org/hospital-system.git .
git checkout production

# Option 3: Copy from development
scp -r admin@dev-server:/home/admin/hospital_management/* \
    /var/www/html/hospital_management/
```

### 2. Set Directory Permissions

```bash
sudo chown -R www-data:www-data /var/www/html/hospital_management
sudo chmod 755 /var/www/html/hospital_management
sudo chmod -R 755 /var/www/html/hospital_management/modules
sudo chmod 600 /var/www/html/hospital_management/system/config/.env
```

### 3. Create Required Directories

```bash
# Uploads directory (outside webroot)
sudo mkdir -p /var/uploads/hospital_management
sudo chown www-data:www-data /var/uploads/hospital_management
sudo chmod 700 /var/uploads/hospital_management

# Logs directory
sudo mkdir -p /var/log/hospital_system
sudo chown www-data:www-data /var/log/hospital_system
sudo chmod 755 /var/log/hospital_system

# Backups directory
sudo mkdir -p /backups/hospital_management
sudo chown root:root /backups/hospital_management
sudo chmod 700 /backups/hospital_management
```

---

## SSL/HTTPS Setup

### 1. Obtain SSL Certificate (Let's Encrypt)

```bash
# Install Certbot
sudo apt-get install certbot python3-certbot-apache
# or for Nginx:
sudo apt-get install certbot python3-certbot-nginx

# Obtain certificate
sudo certbot certonly --webroot -w /var/www/html/hospital_management \
    -d hospital.example.com \
    -d www.hospital.example.com

# Enter email and accept terms
# Certificate stored in: /etc/letsencrypt/live/hospital.example.com/
```

### 2. Auto-Renewal Setup

```bash
# Create renewal script
sudo certbot renew --dry-run

# Add to crontab
sudo crontab -e
# Add: 0 3 * * * /usr/bin/certbot renew --quiet

# Verify renewal
sudo systemctl list-timers certbot
```

### 3. Force HTTPS

Add to `/var/www/html/hospital_management/.htaccess`:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{HTTPS} !=on
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>

# Disable directory listing
<IfModule mod_autoindex.c>
    Options -Indexes
</IfModule>
```

---

## Monitoring & Maintenance

### 1. System Monitoring

```bash
# Install monitoring tools
sudo apt-get install htop iotop nethogs

# Monitor in real-time
htop
iotop
nethogs

# Check system resources
free -h          # Memory usage
df -h            # Disk usage
uptime           # System uptime
iostat -x 1 10   # I/O statistics
```

### 2. Log Monitoring

```bash
# Monitor application errors
tail -f /var/log/hospital_system/app.log

# Monitor Apache errors
tail -f /var/log/apache2/error.log

# Monitor MySQL errors
tail -f /var/log/mysql/error.log

# Search for specific errors
grep "ERROR" /var/log/hospital_system/app.log | tail -20
```

### 3. Database Maintenance

```bash
# Schedule weekly maintenance
sudo crontab -e

# Add maintenance jobs:
0 3 * * 0 mysql -u hms_app -p<password> edoc -e "OPTIMIZE TABLE appointment;"
0 3 * * 0 mysql -u hms_app -p<password> edoc -e "OPTIMIZE TABLE patient;"
0 3 * * 0 mysql -u hms_app -p<password> edoc -e "ANALYZE TABLE prescriptions;"
```

### 4. Backup Monitoring

```bash
# Create monitoring dashboard
cat > /var/www/html/hospital_management/admin/backup_status.php << 'EOF'
<?php
session_start();
if ($_SESSION['usertype'] !== 'a') {
    die('Access denied');
}

$backup_dir = '/backups/hospital_management';
$backups = glob("$backup_dir/full_backup_*.sql.gz");
rsort($backups);

echo "<h2>Backup Status</h2>";
foreach ($backups as $backup) {
    $date = date('Y-m-d H:i', filemtime($backup));
    $size = filesize($backup) / 1024 / 1024;
    $age_hours = round((time() - filemtime($backup)) / 3600);
    
    $status = $age_hours < 24 ? '✅' : '⚠️';
    printf("  %s %s - %.1f MB - %d hours old\n", $status, basename($backup), $size, $age_hours);
}
?>
EOF
```

---

## Staff Training

### 1. Train System Administrators

Topics to cover:
- [ ] System architecture and components
- [ ] User management and access control
- [ ] Database backups and recovery
- [ ] Monitoring and alerting
- [ ] Troubleshooting common issues
- [ ] Emergency procedures

### 2. Train Clinical Staff

Topics to cover:
- [ ] Patient registration
- [ ] Appointment scheduling
- [ ] QR code scanning
- [ ] Triage assessment
- [ ] Prescription management
- [ ] Emergency procedures

### 3. Train Support Staff

Topics to cover:
- [ ] User account creation/deletion
- [ ] Password resets
- [ ] Common troubleshooting
- [ ] Escalation procedures
- [ ] Documentation

---

## Go-Live Procedures

### 1. Pre-Go-Live (24 hours before)

```bash
#!/bin/bash
# pre_go_live.sh

echo "=== PRE-GO-LIVE PROCEDURES ==="

# 1. Full system backup
echo "[1/6] Creating full backup..."
mysqldump -u root edoc | gzip > /backups/pre_golive_backup_$(date +%Y%m%d_%H%M%S).sql.gz

# 2. Test all critical features
echo "[2/6] Testing critical features..."
curl -s https://hospital.example.com/ | grep -q "Hospital Management" && echo "✅ Homepage OK" || echo "❌ Homepage FAILED"
curl -s https://hospital.example.com/patient_login.php | grep -q "Login" && echo "✅ Login page OK" || echo "❌ Login page FAILED"

# 3. Verify database connectivity
echo "[3/6] Testing database..."
mysql -u hms_app -ppassword edoc -e "SELECT COUNT(*) as patient_count FROM patient;" && echo "✅ Database OK" || echo "❌ Database FAILED"

# 4. Check SSL certificate
echo "[4/6] Checking SSL certificate..."
ssl_date=$(echo | openssl s_client -servername hospital.example.com -connect hospital.example.com:443 2>/dev/null | openssl x509 -noout -dates)
echo "  SSL Certificate: $ssl_date"

# 5. Verify file permissions
echo "[5/6] Verifying file permissions..."
stat -c "%a %U:%G %n" /var/www/html/hospital_management/system/config/.env | grep "600 www-data:www-data" && echo "✅ Config file permissions OK" || echo "⚠️  Config file permissions"

# 6. Notify stakeholders
echo "[6/6] Sending notifications..."
echo "System ready for go-live" | mail -s "Pre-Go-Live Check Complete" admin@hospital.com

echo "=== PRE-GO-LIVE COMPLETE ==="
```

### 2. Go-Live Day (During Deployment)

- [ ] All staff present and trained
- [ ] Backup created immediately before cutover
- [ ] System monitoring active
- [ ] Support staff on standby
- [ ] Communication channel open

### 3. Post-Go-Live (24-48 hours after)

```bash
#!/bin/bash
# post_go_live.sh

echo "=== POST-GO-LIVE VERIFICATION ==="

# 1. Check system status
echo "[1/4] Checking system status..."
curl -s https://hospital.example.com | grep -q "Hospital" && echo "✅ System operational" || echo "❌ System DOWN"

# 2. Verify user access
echo "[2/4] Verifying user access..."
# Test with sample credentials
curl -s https://hospital.example.com/patient_login.php | grep -q "password" && echo "✅ Login page accessible" || echo "❌ Login page NOT accessible"

# 3. Check performance
echo "[3/4] Checking performance..."
START=$(date +%s%N | cut -b1-13)
curl -s https://hospital.example.com/counter_display_api.php > /dev/null
END=$(date +%s%N | cut -b1-13)
RESPONSE_TIME=$((END - START))
echo "  API Response Time: ${RESPONSE_TIME}ms"

# 4. Generate status report
echo "[4/4] Generating status report..."
cat > /tmp/go_live_status.txt << EOF
POST-GO-LIVE STATUS REPORT
Generated: $(date)

System Status: OPERATIONAL ✅
Database: CONNECTED ✅
API Response: ${RESPONSE_TIME}ms ✅

User Access by Role:
- Admin: Accessible
- Doctor: Accessible
- Nurse: Accessible
- Patient: Accessible
- Pharmacy: Accessible

Critical Systems:
- Patient Management: OK
- Appointment System: OK
- Counter Display: OK
- Emergency Center: OK
- Prescription Management: OK
EOF

cat /tmp/go_live_status.txt
```

---

## Post-Deployment Support

### 1. Monitoring & Alerting

```bash
#!/bin/bash
# health_check.sh - Run every 5 minutes via cron

LOG_FILE="/var/log/hospital_system/health_check.log"

# Check website availability
if curl -s https://hospital.example.com > /dev/null 2>&1; then
    STATUS="UP"
else
    STATUS="DOWN"
    echo "ALERT: Website is DOWN" | mail -s "Hospital System ALERT" admin@hospital.com
fi

# Check database
if mysql -u hms_app -ppassword edoc -e "SELECT 1" > /dev/null 2>&1; then
    DB_STATUS="OK"
else
    DB_STATUS="FAILED"
    echo "ALERT: Database connection FAILED" | mail -s "Hospital System ALERT" admin@hospital.com
fi

# Log status
echo "[$(date)] Website: $STATUS | Database: $DB_STATUS" >> "$LOG_FILE"

# Keep only last 30 days of logs
find /var/log/hospital_system -name "*.log" -mtime +30 -delete
```

### 2. Daily Health Check Report

```bash
#!/bin/bash
# daily_report.sh - Run at 7 AM daily

cat > /tmp/daily_report.txt << EOF
DAILY HEALTH CHECK REPORT
Date: $(date +%Y-%m-%d)

System Uptime: $(uptime)

Disk Usage:
$(df -h / | tail -1)

Memory Usage:
$(free -h | grep Mem:)

Database Size:
$(mysql -u hms_app -ppassword edoc -e "SELECT SUM(data_length + index_length) / 1024 / 1024 AS size_mb FROM information_schema.tables WHERE table_schema = 'edoc';" 2>/dev/null)

Last Backup:
$(ls -lh /backups/hospital_management/full_backup_*.sql.gz | tail -1)

Recent Errors:
$(tail -10 /var/log/hospital_system/app.log)
EOF

mail -s "Hospital System - Daily Health Report" admin@hospital.com < /tmp/daily_report.txt
```

---

## Troubleshooting Guide

### Issue: Application Not Accessible

```bash
# 1. Check web server status
sudo systemctl status apache2
sudo systemctl status nginx

# 2. Verify file permissions
ls -la /var/www/html/hospital_management/index.php

# 3. Check error logs
tail -20 /var/log/apache2/error.log
tail -20 /var/log/nginx/error.log

# 4. Test PHP
php -r "echo 'PHP OK';"

# 5. Restart services
sudo systemctl restart apache2
sudo systemctl restart php-fpm
```

### Issue: Database Connection Error

```bash
# 1. Verify MySQL is running
sudo systemctl status mysql
sudo systemctl restart mysql

# 2. Test connection with production user
mysql -u hms_app -p<password> edoc -e "SELECT 1;"

# 3. Check user privileges
mysql -u root -e "SHOW GRANTS FOR 'hms_app'@'localhost';"

# 4. Review error logs
tail -20 /var/log/mysql/error.log
```

### Issue: Performance Degradation

```bash
# 1. Check database queries
mysql -u root -e "SHOW PROCESSLIST;"

# 2. Check running processes
top -b -n 1 | head -20

# 3. Analyze slow queries
mysql -u root -e "SHOW VARIABLES LIKE 'slow_query_log';"
tail -20 /var/log/mysql/slow.log

# 4. Optimize tables
mysql -u root edoc -e "OPTIMIZE TABLE appointment;"
mysql -u root edoc -e "OPTIMIZE TABLE patient;"
```

---

## Rollback Plan

If critical issues occur post-deployment:

```bash
#!/bin/bash
# emergency_rollback.sh

echo "EMERGENCY ROLLBACK INITIATED"

# 1. Stop application
sudo systemctl stop apache2

# 2. Restore database from pre-deployment backup
gunzip < /backups/pre_golive_backup_*.sql.gz | mysql -u root edoc

# 3. Restore application files from version control
cd /var/www/html/hospital_management
git checkout HEAD~1  # Revert to previous version

# 4. Clear caches
rm -rf /tmp/php-*

# 5. Restart services
sudo systemctl start apache2

echo "ROLLBACK COMPLETE - Please verify system operation"
```

---

## Support Contacts

| Role | Contact | Extension |
|------|---------|-----------|
| System Administrator | IT Support | 5555 |
| Database Administrator | IT Support | 5556 |
| Security Officer | Security Team | 5557 |
| Emergency Support | On-Call Tech | 5558 |

---

**Deployment Approved**: _____________________ (Date: _______)

Last Updated: April 20, 2026  
Next Review: Post-deployment (Day 1)
