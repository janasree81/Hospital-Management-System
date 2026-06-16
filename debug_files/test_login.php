<?php
session_start();
include 'config/connection.php';
/** @var mysqli $database */

// Test login with the newly created patient
$test_email = 'newpat1771083406@edoc.com';
$test_password = '123456';

echo "<h2>🔑 Login Test for New Patient</h2>";
echo "<hr>";
echo "<p><strong>Testing login with:</strong></p>";
echo "<ul>";
echo "<li>Email: <strong>" . htmlspecialchars($test_email) . "</strong></li>";
echo "<li>Password: <strong>123456</strong></li>";
echo "</ul>";
echo "<p><strong>Checking webuser table...</strong></p>";

// Check webuser table
$stmt = $database->prepare("SELECT usertype FROM webuser WHERE email = ?");
$stmt->bind_param("s", $test_email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    echo "✅ User found in webuser table<br>";
    $user = $result->fetch_assoc();
    $usertype = $user['usertype'];
    
    if ($usertype == 'p') {
        echo "✅ User type is 'p' (patient)<br>";
        
        // Check in patient table
        echo "<p><strong>Checking patient credentials...</strong></p>";
        $stmt = $database->prepare("SELECT * FROM patient WHERE pemail = ? AND ppassword = ?");
        $stmt->bind_param("ss", $test_email, $test_password);
        $stmt->execute();
        $auth_result = $stmt->get_result();
        
        if ($auth_result->num_rows == 1) {
            $patient = $auth_result->fetch_assoc();
            echo "✅ Password verified in patient table<br>";
            echo "<br><strong style='color: green; font-size: 1.1em;'>✓ LOGIN SUCCESS!</strong><br>";
            echo "<p>Patient details:</p>";
            echo "<ul style='background: #efe; padding: 1rem; border-radius: 4px; border-left: 4px solid #3c3;'>";
            echo "<li><strong>PID:</strong> " . $patient['pid'] . "</li>";
            echo "<li><strong>Name:</strong> " . htmlspecialchars($patient['pname']) . "</li>";
            echo "<li><strong>Email:</strong> " . htmlspecialchars($patient['pemail']) . "</li>";
            echo "<li><strong>Phone:</strong> " . htmlspecialchars($patient['ptel']) . "</li>";
            echo "<li><strong>Status:</strong> " . ($patient['pstatus'] == 1 ? '✓ Active' : '✗ Inactive') . "</li>";
            echo "</ul>";
            
            // Try to simulate login
            $_SESSION['email'] = $test_email;
            $_SESSION['usertype'] = 'p';
            $_SESSION['name'] = $patient['pname'];
            $_SESSION['pid'] = $patient['pid'];
            
            echo "<p><strong>Session set. <a href='patient/dashboard.php'>Click here to view patient dashboard</a></strong></p>";
        } else {
            echo "❌ Password verification failed<br>";
        }
    } else {
        echo "❌ ERROR: User type is not 'p', it's '" . htmlspecialchars($usertype) . "'<br>";
    }
} else {
    echo "❌ ERROR: User not found in webuser table!<br>";
}
?>
