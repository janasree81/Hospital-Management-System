<?php
session_start();
include 'config/connection.php';
/** @var mysqli $database */

// Get all patients
$all_patients = $database->query("SELECT pid, pemail, pname, ppassword, pstatus FROM patient ORDER BY pid DESC LIMIT 10");

// Get all webusers
$all_webusers = $database->query("SELECT email, usertype FROM webuser ORDER BY email DESC LIMIT 10");

// Check error log
$error_log = '';
$log_file = 'C:\\xampp\\apache\\logs\\error.log';
if (file_exists($log_file)) {
    $lines = file($log_file);
    $error_log = array_slice($lines, -50);  // Last 50 lines
    $error_log = array_reverse($error_log);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Login Debug - HMS</title>
    <style>
        body { font-family: monospace; background: #1e1e1e; color: #ddd; padding: 2rem; }
        .section { background: #2d2d2d; padding: 1.5rem; margin: 1rem 0; border-left: 4px solid #667eea; border-radius: 4px; }
        h2 { color: #667eea; margin-top: 0; }
        pre { background: #1e1e1e; padding: 1rem; border-radius: 4px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
        th, td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #444; }
        th { background: #667eea; color: white; }
        tr:hover { background: #3a3a3a; }
        .error { color: #ff6b6b; }
        .success { color: #51cf66; }
        .info { color: #74c0fc; }
        code { background: #1e1e1e; padding: 0.2rem 0.5rem; border-radius: 2px; }
    </style>
</head>
<body>
    <h1>🔍 LOGIN DEBUG DASHBOARD</h1>
    
    <div class="section">
        <h2>Database Status</h2>
        <p><span class="success">✅</span> Connected to: <code>edoc</code></p>
        <p><span class="info">ℹ</span> Host: localhost</p>
        <p><span class="info">ℹ</span> Timestamp: <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>
    
    <div class="section">
        <h2>Recent Patients (Last 10)</h2>
        <?php if ($all_patients->num_rows > 0): ?>
            <table>
                <tr>
                    <th>PID</th>
                    <th>Email</th>
                    <th>Name</th>
                    <th>Password (plaintext)</th>
                    <th>Status</th>
                </tr>
                <?php while ($patient = $all_patients->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $patient['pid']; ?></td>
                        <td><code><?php echo $patient['pemail']; ?></code></td>
                        <td><?php echo $patient['pname']; ?></td>
                        <td><code><?php echo $patient['ppassword']; ?></code></td>
                        <td><?php echo $patient['pstatus']; ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p class="error">❌ No patients found</p>
        <?php endif; ?>
    </div>
    
    <div class="section">
        <h2>Webuser Records</h2>
        <?php if ($all_webusers->num_rows > 0): ?>
            <table>
                <tr>
                    <th>Email</th>
                    <th>Usertype</th>
                </tr>
                <?php while ($webuser = $all_webusers->fetch_assoc()): ?>
                    <tr>
                        <td><code><?php echo $webuser['email']; ?></code></td>
                        <td><?php echo ($webuser['usertype'] == 'p') ? '👤 Patient' : '⚙️ ' . $webuser['usertype']; ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p class="error">❌ No webusers found</p>
        <?php endif; ?>
    </div>
    
    <div class="section">
        <h2>Last Login Attempts (Server Log)</h2>
        <?php if (!empty($error_log)): ?>
            <pre><?php 
                foreach ($error_log as $line) {
                    if (strpos($line, '[LOGIN]') !== false) {
                        echo htmlspecialchars($line);
                    }
                }
            ?></pre>
        <?php else: ?>
            <p class="info">ℹ No login attempts yet found in log</p>
        <?php endif; ?>
    </div>
    
    <div class="section">
        <h2>Test Login Form</h2>
        <form method="POST" action="patient_login.php">
            <input type="email" name="login_email" placeholder="Email" required>
            <input type="password" name="login_password" placeholder="Password" required>
            <button type="submit" name="login">Test Login</button>
        </form>
    </div>
    
    <div class="section">
        <h2>Quick Test Credentials</h2>
        <p><strong>Demo Account:</strong></p>
        <ul>
            <li>Email: <code>jana@edoc.com</code></li>
            <li>Password: <code>123</code></li>
        </ul>
    </div>
    
    <hr>
    <p style="text-align: center; color: #999;">
        <a href="patient_login.php" style="color: #667eea;">← Back to Login</a>
    </p>
</body>
</html>
