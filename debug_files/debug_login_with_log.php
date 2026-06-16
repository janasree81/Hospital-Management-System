<?php
session_start();
include 'config/connection.php';
/** @var mysqli $database */

// Create a log file to capture all steps
$log_file = __DIR__ . '/login_debug.log';
$log_data = date('Y-m-d H:i:s') . " | ";

// Log session start
$log_entry = $log_data . "=== LOGIN DEBUG START ===\n";
file_put_contents($log_file, $log_entry, FILE_APPEND);

// Check if already logged in
if (isset($_SESSION['email'])) {
    file_put_contents($log_file, $log_data . "Already logged in: " . $_SESSION['email'] . "\n", FILE_APPEND);
    header("Location: patient/dashboard.php");
    exit;
}

$loginError = '';

// Handle Login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    file_put_contents($log_file, $log_data . "POST request received\n", FILE_APPEND);
    file_put_contents($log_file, $log_data . "POST keys: " . implode(', ', array_keys($_POST)) . "\n", FILE_APPEND);
    
    if (isset($_POST['login'])) {
        file_put_contents($log_file, $log_data . "Login button detected\n", FILE_APPEND);
        
        $email = trim($_POST['login_email'] ?? '');
        $password = trim($_POST['login_password'] ?? '');
        
        file_put_contents($log_file, $log_data . "Email: " . $email . "\n", FILE_APPEND);
        file_put_contents($log_file, $log_data . "Password length: " . strlen($password) . "\n", FILE_APPEND);
        
        if (empty($email) || empty($password)) {
            $loginError = "Email and password are required";
            file_put_contents($log_file, $log_data . "ERROR: Empty email or password\n", FILE_APPEND);
        } else {
            // Check in webuser table
            file_put_contents($log_file, $log_data . "Checking webuser table...\n", FILE_APPEND);
            
            $stmt = $database->prepare("SELECT usertype FROM webuser WHERE email = ?");
            if (!$stmt) {
                file_put_contents($log_file, $log_data . "ERROR: Failed to prepare webuser query\n", FILE_APPEND);
                $loginError = "Database error";
            } else {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                file_put_contents($log_file, $log_data . "Webuser query result rows: " . $result->num_rows . "\n", FILE_APPEND);
                
                if ($result->num_rows == 1) {
                    $user = $result->fetch_assoc();
                    $usertype = $user['usertype'];
                    
                    file_put_contents($log_file, $log_data . "Found usertype: " . $usertype . "\n", FILE_APPEND);
                    
                    if ($usertype == 'p') {
                        file_put_contents($log_file, $log_data . "Patient login detected\n", FILE_APPEND);
                        
                        $stmt = $database->prepare("SELECT * FROM patient WHERE pemail = ? AND ppassword = ?");
                        if (!$stmt) {
                            file_put_contents($log_file, $log_data . "ERROR: Failed to prepare patient query\n", FILE_APPEND);
                            $loginError = "Database error";
                        } else {
                            $stmt->bind_param("ss", $email, $password);
                            $stmt->execute();
                            $auth_result = $stmt->get_result();
                            
                            file_put_contents($log_file, $log_data . "Patient query result rows: " . $auth_result->num_rows . "\n", FILE_APPEND);
                            
                            if ($auth_result->num_rows == 1) {
                                $patient = $auth_result->fetch_assoc();
                                file_put_contents($log_file, $log_data . "Login successful! PID: " . $patient['pid'] . "\n", FILE_APPEND);
                                
                                $_SESSION['email'] = $email;
                                $_SESSION['usertype'] = 'p';
                                $_SESSION['name'] = $patient['pname'];
                                $_SESSION['pid'] = $patient['pid'];
                                
                                file_put_contents($log_file, $log_data . "Session set, redirecting to dashboard...\n", FILE_APPEND);
                                header("Location: patient/dashboard.php");
                                exit;
                            } else {
                                $loginError = "Invalid email or password";
                                file_put_contents($log_file, $log_data . "ERROR: Patient credentials don't match\n", FILE_APPEND);
                            }
                        }
                    }
                } else {
                    $loginError = "Invalid email or password";
                    file_put_contents($log_file, $log_data . "ERROR: Email not found in webuser\n", FILE_APPEND);
                }
            }
        }
    } else {
        file_put_contents($log_file, $log_data . "ERROR: Login button not clicked\n", FILE_APPEND);
        file_put_contents($log_file, $log_data . "Available POST keys: " . implode(', ', array_keys($_POST)) . "\n", FILE_APPEND);
    }
}

file_put_contents($log_file, $log_data . "=== LOGIN DEBUG END ===\n\n", FILE_APPEND);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login Debug - HMS</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
            background: #f5f5f5;
        }
        h1 { color: #1e88e5; }
        .section {
            background: white;
            padding: 1.5rem;
            margin: 1.5rem 0;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .log {
            background: #000;
            color: #0f0;
            padding: 1rem;
            border-radius: 4px;
            font-family: monospace;
            font-size: 0.85rem;
            max-height: 400px;
            overflow-y: auto;
            margin: 1rem 0;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .form-box {
            background: #f9f9f9;
            padding: 1.5rem;
            border: 2px solid #1e88e5;
            border-radius: 8px;
            margin: 1.5rem 0;
        }
        input, button {
            width: 100%;
            padding: 0.75rem;
            margin: 0.5rem 0;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        button {
            background: #1e88e5;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover {
            background: #1565c0;
        }
        .error {
            background: #fee;
            border-left: 4px solid #c33;
            color: #c33;
            padding: 1rem;
            border-radius: 4px;
            margin: 1rem 0;
        }
        .success {
            background: #efe;
            border-left: 4px solid #3c3;
            color: #3c3;
            padding: 1rem;
            border-radius: 4px;
            margin: 1rem 0;
        }
    </style>
</head>
<body>
    <h1>🔍 Login Debug Page</h1>
    
    <div class="section">
        <h2>Session Status</h2>
        <p><strong>Current Status:</strong> 
            <?php
            if (isset($_SESSION['email'])) {
                echo "<span style='color: green;'>✅ Logged in as " . htmlspecialchars($_SESSION['email']) . "</span>";
            } else {
                echo "<span style='color: red;'>❌ Not logged in</span>";
            }
            ?>
        </p>
        
        <?php if ($loginError): ?>
            <div class="error">
                <strong>❌ Login Error:</strong> <?php echo htmlspecialchars($loginError); ?>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="section">
        <h2>Login Form Test</h2>
        <p>Try logging in with your credentials to see detailed debug information:</p>
        
        <div class="form-box">
            <form method="POST">
                <input type="hidden" name="login_role" value="patient">
                
                <label><strong>Email:</strong></label>
                <input type="email" name="login_email" placeholder="patient@edoc.com" required>
                
                <label><strong>Password:</strong></label>
                <input type="password" name="login_password" placeholder="password" required>
                
                <button type="submit" name="login">Test Login</button>
            </form>
        </div>
    </div>
    
    <div class="section">
        <h2>Debug Log (Last 50 lines)</h2>
        <p>This shows every step of what happened during login attempts:</p>
        
        <div class="log">
<?php
if (file_exists($log_file)) {
    $log_contents = file_get_contents($log_file);
    $lines = array_reverse(explode("\n", $log_contents));
    $recent_lines = array_slice($lines, 0, 50);
    foreach (array_reverse($recent_lines) as $line) {
        if (!empty(trim($line))) {
            echo htmlspecialchars($line) . "\n";
        }
    }
} else {
    echo "Log file not created yet. Try logging in above.";
}
?>
        </div>
    </div>
    
    <div class="section">
        <h2>Demo Accounts</h2>
        <p>Try logging in with these known working accounts:</p>
        
        <div style="background: #f9f9f9; padding: 1rem; border-radius: 4px;">
            <p><strong>Patient Demo:</strong></p>
            <code>Email: jana@edoc.com</code><br>
            <code>Password: 123</code>
        </div>
    </div>
    
    <div class="section">
        <h2>Available Links</h2>
        <p>
            <a href="index.php" style="display: inline-block; background: #1e88e5; color: white; padding: 0.75rem 1.5rem; border-radius: 4px; text-decoration: none;">← Back to Login Page</a>
            <a href="debug_form_submission.php" style="display: inline-block; background: #666; color: white; padding: 0.75rem 1.5rem; border-radius: 4px; text-decoration: none;">Form Debug</a>
            <a href="debug_login_simple.php" style="display: inline-block; background: #666; color: white; padding: 0.75rem 1.5rem; border-radius: 4px; text-decoration: none;">Patient List</a>
        </p>
    </div>
</body>
</html>
