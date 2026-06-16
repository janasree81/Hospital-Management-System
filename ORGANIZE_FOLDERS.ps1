# Hospital Management System - Folder Organization Script (PowerShell)
# This script reorganizes all HMS files into proper folders

Write-Host ""
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host "Hospital Management System - Folder Reorganization" -ForegroundColor Cyan
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "This script will organize your HMS files into a clean structure."
Write-Host "Current Directory: $(Get-Location)"
Write-Host ""
$confirm = Read-Host "Do you want to continue? (yes/no)"

if ($confirm -ne "yes" -and $confirm -ne "y") {
    Write-Host "Cancelled." -ForegroundColor Yellow
    exit
}

Write-Host ""
Write-Host "Creating folder structure..." -ForegroundColor Green

# Create main directories
$folders = @(
    "system",
    "modules",
    "features",
    "documentation",
    "debug_files",
    "utilities",
    "system\config",
    "system\css",
    "system\js",
    "system\database",
    "modules\admin",
    "modules\doctor",
    "modules\nurse",
    "modules\patient",
    "features\registration",
    "features\complaints",
    "features\qr_codes"
)

foreach ($folder in $folders) {
    $path = Join-Path -Path (Get-Location) -ChildPath $folder
    if (-not (Test-Path $path)) {
        New-Item -ItemType Directory -Path $path -Force | Out-Null
        Write-Host "  ✓ Created: $folder" -ForegroundColor Green
    } else {
        Write-Host "  → Already exists: $folder" -ForegroundColor Gray
    }
}

Write-Host ""
Write-Host "Moving files to appropriate folders..." -ForegroundColor Green

# Move module folders if they exist in root
$moduleMove = @{
    "admin" = "modules\admin";
    "doctor" = "modules\doctor";
    "nurse" = "modules\nurse";
    "patient" = "modules\patient";
}

foreach ($source in $moduleMove.Keys) {
    $sourcePath = Join-Path -Path (Get-Location) -ChildPath $source
    $destPath = Join-Path -Path (Get-Location) -ChildPath $moduleMove[$source]
    
    if ((Test-Path $sourcePath) -and -not (Test-Path (Join-Path -Path $destPath -ChildPath "*"))) {
        Move-Item -Path $sourcePath -Destination $destPath -Force -ErrorAction SilentlyContinue | Out-Null
        Write-Host "  ✓ Moved: $source → $($moduleMove[$source])" -ForegroundColor Green
    }
}

# Move system folders
$systemMove = @{
    "config" = "system\config";
    "css" = "system\css";
    "js" = "system\js";
    "database" = "system\database";
}

foreach ($source in $systemMove.Keys) {
    $sourcePath = Join-Path -Path (Get-Location) -ChildPath $source
    $destPath = Join-Path -Path (Get-Location) -ChildPath $systemMove[$source]
    
    if ((Test-Path $sourcePath)) {
        Move-Item -Path $sourcePath -Destination $destPath -Force -ErrorAction SilentlyContinue | Out-Null
        Write-Host "  ✓ Moved: $source → $($systemMove[$source])" -ForegroundColor Green
    }
}

# Move feature folders
$featureMove = @{
    "complaints" = "features\complaints";
    "registration" = "features\registration";
    "qr_codes" = "features\qr_codes";
}

foreach ($source in $featureMove.Keys) {
    $sourcePath = Join-Path -Path (Get-Location) -ChildPath $source
    $destPath = Join-Path -Path (Get-Location) -ChildPath $featureMove[$source]
    
    if ((Test-Path $sourcePath)) {
        Move-Item -Path $sourcePath -Destination $destPath -Force -ErrorAction SilentlyContinue | Out-Null
        Write-Host "  ✓ Moved: $source → $($featureMove[$source])" -ForegroundColor Green
    }
}

# Move documentation files (*.md, *.html, *.txt)
Write-Host ""
Write-Host "Moving documentation files..." -ForegroundColor Green

$docFiles = Get-ChildItem -Path (Get-Location) -File -Include "*.md", "*.html", "*.txt" -ErrorAction SilentlyContinue

foreach ($file in $docFiles) {
    $destPath = Join-Path -Path (Get-Location) -ChildPath "documentation" | Join-Path -ChildPath $file.Name
    Move-Item -Path $file.FullName -Destination $destPath -Force -ErrorAction SilentlyContinue | Out-Null
    Write-Host "  ✓ Moved: $($file.Name) → documentation\" -ForegroundColor Green
}

# Move debug files
Write-Host ""
Write-Host "Moving debug/test files..." -ForegroundColor Green

$debugPatterns = @("debug_*.php", "test_*.php", "*_diagnostic.php", "*_verify.php")
foreach ($pattern in $debugPatterns) {
    $debugFiles = Get-ChildItem -Path (Get-Location) -File -Include $pattern -ErrorAction SilentlyContinue
    foreach ($file in $debugFiles) {
        $destPath = Join-Path -Path (Get-Location) -ChildPath "debug_files" | Join-Path -ChildPath $file.Name
        Move-Item -Path $file.FullName -Destination $destPath -Force -ErrorAction SilentlyContinue | Out-Null
        Write-Host "  ✓ Moved: $($file.Name) → debug_files\" -ForegroundColor Green
    }
}

# Move debug log
if (Test-Path "login_debug.log") {
    Move-Item -Path "login_debug.log" -Destination "debug_files\" -Force -ErrorAction SilentlyContinue
    Write-Host "  ✓ Moved: login_debug.log → debug_files\" -ForegroundColor Green
}

# Move utility files
Write-Host ""
Write-Host "Moving utility files..." -ForegroundColor Green

$utilityFiles = @(
    "clear_cache.php",
    "validation_guide.php",
    "system_status.php",
    "qr_api.php",
    "query_manager_verify.php",
    "qr_system_guide.php",
    "emergency_system_guide.php",
    "patient_qr_gallery.php",
    "registration_flowchart.php",
    "registration_update_guide.php"
)

foreach ($file in $utilityFiles) {
    $filePath = Join-Path -Path (Get-Location) -ChildPath $file
    if (Test-Path $filePath) {
        Move-Item -Path $filePath -Destination "utilities\" -Force -ErrorAction SilentlyContinue
        Write-Host "  ✓ Moved: $file → utilities\" -ForegroundColor Green
    }
}

Write-Host ""
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host "✓ Reorganization Complete!" -ForegroundColor Green
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "New Structure:" -ForegroundColor Yellow
Write-Host ""
Write-Host "  Hospital Management System/"
Write-Host "  ├── index.php                 (Main entry point)"
Write-Host "  ├── register.php              (Patient registration)"
Write-Host "  ├── patient_login.php         (Patient login)"
Write-Host "  ├── logout.php                (Logout)"
Write-Host "  ├── profile.php               (Profile management)"
Write-Host "  │"
Write-Host "  ├── 📁 modules/               (User modules)"
Write-Host "  │   ├── admin/                (Admin panel)"
Write-Host "  │   ├── doctor/               (Doctor portal)"
Write-Host "  │   ├── nurse/                (Nurse portal)"
Write-Host "  │   └── patient/              (Patient portal)"
Write-Host "  │"
Write-Host "  ├── 📁 system/                (Core system files)"
Write-Host "  │   ├── config/               (Database config)"
Write-Host "  │   ├── css/                  (Stylesheets)"
Write-Host "  │   ├── js/                   (JavaScript files)"
Write-Host "  │   └── database/             (Schema & migrations)"
Write-Host "  │"
Write-Host "  ├── 📁 features/              (Feature modules)"
Write-Host "  │   ├── registration/         (Registration system)"
Write-Host "  │   ├── complaints/           (Complaints system)"
Write-Host "  │   └── qr_codes/             (QR code storage)"
Write-Host "  │"
Write-Host "  ├── 📁 documentation/         (All documentation)"
Write-Host "  │   └── ... (all docs)"
Write-Host "  │"
Write-Host "  ├── 📁 debug_files/           (Testing & Debug)"
Write-Host "  │   └── ... (all debug files)"
Write-Host "  │"
Write-Host "  └── 📁 utilities/             (Helper scripts)"
Write-Host "      └── ... (utility files)"
Write-Host ""
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host "IMPORTANT - Next Steps:" -ForegroundColor Yellow
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "1. Update Include Paths:" -ForegroundColor Yellow
Write-Host "   - Read FILE_REORGANIZATION_GUIDE.md for details"
Write-Host "   - Update all require/include statements"
Write-Host "   - Update CSS/JS paths in HTML headers"
Write-Host ""
Write-Host "2. Test the Application:" -ForegroundColor Yellow
Write-Host "   - Clear browser cache (Ctrl+Shift+Delete)"
Write-Host "   - Login as admin, doctor, nurse, patient"
Write-Host "   - Test all features"
Write-Host "   - Check browser console for errors"
Write-Host ""
Write-Host "3. Check Apache Configuration:" -ForegroundColor Yellow
Write-Host "   - Verify DocumentRoot points to correct folder"
Write-Host "   - Ensure new folders are accessible"
Write-Host ""
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Reorganization script complete! Press Enter to exit."
Read-Host
