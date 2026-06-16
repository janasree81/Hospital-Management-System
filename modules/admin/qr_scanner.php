<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$patient_data = null;
$error = '';
$success_message = '';
$medical_history = [];
$current_appointments = [];
$recent_prescriptions = [];

// Handle Quick Check-in
if (isset($_GET['quick_checkin']) && intval($_GET['quick_checkin']) > 0) {
    $pid = intval($_GET['quick_checkin']);
    
    // Verify patient exists
    $check_stmt = $database->prepare("SELECT pid FROM patient WHERE pid = ?");
    $check_stmt->bind_param("i", $pid);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        // Get available counter
        $counter_stmt = $database->prepare("
            SELECT counter_id FROM hospital_counters 
            WHERE counter_status = 'active' 
            ORDER BY counter_id ASC 
            LIMIT 1
        ");
        $counter_stmt->execute();
        $counter_result = $counter_stmt->get_result();
        
        if ($counter_result->num_rows > 0) {
            $counter = $counter_result->fetch_assoc();
            $counter_id = $counter['counter_id'];
            
            // Get next queue number
            $queue_stmt = $database->prepare("
                SELECT MAX(queue_number) as max_queue 
                FROM counter_allocations 
                WHERE counter_id = ? 
                AND DATE(assigned_time) = CURDATE()
            ");
            $queue_stmt->bind_param("i", $counter_id);
            $queue_stmt->execute();
            $queue_result = $queue_stmt->get_result();
            $queue_data = $queue_result->fetch_assoc();
            $next_queue = ($queue_data['max_queue'] ?? 0) + 1;
            
            // Add patient to counter queue
            $insert_stmt = $database->prepare("
                INSERT INTO counter_allocations 
                (patient_id, counter_id, queue_number, status, assigned_time) 
                VALUES (?, ?, ?, 'waiting', NOW())
            ");
            $insert_stmt->bind_param("iii", $pid, $counter_id, $next_queue);
            
            if ($insert_stmt->execute()) {
                $success_message = "✅ Patient checked in to Counter #" . $counter_id . " | Queue #" . $next_queue;
            } else {
                $error = "Failed to check in patient: " . $database->error;
            }
        } else {
            $error = "No active counters available for check-in";
        }
    } else {
        $error = "Patient not found";
    }
}

// Handle QR Data Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Check manual PID first (priority over QR data)
    if (isset($_POST['manual_pid']) && !empty($_POST['manual_pid'])) {
        // Manual PID entry
        $pid = intval($_POST['manual_pid']);
        
        if ($pid > 0) {
            $stmt = $database->prepare("SELECT * FROM patient WHERE pid = ?");
            $stmt->bind_param("i", $pid);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $patient_data = $result->fetch_assoc();
                    $history_stmt->execute();
                    $medical_history = $history_stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
                }
                
                // Fetch recent appointments
                $appt_stmt = $database->prepare("
                    SELECT a.*, d.docname, s.spec_name 
                    FROM appointment a
                    LEFT JOIN doctor d ON a.docid = d.docid
                    LEFT JOIN specialization s ON d.spec_id = s.spec_id
                    WHERE a.pid = ? 
                    ORDER BY a.adate DESC 
                    LIMIT 5
                ");
                if ($appt_stmt) {
                    $appt_stmt->bind_param("i", $patient_data['pid']);
                    $appt_stmt->execute();
                    $current_appointments = $appt_stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
                }
                
                // Fetch recent prescriptions
                $rx_stmt = $database->prepare("
                    SELECT * FROM prescriptions 
                    WHERE pid = ? 
                    ORDER BY prescription_date DESC 
                    LIMIT 5
                ");
                if ($rx_stmt) {
                    $rx_stmt->bind_param("i", $patient_data['pid']);
                    $rx_stmt->execute();
                    $recent_prescriptions = $rx_stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
                }
            } else {
                $error = "Patient with ID #" . $pid . " not found";
            }
        } else {
            $error = "Please enter a valid patient ID";
        }
    } elseif (isset($_POST['qr_data']) && !empty(trim($_POST['qr_data']))) {
        // Parse QR data: HMS|PID:XX|NAME:XXX|EMAIL:XXX
        $qr_data = trim($_POST['qr_data']);
        
        if (strpos($qr_data, 'HMS|PID:') === 0) {
            // Valid QR format - extract PID
            preg_match('/PID:(\d+)/', $qr_data, $matches);
            if (isset($matches[1])) {
                $pid = intval($matches[1]);
                
                // Get patient details
                $stmt = $database->prepare("SELECT * FROM patient WHERE pid = ?");
                $stmt->bind_param("i", $pid);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $patient_data = $result->fetch_assoc();
                    
                    // Fetch recent appointments
                    $appt_stmt = $database->prepare("
                        SELECT a.*, d.docname, s.spec_name 
                        FROM appointment a
                        LEFT JOIN doctor d ON a.docid = d.docid
                        LEFT JOIN specialization s ON d.spec_id = s.spec_id
                        WHERE a.pid = ? 
                        ORDER BY a.adate DESC 
                        LIMIT 5
                    ");
                    if ($appt_stmt) {
                        $appt_stmt->bind_param("i", $patient_data['pid']);
                        $appt_stmt->execute();
                        $current_appointments = $appt_stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
                    }
                    
                    // Fetch recent prescriptions
                    $rx_stmt = $database->prepare("
                        SELECT * FROM prescriptions 
                        WHERE pid = ? 
                        ORDER BY prescription_date DESC 
                        LIMIT 5
                    ");
                    if ($rx_stmt) {
                        $rx_stmt->bind_param("i", $patient_data['pid']);
                        $rx_stmt->execute();
                        $recent_prescriptions = $rx_stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
                    }
                } else {
                    $error = "Patient not found with this QR code";
                }
            } else {
                $error = "Invalid QR code format";
            }
        } else {
            $error = "Not a valid HMS patient QR code";
        }
    } else {
        $error = "Please enter a Patient ID or paste QR code data";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Scanner - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.3.1/dist/jsQR.js"></script>
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">???? HMS Admin</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="doctors.php">Doctors</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="schedules.php">Schedules</a></li>
            <li><a href="billing.php">Billing</a></li>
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
            <li><a href="patients.php">???? Manage Patients</a></li>
            <li><a href="doctors.php">????????????? Manage Doctors</a></li>
            <li><a href="appointments.php">???? Appointments</a></li>
            <li><a href="schedules.php">???? Schedules</a></li>
            <li><a href="billing.php">???? Billing</a></li>
            <li><a href="qr_scanner.php" class="active">???? QR Scanner</a></li>
            <li><a href="reports.php">???? Reports</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>???? Patient QR Scanner</h1>

        <!-- QR Input Section -->
        <div class="card" style="margin-bottom: 2rem;">
            <div class="card-header">Scan or Enter Patient QR</div>
            <div class="card-body">
                <form method="POST" style="display: grid; gap: 1rem;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div>
                            <label style="font-weight: 600; margin-bottom: 0.5rem; display: block;">Manual PID Entry</label>
                            <div style="display: flex; gap: 0.5rem;">
                                <input type="number" name="manual_pid" class="form-control" placeholder="Enter Patient ID (e.g., 34)" style="flex: 1;">
                                <button type="submit" name="search_pid" class="btn btn-primary">???? Search</button>
                            </div>
                        </div>
                        <div>
                            <label style="font-weight: 600; margin-bottom: 0.5rem; display: block;">QR Code Data</label>
                            <textarea name="qr_data" class="form-control" placeholder="Paste QR data here (HMS|PID:XX...)" style="padding: 0.5rem;"></textarea>
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-success" style="width: 100%; padding: 0.75rem;">???? Scan QR / Load Patient</button>
                    </div>
                </form>

                <?php if ($success_message): ?>
                    <div style="margin-top: 1rem; padding: 1rem; background: #d4edda; border-left: 4px solid #28a745; color: #155724; border-radius: 4px;">
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div style="margin-top: 1rem; padding: 1rem; background: #fee; border-left: 4px solid #f00; color: #c33; border-radius: 4px;">
                        ?????? <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Patient Details Section -->
        <?php if ($patient_data): ?>
        <div class="card" style="margin-bottom: 2rem; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none;">
            <div class="card-header" style="background: transparent; color: white;">
                ??? Patient Found - ID: #<?php echo $patient_data['pid']; ?>
            </div>
            <div class="card-body">
                <h2 style="margin: 0 0 1rem 0;"><?php echo htmlspecialchars($patient_data['pname']); ?></h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <div>
                        <p style="margin: 0.5rem 0 0.2rem 0; opacity: 0.9; font-size: 0.9rem;">???? Email</p>
                        <p style="margin: 0; font-weight: 600;"><?php echo htmlspecialchars($patient_data['pemail']); ?></p>
                    </div>
                    <div>
                        <p style="margin: 0.5rem 0 0.2rem 0; opacity: 0.9; font-size: 0.9rem;">???? Phone</p>
                        <p style="margin: 0; font-weight: 600;"><?php echo htmlspecialchars($patient_data['ptel'] ?? 'N/A'); ?></p>
                    </div>
                    <div>
                        <p style="margin: 0.5rem 0 0.2rem 0; opacity: 0.9; font-size: 0.9rem;">???? NIC</p>
                        <p style="margin: 0; font-weight: 600;"><?php echo htmlspecialchars($patient_data['pnic']); ?></p>
                    </div>
                    <div>
                        <p style="margin: 0.5rem 0 0.2rem 0; opacity: 0.9; font-size: 0.9rem;">???? Status</p>
                        <p style="margin: 0; font-weight: 600;"><?php echo ($patient_data['pstatus'] == 1) ? '???? Active' : '???? Inactive'; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Medical History & Recent Data -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
            <!-- Recent Appointments -->
            <div class="card">
                <div class="card-header">???? Recent Appointments</div>
                <div class="card-body">
                    <?php if (!empty($current_appointments)): ?>
                        <div style="max-height: 300px; overflow-y: auto;">
                            <?php foreach ($current_appointments as $appt): ?>
                                <div style="padding: 1rem 0; border-bottom: 1px solid #eee;">
                                    <p style="margin: 0; font-weight: 600; color: #667eea;">
                                        <?php echo htmlspecialchars($appt['docname'] ?? 'N/A'); ?>
                                    </p>
                                    <p style="margin: 0.3rem 0; font-size: 0.9rem; color: #666;">
                                        <?php echo date('M d, Y g:i A', strtotime($appt['adate'] ?? 'now')); ?>
                                    </p>
                                    <p style="margin: 0; font-size: 0.85rem;">
                                        <strong>Status:</strong> <span style="<?php echo $appt['astatus'] == 'Completed' ? 'color: #28a745;' : 'color: #ff9800;'; ?>">
                                            <?php echo htmlspecialchars($appt['astatus'] ?? 'Pending'); ?>
                                        </span>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #999;">No recent appointments</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Action Buttons -->
        <div style="margin-bottom: 2rem; padding: 1.5rem; background: #f8f9fa; border-radius: 8px; border-left: 4px solid #667eea;">
            <h3 style="margin-top: 0; color: #333;">???? Quick Actions</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <a href="?quick_checkin=<?php echo $patient_data['pid']; ?>" class="btn btn-success" style="text-align: center; padding: 0.75rem; background: #28a745; color: white; text-decoration: none; border-radius: 4px; font-weight: 600;">
                    ✅ Quick Check-in
                </a>
                <a href="admission_desk.php?pid=<?php echo $patient_data['pid']; ?>" class="btn btn-primary" style="text-align: center; padding: 0.75rem; background: #667eea; color: white; text-decoration: none; border-radius: 4px; font-weight: 600;">
                    ???? Admission Desk
                </a>
            </div>
        </div>

        <!-- Detailed Patient Information -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
            <!-- Personal Information -->
            <div class="card">
                <div class="card-header">???? Personal Information</div>
                <div class="card-body">
                    <p><strong>Date of Birth:</strong> <?php echo $patient_data['pdob'] ? date('M d, Y', strtotime($patient_data['pdob'])) : 'N/A'; ?></p>
                    <p><strong>Gender:</strong> <?php echo htmlspecialchars($patient_data['psex'] ?? 'N/A'); ?></p>
                    <p><strong>Marital Status:</strong> <?php echo htmlspecialchars($patient_data['pmaritalstatus'] ?? 'N/A'); ?></p>
                    <p><strong>Occupation:</strong> <?php echo htmlspecialchars($patient_data['poccupation'] ?? 'N/A'); ?></p>
                </div>
            </div>

            <!-- Contact Information -->
            <div class="card">
                <div class="card-header">???? Contact Information</div>
                <div class="card-body">
                    <p><strong>Address:</strong> <?php echo htmlspecialchars($patient_data['paddress'] ?? 'N/A'); ?></p>
                    <p><strong>Emergency Contact:</strong> <?php echo htmlspecialchars($patient_data['pemergencyname'] ?? 'N/A'); ?></p>
                    <p><strong>Relation:</strong> <?php echo htmlspecialchars($patient_data['pemergencyrelation'] ?? 'N/A'); ?></p>
                    <p><strong>Emergency Phone:</strong> <?php echo htmlspecialchars($patient_data['pemergencyphone'] ?? 'N/A'); ?></p>
                </div>
            </div>

            <!-- Medical Information -->
            <div class="card">
                <div class="card-header">???? Medical Information</div>
                <div class="card-body">
                    <p><strong>Blood Group:</strong> <?php echo htmlspecialchars($patient_data['pbloodgroup'] ?? 'N/A'); ?></p>
                    <p><strong>Height:</strong> <?php echo htmlspecialchars($patient_data['pheight'] ?? 'N/A'); ?> cm</p>
                    <p><strong>Weight:</strong> <?php echo htmlspecialchars($patient_data['pweight'] ?? 'N/A'); ?> kg</p>
                    <p><strong>Allergies:</strong> <?php echo htmlspecialchars($patient_data['pallergies'] ?? 'None'); ?></p>
                </div>
            </div>

            <!-- Medical History -->
            <div class="card">
                <div class="card-header">???? Medical History</div>
                <div class="card-body">
                    <p><strong>Medical History:</strong></p>
                    <p style="font-size: 0.9rem; color: #666;"><?php echo htmlspecialchars($patient_data['pmedicalhistory'] ?? 'None'); ?></p>
                    <p style="margin-top: 1rem;"><strong>Surgical History:</strong></p>
                    <p style="font-size: 0.9rem; color: #666;"><?php echo htmlspecialchars($patient_data['psurgicalhistory'] ?? 'None'); ?></p>
                </div>
            </div>

            <!-- Insurance Information -->
            <div class="card">
                <div class="card-header">??????? Insurance Information</div>
                <div class="card-body">
                    <p><strong>Provider:</strong> <?php echo htmlspecialchars($patient_data['pinsuranceprovider'] ?? 'N/A'); ?></p>
                    <p><strong>Policy Number:</strong> <?php echo htmlspecialchars($patient_data['ppolicynumber'] ?? 'N/A'); ?></p>
                    <p><strong>Guarantor:</strong> <?php echo htmlspecialchars($patient_data['pguarantorname'] ?? 'N/A'); ?></p>
                    <p><strong>Guarantor Relation:</strong> <?php echo htmlspecialchars($patient_data['pguarantorrelation'] ?? 'N/A'); ?></p>
                </div>
            </div>

            <!-- Lifestyle Information -->
            <div class="card">
                <div class="card-header">???? Lifestyle Information</div>
                <div class="card-body">
                    <p><strong>Smoking:</strong> <?php echo htmlspecialchars($patient_data['psmoking'] ?? 'N/A'); ?></p>
                    <p><strong>Alcohol:</strong> <?php echo htmlspecialchars($patient_data['palcohol'] ?? 'N/A'); ?></p>
                    <p><strong>Current Medications:</strong></p>
                    <p style="font-size: 0.9rem; color: #666;"><?php echo htmlspecialchars($patient_data['pmedications'] ?? 'None'); ?></p>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div style="margin-top: 2rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            <a href="patients.php?edit=<?php echo $patient_data['pid']; ?>" class="btn btn-primary" style="text-align: center; padding: 0.75rem;">?????? Edit Patient</a>
            <a href="appointments.php?pid=<?php echo $patient_data['pid']; ?>" class="btn btn-info" style="text-align: center; padding: 0.75rem; background: #17a2b8; color: white;">???? View Appointments</a>
            <a href="../doctor/patient_details.php?pid=<?php echo $patient_data['pid']; ?>" class="btn btn-success" style="text-align: center; padding: 0.75rem;">???? Full Patient Profile</a>
        </div>
        <?php else: ?>
            <div style="text-align: center; padding: 3rem; background: #f9f9f9; border-radius: 8px; color: #666;">
                <p style="font-size: 1.2rem;">???? Scan a patient's QR code or enter their Patient ID to view details</p>
                <p style="font-size: 0.9rem;">or use the automatic QR scanner above</p>
            </div>
        <?php endif; ?>
    </div>

    <style>
        .form-control {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
        }
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-block;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5568d3;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-success:hover {
            background: #218838;
        }
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        .btn-info:hover {
            background: #138496;
        }
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            font-weight: 600;
        }
        .card-body {
            padding: 1.5rem;
        }
        .card-body p {
            margin: 0.75rem 0;
        }
    </style>
</body>
</html>


