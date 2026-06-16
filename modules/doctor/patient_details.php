<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'd') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$docid = $_SESSION['docid'];
$patient_id = $_GET['id'];

// Get patient details
$patient_result = $database->query("
    SELECT p.*
    FROM patient p
    JOIN appointment a ON p.pid = a.pid
    JOIN schedule s ON a.scheduleid = s.scheduleid
    WHERE p.pid = $patient_id AND s.docid = $docid
    LIMIT 1
");

if ($patient_result->num_rows == 0) {
    header("Location: patients.php?error=Patient not found");
    exit;
}

$patient = $patient_result->fetch_assoc();

// Get patient's appointments
$appointments_result = $database->query("
    SELECT a.*, s.title, s.scheduledate, s.scheduletime
    FROM appointment a
    JOIN schedule s ON a.scheduleid = s.scheduleid
    WHERE a.pid = $patient_id
    ORDER BY a.appodate DESC
");

// Get patient's medical records
$medical_records = $database->query("
    SELECT * FROM medical_record
    WHERE pid = $patient_id
    ORDER BY recorddate DESC
");

// Get patient's billing records
$billing_records = $database->query("
    SELECT * FROM billing
    WHERE pid = $patient_id
    ORDER BY billdate DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Details - HMS</title>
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
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h1>Patient Details</h1>
            <a href="patients.php" class="btn btn-secondary">Back to Patients</a>
        </div>

        <!-- Personal Information -->
        <div class="card" style="margin-top: 20px;">
            <div class="card-header" style="background-color: #007bff; color: white; padding: 15px; font-weight: bold;">
                Personal Information
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <strong>Name:</strong> <?php echo htmlspecialchars($patient['pname']); ?><br>
                        <strong>Email:</strong> <?php echo htmlspecialchars($patient['pemail']); ?><br>
                        <strong>Phone:</strong> <?php echo htmlspecialchars($patient['ptel']); ?><br>
                        <strong>NIC/ID:</strong> <?php echo htmlspecialchars($patient['pnic']); ?><br>
                        <strong>Date of Birth:</strong> <?php echo date('M d, Y', strtotime($patient['pdob'])); ?><br>
                    </div>
                    <div>
                        <strong>Gender:</strong> <?php echo htmlspecialchars($patient['psex'] ?? 'N/A'); ?><br>
                        <strong>Marital Status:</strong> <?php echo htmlspecialchars($patient['pmaritalstatus'] ?? 'N/A'); ?><br>
                        <strong>Occupation:</strong> <?php echo htmlspecialchars($patient['poccupation'] ?? 'N/A'); ?><br>
                        <strong>Address:</strong> <?php echo htmlspecialchars($patient['paddress']); ?><br>
                    </div>
                </div>
            </div>
        </div>

        <!-- Emergency Contact -->
        <div class="card">
            <div class="card-header" style="background-color: #dc3545; color: white; padding: 15px; font-weight: bold;">
                Emergency Contact
            </div>
            <div class="card-body">
                <strong>Name:</strong> <?php echo htmlspecialchars($patient['pemergencyname'] ?? 'N/A'); ?><br>
                <strong>Relationship:</strong> <?php echo htmlspecialchars($patient['pemergencyrelation'] ?? 'N/A'); ?><br>
                <strong>Phone:</strong> <?php echo htmlspecialchars($patient['pemergencyphone'] ?? 'N/A'); ?><br>
            </div>
        </div>

        <!-- Medical History -->
        <div class="card">
            <div class="card-header" style="background-color: #28a745; color: white; padding: 15px; font-weight: bold;">
                Medical History
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <strong>Previous Medical Conditions:</strong><br>
                        <p style="background: #f0f0f0; padding: 10px; border-radius: 4px;">
                            <?php echo nl2br(htmlspecialchars($patient['pmedicalhistory'] ?? 'None')); ?>
                        </p>
                        <strong>Surgical History:</strong><br>
                        <p style="background: #f0f0f0; padding: 10px; border-radius: 4px;">
                            <?php echo nl2br(htmlspecialchars($patient['psurgicalhistory'] ?? 'None')); ?>
                        </p>
                    </div>
                    <div>
                        <strong>Allergies:</strong><br>
                        <p style="background: #ffe6e6; padding: 10px; border-radius: 4px; color: #d32f2f;">
                            <?php echo nl2br(htmlspecialchars($patient['pallergies'] ?? 'None')); ?>
                        </p>
                        <strong>Current Medications:</strong><br>
                        <p style="background: #f0f0f0; padding: 10px; border-radius: 4px;">
                            <?php echo nl2br(htmlspecialchars($patient['pmedications'] ?? 'None')); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lifestyle & Biometrics -->
        <div class="card">
            <div class="card-header" style="background-color: #17a2b8; color: white; padding: 15px; font-weight: bold;">
                Lifestyle & Biometrics
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 15px; text-align: center;">
                    <div>
                        <strong>Blood Group</strong><br>
                        <p style="font-size: 1.5rem; color: #d32f2f; font-weight: bold;">
                            <?php echo htmlspecialchars($patient['pbloodgroup'] ?? 'N/A'); ?>
                        </p>
                    </div>
                    <div>
                        <strong>Height (cm)</strong><br>
                        <p style="font-size: 1.2rem;">
                            <?php echo htmlspecialchars($patient['pheight'] ?? 'N/A'); ?>
                        </p>
                    </div>
                    <div>
                        <strong>Weight (kg)</strong><br>
                        <p style="font-size: 1.2rem;">
                            <?php echo htmlspecialchars($patient['pweight'] ?? 'N/A'); ?>
                        </p>
                    </div>
                    <div>
                        <strong>BMI</strong><br>
                        <p style="font-size: 1.2rem;">
                            <?php 
                            if ($patient['pheight'] && $patient['pweight']) {
                                $height_m = $patient['pheight'] / 100;
                                $bmi = $patient['pweight'] / ($height_m * $height_m);
                                echo number_format($bmi, 1);
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </p>
                    </div>
                </div>
                <br>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <strong>Smoking Status:</strong> <?php echo htmlspecialchars($patient['psmoking'] ?? 'N/A'); ?>
                    </div>
                    <div>
                        <strong>Alcohol Consumption:</strong> <?php echo htmlspecialchars($patient['palcohol'] ?? 'N/A'); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Insurance & Billing -->
        <div class="card">
            <div class="card-header" style="background-color: #ffc107; color: #333; padding: 15px; font-weight: bold;">
                Insurance & Billing
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <strong>Insurance Provider:</strong> <?php echo htmlspecialchars($patient['pinsuranceprovider'] ?? 'N/A'); ?><br>
                        <strong>Policy Number:</strong> <?php echo htmlspecialchars($patient['ppolicynumber'] ?? 'N/A'); ?>
                    </div>
                    <div>
                        <strong>Guarantor Name:</strong> <?php echo htmlspecialchars($patient['pguarantorname'] ?? 'N/A'); ?><br>
                        <strong>Guarantor Relationship:</strong> <?php echo htmlspecialchars($patient['pguarantorrelation'] ?? 'N/A'); ?><br>
                        <strong>Guarantor Phone:</strong> <?php echo htmlspecialchars($patient['pguarantorphone'] ?? 'N/A'); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Appointments -->
        <div class="card">
            <div class="card-header" style="background-color: #6f42c1; color: white; padding: 15px; font-weight: bold;">
                Appointments
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Schedule Title</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($appointments_result->num_rows > 0) {
                            while ($appt = $appointments_result->fetch_assoc()) {
                                $status = $appt['appstatus'];
                                $status_class = ($status == 'Completed' ? 'success' : ($status == 'Cancelled' ? 'danger' : 'warning'));
                                echo "<tr>";
                                echo "<td>" . date('M d, Y', strtotime($appt['appodate'])) . "</td>";
                                echo "<td>" . $appt['appotime'] . "</td>";
                                echo "<td><span class='badge " . $status_class . "'>" . $status . "</span></td>";
                                echo "<td>" . htmlspecialchars($appt['title'] ?? 'N/A') . "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' class='text-center'>No appointments</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Medical Records -->
        <div class="card">
            <div class="card-header" style="background-color: #20c997; color: white; padding: 15px; font-weight: bold;">
                Medical Records
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Diagnosis</th>
                            <th>Prescription</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($medical_records->num_rows > 0) {
                            while ($record = $medical_records->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . date('M d, Y', strtotime($record['recorddate'])) . "</td>";
                                echo "<td>" . htmlspecialchars($record['diagnosis'] ?? 'N/A') . "</td>";
                                echo "<td>" . htmlspecialchars($record['prescription'] ?? 'N/A') . "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='3' class='text-center'>No medical records</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Billing Records -->
        <div class="card">
            <div class="card-header" style="background-color: #fd7e14; color: white; padding: 15px; font-weight: bold;">
                Billing Records
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($billing_records->num_rows > 0) {
                            while ($bill = $billing_records->fetch_assoc()) {
                                $status = $bill['billstatus'];
                                $status_class = ($status == 'Paid' ? 'success' : 'warning');
                                echo "<tr>";
                                echo "<td>" . date('M d, Y', strtotime($bill['billdate'])) . "</td>";
                                echo "<td>Rs " . number_format($bill['billamount'], 2) . "</td>";
                                echo "<td>" . htmlspecialchars($bill['billdescription'] ?? 'N/A') . "</td>";
                                echo "<td><span class='badge " . $status_class . "'>" . $status . "</span></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' class='text-center'>No billing records</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <style>
        .card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .card-header {
            border-bottom: 1px solid #ddd;
        }

        .card-body {
            padding: 20px;
        }

        .badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .badge.success { background-color: #c8e6c9; color: #1b5e20; }
        .badge.warning { background-color: #fff3cd; color: #856404; }
        .badge.danger { background-color: #ffcdd2; color: #b71c1c; }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: #f5f5f5;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #ddd;
        }

        .table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }

        .text-center {
            text-align: center;
        }
    </style>
</body>
</html>


