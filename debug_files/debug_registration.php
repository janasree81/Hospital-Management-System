<?php
// Debug: Test patient registration
session_start();
include 'config/connection.php';
/** @var mysqli $database */

// Test data
$test_email = "debugtest" . time() . "@edoc.com";
$test_name = "Debug Test";
$test_password = "123456";
$test_phone = "1112223333";
$test_nic = "11112222";
$test_dob = "2000-01-01";
$test_address = "Debug Address";

echo "<h1>Patient Registration Debug Test</h1>";
echo "<pre>";

// Test 1: Database connection
echo "\n[TEST 1] Database Connection: ";
if ($database->ping()) {
    echo "✅ OK\n";
} else {
    echo "❌ FAILED: " . $database->error . "\n";
}

// Test 2: Check if email exists in webuser
echo "\n[TEST 2] Check Email in Webuser: ";
$stmt = $database->prepare("SELECT email FROM webuser WHERE email = ?");
$stmt->bind_param("s", $test_email);
$stmt->execute();
$result = $stmt->get_result();
echo ($result->num_rows == 0) ? "✅ Email available\n" : "❌ Email already exists\n";

// Test 3: Insert patient record
echo "\n[TEST 3] Insert Patient Record: ";
$stmt = $database->prepare("INSERT INTO patient (pemail, pname, ppassword, ptel, pnic, pdob, paddress, pstatus) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
if (!$stmt) {
    echo "❌ FAILED: " . $database->error . "\n";
} else {
    $stmt->bind_param("sssssss", $test_email, $test_name, $test_password, $test_phone, $test_nic, $test_dob, $test_address);
    if ($stmt->execute()) {
        $pid = $database->insert_id;
        echo "✅ OK (PID: $pid)\n";
        
        // Test 4: Insert webuser record
        echo "\n[TEST 4] Insert Webuser Record: ";
        $usertype = 'p';
        $stmt_webuser = $database->prepare("INSERT INTO webuser (email, usertype) VALUES (?, ?)");
        if (!$stmt_webuser) {
            echo "❌ FAILED: " . $database->error . "\n";
        } else {
            $stmt_webuser->bind_param("ss", $test_email, $usertype);
            if ($stmt_webuser->execute()) {
                echo "✅ OK\n";
                
                // Test 5: Verify data in database
                echo "\n[TEST 5] Verify Patient Data: ";
                $verify = $database->query("SELECT * FROM patient WHERE pid = $pid");
                $patient = $verify->fetch_assoc();
                if ($patient) {
                    echo "✅ Patient found\n";
                    echo "  - Name: " . $patient['pname'] . "\n";
                    echo "  - Email: " . $patient['pemail'] . "\n";
                } else {
                    echo "❌ Patient not found\n";
                }
                
            } else {
                echo "❌ FAILED: " . $stmt_webuser->error . "\n";
            }
        }
    } else {
        echo "❌ FAILED: " . $stmt->error . "\n";
    }
}

echo "\n</pre>";
echo "<hr>";
echo "<a href='index.php'>← Back to Login</a>";
?>
