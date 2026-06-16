<?php
session_start();
include 'config/connection.php';
/** @var mysqli $database */

$test_email = '';
$test_password = '';
$results = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $test_email = trim($_POST['test_email'] ?? '');
    $test_password = trim($_POST['test_password'] ?? '');
    
    if (!empty($test_email) && !empty($test_password)) {
        $results['email_entered'] = $test_email;
        $results['password_entered'] = $test_password;
        
        // Step 1: Check webuser table
        $stmt = $database->prepare("SELECT email, usertype FROM webuser WHERE email = ?");
        $stmt->bind_param("s", $test_email);
        $stmt->execute();
        $webuser_result = $stmt->get_result();
        
        $results['webuser_found'] = $webuser_result->num_rows;
        if ($webuser_result->num_rows > 0) {
            $webuser = $webuser_result->fetch_assoc();
            $results['usertype'] = $webuser['usertype'];
        }
        
        // Step 2: Check all patients with this email
        $stmt = $database->prepare("SELECT pid, pemail, pname, ppassword, pstatus FROM patient WHERE pemail = ?");
        $stmt->bind_param("s", $test_email);
        $stmt->execute();
        $patient_check = $stmt->get_result();
        
        $results['patients_with_email_count'] = $patient_check->num_rows;
        $results['patients_with_email'] = [];
        
        while ($row = $patient_check->fetch_assoc()) {
            $results['patients_with_email'][] = [
                'pid' => $row['pid'],
                'email' => $row['pemail'],
                'name' => $row['pname'],
                'stored_password' => $row['ppassword'],
                'password_match' => ($row['ppassword'] === $test_password) ? 'YES ✅' : 'NO ❌',
                'status' => $row['pstatus']
            ];
        }
        
        // Step 3: Try the actual login query
        $stmt = $database->prepare("SELECT pid, pname, pemail, ppassword, pstatus FROM patient WHERE pemail = ? AND ppassword = ?");
        $stmt->bind_param("ss", $test_email, $test_password);
        $stmt->execute();
        $login_result = $stmt->get_result();
        
        $results['login_query_match'] = $login_result->num_rows;
        if ($login_result->num_rows > 0) {
            $patient = $login_result->fetch_assoc();
            $results['login_success'] = true;
            $results['patient_data'] = $patient;
        } else {
            $results['login_success'] = false;
        }
    }
}

// Get latest 20 patients for reference
$all_patients = $database->query("
    SELECT p.pid, p.pemail, p.pname, p.ppassword, p.pstatus,
           (SELECT COUNT(*) FROM webuser WHERE email = p.pemail) as has_webuser
    FROM patient p
    ORDER BY p.pid DESC
    LIMIT 20
");

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Login Diagnostic Tool - HMS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        h1 { color: white; margin-bottom: 2rem; }
        h2 { color: #667eea; border-bottom: 2px solid #667eea; padding-bottom: 0.5rem; margin: 1.5rem 0 1rem 0; }
        .form-group {
            margin-bottom: 1rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 600;
        }
        input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
            font-size: 1rem;
            font-family: monospace;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: transform 0.2s;
        }
        button:hover { transform: translateY(-2px); }
        .status-box {
            background: #f0f7ff;
            border-left: 4px solid #667eea;
            padding: 1.5rem;
            margin: 1rem 0;
            border-radius: 4px;
        }
        .status-box.success {
            background: #f0fdf4;
            border-left-color: #22c55e;
        }
        .status-box.error {
            background: #fef2f2;
            border-left-color: #ef4444;
        }
        .step {
            background: #f9f9f9;
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 4px;
            border-left: 4px solid #999;
        }
        .step.success { border-left-color: #22c55e; background: #f0fdf4; }
        .step.error { border-left-color: #ef4444; background: #fef2f2; }
        .step-title { font-weight: 600; margin-bottom: 0.5rem; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
        }
        th {
            background: #667eea;
            color: white;
            padding: 0.75rem;
            text-align: left;
        }
        td {
            padding: 0.75rem;
            border-bottom: 1px solid #e0e0e0;
        }
        tr:hover { background: #f9f9f9; }
        code {
            background: #f3f3f3;
            padding: 0.25rem 0.5rem;
            border-radius: 3px;
            font-family: monospace;
            font-size: 0.9rem;
        }
        .success-text { color: #22c55e; font-weight: bold; }
        .error-text { color: #ef4444; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Login Diagnostic Tool</h1>
        
        <div class="card">
            <h2>Test Login Credentials</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="test_email">Email Address:</label>
                    <input type="email" id="test_email" name="test_email" placeholder="Enter email of newly registered patient" value="<?php echo htmlspecialchars($test_email); ?>">
                </div>
                <div class="form-group">
                    <label for="test_password">Password:</label>
                    <input type="password" id="test_password" name="test_password" placeholder="Enter password" value="<?php echo htmlspecialchars($test_password); ?>">
                </div>
                <button type="submit">🔍 Test Login</button>
            </form>
        </div>
        
        <?php if (!empty($results)): ?>
        <div class="card">
            <h2>📊 Diagnosis Results</h2>
            
            <div class="status-box <?php echo $results['login_success'] ? 'success' : 'error'; ?>">
                <strong>
                    <?php if ($results['login_success']): ?>
                        <span class="success-text">✅ LOGIN WOULD SUCCEED</span>
                    <?php else: ?>
                        <span class="error-text">❌ LOGIN WOULD FAIL</span>
                    <?php endif; ?>
                </strong>
            </div>
            
            <h3>Step-by-Step Analysis:</h3>
            
            <!-- Step 1 -->
            <div class="step <?php echo $results['webuser_found'] > 0 ? 'success' : 'error'; ?>">
                <div class="step-title">
                    <?php echo $results['webuser_found'] > 0 ? '✅ Step 1:' : '❌ Step 1:'; ?>
                    Check Webuser Table
                </div>
                <p>Looking for: <code><?php echo htmlspecialchars($results['email_entered']); ?></code></p>
                <p>Found: <strong><?php echo $results['webuser_found']; ?> record(s)</strong></p>
                <?php if ($results['webuser_found'] > 0): ?>
                    <p>Usertype: <code><?php echo htmlspecialchars($results['usertype']); ?></code></p>
                    <?php if ($results['usertype'] == 'p'): ?>
                        <p style="color: #22c55e;">✅ Usertype is 'p' (patient) - CORRECT</p>
                    <?php else: ?>
                        <p style="color: #ef4444;">❌ Usertype is '<?php echo htmlspecialchars($results['usertype']); ?>' - should be 'p'</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p style="color: #ef4444;"><strong>❌ PROBLEM:</strong> Email not found in webuser table!</p>
                    <p>This means registration didn't create webuser entry.</p>
                <?php endif; ?>
            </div>
            
            <!-- Step 2 -->
            <div class="step <?php echo $results['patients_with_email_count'] > 0 ? 'success' : 'error'; ?>">
                <div class="step-title">
                    <?php echo $results['patients_with_email_count'] > 0 ? '✅ Step 2:' : '❌ Step 2:'; ?>
                    Check Patient Table
                </div>
                <p>Patients with email <code><?php echo htmlspecialchars($results['email_entered']); ?></code>: <strong><?php echo $results['patients_with_email_count']; ?></strong></p>
                
                <?php if ($results['patients_with_email_count'] > 0): ?>
                    <table>
                        <tr>
                            <th>PID</th>
                            <th>Email</th>
                            <th>Name</th>
                            <th>Stored Password</th>
                            <th>Entered Password</th>
                            <th>Match?</th>
                        </tr>
                        <?php foreach ($results['patients_with_email'] as $p): ?>
                        <tr>
                            <td><strong><?php echo $p['pid']; ?></strong></td>
                            <td><code><?php echo htmlspecialchars($p['email']); ?></code></td>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td><code><?php echo htmlspecialchars($p['stored_password']); ?></code></td>
                            <td><code><?php echo htmlspecialchars($results['password_entered']); ?></code></td>
                            <td>
                                <?php if ($p['password_match'] === 'YES ✅'): ?>
                                    <span class="success-text">✅ YES</span>
                                <?php else: ?>
                                    <span class="error-text">❌ NO</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p style="color: #ef4444;"><strong>❌ PROBLEM:</strong> No patient found with this email!</p>
                    <p>The registration didn't save the patient to the database.</p>
                <?php endif; ?>
            </div>
            
            <!-- Step 3 -->
            <div class="step <?php echo $results['login_query_match'] > 0 ? 'success' : 'error'; ?>">
                <div class="step-title">
                    <?php echo $results['login_query_match'] > 0 ? '✅ Step 3:' : '❌ Step 3:'; ?>
                    Authenticate (Email + Password)
                </div>
                <p>Query: <code>SELECT * FROM patient WHERE pemail = ? AND ppassword = ?</code></p>
                <p>Match found: <strong><?php echo $results['login_query_match']; ?></strong></p>
                
                <?php if ($results['login_query_match'] > 0): ?>
                    <p style="color: #22c55e;">✅ Credentials are correct - login should work!</p>
                <?php else: ?>
                    <p style="color: #ef4444;">❌ Credentials don't match - login will fail</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <h2>📋 Recently Registered Patients</h2>
            <?php if ($all_patients->num_rows > 0): ?>
                <table>
                    <tr>
                        <th>PID</th>
                        <th>Email</th>
                        <th>Name</th>
                        <th>Password</th>
                        <th>In Webuser?</th>
                        <th>Status</th>
                    </tr>
                    <?php while ($p = $all_patients->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo $p['pid']; ?></strong></td>
                        <td><code><?php echo htmlspecialchars($p['pemail']); ?></code></td>
                        <td><?php echo htmlspecialchars($p['pname']); ?></td>
                        <td><code><?php echo htmlspecialchars($p['ppassword']); ?></code></td>
                        <td>
                            <?php if ($p['has_webuser'] == 1): ?>
                                <span class="success-text">✅ Yes</span>
                            <?php else: ?>
                                <span class="error-text">❌ No</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $p['pstatus'] == 1 ? '✅ Active' : '❌ Inactive'; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            <?php else: ?>
                <p style="color: #ef4444;">❌ No patients registered yet</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
