<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'd') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';/** @var mysqli $database */
$docid = $_SESSION['docid'];

// Get doctor's appointments
$appointments_result = $database->query("
    SELECT a.*, p.pname, p.pemail, s.scheduledate, s.scheduletime
    FROM appointment a
    JOIN patient p ON a.pid = p.pid
    JOIN schedule s ON a.scheduleid = s.scheduleid
    WHERE s.docid = $docid
    ORDER BY a.appodate DESC
");

// Get doctor's patients
$patients_result = $database->query("
    SELECT DISTINCT p.*
    FROM patient p
    JOIN appointment a ON p.pid = a.pid
    JOIN schedule s ON a.scheduleid = s.scheduleid
    WHERE s.docid = $docid
    ORDER BY p.pname
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Patients - HMS</title>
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
            <li><a href="appointments.php">My Appointments</a></li>
            <li><a href="patients.php" class="active">My Patients</a></li>
            <li><a href="schedules.php">My Schedules</a></li>
            <li><a href="../../profile.php">Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>My Patients</h1>

        <!-- Patients Table -->
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>NIC</th>
                            <th>Date of Birth</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($patients_result->num_rows > 0) {
                            while ($patient = $patients_result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($patient['pname']) . "</td>";
                                echo "<td>" . htmlspecialchars($patient['pemail']) . "</td>";
                                echo "<td>" . htmlspecialchars($patient['ptel']) . "</td>";
                                echo "<td>" . htmlspecialchars($patient['pnic']) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($patient['pdob'])) . "</td>";
                                echo "<td>";
                                echo "<a href='patient_details.php?id=" . $patient['pid'] . "' class='btn btn-sm btn-primary'>View Details</a>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center'>No patients found</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>


