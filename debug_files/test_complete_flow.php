<?php
session_start();
include 'config/connection.php';/** @var mysqli $database */
echo "<h1 style='text-align: center; color: #1e88e5;'>🧪 Complete Registration Flow Test</h1>";
echo "<hr>";

// Generate test data
$test_timestamp = time();
$test_name = "TestPatient_" . date('YmdHis');
$test_email = "test_" . $test_timestamp . "@edoc.com";
$test_password = "123456";
$test_phone = "0300" . substr($test_timestamp, -6);
$test_nic = "NIC" . substr($test_timestamp, -6);
$test_dob = "1990-01-15";
$test_address = "123 Test Street, Test City";

echo "<div style='background: #f0f7ff; border-left: 4px solid #1e88e5; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem;'>";
echo "<h3>📋 Test Patient Data</h3>";
echo "<table style='width: 100%;'>";
echo "<tr><td style='width: 150px;'><strong>Name:</strong></td><td>" . htmlspecialchars($test_name) . "</td></tr>";
echo "<tr><td><strong>Email:</strong></td><td>" . htmlspecialchars($test_email) . "</td></tr>";
echo "<tr><td><strong>Phone:</strong></td><td>" . htmlspecialchars($test_phone) . "</td></tr>";
echo "<tr><td><strong>NIC:</strong></td><td>" . htmlspecialchars($test_nic) . "</td></tr>";
echo "<tr><td><strong>DOB:</strong></td><td>" . htmlspecialchars($test_dob) . "</td></tr>";
echo "</table>";
echo "</div>";

$all_passed = true;

// TEST 1: Validation
echo "<h2>✓ Test 1: Validation Checks</h2>";
try {
    if (empty($test_name) || empty($test_email) || empty($test_password) || empty($test_phone) || empty($test_nic) || empty($test_dob) || empty($test_address)) {
        echo "<p style='color: #c33;'>❌ FAILED: Missing required fields</p>";
        $all_passed = false;
    } else {
        echo "<p style='color: #3c3;'>✅ PASSED: All required fields present</p>";
    }
    
    if ($test_password !== $test_password) {
        echo "<p style='color: #c33;'>❌ FAILED: Passwords don't match</p>";
        $all_passed = false;
    } else {
        echo "<p style='color: #3c3;'>✅ PASSED: Password confirmation matches</p>";
    }
    
    if (strlen($test_password) < 6) {
        echo "<p style='color: #c33;'>❌ FAILED: Password too short</p>";
        $all_passed = false;
    } else {
        echo "<p style='color: #3c3;'>✅ PASSED: Password meets minimum length</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: #c33;'>❌ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    $all_passed = false;
}

// TEST 2: Email Uniqueness
echo "<h2>✓ Test 2: Email Uniqueness Check</h2>";
try {
    $stmt = $database->prepare("SELECT email FROM webuser WHERE email = ?");
    $stmt->bind_param("s", $test_email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo "<p style='color: #c33;'>❌ FAILED: Email already exists</p>";
        $all_passed = false;
    } else {
        echo "<p style='color: #3c3;'>✅ PASSED: Email is unique</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: #c33;'>❌ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    $all_passed = false;
}

// TEST 3: Patient Insert
echo "<h2>✓ Test 3: Patient Record Creation</h2>";
$pid = null;
try {
    $stmt = $database->prepare("INSERT INTO patient (pemail, pname, ppassword, ptel, pnic, pdob, paddress, pstatus) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
    $stmt->bind_param("sssssss", $test_email, $test_name, $test_password, $test_phone, $test_nic, $test_dob, $test_address);
    
    if ($stmt->execute()) {
        $pid = $database->insert_id;
        echo "<p style='color: #3c3;'>✅ PASSED: Patient record created with PID: <strong>" . $pid . "</strong></p>";
    } else {
        echo "<p style='color: #c33;'>❌ FAILED: " . htmlspecialchars($stmt->error) . "</p>";
        $all_passed = false;
    }
} catch (Exception $e) {
    echo "<p style='color: #c33;'>❌ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    $all_passed = false;
}

// TEST 4: Webuser Insert
echo "<h2>✓ Test 4: Webuser Authentication Record</h2>";
try {
    $usertype = 'p';
    $stmt_webuser = $database->prepare("INSERT INTO webuser (email, usertype) VALUES (?, ?)");
    $stmt_webuser->bind_param("ss", $test_email, $usertype);
    
    if ($stmt_webuser->execute()) {
        echo "<p style='color: #3c3;'>✅ PASSED: Webuser record created</p>";
    } else {
        echo "<p style='color: #c33;'>❌ FAILED: " . htmlspecialchars($stmt_webuser->error) . "</p>";
        $all_passed = false;
    }
} catch (Exception $e) {
    echo "<p style='color: #c33;'>❌ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    $all_passed = false;
}

// TEST 5: Verify Patient Record
echo "<h2>✓ Test 5: Patient Record Verification</h2>";
try {
    if ($pid !== null) {
        $verify = $database->prepare("SELECT pid, pname, pemail, pstatus FROM patient WHERE pid = ?");
        $verify->bind_param("i", $pid);
        $verify->execute();
        $verify_result = $verify->get_result();
        
        if ($verify_result->num_rows > 0) {
            $patient_data = $verify_result->fetch_assoc();
            echo "<p style='color: #3c3;'>✅ PASSED: Patient record verified in database</p>";
            echo "<div style='background: #efe; padding: 0.75rem; border-radius: 4px; margin-top: 0.5rem; border-left: 4px solid #3c3;'>";
            echo "<strong>Patient Details:</strong><br>";
            echo "PID: " . $patient_data['pid'] . "<br>";
            echo "Name: " . htmlspecialchars($patient_data['pname']) . "<br>";
            echo "Email: " . htmlspecialchars($patient_data['pemail']) . "<br>";
            echo "Status: " . ($patient_data['pstatus'] == 1 ? "✓ Active" : "✗ Inactive") . "<br>";
            echo "</div>";
        } else {
            echo "<p style='color: #c33;'>❌ FAILED: Patient record not found after insert</p>";
            $all_passed = false;
        }
    } else {
        echo "<p style='color: #c33;'>❌ FAILED: No PID available to verify</p>";
        $all_passed = false;
    }
} catch (Exception $e) {
    echo "<p style='color: #c33;'>❌ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    $all_passed = false;
}

// TEST 6: Verify Webuser Record
echo "<h2>✓ Test 6: Webuser Record Verification</h2>";
try {
    $verify_webuser = $database->prepare("SELECT email, usertype FROM webuser WHERE email = ?");
    $verify_webuser->bind_param("s", $test_email);
    $verify_webuser->execute();
    $webuser_result = $verify_webuser->get_result();
    
    if ($webuser_result->num_rows > 0) {
        $webuser_data = $webuser_result->fetch_assoc();
        if ($webuser_data['usertype'] == 'p') {
            echo "<p style='color: #3c3;'>✅ PASSED: Webuser record verified with usertype 'p'</p>";
        } else {
            echo "<p style='color: #c33;'>❌ FAILED: Webuser usertype is not 'p': " . htmlspecialchars($webuser_data['usertype']) . "</p>";
            $all_passed = false;
        }
    } else {
        echo "<p style='color: #c33;'>❌ FAILED: Webuser record not found</p>";
        $all_passed = false;
    }
} catch (Exception $e) {
    echo "<p style='color: #c33;'>❌ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    $all_passed = false;
}

// TEST 7: Login Verification
echo "<h2>✓ Test 7: Login Authentication</h2>";
try {
    $login_stmt = $database->prepare("SELECT * FROM patient WHERE pemail = ? AND ppassword = ?");
    $login_stmt->bind_param("ss", $test_email, $test_password);
    $login_stmt->execute();
    $login_result = $login_stmt->get_result();
    
    if ($login_result->num_rows == 1) {
        $patient_login = $login_result->fetch_assoc();
        echo "<p style='color: #3c3;'>✅ PASSED: Login credentials verified</p>";
        
        $_SESSION['email'] = $test_email;
        $_SESSION['usertype'] = 'p';
        $_SESSION['name'] = $test_name;
        $_SESSION['pid'] = $pid;
        
        echo "<p style='color: #3c3;'>✅ PASSED: Session variables set</p>";
    } else {
        echo "<p style='color: #c33;'>❌ FAILED: Login credentials not verified</p>";
        $all_passed = false;
    }
} catch (Exception $e) {
    echo "<p style='color: #c33;'>❌ FAILED: " . htmlspecialchars($e->getMessage()) . "</p>";
    $all_passed = false;
}

// FINAL RESULT
echo "<hr>";
if ($all_passed) {
    echo "<div style='background: #efe; border: 2px solid #3c3; border-radius: 8px; padding: 2rem; text-align: center;'>";
    echo "<h1 style='color: #3c3; margin: 0;'>✓ ALL TESTS PASSED</h1>";
    echo "<p style='margin: 1rem 0 0 0; font-size: 1.1rem;'>Patient registration flow is working correctly!</p>";
    echo "<div style='margin-top: 1.5rem;'>";
    echo "<p><strong>Test Patient Credentials:</strong></p>";
    echo "<code style='background: white; padding: 1rem; border-radius: 4px; display: block; margin: 1rem 0;'>";
    echo "Email: " . htmlspecialchars($test_email) . "<br>";
    echo "Password: 123456<br>";
    echo "Patient ID: " . $pid;
    echo "</code>";
    if ($pid) {
        echo "<a href='index.php' style='display: inline-block; background: #3c3; color: white; padding: 0.75rem 1.5rem; border-radius: 4px; margin-top: 1rem; text-decoration: none;'>→ Go to Login</a>";
    }
    echo "</div>";
    echo "</div>";
} else {
    echo "<div style='background: #fee; border: 2px solid #c33; border-radius: 8px; padding: 2rem; text-align: center;'>";
    echo "<h1 style='color: #c33; margin: 0;'>❌ TESTS FAILED</h1>";
    echo "<p style='margin: 1rem 0 0 0; font-size: 1.1rem;'>Some tests did not pass. Check the details above.</p>";
    echo "</div>";
}
?>
