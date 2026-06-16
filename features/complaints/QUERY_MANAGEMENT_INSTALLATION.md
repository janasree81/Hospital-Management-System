# Query Management System - Installation & Deployment Guide

## Quick Start (5 Minutes)

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- Admin access to HMS
- ActiveConnection to hospital_db

### Step 1: Backup Database (1 min)
```bash
mysqldump -u root -p hospital_db > backup_$(date +%Y%m%d).sql
```

### Step 2: Run Database Migration (1 min)
```bash
mysql -u root -p hospital_db < complaints/database/complaint_schema.sql
```

Or execute via phpMyAdmin:
1. Go to phpMyAdmin
2. Select `hospital_db`
3. Click "Import"
4. Upload `complaint_schema.sql`
5. Click "Go"

### Step 3: Deploy Files (1 min)
Copy these files to your `complaints/` directory:
```
✓ query_management_api.php (NEW)
✓ query_management_ui.php (NEW)
✓ test_query_management.php (NEW)
✓ QUERY_MANAGEMENT_README.md (NEW)

✓ admin_complaints_dashboard.php (UPDATED - check merge)
```

### Step 4: Verify Installation (1 min)
1. Log in as admin
2. Go to Complaints Dashboard
3. Click "🔍 Query Manager"
4. If page loads → Installation successful!

### Step 5: Run Tests (1 min)
```bash
php complaints/test_query_management.php
```

Expected: ✓ All tests passed successfully!

---

## Detailed Installation

### Database Changes

#### Option A: Automatic (Recommended)
```bash
cd /path/to/Hospital\ Managment\ System
mysql -u root -p hospital_db < database/complaint_schema.sql
```

#### Option B: Manual SQLExecution
```sql
-- Run within MySQL CLI or phpMyAdmin
USE hospital_db;
SOURCE database/complaint_schema.sql;
```

#### Option C: Step-by-Step
1. Create each table individually from the SQL file
2. Insert default template data
3. Verify each table with `SHOW TABLES;`

### File Deployment

#### Option 1: Via FTP/SFTP
1. Connect to server
2. Navigate to `/hospital_management/complaints/`
3. Upload files:
   - `query_management_api.php`
   - `query_management_ui.php`
   - `test_query_management.php`
   - `QUERY_MANAGEMENT_README.md`
4. Update `admin_complaints_dashboard.php`:
   - Add navigation link to query manager

#### Option 2: Via Terminal
```bash
cd /path/to/Hospital\ Managment\ System/complaints

# Copy new files
cp query_management_api.php .
cp query_management_ui.php .
cp test_query_management.php .
cp QUERY_MANAGEMENT_README.md .

# Update permissions (if needed)
chmod 644 query_management_api.php
chmod 644 query_management_ui.php
chmod 644 test_query_management.php
```

#### Option 3: Git Deployment (if using version control)
```bash
git add complaints/query_management_api.php
git add complaints/query_management_ui.php
git add complaints/test_query_management.php
git commit -m "Add Query Management System"
git push
```

---

## Verification Checklist

### Pre-Deployment
- [ ] Database backup created and tested
- [ ] All 6 new tables verified in database
- [ ] Default templates inserted (7 templates visible)
- [ ] File permissions set correctly (644 for PHP files)
- [ ] No conflicting file names

### Post-Deployment
- [ ] Admin can access Query Manager link
- [ ] Query Builder form displays correctly
- [ ] Templates tab shows all 7 templates
- [ ] Can create and save a test query
- [ ] Can execute a test query
- [ ] Results display properly
- [ ] Execution history shows queries run
- [ ] Favorite toggle works
- [ ] Delete query works

### Database Verification
```sql
-- Check tables exist
SHOW TABLES LIKE 'query%';
SHOW TABLES LIKE 'collection%';

-- Output should show:
-- query_templates
-- complaint_queries
-- query_execution_history
-- query_suggestions
-- query_collections
-- collection_queries

-- Check default templates
SELECT COUNT(*) FROM query_templates;
-- Should show 7 rows

-- Check table structure
DESCRIBE complaint_queries;
DESCRIBE query_templates;
```

### Test Execution
```bash
# Run test suite
php test_query_management.php

# Expected Results:
# ✓ Passed: 12/12
# ✗ Failed: 0/12
# Success Rate: 100%
```

---

## Configuration

### Optional Settings

#### 1. Query Execution Timeout
Edit `query_management_api.php`:
```php
// Current: No timeout
// Edit execute_query case to add:
set_time_limit(30); // 30 seconds
```

#### 2. Default Result Limit
Edit `query_management_api.php`:
```php
// Current: $limit = 20;
// Change to your preferred limit
$limit = 50; // Show 50 results per page
```

#### 3. History Retention
Add scheduled task (cron job):
```bash
# Delete history older than 30 days
0 0 * * * mysql -u root -p hospital_db -e "DELETE FROM query_execution_history WHERE executed_at < DATE_SUB(NOW(), INTERVAL 30 DAY);"
```

---

## Troubleshooting Installation

### Issue: "Table doesn't exist" error
**Cause**: Schema not imported
**Solution**:
```bash
# Verify tables exist
mysql -u root -p hospital_db -e "SHOW TABLES LIKE 'query%';"

# If empty, reimport schema
mysql -u root -p hospital_db < database/complaint_schema.sql
```

### Issue: 404 Error - Files not found
**Cause**: Files not in correct location
**Solution**:
```bash
# Verify file locations
ls -la /var/www/html/Hospital\ Managment\ System/complaints/query_management*

# Should show:
# query_management_api.php
# query_management_ui.php
```

### Issue: Permission Denied errors
**Cause**: Incorrect file permissions
**Solution**:
```bash
# Set correct permissions
chmod 644 query_management_api.php
chmod 644 query_management_ui.php
chmod 755 admin_complaints_dashboard.php
```

### Issue: Database connection fails
**Cause**: Wrong credentials or database down
**Solution**:
```bash
# Test connection
mysql -u root -p -e "SELECT VERSION();"

# If fails, check:
# 1. MySQL service running
# 2. Credentials correct
# 3. Database exists
```

### Issue: Templates not showing
**Cause**: Templates not inserted
**Solution**:
```sql
-- Check template data
SELECT * FROM query_templates;

-- If empty, reinsert
INSERT INTO query_templates (template_name, template_description, template_category, query_config, icon, color_tag, is_active) VALUES
('Critical Issues', 'Show all critical priority complaints unresolved', 'priority', '{"priority":"critical","status":["new","in_progress","escalated"]}', '🔴', 'red', TRUE),
('Unresolved High Priority', 'High priority complaints still pending', 'priority', '{"priority":"high","status":["new","in_progress"]}', '🟠', 'orange', TRUE);
-- ... (add all 7 templates)
```

---

## Performance Tuning

### Database Indexing
```sql
-- Verify indexes exist
SHOW INDEX FROM complaint_queries;
SHOW INDEX FROM query_execution_history;

-- Add missing indexes if needed
ALTER TABLE complaint_queries ADD INDEX idx_admin (created_by);
ALTER TABLE complaint_queries ADD INDEX idx_favorite (is_favorite);
ALTER TABLE query_execution_history ADD INDEX idx_admin (admin_id);
ALTER TABLE query_execution_history ADD INDEX idx_time (executed_at);
```

### Query Optimization
```sql
-- Analyze table performance
ANALYZE TABLE complaint_queries;
ANALYZE TABLE query_execution_history;
ANALYZE TABLE query_templates;

-- Check table size
SELECT
    table_name,
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS size_mb
FROM information_schema.tables
WHERE table_schema = 'hospital_db'
AND table_name LIKE 'query%' OR table_name LIKE 'collection%';
```

### Caching Recommendations
```php
// Add Redis/Memcached for:
// 1. Template data (hourly refresh)
// 2. Popular saved queries (daily refresh)
// 3. Recent execution history (hourly)

// Example cache key pattern:
// query:{admin_id}:saved_queries
// query:templates:all
// query:execution:{query_id}:recent
```

---

## Rollback Procedure

If issues arise, rollback to previous state:

### Step 1: Restore Database Backup
```bash
mysql -u root -p hospital_db < backup_YYYYMMDD.sql
```

### Step 2: Remove New Files
```bash
rm complaints/query_management_api.php
rm complaints/query_management_ui.php
rm complaints/test_query_management.php
rm complaints/QUERY_MANAGEMENT_README.md
rm complaints/QUERY_MANAGEMENT_INSTALLATION.md
```

### Step 3: Restore Original Dashboard
```bash
# If you have a backup of admin_complaints_dashboard.php
cp admin_complaints_dashboard.php.backup admin_complaints_dashboard.php

# Or manually remove the query manager link
```

### Step 4: Verify Rollback
1. Test complaint dashboard
2. Verify no errors in logs
3. Confirm functionality restored

---

## Post-Deployment

### Monitoring
1. **Error Logs**: Monitor `/var/log/apache2/error.log`
2. **Database**: Check slow query log
3. **Usage**: Monitor query_execution_history for performance

### Maintenance Schedule
- **Daily**: Monitor error logs
- **Weekly**: Check database size growth
- **Monthly**: Archive old execution history
- **Quarterly**: Review and optimize slow queries

### User Training
1. Provide access to QUERY_MANAGEMENT_README.md
2. Demo basic query builder
3. Show how to use templates
4. Explain favorites feature

### Feedback
- Gather admin feedback on usability
- Track which templates are most used
- Identify performance bottlenecks
- Collect feature requests

---

## Support Resources

### Documentation Files
- `QUERY_MANAGEMENT_README.md` - Full feature documentation
- `QUERY_MANAGEMENT_INSTALLATION.md` - This file
- Code comments in `query_management_api.php`
- Code comments in `query_management_ui.php`

### Testing
- `test_query_management.php` - Automated test suite

### Debugging
Enable debug mode in `query_management_api.php`:
```php
define('DEBUG_MODE', true);
```

This will output detailed SQL queries and errors.

---

## Deployment Checklist Summary

```
PRE-DEPLOYMENT
□ Create database backup
□ Review all files
□ Test schema changes locally first
□ Notify admins of downtime

DEPLOYMENT
□ Backup production database
□ Run schema migration
□ Upload files via chosen method
□ Update file permissions
□ Merge admin_complaints_dashboard.php changes

POST-DEPLOYMENT
□ Test all functionality
□ Run automated tests
□ Verify database tables
□ Check error logs
□ Confirm admin access
□ Train admins on new feature

MONITORING (First Week)
□ Monitor daily logs
□ Track performance metrics
□ Gather user feedback
□ Note any issues found

COMPLETION
□ Mark deployment as complete
□ Archive backup
□ Update documentation
□ Schedule follow-up review
```

---

## Success Indicators

✓ Query Manager link visible in admin dashboard  
✓ Query builder form loads without errors  
✓ All 7 templates visible  
✓ Can save and execute custom queries  
✓ Execution history populated  
✓ All automated tests pass  
✓ No database errors in logs  
✓ Page load times < 2 seconds  
✓ Admins can create and save queries successfully  

---

**Deployment Date**: ___________  
**Deployed By**: ___________  
**Verified By**: ___________  
**Issues Encountered**: ___________  
**Resolution Time**: ___________  

---

**End of Installation Guide**
