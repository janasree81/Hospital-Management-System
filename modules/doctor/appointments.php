<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'd') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$docid = $_SESSION['docid'];

// Get doctor's appointments
$appointments_result = $database->query("
    SELECT a.*, p.pname
    FROM appointment a
    JOIN patient p ON a.pid = p.pid
    JOIN schedule s ON a.scheduleid = s.scheduleid
    WHERE s.docid = $docid
    ORDER BY a.appodate DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - HMS</title>
    <link rel="stylesheet" href="../../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">HMS Doctor</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="schedules.php">Schedules</a></li>
        </ul>
        <div class="navbar-user">
            <span>Dr. <?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="appointments.php" class="active">My Appointments</a></li>
            <li><a href="patients.php">My Patients</a></li>
            <li><a href="schedules.php">My Schedules</a></li>
            <li><a href="../../profile.php">Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>My Appointments</h1>

        <!-- Appointments Table -->
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Patient Name</th>
                            <th>Appointment Date</th>
                            <th>Appointment Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($appointments_result->num_rows > 0) {
                            while ($appo = $appointments_result->fetch_assoc()) {
                                $status = '';
                                if ($appo['appstatus'] == 'Confirmed') {
                                    $status = '<span class="badge success">Confirmed</span>';
                                } elseif ($appo['appstatus'] == 'Cancelled') {
                                    $status = '<span class="badge danger">Cancelled</span>';
                                } else {
                                    $status = '<span class="badge warning">Pending</span>';
                                }
                                
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($appo['pname']) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($appo['appodate'])) . "</td>";
                                echo "<td>" . $appo['appotime'] . "</td>";
                                echo "<td>" . $status . "</td>";
                                echo "<td>";
                                echo "<a href='mark_appointment.php?id=" . $appo['appoid'] . "' class='btn btn-sm btn-success'>Mark Complete</a>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center'>No appointments</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <style>
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .badge.success { background-color: #c8e6c9; color: #1b5e20; }
        .badge.danger { background-color: #ffcdd2; color: #b71c1c; }
        .badge.warning { background-color: #ffe0b2; color: #e65100; }
    </style>
</body>
</html>


