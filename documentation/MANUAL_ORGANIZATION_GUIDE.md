# Manual File Organization Guide - Step by Step

If you prefer to organize files manually without scripts, follow these steps.

## 📋 Step 1: Create Folder Structure

Create these folders in your HMS root directory:

```
New Folders to Create:
├── system
│   ├── config
│   ├── css
│   ├── js
│   └── database
├── modules
│   ├── admin
│   ├── doctor
│   ├── nurse
│   └── patient
├── features
│   ├── registration
│   ├── complaints
│   └── qr_codes
├── documentation
├── debug_files
└── utilities
```

### In Windows Explorer:
1. Navigate to your HMS folder
2. Right-click → New Folder → Name it `system`
3. Open `system` and create: `config`, `css`, `js`, `database`
4. Go back to root and create: `modules`
5. Open `modules` and create: `admin`, `doctor`, `nurse`, `patient`
6. Repeat for: `features` (with: `registration`, `complaints`, `qr_codes`)
7. Create in root: `documentation`, `debug_files`, `utilities`

---

## 📂 Step 2: Move Existing Folders

### Move these folders from root to their new homes:

| Current Location | Destination | Notes |
|------------------|-------------|-------|
| `./config/` | `./system/config/` | Contains database.php, connection.php |
| `./css/` | `./system/css/` | Contains stylesheets |
| `./js/` | `./system/js/` | Contains JavaScript files |
| `./database/` | `./system/database/` | Contains SQL schema files |
| `./admin/` | `./modules/admin/` | Admin module files |
| `./doctor/` | `./modules/doctor/` | Doctor module files |
| `./nurse/` | `./modules/nurse/` | Nurse module files |
| `./patient/` | `./modules/patient/` | Patient module files |
| `./complaints/` | `./features/complaints/` | Complaints system |
| `./registration/` | `./features/registration/` | Registration system |
| `./qr_codes/` | `./features/qr_codes/` | QR code storage |

### How to move in Windows Explorer:
1. Right-click on folder → Cut
2. Navigate to destination
3. Right-click → Paste
4. Confirm if prompted

---

## 📄 Step 3: Move Documentation Files

### Move ALL these files to `documentation/`:

**Markdown files (.md):**
- README.md
- SETUP_GUIDE.md
- FEATURES_COMPLETE.md
- FEATURES_STATUS.md
- FILE_INVENTORY.md
- INSTALLATION_VERIFICATION.md
- NURSE_MODULE_DOCUMENTATION.md
- PROJECT_STATUS.md
- QUICK_REFERENCE.md
- REGISTRATION_FIX_README.md
- REGISTRATION_IMPLEMENTATION_SUMMARY.md
- SYSTEM_OVERVIEW.md
- WORKFLOW_DOCUMENTATION.md (if it's .md)
- UPDATE_SUMMARY.txt
- registration_changes.txt

**HTML files (.html):**
- LOGIN_TROUBLESHOOT.html
- REGISTRATION_FIX_SUMMARY.html
- WALKTHROUGH.html

### How to move multiple files:
1. Select first file (click it)
2. Hold Shift and click last file to select range
3. Hold Ctrl and click individual files to select non-contiguous
4. Right-click selected files → Cut
5. Navigate to `documentation/` folder
6. Right-click → Paste

---

## 🐛 Step 4: Move Debug/Test Files

### Move ALL these files to `debug_files/`:

**Debug files:**
- debug_form_submission.php
- debug_login.php
- debug_login_full.php
- debug_login_simple.php
- debug_login_with_log.php
- debug_registration.php

**Test files:**
- test_complete_flow.php
- test_full_flow.php
- test_login.php
- test_registration_status.php
- test_registration.php
- test_signup_post.php

**Verification/Diagnostic files:**
- register_debug.php
- login_diagnostic.php
- query_manager_verify.php

**Log files:**
- login_debug.log

---

## 🔧 Step 5: Move Utility Files

### Move these files to `utilities/`:

- clear_cache.php
- system_status.php
- validation_guide.php
- patient_qr_gallery.php
- qr_api.php
- qr_system_guide.php
- emergency_system_guide.php
- registration_flowchart.php
- registration_update_guide.php

---

## ✅ Step 6: Verify Root Directory

### These files should remain in root:
- index.php ✅
- register.php ✅
- patient_login.php ✅
- logout.php ✅
- profile.php ✅
- README.md (main readme - keep or move to documentation/)
- ORGANIZE_FOLDERS.bat (organize script)
- ORGANIZE_FOLDERS.ps1 (organize script)
- FILE_REORGANIZATION_GUIDE.md (documentation)
- PATH_UPDATE_REFERENCE.md (documentation)
- MANUAL_ORGANIZATION_GUIDE.md (this file)

### Root directory should now look like:
```
Root/
├── index.php
├── register.php
├── patient_login.php
├── logout.php
├── profile.php
├── ORGANIZE_FOLDERS.bat
├── ORGANIZE_FOLDERS.ps1
├── FILE_REORGANIZATION_GUIDE.md
├── PATH_UPDATE_REFERENCE.md
├── MANUAL_ORGANIZATION_GUIDE.md
├── 📁 modules/
├── 📁 system/
├── 📁 features/
├── 📁 documentation/
├── 📁 debug_files/
└── 📁 utilities/
```

---

## 🔄 Step 7: Update Include Paths (IMPORTANT!)

Now that files have moved, you must update PHP includes.

### Quick way using Find & Replace:

1. Open VS Code
2. Press `Ctrl+H` (Find & Replace)
3. Enable "Use Regular Expression" (click .* button)
4. Search and replace:

#### Search 1: `config/` includes
**Find:** `require\s+['\"]config/`
**Replace:** `require_once __DIR__ . '/system/config/`

#### Search 2: CSS includes
**Find:** `href\s*=\s*['\"]css/`
**Replace:** `href="system/css/`

#### Search 3: JS includes
**Find:** `src\s*=\s*['\"]js/`
**Replace:** `src="system/js/`

### Manual way (for specific files):

**In `index.php`:**
```php
// Change this:
require 'config/connection.php';

// To this:
require_once __DIR__ . '/system/config/connection.php';
```

**In `modules/admin/dashboard.php`:**
```php
// Change this:
require '../config/connection.php';

// To this:
require_once __DIR__ . '/../../system/config/connection.php';
```

**In HTML files:**
```html
<!-- Change this: -->
<link rel="stylesheet" href="css/main.css">
<script src="js/validation.js"></script>

<!-- To this (adjust depth as needed): -->
<link rel="stylesheet" href="system/css/main.css">
<script src="system/js/validation.js"></script>

<!-- Or for modules: -->
<link rel="stylesheet" href="../../system/css/main.css">
<script src="../../system/js/validation.js"></script>
```

---

## 📸 Before & After

### BEFORE (Messy):
```
Root/
├── index.php
├── register.php
├── logout.php
├── admin/
├── doctor/
├── nurse/
├── patient/
├── config/
├── css/
├── js/
├── database/
├── complaints/
├── registration/
├── qr_codes/
├── debug_login.php ❌
├── debug_registration.php ❌
├── test_login.php ❌
├── README.md
├── SETUP_GUIDE.md
├── PROJECT_STATUS.md
├── ... 15 more markdown files ❌
├── ... 10 more debug files ❌
└── ... cluttered with 46 items total
```

### AFTER (Organized):
```
Root/
├── index.php ✅
├── register.php ✅
├── patient_login.php ✅
├── logout.php ✅
├── profile.php ✅
├── 📁 modules/
│   ├── admin/
│   ├── doctor/
│   ├── nurse/
│   └── patient/
├── 📁 system/
│   ├── config/
│   ├── css/
│   ├── js/
│   └── database/
├── 📁 features/
│   ├── registration/
│   ├── complaints/
│   └── qr_codes/
├── 📁 documentation/ ✅
│   ├── README.md
│   ├── SETUP_GUIDE.md
│   └── ... (all docs organized)
├── 📁 debug_files/ ✅
│   ├── debug_login.php
│   ├── test_login.php
│   └── ... (all debug files isolated)
└── 📁 utilities/ ✅
    └── ... (utility scripts)
```

---

## 🧪 Step 8: Test Everything

After reorganizing and updating paths:

### 1. Clear Browser Cache:
- Press `Ctrl+Shift+Delete`
- Select "All time"
- Clear cache

### 2. Test Admin Login:
- Go to http://localhost/hms/
- Login as admin
- Check dashboard loads correctly
- Check no broken links

### 3. Test Other Modules:
- Login as doctor
- Login as nurse
- Login as patient
- Check all pages load

### 4. Check Browser Console:
- Press `F12` to open Developer Tools
- Go to Console tab
- Check for any error messages
- Look for 404 errors

### 5. Check PHP Errors:
- Look in Apache error logs
- Check for "Cannot find file" errors
- Check for "include" errors

---

## ❌ Common Issues & Solutions

### Issue: "Cannot find connection.php"
**Solution:**
- Check that config files are in `system/config/`
- Verify the path in require statement is correct
- Use `__DIR__` instead of relative paths

### Issue: CSS not loading (page looks broken)
**Solution:**
- Open Developer Tools (F12)
- Click Network tab
- Reload page
- Look for red 404 errors on CSS files
- Check the CSS file path in HTML

### Issue: JavaScript errors (validation not working)
**Solution:**
- Same as CSS - check Network tab for 404s
- Verify JS include path
- Check console for error messages

### Issue: Database not connecting
**Solution:**
- Verify database credentials in `system/config/connection.php`
- Check MySQL is running
- Verify database exists
- Check user permissions

---

## 📋 Checklist - Mark When Done

### File Organization:
- [ ] Created `system/` folder with subfolders
- [ ] Created `modules/` folder with subfolders
- [ ] Created `features/` folder with subfolders
- [ ] Created `documentation/`, `debug_files/`, `utilities/`
- [ ] Moved folders to new locations
- [ ] Moved documentation files to `documentation/`
- [ ] Moved debug files to `debug_files/`
- [ ] Moved utility files to `utilities/`
- [ ] Root directory is clean

### Path Updates:
- [ ] Updated requires in root PHP files
- [ ] Updated requires in admin module files
- [ ] Updated requires in doctor module files
- [ ] Updated requires in nurse module files
- [ ] Updated requires in patient module files
- [ ] Updated requires in registration feature files
- [ ] Updated requires in complaints feature files
- [ ] Updated CSS includes in HTML
- [ ] Updated JS includes in HTML
- [ ] Used Find & Replace to speed up updates

### Testing:
- [ ] Cleared browser cache
- [ ] Tested admin login
- [ ] Tested doctor login
- [ ] Tested nurse login
- [ ] Tested patient login
- [ ] Checked browser console for errors
- [ ] Checked CSS loads properly
- [ ] Checked JS loads properly
- [ ] Database operations work
- [ ] No error messages

---

## 📞 Need Help?

If you encounter issues:

1. **Read the error message carefully** - it usually tells you what's wrong
2. **Check FILE_REORGANIZATION_GUIDE.md** - has detailed explanations
3. **Check PATH_UPDATE_REFERENCE.md** - has examples for each type of file
4. **Use Find & Replace in VS Code** - batch update paths quickly
5. **Open Developer Tools (F12)** - check Network tab for missing files

---

## 🎉 Success!

When complete, you'll have:
- ✅ Clean, organized root directory
- ✅ Logical folder structure
- ✅ Separated concerns (modules, system, features)
- ✅ All documentation in one place
- ✅ Debug files isolated
- ✅ Professional project layout
- ✅ Easier navigation
- ✅ Ready for production

Total estimated time: **2-3 hours** (faster with Find & Replace)

Good luck! 🚀
