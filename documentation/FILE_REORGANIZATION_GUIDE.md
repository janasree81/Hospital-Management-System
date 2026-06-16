# Hospital Management System - File Reorganization Guide

## 🎯 Overview

This guide explains how to reorganize your HMS files for better project structure and navigation.

## 📁 New Folder Structure

```
Hospital Management System/
├── index.php                    # Main entry point
├── register.php                 # Registration entry
├── patient_login.php            # Patient login
├── logout.php                   # Logout handler
├── profile.php                  # Profile management
│
├── 📁 modules/                  # User interface modules
│   ├── admin/                   # Admin dashboard & management
│   ├── doctor/                  # Doctor portal
│   ├── nurse/                   # Nurse portal
│   └── patient/                 # Patient portal
│
├── 📁 system/                   # Core system infrastructure
│   ├── config/                  # Database configuration
│   ├── css/                     # Stylesheets
│   ├── js/                      # JavaScript utilities
│   └── database/                # SQL schemas
│
├── 📁 features/                 # Feature-specific systems
│   ├── registration/            # Full registration system
│   ├── complaints/              # Complaint management
│   └── qr_codes/                # QR code storage
│
├── 📁 documentation/            # All documentation
│   ├── README.md
│   ├── SETUP_GUIDE.md
│   └── ... (all .md, .html, .txt files)
│
├── 📁 debug_files/              # Debug & test files (development only)
│   └── ... (all debug_*.php, test_*.php files)
│
└── 📁 utilities/                # Helper scripts
    └── ... (utility PHP files)
```

## 🔄 Running the Reorganization Script

### Option 1: Automated (Recommended)
1. Double-click `ORGANIZE_FOLDERS.bat` in your HMS directory
2. The script will automatically move all files to their proper locations
3. Press Enter when prompted to confirm

### Option 2: Manual Organization
If you prefer to move files manually, use the file listing below.

## 📝 Include Path Updates Required

After reorganization, several PHP files need updated `require`/`include` statements:

### 1. **Config Includes** - Update in all PHP files:

**OLD:**
```php
require 'config/connection.php';
require 'config/database.php';
```

**NEW:**
```php
require_once __DIR__ . '/system/config/connection.php';
require_once __DIR__ . '/system/config/database.php';
```

### 2. **CSS Includes** - Update in HTML headers:

**OLD:**
```html
<link rel="stylesheet" href="css/main.css">
```

**NEW:**
```html
<link rel="stylesheet" href="../../system/css/main.css">
<link rel="stylesheet" href="system/css/main.css">
```

### 3. **JavaScript Includes** - Update in HTML footers:

**OLD:**
```html
<script src="js/validation.js"></script>
```

**NEW:**
```html
<script src="../../system/js/validation.js"></script>
<script src="system/js/validation.js"></script>
```

## 📂 Which Files Move Where

### MOVE TO `system/config/`:
- `connection.php`
- `database.php`
- `qr_generator.php`

### MOVE TO `system/css/`:
- `main.css`

### MOVE TO `system/js/`:
- `validation.js`

### MOVE TO `system/database/`:
- `hms_database.sql`
- `complaint_schema.sql`
- `registration_queue_schema.sql`

### MOVE TO `features/registration/`:
- `registration/` folder (already exists)

### MOVE TO `features/complaints/`:
- `complaints/` folder (already exists)

### MOVE TO `features/qr_codes/`:
- `qr_codes/` folder (already exists)

### MOVE TO `modules/`:
- `admin/`, `doctor/`, `nurse/`, `patient/` (already exists)

### MOVE TO `documentation/`:
- All `.md` files (*.md)
- All `.html` files (*.html)
- All `.txt` files (*.txt)
- Examples:
  - README.md
  - LOGIN_TROUBLESHOOT.html
  - SETUP_GUIDE.md
  - WORKFLOW_DOCUMENTATION.html
  - REGISTRATION_FIX_SUMMARY.html
  - PROJECT_STATUS.md
  - FEATURES_COMPLETE.md
  - etc.

### MOVE TO `debug_files/`:
- `debug_form_submission.php`
- `debug_login.php`
- `debug_login_full.php`
- `debug_login_simple.php`
- `debug_login_with_log.php`
- `debug_registration.php`
- `test_complete_flow.php`
- `test_full_flow.php`
- `test_login.php`
- `test_registration_status.php`
- `test_registration.php`
- `test_signup_post.php`
- `register_debug.php`
- `login_diagnostic.php`
- `query_manager_verify.php`
- `login_debug.log`

### MOVE TO `utilities/`:
- `clear_cache.php`
- `system_status.php`
- `validation_guide.php`
- `patient_qr_gallery.php`
- `qr_api.php`
- `qr_system_guide.php`
- `emergency_system_guide.php`
- `registration_update_guide.php`
- `registration_flowchart.php`

### KEEP IN ROOT (Core entry points):
- `index.php`
- `register.php`
- `patient_login.php`
- `logout.php`
- `profile.php`

## ✅ Path Update Checklist

After running the reorganization script:

### 1. Check Root-Level PHP Files:
- [ ] `index.php` - Update config includes
- [ ] `register.php` - Update config includes
- [ ] `patient_login.php` - Update config includes
- [ ] `logout.php` - Update config includes
- [ ] `profile.php` - Update config includes

### 2. Check Module Files (admin/, doctor/, nurse/, patient/):
- [ ] `admin/dashboard.php` - Update relative paths
- [ ] `doctor/dashboard.php` - Update relative paths
- [ ] `nurse/dashboard.php` - Update relative paths
- [ ] `patient/dashboard.php` - Update relative paths
- [ ] All HTML files - Update CSS/JS includes (add `../../` if needed)

### 3. Check Feature Files:
- [ ] `features/registration/` files - Update config includes
- [ ] `features/complaints/` files - Update config includes

### 4. Check HTML Headers (Add this pattern):
```php
<?php
// Adjust path based on file depth
$depth = substr_count($_SERVER['PHP_SELF'], '/') - 1;
$basePath = str_repeat('../', $depth);
?>
```

### 5. CSS/JS Includes (in HTML):
```html
<!-- CSS -->
<link rel="stylesheet" href="<?php echo $basePath; ?>system/css/main.css">

<!-- JavaScript -->
<script src="<?php echo $basePath; ?>system/js/validation.js"></script>
```

## 🔧 Fixing Common Include Issues

### Issue: "Cannot find connection.php"

**Solution:**
```php
// Find this
require 'config/connection.php';

// Replace with
require_once __DIR__ . '/../system/config/connection.php';
// OR if you know the relative path
require_once $_SERVER['DOCUMENT_ROOT'] . '/hms/system/config/connection.php';
```

### Issue: CSS/JS not loading in modules

**Solution 1: Relative paths**
```html
<!-- For files in modules/admin/ -->
<link rel="stylesheet" href="../../system/css/main.css">
<script src="../../system/js/validation.js"></script>

<!-- For files in root -->
<link rel="stylesheet" href="system/css/main.css">
<script src="system/js/validation.js"></script>
```

**Solution 2: PHP base path**
```php
<?php
$relativePath = str_repeat('../', substr_count(str_replace('\\', '/', $_SERVER['PHP_SELF']), '/') - 2);
?>
<link rel="stylesheet" href="<?php echo $relativePath; ?>system/css/main.css">
```

## 📋 File Movement Summary

| Item | Count | From | To | Priority |
|------|-------|------|-----|----------|
| Debug Files | 13 | Root | `debug_files/` | High |
| Documentation | 20+ | Root | `documentation/` | High |
| Config Files | 3 | `config/` | `system/config/` | High |
| CSS Files | 1 | `css/` | `system/css/` | High |
| JS Files | 1 | `js/` | `system/js/` | High |
| Database Files | 3 | `database/` | `system/database/` | High |
| Modules | 4 | Root | `modules/` | High |
| Features | 3 | Root | `features/` | High |
| Utility Files | 8 | Root | `utilities/` | Medium |

## 🧪 Testing After Reorganization

1. **Clear Browser Cache** - Press Ctrl+Shift+Delete
2. **Test Admin Module** - Login as admin, check all pages
3. **Test Doctor Module** - Login as doctor, verify features
4. **Test Nurse Module** - Login as nurse, verify features
5. **Test Patient Module** - Login as patient, verify dashboard
6. **Test Registration** - Try new patient registration
7. **Check Complaints** - Submit and view complaints
8. **Verify QR Codes** - Test QR functionality
9. **Check Logs** - Look for any PHP warnings/errors

## 📞 Support

If you encounter issues after reorganization:

1. Check the error message carefully
2. Look for relative path problems
3. Ensure all `require`/`include` statements are updated
4. Verify Apache can access the new folder structure
5. Check file permissions on moved folders

## 🎉 Benefits of New Structure

✅ Cleaner root directory (only 5 core files)
✅ Organized modules in `modules/` folder
✅ Separated concerns (system, features, modules)
✅ Easy to locate documentation
✅ Debug files isolated (don't ship these)
✅ Better for version control and deployment
✅ Easier for new developers to navigate
✅ Professional project structure

---

**Created:** Auto-organization guide
**Status:** Ready to reorganize
**Next Step:** Run `ORGANIZE_FOLDERS.bat` or reorganize manually
