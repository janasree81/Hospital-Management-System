<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'p') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$pid = $_SESSION['pid'];

// Get statistics
$appointment_count = $database->query("SELECT COUNT(*) as count FROM appointment WHERE pid = $pid")->fetch_assoc()['count'];

// Get patient details
$stmt = $database->prepare("SELECT * FROM patient WHERE pid = ?");
$stmt->bind_param("i", $pid);
$stmt->execute();
$patient = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php" class="active">Dashboard</a></li>
            <li><a href="emergency_sos.php" style="background: #ffe6e6; color: #ff4757; font-weight: bold;">Emergency SOS</a></li>
            <li><a href="emergency_contacts.php">Emergency Contacts</a></li>
            <li><a href="doctors.php">Find Doctors</a></li>
            <li><a href="appointments.php">My Appointments</a></li>
            <li><a href="../registration/online_registration.php">New Appointment</a></li>
            <li><a href="medical_records.php">Medical Records</a></li>
            <li><a href="billing.php">Billing</a></li>
            <li><a href="qr_code.php">My QR Code</a></li>
            <li><a href="profile.php">Settings</a></li>
            <li><a href="../complaints/patient_complaints.php">File Complaint</a></li>
            <li><a href="raise_query.php" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-weight: bold;">Raise Query</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>Patient Dashboard</h1>
        
        <!-- Statistics -->
        <div class="dashboard-grid">
            <div class="stat-card primary">
                <p>Total Appointments</p>
                <h3><?php echo $appointment_count; ?></h3>
            </div>
            <div class="stat-card success">
                <p>Account Status</p>
                <h3>Active</h3>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">Quick Actions</div>
            <div class="card-body">
                <a href="doctors.php" class="btn btn-primary">Find Doctors</a>
                <a href="../registration/online_registration.php" class="btn btn-success">Book Appointment</a>
                <a href="appointments.php" class="btn btn-secondary">View Appointments</a>
                <a href="medical_records.php" class="btn btn-info">Medical Records</a>
                <a href="profile.php" class="btn btn-warning">Edit Profile</a>
                <a href="../complaints/patient_complaints.php" class="btn btn-danger">File Complaint</a>
                <a href="raise_query.php" class="btn" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">Raise Query</a>
            </div>
        </div>

        <!-- Patient Information -->
        <div class="card">
            <div class="card-header">Your Information</div>
            <div class="card-body">
                <div class="form-row full">
                    <div>
                        <strong>Name:</strong> <?php echo htmlspecialchars($patient['pname']); ?>
                    </div>
                </div>
                <div class="form-row full" style="margin-top: 1rem;">
                    <div>
                        <strong>Email:</strong> <?php echo htmlspecialchars($patient['pemail']); ?>
                    </div>
                </div>
                <div class="form-row full" style="margin-top: 1rem;">
                    <div>
                        <strong>Phone:</strong> <?php echo htmlspecialchars($patient['ptel']); ?>
                    </div>
                </div>
                <div class="form-row full" style="margin-top: 1rem;">
                    <div>
                        <strong>Address:</strong> <?php echo htmlspecialchars($patient['paddress']); ?>
                    </div>
                </div>
                <div class="form-row" style="margin-top: 1rem;">
                    <div>
                        <strong>NIC:</strong> <?php echo htmlspecialchars($patient['pnic']); ?>
                    </div>
                    <div>
                        <strong>Date of Birth:</strong> <?php echo date('M d, Y', strtotime($patient['pdob'])); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Appointments -->
        <div class="card">
            <div class="card-header">Your Recent Appointments</div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT a.*, d.docname 
                                FROM appointment a 
                                JOIN schedule s ON a.scheduleid = s.scheduleid 
                                JOIN doctor d ON s.docid = d.docid 
                                WHERE a.pid = $pid 
                                ORDER BY a.appodate DESC LIMIT 5";
                        $result = $database->query($sql);
                        
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>Dr. " . htmlspecialchars($row['docname']) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($row['appodate'])) . "</td>";
                                echo "<td>" . $row['appotime'] . "</td>";
                                echo "<td><span class='badge " . ($row['appstatus'] == 'Confirmed' ? 'success' : 'warning') . "'>" . $row['appstatus'] . "</span></td>";
                                echo "<td><a href='appointments.php' class='btn btn-sm btn-primary'>View</a></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center'>No appointments yet</td></tr>";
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
        .badge.warning { background-color: #ffe0b2; color: #e65100; }
    </style>
</body>
</html>


