@echo off
REM Hospital Management System - Folder Organization Script
REM This script reorganizes the HMS files into a clean structure

setlocal enabledelayedexpansion

set "SOURCE_DIR=%CD%"
echo.
echo ========================================================
echo Hospital Management System - Folder Reorganization
echo ========================================================
echo.
echo This script will organize your HMS files into proper folders.
echo Source: %SOURCE_DIR%
echo.
pause

REM Create main folder structure
echo.
echo Creating folder structure...

mkdir "%SOURCE_DIR%\system" 2>nul
mkdir "%SOURCE_DIR%\modules" 2>nul
mkdir "%SOURCE_DIR%\features" 2>nul
mkdir "%SOURCE_DIR%\documentation" 2>nul
mkdir "%SOURCE_DIR%\debug_files" 2>nul
mkdir "%SOURCE_DIR%\utilities" 2>nul

REM Move existing folders into modules (if they're in root)
if exist "%SOURCE_DIR%\admin" (
    if not exist "%SOURCE_DIR%\modules\admin" (
        echo Moving admin module...
        move "%SOURCE_DIR%\admin" "%SOURCE_DIR%\modules\admin" >nul 2>&1
    )
)

if exist "%SOURCE_DIR%\doctor" (
    if not exist "%SOURCE_DIR%\modules\doctor" (
        echo Moving doctor module...
        move "%SOURCE_DIR%\doctor" "%SOURCE_DIR%\modules\doctor" >nul 2>&1
    )
)

if exist "%SOURCE_DIR%\nurse" (
    if not exist "%SOURCE_DIR%\modules\nurse" (
        echo Moving nurse module...
        move "%SOURCE_DIR%\nurse" "%SOURCE_DIR%\modules\nurse" >nul 2>&1
    )
)

if exist "%SOURCE_DIR%\patient" (
    if not exist "%SOURCE_DIR%\modules\patient" (
        echo Moving patient module...
        move "%SOURCE_DIR%\patient" "%SOURCE_DIR%\modules\patient" >nul 2>&1
    )
)

REM Move system folders
if exist "%SOURCE_DIR%\config" (
    if not exist "%SOURCE_DIR%\system\config" (
        echo Moving config...
        move "%SOURCE_DIR%\config" "%SOURCE_DIR%\system\config" >nul 2>&1
    )
)

if exist "%SOURCE_DIR%\css" (
    if not exist "%SOURCE_DIR%\system\css" (
        echo Moving CSS...
        move "%SOURCE_DIR%\css" "%SOURCE_DIR%\system\css" >nul 2>&1
    )
)

if exist "%SOURCE_DIR%\js" (
    if not exist "%SOURCE_DIR%\system\js" (
        echo Moving JavaScript...
        move "%SOURCE_DIR%\js" "%SOURCE_DIR%\system\js" >nul 2>&1
    )
)

if exist "%SOURCE_DIR%\database" (
    if not exist "%SOURCE_DIR%\system\database" (
        echo Moving database...
        move "%SOURCE_DIR%\database" "%SOURCE_DIR%\system\database" >nul 2>&1
    )
)

REM Move features
if exist "%SOURCE_DIR%\complaints" (
    if not exist "%SOURCE_DIR%\features\complaints" (
        echo Moving complaints system...
        move "%SOURCE_DIR%\complaints" "%SOURCE_DIR%\features\complaints" >nul 2>&1
    )
)

if exist "%SOURCE_DIR%\registration" (
    if not exist "%SOURCE_DIR%\features\registration" (
        echo Moving registration system...
        move "%SOURCE_DIR%\registration" "%SOURCE_DIR%\features\registration" >nul 2>&1
    )
)

if exist "%SOURCE_DIR%\qr_codes" (
    if not exist "%SOURCE_DIR%\features\qr_codes" (
        echo Moving QR codes...
        move "%SOURCE_DIR%\qr_codes" "%SOURCE_DIR%\features\qr_codes" >nul 2>&1
    )
)

REM Move documentation files
echo.
echo Moving documentation files...
for %%F in (*.md *.html *.txt) do (
    if exist "%SOURCE_DIR%\%%F" (
        move "%SOURCE_DIR%\%%F" "%SOURCE_DIR%\documentation\%%F" >nul 2>&1
    )
)

REM Move debug files
echo Moving debug/test files...
for %%F in (debug_*.php test_*.php *_diagnostic.php *_verify.php) do (
    if exist "%SOURCE_DIR%\%%F" (
        move "%SOURCE_DIR%\%%F" "%SOURCE_DIR%\debug_files\%%F" >nul 2>&1
    )
)

REM Move utility files
echo Moving utility files...
move "%SOURCE_DIR%\clear_cache.php" "%SOURCE_DIR%\utilities\" >nul 2>&1
move "%SOURCE_DIR%\validation_guide.php" "%SOURCE_DIR%\utilities\" >nul 2>&1
move "%SOURCE_DIR%\system_status.php" "%SOURCE_DIR%\utilities\" >nul 2>&1
move "%SOURCE_DIR%\qr_api.php" "%SOURCE_DIR%\utilities\" >nul 2>&1
move "%SOURCE_DIR%\query_manager_verify.php" "%SOURCE_DIR%\utilities\" >nul 2>&1
move "%SOURCE_DIR%\qr_system_guide.php" "%SOURCE_DIR%\utilities\" >nul 2>&1
move "%SOURCE_DIR%\emergency_system_guide.php" "%SOURCE_DIR%\utilities\" >nul 2>&1
move "%SOURCE_DIR%\patient_qr_gallery.php" "%SOURCE_DIR%\utilities\" >nul 2>&1
move "%SOURCE_DIR%\registration_flowchart.php" "%SOURCE_DIR%\utilities\" >nul 2>&1
move "%SOURCE_DIR%\login_debug.log" "%SOURCE_DIR%\debug_files\" >nul 2>&1
move "%SOURCE_DIR%\registration_changes.txt" "%SOURCE_DIR%\documentation\" >nul 2>&1

echo.
echo ========================================================
echo ✓ Reorganization Complete!
echo ========================================================
echo.
echo New Structure:
echo.
echo Hospital Management System/
echo ├── index.php                 (Main entry point)
echo ├── register.php              (Patient registration)
echo ├── patient_login.php         (Patient login)
echo ├── logout.php                (Logout)
echo ├── profile.php               (Profile management)
echo │
echo ├── 📁 modules/               (User modules)
echo │   ├── admin/                (Admin panel)
echo │   ├── doctor/               (Doctor portal)
echo │   ├── nurse/                (Nurse portal)
echo │   └── patient/              (Patient portal)
echo │
echo ├── 📁 system/                (Core system files)
echo │   ├── config/               (Database config)
echo │   ├── css/                  (Stylesheets)
echo │   ├── js/                   (JavaScript files)
echo │   └── database/             (Schema & migrations)
echo │
echo ├── 📁 features/              (Feature modules)
echo │   ├── registration/         (Registration system)
echo │   ├── complaints/           (Complaints system)
echo │   └── qr_codes/             (QR code storage)
echo │
echo ├── 📁 documentation/         (All documentation)
echo │   ├── README.md
echo │   ├── SETUP_GUIDE.md
echo │   ├── WORKFLOW_DOCUMENTATION.php
echo │   └── ... (40+ docs)
echo │
echo ├── 📁 debug_files/           (Testing & Debug)
echo │   ├── debug_login.php
echo │   ├── test_registration.php
echo │   └── ... (all debug files)
echo │
echo └── 📁 utilities/             (Utility scripts)
echo     ├── qr_api.php
echo     ├── system_status.php
echo     └── ... (utility files)
echo.
echo ========================================================
echo Next Steps:
echo 1. Update connection paths in config files if needed
echo 2. Update includes/requires in PHP files
echo 3. Clear browser cache
echo 4. Test the application thoroughly
echo ========================================================
echo.
pause
