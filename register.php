<?php
session_start();
include 'system/config/database.php';
/** @var mysqli $database */
// include registration helpers (if present)
if (file_exists(__DIR__ . '/features/registration/registration_helpers.php')) {
    include __DIR__ . '/features/registration/registration_helpers.php';

$signupError = '';
$signupSuccess = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup'])) {
    $name = trim($_POST['signup_name'] ?? '');
    $email = trim($_POST['signup_email'] ?? '');
    $password = trim($_POST['signup_password'] ?? '');
    $confirm_password = trim($_POST['signup_confirm_password'] ?? '');
    $phone = trim($_POST['signup_phone'] ?? '');
    $dob = $_POST['signup_dob'] ?? '';
    $address = trim($_POST['signup_address'] ?? '');
    
    error_log("[HMS SIGNUP] Attempt - Email: $email, Name: $name");
    
    if (empty($name) || empty($email) || empty($password) || empty($phone) || empty($dob) || empty($address)) {
        $signupError = "⚠️ WARNING: All fields are required. Please fill in every field.";
        error_log("[HMS SIGNUP] Missing fields");
    } elseif (strlen($password) < 6) {
        $signupError = "⚠️ WARNING: Password must be at least 6 characters. You entered " . strlen($password) . " characters.";
    } elseif ($password !== $confirm_password) {
        $signupError = "⚠️ WARNING: Passwords do not match. Please re-enter both passwords carefully.";
    } else {
        // Check if email exists
        $stmt = $database->prepare("SELECT email FROM webuser WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $signupError = "❌ Email already registered";
        } else {
            // Insert patient record (Patient ID auto-generated, NIC managed by admin)
            $stmt = $database->prepare("INSERT INTO patient (pemail, pname, ppassword, ptel, pdob, paddress, pstatus) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->bind_param("ssssss", $email, $name, $password, $phone, $dob, $address);
            
            if ($stmt->execute()) {
                $pid = $database->insert_id;
                error_log("[HMS SIGNUP] Patient inserted with PID: $pid");
                
                // Insert into webuser
                $usertype = 'p';
                $stmt_webuser = $database->prepare("INSERT INTO webuser (email, usertype) VALUES (?, ?)");
                $stmt_webuser->bind_param("ss", $email, $usertype);
                
                if ($stmt_webuser->execute()) {
                    error_log("[HMS SIGNUP] Webuser created for PID: $pid");
                    
                    // Generate and save QR code
                    $qr_data = "HMS|PID:" . $pid . "|NAME:" . urlencode($name) . "|EMAIL:" . $email;
                    $qr_file = "patient_" . $pid . ".png";
                    $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qr_data);
                    $qr_path = __DIR__ . "/qr_codes/" . $qr_file;
                    
                    if (!is_dir(__DIR__ . "/qr_codes")) {
                        mkdir(__DIR__ . "/qr_codes", 0755, true);
                    }
                    
                    $context = stream_context_create(['http' => ['timeout' => 5]]);
                    $qr_image = @file_get_contents($qr_url, false, $context);
                    if ($qr_image && strlen($qr_image) > 0) {
                        @file_put_contents($qr_path, $qr_image);
                    }
                    
                    $_SESSION['email'] = $email;
                    $_SESSION['usertype'] = 'p';
                    $_SESSION['name'] = $name;
                    $_SESSION['pid'] = $pid;
                    
                    // AUTO: Create queue entry for patient (Option A - Workflow Integration)
                    $today = date('Y-m-d');
                    $queue_check = $database->query("SELECT MAX(queue_number) as max_q FROM queue_management WHERE appointment_date = '$today'");
                    $queue_row = $queue_check->fetch_assoc();
                    $queue_num = ($queue_row['max_q'] ?? 0) + 1;
                    $token = "PID-" . date('ymd') . "-" . str_pad($queue_num, 4, '0', STR_PAD_LEFT);
                    
                    // Use helper if available to avoid duplicate queue_number issues
                    if (function_exists('createQueueEntry')) {
                        $create = createQueueEntry($pid, $today, '', 'General', 'online', 'general', 1);
                        if ($create['success']) {
                            $token = $create['token'];
                            error_log("[HMS SIGNUP] Queue entry created for PID: $pid with token: $token (via helper)");
                        } else {
                            error_log("[HMS SIGNUP] createQueueEntry failed: " . ($create['error'] ?? 'unknown'));
                        }
                    } else {
                        // Insert into queue_management - marks patient as registered and in queue
                        $queue_stmt = $database->prepare("
                            INSERT INTO queue_management 
                            (patient_id, queue_number, queue_type, registration_mode, appointment_date, token_number, status, priority, department)
                            VALUES (?, ?, 'general', 'online', ?, ?, 'waiting', 1, 'General')
                        ");
                        if ($queue_stmt) {
                            $queue_stmt->bind_param("iiss", $pid, $queue_num, $today, $token);
                            $queue_stmt->execute();
                            error_log("[HMS SIGNUP] Queue entry created for PID: $pid with token: $token");
                        }
                    }
                    
                    $signupSuccess = "✅ Account created successfully! Your Queue Token: $token | Redirecting...";
                    error_log("[HMS SIGNUP] Success - PID: $pid, Email: $email, Token: $token");
                    header("Refresh: 2; url=patient/dashboard.php");
                } else {
                    $signupError = "❌ Error creating authentication: " . $stmt_webuser->error;
                    error_log("[HMS SIGNUP] Webuser error: " . $stmt_webuser->error);
                }
            } else {
                $signupError = "❌ Error creating account: " . $stmt->error;
                error_log("[HMS SIGNUP] Insert error: " . $stmt->error);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Hospital Management System</title>
    <link rel="stylesheet" href="css/main.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e88e5 0%, #26c6da 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        .registration-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        h1 { text-align: center; color: #333; margin-bottom: 2rem; }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: #333;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
            box-sizing: border-box;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #1e88e5;
            box-shadow: 0 0 0 3px rgba(30, 136, 229, 0.1);
        }
        button {
            width: 100%;
            padding: 0.75rem;
            background: #1e88e5;
            color: white;
            border: none;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 1rem;
        }
        button:hover { background: #1565c0; }
        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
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
        .back-link {
            text-align: center;
            margin-top: 1rem;
        }
        .back-link a {
            color: #1e88e5;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="registration-container">
        <h1>🏥 Create Patient Account</h1>
        
        <?php if ($signupError): ?>
            <div class="alert alert-danger"><?php echo $signupError; ?></div>
        <?php endif; ?>
        
        <?php if ($signupSuccess): ?>
            <div class="alert alert-success"><?php echo $signupSuccess; ?></div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="signup_name" placeholder="John Doe" required 
                           value="<?php echo isset($_POST['signup_name']) ? htmlspecialchars($_POST['signup_name']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="signup_email" placeholder="john@edoc.com" required
                           value="<?php echo isset($_POST['signup_email']) ? htmlspecialchars($_POST['signup_email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Phone *</label>
                    <input type="tel" name="signup_phone" placeholder="0300123456" required
                           value="<?php echo isset($_POST['signup_phone']) ? htmlspecialchars($_POST['signup_phone']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Date of Birth *</label>
                    <input type="date" name="signup_dob" required
                           value="<?php echo isset($_POST['signup_dob']) ? htmlspecialchars($_POST['signup_dob']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Address *</label>
                    <textarea name="signup_address" placeholder="Your residential address" rows="2" required><?php echo isset($_POST['signup_address']) ? htmlspecialchars($_POST['signup_address']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Password * (Minimum 6 characters)</label>
                    <input type="password" name="signup_password" id="reg_password" placeholder="Min. 6 characters" required oninput="updateRegPasswordStrength()">
                    <small id="reg_password_strength" style="display: block; margin-top: 0.25rem; font-size: 0.85rem; color: #666;"></small>
                </div>
                
                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="signup_confirm_password" id="reg_confirm_password" placeholder="Re-enter password" required oninput="updateRegPasswordMatch()">
                    <small id="reg_password_match" style="display: block; margin-top: 0.25rem; font-size: 0.85rem; color: #666;"></small>
                </div>
                
                <button type="submit" name="signup">Create Account</button>
            </form>
        <?php endif; ?>
        
        <div class="back-link">
            <a href="index.php">← Back to Login</a>
        </div>
    </div>
    
    <script>
        // Real-time password strength check for register page
        function updateRegPasswordStrength() {
            const password = document.getElementById('reg_password').value;
            const strengthDisplay = document.getElementById('reg_password_strength');
            const length = password.length;
            
            if (length === 0) {
                strengthDisplay.innerHTML = '';
            } else if (length < 6) {
                strengthDisplay.innerHTML = '❌ Too short: ' + length + ' characters (need 6+)';
                strengthDisplay.style.color = '#dc3545';
            } else if (length < 10) {
                strengthDisplay.innerHTML = '✅ Acceptable: ' + length + ' characters';
                strengthDisplay.style.color = '#28a745';
            } else {
                strengthDisplay.innerHTML = '✅ Strong: ' + length + ' characters';
                strengthDisplay.style.color = '#28a745';
            }
        }
        
        // Real-time password match check for register page
        function updateRegPasswordMatch() {
            const password = document.getElementById('reg_password').value;
            const confirm = document.getElementById('reg_confirm_password').value;
            const matchDisplay = document.getElementById('reg_password_match');
            
            if (confirm === '') {
                matchDisplay.innerHTML = '';
            } else if (password === confirm) {
                matchDisplay.innerHTML = '✅ Passwords match';
                matchDisplay.style.color = '#28a745';
            } else {
                matchDisplay.innerHTML = '❌ Passwords do not match';
                matchDisplay.style.color = '#dc3545';
            }
        }
    </script>
</body>
</html>
