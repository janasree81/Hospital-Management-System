<?php
session_start();
include 'config/connection.php';
/** @var mysqli $database */

echo "<h1>📋 Full Registration & Login Test</h1><hr>";

$timestamp = time();
$test_email = "fulltest_" . $timestamp . "@edoc.com";
$test_password = "TestPass123";
$test_name = "Test User " . date('H:i:s');
$test_phone = "03001234567";
$test_nic = "NIC001" . substr($timestamp, -4);
$test_dob = "1990-06-15";
$test_address = "123 Test Street";

echo "<h2>Step 1: Register Patient</h2>";
echo "<p><strong>Registration Data:</strong></p>";
echo "<ul>";
echo "<li>Name: " . htmlspecialchars($test_name) . "</li>";
echo "<li>Email: " . htmlspecialchars($test_email) . "</li>";
echo "<li>Password: " . htmlspecialchars($test_password) . "</li>";
echo "<li>Phone: " . htmlspecialchars($test_phone) . "</li>";
echo "</ul>";

// Step 1: INSERT patient
$stmt = $database->prepare("INSERT INTO patient (pemail, pname, ppassword, ptel, pnic, pdob, paddress, pstatus) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
$stmt->bind_param("sssssss", $test_email, $test_name, $test_password, $test_phone, $test_nic, $test_dob, $test_address);

if ($stmt->execute()) {
    $pid = $database->insert_id;
    echo "<p style='color: green;'>✅ Patient inserted with PID: " . $pid . "</p>";
    
    // Step 2: INSERT webuser
    $usertype = 'p';
    $stmt_webuser = $database->prepare("INSERT INTO webuser (email, usertype) VALUES (?, ?)");
    $stmt_webuser->bind_param("ss", $test_email, $usertype);
    
    if ($stmt_webuser->execute()) {
        echo "<p style='color: green;'>✅ Webuser created</p>";
        
        echo "<h2>Step 2: Verify in Database</h2>";
        
        // Verify patient record
        $verify_patient = $database->prepare("SELECT pid, pemail, ppassword, pname FROM patient WHERE pid = ?");
        $verify_patient->bind_param("i", $pid);
        $verify_patient->execute();
        $patient_result = $verify_patient->get_result();
        $patient_data = $patient_result->fetch_assoc();
        
        echo "<p><strong>Patient Table:</strong></p>";
        echo "<ul>";
        echo "<li>PID: " . $patient_data['pid'] . "</li>";
        echo "<li>Email: " . htmlspecialchars($patient_data['pemail']) . "</li>";
        echo "<li>Password (stored): " . htmlspecialchars($patient_data['ppassword']) . "</li>";
        echo "<li>Name: " . htmlspecialchars($patient_data['pname']) . "</li>";
        echo "</ul>";
        
        // Verify webuser
        $verify_webuser = $database->query("SELECT email, usertype FROM webuser WHERE email = '" . $database->escape_string($test_email) . "'");
        $webuser_data = $verify_webuser->fetch_assoc();
        
        echo "<p><strong>Webuser Table:</strong></p>";
        echo "<ul>";
        echo "<li>Email: " . htmlspecialchars($webuser_data['email']) . "</li>";
        echo "<li>Usertype: " . htmlspecialchars($webuser_data['usertype']) . "</li>";
        echo "</ul>";
        
        echo "<h2>Step 3: Simulate Login Process</h2>";
        
        echo "<p><strong>3a. Check webuser table for email:</strong></p>";
        $check_webuser = $database->prepare("SELECT usertype FROM webuser WHERE email = ?");
        $check_webuser->bind_param("s", $test_email);
        $check_webuser->execute();
        $webuser_check = $check_webuser->get_result();
        
        if ($webuser_check->num_rows == 1) {
            echo "✅ Email found in webuser<br>";
            $user_row = $webuser_check->fetch_assoc();
            $found_usertype = $user_row['usertype'];
            echo "   Usertype: " . $found_usertype . "<br>";
            
            if ($found_usertype == 'p') {
                echo "<p><strong>3b. Check patient table with email + password:</strong></p>";
                
                // This is the exact query used in login
                $login_stmt = $database->prepare("SELECT * FROM patient WHERE pemail = ? AND ppassword = ?");
                $login_stmt->bind_param("ss", $test_email, $test_password);
                $login_stmt->execute();
                $login_result = $login_stmt->get_result();
                
                echo "Query: SELECT * FROM patient WHERE pemail = ? AND ppassword = ?<br>";
                echo "Parameters: email='" . htmlspecialchars($test_email) . "' password='" . htmlspecialchars($test_password) . "'<br>";
                echo "Result rows: " . $login_result->num_rows . "<br>";
                
                if ($login_result->num_rows == 1) {
                    $login_patient = $login_result->fetch_assoc();
                    echo "<p style='background: #efe; padding: 1rem; border-radius: 4px; border-left: 4px solid green; color: green;'>";
                    echo "✅ <strong>LOGIN WOULD SUCCESS</strong><br>";
                    echo "Patient: " . htmlspecialchars($login_patient['pname']) . " (PID: " . $login_patient['pid'] . ")";
                    echo "</p>";
                } else {
                    echo "<p style='background: #fee; padding: 1rem; border-radius: 4px; border-left: 4px solid red; color: red;'>";
                    echo "❌ <strong>LOGIN WOULD FAIL</strong><br>";
                    echo "No rows returned from query";
                    echo "</p>";
                    
                    // Debug
                    echo "<p><strong>Debug: Check email only</strong></p>";
                    $email_only = $database->prepare("SELECT * FROM patient WHERE pemail = ?");
                    $email_only->bind_param("s", $test_email);
                    $email_only->execute();
                    $email_result = $email_only->get_result();
                    
                    if ($email_result->num_rows > 0) {
                        $email_row = $email_result->fetch_assoc();
                        echo "Email exists, checking password:<br>";
                        echo "  Stored: '" . htmlspecialchars($email_row['ppassword']) . "'<br>";
                        echo "  Entered: '" . htmlspecialchars($test_password) . "'<br>";
                        echo "  Match: " . ($email_row['ppassword'] === $test_password ? "YES ✅" : "NO ❌") . "<br>";
                        echo "  Stored Type: " . gettype($email_row['ppassword']) . " (len: " . strlen($email_row['ppassword']) . ")<br>";
                        echo "  Entered Type: " . gettype($test_password) . " (len: " . strlen($test_password) . ")<br>";
                    }
                }
            }
        } else {
            echo "❌ Email NOT found in webuser table<br>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Webuser insert failed: " . $stmt_webuser->error . "</p>";
    }
    
} else {
    echo "<p style='color: red;'>❌ Patient insert failed: " . $stmt->error . "</p>";
}

echo "<hr>";
echo "<p><strong>Conclusion:</strong> If Step 3b shows '❌ LOGIN WOULD FAIL', there's an issue with the login query or data storage.</p>";
?>
