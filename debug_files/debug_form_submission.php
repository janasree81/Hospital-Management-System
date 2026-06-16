<?php
session_start();

echo "<h1>🔍 Login Form Debug</h1><hr>";

// Show what was submitted
echo "<h2>Request Information:</h2>";
echo "<p><strong>Request Method:</strong> " . $_SERVER['REQUEST_METHOD'] . "</p>";
echo "<p><strong>Session Status:</strong> " . (isset($_SESSION['email']) ? "Logged in as " . $_SESSION['email'] : "Not logged in") . "</p>";

echo "<h2>POST Data Received:</h2>";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    echo "<pre style='background: #f0f0f0; padding: 1rem; border-radius: 4px;'>";
    print_r($_POST);
    echo "</pre>";
    
    if (isset($_POST['login'])) {
        echo "<p style='color: green;'>✅ Login button was clicked</p>";
        echo "<p>Email: " . ($_POST['login_email'] ?? "NOT SET") . "</p>";
        echo "<p>Password: " . ($_POST['login_password'] ?? "NOT SET") . "</p>";
    } else {
        echo "<p style='color: red;'>❌ Login button was NOT clicked (name='login' not found)</p>";
        echo "<p>This is the problem! The form is submitting but the login handler isn't running.</p>";
    }
} else {
    echo "<p>No POST data received. Show the form below to test:</p>";
}

echo "<hr>";
echo "<h2>Test Form (Direct Copy from index.php):</h2>";

// Copy of the exact patient login form
?>

<form method="POST" style="background: #f9f9f9; padding: 1.5rem; border-radius: 8px; max-width: 500px;">
    <input type="hidden" name="login_role" value="patient">
    
    <div style="margin-bottom: 1rem;">
        <label><strong>Email:</strong></label>
        <input type="email" name="login_email" style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; margin-top: 0.5rem;" placeholder="patient@edoc.com" required>
    </div>
    
    <div style="margin-bottom: 1rem;">
        <label><strong>Password:</strong></label>
        <input type="password" name="login_password" style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; margin-top: 0.5rem;" placeholder="password" required>
    </div>
    
    <button type="submit" name="login" style="background: #1e88e5; color: white; padding: 0.75rem; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-weight: bold;">Login as Patient</button>
</form>

<?php
echo "<hr>";
echo "<p><strong>Instructions:</strong></p>";
echo "<ol>";
echo "<li>Enter your email and password in the form above</li>";
echo "<li>Click 'Login as Patient'</li>";
echo "<li>The page will show what POST data was received</li>";
echo "<li>If 'Login button was clicked' is GREEN, the form is working</li>";
echo "<li>If it's RED, the button name='login' is not being sent</li>";
echo "</ol>";
?>
