<?php
session_start();
include 'config/connection.php';
/** @var mysqli $database */

$debug_output = '';
$registration_success = false;

// Handle registration with full debugging
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup'])) {
    $name = trim($_POST['signup_name'] ?? '');
    $email = trim($_POST['signup_email'] ?? '');
    $password = trim($_POST['signup_password'] ?? '');
    $confirm_password = trim($_POST['signup_confirm_password'] ?? '');
    $phone = trim($_POST['signup_phone'] ?? '');
    $nic = trim($_POST['signup_nic'] ?? '');
    $dob = $_POST['signup_dob'] ?? '';
    $address = trim($_POST['signup_address'] ?? '');
    
    $debug_output .= "📝 Form Data Received:\n";
    $debug_output .= "  Name: $name\n";
    $debug_output .= "  Email: $email\n";
    $debug_output .= "  Phone: $phone\n";
    $debug_output .= "  NIC: $nic\n";
    $debug_output .= "  DOB: $dob\n";
    $debug_output .= "  Address: $address\n";
    $debug_output .= "  Password Length: " . strlen($password) . "\n\n";
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($phone) || empty($nic) || empty($dob) || empty($address)) {
        $debug_output .= "⚠️ VALIDATION FAILED: Missing fields\n";
        $debug_output .= "   Please fill in all required fields:\n";
        if (empty($name)) $debug_output .= "   ❌ Name is empty\n";
        if (empty($email)) $debug_output .= "   ❌ Email is empty\n";
        if (empty($phone)) $debug_output .= "   ❌ Phone is empty\n";
        if (empty($nic)) $debug_output .= "   ❌ NIC is empty\n";
        if (empty($dob)) $debug_output .= "   ❌ Date of Birth is empty\n";
        if (empty($address)) $debug_output .= "   ❌ Address is empty\n";
        if (empty($password)) $debug_output .= "   ❌ Password is empty\n";
    } elseif (strlen($password) < 6) {
        $debug_output .= "⚠️ VALIDATION FAILED: Password Too Short\n";
        $debug_output .= "   Minimum: 6 characters\n";
        $debug_output .= "   You entered: " . strlen($password) . " characters\n";
        $debug_output .= "   Example: Use 'password123' or 'test1234'\n";
    } elseif ($password !== $confirm_password) {
        $debug_output .= "⚠️ VALIDATION FAILED: Passwords Don't Match\n";
        $debug_output .= "   Password length: " . strlen($password) . "\n";
        $debug_output .= "   Confirm password length: " . strlen($confirm_password) . "\n";
        $debug_output .= "   Make sure both passwords are exactly the same\n";
    } else {
        $debug_output .= "✅ All validation passed\n\n";
        
        // Check if database is connected
        if (!$database) {
            $debug_output .= "❌ DATABASE ERROR: No connection\n";
        } else {
            $debug_output .= "✅ Database connected\n\n";
            
            // Check if email already exists
            $debug_output .= "Checking if email exists...\n";
            $stmt = $database->prepare("SELECT email FROM webuser WHERE email = ?");
            if (!$stmt) {
                $debug_output .= "❌ PREPARE ERROR: " . $database->error . "\n";
            } else {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $debug_output .= "❌ Email already registered\n";
                } else {
                    $debug_output .= "✅ Email is available\n\n";
                    
                    // Insert patient
                    $debug_output .= "Inserting patient record...\n";
                    $sql = "INSERT INTO patient (pemail, pname, ppassword, ptel, pnic, pdob, paddress, pstatus) VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
                    $stmt = $database->prepare($sql);
                    
                    if (!$stmt) {
                        $debug_output .= "❌ PREPARE ERROR: " . $database->error . "\n";
                        $debug_output .= "SQL: $sql\n";
                    } else {
                        $debug_output .= "✅ SQL prepared\n";
                        
                        $bind = $stmt->bind_param("sssssss", $email, $name, $password, $phone, $nic, $dob, $address);
                        if (!$bind) {
                            $debug_output .= "❌ BIND ERROR: " . $stmt->error . "\n";
                        } else {
                            $debug_output .= "✅ Parameters bound\n";
                            
                            $execute = $stmt->execute();
                            if (!$execute) {
                                $debug_output .= "❌ EXECUTE ERROR: " . $stmt->error . "\n";
                            } else {
                                $pid = $database->insert_id;
                                $debug_output .= "✅ PATIENT INSERTED with PID: $pid\n\n";
                                
                                // Insert into webuser
                                $debug_output .= "Inserting webuser record...\n";
                                $usertype = 'p';
                                $stmt_webuser = $database->prepare("INSERT INTO webuser (email, usertype) VALUES (?, ?)");
                                
                                if (!$stmt_webuser) {
                                    $debug_output .= "❌ PREPARE ERROR: " . $database->error . "\n";
                                } else {
                                    $stmt_webuser->bind_param("ss", $email, $usertype);
                                    if ($stmt_webuser->execute()) {
                                        $debug_output .= "✅ WEBUSER INSERTED\n\n";
                                        $debug_output .= "🎉 REGISTRATION SUCCESSFUL!\n";
                                        $registration_success = true;
                                    } else {
                                        $debug_output .= "❌ EXECUTE ERROR: " . $stmt_webuser->error . "\n";
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

// Get recent patients
$recent_patients = $database->query("SELECT pid, pemail, pname, ppassword FROM patient ORDER BY pid DESC LIMIT 10");

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Registration Debug - HMS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        .container { max-width: 1000px; margin: 0 auto; }
        .card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        h1 { color: white; margin-bottom: 2rem; }
        h2 { color: #667eea; border-bottom: 2px solid #667eea; padding-bottom: 0.5rem; margin: 1.5rem 0 1rem 0; }
        .form-group { margin-bottom: 1rem; }
        label { display: block; margin-bottom: 0.5rem; color: #333; font-weight: 600; }
        input, textarea, select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
            font-family: inherit;
            font-size: 1rem;
        }
        input:focus, textarea:focus { outline: none; border-color: #667eea; }
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
        }
        button:hover { transform: translateY(-2px); }
        .debug-output {
            background: #1e1e1e;
            color: #00ff00;
            padding: 1.5rem;
            border-radius: 4px;
            font-family: monospace;
            font-size: 0.9rem;
            white-space: pre-wrap;
            max-height: 400px;
            overflow-y: auto;
            margin: 1rem 0;
            border: 1px solid #333;
        }
        .success-text { color: #22c55e; }
        .error-text { color: #ef4444; }
        table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
        th { background: #667eea; color: white; padding: 0.75rem; text-align: left; }
        td { padding: 0.75rem; border-bottom: 1px solid #e0e0e0; }
        tr:hover { background: #f9f9f9; }
        code { background: #f3f3f3; padding: 0.2rem 0.5rem; border-radius: 3px; font-family: monospace; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Registration Debug</h1>
        
        <div class="card">
            <h2>📝 Register New Patient</h2>
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="signup_name" placeholder="John Doe" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="signup_email" placeholder="john@example.com" required>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="tel" name="signup_phone" placeholder="1234567890" required>
                    </div>
                    <div class="form-group">
                        <label>NIC/ID *</label>
                        <input type="text" name="signup_nic" placeholder="12345678" required>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label>Date of Birth *</label>
                        <input type="date" name="signup_dob" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Address *</label>
                    <textarea name="signup_address" placeholder="Your residential address" rows="2" required></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="signup_password" placeholder="Min. 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password *</label>
                        <input type="password" name="signup_confirm_password" placeholder="Re-enter password" required>
                    </div>
                </div>
                
                <button type="submit" name="signup">📝 Register</button>
            </form>
        </div>
        
        <?php if (!empty($debug_output)): ?>
        <div class="card">
            <h2>🐛 Debug Output</h2>
            <div class="debug-output"><?php echo htmlspecialchars($debug_output); ?></div>
            <?php if ($registration_success): ?>
                <p style="margin-top: 1rem; padding: 1rem; background: #f0fdf4; border-left: 4px solid #22c55e; color: #22c55e; border-radius: 4px;">
                    <strong>✅ SUCCESS!</strong> Patient registered. Check the patient list below to verify.
                </p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <h2>📊 Recent Patients in Database</h2>
            <?php if ($recent_patients->num_rows > 0): ?>
                <table>
                    <tr>
                        <th>PID</th>
                        <th>Email</th>
                        <th>Name</th>
                        <th>Password</th>
                    </tr>
                    <?php while ($p = $recent_patients->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo $p['pid']; ?></strong></td>
                        <td><code><?php echo $p['pemail']; ?></code></td>
                        <td><?php echo $p['pname']; ?></td>
                        <td><code><?php echo $p['ppassword']; ?></code></td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            <?php else: ?>
                <p style="color: #ef4444;">❌ No patients in database</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
