<?php
// Simple test to see if Query Manager navbar link is showing
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    echo "Not logged in as admin. Please log in first.";
    exit;
}
?><!DOCTYPE html>
<html>
<head>
    <title>Query Manager - Quick Test</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { background: #c8e6c9; color: #2e7d32; padding: 15px; border-radius: 4px; margin: 10px 0; }
        .error { background: #ffcdd2; color: #c62828; padding: 15px; border-radius: 4px; margin: 10px 0; }
        .warning { background: #fff3e0; color: #f57c00; padding: 15px; border-radius: 4px; margin: 10px 0; }
        .info { background: #e3f2fd; color: #1976d2; padding: 15px; border-radius: 4px; margin: 10px 0; }
        a { color: #667eea; font-weight: bold; text-decoration: none; }
        a:hover { text-decoration: underline; }
        code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Query Manager - Visibility Test</h1>
        
        <div class="info">
            <strong>Test Time:</strong> <?php echo date('Y-m-d H:i:s'); ?><br>
            <strong>Session User:</strong> <?php echo htmlspecialchars($_SESSION['name'] ?? 'Admin'); ?><br>
            <strong>Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE']; ?>
        </div>

        <h2>✅ Direct Access URL (Always Works)</h2>
        <div class="success">
            <a href="../complaints/query_management_ui.php?v=<?php echo time(); ?>" target="_blank">
                Click here to access Query Manager directly →
            </a>
        </div>

        <h2>🔧 Quick Links to Test</h2>
        <div class="info">
            <ul>
                <li><a href="../admin/dashboard.php?v=<?php echo time(); ?>">Admin Dashboard (with cache buster)</a></li>
                <li><a href="../admin/reports.php?v=<?php echo time(); ?>">Reports Page (with cache buster)</a></li>
                <li><a href="../complaints/admin_complaints_dashboard.php?v=<?php echo time(); ?>">Complaints Dashboard</a></li>
            </ul>
        </div>

        <h2>📋 File Content Check</h2>
        <?php
        // Check if the links are actually in the file
        $dashboard_content = file_get_contents('../admin/dashboard.php');
        
        $checks = [
            'Navbar link' => strpos($dashboard_content, 'query_management_ui.php') !== false && 
                           strpos($dashboard_content, '<li><a href="../complaints/query_management_ui.php"') !== false,
            'Sidebar link' => strpos($dashboard_content, '🔍 Query Manager') !== false,
            'Quick Action button' => strpos($dashboard_content, 'btn" style="background: linear-gradient(135deg, #667eea') !== false,
        ];
        
        foreach ($checks as $name => $exists) {
            $status = $exists ? 
                '<span style="color: green; font-weight: bold;">✓ FOUND</span>' : 
                '<span style="color: red; font-weight: bold;">✗ NOT FOUND</span>';
            echo "<p>$name: $status</p>";
        }
        ?>

        <h2>🛠️ If Still Not Showing</h2>
        <div class="warning">
            <strong>Follow these steps in order:</strong>
            <ol>
                <li>Close ALL browser tabs (100% closure)</li>
                <li>Stop the web server (Apache/IIS/etc)</li>
                <li>Wait 10 seconds</li>
                <li>Restart the web server</li>
                <li>Open a NEW browser window (Ctrl+N)</li>
                <li>Click: <a href="../admin/dashboard.php?v=<?php echo time(); ?>">Refresh Admin Dashboard</a></li>
                <li>Look for "🔍 Query Manager" in:
                    <ul>
                        <li>Top navbar (between Billing and Logout)</li>
                        <li>Left sidebar (at the bottom)</li>
                        <li>Quick Actions section (purple button)</li>
                    </ul>
                </li>
            </ol>
        </div>

        <h2>📞 If Already Tried Everything</h2>
        <div class="error">
            <strong>Try this nuclear option:</strong><br>
            1. Delete browser cache folder completely<br>
            2. Clear browser history<br>
            3. Disable browser extensions<br>
            4. Try in Incognito/Private mode<br>
            5. Try different browser<br>
            6. Check file actually exists: <code>e:\Hospital Managment System\complaints\query_management_ui.php</code>
        </div>

        <h2>✨ Success Indicator</h2>
        <p>When working correctly, you should see this in the navbar:</p>
        <div style="background: #333; color: white; padding: 10px; border-radius: 4px; font-family: monospace; overflow-x: auto;">
            [Dashboard] [Doctors] [Patients] [Appointments] [Schedules] [Emergency Center] [Billing] <span style="color: #667eea;">🔍 Query Manager</span>
        </div>

        <br><br>
        <div class="success">
            <strong>⏱ Current server time:</strong> <?php echo date('H:i:s'); ?><br>
            <strong>Cache buster value:</strong> <?php echo time(); ?><br>
            <p><em>Each page refresh generates a new cache buster value to force fresh content.</em></p>
        </div>
    </div>
</body>
</html>
