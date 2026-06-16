<?php
// Direct registration test - simulating form submission
session_start();
include 'config/connection.php';
/** @var mysqli $database */

// Clear any previous sessions
$_SESSION = [];

// Simulate a fresh form submission with test data
$test_data = [
    'signup_name' => 'New Patient ' . date('YmdHis'),
    'signup_email' => 'newpat' . time() . '@edoc.com',
    'signup_password' => '123456',
    'signup_confirm_password' => '123456',
    'signup_phone' => '0300123456',
    'signup_nic' => 'NIC123456',
    'signup_dob' => '1990-05-15',
    'signup_address' => 'Test Address, City'
];

echo "<h2>📋 Direct Registration Test</h2>";
echo "<hr>";
echo "<p><strong>Test Data:</strong></p>";
echo "<pre>";
echo "Name: " . $test_data['signup_name'] . "\n";
echo "Email: " . $test_data['signup_email'] . "\n";
echo "Phone: " . $test_data['signup_phone'] . "\n";
echo "</pre>";
echo "<p><strong>Processing...</strong></p>";

// Extract test data
$name = trim($test_data['signup_name']);
$email = trim($test_data['signup_email']);
$password = trim($test_data['signup_password']);
$confirm_password = trim($test_data['signup_confirm_password']);
$phone = trim($test_data['signup_phone']);
$nic = trim($test_data['signup_nic']);
$dob = $test_data['signup_dob'];
$address = trim($test_data['signup_address']);

// Validation
echo "✅ Data extracted<br>";

if (empty($name) || empty($email) || empty($password) || empty($phone) || empty($nic) || empty($dob) || empty($address)) {
    echo "❌ ERROR: Missing fields<br>";
    exit;
}
echo "✅ All required fields present<br>";

if ($password !== $confirm_password) {
    echo "❌ ERROR: Passwords don't match<br>";
    exit;
}
echo "✅ Passwords match<br>";

if (strlen($password) < 6) {
    echo "❌ ERROR: Password too short<br>";
    exit;
}
echo "✅ Password meets length requirement<br>";

// Check if email already exists
echo "<br><strong>Checking email availability...</strong><br>";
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
echo "✅ Email is available<br>";

// Insert patient
echo "<br><strong>Inserting patient record...</strong><br>";
$stmt = $database->prepare("INSERT INTO patient (pemail, pname, ppassword, ptel, pnic, pdob, paddress, pstatus) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
if (!$stmt) {
    echo "❌ ERROR preparing insert statement: " . $database->error . "<br>";
    exit;
}

$stmt->bind_param("sssssss", $email, $name, $password, $phone, $nic, $dob, $address);

if (!$stmt->execute()) {
    echo "❌ ERROR executing insert: " . $stmt->error . "<br>";
    exit;
}

$pid = $database->insert_id;
echo "✅ Patient record inserted with PID: <strong>$pid</strong><br>";

// Insert webuser
echo "<br><strong>Creating webuser record...</strong><br>";
$usertype = 'p';
$stmt_webuser = $database->prepare("INSERT INTO webuser (email, usertype) VALUES (?, ?)");
if (!$stmt_webuser) {
    echo "❌ ERROR preparing webuser statement: " . $database->error . "<br>";
    exit;
}

$stmt_webuser->bind_param("ss", $email, $usertype);
if (!$stmt_webuser->execute()) {
    echo "❌ ERROR inserting webuser: " . $stmt_webuser->error . "<br>";
    exit;
}
echo "✅ Webuser record created<br>";

// Verify patient record in database
echo "<br><strong>Verifying data in database...</strong><br>";
$verify = $database->prepare("SELECT pid, pname, pemail, pstatus FROM patient WHERE pid = ?");
$verify->bind_param("i", $pid);
$verify->execute();
$verify_result = $verify->get_result();

if ($verify_result->num_rows > 0) {
    $patient_data = $verify_result->fetch_assoc();
    echo "✅ Patient verified in database:<br>";
    echo "  - PID: <strong>" . $patient_data['pid'] . "</strong><br>";
    echo "  - Name: <strong>" . htmlspecialchars($patient_data['pname']) . "</strong><br>";
    echo "  - Email: <strong>" . htmlspecialchars($patient_data['pemail']) . "</strong><br>";
    echo "  - Status: <strong>" . $patient_data['pstatus'] . "</strong><br>";
    
    echo "<br><strong style='color: green; font-size: 1.1em;'>✓ SUCCESS: Patient registration completed!</strong><br>";
    echo "<p>The patient can now login with:</p>";
    echo "<ul style='background: #efe; padding: 1rem; border-radius: 4px; border-left: 4px solid #3c3;'>";
    echo "<li><strong>Email:</strong> " . htmlspecialchars($email) . "</li>";
    echo "<li><strong>Password:</strong> 123456</li>";
    echo "</ul>";
    echo "<p><a href='index.php'>← Try logging in</a> | <a href='test_registration.php'>← Run another test</a></p>";
} else {
    echo "❌ ERROR: Patient not found after insert!<br>";
    echo "<p>This suggests the patient was not actually inserted despite the success message.</p>";
}
?>
