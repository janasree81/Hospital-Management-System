<?php
/**
 * PASSWORD HASHING MIGRATION SCRIPT
 * 
 * File: migrate_passwords.php
 * 
 * Purpose: Convert all passwords from MD5 to bcrypt
 * 
 * Instructions:
 * 1. Copy this file to your hospital_management root directory
 * 2. Visit: http://localhost:8080/migrate_passwords.php
 * 3. Click "Start Migration"
 * 4. Check results - should see all users migrated
 * 5. Delete this file after migration is complete
 * 
 * WARNING: This modifies the webuser table!
 * Create a backup before running: mysqldump edoc > backup.sql
 */

// Database connection
require_once 'system/config/connection.php';

// Check if migration was already done
$check_query = "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_NAME = 'webuser' AND COLUMN_NAME = 'password'";
$result = $database->query($check_query);
$row = $result->fetch_assoc();
$current_type = $row['COLUMN_TYPE'];

?>
<!DOCTYPE html>
<html>
<head>
    <title>Password Migration Tool</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .status { padding: 15px; margin: 15px 0; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .warning { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; font-weight: bold; }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #0056b3; }
        .code { background: #f4f4f4; padding: 10px; border-radius: 4px; font-family: monospace; margin: 10px 0; }
    </style>
</head>
<body>

<div class="container">
    <h1>🔐 Password Migration Tool</h1>
    
    <div class="info status">
        <strong>Current Password Column Type:</strong> <?php echo htmlspecialchars($current_type); ?>
    </div>

    <?php
    // Check if form was submitted
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'check') {
            // Check how many passwords need migration
            $check = $database->prepare("SELECT email, password FROM webuser LIMIT 1");
            $check->execute();
            $sample = $check->get_result()->fetch_assoc();
            
            if ($sample) {
                $pwd = $sample['password'];
                $is_md5 = strlen($pwd) === 32 && ctype_xdigit($pwd);
                
                if ($is_md5) {
                    echo '<div class="warning status">';
                    echo '⚠️ <strong>MD5 Passwords Detected!</strong><br>';
                    echo 'Sample user: ' . htmlspecialchars($sample['email']) . '<br>';
                    echo 'Password length: ' . strlen($pwd) . ' (MD5 format)<br>';
                    echo '</div>';
                } else if (substr($pwd, 0, 4) === '$2y$') {
                    echo '<div class="success status">';
                    echo '✅ <strong>Already Bcrypt!</strong><br>';
                    echo 'Passwords have already been migrated.<br>';
                    echo '</div>';
                } else {
                    echo '<div class="warning status">';
                    echo '❓ <strong>Unknown Format</strong><br>';
                    echo 'Sample password format detected. Manual review recommended.<br>';
                    echo '</div>';
                }
            }
        }
        
        else if ($action === 'migrate') {
            // Step 1: Alter table to support bcrypt passwords
            echo '<div class="info status">Step 1: Altering table structure...</div>';
            
            $alter_query = "ALTER TABLE webuser MODIFY password VARCHAR(255)";
            if ($database->query($alter_query)) {
                echo '<div class="success status">✅ Table structure updated</div>';
            } else {
                echo '<div class="error status">❌ Failed to alter table: ' . $database->error . '</div>';
                exit;
            }
            
            // Step 2: Fetch all users
            echo '<div class="info status">Step 2: Fetching user data...</div>';
            
            $stmt = $database->prepare("SELECT id, email, password FROM webuser");
            $stmt->execute();
            $result = $stmt->get_result();
            
            $total = 0;
            $migrated = 0;
            $skipped = 0;
            $errors = 0;
            
            // Step 3: Migrate each password
            echo '<div class="info status">Step 3: Migrating passwords...</div>';
            
            while ($user = $result->fetch_assoc()) {
                $total++;
                $pwd = $user['password'];
                
                // Check if already bcrypt
                if (substr($pwd, 0, 4) === '$2y$') {
                    $skipped++;
                    continue;
                }
                
                // Hash the password
                $hashed = password_hash($pwd, PASSWORD_BCRYPT, ['cost' => 12]);
                
                // Update in database
                $update_stmt = $database->prepare("UPDATE webuser SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $hashed, $user['id']);
                
                if ($update_stmt->execute()) {
                    $migrated++;
                } else {
                    $errors++;
                }
                
                $update_stmt->close();
            }
            
            // Display results
            echo '<div class="success status">';
            echo '<h3>✅ Migration Complete!</h3>';
            echo '<table>';
            echo '<tr><th>Metric</th><th>Count</th></tr>';
            echo '<tr><td>Total Users</td><td><strong>' . $total . '</strong></td></tr>';
            echo '<tr><td>Migrated to Bcrypt</td><td><strong style="color: green;">' . $migrated . '</strong></td></tr>';
            echo '<tr><td>Already Bcrypt (Skipped)</td><td><strong style="color: orange;">' . $skipped . '</strong></td></tr>';
            echo '<tr><td>Errors</td><td><strong style="color: red;">' . $errors . '</strong></td></tr>';
            echo '</table>';
            
            if ($errors === 0) {
                echo '<p style="color: green; font-weight: bold;">✅ All passwords successfully migrated!</p>';
            } else {
                echo '<p style="color: red;">⚠️ Some errors occurred during migration. Review above.</p>';
            }
            
            echo '</div>';
        }
        
        else if ($action === 'update_login') {
            // Update login.php to use bcrypt
            echo '<div class="info status">Updating login.php...</div>';
            
            $login_file = 'patient_login.php';
            
            if (file_exists($login_file)) {
                $content = file_get_contents($login_file);
                
                // Check if already updated
                if (strpos($content, 'password_verify') !== false) {
                    echo '<div class="success status">✅ Login file already updated</div>';
                } else {
                    echo '<div class="warning status">⚠️ Manual update needed for login.php</div>';
                    echo '<p>Replace this line:</p>';
                    echo '<div class="code">if ($login_password === md5($password)) {</div>';
                    echo '<p>With this:</p>';
                    echo '<div class="code">if (password_verify($password, $login_password)) {</div>';
                }
            }
        }
    }
    ?>

    <h2>🚀 Migration Steps</h2>
    
    <form method="POST">
        <p><strong>Step 1: Check current password format</strong></p>
        <button type="submit" name="action" value="check">Check Password Format</button>
    </form>

    <hr>

    <form method="POST">
        <p><strong>Step 2: Migrate all passwords to Bcrypt</strong></p>
        <p><em>⚠️ This will modify your database. Make sure you have a backup!</em></p>
        <button type="submit" name="action" value="migrate" onclick="return confirm('Are you sure? This cannot be undone! Make sure you have a backup.');">Start Migration</button>
    </form>

    <hr>

    <form method="POST">
        <p><strong>Step 3: Update login code</strong></p>
        <button type="submit" name="action" value="update_login">Show Login Update Instructions</button>
    </form>

    <hr>

    <h2>📝 Manual Login Code Update</h2>
    <p>After migration, update your login form (patient_login.php, admin login, etc.):</p>
    
    <p><strong>OLD CODE (MD5):</strong></p>
    <div class="code">
if ($password_from_db === md5($_POST['password'])) {<br>
&nbsp;&nbsp;&nbsp;&nbsp;// Login success<br>
}
    </div>

    <p><strong>NEW CODE (Bcrypt):</strong></p>
    <div class="code">
if (password_verify($_POST['password'], $password_from_db)) {<br>
&nbsp;&nbsp;&nbsp;&nbsp;// Login success<br>
}
    </div>

    <hr>

    <h2>✅ Verification</h2>
    <p>After migration, test:</p>
    <ol>
        <li>Try logging in with an existing user account</li>
        <li>Try logging in with a wrong password (should fail)</li>
        <li>Create a new user and verify password works</li>
    </ol>

    <hr>

    <p style="color: #666; font-size: 12px;">
        <strong>Security Note:</strong> Bcrypt is a modern password hashing algorithm that's much more secure than MD5. 
        It uses salting and stretching to make passwords resistant to brute force attacks.
    </p>

</div>

</body>
</html>
