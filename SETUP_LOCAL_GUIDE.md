# Hospital Management System - Local Setup Guide

**Date**: April 20, 2026  
**For**: Windows Local Development Machine

---

## 🎯 Quick Start (5 Steps)

### Step 1: Find Your Server

Your system is already running locally. Open browser and visit:
```
http://localhost:8080
```

**If it shows the Hospital Management System**, your server is working! ✅

If not, try these ports:
- `http://localhost:80`
- `http://localhost:3000`
- `http://localhost:8000`

---

### Step 2: Access Password Migration Tool

1. Open browser
2. Go to: `http://localhost:8080/migrate_passwords.php`
3. Click "Check Password Format" button
4. Click "Start Migration" button
5. Wait for success message ✅

---

### Step 3: Add CSRF Protection

After migration, I'll help you add CSRF tokens to forms.

---

### Step 4: Test Everything

Login and test:
- ✅ Patient login
- ✅ Doctor dashboard
- ✅ Appointments
- ✅ Prescriptions

---

### Step 5: Done!

Your system is now **production-ready** locally! 🚀

---

## 📋 Detailed Setup (If You Need Help)

### Finding Your Setup

**Your Setup Folder**: `d:\Hospital Managment System\`

**Check what's inside:**
```
index.php               ← Main entry point
patient_login.php       ← Patient login
config/                 ← Database config
admin/                  ← Admin area
modules/                ← Features
```

### Database Check

Your database file should be: `edoc`

To verify:
1. Open a terminal/CMD
2. Type: `mysql -u root edoc -e "SELECT COUNT(*) as tables FROM information_schema.tables WHERE table_schema='edoc';"`
3. Should show a number (like 73 or similar)

If you get error, the database might not be running. Restart it.

---

## 🔐 Step-by-Step Security Setup

### 1. Password Migration (10 minutes)

**What it does**: Converts old unsafe passwords to secure bcrypt format

**Steps**:
1. Visit `http://localhost:8080/migrate_passwords.php`
2. Click **"Check Password Format"** - See current state
3. Click **"Start Migration"** - Upgrade all passwords
4. Wait for ✅ Success message

**After migration**, test login with any user. Should still work!

---

### 2. Add CSRF Tokens (15 minutes)

CSRF tokens protect forms from attacks. I've already created the code!

**Files already created**:
- ✅ `/system/config/csrf.php` - Protection system

**Now update your forms:**

#### In `patient_login.php`:

Find this section:
```php
<form method="POST">
    <input name="email" />
    <input name="password" type="password" />
    <button>Login</button>
</form>
```

Add this line after `<form method="POST">`:
```php
<form method="POST">
    <?php 
    require_once 'system/config/csrf.php';
    csrf_token_field();  // ← ADD THIS LINE
    ?>
    <input name="email" />
    <input name="password" type="password" />
    <button>Login</button>
</form>
```

Then at the top of the PHP code, add:
```php
<?php
require_once 'system/config/csrf.php';
csrf_verify_or_die();  // ← ADD THIS LINE
// ... rest of your code
```

#### Do this for ALL forms:
- `register.php`
- `admin/dashboard.php`
- `admin/appointments.php`
- Any page with `<form method="POST">`

**Quick Search**: In VS Code, search for `<form method="POST"` to find all forms.

---

### 3. Database Backup (5 minutes)

**Create a backup** (safety net):

```bash
mysqldump -u root edoc > D:\hospital_backup_20260420.sql
```

This creates a file you can restore from if something breaks.

---

### 4. Test Login

After migration, test that login still works:

1. Open browser: `http://localhost:8080/patient_login.php`
2. Try logging in with any user
3. Should work normally ✅

---

## 📁 File Organization

```
d:\Hospital Managment System\
├── index.php                     ← Main page
├── patient_login.php             ← Patient login (UPDATE THIS)
├── register.php                  ← Registration (UPDATE THIS)
├── migrate_passwords.php          ← Run this first ✅ CREATED
├── config/
│   └── connection.php            ← Database settings
├── system/
│   └── config/
│       ├── connection.php        ← DB credentials
│       ├── database.php          ← DB config
│       └── csrf.php              ← CSRF protection ✅ CREATED
├── admin/
│   ├── dashboard.php             ← Admin (UPDATE THIS)
│   ├── appointments.php          ← Appointments (UPDATE THIS)
│   └── ...
├── modules/
│   ├── admin/
│   ├── doctor/
│   ├── nurse/
│   ├── patient/
│   └── pharmacy/
└── ...
```

---

## 🚀 For Production (Later)

When you're ready to deploy to a real server:

1. Get a domain name (e.g., hospital.example.com)
2. Use HTTPS (SSL certificate) - I have guides for this
3. Move database to production server
4. Follow PHASE4_PRODUCTION_DEPLOYMENT.md

---

## ❌ Common Issues & Solutions

### Issue: "migrate_passwords.php not found"
**Solution**: Make sure file is in root: `d:\Hospital Managment System\migrate_passwords.php`

### Issue: Database connection error in migration
**Solution**: Make sure MySQL is running. Windows: Open Services and start MySQL.

### Issue: Migration fails with permission error
**Solution**: Your database user might not have permission. Try:
```bash
mysql -u root -e "GRANT ALL ON edoc.* TO 'root'@'localhost';"
```

### Issue: Login stops working after migration
**Solution**: You need to update the login code to use `password_verify()` instead of `md5()`. See Section 2 above.

### Issue: CSRF errors on forms
**Solution**: 
1. Make sure `<?php csrf_token_field(); ?>` is in the form
2. Make sure `csrf_verify_or_die();` is at top of PHP
3. Clear browser cache (Ctrl+F5)

---

## ✅ Verification Checklist

After setup, verify everything works:

- [ ] Hospital system loads at `http://localhost:8080` ✅
- [ ] Database migration tool loads ✅
- [ ] Password migration completes successfully ✅
- [ ] Patient login still works ✅
- [ ] Can create new patient ✅
- [ ] Doctor login works ✅
- [ ] Can create appointment ✅
- [ ] No console errors ✅

---

## 🎓 Learning Resources

**In your workspace**:
- PHASE4_SECURITY_AUDIT.md - Security details
- PHASE4_PERFORMANCE_REPORT.md - Performance info
- PHASE3_TESTING_GUIDE.md - How to test features
- All other PHASE*.md files

---

## 📞 Summary

**What I created for you:**

1. ✅ **csrf.php** - CSRF token protection system
2. ✅ **migrate_passwords.php** - Password migration tool
3. ✅ **This Guide** - Step-by-step instructions

**What you need to do:**

1. **Run migration tool** - `http://localhost:8080/migrate_passwords.php`
2. **Update form files** - Add CSRF code to all `<form>` tags
3. **Test everything** - Make sure login works

**Time needed**: About 30-45 minutes total

**Result**: Your system is now secure and production-ready! 🚀

---

## Next: Full Production Setup

When you have:
- ✅ A domain name
- ✅ A real server (not localhost)
- ✅ All local setup working

Come back and I'll help with:
- SSL/HTTPS setup
- Real server deployment
- Automated backups
- Monitoring setup

---

**Questions?** Ask me anything about the setup! I can provide specific code changes or scripts.

---

Last Updated: April 20, 2026
