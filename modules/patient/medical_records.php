<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'p') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$pid = $_SESSION['pid'];

// Get consultation notes
$consultations_result = $database->query("
    SELECT c.*, d.docname
    FROM consultations c
    LEFT JOIN doctor d ON c.doctor_id = d.docid
    WHERE c.patient_id = $pid
    ORDER BY c.consultation_date DESC
");

// Get prescriptions
$prescriptions_result = $database->query("
    SELECT p.prescription_id, p.prescription_date, p.status, d.docname,
           GROUP_CONCAT(COALESCE(df.drug_name, df.generic_name, 'Medication') SEPARATOR ', ') AS medicines
    FROM prescriptions p
    LEFT JOIN doctor d ON p.prescribed_by_doctor_id = d.docid
    LEFT JOIN prescription_items i ON p.prescription_id = i.prescription_id
    LEFT JOIN drugs_formulary df ON i.drug_id = df.drug_id
    WHERE p.patient_id = $pid
    GROUP BY p.prescription_id
    ORDER BY p.prescription_date DESC
");

// Legacy medical records (if any)
$legacy_records_result = $database->query("
    SELECT m.*, d.docname
    FROM medical_record m
    LEFT JOIN doctor d ON m.docid = d.docid
    WHERE m.pid = $pid
    ORDER BY m.recorddate DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Records - HMS</title>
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
            <li><a href="doctors.php">Find Doctors</a></li>
            <li><a href="appointments.php">My Appointments</a></li>
            <li><a href="medical_records.php" class="active">Medical Records</a></li>
            <li><a href="profile.php">Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>My Medical Records</h1>

        <!-- Consultations -->
        <div class="card">
            <div class="card-header">Consultation Notes</div>
            <div class="card-body">
                <?php
                if ($consultations_result && $consultations_result->num_rows > 0) {
                    while ($consultation = $consultations_result->fetch_assoc()) {
                        echo '<div class="card mb-3">';
                        echo '  <div class="card-header">';
                        echo '    <strong>Dr. ' . htmlspecialchars($consultation['docname'] ?? 'N/A') . '</strong> - ' . date('M d, Y', strtotime($consultation['consultation_date']));
                        echo '  </div>';
                        echo '  <div class="card-body">';
                        echo '    <div style="margin-bottom: 1rem;">';
                        echo '      <strong>Chief Complaint:</strong><br>';
                        echo '      <p>' . nl2br(htmlspecialchars($consultation['chief_complaint'] ?? 'N/A')) . '</p>';
                        echo '    </div>';
                        echo '    <div style="margin-bottom: 1rem;">';
                        echo '      <strong>Notes:</strong><br>';
                        echo '      <p>' . nl2br(htmlspecialchars($consultation['consultation_notes'] ?? 'N/A')) . '</p>';
                        echo '    </div>';
                        echo '    <div>';
                        echo '      <strong>Physical Exam:</strong><br>';
                        echo '      <p>' . nl2br(htmlspecialchars($consultation['physical_examination'] ?? 'N/A')) . '</p>';
                        echo '    </div>';
                        echo '  </div>';
                        echo '</div>';
                    }
                } else {
                    echo '<p class="text-center text-muted">No consultation notes available</p>';
                }
                ?>
            </div>
        </div>

        <!-- Prescriptions -->
        <div class="card">
            <div class="card-header">Prescriptions</div>
            <div class="card-body">
                <?php
                if ($prescriptions_result && $prescriptions_result->num_rows > 0) {
                    while ($rx = $prescriptions_result->fetch_assoc()) {
                        echo '<div class="card mb-3">';
                        echo '  <div class="card-header">';
                        echo '    <strong>Dr. ' . htmlspecialchars($rx['docname'] ?? 'N/A') . '</strong> - ' . date('M d, Y', strtotime($rx['prescription_date']));
                        echo '  </div>';
                        echo '  <div class="card-body">';
                        echo '    <div style="margin-bottom: 0.75rem;">';
                        echo '      <strong>Status:</strong> ' . htmlspecialchars(ucwords(str_replace('_', ' ', $rx['status'] ?? 'draft'))) . '<br>';
                        echo '      <strong>Prescription ID:</strong> #' . htmlspecialchars($rx['prescription_id']) . '<br>';
                        echo '    </div>';
                        echo '    <div>';
                        echo '      <strong>Medicines:</strong><br>';
                        echo '      <p>' . nl2br(htmlspecialchars($rx['medicines'] ?? 'Medication')) . '</p>';
                        echo '    </div>';
                        echo '  </div>';
                        echo '</div>';
                    }
                } else {
                    echo '<p class="text-center text-muted">No prescriptions available</p>';
                }
                ?>
            </div>
        </div>

        <!-- Legacy Medical Records -->
        <div class="card">
            <div class="card-header">Legacy Medical Records</div>
            <div class="card-body">
                <?php
                if ($legacy_records_result && $legacy_records_result->num_rows > 0) {
                    while ($record = $legacy_records_result->fetch_assoc()) {
                        echo '<div class="card mb-3">';
                        echo '  <div class="card-header">';
                        echo '    <strong>Dr. ' . htmlspecialchars($record['docname'] ?? 'N/A') . '</strong> - ' . date('M d, Y', strtotime($record['recorddate']));
                        echo '  </div>';
                        echo '  <div class="card-body">';
                        echo '    <div style="margin-bottom: 1rem;">';
                        echo '      <strong>Diagnosis:</strong><br>';
                        echo '      <p>' . nl2br(htmlspecialchars($record['diagnosis'] ?? 'N/A')) . '</p>';
                        echo '    </div>';
                        echo '    <div style="margin-bottom: 1rem;">';
                        echo '      <strong>Prescription:</strong><br>';
                        echo '      <p>' . nl2br(htmlspecialchars($record['prescription'] ?? 'N/A')) . '</p>';
                        echo '    </div>';
                        echo '    <div>';
                        echo '      <strong>Notes:</strong><br>';
                        echo '      <p>' . nl2br(htmlspecialchars($record['notes'] ?? 'N/A')) . '</p>';
                        echo '    </div>';
                        echo '  </div>';
                        echo '</div>';
                    }
                } else {
                    echo '<p class="text-center text-muted">No legacy records available</p>';
                }
                ?>
            </div>
        </div>
    </div>

    <style>
        .card.mb-3 {
            margin-bottom: 1.5rem;
        }
    </style>
</body>
</html>


