<?php
// Ultra-simple diagnostic
echo "<pre style='font-size: 14px; background: #222; color: #0f0; padding: 20px; border-radius: 5px;'>";
echo "=== HMS Query Manager Diagnostic ===\n\n";

// 1. Check files exist
echo "1. FILE EXISTENCE CHECK:\n";
$files = [
    'Query UI' => '../complaints/query_management_ui.php',
    'Query API' => '../complaints/query_management_api.php',
    'Dashboard' => 'dashboard.php',
];

foreach ($files as $name => $path) {
    $exists = file_exists($path);
    $status = $exists ? "??? EXISTS" : "??? MISSING";
    echo "   $name: $status\n";
}

// 2. Check session
echo "\n2. SESSION INFO:\n";
session_start();
$logged_in = isset($_SESSION['email']);
$is_admin = ($_SESSION['usertype'] ?? null) === 'a';
echo "   Logged In: " . ($logged_in ? "??? YES" : "??? NO") . "\n";
echo "   Is Admin: " . ($is_admin ? "??? YES" : "??? NO") . "\n";
echo "   User: " . htmlspecialchars($_SESSION['name'] ?? 'Unknown') . "\n";

// 3. Check database connection
echo "\n3. DATABASE CONNECTION:\n";
include __DIR__ . '/../../system/config/connection.php';
if ($database && $database->connect_errno === 0) {
    echo "   ??? DATABASE CONNECTED\n";
    
    // Check if tables exist
    $tables = ['complaint_queries', 'query_templates', 'query_execution_history'];
    foreach ($tables as $table) {
        $result = $database->query("SHOW TABLES LIKE '$table'");
        $exists = $result && $result->num_rows > 0;
        $status = $exists ? "???" : "???";
        echo "   Table '$table': $status\n";
    }
} else {
    echo "   ??? DATABASE CONNECTION FAILED\n";
}

// 4. Check if links are in dashboard
echo "\n4. DASHBOARD LINKS CHECK:\n";
$dashboard_code = file_get_contents('dashboard.php');
$has_links = strpos($dashboard_code, 'query_management_ui.php') !== false;
$count = substr_count($dashboard_code, 'query_management_ui.php');
echo "   Query Manager links: " . ($has_links ? "??? FOUND ($count times)" : "??? NOT FOUND") . "\n";

// 5. Try to load Query Manager
echo "\n5. QUERY MANAGER LOADABILITY:\n";
ob_start();
$errors = [];
try {
    if ($logged_in && $is_admin) {
        include '../complaints/query_management_ui.php';
        $output = ob_get_clean();
        echo "   ??? LOADS WITHOUT ERROR\n";
        echo "   Output length: " . strlen($output) . " bytes\n";
    } else {
        ob_get_clean();
        echo "   ??? NOT LOGGED IN AS ADMIN - Cannot test\n";
        echo "   Log in to admin account first\n";
    }
} catch (Exception $e) {
    ob_get_clean();
    echo "   ??? ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== END DIAGNOSTIC ===\n";
echo "</pre>";

// Direct access button
echo "<br><br>";
echo "<a href='../complaints/query_management_ui.php' style='display: inline-block; padding: 20px 40px; background: #667eea; color: white; font-size: 18px; text-decoration: none; border-radius: 5px; font-weight: bold;'>";
echo "???? TRY QUERY MANAGER DIRECTLY";
echo "</a>";
echo "<br><br><small>Check browser console for any errors (F12 ??? Console tab)</small>";
?>


