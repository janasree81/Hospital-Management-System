<?php
/**
 * Query Manager System - Installation Verification
 * This file verifies all components are in place
 */

session_start();

echo "<!DOCTYPE html>
<html>
<head>
    <title>Query Manager - Verification</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        .success { color: green; background: #e8f5e9; padding: 10px; margin: 10px 0; border-left: 4px solid green; }
        .error { color: red; background: #ffebee; padding: 10px; margin: 10px 0; border-left: 4px solid red; }
        .warning { color: orange; background: #fff3e0; padding: 10px; margin: 10px 0; border-left: 4px solid orange; }
        .info { color: blue; background: #e3f2fd; padding: 10px; margin: 10px 0; border-left: 4px solid blue; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { text-align: left; padding: 10px; border: 1px solid #ddd; }
        th { background: #667eea; color: white; }
    </style>
</head>
<body>
    <h1>🔍 Query Manager Verification Report</h1>
    <p>Generated: " . date('Y-m-d H:i:s') . "</p>
";

// 1. Check if necessary files exist
echo "<h2>File Verification</h2>";

$files_to_check = [
    'Query Management API' => '../complaints/query_management_api.php',
    'Query Management UI' => '../complaints/query_management_ui.php',
    'Test Suite' => '../complaints/test_query_management.php',
    'Database Schema' => '../database/complaint_schema.sql',
];

foreach ($files_to_check as $name => $file) {
    $exists = file_exists($file);
    $status = $exists ? '<span class="success">✓ EXISTS</span>' : '<span class="error">✗ MISSING</span>';
    $size = $exists ? ' (' . round(filesize($file) / 1024, 1) . ' KB)' : '';
    echo "<p>$name: $status$size</p>";
}

// 2. Check database
echo "<h2>Database Verification</h2>";

include '../config/connection.php';

$tables_to_check = [
    'complaint_queries',
    'query_templates',
    'query_execution_history',
    'query_suggestions',
    'query_collections',
    'collection_queries'
];

echo "<table>
    <tr>
        <th>Table Name</th>
        <th>Status</th>
        <th>Row Count</th>
    </tr>";

foreach ($tables_to_check as $table) {
    $result = $database->query("SHOW TABLES LIKE '$table'");
    $exists = $result->num_rows > 0;
    
    if ($exists) {
        $count_result = $database->query("SELECT COUNT(*) as cnt FROM $table");
        $count = $count_result->fetch_assoc()['cnt'];
        echo "<tr>
            <td><strong>$table</strong></td>
            <td><span style='color: green;'>✓ EXISTS</span></td>
            <td>$count rows</td>
        </tr>";
    } else {
        echo "<tr>
            <td><strong>$table</strong></td>
            <td><span style='color: red;'>✗ MISSING</span></td>
            <td>N/A</td>
        </tr>";
    }
}
echo "</table>";

// 3. Check templates
echo "<h2>Query Templates</h2>";
$templates = $database->query("SELECT COUNT(*) as cnt FROM query_templates WHERE is_active = 1");
$template_count = $templates->fetch_assoc()['cnt'];
echo "<div class='" . ($template_count >= 7 ? 'success' : 'error') . "'>
    <strong>Active Templates:</strong> $template_count/7
</div>";

if ($template_count > 0) {
    $list = $database->query("SELECT template_name, icon FROM query_templates WHERE is_active = 1");
    echo "<ul>";
    while ($row = $list->fetch_assoc()) {
        echo "<li>{$row['icon']} {$row['template_name']}</li>";
    }
    echo "</ul>";
}

// 4. Access Instructions
echo "<h2>How to Access Query Manager</h2>";
echo "<div class='info'>
    <strong>Option 1: From Admin Dashboard</strong><br/>
    1. Go to Admin Dashboard<br/>
    2. Look in the sidebar for '🔍 Query Manager'<br/>
    3. Or look in the top navbar for '🔍 Query Manager'<br/>
    4. Or scroll down to Quick Actions section<br/>
    <br/>
    <strong>Option 2: Direct URL</strong><br/>
    Visit: <a href='../complaints/query_management_ui.php' target='_blank'>../complaints/query_management_ui.php</a>
</div>";

// 5. Browser Cache Instructions
echo "<h2>If Query Manager Still Not Visible</h2>";
echo "<div class='warning'>
    <strong>Clear Your Browser Cache:</strong><br/>
    <strong>Chrome/Edge:</strong><br/>
    - Press Ctrl+Shift+Delete (Windows) or Cmd+Shift+Delete (Mac)<br/>
    - Select 'All time'<br/>
    - Check 'Cookies and other site data' and 'Cached images and files'<br/>
    - Click 'Clear data'<br/>
    - Refresh page (Ctrl+F5)<br/>
    <br/>
    <strong>Firefox:</strong><br/>
    - Press Ctrl+Shift+Delete (Windows) or Cmd+Shift+Delete (Mac)<br/>
    - Select 'Everything'<br/>
    - Click 'Clear Now'<br/>
    - Refresh page (Ctrl+F5)<br/>
    <br/>
    <strong>Or use hard refresh:</strong> Ctrl+F5 (Windows) or Cmd+Shift+R (Mac)
</div>";

// 6. Navigation Link Status
echo "<h2>Dashboard Integration Status</h2>";

$dashboard_content = file_get_contents('../admin/dashboard.php');
$reports_content = file_get_contents('../admin/reports.php');
$complaints_content = file_get_contents('../complaints/admin_complaints_dashboard.php');

$checks = [
    'Dashboard navbar link' => strpos($dashboard_content, 'query_management_ui.php') !== false,
    'Dashboard sidebar link' => strpos($dashboard_content, 'Query Manager') !== false,
    'Dashboard quick action button' => strpos($dashboard_content, '🔍 Query Manager') !== false,
    'Reports navbar link' => strpos($reports_content, 'query_management_ui.php') !== false,
    'Reports sidebar link' => strpos($reports_content, 'Query Manager') !== false,
    'Complaints navbar link' => strpos($complaints_content, 'query_management_ui.php') !== false,
];

echo "<table>
    <tr>
        <th>Integration Point</th>
        <th>Status</th>
    </tr>";

foreach ($checks as $name => $status) {
    $class = $status ? 'success' : 'error';
    $icon = $status ? '✓' : '✗';
    echo "<tr>
        <td>$name</td>
        <td><span style='color: " . ($status ? 'green' : 'red') . ";'>$icon " . ($status ? 'FOUND' : 'NOT FOUND') . "</span></td>
    </tr>";
}
echo "</table>";

// 7. Quick Links
echo "<h2>Quick Links</h2>";
echo "<ul>
    <li><a href='../admin/dashboard.php'>Go to Admin Dashboard</a></li>
    <li><a href='../complaints/query_management_ui.php'>Go to Query Manager (Direct)</a></li>
    <li><a href='../admin/reports.php'>Go to Reports Page</a></li>
    <li><a href='../complaints/admin_complaints_dashboard.php'>Go to Complaints Dashboard</a></li>
    <li><a href='../complaints/test_query_management.php'>Run System Tests (CLI only)</a></li>
</ul>";

echo "<h2>System Status Summary</h2>";
$all_ok = true;
foreach ($files_to_check as $file) {
    if (!file_exists($file)) $all_ok = false;
}
if ($template_count < 7) $all_ok = false;
foreach ($checks as $status) {
    if (!$status) $all_ok = false;
}

if ($all_ok) {
    echo "<div class='success'><h3>✓ ALL SYSTEMS OPERATIONAL</h3>
    Query Manager is fully installed and integrated. 
    Clear your browser cache and refresh to see it on the dashboard.</div>";
} else {
    echo "<div class='error'><h3>✗ SOME ISSUES DETECTED</h3>
    Review the status tables above for details.</div>";
}

echo "</body></html>";
?>
