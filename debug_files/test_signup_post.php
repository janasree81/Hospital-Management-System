<?php
session_start();

// Test if we can successfully POST data and register a patient
echo "<h2>📋 Patient Registration POST Test</h2>";
echo "<hr>";

include 'config/connection.php';
/** @var mysqli $database */

// Simulate form submission
$_POST['signup'] = '1';
$_POST['signup_name'] = 'Test Patient ' . date('H:i:s');
$_POST['signup_email'] = 'test' . time() . '@edoc.com';
$_POST['signup_password'] = '123456';
$_POST['signup_confirm_password'] = '123456';
$_POST['signup_phone'] = '0300123456';
$_POST['signup_nic'] = '123456789';
$_POST['signup_dob'] = '1990-01-15';
$_POST['signup_address'] = 'Test Address, City';
$_SERVER['REQUEST_METHOD'] = 'POST';

echo "<p><strong>Simulated POST Data:</strong></p>";
echo "<pre>";
echo "Name: " . $_POST['signup_name'] . "\n";
echo "Email: " . $_POST['signup_email'] . "\n";
echo "Phone: " . $_POST['signup_phone'] . "\n";
echo "</pre>";

// Include database connection
include 'config/database.php';

echo "<p><strong>Processing Signup...</strong></p>";

// Run the same logic as index.php
$name = trim($_POST['signup_name'] ?? '');
$email = trim($_POST['signup_email'] ?? '');
$password = trim($_POST['signup_password'] ?? '');
$confirm_password = trim($_POST['signup_confirm_password'] ?? '');
$phone = trim($_POST['signup_phone'] ?? '');
$nic = trim($_POST['signup_nic'] ?? '');
$dob = $_POST['signup_dob'] ?? '';
$address = trim($_POST['signup_address'] ?? '');

echo "✅ Data extracted from \$_POST<br>";

if (empty($name) || empty($email) || empty($password) || empty($phone) || empty($nic) || empty($dob) || empty($address)) {
    echo "❌ ERROR: Missing fields<br>";
    exit;
}
echo "✅ All fields present<br>";

if ($password !== $confirm_password) {
    echo "❌ ERROR: Passwords don't match<br>";
    exit;
}
echo "✅ Passwords match<br>";

if (strlen($password) < 6) {
    echo "❌ ERROR: Password too short<br>";
    exit;
}
echo "✅ Password length OK<br>";

// Check if email exists
$stmt = $database->prepare("SELECT email FROM webuser WHERE email = ?");
if (!$stmt) {
    echo "❌ ERROR preparing statement: " . $database->error . "<br>";
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "❌ ERROR: Email already registered<br>";
    exit;
}
echo "✅ Email available<br>";

// Insert patient record
echo "<br><strong>Inserting patient record...</strong><br>";
$stmt = $database->prepare("INSERT INTO patient (pemail, pname, ppassword, ptel, pnic, pdob, paddress, pstatus) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");

if (!$stmt) {
    echo "❌ ERROR preparing insert statement: " . $database->error . "<br>";
    exit;
}

$stmt->bind_param("sssssss", $email, $name, $password, $phone, $nic, $dob, $address);

if ($stmt->execute()) {
    $pid = $database->insert_id;
    echo "✅ Patient record inserted (PID: $pid)<br>";
    
    // Insert into webuser
    echo "<br><strong>Creating webuser record...</strong><br>";
    $usertype = 'p';
    $stmt_webuser = $database->prepare("INSERT INTO webuser (email, usertype) VALUES (?, ?)");
    
    if (!$stmt_webuser) {
        echo "❌ ERROR preparing webuser statement: " . $database->error . "<br>";
    } else {
        $stmt_webuser->bind_param("ss", $email, $usertype);
        
        if ($stmt_webuser->execute()) {
            echo "✅ Webuser record inserted<br>";
            
            // Verify data
            echo "<br><strong>Verifying data in database...</strong><br>";
            $verify = $database->prepare("SELECT pid, pname, pemail FROM patient WHERE pid = ?");
            $verify->bind_param("i", $pid);
            $verify->execute();
            $verify_result = $verify->get_result();
            
            if ($verify_result->num_rows > 0) {
                $patient_data = $verify_result->fetch_assoc();
                echo "✅ Patient verified in database:<br>";
                echo "  - PID: " . $patient_data['pid'] . "<br>";
                echo "  - Name: " . $patient_data['pname'] . "<br>";
                echo "  - Email: " . $patient_data['pemail'] . "<br>";
                
                echo "<br><strong style='color: green;'>SUCCESS: Patient registration completed!</strong><br>";
                echo "<p><a href='index.php'>Try logging in now</a> with email: " . htmlspecialchars($email) . " and password: 123456</p>";
            } else {
                echo "❌ ERROR: Patient not found after insert<br>";
            }
        } else {
            echo "❌ ERROR inserting webuser: " . $stmt_webuser->error . "<br>";
        }
    }
} else {
    echo "❌ ERROR: " . $stmt->error . "<br>";
}
?>
