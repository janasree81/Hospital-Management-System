param(
    [string]$ProjectRoot = "D:\Hospital Managment System",
    [string]$XamppRoot = "C:\xampp",
    [switch]$StartPhpServer,
    [switch]$ForceBaseImport,
    [int]$Port = 8080
)

$ErrorActionPreference = "Stop"

function Write-Step($message) {
    Write-Host "`n==> $message" -ForegroundColor Cyan
}

function Assert-Path($path, $name) {
    if (-not (Test-Path $path)) {
        throw "$name not found: $path"
    }
}

function Test-TableExists($mysqlExe, $tableName) {
    $query = "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='edoc' AND TABLE_NAME='$tableName';"
    $count = (& $mysqlExe -u root -N -e $query).Trim()
    return $count -eq "1"
}

try {
    Write-Step "Validating paths"
    Assert-Path $ProjectRoot "Project root"
    Assert-Path $XamppRoot "XAMPP root"

    $mysqlExe = Join-Path $XamppRoot "mysql\bin\mysql.exe"
    $phpExe = Join-Path $XamppRoot "php\php.exe"

    Assert-Path $mysqlExe "MySQL client"
    Assert-Path $phpExe "PHP executable"

    Write-Step "Ensuring MySQL is running"
    $mysqlProcess = Get-Process mysqld -ErrorAction SilentlyContinue
    if (-not $mysqlProcess) {
        $mysqlStartBat = Join-Path $XamppRoot "mysql_start.bat"
        Assert-Path $mysqlStartBat "MySQL start script"
        Start-Process -FilePath $mysqlStartBat -WindowStyle Minimized
        Start-Sleep -Seconds 3
    }

    $mysqlProcess = Get-Process mysqld -ErrorAction SilentlyContinue
    if (-not $mysqlProcess) {
        throw "MySQL did not start. Open XAMPP and start MySQL manually, then run again."
    }

    Write-Step "Creating database edoc if missing"
    & $mysqlExe -u root -e "CREATE DATABASE IF NOT EXISTS edoc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

    Write-Step "Making core tables FK-compatible"
    & $mysqlExe -u root -e "USE edoc; ALTER TABLE patient ENGINE=InnoDB;"
    & $mysqlExe -u root -e "USE edoc; ALTER TABLE doctor ENGINE=InnoDB;"
    & $mysqlExe -u root -e "USE edoc; ALTER TABLE admin ENGINE=InnoDB;"

    # Add admin_id for modules that reference admin(admin_id).
    $adminIdCount = (& $mysqlExe -u root -N -e "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='edoc' AND TABLE_NAME='admin' AND COLUMN_NAME='admin_id';").Trim()
    if ($adminIdCount -eq "0") {
        & $mysqlExe -u root -e "USE edoc; ALTER TABLE admin ADD COLUMN admin_id INT NOT NULL AUTO_INCREMENT UNIQUE FIRST;"
    }

    Write-Step "Importing SQL schema files (only when needed)"
    $schemaPlan = @(
        @{ Sql = "system\database\hms_database.sql"; KeyTable = "webuser"; Force = $ForceBaseImport },
        @{ Sql = "system\database\registration_queue_schema.sql"; KeyTable = "queue_management"; Force = $false },
        @{ Sql = "system\database\complaint_schema.sql"; KeyTable = "complaints"; Force = $false },
        @{ Sql = "system\database\counter_checkin_schema.sql"; KeyTable = "hospital_counters"; Force = $false },
        @{ Sql = "system\database\user_query_schema.sql"; KeyTable = "user_query_submissions"; Force = $false },
        @{ Sql = "system\database\user_query_submissions.sql"; KeyTable = "user_query_submissions"; Force = $false },
        @{ Sql = "triage_schema.sql"; KeyTable = "triage_assessments"; Force = $false },
        @{ Sql = "modules\consultation\consultation_schema.sql"; KeyTable = "consultations"; Force = $false }
    )

    foreach ($item in $schemaPlan) {
        $relativeSql = $item.Sql
        $fullSql = Join-Path $ProjectRoot $relativeSql
        if (-not (Test-Path $fullSql)) {
            Write-Host "Skipping missing file: $relativeSql" -ForegroundColor Yellow
            continue
        }

        $keyExists = Test-TableExists -mysqlExe $mysqlExe -tableName $item.KeyTable
        if ($item.Force -or -not $keyExists) {
            Write-Host "Importing $relativeSql"
            Get-Content $fullSql | & $mysqlExe -u root edoc
        } else {
            Write-Host "Already initialized ($($item.KeyTable) exists): $relativeSql" -ForegroundColor DarkGray
        }
    }

    Write-Step "Ensuring compatibility root folders"
    $configDir = Join-Path $ProjectRoot "config"
    $cssDir = Join-Path $ProjectRoot "css"
    $jsDir = Join-Path $ProjectRoot "js"
    $registrationDir = Join-Path $ProjectRoot "registration"

    New-Item -ItemType Directory -Path $configDir -Force | Out-Null
    New-Item -ItemType Directory -Path $cssDir -Force | Out-Null
    New-Item -ItemType Directory -Path $jsDir -Force | Out-Null
    New-Item -ItemType Directory -Path $registrationDir -Force | Out-Null

    $configConnection = Join-Path $configDir "connection.php"
    @"
<?php
// Backward-compatible include path used by legacy pages.
require_once __DIR__ . '/../system/config/connection.php';
"@ | Set-Content -Path $configConnection -Encoding ASCII

    $sourceCss = Join-Path $ProjectRoot "system\css\main.css"
    $sourceJs = Join-Path $ProjectRoot "system\js\validation.js"
    if (Test-Path $sourceCss) { Copy-Item $sourceCss (Join-Path $cssDir "main.css") -Force }
    if (Test-Path $sourceJs) { Copy-Item $sourceJs (Join-Path $jsDir "validation.js") -Force }

    Write-Step "Creating registration route shims"
    $registrationFeatureDir = Join-Path $ProjectRoot "features\registration"
    if (Test-Path $registrationFeatureDir) {
        Get-ChildItem $registrationFeatureDir -Filter *.php | ForEach-Object {
            $shimFile = Join-Path $registrationDir $_.Name
            $shimContent = "<?php`n// Backward-compat route shim.`nrequire_once __DIR__ . '/../features/registration/$($_.Name)';`n"
            Set-Content -Path $shimFile -Value $shimContent -Encoding ASCII
        }
    }

    Write-Step "Fixing fragile registration include paths"
    if (Test-Path $registrationFeatureDir) {
        Get-ChildItem $registrationFeatureDir -Filter *.php | ForEach-Object {
            $content = Get-Content $_.FullName -Raw
            $updated = $content -replace "include '../../system/config/connection.php';", "include __DIR__ . '/../../system/config/connection.php';"
            if ($updated -ne $content) {
                Set-Content -Path $_.FullName -Value $updated -Encoding ASCII
            }
        }
    }

    Write-Step "Showing table count"
    & $mysqlExe -u root -e "USE edoc; SHOW TABLES;"

    if ($StartPhpServer) {
        Write-Step "Starting PHP server"
        Set-Location $ProjectRoot
        & $phpExe -S ("127.0.0.1:{0}" -f $Port)
    } else {
        Write-Step "Setup complete"
        Write-Host "Project root: $ProjectRoot"
        Write-Host "Open: http://127.0.0.1:$Port/index.php"
        Write-Host "Run server manually with: $phpExe -S 127.0.0.1:$Port (from $ProjectRoot)"
    }
}
catch {
    Write-Host "ERROR: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}
