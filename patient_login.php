<?php
session_start();
include 'system/config/connection.php';
/** @var mysqli $database */

$loginError = '';
$loginSuccess = '';

// Handle Login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['login_email'] ?? '');
    $password = trim($_POST['login_password'] ?? '');
    
    error_log("[LOGIN] Attempt - Email: $email, Password: $password");
    
    if (empty($email) || empty($password)) {
        $loginError = "❌ Email and password are required";
    } else {
        // Check in webuser table
        $stmt = $database->prepare("SELECT usertype FROM webuser WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        error_log("[LOGIN] Webuser found: " . $result->num_rows);
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            $usertype = $user['usertype'];
            
            error_log("[LOGIN] Usertype: $usertype");
            
            if ($usertype == 'p') {
                // First check all patients with this email
                $check_stmt = $database->prepare("SELECT * FROM patient WHERE pemail = ?");
                $check_stmt->bind_param("s", $email);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                error_log("[LOGIN] Patients with email $email: " . $check_result->num_rows);
                
                while ($check_row = $check_result->fetch_assoc()) {
                    error_log("[LOGIN] Found patient - PID: " . $check_row['pid'] . ", Name: " . $check_row['pname'] . ", Stored Pass: " . $check_row['ppassword']);
                }
                
                // Now try to authenticate
                $stmt = $database->prepare("SELECT * FROM patient WHERE pemail = ? AND ppassword = ?");
                $stmt->bind_param("ss", $email, $password);
                $stmt->execute();
                $auth_result = $stmt->get_result();
                
                error_log("[LOGIN] Auth query result: " . $auth_result->num_rows);
                
                if ($auth_result->num_rows == 1) {
                    $patient = $auth_result->fetch_assoc();
                    $_SESSION['email'] = $email;
                    $_SESSION['usertype'] = 'p';
                    $_SESSION['name'] = $patient['pname'];
                    $_SESSION['pid'] = $patient['pid'];
                    
                    error_log("[LOGIN] ✅ SUCCESS - PID: " . $patient['pid']);
                    
                    // Success - redirect
                    $loginSuccess = "✅ Login successful! Redirecting...";
                    header("Refresh: 2; url=patient/dashboard.php");
                } else {
                    $loginError = "❌ Invalid email or password (password mismatch)";
                    error_log("[LOGIN] ❌ Password mismatch");
                }
            } else {
                $loginError = "❌ This is not a patient account (usertype: " . htmlspecialchars($usertype) . ")";
                error_log("[LOGIN] ❌ Not a patient account - usertype: $usertype");
            }
        } else {
            $loginError = "❌ Email not found in webuser table";
            error_log("[LOGIN] ❌ Email not found in webuser");
        }
    }
}

// If already logged in
if (isset($_SESSION['email']) && $_SESSION['usertype'] == 'p') {
    header("Location: patient/dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Login - HMS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .login-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 450px;
            padding: 2.5rem;
        }
        
        h1 {
            text-align: center;
            color: #667eea;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
        }
        
        .subtitle {
            text-align: center;
            color: #999;
            margin-bottom: 2rem;
            font-size: 0.95rem;
        }
        
        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 6px;
            font-weight: 500;
        }
        
        .alert-danger {
            background: #fee;
            color: #c33;
            border-left: 4px solid #c33;
        }
        
        .alert-success {
            background: #efe;
            color: #3c3;
            border-left: 4px solid #3c3;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        input {
            width: 100%;
            padding: 0.85rem;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 1rem;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        button {
            width: 100%;
            padding: 0.85rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            margin-top: 0.5rem;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .links {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e0e0e0;
        }
        
        .links a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .links a:hover {
            text-decoration: underline;
        }
        
        .demo-info {
            background: #f0f7ff;
            border-left: 4px solid #667eea;
            padding: 1rem;
            margin-top: 1.5rem;
            border-radius: 4px;
            font-size: 0.9rem;
            color: #333;
        }
        
        .demo-info strong {
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h1>🏥 HMS</h1>
        <p class="subtitle">Hospital Management System - Patient Login</p>
        
        <?php if ($loginSuccess): ?>
            <div class="alert alert-success"><?php echo $loginSuccess; ?></div>
        <?php endif; ?>
        
        <?php if ($loginError): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($loginError); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="login_email">Email Address</label>
                <input type="email" id="login_email" name="login_email" placeholder="Enter your email" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="login_password">Password</label>
                <input type="password" id="login_password" name="login_password" placeholder="Enter your password" required>
            </div>
            
            <button type="submit" name="login">🔐 Login</button>
        </form>
        
        <div class="links">
            <p><a href="register.php">📝 Don't have an account? Register here</a></p>
            <p><a href="index.php">← Back to main login page</a></p>
        </div>
        
        <div class="demo-info">
            <strong>Demo Account:</strong><br>
            Email: <code>jana@edoc.com</code><br>
            Password: <code>123</code>
        </div>
    </div>
</body>
</html>
