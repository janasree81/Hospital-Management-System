<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

// Get all specialties
$specialties_result = $database->query("SELECT * FROM specialties ORDER BY sname");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Specialties - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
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
            <li><a href="appointments.php">???? Appointments</a></li>
            <li><a href="schedules.php">??? Schedules</a></li>
            <li><a href="specialties.php" class="active">??????? Specialties</a></li>
            <li><a href="reports.php">???? Reports</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>Medical Specialties</h1>

        <!-- Specialties Table -->
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Specialty Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($specialties_result->num_rows > 0) {
                            while ($spec = $specialties_result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . $spec['id'] . "</td>";
                                echo "<td>" . htmlspecialchars($spec['sname']) . "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='2' class='text-center'>No specialties found</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>


