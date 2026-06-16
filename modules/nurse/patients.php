<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'n') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

// Get all patients
$patients_result = $database->query("
    SELECT DISTINCT p.* 
    FROM patient p 
    JOIN appointment a ON p.pid = a.pid 
    ORDER BY p.pname
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patients - HMS Nurse</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="navbar">
        <div class="navbar-brand">HMS Nurse</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="patients.php" class="active">Patients</a></li>
            <li><a href="tasks.php">Tasks</a></li>
        </ul>
        <div class="navbar-user">
            <span>Nurse <?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <div class="main-content">
        <h1>Patients in Care</h1>
        
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Blood Group</th>
                            <th>Allergies</th>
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
                                echo "<td><strong>" . htmlspecialchars($patient['pbloodgroup'] ?? 'N/A') . "</strong></td>";
                                echo "<td>" . htmlspecialchars(substr($patient['pallergies'] ?? 'None', 0, 30)) . "</td>";
                                echo "<td><a href='../admin/patient_lookup.php?patient_id=" . $patient['pid'] . "' class='btn btn-sm btn-primary' target='_blank'>View</a></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center'>No patients</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <style>
        .table { width: 100%; border-collapse: collapse; }
        .table th { background: #f5f5f5; padding: 12px; text-align: left; font-weight: 600; border-bottom: 2px solid #ddd; }
        .table td { padding: 12px; border-bottom: 1px solid #eee; }
        .card { background: white; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-top: 20px; }
        .card-body { padding: 20px; }
    </style>
</body>
</html>


