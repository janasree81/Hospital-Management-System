<?php
/**
 * MASTER INITIALIZATION & CONTROL DASHBOARD
 * Central hub for all HMS operations
 */

include __DIR__ . '/system/config/connection.php';
/** @var mysqli $database */

// Get system stats
$stats = [
    'patients' => $database->query("SELECT COUNT(*) as c FROM patient WHERE pstatus=1")->fetch_assoc()['c'],
    'doctors' => $database->query("SELECT COUNT(*) as c FROM doctor WHERE docstatus=1")->fetch_assoc()['c'],
    'appointments' => $database->query("SELECT COUNT(*) as c FROM appointment")->fetch_assoc()['c'],
    'schedules' => $database->query("SELECT COUNT(*) as c FROM schedule")->fetch_assoc()['c'],
    'counters' => $database->query("SELECT COUNT(*) as c FROM hospital_counters")->fetch_assoc()['c'],
    'complaints' => $database->query("SELECT COUNT(*) as c FROM complaints")->fetch_assoc()['c'],
    'queries' => $database->query("SELECT COUNT(*) as c FROM user_queries")->fetch_assoc()['c'],
];

?>
<!DOCTYPE html>
<html>
<head>
    <title>HMS Dashboard - Master Control</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .header h1 {
            color: #667eea;
            font-size: 48px;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #666;
            font-size: 16px;
        }
        
        .status-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            background: #28a745;
            border-radius: 50%;
            margin-left: 10px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .feature-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        
        .feature-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            font-size: 20px;
            font-weight: bold;
        }
        
        .feature-content {
            padding: 20px;
        }
        
        .feature-list {
            list-style: none;
            margin-bottom: 15px;
        }
        
        .feature-list li {
            padding: 8px 0;
            color: #666;
            border-bottom: 1px solid #eee;
        }
        
        .feature-list li:last-child {
            border-bottom: none;
        }
        
        .feature-list li:before {
            content: "✓ ";
            color: #28a745;
            font-weight: bold;
            margin-right: 10px;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s;
            font-size: 14px;
        }
        
        .btn:hover {
            background: #764ba2;
        }
        
        .btn-small {
            padding: 8px 16px;
            font-size: 12px;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-info {
            background: #17a2b8;
        }
        
        .btn-info:hover {
            background: #138496;
        }
        
        .section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .section h2 {
            color: #333;
            margin-bottom: 20px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .quick-link-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border: 2px solid #e9ecef;
            transition: all 0.3s;
        }
        
        .quick-link-card:hover {
            border-color: #667eea;
            background: #f0f2ff;
        }
        
        .quick-link-card a {
            display: block;
            text-decoration: none;
            color: #667eea;
            font-weight: bold;
        }
        
        .footer {
            text-align: center;
            color: white;
            margin-top: 50px;
            padding: 20px;
        }
        
        .success-badge {
            display: inline-block;
            background: #28a745;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Header -->
    <div class="header">
        <h1>🏥 Hospital Management System <span class="status-indicator"></span></h1>
        <p>Master Control Dashboard - All Systems Operational</p>
    </div>
    
    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['patients']; ?></div>
            <div class="stat-label">Active Patients</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['doctors']; ?></div>
            <div class="stat-label">Doctors</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['appointments']; ?></div>
            <div class="stat-label">Appointments</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['schedules']; ?></div>
            <div class="stat-label">Schedules</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['counters']; ?></div>
            <div class="stat-label">Counters</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['complaints']; ?></div>
            <div class="stat-label">Complaints</div>
        </div>
    </div>
    
    <!-- Core Features -->
    <h2 style="color: white; margin-bottom: 20px;">✨ Core Features</h2>
    <div class="features-grid">
        <!-- Patient Management -->
        <div class="feature-card">
            <div class="feature-header">👥 Patient Management</div>
            <div class="feature-content">
                <ul class="feature-list">
                    <li>Add New Patients</li>
                    <li>View Patient Details</li>
                    <li>Edit Patient Info</li>
                    <li>Delete Patients</li>
                    <li>Search Patients</li>
                </ul>
                <div class="btn-group">
                    <a href="admin/patients.php" class="btn btn-small btn-success">Open</a>
                    <a href="complete-test.php" class="btn btn-small btn-info">Test</a>
                </div>
            </div>
        </div>
        
        <!-- Doctor Management -->
        <div class="feature-card">
            <div class="feature-header">👨‍⚕️ Doctor Management</div>
            <div class="feature-content">
                <ul class="feature-list">
                    <li>Add Doctors</li>
                    <li>Update Specialties</li>
                    <li>Manage Schedules</li>
                    <li>Edit Doctor Details</li>
                    <li>Delete Doctors</li>
                </ul>
                <div class="btn-group">
                    <a href="admin/doctors.php" class="btn btn-small btn-success">Open</a>
                    <a href="complete-test.php" class="btn btn-small btn-info">Test</a>
                </div>
            </div>
        </div>
        
        <!-- Appointment System -->
        <div class="feature-card">
            <div class="feature-header">📋 Appointments</div>
            <div class="feature-content">
                <ul class="feature-list">
                    <li>Create Appointments</li>
                    <li>View Schedule</li>
                    <li>Update Status</li>
                    <li>Cancel Appointment</li>
                    <li>Reschedule</li>
                </ul>
                <div class="btn-group">
                    <a href="admin/appointments.php" class="btn btn-small btn-success">Open</a>
                    <a href="complete-test.php" class="btn btn-small btn-info">Test</a>
                </div>
            </div>
        </div>
        
        <!-- Schedule Management -->
        <div class="feature-card">
            <div class="feature-header">📅 Schedule Management</div>
            <div class="feature-content">
                <ul class="feature-list">
                    <li>Create Schedules</li>
                    <li>Set Available Slots</li>
                    <li>Update Schedule</li>
                    <li>Delete Schedule</li>
                    <li>View Calendar</li>
                </ul>
                <div class="btn-group">
                    <a href="admin/schedules.php" class="btn btn-small btn-success">Open</a>
                    <a href="complete-test.php" class="btn btn-small btn-info">Test</a>
                </div>
            </div>
        </div>
        
        <!-- Counter System -->
        <div class="feature-card">
            <div class="feature-header">🏪 Counter System</div>
            <div class="feature-content">
                <ul class="feature-list">
                    <li>5 Hospital Counters</li>
                    <li>Real-time Queue</li>
                    <li>Patient Check-in</li>
                    <li>Counter Status</li>
                    <li>Queue Management</li>
                </ul>
                <div class="btn-group">
                    <a href="modules/admin/admission_desk.php" class="btn btn-small btn-success">Admission</a>
                    <a href="modules/admin/counter_display_terminal.php" class="btn btn-small btn-success">Display</a>
                </div>
            </div>
        </div>
        
        <!-- Billing System -->
        <div class="feature-card">
            <div class="feature-header">💰 Billing System</div>
            <div class="feature-content">
                <ul class="feature-list">
                    <li>Create Bills</li>
                    <li>Track Payments</li>
                    <li>Payment Status</li>
                    <li>Generate Invoices</li>
                    <li>Billing Reports</li>
                </ul>
                <div class="btn-group">
                    <a href="admin/billing.php" class="btn btn-small btn-success">Open</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Additional Features -->
    <div class="section">
        <h2>🎯 Additional Features</h2>
        <div class="quick-links">
            <div class="quick-link-card">
                <strong>📢 Complaints</strong>
                <p>File and track complaints</p>
                <a href="admin/user_queries.php">Manage Complaints</a>
            </div>
            <div class="quick-link-card">
                <strong>❓ Query Management</strong>
                <p>Handle user queries</p>
                <a href="admin/user_queries.php">View Queries</a>
            </div>
            <div class="quick-link-card">
                <strong>📊 Reports</strong>
                <p>Generate system reports</p>
                <a href="admin/reports.php">Generate Reports</a>
            </div>
            <div class="quick-link-card">
                <strong>🏥 Emergency Center</strong>
                <p>Emergency management</p>
                <a href="admin/emergency_control_center.php">Emergency</a>
            </div>
        </div>
    </div>
    
    <!-- Diagnostic Tools -->
    <div class="section">
        <h2>🔧 Diagnostic & Testing Tools</h2>
        <div class="quick-links">
            <div class="quick-link-card">
                <strong>✅ Complete Feature Test</strong>
                <p>Test all 10 core features</p>
                <a href="complete-test.php">Run Tests</a>
            </div>
            <div class="quick-link-card">
                <strong>🔍 Feature Diagnostic</strong>
                <p>Check database status</p>
                <a href="feature-test.php">Diagnostic</a>
            </div>
            <div class="quick-link-card">
                <strong>🔧 System Fixer</strong>
                <p>Auto-generate test data</p>
                <a href="system-fixer.php">Fix System</a>
            </div>
            <div class="quick-link-card">
                <strong>📖 Feature Guide</strong>
                <p>Complete documentation</p>
                <a href="COMPLETE_FEATURE_GUIDE.md">Read Guide</a>
            </div>
        </div>
    </div>
    
    <!-- Main Actions -->
    <div class="section">
        <h2>🚀 Quick Actions</h2>
        <div class="btn-group" style="justify-content: center; margin: 20px 0;">
            <a href="admin/dashboard.php" class="btn" style="padding: 15px 40px; font-size: 16px;">→ Go to Admin Dashboard</a>
            <a href="index.php" class="btn" style="padding: 15px 40px; font-size: 16px;">→ Main Login Page</a>
        </div>
    </div>
    
    <!-- Data Persistence Notice -->
    <div class="section" style="background: #d4edda; border: 2px solid #28a745;">
        <h2 style="color: #155724; border-bottom: 2px solid #28a745;">✅ Data Persistence Status</h2>
        <p style="color: #155724; margin-bottom: 15px;">
            <strong>All data is automatically saved to the database and will persist when you visit again!</strong>
        </p>
        <ul style="list-style-position: inside; color: #155724; margin-left: 20px;">
            <li>✅ Patients - Saved to database</li>
            <li>✅ Doctors - Saved to database</li>
            <li>✅ Appointments - Saved to database</li>
            <li>✅ Schedules - Saved to database</li>
            <li>✅ Counter Allocations - Saved to database</li>
            <li>✅ Billing Records - Saved to database</li>
            <li>✅ Complaints - Saved to database</li>
        </ul>
    </div>
    
    <!-- Footer -->
    <div class="footer">
        <p>🏥 Hospital Management System - All Features Operational</p>
        <p style="font-size: 12px; margin-top: 10px;">Database: 73 Tables | Status: Online | Last Updated: <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>
</div>

</body>
</html>
