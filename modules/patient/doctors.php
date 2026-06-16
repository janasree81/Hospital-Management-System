<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'p') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$pid = $_SESSION['pid'];

// Get all available schedules for doctor selection
$doctors_result = $database->query("
    SELECT DISTINCT d.docid, d.docname, d.specialties, s.sname
    FROM doctor d
    LEFT JOIN specialties s ON d.specialties = s.id
    WHERE d.docstatus = 1
    ORDER BY d.docname
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Doctors - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">HMS Patient</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Find Doctors</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="medical_records.php">Medical Records</a></li>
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
            <li><a href="doctors.php" class="active">Find Doctors</a></li>
            <li><a href="appointments.php">My Appointments</a></li>
            <li><a href="medical_records.php">Medical Records</a></li>
            <li><a href="profile.php">Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>Find Doctors</h1>

        <!-- Doctors Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 2rem;">
            <?php
            if ($doctors_result->num_rows > 0) {
                while ($doctor = $doctors_result->fetch_assoc()) {
                    echo '<div class="card">';
                    echo '  <div class="card-header" style="text-align: center;">';
                    echo '    <h3>Dr. ' . htmlspecialchars($doctor['docname']) . '</h3>';
                    echo '  </div>';
                    echo '  <div class="card-body">';
                    echo '    <p><strong>Specialty:</strong> ' . ($doctor['sname'] ?? 'N/A') . '</p>';
                    echo '    <button class="btn btn-primary btn-block" onclick="viewDoctor(' . $doctor['docid'] . ')">Book Appointment</button>';
                    echo '  </div>';
                    echo '</div>';
                }
            } else {
                echo '<p class="text-center">No doctors available</p>';
            }
            ?>
        </div>
    </div>

    <script>
        function viewDoctor(docid) {
            window.location.href = 'appointments.php?docid=' + docid;
        }
    </script>
</body>
</html>


