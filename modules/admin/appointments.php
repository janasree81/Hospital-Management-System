<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

// Get all appointments with related data
$appointments_result = $database->query("
    SELECT a.*, p.pname, d.docname, s.scheduledate, s.scheduletime
    FROM appointment a
    JOIN patient p ON a.pid = p.pid
    JOIN schedule s ON a.scheduleid = s.scheduleid
    JOIN doctor d ON s.docid = d.docid
    ORDER BY a.appodate DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">???? HMS Admin</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Doctors</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="appointments.php">Appointments</a></li>
        </ul>
        <div class="navbar-user">
            <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php">???? Dashboard</a></li>
            <li><a href="doctors.php">????????????? Manage Doctors</a></li>
            <li><a href="patients.php">???? Manage Patients</a></li>
            <li><a href="appointments.php" class="active">???? Appointments</a></li>
            <li><a href="schedules.php">??? Schedules</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>Manage Appointments</h1>

        <!-- Appointments Table -->
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Appointment Date</th>
                            <th>Appointment Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($appointments_result->num_rows > 0) {
                            while ($appo = $appointments_result->fetch_assoc()) {
                                $status_badge = '';
                                if ($appo['appstatus'] == 'Confirmed') {
                                    $status_badge = '<span class="badge success">Confirmed</span>';
                                } elseif ($appo['appstatus'] == 'Cancelled') {
                                    $status_badge = '<span class="badge danger">Cancelled</span>';
                                } else {
                                    $status_badge = '<span class="badge warning">Pending</span>';
                                }
                                
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($appo['pname']) . "</td>";
                                echo "<td>Dr. " . htmlspecialchars($appo['docname']) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($appo['appodate'])) . "</td>";
                                echo "<td>" . $appo['appotime'] . "</td>";
                                echo "<td>" . $status_badge . "</td>";
                                echo "<td>";
                                echo "<a href='edit_appointment.php?id=" . $appo['appoid'] . "' class='btn btn-sm btn-info'>Edit</a> ";
                                echo "<a href='delete_appointment.php?id=" . $appo['appoid'] . "' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure?')\">Delete</a>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center'>No appointments found</td></tr>";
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


