<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

// Get various statistics
$stats_data = [
    'total_patients' => $database->query("SELECT COUNT(*) as count FROM patient")->fetch_assoc()['count'] ?? 0,
    'active_patients' => $database->query("SELECT COUNT(*) as count FROM patient WHERE pstatus = 1")->fetch_assoc()['count'] ?? 0,
    'total_doctors' => $database->query("SELECT COUNT(*) as count FROM doctor")->fetch_assoc()['count'] ?? 0,
    'total_appointments' => $database->query("SELECT COUNT(*) as count FROM appointment")->fetch_assoc()['count'] ?? 0,
    'confirmed_appts' => $database->query("SELECT COUNT(*) as count FROM appointment WHERE appstatus = 'Confirmed'")->fetch_assoc()['count'] ?? 0,
    'pending_appts' => $database->query("SELECT COUNT(*) as count FROM appointment WHERE appstatus = 'Pending'")->fetch_assoc()['count'] ?? 0,
    'today_appointments' => $database->query("SELECT COUNT(*) as count FROM appointment WHERE DATE(appodate) = CURDATE()")->fetch_assoc()['count'] ?? 0,
    'today_checkups' => $database->query("SELECT COUNT(DISTINCT patient_id) as count FROM counter_allocations WHERE DATE(assigned_time) = CURDATE()")->fetch_assoc()['count'] ?? 0,
    'pending_bills' => $database->query("SELECT COUNT(*) as count FROM billing WHERE billstatus = 'Pending'")->fetch_assoc()['count'] ?? 0,
    'paid_bills_today' => $database->query("SELECT COUNT(*) as count FROM billing WHERE DATE(billdate) = CURDATE() AND billstatus = 'Paid'")->fetch_assoc()['count'] ?? 0,
    'emergency_alerts_today' => $database->query("SELECT COUNT(*) as count FROM emergency_alert WHERE DATE(alert_time) = CURDATE()")->fetch_assoc()['count'] ?? 0,
];

// Revenue calculations
$revenue_result = $database->query("
    SELECT 
        SUM(CASE WHEN billstatus = 'Paid' THEN amount ELSE 0 END) as paid,
        SUM(CASE WHEN billstatus = 'Pending' THEN amount ELSE 0 END) as pending
    FROM billing
    WHERE DATE(billdate) = CURDATE()
");
$revenue = $revenue_result->fetch_assoc();
$stats_data['revenue_today_paid'] = $revenue['paid'] ?? 0;
$stats_data['revenue_today_pending'] = $revenue['pending'] ?? 0;

// Appointment breakdown by specialty
$specialty_appts = [];
$specialty_query = $database->query("
    SELECT 
        s.sname,
        COUNT(a.appoid) as count
    FROM appointment a
    JOIN schedule sc ON a.scheduleid = sc.scheduleid
    JOIN doctor d ON sc.docid = d.docid
    JOIN specialties s ON d.specialties = s.id
    WHERE DATE(a.appodate) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY s.sname
    ORDER BY count DESC
");
if ($specialty_query) {
    $specialty_appts = $specialty_query->fetch_all(MYSQLI_ASSOC);
}

// Queue activity
$queue_status = [];
$queue_query = $database->query("
    SELECT 
        status,
        COUNT(*) as count
    FROM counter_allocations
    WHERE DATE(assigned_time) = CURDATE()
    GROUP BY status
");
if ($queue_query) {
    $queue_status = $queue_query->fetch_all(MYSQLI_ASSOC);
}

// Top specialties by doctor count
$top_specialties = [];
$top_spec_query = $database->query("
    SELECT 
        s.sname,
        COUNT(d.docid) as doctor_count
    FROM specialties s
    LEFT JOIN doctor d ON s.id = d.specialties
    GROUP BY s.sname
    ORDER BY doctor_count DESC
    LIMIT 10
");
if ($top_spec_query) {
    $top_specialties = $top_spec_query->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        .statistics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
            text-align: center;
        }
        .stat-box.emergency { border-left-color: #e74c3c; }
        .stat-box.success { border-left-color: #27ae60; }
        .stat-box.warning { border-left-color: #f39c12; }
        .stat-box.info { border-left-color: #3498db; }
        .stat-value { font-size: 2rem; font-weight: bold; color: #2c3e50; }
        .stat-label { font-size: 0.85rem; color: #7f8c8d; margin-top: 5px; }
        
        .report-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .report-card h3 { color: #2c3e50; margin-bottom: 15px; border-bottom: 2px solid #ecf0f1; padding-bottom: 10px; }
        
        table { width: 100%; border-collapse: collapse; }
        th { background: #34495e; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #ecf0f1; }
        tr:hover { background: #f9f9f9; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">HMS Admin</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Doctors</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="reports.php">Reports</a></li>
            <li><a href="../complaints/query_management_ui.php" style="color: #667eea; font-weight: bold;">Query Manager</a></li>
        </ul>
        <div class="navbar-user">
            <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Manage Doctors</a></li>
            <li><a href="patients.php">Manage Patients</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="schedules.php">Schedules</a></li>
            <li><a href="reports.php" class="active">Reports</a></li>
            <li><a href="../complaints/query_management_ui.php" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-weight: bold;">Query Manager</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>System Reports</h1>

        <div class="dashboard-grid">
            <!-- Patient Statistics Card -->
            <div class="card">
                <div class="card-header">Patient Report</div>
                <div class="card-body text-center">
                    <p>Total Patients: <strong id="total-patients">-</strong></p>
                    <a href="#" class="btn btn-primary">View Report</a>
                </div>
            </div>

            <!-- Doctor Statistics Card -->
            <div class="card">
                <div class="card-header">Doctor Report</div>
                <div class="card-body text-center">
                    <p>Total Doctors: <strong id="total-doctors">-</strong></p>
                    <a href="#" class="btn btn-primary">View Report</a>
                </div>
            </div>

            <!-- Appointment Statistics Card -->
            <div class="card">
                <div class="card-header">Appointment Report</div>
                <div class="card-body text-center">
                    <p>Total Appointments: <strong id="total-appointments">-</strong></p>
                    <a href="#" class="btn btn-primary">View Report</a>
                </div>
            </div>

            <!-- Schedule Statistics Card -->
            <div class="card">
                <div class="card-header">Schedule Report</div>
                <div class="card-body text-center">
                    <p>Total Schedules: <strong id="total-schedules">-</strong></p>
                    <a href="#" class="btn btn-primary">View Report</a>
                </div>
            </div>

            <!-- Query Management Card -->
            <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
                <div class="card-header" style="color: white; border-color: rgba(255,255,255,0.3);">Query Manager</div>
                <div class="card-body text-center">
                    <p>Advanced Search & Complaint Query Management</p>
                    <a href="../complaints/query_management_ui.php" class="btn" style="background: white; color: #667eea; font-weight: bold;">Access Query Manager</a>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Detailed Statistics</div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stats = [
                            'Total Patients' => $database->query("SELECT COUNT(*) as count FROM patient")->fetch_assoc()['count'],
                            'Total Doctors' => $database->query("SELECT COUNT(*) as count FROM doctor")->fetch_assoc()['count'],
                            'Total Appointments' => $database->query("SELECT COUNT(*) as count FROM appointment")->fetch_assoc()['count'],
                            'Total Schedules' => $database->query("SELECT COUNT(*) as count FROM schedule")->fetch_assoc()['count'],
                            'Confirmed Appointments' => $database->query("SELECT COUNT(*) as count FROM appointment WHERE appstatus = 'Confirmed'")->fetch_assoc()['count'],
                            'Pending Appointments' => $database->query("SELECT COUNT(*) as count FROM appointment WHERE appstatus = 'Pending'")->fetch_assoc()['count'],
                            'Cancelled Appointments' => $database->query("SELECT COUNT(*) as count FROM appointment WHERE appstatus = 'Cancelled'")->fetch_assoc()['count'],
                        ];
                        
                        foreach ($stats as $label => $value) {
                            echo "<tr><td>" . $label . "</td><td>" . $value . "</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>


