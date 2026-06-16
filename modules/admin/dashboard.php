<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

// Get statistics
$patient_count = $database->query("SELECT COUNT(*) as count FROM patient")->fetch_assoc()['count'];
$doctor_count = $database->query("SELECT COUNT(*) as count FROM doctor")->fetch_assoc()['count'];
$appointment_count = $database->query("SELECT COUNT(*) as count FROM appointment")->fetch_assoc()['count'];
$schedule_count = $database->query("SELECT COUNT(*) as count FROM schedule")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php" class="active">Dashboard</a></li>
            <li><a href="emergency_control_center.php" style="background: #ffe6e6; color: #ff4757; font-weight: bold;">Emergency Control</a></li>
            <li><a href="../../admin/admission_desk.php" style="background: #fff3e0; color: #f57c00; font-weight: bold;">Admission Desk (Check-in)</a></li>
            <li><a href="patients.php">Manage Patients</a></li>
            <li><a href="doctors.php">Manage Doctors</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="../registration/admin_dashboard.php">Queue & Registration</a></li>
            <li><a href="schedules.php">Schedules</a></li>
            <li><a href="billing.php">Billing</a></li>
            <li><a href="qr_scanner.php">QR Scanner</a></li>
            <li><a href="specialties.php">Specialties</a></li>
            <li><a href="reports.php">Reports</a></li>
            <li><a href="../complaints/admin_complaints_dashboard.php">Manage Complaints</a></li>
            <li><a href="user_queries.php" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-weight: bold;">Staff Issues & Queries</a></li>
            <li><a href="../complaints/query_management_ui.php">Query Manager</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>Admin Dashboard</h1>
        
        <!-- Statistics -->
        <div class="dashboard-grid">
            <div class="stat-card primary">
                <p>Total Patients</p>
                <h3><?php echo $patient_count; ?></h3>
            </div>
            <div class="stat-card success">
                <p>Total Doctors</p>
                <h3><?php echo $doctor_count; ?></h3>
            </div>
            <div class="stat-card warning">
                <p>Total Appointments</p>
                <h3><?php echo $appointment_count; ?></h3>
            </div>
            <div class="stat-card info">
                <p>Total Schedules</p>
                <h3><?php echo $schedule_count; ?></h3>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">Quick Actions</div>
            <div class="card-body">
                <a href="../../admin/admission_desk.php" class="btn btn-warning" style="font-weight: bold;">Admission Desk - Patient Check-in</a>
                <a href="/hms/counter_display_terminal.php" class="btn btn-info">Counter Display Terminal</a>
                <a href="doctors.php?action=add" class="btn btn-primary">Add Doctor</a>
                <a href="../registration/admin_dashboard.php" class="btn btn-success">Manage Queue</a>
                <a href="patients.php?action=add" class="btn btn-secondary">Add Patient</a>
                <a href="schedules.php" class="btn btn-info">Schedules</a>
                <a href="reports.php" class="btn btn-warning">Generate Report</a>
                <a href="../complaints/admin_complaints_dashboard.php" class="btn btn-danger">Manage Complaints</a>
                <a href="../complaints/query_management_ui.php" class="btn" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">Query Manager</a>
            </div>
        </div>

        <!-- Recent Appointments -->
        <div class="card">
            <div class="card-header">Recent Appointments</div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Patient Name</th>
                            <th>Doctor Name</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT a.*, p.pname, d.docname 
                                FROM appointment a 
                                JOIN patient p ON a.pid = p.pid 
                                JOIN schedule s ON a.scheduleid = s.scheduleid 
                                JOIN doctor d ON s.docid = d.docid 
                                ORDER BY a.appodate DESC LIMIT 5";
                        $result = $database->query($sql);
                        
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['pname']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['docname']) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($row['appodate'])) . "</td>";
                                echo "<td>" . $row['appotime'] . "</td>";
                                echo "<td><span class='badge " . ($row['appstatus'] == 'Confirmed' ? 'success' : 'warning') . "'>" . $row['appstatus'] . "</span></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center'>No appointments found</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- badge styles moved to css/fivora.css -->
</body>
</html>


