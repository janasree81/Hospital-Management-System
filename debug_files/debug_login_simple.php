<?php
include 'config/connection.php';
/** @var mysqli $database */

echo "<h2>🔍 Patient Login Query Tester</h2><hr>";

// Get latest registered patient
$latest = $database->query("SELECT pid, pemail, ppassword, pname FROM patient ORDER BY pid DESC LIMIT 1");
$patient = $latest->fetch_assoc();

if ($patient) {
    echo "<h3>Latest Registered Patient (PID: " . $patient['pid'] . ")</h3>";
    echo "<table style='border-collapse: collapse;'>";
    echo "<tr><td style='border: 1px solid #ddd; padding: 0.75rem;'><strong>Email:</strong></td>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'><code>" . htmlspecialchars($patient['pemail']) . "</code></td></tr>";
    echo "<tr><td style='border: 1px solid #ddd; padding: 0.75rem;'><strong>Password (Stored):</strong></td>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'><code>" . htmlspecialchars($patient['ppassword']) . "</code></td></tr>";
    echo "<tr><td style='border: 1px solid #ddd; padding: 0.75rem;'><strong>Name:</strong></td>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'>" . htmlspecialchars($patient['pname']) . "</td></tr>";
    echo "</table>";
    
    echo "<h3>Step-by-Step Login Test:</h3>";
    
    $email = $patient['pemail'];
    $password = $patient['ppassword'];
    
    // Step 1: Check webuser
    echo "<p><strong>1️⃣ Check webuser table for email:</strong></p>";
    $check_webuser = $database->query("SELECT email, usertype FROM webuser WHERE email = '" . $database->escape_string($email) . "'");
    if ($check_webuser->num_rows > 0) {
        $webuser_row = $check_webuser->fetch_assoc();
        echo "✅ Found: email=" . htmlspecialchars($webuser_row['email']) . ", usertype=" . htmlspecialchars($webuser_row['usertype']) . "<br>";
        
        if ($webuser_row['usertype'] == 'p') {
            // Step 2: Check patient table
            echo "<p><strong>2️⃣ Check patient table with email + password:</strong></p>";
            $query = "SELECT pid, pemail, pname FROM patient WHERE pemail = '" . $database->escape_string($email) . "' AND ppassword = '" . $database->escape_string($password) . "'";
            echo "<code style='display: block; background: #f0f0f0; padding: 1rem; margin: 0.5rem 0; border-radius: 4px;'>" . htmlspecialchars($query) . "</code>";
            
            $check_patient = $database->query($query);
            if ($check_patient->num_rows > 0) {
                $patient_row = $check_patient->fetch_assoc();
                echo "✅ LOGIN SUCCESS!<br>";
                echo "Patient PID: " . $patient_row['pid'] . "<br>";
                echo "Patient Name: " . htmlspecialchars($patient_row['pname']) . "<br>";
            } else {
                echo "❌ LOGIN FAILED - No patient found with matching email and password<br>";
                
                // Debug: Check if email exists
                $check_email_only = $database->query("SELECT pid, pemail, ppassword, pname FROM patient WHERE pemail = '" . $database->escape_string($email) . "'");
                if ($check_email_only->num_rows > 0) {
                    $existing = $check_email_only->fetch_assoc();
                    echo "<p style='color: red;'><strong>⚠️ Email found but password doesn't match!</strong></p>";
                    echo "<ul>";
                    echo "<li>Stored Password: <code>" . htmlspecialchars($existing['ppassword']) . "</code></li>";
                    echo "<li>Entered Password: <code>" . htmlspecialchars($password) . "</code></li>";
                    echo "<li>Passwords Match: " . ($existing['ppassword'] === $password ? "✅ YES" : "❌ NO") . "</li>";
                    echo "</ul>";
                } else {
                    echo "<p><strong>⚠️ Email not found in patient table</strong></p>";
                }
            }
        }
    } else {
        echo "❌ Email NOT found in webuser table!<br>";
    }
}

echo "<hr>";
echo "<h3>📊 All Recent Patients:</h3>";
$all_patients = $database->query("SELECT pid, pemail, pname, pstatus FROM patient ORDER BY pid DESC LIMIT 5");
echo "<table style='width: 100%; border-collapse: collapse;'>";
echo "<tr style='background: #f0f0f0;'>";
echo "<th style='border: 1px solid #ddd; padding: 0.75rem;'>PID</th>";
echo "<th style='border: 1px solid #ddd; padding: 0.75rem;'>Email</th>";
echo "<th style='border: 1px solid #ddd; padding: 0.75rem;'>Name</th>";
echo "<th style='border: 1px solid #ddd; padding: 0.75rem;'>Status</th>";
echo "</tr>";

while ($row = $all_patients->fetch_assoc()) {
    echo "<tr>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'>" . $row['pid'] . "</td>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'>" . htmlspecialchars($row['pemail']) . "</td>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'>" . htmlspecialchars($row['pname']) . "</td>";
    echo "<td style='border: 1px solid #ddd; padding: 0.75rem;'>" . ($row['pstatus'] == 1 ? "✅ Active" : "❌ Inactive") . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<hr>";
echo "<h3>🧪 Quick Login Test Form</h3>";
echo "<form method='POST' style='background: #f9f9f9; padding: 1.5rem; border-radius: 4px; max-width: 500px;'>";
echo "<div style='margin-bottom: 1rem;'>";
echo "<label><strong>Email:</strong></label>";
echo "<input type='email' name='test_email' style='width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px;' placeholder='Enter registered email' required>";
echo "</div>";
echo "<div style='margin-bottom: 1rem;'>";
echo "<label><strong>Password:</strong></label>";
echo "<input type='password' name='test_password' style='width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px;' placeholder='Enter password' required>";
echo "</div>";
echo "<button type='submit' name='do_test' style='background: #1e88e5; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer;'>Test Login Query</button>";
echo "</form>";

if ($_POST['do_test'] ?? false) {
    $test_email = trim($_POST['test_email']);
    $test_password = trim($_POST['test_password']);
    
    echo "<h3>Testing: " . htmlspecialchars($test_email) . "</h3>";
    
    // Test the exact query
    $test_query = "SELECT * FROM patient WHERE pemail = '" . $database->escape_string($test_email) . "' AND ppassword = '" . $database->escape_string($test_password) . "'";
    $test_result = $database->query($test_query);
    
    echo "<code style='display: block; background: #f0f0f0; padding: 1rem; margin: 1rem 0; border-radius: 4px;'>" . htmlspecialchars($test_query) . "</code>";
    
    if ($test_result->num_rows > 0) {
        $test_data = $test_result->fetch_assoc();
        echo "<p style='background: #efe; border-left: 4px solid green; padding: 1rem; border-radius: 4px; color: green;'>";
        echo "✅ <strong>Query successful!</strong><br>";
        echo "Found Patient: " . htmlspecialchars($test_data['pname']) . " (PID: " . $test_data['pid'] . ")";
        echo "</p>";
    } else {
        echo "<p style='background: #fee; border-left: 4px solid red; padding: 1rem; border-radius: 4px; color: red;'>";
        echo "❌ <strong>Query failed!</strong><br>";
        echo "No patient found with these credentials.";
        echo "</p>";
    }
}
?>
