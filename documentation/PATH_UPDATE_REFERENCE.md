# Path Updates Required After File Reorganization

## Quick Reference - Files That Need Updates

### 🔴 CRITICAL UPDATES (Fix These First)

#### 1. Root-Level PHP Files
These files are in the root and need config path updates:

**`index.php`** - Update includes:
```php
// Change FROM:
require 'config/connection.php';

// Change TO:
require_once __DIR__ . '/system/config/connection.php';
```

**`register.php`** - Update includes:
```php
// Change FROM:
require 'config/connection.php';
require 'config/database.php';

// Change TO:
require_once __DIR__ . '/system/config/connection.php';
require_once __DIR__ . '/system/config/database.php';
```

**`patient_login.php`** - Update includes:
```php
// Change FROM:
require 'config/connection.php';

// Change TO:
require_once __DIR__ . '/system/config/connection.php';
```

**`logout.php`** - Update includes:
```php
// Change FROM:
require 'config/connection.php';

// Change TO:
require_once __DIR__ . '/system/config/connection.php';
```

**`profile.php`** - Update includes:
```php
// Change FROM:
require 'config/connection.php';

// Change TO:
require_once __DIR__ . '/system/config/connection.php';
```

---

### 🟡 MODULE UPDATES (Update All Module Files)

Every PHP file in these folders needs path updates:
- `modules/admin/*.php`
- `modules/doctor/*.php`
- `modules/nurse/*.php`
- `modules/patient/*.php`

#### Update Pattern for Module Files:
```php
// Change FROM:
require '../config/connection.php';
require '../config/database.php';

// Change TO:
require_once __DIR__ . '/../../system/config/connection.php';
require_once __DIR__ . '/../../system/config/database.php';
```

OR use a smarter approach:
```php
<?php
// At the top of each file in modules/
$baseDir = dirname(dirname(__DIR__));
require_once $baseDir . '/system/config/connection.php';
require_once $baseDir . '/system/config/database.php';
?>
```

---

### 🟡 FEATURE UPDATES (Update All Feature Files)

Every PHP file in these folders needs path updates:
- `features/registration/*.php`
- `features/complaints/*.php`

#### Update Pattern for Feature Files:
```php
// Change FROM:
require '../../config/connection.php';

// Change TO:
require_once __DIR__ . '/../../system/config/connection.php';
```

OR safer:
```php
<?php
$baseDir = dirname(dirname(dirname(__DIR__)));
require_once $baseDir . '/system/config/connection.php';
?>
```

---

### 🔵 HTML/CSS/JS Updates

All HTML files that include CSS/JS need updates.

#### CSS Includes - Change FROM:
```html
<link rel="stylesheet" href="css/main.css">
```

#### CSS Includes - Change TO:
```html
<!-- For files in root -->
<link rel="stylesheet" href="system/css/main.css">

<!-- For files in modules (e.g., admin/) -->
<link rel="stylesheet" href="../../system/css/main.css">

<!-- For files in features (e.g., registration/) -->
<link rel="stylesheet" href="../../../system/css/main.css">
```

#### JavaScript Includes - Change FROM:
```html
<script src="js/validation.js"></script>
```

#### JavaScript Includes - Change TO:
```html
<!-- For files in root -->
<script src="system/js/validation.js"></script>

<!-- For files in modules (e.g., doctor/) -->
<script src="../../system/js/validation.js"></script>

<!-- For files in features (e.g., complaints/) -->
<script src="../../../system/js/validation.js"></script>
```

---

## 📋 Files to Update - Complete Checklist

### ROOT LEVEL (5 files):
- [ ] `index.php`
- [ ] `register.php`
- [ ] `patient_login.php`
- [ ] `logout.php`
- [ ] `profile.php`

### MODULES - Admin (many files):
Check all files in `modules/admin/`:
```
modules/admin/
├── [ ] dashboard.php
├── [ ] appointments.php
├── [ ] patients.php
├── [ ] doctors.php
├── [ ] schedules.php
├── [ ] specialties.php
├── [ ] reports.php
├── [ ] billing.php
├── [ ] emergency_control_center.php
├── [ ] qr_scanner.php
├── [ ] unified_patients.php
├── [ ] user_queries.php
├── [ ] edit_appointment.php
├── [ ] delete_appointment.php
├── [ ] delete_patient.php
├── [ ] delete_doctor.php
├── [ ] delete_schedule.php
├── [ ] edit_doctor.php
├── [ ] edit_patient.php
├── [ ] edit_schedule.php
├── [ ] patient_lookup.php
└── [ ] user_queries_api.php
```

### MODULES - Doctor (many files):
Check all files in `modules/doctor/`:
```
modules/doctor/
├── [ ] dashboard.php
├── [ ] appointments.php
├── [ ] patients.php
├── [ ] schedules.php
├── [ ] prescribe.php
├── [ ] raise_query.php
├── [ ] patient_details.php
├── [ ] patient_lookup.php
├── [ ] add_schedule.php
├── [ ] edit_schedule.php
├── [ ] delete_schedule.php
├── [ ] mark_appointment.php
├── [ ] emergency_response.php
└── [ ] user_queries.php
```

### MODULES - Nurse (many files):
Check all files in `modules/nurse/`:
```
modules/nurse/
├── [ ] dashboard.php
├── [ ] patients.php
├── [ ] tasks.php
├── [ ] medication_tracker.php
├── [ ] nursing_notes.php
├── [ ] raise_query.php
└── [ ] user_queries.php
```

### MODULES - Patient (many files):
Check all files in `modules/patient/`:
```
modules/patient/
├── [ ] dashboard.php
├── [ ] medical_history.php
├── [ ] appointments.php
├── [ ] prescriptions.php
├── [ ] complaints.php
├── [ ] raise_query.php
├── [ ] view_reports.php
└── [ ] user_queries.php
```

### FEATURES - Registration:
Check all files in `features/registration/`:
```
features/registration/
├── [ ] index.php
├── [ ] online_reg.php
├── [ ] kiosk_reg.php
├── [ ] offline_sync.php
├── [ ] online_reg_api.php
├── [ ] kiosk_reg_api.php
├── [ ] offline_sync_api.php
├── [ ] kiosk_checkin.php
└── [ ] kiosk_checkin_api.php
```

### FEATURES - Complaints:
Check all files in `features/complaints/`:
```
features/complaints/
├── [ ] admin_complaints_dashboard.php
├── [ ] analytics_dashboard.php
├── [ ] complaint_api.php
├── [ ] complaint_details.php
├── [ ] complaint_helpers.php
├── [ ] patient_complaints.php
└── [ ] staff_assignments.php
```

---

## 🛠️ Helper Function for Dynamic Paths

Add this at the top of each PHP file to automatically calculate correct paths:

```php
<?php
/**
 * Calculate relative path to project root
 * Usage: $root = getRootPath();
 *        require_once $root . '/system/config/connection.php';
 */
function getRootPath() {
    // Get current file depth (how many directories deep)
    $currentFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
    $depth = substr_count($currentFile, '/') - substr_count($_SERVER['DOCUMENT_ROOT'], '/') - 1;
    
    // Build path back to root
    return str_repeat('../', $depth);
}

// Now use it:
require_once getRootPath() . '/system/config/connection.php';
?>
```

---

## ✅ Testing Checklist

After updating all paths:

### 1. Test Root Pages:
- [ ] `index.php` loads without errors
- [ ] `register.php` works
- [ ] `patient_login.php` works
- [ ] `logout.php` works

### 2. Test Each Module:
- [ ] Admin dashboard loads
- [ ] Doctor dashboard loads
- [ ] Nurse dashboard loads
- [ ] Patient dashboard loads

### 3. Test Each Feature:
- [ ] Registration works
- [ ] Complaints work
- [ ] QR codes work

### 4. Check Console:
- [ ] No 404 errors for CSS
- [ ] No 404 errors for JS
- [ ] No PHP warnings in error log
- [ ] No include path errors

### 5. Database Operations:
- [ ] Can connect to database
- [ ] Can query tables
- [ ] Can insert records
- [ ] Can update records

---

## 🔍 How to Find Files That Need Updates

### Search for old config paths:
```
Search in root project for:
- require 'config/
- require_once 'config/
- include 'config/
- require '../config/
- require '../../config/
```

### Search for old CSS paths:
```
Search for:
- href="css/
- href='css/
- src="js/
- src='js/
```

## 💡 Pro Tip: Use Find and Replace

In VS Code:
1. Press `Ctrl+H` to open Find & Replace
2. Enable "Use Regular Expression" (.*\s button)
3. Find: `require\s+['\"]config/`
4. Replace: `require_once __DIR__ . '/system/config/`
5. Replace all

---

## 📞 Troubleshooting

### "Cannot find connection.php" error
→ Check the path in require statement
→ Verify file exists in `system/config/`
→ Check folder structure was created correctly

### CSS/JS not loading
→ Open Developer Tools (F12)
→ Check Network tab for 404 errors
→ Verify CSS/JS paths in HTML

### Database connection fails
→ Verify `system/config/connection.php` is correct
→ Check database credentials
→ Ensure MySQL is running

---

**Total files to update:** ~80+ PHP files
**Est. time with Find & Replace:** 30-45 minutes
**Manual approach:** 2-3 hours

Recommended: Use Find & Replace for batch updates!
