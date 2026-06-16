<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] !== 'd') {
    header('Location: ../index.php');
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$docid = $_SESSION['docid'];
$docname = $_SESSION['name'] ?? 'Doctor';

$stats = array(
    'appointments' => 0,
    'pending_clarifications' => 0
);

$has_docid_column = false;
$docid_col_result = $database->query("SHOW COLUMNS FROM appointment LIKE 'docid'");
if ($docid_col_result && $docid_col_result->num_rows > 0) {
    $has_docid_column = true;
}

$apt_query = $has_docid_column
    ? "SELECT COUNT(*) as count FROM appointment WHERE docid = $docid"
    : "SELECT COUNT(*) as count FROM appointment";

$apt_result = $database->query($apt_query);
if ($apt_result && ($row = $apt_result->fetch_assoc())) {
    $stats['appointments'] = $row['count'];
}

$clarif_table_result = $database->query("SHOW TABLES LIKE 'prescription_clarifications'");
if ($clarif_table_result && $clarif_table_result->num_rows > 0) {
    $clarif_count_query = "SELECT COUNT(*) as pending_count FROM prescription_clarifications WHERE doctor_id = $docid AND status = 'pending'";
    $clarif_result = $database->query($clarif_count_query);
    if ($clarif_result && ($row = $clarif_result->fetch_assoc())) {
        $stats['pending_clarifications'] = $row['pending_count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - Hospital Management System</title>
    <!-- styles moved to css/fivora.css -->
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/../../includes/header.php'; ?>
        <div style="background:white; padding:12px; border-radius:8px; margin-top:12px; display:flex; justify-content:space-between; align-items:center;">
            <div><h2 style="margin:0;">👨‍⚕️ Doctor Dashboard</h2></div>
            <div style="text-align:right;">
                <div style="font-weight:700;"><?php echo htmlspecialchars($docname); ?></div>
                <div style="font-size:0.9rem; color:#666;"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
            </div>
        </div>

        <div class="content">
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>📅 Appointments</h3>
                    <div class="number"><?php echo $stats['appointments'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h3>❓ Pending Clarifications</h3>
                    <div class="number"><?php echo $stats['pending_clarifications'] ?? 0; ?></div>
                </div>
            </div>

            <div class="modules-section">
                <h2>Quick Access Modules</h2>
                <div class="modules-grid">
                    <div class="module-card">
                        <a href="../../doctor/consultation_dashboard.php">
                            <div class="module-icon">💊</div>
                            <div class="module-name">E-Prescriptions</div>
                            <div class="module-desc">Create and manage prescriptions</div>
                        </a>
                    </div>

                    <div class="module-card">
                        <a href="../../doctor/prescription_clarifications.php">
                            <div class="module-icon">❓</div>
                            <div class="module-name">Clarifications</div>
                            <div class="module-desc">Pharmacy clarification requests</div>
                            <?php if (($stats['pending_clarifications'] ?? 0) > 0): ?>
                            <div class="badge"><?php echo $stats['pending_clarifications']; ?></div>
                            <?php else: ?>
                            <div class="badge zero">0</div>
                            <?php endif; ?>
                        </a>
                    </div>

                    <div class="module-card">
                        <a href="appointments.php">
                            <div class="module-icon">📅</div>
                            <div class="module-name">Appointments</div>
                            <div class="module-desc">View and manage appointments</div>
                        </a>
                    </div>

                    <div class="module-card">
                        <a href="patients.php">
                            <div class="module-icon">👥</div>
                            <div class="module-name">Patients</div>
                            <div class="module-desc">View patient information</div>
                        </a>
                    </div>

                    <div class="module-card">
                        <a href="schedules.php">
                            <div class="module-icon">🗓️</div>
                            <div class="module-name">Schedules</div>
                            <div class="module-desc">Manage your schedules</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>


