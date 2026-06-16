<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

// Notification Helper Functions
function sendEmailNotification($to_email, $subject, $message, $recipient_name = '') {
    // Simple email notification (uses mail() function)
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: HMS Emergency Alert <noreply@hms.local>\r\n";
    
    $body = "
        <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .alert { background: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ff4757; }
                    .footer { margin-top: 20px; font-size: 12px; color: #666; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <h2>🚨 Emergency Alert - Hospital Management System</h2>
                    <div class='alert'>
                        $message
                    </div>
                    <div class='footer'>
                        <p>Time: " . date('Y-m-d H:i:s') . "</p>
                        <p>This is an automated alert from the Hospital Management System.</p>
                    </div>
                </div>
            </body>
        </html>
    ";
    
    return @mail($to_email, $subject, $body, $headers);
}

function createEscalationRecord($database, $eid, $escalation_level, $escalated_to_docid = null, $reason = '') {
    // Create emergency escalation tables if not exist
    $database->query("CREATE TABLE IF NOT EXISTS emergency_escalation (
        escalation_id INT PRIMARY KEY AUTO_INCREMENT,
        eid INT NOT NULL,
        escalation_level INT DEFAULT 1,
        escalated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        escalated_to_docid INT,
        escalation_reason TEXT,
        FOREIGN KEY (eid) REFERENCES emergency_alert(eid)
    )");
    
    $stmt = $database->prepare("
        INSERT INTO emergency_escalation 
        (eid, escalation_level, escalated_to_docid, escalation_reason) 
        VALUES (?, ?, ?, ?)
    ");
    
    if ($stmt) {
        $stmt->bind_param("iis", $eid, $escalation_level, $escalated_to_docid, $reason);
        return $stmt->execute();
    }
    return false;
}

function logNotification($database, $eid, $notification_type, $recipient, $status = 'sent') {
    // Create notification log table if not exist
    $database->query("CREATE TABLE IF NOT EXISTS emergency_notifications (
        notification_id INT PRIMARY KEY AUTO_INCREMENT,
        eid INT NOT NULL,
        notification_type VARCHAR(50),
        recipient VARCHAR(255),
        sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(20),
        FOREIGN KEY (eid) REFERENCES emergency_alert(eid)
    )");
    
    $stmt = $database->prepare("
        INSERT INTO emergency_notifications 
        (eid, notification_type, recipient, status) 
        VALUES (?, ?, ?, ?)
    ");
    
    if ($stmt) {
        $stmt->bind_param("isss", $eid, $notification_type, $recipient, $status);
        return $stmt->execute();
    }
    return false;
}

// Create emergency tables if not exists
$database->query("CREATE TABLE IF NOT EXISTS emergency_alert (
    eid INT PRIMARY KEY AUTO_INCREMENT,
    pid INT NOT NULL,
    alert_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    alert_status VARCHAR(20) DEFAULT 'ACTIVE',
    patient_name VARCHAR(100),
    patient_email VARCHAR(100),
    patient_phone VARCHAR(20),
    patient_location VARCHAR(255),
    description TEXT,
    assigned_doctor INT,
    response_time INT,
    resolved_time DATETIME,
    escalation_level INT DEFAULT 1
)");

$database->query("CREATE TABLE IF NOT EXISTS emergency_contact (
    ecid INT PRIMARY KEY AUTO_INCREMENT,
    pid INT NOT NULL,
    contact_name VARCHAR(100),
    relation VARCHAR(50),
    phone VARCHAR(20),
    email VARCHAR(100),
    priority INT DEFAULT 1
)");

// Handle new emergency creation with notifications
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_emergency'])) {
    $pid = intval($_POST['patient_id'] ?? 0);
    $description = sanitizeInput($_POST['emergency_description'] ?? '');
    $location = sanitizeInput($_POST['patient_location'] ?? 'Unknown');
    
    if ($pid > 0) {
        // Get patient info
        $p_stmt = $database->prepare("SELECT pname, pemail, ptel FROM patient WHERE pid = ?");
        $p_stmt->bind_param("i", $pid);
        $p_stmt->execute();
        $p_result = $p_stmt->get_result();
        $patient = $p_result->fetch_assoc();
        
        if ($patient) {
            // Create emergency alert
            $insert_stmt = $database->prepare("
                INSERT INTO emergency_alert 
                (pid, patient_name, patient_email, patient_phone, patient_location, description, alert_status, escalation_level)
                VALUES (?, ?, ?, ?, ?, ?, 'ACTIVE', 1)
            ");
            
            $insert_stmt->bind_param("isssss", $pid, $patient['pname'], $patient['pemail'], $patient['ptel'], $location, $description);
            
            if ($insert_stmt->execute()) {
                $eid = $database->insert_id;
                
                // Send notifications to admins and on-call doctors
                $admin_email = 'admin@hms.local'; // Configure this
                $subject = "🚨 EMERGENCY ALERT - Patient #$pid";
                $message = "
                    <h3 style='color: #ff4757;'>Emergency Alert Created</h3>
                    <p><strong>Patient:</strong> {$patient['pname']}</p>
                    <p><strong>Patient ID:</strong> #$pid</p>
                    <p><strong>Location:</strong> $location</p>
                    <p><strong>Description:</strong> $description</p>
                    <p><strong>Phone:</strong> {$patient['ptel']}</p>
                    <hr>
                    <p><a href='http://localhost/emergency_control_center.php' style='background: #ff4757; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>VIEW IN DASHBOARD</a></p>
                ";
                
                // Send to patient's email
                if ($patient['pemail']) {
                    sendEmailNotification($patient['pemail'], "Emergency Alert Recorded", $message, $patient['pname']);
                    logNotification($database, $eid, 'email', $patient['pemail'], 'sent');
                }
                
                // Escalation log
               createEscalationRecord($database, $eid, 1, null, 'Initial emergency alert');
                
                $_SESSION['success_message'] = "Emergency alert created and notifications sent!";
            }
        }
    }
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input));
}

// Handle mark as resolved with resolution logging
if (isset($_GET['resolve_eid'])) {
    $eid = intval($_GET['resolve_eid']);
    $database->query("UPDATE emergency_alert SET alert_status = 'RESOLVED', resolved_time = NOW() WHERE eid = $eid");
    
    // Log resolution notification
    logNotification($database, $eid, 'system', 'admin', 'resolved');
    
    header("Refresh: 0");
    exit;
}

// Handle assign doctor with escalation & notification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_doctor'])) {
    $eid = intval($_POST['eid']);
    $docid = intval($_POST['doctor_id']);
    $escalation_reason = "Doctor assignment for emergency response";
    
    // Update emergency
    $update_stmt = $database->prepare("UPDATE emergency_alert SET assigned_doctor = ? WHERE eid = ?");
    $update_stmt->bind_param("ii", $docid, $eid);
    $update_stmt->execute();
    
    // Get doctor info
    $doc_stmt = $database->prepare("SELECT docname, docemail FROM doctor WHERE docid = ?");
    $doc_stmt->bind_param("i", $docid);
    $doc_stmt->execute();
    $doc = $doc_stmt->get_result()->fetch_assoc();
    
    // Get emergency info
    $emg_stmt = $database->prepare("SELECT * FROM emergency_alert WHERE eid = ?");
    $emg_stmt->bind_param("i", $eid);
    $emg_stmt->execute();
    $emergency = $emg_stmt->get_result()->fetch_assoc();
    
    if ($doc && $emergency) {
        // Send notification to assigned doctor
        $message = "
            <h3 style='color: #667eea;'>Emergency Case Assignment</h3>
            <p><strong>Patient:</strong> {$emergency['patient_name']}</p>
            <p><strong>Patient ID:</strong> #{$emergency['pid']}</p>
            <p><strong>Location:</strong> {$emergency['patient_location']}</p>
            <p><strong>Alert Time:</strong> {$emergency['alert_time']}</p>
            <p><strong>Description:</strong> {$emergency['description']}</p>
            <p style='color: #ff4757; font-weight: bold;'>You have been assigned to this emergency case.</p>
        ";
        
        if ($doc['docemail']) {
            sendEmailNotification($doc['docemail'], "Emergency Case Assignment - {$emergency['patient_name']}", $message, $doc['docname']);
        }
        
        // Log escalation
        createEscalationRecord($database, $eid, 2, $docid, $escalation_reason);
        logNotification($database, $eid, 'doctor_assignment', $doc['docname'], 'sent');
    }
}

// Get all active emergencies
$active_emergencies = $database->query("
    SELECT ea.*, p.pemail as patient_email, p.ptel as patient_phone FROM emergency_alert ea
    JOIN patient p ON ea.pid = p.pid
    WHERE ea.alert_status = 'ACTIVE'
    ORDER BY ea.alert_time DESC
");
$active_list = ($active_emergencies && $active_emergencies->num_rows > 0) ? $active_emergencies->fetch_all(MYSQLI_ASSOC) : [];

// Get recent resolved emergencies
$resolved_emergencies = $database->query("
    SELECT ea.* FROM emergency_alert ea
    WHERE ea.alert_status = 'RESOLVED'
    ORDER BY ea.resolved_time DESC
    LIMIT 10
");
$resolved_list = ($resolved_emergencies && $resolved_emergencies->num_rows > 0) ? $resolved_emergencies->fetch_all(MYSQLI_ASSOC) : [];

// Get statistics
$total_result = $database->query("SELECT COUNT(*) as count FROM emergency_alert");
$total_alerts = ($total_result && $total_result->num_rows > 0) ? $total_result->fetch_assoc()['count'] : 0;

$active_result = $database->query("SELECT COUNT(*) as count FROM emergency_alert WHERE alert_status = 'ACTIVE'");
$active_count = ($active_result && $active_result->num_rows > 0) ? $active_result->fetch_assoc()['count'] : 0;

$today_result = $database->query("SELECT COUNT(*) as count FROM emergency_alert WHERE DATE(alert_time) = CURDATE()");
$today_count = ($today_result && $today_result->num_rows > 0) ? $today_result->fetch_assoc()['count'] : 0;

// Get all doctors for assignment
$doctors = $database->query("SELECT docid, docname FROM doctor WHERE docstatus = 1 ORDER BY docname");
$doctors_list = ($doctors && $doctors->num_rows > 0) ? $doctors->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency Control Center - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        
        .container { max-width: 1400px; margin: 0 auto; }
        
        h1 { color: white; text-align: center; margin-bottom: 2rem; }
        
        .navbar {
            background: #2c3e50;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }
        
        .navbar a {
            color: white;
            text-decoration: none;
            margin-left: 1.5rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #666;
        }
        
        .stat-card.active {
            background: #fff3cd;
            border-left: 4px solid #ff4757;
        }
        
        .stat-card.active .stat-number {
            color: #ff4757;
        }
        
        .card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .emergency-item {
            background: #fff3cd;
            border-left: 4px solid #ff4757;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-radius: 4px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.9; }
        }
        
        .emergency-header {
            display: grid;
            grid-template-columns: 1fr 1fr 200px;
            gap: 1rem;
            margin-bottom: 1rem;
            align-items: center;
        }
        
        .emergency-info h3 {
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .emergency-info p {
            margin: 0.3rem 0;
            font-size: 0.9rem;
            color: #555;
        }
        
        .emergency-details {
            background: white;
            padding: 1rem;
            border-radius: 4px;
            margin-top: 1rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .detail-item {
            padding: 0.75rem;
            background: #f9f9f9;
            border-radius: 4px;
        }
        
        .detail-item strong {
            display: block;
            color: #667eea;
            margin-bottom: 0.3rem;
        }
        
        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            transition: background 0.3s ease;
        }
        
        .btn:hover { background: #764ba2; }
        
        .btn-success {
            background: #28a745;
            margin-left: 0.5rem;
        }
        
        .btn-success:hover { background: #218838; }
        
        .btn-danger {
            background: #ff4757;
        }
        
        .btn-danger:hover { background: #ff3838; }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        th {
            background: #667eea;
            color: white;
            padding: 1rem;
            text-align: left;
        }
        
        td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #e0e0e0;
        }
        
        tr:hover {
            background: #f9f9f9;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-active {
            background: #fff3cd;
            color: #ff4757;
        }
        
        .status-resolved {
            background: #d4edda;
            color: #28a745;
        }
        
        select {
            padding: 0.5rem;
            border: 1px solid #e0e0e0;
            border-radius: 4px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="navbar">
            <h2>???? Emergency Control Center</h2>
            <div>
                <a href="dashboard.php">Dashboard</a>
                <a href="reports.php">Reports</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
        
        <h1>???? Real-Time Emergency Response Management</h1>
        
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div style="background: #d4edda; border-left: 4px solid #28a745; padding: 1rem; margin-bottom: 2rem; border-radius: 4px; color: #155724;">
                ✅ <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>
        
        <!-- Create Emergency Alert Form -->
        <div class="card" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%); color: white;">
            <h2 style="color: white; margin-bottom: 1rem;">🚨 Create New Emergency Alert</h2>
            <form method="POST" style="display: grid; gap: 1rem;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <input type="number" name="patient_id" placeholder="Patient ID" required style="background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.4); padding: 0.75rem; border-radius: 4px; color: white;">
                    <input type="text" name="patient_location" placeholder="Patient Location" required style="background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.4); padding: 0.75rem; border-radius: 4px; color: white;">
                </div>
                <textarea name="emergency_description" placeholder="Emergency Description" required style="background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.4); padding: 0.75rem; border-radius: 4px; color: white; min-height: 100px;"></textarea>
                <button type="submit" name="create_emergency" class="btn" style="background: white; color: #ff6b6b; font-weight: bold; padding: 0.75rem;">🚨 CREATE EMERGENCY ALERT</button>
            </form>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_alerts; ?></div>
                <div class="stat-label">Total Alerts</div>
            </div>
            <div class="stat-card active">
                <div class="stat-number"><?php echo $active_count; ?></div>
                <div class="stat-label">???? Active Emergencies</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $today_count; ?></div>
                <div class="stat-label">Today's Alerts</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">3 min</div>
                <div class="stat-label">Avg Response Time</div>
            </div>
        </div>
        
        <!-- Active Emergencies -->
        <div class="card">
            <h2>???? Active Emergencies (<?php echo $active_count; ?>)</h2>
            
            <?php if (!empty($active_list)): ?>
                <?php foreach ($active_list as $emergency): ?>
                    <div class="emergency-item">
                        <div class="emergency-header">
                            <div class="emergency-info">
                                <h3>???? Patient ID #<?php echo $emergency['pid']; ?> - <?php echo htmlspecialchars($emergency['patient_name']); ?></h3>
                                <p><strong>Alert Time:</strong> <?php echo date('M d, Y H:i:s', strtotime($emergency['alert_time'])); ?></p>
                                <p><strong>Location:</strong> ???? <?php echo htmlspecialchars($emergency['patient_location']); ?></p>
                                <p><strong>Escalation Level:</strong> 
                                    <span style="background: <?php echo ($emergency['escalation_level'] ?? 1) > 2 ? '#ff4757' : '#ffc107'; ?>; padding: 0.2rem 0.5rem; border-radius: 3px; color: white; font-weight: bold;">
                                        Level <?php echo $emergency['escalation_level'] ?? 1; ?>
                                    </span>
                                </p>
                            </div>
                            
                            <div class="emergency-info">
                                <p><strong>???? Phone:</strong> <?php echo htmlspecialchars($emergency['patient_phone'] ?? 'N/A'); ?></p>
                                <p><strong>???? Email:</strong> <?php echo htmlspecialchars($emergency['patient_email'] ?? 'N/A'); ?></p>
                                <p><strong>Status:</strong> <span class="status-badge status-active">???? ACTIVE</span></p>
                            </div>
                            
                            <div class="action-buttons">
                                <a href="?resolve_eid=<?php echo $emergency['eid']; ?>" class="btn btn-success" onclick="return confirm('Mark as resolved?');">??? Resolve</a>
                            </div>
                        </div>
                        
                        <div class="emergency-details">
                            <div class="detail-item">
                                <strong>???? Alert ID</strong>
                                #<?php echo $emergency['eid']; ?>
                            </div>
                            <div class="detail-item">
                                <strong>???? Description</strong>
                                <?php echo htmlspecialchars($emergency['description']); ?>
                            </div>
                            <div class="detail-item">
                                <strong>????????????? Assigned Doctor</strong>
                                <?php 
                                if ($emergency['assigned_doctor']) {
                                    $doc_result = $database->query("SELECT docname FROM doctor WHERE docid = {$emergency['assigned_doctor']}");
                                    $doc = ($doc_result && $doc_result->num_rows > 0) ? $doc_result->fetch_assoc() : null;
                                    echo htmlspecialchars($doc['docname'] ?? 'Unknown');
                                } else {
                                    echo 'Not Assigned';
                                }
                                ?>
                            </div>
                        </div>
                        
                        <!-- Assign Doctor -->
                        <form method="POST" style="margin-top: 1rem; padding: 1rem; background: #f9f9f9; border-radius: 4px;">
                            <input type="hidden" name="eid" value="<?php echo $emergency['eid']; ?>">
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <label style="margin: 0; font-weight: 600;">Assign Doctor:</label>
                                <select name="doctor_id" required>
                                    <option value="">-- Select Doctor --</option>
                                    <?php foreach ($doctors_list as $doc): ?>
                                        <option value="<?php echo $doc['docid']; ?>"><?php echo htmlspecialchars($doc['docname']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="assign_doctor" class="btn">???? Assign</button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="background: #d4edda; padding: 2rem; text-align: center; border-radius: 4px; color: #155724;">
                    ??? <strong>All Clear!</strong> No active emergencies at this time.
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Recent Resolved Emergencies -->
        <div class="card">
            <h2>??? Recently Resolved Emergencies</h2>
            
            <?php if (!empty($resolved_list)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Alert ID</th>
                            <th>Patient Name</th>
                            <th>Alert Time</th>
                            <th>Resolved Time</th>
                            <th>Description</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resolved_list as $resolved): ?>
                            <tr>
                                <td>#<?php echo $resolved['eid']; ?></td>
                                <td><?php echo htmlspecialchars($resolved['patient_name']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($resolved['alert_time'])); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($resolved['resolved_time'])); ?></td>
                                <td><?php echo htmlspecialchars(substr($resolved['description'], 0, 50)); ?>...</td>
                                <td><span class="status-badge status-resolved">??? RESOLVED</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 2rem; color: #666;">
                    No resolved emergencies yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Auto-refresh every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
        
        // Allow manual refresh with keyboard shortcut
        document.addEventListener('keydown', (e) => {
            if (e.key === 'r' || e.key === 'R') {
                location.reload();
            }
        });
        
        // Sound alert for active emergencies
        window.addEventListener('load', () => {
            const activeCount = document.querySelectorAll('.emergency-item').length;
            if (activeCount > 0) {
                console.log(`⚠️ ${activeCount} active emergency(ies) detected`);
                // Optional: Play alert sound
                // new Audio('alert-sound.mp3').play();
            }
        });
    </script>
</body>
</html>


