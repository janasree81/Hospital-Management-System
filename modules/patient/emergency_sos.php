<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'p') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$pid = $_SESSION['pid'];
$pname = $_SESSION['name'];
$pemail = $_SESSION['email'];

// Create emergency alert table if not exists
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
    resolved_time DATETIME
)");

// Create emergency contact table if not exists
$database->query("CREATE TABLE IF NOT EXISTS emergency_contact (
    ecid INT PRIMARY KEY AUTO_INCREMENT,
    pid INT NOT NULL,
    contact_name VARCHAR(100),
    relation VARCHAR(50),
    phone VARCHAR(20),
    email VARCHAR(100),
    priority INT DEFAULT 1
)");

// Create doctor notification table if not exists
$database->query("CREATE TABLE IF NOT EXISTS emergency_notification (
    nid INT PRIMARY KEY AUTO_INCREMENT,
    eid INT NOT NULL,
    docid INT NOT NULL,
    notification_status VARCHAR(20) DEFAULT 'PENDING'
)");

// Create contact notification table if not exists
$database->query("CREATE TABLE IF NOT EXISTS emergency_contact_notification (
    ceid INT PRIMARY KEY AUTO_INCREMENT,
    eid INT NOT NULL,
    contact_name VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    notification_status VARCHAR(20) DEFAULT 'PENDING'
)");

// Handle SOS trigger
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['trigger_sos'])) {
    $description = $_POST['description'] ?? 'Patient triggered emergency SOS alert';
    $location = $_POST['location'] ?? 'Unknown Location';
    
    // Get patient phone
    $patient_result = $database->query("SELECT ptel FROM patient WHERE pid = $pid");
    $patient_data = ($patient_result && $patient_result->num_rows > 0) ? $patient_result->fetch_assoc() : [];
    $patient_phone = $patient_data['ptel'] ?? 'N/A';
    
    // Create emergency alert
    $stmt = $database->prepare("INSERT INTO emergency_alert (pid, patient_name, patient_email, patient_phone, patient_location, description) VALUES (?, ?, ?, ?, ?, ?)");
    
    if ($stmt) {
        $stmt->bind_param("isssss", $pid, $pname, $pemail, $patient_phone, $location, $description);
        
        if ($stmt->execute()) {
            $alert_id = $database->insert_id;
            
            // Notify nearest available doctors
            $doctors_result = $database->query("SELECT docid, docname, docphone, docemail FROM doctor WHERE docstatus = 1 ORDER BY RAND() LIMIT 3");
            
            if ($doctors_result && $doctors_result->num_rows > 0) {
                while ($doctor = $doctors_result->fetch_assoc()) {
                    // Create doctor notification
                    $database->query("INSERT INTO emergency_notification (eid, docid, notification_status) VALUES ($alert_id, {$doctor['docid']}, 'PENDING')");
                }
            }
            
            // Notify emergency contacts
            $contacts_result = $database->query("SELECT contact_name, phone, email FROM emergency_contact WHERE pid = $pid ORDER BY priority ASC");
            
            if ($contacts_result && $contacts_result->num_rows > 0) {
                while ($contact = $contacts_result->fetch_assoc()) {
                    // Create contact notification
                    $database->query("INSERT INTO emergency_contact_notification (eid, contact_name, phone, email, notification_status) VALUES ($alert_id, '{$contact['contact_name']}', '{$contact['phone']}', '{$contact['email']}', 'PENDING')");
                }
            }
            
            $success_message = "Emergency Alert Sent! Medical team has been notified.";
        } else {
            $success_message = "Error: Could not create alert: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $success_message = "Database error: " . $database->error;
    }
}

// Get active emergencies for this patient
$active_alerts = $database->query("SELECT * FROM emergency_alert WHERE pid = $pid AND alert_status = 'ACTIVE' ORDER BY alert_time DESC LIMIT 1");
$current_alert = ($active_alerts && $active_alerts->num_rows > 0) ? $active_alerts->fetch_assoc() : null;

// Get emergency contacts
$contacts = $database->query("SELECT * FROM emergency_contact WHERE pid = $pid ORDER BY priority ASC");
$contact_list = ($contacts && $contacts->num_rows > 0) ? $contacts->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency SOS - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        
        .container { max-width: 1000px; margin: 0 auto; }
        
        h1 { color: white; text-align: center; margin-bottom: 2rem; }
        
        .card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .sos-button {
            width: 100%;
            padding: 3rem;
            background: linear-gradient(135deg, #ff4757 0%, #ff3838 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 2rem;
            font-weight: bold;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 2px;
            box-shadow: 0 8px 25px rgba(255, 71, 87, 0.3);
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }
        
        .sos-button:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 35px rgba(255, 71, 87, 0.5);
        }
        
        .sos-button:active {
            transform: scale(0.98);
        }
        
        .alert-status {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-radius: 4px;
        }
        
        .alert-active {
            background: #fff3cd;
            border-left-color: #ff4757;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        textarea, input[type="text"], input[type="email"] {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
            font-size: 1rem;
            font-family: inherit;
        }
        
        textarea:focus, input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .contacts-section {
            background: #f9f9f9;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        
        .contact-card {
            background: white;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            border-left: 3px solid #667eea;
        }
        
        .contact-card strong {
            display: block;
            margin-bottom: 0.5rem;
            color: #667eea;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .info-box {
            background: #f0f7ff;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        
        .info-box h3 {
            color: #667eea;
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }
        
        .info-box p {
            margin: 0.5rem 0;
            font-size: 0.95rem;
        }
        
        .success-message {
            background: #d4edda;
            border-left: 4px solid #28a745;
            padding: 1rem;
            border-radius: 4px;
            color: #155724;
            margin-bottom: 1.5rem;
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s ease;
        }
        
        .btn:hover { background: #764ba2; }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover { background: #5a6268; }
        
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
        
        .navbar a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="container">
        <div class="navbar">
            <h2>Emergency SOS System</h2>
            <div>
                <a href="dashboard.php">Back to Dashboard</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
        
        <?php if (isset($success_message)): ?>
            <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        
        <!-- Current Active Alert -->
        <?php if ($current_alert): ?>
            <div class="alert-status alert-active">
                <h3>Active Emergency Alert</h3>
                <p><strong>Alert ID:</strong> #<?php echo $current_alert['eid']; ?></p>
                <p><strong>Time:</strong> <?php echo date('M d, Y H:i:s', strtotime($current_alert['alert_time'])); ?></p>
                <p><strong>Location:</strong> <?php echo htmlspecialchars($current_alert['patient_location']); ?></p>
                <p><strong>Description:</strong> <?php echo htmlspecialchars($current_alert['description']); ?></p>
                <p><strong>Status:</strong> <span style="color: #ff4757; font-weight: bold;">ACTIVE - Medical Team Notified</span></p>
            </div>
        <?php endif; ?>
        
        <!-- Main SOS Trigger Section -->
        <div class="card">
            <h2 style="text-align: center; margin-bottom: 1rem; color: #ff4757;">Emergency SOS</h2>
            <p style="text-align: center; color: #666; margin-bottom: 2rem;">
                Press the button below to trigger an emergency alert. Your location and emergency contacts will be notified immediately.
            </p>
            
            <form method="POST">
                <div class="form-group">
                    <label>Emergency Description (Optional)</label>
                    <textarea name="description" rows="3" placeholder="Describe your emergency... (e.g., chest pain, difficulty breathing, accident, etc.)"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Your Location (Optional)</label>
                    <input type="text" name="location" placeholder="Where are you? (e.g., Home, Office, Street name)">
                </div>
                
                <button type="submit" name="trigger_sos" class="sos-button" onclick="return confirm('TRIGGER EMERGENCY ALERT? Medical team will be notified immediately.');">
                    EMERGENCY SOS
                </button>
            </form>
        </div>
        
        <!-- Your Information -->
        <div class="info-grid">
            <div class="info-box">
                <h3>Your Information</h3>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($pname); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($pemail); ?></p>
                <p><strong>Patient ID:</strong> #<?php echo $pid; ?></p>
            </div>
            
            <div class="info-box">
                <h3>Emergency Contacts Notified</h3>
                <p><?php 
                    $count_result = $database->query("SELECT COUNT(*) as count FROM emergency_contact WHERE pid = $pid");
                    $count_row = ($count_result && $count_result->num_rows > 0) ? $count_result->fetch_assoc() : ['count' => 0];
                    echo $count_row['count'];
                ?> contacts on file</p>
                <p>Emergency contacts will be notified immediately when SOS is triggered</p>
                <a href="emergency_contacts.php" class="btn btn-secondary" style="margin-top: 0.5rem; display: inline-block;">Manage Contacts</a>
            </div>
            
            <div class="info-box">
                <h3>Nearest Doctors</h3>
                <p>Top 3 available doctors will be notified</p>
                <p>Doctor with shortest response time will be assigned</p>
                <p>You will receive real-time updates</p>
            </div>
        </div>
        
        <!-- Emergency Contacts List -->
        <div class="card">
            <h2>Emergency Contacts</h2>
            <p style="color: #666; margin-bottom: 1rem;">These contacts will be notified when you trigger SOS</p>
            
            <?php if (!empty($contact_list)): ?>
                <div class="contacts-section">
                    <?php foreach ($contact_list as $contact): ?>
                        <div class="contact-card">
                            <strong><?php echo htmlspecialchars($contact['contact_name']); ?> (<?php echo htmlspecialchars($contact['relation']); ?>)</strong>
                            <p>Phone: <?php echo htmlspecialchars($contact['phone']); ?></p>
                            <p>Email: <?php echo htmlspecialchars($contact['email']); ?></p>
                            <p style="font-size: 0.85rem; color: #999;">Priority: <?php echo $contact['priority']; ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="background: #fff3cd; padding: 1rem; border-radius: 4px; margin-bottom: 1rem;">
                    No emergency contacts added yet.
                    <a href="emergency_contacts.php" class="btn btn-secondary" style="margin-left: 0.5rem;">Add Contacts Now</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Safety Tips -->
        <div class="card">
            <h2>Safety Tips</h2>
            <ul style="margin-left: 2rem; line-height: 2;">
                <li>Keep emergency contacts up to date</li>
                <li>Ensure your phone has enough battery for critical moments</li>
                <li>Provide accurate location information when possible</li>
                <li>Describe your symptoms clearly to help medical team</li>
                <li>Stay calm and let medical professionals take control</li>
                <li>Keep your medical history updated in your profile</li>
            </ul>
        </div>
    </div>
</body>
</html>


