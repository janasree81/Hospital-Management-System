<?php
session_start();
include 'config/connection.php';
/** @var mysqli $database */

echo "<h1>🔐 Login Debugging Tool</h1><hr>";

// Show current session
echo "<h3>Current Session:</h3>";
if (isset($_SESSION['email'])) {
    echo "<p>✓ Logged in as: " . htmlspecialchars($_SESSION['email']) . " (" . $_SESSION['usertype'] . ")</p>";
} else {
    echo "<p>✗ Not logged in</p>";
}

// Get all patients and their passwords
echo "<h3>📋 Registered Patients:</h3>";
$patients = $database->query("SELECT pid, pemail, ppassword, pname FROM patient ORDER BY pid DESC LIMIT 10");

echo "<table style='width: 100%; border-collapse: collapse; margin: 1rem 0;'>";
echo "<tr style='background: #f0f0f0;'>";
echo "<th style='border: 1px solid #ddd; padding: 0.75rem;'>PID</th>";
echo "<th style='border: 1px solid #ddd; padding: 0.75rem;'>Email</th>";
echo "<th style='border: 1px solid #ddd; padding: 0.75rem;'>Password (Stored)</th>";
echo "<th style='border: 1px solid #ddd; padding: 0.75rem;'>Name</th>";
echo "<th style='border: 1px solid #ddd; padding: 0.75rem;'>Test Login</th>";
echo "</tr>";

while ($row = $patients->fetch_assoc()) {
    echo "<tr>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'>" . $row['pid'] . "</td>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'>" . htmlspecialchars($row['pemail']) . "</td>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'><code style='background: #f0f0f0; padding: 0.25rem;'>" . htmlspecialchars($row['ppassword']) . "</code></td>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'>" . htmlspecialchars($row['pname']) . "</td>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'>";
    echo "<form method='POST' style='display: inline;'>";
    echo "<input type='hidden' name='test_email' value='" . htmlspecialchars($row['pemail']) . "'>";
    echo "<input type='hidden' name='test_password' value='" . htmlspecialchars($row['ppassword']) . "'>";
    echo "<button type='submit' name='test_login' style='background: #1e88e5; color: white; padding: 0.5rem 1rem; border: none; border-radius: 4px; cursor: pointer;'>Test</button>";
    echo "</form>";
    echo "</td>";
    echo "</tr>";
}
echo "</table>";

// Test login if requested
if ($_POST['test_login'] ?? false) {
    $test_email = $_POST['test_email'];
    $test_password = $_POST['test_password'];
    
    echo "<h3>🧪 Testing Login with: " . htmlspecialchars($test_email) . " / " . htmlspecialchars($test_password) . "</h3>";
    
    // Step 1: Check webuser
    echo "<p><strong>Step 1: Checking webuser table...</strong></p>";
    $stmt = $database->prepare("SELECT usertype FROM webuser WHERE email = ?");
    $stmt->bind_param("s", $test_email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $usertype = $user['usertype'];
        echo "✓ Found in webuser: usertype = " . htmlspecialchars($usertype) . "<br>";
        
        if ($usertype == 'p') {
            echo "<p><strong>Step 2: Checking patient credentials...</strong></p>";
            
            // Check what's stored
            $check = $database->prepare("SELECT * FROM patient WHERE pemail = ?");
            $check->bind_param("s", $test_email);
            $check->execute();
            $check_result = $check->get_result();
            
            if ($check_result->num_rows == 1) {
                $patient_data = $check_result->fetch_assoc();
                echo "✓ Patient found<br>";
                echo "  - Stored Password: <code>" . htmlspecialchars($patient_data['ppassword']) . "</code><br>";
                echo "  - Entered Password: <code>" . htmlspecialchars($test_password) . "</code><br>";
                
                if ($patient_data['ppassword'] === $test_password) {
                    echo "✓ Passwords match!<br>";
                } else {
                    echo "✗ Passwords DO NOT match!<br>";
                    echo "  - Stored type: " . gettype($patient_data['ppassword']) . " (length: " . strlen($patient_data['ppassword']) . ")<br>";
                    echo "  - Entered type: " . gettype($test_password) . " (length: " . strlen($test_password) . ")<br>";
                }
            } else {
                echo "✗ Patient not found by email<br>";
            }
            
            // Now do the actual login check like index.php
            echo "<p><strong>Step 3: Running actual login query...</strong></p>";
            $stmt = $database->prepare("SELECT * FROM patient WHERE pemail = ? AND ppassword = ?");
            $stmt->bind_param("ss", $test_email, $test_password);
            $stmt->execute();
            $auth_result = $stmt->get_result();
            
            if ($auth_result->num_rows == 1) {
                $patient = $auth_result->fetch_assoc();
                echo "<p style='color: green; font-weight: bold;'>✓ LOGIN WOULD SUCCEED</p>";
                echo "<p>Patient: " . htmlspecialchars($patient['pname']) . " (PID: " . $patient['pid'] . ")</p>";
            } else {
                echo "<p style='color: red; font-weight: bold;'>✗ LOGIN WOULD FAIL</p>";
                echo "<p>Query found: " . $auth_result->num_rows . " rows</p>";
            }
        }
    } else {
        echo "✗ NOT found in webuser table<br>";
    }
}
?>

<hr>
<h3>📝 Manual Login Test:</h3>
<form method="POST" style='background: #f9f9f9; padding: 1.5rem; border-radius: 4px; max-width: 400px;'>
    <div style='margin-bottom: 1rem;'>
        <label><strong>Email:</strong></label><br>
        <input type='email' name='manual_email' style='width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px;' placeholder='patient@edoc.com' required>
    </div>
    
    <div style='margin-bottom: 1rem;'>
        <label><strong>Password:</strong></label><br>
        <input type='password' name='manual_password' style='width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px;' placeholder='123456' required>
    </div>
    
    <button type='submit' name='manual_test' style='background: #1e88e5; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; width: 100%;'>Test Login</button>
</form>

<?php
if ($_POST['manual_test'] ?? false) {
    $manual_email = trim($_POST['manual_email']);
    $manual_password = trim($_POST['manual_password']);
    
    echo "<hr>";
    echo "<h3>Testing: " . htmlspecialchars($manual_email) . "</h3>";
    
    $stmt = $database->prepare("SELECT usertype FROM webuser WHERE email = ?");
    $stmt->bind_param("s", $manual_email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $usertype = $user['usertype'];
        
        if ($usertype == 'p') {
            $stmt = $database->prepare("SELECT * FROM patient WHERE pemail = ? AND ppassword = ?");
            $stmt->bind_param("ss", $manual_email, $manual_password);
            $stmt->execute();
            $auth_result = $stmt->get_result();
            
            if ($auth_result->num_rows == 1) {
                $patient = $auth_result->fetch_assoc();
                echo "<p style='color: green; background: #efe; padding: 1rem; border-radius: 4px; border-left: 4px solid green;'>";
                echo "✓ <strong>LOGIN SUCCESS</strong><br>";
                echo "Patient: " . htmlspecialchars($patient['pname']) . "<br>";
                echo "PID: " . $patient['pid'];
                echo "</p>";
            } else {
                echo "<p style='color: red; background: #fee; padding: 1rem; border-radius: 4px; border-left: 4px solid red;'>✗ Invalid credentials</p>";
            }
        }
    } else {
        echo "<p style='color: red; background: #fee; padding: 1rem; border-radius: 4px; border-left: 4px solid red;'>✗ Email not found in system</p>";
    }
}
?>
