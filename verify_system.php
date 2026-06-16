<?php
/**
 * SYSTEM VERIFICATION TOOL
 * 
 * File: verify_system.php
 * 
 * Purpose: Check if all Phase 4 security updates are implemented
 * 
 * Instructions:
 * 1. Copy this file to root: d:\Hospital Managment System\verify_system.php
 * 2. Visit: http://localhost:8080/verify_system.php
 * 3. Check the results
 * 4. Fix any ❌ issues
 * 5. Re-run until all ✅
 */

require_once 'system/config/connection.php';

// Color coding
$pass = '✅ PASS';
$fail = '❌ FAIL';
$warning = '⚠️  WARNING';
$info = 'ℹ️  INFO';

?>
<!DOCTYPE html>
<html>
<head>
    <title>System Verification</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f0f2f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        h1 { color: #1f77e0; border-bottom: 3px solid #1f77e0; padding-bottom: 10px; }
        h2 { color: #333; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; }
        .check { display: flex; align-items: center; padding: 12px; margin: 8px 0; border-radius: 4px; background: #f9f9f9; border-left: 4px solid #ddd; }
        .pass { background: #d4edda; border-left-color: #28a745; }
        .fail { background: #f8d7da; border-left-color: #dc3545; }
        .warning { background: #fff3cd; border-left-color: #ffc107; }
        .info { background: #d1ecf1; border-left-color: #17a2b8; }
        .check-label { flex: 1; }
        .check-status { font-weight: bold; font-size: 18px; margin-left: 10px; }
        .details { color: #666; font-size: 12px; margin-top: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; font-weight: bold; }
        .summary { margin-top: 30px; padding: 20px; border-radius: 8px; background: #e8f5e9; border: 2px solid #4caf50; }
        .summary.fail { background: #ffebee; border-color: #f44336; }
        .code { background: #f4f4f4; padding: 8px 12px; border-radius: 4px; font-family: monospace; display: inline-block; font-size: 12px; }
        .full-width { width: 100%; }
    </style>
</head>
<body>

<div class="container">
    <h1>🔍 System Verification Report</h1>
    <p><strong>Date:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>

    <?php
    // Track results
    $all_pass = true;
    $results = [];
    
    // ===== DATABASE CHECKS =====
    echo '<h2>📊 Database Status</h2>';
    
    // Check database connection
    if ($database->connect_error) {
        echo '<div class="check fail">';
        echo '<div class="check-label">Database Connection</div>';
        echo '<div class="check-status">' . $fail . '</div>';
        echo '</div>';
        $all_pass = false;
    } else {
        echo '<div class="check pass">';
        echo '<div class="check-label">Database Connection</div>';
        echo '<div class="check-status">' . $pass . '</div>';
        echo '</div>';
    }
    
    // Check webuser table exists
    $result = $database->query("SHOW TABLES LIKE 'webuser'");
    if ($result->num_rows > 0) {
        echo '<div class="check pass">';
        echo '<div class="check-label">Webuser Table Exists</div>';
        echo '<div class="check-status">' . $pass . '</div>';
        echo '</div>';
    } else {
        echo '<div class="check fail">';
        echo '<div class="check-label">Webuser Table Exists</div>';
        echo '<div class="check-status">' . $fail . '</div>';
        echo '</div>';
        $all_pass = false;
    }
    
    // Check password column size
    $column_info = $database->query("SHOW COLUMNS FROM webuser LIKE 'password'")->fetch_assoc();
    $column_type = $column_info['Type'] ?? '';
    
    if (strpos($column_type, 'VARCHAR(255)') !== false) {
        echo '<div class="check pass">';
        echo '<div class="check-label">Password Column Size (Bcrypt Ready)</div>';
        echo '<div class="check-status">' . $pass . '</div>';
        echo '<div class="details">Current: ' . htmlspecialchars($column_type) . '</div>';
        echo '</div>';
    } else {
        echo '<div class="check warning">';
        echo '<div class="check-label">Password Column Size</div>';
        echo '<div class="check-status">' . $warning . '</div>';
        echo '<div class="details">Current: ' . htmlspecialchars($column_type) . ' (Needs: VARCHAR(255))</div>';
        echo '</div>';
    }
    
    // Check password encryption
    $pwd_sample = $database->query("SELECT password FROM webuser LIMIT 1")->fetch_assoc();
    if ($pwd_sample) {
        $pwd = $pwd_sample['password'];
        if (substr($pwd, 0, 4) === '$2y$') {
            echo '<div class="check pass">';
            echo '<div class="check-label">Passwords Using Bcrypt</div>';
            echo '<div class="check-status">' . $pass . '</div>';
            echo '<div class="details">Sample: ' . substr($pwd, 0, 20) . '...</div>';
            echo '</div>';
        } else if (strlen($pwd) === 32 && ctype_xdigit($pwd)) {
            echo '<div class="check fail">';
            echo '<div class="check-label">Passwords Using Bcrypt</div>';
            echo '<div class="check-status">' . $fail . '</div>';
            echo '<div class="details">Still using MD5! Run migration: <span class="code">http://localhost:8080/migrate_passwords.php</span></div>';
            echo '</div>';
            $all_pass = false;
        } else {
            echo '<div class="check warning">';
            echo '<div class="check-label">Passwords Format</div>';
            echo '<div class="check-status">' . $warning . '</div>';
            echo '<div class="details">Unknown format. Sample: ' . substr($pwd, 0, 20) . '...</div>';
            echo '</div>';
        }
    }
    
    // Count users
    $user_count = $database->query("SELECT COUNT(*) as count FROM webuser")->fetch_assoc()['count'];
    echo '<div class="check info">';
    echo '<div class="check-label">Total Users in Database</div>';
    echo '<div class="check-status">' . $info . '</div>';
    echo '<div class="details">Count: ' . $user_count . ' users</div>';
    echo '</div>';
    
    // ===== FILE CHECKS =====
    echo '<h2>📁 File System Status</h2>';
    
    // Check CSRF file exists
    if (file_exists('system/config/csrf.php')) {
        echo '<div class="check pass">';
        echo '<div class="check-label">CSRF Protection System Created</div>';
        echo '<div class="check-status">' . $pass . '</div>';
        echo '<div class="details">File: system/config/csrf.php</div>';
        echo '</div>';
    } else {
        echo '<div class="check fail">';
        echo '<div class="check-label">CSRF Protection System</div>';
        echo '<div class="check-status">' . $fail . '</div>';
        echo '<div class="details">Missing: system/config/csrf.php</div>';
        echo '</div>';
        $all_pass = false;
    }
    
    // Check config files readable
    $config_files = [
        'system/config/connection.php' => 'Database Connection',
        'system/config/database.php' => 'Database Config',
        'system/config/csrf.php' => 'CSRF Config',
    ];
    
    foreach ($config_files as $file => $name) {
        if (file_exists($file)) {
            if (is_readable($file)) {
                echo '<div class="check pass">';
                echo '<div class="check-label">' . $name . ' (Readable)</div>';
                echo '<div class="check-status">' . $pass . '</div>';
                echo '</div>';
            } else {
                echo '<div class="check warning">';
                echo '<div class="check-label">' . $name . ' (Readable)</div>';
                echo '<div class="check-status">' . $warning . '</div>';
                echo '<div class="details">File exists but not readable</div>';
                echo '</div>';
            }
        } else {
            echo '<div class="check warning">';
            echo '<div class="check-label">' . $name . ' (Exists)</div>';
            echo '<div class="check-status">' . $warning . '</div>';
            echo '<div class="details">File not found: ' . $file . '</div>';
            echo '</div>';
        }
    }
    
    // ===== APPLICATION CHECKS =====
    echo '<h2>🚀 Application Status</h2>';
    
    // Check main files
    $app_files = [
        'index.php' => 'Main Application',
        'patient_login.php' => 'Patient Login',
        'register.php' => 'Patient Registration',
    ];
    
    foreach ($app_files as $file => $name) {
        if (file_exists($file)) {
            echo '<div class="check pass">';
            echo '<div class="check-label">' . $name . '</div>';
            echo '<div class="check-status">' . $pass . '</div>';
            echo '</div>';
        } else {
            echo '<div class="check fail">';
            echo '<div class="check-label">' . $name . '</div>';
            echo '<div class="check-status">' . $fail . '</div>';
            echo '</div>';
            $all_pass = false;
        }
    }
    
    // ===== SECURITY CHECKS =====
    echo '<h2>🔐 Security Status</h2>';
    
    // Check session.use_strict_mode
    $session_strict = ini_get('session.use_strict_mode');
    if ($session_strict) {
        echo '<div class="check pass">';
        echo '<div class="check-label">Session Strict Mode Enabled</div>';
        echo '<div class="check-status">' . $pass . '</div>';
        echo '</div>';
    } else {
        echo '<div class="check warning">';
        echo '<div class="check-label">Session Strict Mode</div>';
        echo '<div class="check-status">' . $warning . '</div>';
        echo '<div class="details">Not enabled (recommended for security)</div>';
        echo '</div>';
    }
    
    // Check error reporting
    $error_reporting = ini_get('display_errors');
    if ($error_reporting == '0') {
        echo '<div class="check pass">';
        echo '<div class="check-label">Error Reporting (Secure)</div>';
        echo '<div class="check-status">' . $pass . '</div>';
        echo '<div class="details">Errors not displayed to users</div>';
        echo '</div>';
    } else {
        echo '<div class="check warning">';
        echo '<div class="check-label">Error Reporting</div>';
        echo '<div class="check-status">' . $warning . '</div>';
        echo '<div class="details">Errors may be visible (consider disabling in production)</div>';
        echo '</div>';
    }
    
    // ===== SUMMARY =====
    echo '</div>';
    
    if ($all_pass) {
        echo '<div class="summary">';
        echo '<h2>✅ All Critical Checks Passed!</h2>';
        echo '<p>Your system is ready for:</p>';
        echo '<ul>';
        echo '<li>✅ Local development</li>';
        echo '<li>✅ Testing features</li>';
        echo '<li>✅ Security features (CSRF, Bcrypt)</li>';
        echo '</ul>';
        echo '<p><strong>Next steps:</strong></p>';
        echo '<ol>';
        echo '<li>Add CSRF tokens to remaining forms (see SETUP_LOCAL_GUIDE.md)</li>';
        echo '<li>Test all login and form features</li>';
        echo '<li>When ready for production, follow PHASE4_PRODUCTION_DEPLOYMENT.md</li>';
        echo '</ol>';
        echo '</div>';
    } else {
        echo '<div class="summary fail">';
        echo '<h2>⚠️ Some Issues Found</h2>';
        echo '<p>Fix the following items before going live:</p>';
        echo '<ol>';
        if (!$user_count) {
            echo '<li>❌ No users in database (create test users)</li>';
        }
        if (strpos($column_type, 'VARCHAR(255)') === false) {
            echo '<li>❌ Run password migration: <span class="code">http://localhost:8080/migrate_passwords.php</span></li>';
        }
        echo '<li>✓ See checks above for details</li>';
        echo '</ol>';
        echo '</div>';
    }
    
    ?>

    <h2>📋 Quick Reference</h2>
    
    <table>
        <tr>
            <th>Task</th>
            <th>File/Location</th>
            <th>Status</th>
        </tr>
        <tr>
            <td>1. Password Migration</td>
            <td><span class="code">http://localhost:8080/migrate_passwords.php</span></td>
            <td><?php echo (isset($pwd_sample) && substr($pwd_sample['password'], 0, 4) === '$2y$') ? '✅' : '⏳'; ?></td>
        </tr>
        <tr>
            <td>2. Add CSRF Protection</td>
            <td><span class="code">system/config/csrf.php</span></td>
            <td><?php echo file_exists('system/config/csrf.php') ? '✅' : '❌'; ?></td>
        </tr>
        <tr>
            <td>3. Update Forms</td>
            <td><span class="code">patient_login.php</span>, etc.</td>
            <td>⏳ Manual</td>
        </tr>
        <tr>
            <td>4. Test Login</td>
            <td><span class="code">http://localhost:8080/patient_login.php</span></td>
            <td>⏳ Verify</td>
        </tr>
        <tr>
            <td>5. Production Ready</td>
            <td><span class="code">PHASE4_PRODUCTION_DEPLOYMENT.md</span></td>
            <td><?php echo $all_pass ? '✅' : '⏳'; ?></td>
        </tr>
    </table>

    <p style="color: #666; margin-top: 30px; font-size: 12px; border-top: 1px solid #ddd; padding-top: 20px;">
        Generated: <?php echo date('Y-m-d H:i:s'); ?> | 
        <a href="javascript:location.reload()">Refresh</a>
    </p>

</div>

</body>
</html>
