# Phase 4: Database Backup & Recovery Procedures

**Date**: April 20, 2026  
**System**: Hospital Management System (HMS)  
**Database**: edoc (MySQL/MySQLi)

---

## Overview

Backup and recovery procedures are critical for system reliability. This document provides step-by-step instructions for creating, verifying, and restoring database backups.

**Key Metrics**:
- Current database size: 50-100MB
- Backup frequency: Daily (full) + Hourly (incremental)
- Backup duration: 2-5 minutes (full)
- Restore duration: 5-10 minutes
- Retention policy: 7 full backups + 30 days incremental

---

## 1. Full Database Backup

### 1.1 Manual Full Backup

#### Command:
```bash
# Basic backup (uncompressed)
mysqldump -u root edoc > backup_edoc_$(date +%Y%m%d_%H%M%S).sql

# Compressed backup (RECOMMENDED - saves ~80% space)
mysqldump -u root edoc | gzip > backup_edoc_$(date +%Y%m%d_%H%M%S).sql.gz

# With verbose output
mysqldump -u root -v edoc | gzip > backup_edoc_$(date +%Y%m%d_%H%M%S).sql.gz

# Exclude specific tables (if needed)
mysqldump -u root edoc --ignore-table=edoc.log_table | gzip > backup_edoc_$(date +%Y%m%d_%H%M%S).sql.gz
```

#### Expected Output:
```
-- MySQL dump 10.13  Distrib 5.7.x, for Linux...
-- Host: localhost    Database: edoc
-- Server version	5.7.x

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
...
```

#### File Size:
- Uncompressed: 50-100MB
- Compressed (.gz): 10-20MB
- Compression ratio: 80-85%

#### Time Required:
- Execution: 2-5 minutes
- Verification: 1-2 minutes
- **Total: 5-7 minutes**

---

### 1.2 Automated Daily Backup Script

#### Script: `/usr/local/bin/backup_hospital_daily.sh`

```bash
#!/bin/bash
#
# Hospital Management System - Daily Backup Script
# Schedule: 2:00 AM via crontab
# Retention: 7 full backups
#

# Configuration
BACKUP_BASE_DIR="/backups/hospital_management"
DB_NAME="edoc"
DB_USER="root"
DB_PASS=""  # Empty if no password
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
BACKUP_FILE="$BACKUP_BASE_DIR/full_backup_$TIMESTAMP.sql.gz"
LOG_FILE="/var/log/hospital_backup.log"

# Create backup directory if doesn't exist
mkdir -p "$BACKUP_BASE_DIR"

# Log function
log_message() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" >> "$LOG_FILE"
}

# Start backup
log_message "=== STARTING FULL DATABASE BACKUP ==="
log_message "Backup file: $BACKUP_FILE"

# Perform backup
if [ -z "$DB_PASS" ]; then
    mysqldump -u "$DB_USER" "$DB_NAME" 2>> "$LOG_FILE" | gzip > "$BACKUP_FILE"
else
    mysqldump -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" 2>> "$LOG_FILE" | gzip > "$BACKUP_FILE"
fi

# Check if backup was successful
if [ $? -eq 0 ]; then
    BACKUP_SIZE=$(du -h "$BACKUP_FILE" | cut -f1)
    log_message "✅ Backup completed successfully"
    log_message "   Size: $BACKUP_SIZE"
    
    # Verify backup integrity
    if gzip -t "$BACKUP_FILE" 2>> "$LOG_FILE"; then
        log_message "✅ Backup integrity verified"
    else
        log_message "⚠️  Backup integrity check FAILED"
    fi
    
    # Cleanup old backups (keep 7 full backups)
    log_message "Cleaning up old backups..."
    find "$BACKUP_BASE_DIR" -name "full_backup_*.sql.gz" -type f -mtime +7 -exec rm {} \;
    log_message "Old backups removed"
    
else
    log_message "❌ Backup FAILED"
    # Send alert email (optional)
    echo "Hospital Management System backup failed!" | \
        mail -s "BACKUP FAILED" admin@hospital.com
fi

log_message "=== BACKUP PROCESS COMPLETED ==="
echo "" >> "$LOG_FILE"
```

#### Installation:
```bash
# 1. Create backup directory
sudo mkdir -p /backups/hospital_management
sudo chmod 700 /backups/hospital_management

# 2. Copy script
sudo cp backup_hospital_daily.sh /usr/local/bin/
sudo chmod +x /usr/local/bin/backup_hospital_daily.sh

# 3. Add to crontab (run at 2:00 AM daily)
sudo crontab -e
# Add this line:
0 2 * * * /usr/local/bin/backup_hospital_daily.sh

# 4. Verify cron job
sudo crontab -l | grep backup_hospital
```

#### Verification:
```bash
# Check backup was created
ls -lh /backups/hospital_management/

# View backup log
tail -f /var/log/hospital_backup.log

# Check backup file integrity
gzip -t /backups/hospital_management/full_backup_*.sql.gz
```

---

## 2. Hourly Incremental Backup (Optional)

### 2.1 Using Binary Logs

MySQL binary logs enable incremental backups. If you want point-in-time recovery:

#### Enable Binary Logging:

Edit `/etc/mysql/my.cnf`:
```ini
[mysqld]
log_bin=/var/log/mysql/mysql-bin
binlog_format=mixed
server-id=1
```

Restart MySQL:
```bash
sudo systemctl restart mysql
sudo systemctl restart mysqld
```

#### Verify Binary Logs:
```bash
mysql -u root -e "SHOW MASTER STATUS;"

# Output example:
# | File             | Position | Binlog_Do_DB | Binlog_Ignore_DB |
# | mysql-bin.000001 |      154 |              |                  |
```

#### Create Incremental Backup Script:

```bash
#!/bin/bash
# incremental_backup.sh - Hourly incremental backups

BACKUP_DIR="/backups/hospital_management/incremental"
mkdir -p "$BACKUP_DIR"

# Flush logs and get current binlog filename
BINLOG=$(mysql -u root -e "SHOW MASTER STATUS\G" | grep File | awk '{print $2}')

# Copy current binlog (this triggers rotation)
mysql -u root -e "FLUSH LOGS;"

# Copy previous binlog file
if [ -n "$BINLOG" ]; then
    cp /var/log/mysql/$BINLOG "$BACKUP_DIR/$BINLOG.$(date +%s)"
fi

echo "Incremental backup completed: $BINLOG"
```

---

## 3. Full Database Restore

### 3.1 Restore from Full Backup

#### Command:
```bash
# Restore from compressed backup
gunzip < backup_edoc_20260420_140000.sql.gz | mysql -u root edoc

# Restore from uncompressed backup
mysql -u root edoc < backup_edoc_20260420_140000.sql
```

#### With Progress Monitoring:
```bash
# Show progress during restore
pv -cN source < backup_edoc_20260420_140000.sql.gz | gunzip | mysql -u root edoc

# Or use pips
gunzip < backup_edoc_20260420_140000.sql.gz | pv -cN gunzip | mysql -u root edoc
```

#### Example Restore Procedure:

```bash
#!/bin/bash
# restore_full_backup.sh

BACKUP_FILE="$1"  # Pass backup filename as argument
DB_NAME="edoc"

if [ ! -f "$BACKUP_FILE" ]; then
    echo "Backup file not found: $BACKUP_FILE"
    exit 1
fi

echo "Starting database restore from: $BACKUP_FILE"

# Create backup of current database (safety measure)
mysqldump -u root "$DB_NAME" | gzip > /backups/pre_restore_backup.sql.gz
echo "✅ Safety backup created"

# Restore from backup
if file "$BACKUP_FILE" | grep -q gzip; then
    gunzip < "$BACKUP_FILE" | mysql -u root "$DB_NAME"
else
    mysql -u root "$DB_NAME" < "$BACKUP_FILE"
fi

# Verify restoration
if [ $? -eq 0 ]; then
    echo "✅ Restore completed successfully"
    
    # Verify table count
    TABLE_COUNT=$(mysql -u root -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DB_NAME';" | tail -1)
    echo "   Tables restored: $TABLE_COUNT"
    
    # Verify sample data
    PATIENT_COUNT=$(mysql -u root -e "SELECT COUNT(*) FROM patient;" | tail -1)
    echo "   Patients in database: $PATIENT_COUNT"
    
else
    echo "❌ Restore FAILED - restoring from safety backup"
    gunzip < /backups/pre_restore_backup.sql.gz | mysql -u root "$DB_NAME"
fi
```

#### Usage:
```bash
# Make executable
chmod +x restore_full_backup.sh

# Restore from backup
./restore_full_backup.sh /backups/hospital_management/full_backup_20260420_020000.sql.gz

# Expected output:
# ✅ Safety backup created
# ✅ Restore completed successfully
#    Tables restored: 73
#    Patients in database: 1250
```

---

### 3.2 Restore to Point-in-Time

If you have binary logs enabled and need point-in-time recovery:

```bash
#!/bin/bash
# restore_point_in_time.sh

BACKUP_FILE="$1"
STOP_TIME="$2"  # Format: '2026-04-20 14:30:00'

echo "Restoring to point-in-time: $STOP_TIME"

# 1. Restore from full backup
gunzip < "$BACKUP_FILE" | mysql -u root edoc

# 2. Restore binary logs up to the specified time
for binlog in /var/log/mysql/mysql-bin.*; do
    if [ -f "$binlog" ]; then
        mysqlbinlog --stop-datetime="$STOP_TIME" "$binlog" | mysql -u root edoc
    fi
done

echo "✅ Point-in-time restore completed"
```

---

## 4. Backup Verification & Testing

### 4.1 Quick Verification

```bash
#!/bin/bash
# verify_backup.sh

BACKUP_FILE="$1"

echo "Verifying backup: $BACKUP_FILE"

# Check file exists
if [ ! -f "$BACKUP_FILE" ]; then
    echo "❌ Backup file not found"
    exit 1
fi

echo "✅ File exists"

# Check file size
SIZE=$(du -h "$BACKUP_FILE" | cut -f1)
echo "   Size: $SIZE"

# Verify compression (if .gz)
if [[ "$BACKUP_FILE" == *.gz ]]; then
    if gzip -t "$BACKUP_FILE"; then
        echo "✅ Compression integrity OK"
    else
        echo "❌ Backup file corrupted"
        exit 1
    fi
fi

# Count tables in backup
if [[ "$BACKUP_FILE" == *.gz ]]; then
    TABLE_COUNT=$(gunzip -c "$BACKUP_FILE" | grep "CREATE TABLE" | wc -l)
else
    TABLE_COUNT=$(grep "CREATE TABLE" "$BACKUP_FILE" | wc -l)
fi

echo "   Tables in backup: $TABLE_COUNT"

if [ "$TABLE_COUNT" -gt 50 ]; then
    echo "✅ Backup looks valid"
else
    echo "⚠️  Warning: Fewer tables than expected"
fi
```

#### Usage:
```bash
chmod +x verify_backup.sh
./verify_backup.sh /backups/hospital_management/full_backup_20260420_020000.sql.gz

# Output:
# Verifying backup: /backups/hospital_management/full_backup_20260420_020000.sql.gz
# ✅ File exists
#    Size: 15M
# ✅ Compression integrity OK
#    Tables in backup: 73
# ✅ Backup looks valid
```

### 4.2 Test Restore (Monthly)

Perform a test restore monthly to verify backups are usable:

```bash
#!/bin/bash
# test_restore_monthly.sh - Run once per month

BACKUP_FILE="/backups/hospital_management/full_backup_$(date -d 'last day of month' +%Y%m%d)_020000.sql.gz"
TEST_DB="edoc_restore_test"

echo "Starting test restore with: $BACKUP_FILE"

# 1. Create test database
mysql -u root -e "DROP DATABASE IF EXISTS $TEST_DB; CREATE DATABASE $TEST_DB;"
echo "✅ Test database created"

# 2. Restore to test database
gunzip < "$BACKUP_FILE" | mysql -u root "$TEST_DB"
echo "✅ Restore completed"

# 3. Verify restoration
TABLE_COUNT=$(mysql -u root -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$TEST_DB';" | tail -1)
echo "   Tables restored: $TABLE_COUNT"

# 4. Run sample queries
PATIENT_COUNT=$(mysql -u root -e "SELECT COUNT(*) FROM $TEST_DB.patient;" | tail -1)
DOCTOR_COUNT=$(mysql -u root -e "SELECT COUNT(*) FROM $TEST_DB.doctor;" | tail -1)
echo "   Patients: $PATIENT_COUNT"
echo "   Doctors: $DOCTOR_COUNT"

# 5. Verify data integrity
QUERY_RESULT=$(mysql -u root -e "SELECT IF(COUNT(*) > 0, 'OK', 'FAIL') FROM $TEST_DB.patient;" | tail -1)

if [ "$QUERY_RESULT" = "OK" ]; then
    echo "✅ Restore test PASSED"
    # Send success notification
    echo "Monthly restore test passed" | mail -s "Backup Verification OK" admin@hospital.com
else
    echo "❌ Restore test FAILED"
    # Send failure alert
    echo "Monthly restore test FAILED" | mail -s "BACKUP TEST FAILED" admin@hospital.com
fi

# 6. Cleanup test database
mysql -u root -e "DROP DATABASE $TEST_DB;"
echo "✅ Cleanup completed"
```

---

## 5. Disaster Recovery Plan

### 5.1 Complete System Recovery (After Data Loss)

```bash
#!/bin/bash
# complete_recovery.sh - Full system restore

echo "DISASTER RECOVERY PROCEDURE"
echo "==========================="

# Step 1: Stop application
echo "[1/5] Stopping application..."
systemctl stop apache2
systemctl stop php-fpm

# Step 2: Restore database from most recent backup
echo "[2/5] Restoring database from latest backup..."
LATEST_BACKUP=$(ls -t /backups/hospital_management/full_backup_*.sql.gz | head -1)
gunzip < "$LATEST_BACKUP" | mysql -u root edoc

# Step 3: Verify critical tables
echo "[3/5] Verifying critical tables..."
TABLES=("patient" "doctor" "appointment" "prescriptions" "counter_allocations")
for table in "${TABLES[@]}"; do
    COUNT=$(mysql -u root edoc -e "SELECT COUNT(*) FROM $table;" 2>&1 | tail -1)
    echo "   $table: $COUNT records"
done

# Step 4: Clear caches and temporary files
echo "[4/5] Clearing caches..."
rm -rf /tmp/php-*
rm -rf /var/cache/hospital_system/*

# Step 5: Restart application
echo "[5/5] Restarting application..."
systemctl start php-fpm
systemctl start apache2

# Verify application is running
sleep 5
if curl -s https://localhost/index.php > /dev/null; then
    echo "✅ RECOVERY COMPLETE - System is operational"
else
    echo "❌ Application verification failed - manual intervention required"
fi
```

---

## 6. Backup Storage & Security

### 6.1 Backup Location Best Practices

```bash
# Primary backup location
/backups/hospital_management/

# Directory structure
/backups/hospital_management/
├── full_backup_20260420_020000.sql.gz
├── full_backup_20260419_020000.sql.gz
├── full_backup_20260418_020000.sql.gz
├── incremental/
│   ├── mysql-bin.000001
│   ├── mysql-bin.000002
│   └── mysql-bin.000003
└── archive/
    └── 2026_Q1_archive.sql.gz
```

### 6.2 Off-Site Backup (RECOMMENDED)

```bash
#!/bin/bash
# sync_backup_to_remote.sh - Sync backups to remote server

BACKUP_DIR="/backups/hospital_management"
REMOTE_USER="backup_user"
REMOTE_HOST="backup.external.com"
REMOTE_PATH="/backups/hospital_management"

echo "Syncing backups to remote location..."

# Sync full backups
rsync -avz --delete "$BACKUP_DIR/full_backup_*.sql.gz" \
    "$REMOTE_USER@$REMOTE_HOST:$REMOTE_PATH/"

# Verify sync
if [ $? -eq 0 ]; then
    echo "✅ Backup sync completed"
else
    echo "❌ Backup sync FAILED"
fi

# Check remote backup storage
echo "Remote storage status:"
ssh "$REMOTE_USER@$REMOTE_HOST" du -sh "$REMOTE_PATH"
```

### 6.3 Backup Encryption

```bash
#!/bin/bash
# encrypt_backup.sh - Encrypt backup for security

BACKUP_FILE="$1"
ENCRYPTED_FILE="$BACKUP_FILE.encrypted"

# Encrypt using GPG
gpg --symmetric --cipher-algo AES256 "$BACKUP_FILE" -o "$ENCRYPTED_FILE"

# Remove unencrypted file
rm "$BACKUP_FILE"

echo "✅ Backup encrypted: $ENCRYPTED_FILE"

# To decrypt later:
# gpg "$ENCRYPTED_FILE"
```

---

## 7. Backup Monitoring & Alerts

### 7.1 Backup Status Dashboard

```php
<?php
// backup_status.php - View backup status

$backup_dir = '/backups/hospital_management';
$required_backup_age = 86400 * 2;  // 2 days

// Get latest backup
$backups = glob("$backup_dir/full_backup_*.sql.gz");
rsort($backups);
$latest = $backups[0] ?? null;

if ($latest) {
    $time_ago = time() - filemtime($latest);
    $size = filesize($latest) / 1024 / 1024;
    $status = ($time_ago < $required_backup_age) ? '✅ OK' : '⚠️ OVERDUE';
    
    echo "Latest Backup: " . basename($latest) . "\n";
    echo "Size: " . number_format($size, 1) . " MB\n";
    echo "Age: " . round($time_ago / 3600) . " hours\n";
    echo "Status: $status\n";
} else {
    echo "❌ No backups found\n";
}

// List all backups
echo "\nAll Backups:\n";
foreach ($backups as $backup) {
    $date = date('Y-m-d H:i', filemtime($backup));
    $size = filesize($backup) / 1024 / 1024;
    printf("  %s - %.1f MB - %s\n", basename($backup), $size, $date);
}
?>
```

---

## 8. Recovery Time Objectives (RTO/RPO)

| Scenario | Recovery Time | Data Loss |
|----------|---|---|
| Full system failure | 10 minutes | Last 24 hours |
| Database corruption | 5 minutes | Last 1 hour |
| Single table loss | 2 minutes | Last 1 hour |
| Point-in-time recovery | 15 minutes | 0 minutes (if binlogs enabled) |

---

## 9. Backup Schedule

```
Daily Schedule:
  02:00 AM - Full backup (database dumps)
  Every hour - Incremental backup (binary logs)

Weekly:
  Sunday - Extra full backup (kept for 1 month)

Monthly:
  First Sunday - Test restore procedure
  15th - Archive old backups to storage

Retention Policy:
  - 7 full daily backups (1 week)
  - 4 weekly backups (1 month)
  - 12 monthly backups (1 year)
```

---

## 10. Troubleshooting Common Issues

### Issue: Backup Process Hangs

```bash
# Check for table locks
mysql -u root -e "SHOW OPEN TABLES WHERE In_use > 0;"

# Kill long-running queries
mysql -u root -e "SHOW PROCESSLIST;" | grep Query
# mysql -u root -e "KILL <process_id>;"
```

### Issue: Restore Fails with "Access Denied"

```bash
# Check MySQL user privileges
mysql -u root -e "SHOW GRANTS FOR 'root'@'localhost';"

# Grant necessary privileges
mysql -u root -e "GRANT ALL PRIVILEGES ON edoc.* TO 'root'@'localhost';"
```

### Issue: Backup File Corrupted

```bash
# Verify backup integrity
gzip -t /path/to/backup.sql.gz

# If corrupted, use alternative backup
ls -lt /backups/hospital_management/ | head -n 5  # Find previous backups
```

---

## Summary

**Backup Strategy**: Daily full backups + optional hourly incremental

**Recovery Capability**: Complete system restore in <10 minutes

**Data Protection**: 7 full backups maintained at all times

**Testing**: Monthly test restores to verify backup validity

**Documentation**: Complete procedures for staff implementation

---

**For Emergency Support**: Contact IT at emergency@hospital.com or ext. 5555

Last Updated: April 20, 2026  
Next Review: Monthly
