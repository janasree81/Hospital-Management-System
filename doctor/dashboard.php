<?php
session_start();

// Check if doctor is logged in
if (!isset($_SESSION['email']) || $_SESSION['usertype'] !== 'd') {
    header('Location: ../index.php');
    exit;
}

require '../config/database.php';

$docid = $_SESSION['docid'];
$docname = $_SESSION['name'] ?? 'Doctor';

// Get statistics
$stats = array();

// 1. Appointments (support DB variants with/without appointment.docid)
$stats['appointments'] = 0;
$hasDocIdColumn = false;
$docid_col_result = $database->query("SHOW COLUMNS FROM appointment LIKE 'docid'");
if ($docid_col_result && $docid_col_result->num_rows > 0) {
    $hasDocIdColumn = true;
}

if ($hasDocIdColumn) {
    $apt_query = "SELECT COUNT(*) as count FROM appointment WHERE docid = $docid";
} else {
    // Fallback for older dumps where appointment is not directly linked to doctor.
    $apt_query = "SELECT COUNT(*) as count FROM appointment";
}

$apt_result = $database->query($apt_query);
if ($apt_result && ($row = $apt_result->fetch_assoc())) {
    $stats['appointments'] = $row['count'];
}

// 2. Pending Clarifications
$stats['pending_clarifications'] = 0;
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
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            font-size: 28px;
        }

        .user-info {
            text-align: right;
        }

        .user-info p {
            margin: 5px 0;
            font-size: 14px;
        }

        .logout-btn {
            background: white;
            color: #667eea;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 10px;
        }

        .logout-btn:hover {
            background: #f0f0f0;
        }

        .content {
            padding: 40px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .stat-card h3 {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 15px;
            text-transform: uppercase;
        }

        .stat-card .number {
            font-size: 36px;
            font-weight: bold;
        }

        .modules-section {
            margin-top: 40px;
        }

        .modules-section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
        }

        .modules-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .module-card {
            background: #f9f9f9;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .module-card:hover {
            border-color: #667eea;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
            transform: translateY(-2px);
        }

        .module-card a {
            text-decoration: none;
            color: #333;
            display: block;
        }

        .module-icon {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .module-name {
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }

        .module-desc {
            font-size: 12px;
            color: #999;
        }

        .badge {
            display: inline-block;
            background: #ff6b6b;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            line-height: 24px;
            font-size: 12px;
            margin-top: 5px;
        }

        .badge.zero {
            background: #ccc;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div>
                <h1>👨‍⚕️ Doctor Dashboard</h1>
            </div>
            <div class="user-info">
                <p><strong><?php echo htmlspecialchars($docname); ?></strong></p>
                <p><?php echo htmlspecialchars($_SESSION['email']); ?></p>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </header>

        <div class="content">
            <!-- Statistics -->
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

            <!-- Modules Section -->
            <div class="modules-section">
                <h2>Quick Access Modules</h2>
                <div class="modules-grid">
                    <div class="module-card">
                        <a href="consultation_dashboard.php">
                            <div class="module-icon">💊</div>
                            <div class="module-name">E-Prescriptions</div>
                            <div class="module-desc">Create and manage prescriptions</div>
                        </a>
                    </div>

                    <div class="module-card">
                        <a href="prescription_clarifications.php">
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
                        <a href="../modules/doctor/appointments.php">
                            <div class="module-icon">📅</div>
                            <div class="module-name">Appointments</div>
                            <div class="module-desc">View and manage appointments</div>
                        </a>
                    </div>

                    <div class="module-card">
                        <a href="../modules/doctor/patients.php">
                            <div class="module-icon">👥</div>
                            <div class="module-name">Patients</div>
                            <div class="module-desc">View patient information</div>
                        </a>
                    </div>

                    <div class="module-card">
                        <a href="../modules/doctor/schedules.php">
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
