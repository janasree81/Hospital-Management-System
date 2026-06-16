<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'd') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$docid = $_SESSION['docid'];
$docname = $_SESSION['name'];

// Create emergency tables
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

// Accept emergency
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accept_emergency'])) {
    $eid = intval($_POST['eid']);
    
    // Update alert with doctor assignment
    $database->query("UPDATE emergency_alert SET assigned_doctor = $docid WHERE eid = $eid");
    
    // Calculate response time
    $alert_result = $database->query("SELECT alert_time FROM emergency_alert WHERE eid = $eid");
    $alert_data = ($alert_result && $alert_result->num_rows > 0) ? $alert_result->fetch_assoc() : ['alert_time' => date('Y-m-d H:i:s')];
    $response_time = (time() - strtotime($alert_data['alert_time'])) / 60; // in minutes
    
    $database->query("UPDATE emergency_alert SET response_time = $response_time WHERE eid = $eid");
}

// Get emergencies assigned to this doctor
$my_emergencies = $database->query("
    SELECT ea.*, p.pemail as p_email, p.ptel as p_phone FROM emergency_alert ea
    JOIN patient p ON ea.pid = p.pid
    WHERE ea.assigned_doctor = $docid AND ea.alert_status = 'ACTIVE'
    ORDER BY ea.alert_time DESC
");
$my_emergencies_list = ($my_emergencies && $my_emergencies->num_rows > 0) ? $my_emergencies->fetch_all(MYSQLI_ASSOC) : [];

// Get available emergencies (not assigned)
$available_emergencies = $database->query("
    SELECT ea.*, p.pemail as p_email, p.ptel as p_phone FROM emergency_alert ea
    JOIN patient p ON ea.pid = p.pid
    WHERE ea.alert_status = 'ACTIVE' AND (ea.assigned_doctor IS NULL OR ea.assigned_doctor = 0)
    ORDER BY ea.alert_time DESC
    LIMIT 5
");
$available_list = ($available_emergencies && $available_emergencies->num_rows > 0) ? $available_emergencies->fetch_all(MYSQLI_ASSOC) : [];

// Statistics
$my_active = count($my_emergencies_list);
$my_total_result = $database->query("SELECT COUNT(*) as count FROM emergency_alert WHERE assigned_doctor = $docid");
$my_total = ($my_total_result && $my_total_result->num_rows > 0) ? $my_total_result->fetch_assoc()['count'] : 0;
$avg_result = $database->query("SELECT AVG(response_time) as avg FROM emergency_alert WHERE assigned_doctor = $docid AND response_time > 0");
$avg_response = ($avg_result && $avg_result->num_rows > 0) ? round($avg_result->fetch_assoc()['avg'], 2) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency Response - HMS</title>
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
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.3rem;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #666;
        }
        
        .card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .emergency-alert {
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
        
        .alert-header {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 1rem;
            margin-bottom: 1rem;
            align-items: start;
        }
        
        .alert-info h3 {
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .alert-info p {
            margin: 0.3rem 0;
            font-size: 0.9rem;
            color: #555;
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
            font-size: 0.95rem;
            transition: background 0.3s ease;
        }
        
        .btn:hover { background: #764ba2; }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-success:hover { background: #218838; }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-warning:hover { background: #e0a800; }
        
        .alert-details {
            background: white;
            padding: 1rem;
            border-radius: 4px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .detail {
            padding: 0.75rem;
            background: #f9f9f9;
            border-radius: 4px;
        }
        
        .detail strong {
            display: block;
            color: #667eea;
            margin-bottom: 0.3rem;
            font-size: 0.9rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #666;
        }
        
        .assigned-badge {
            display: inline-block;
            background: #28a745;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .new-badge {
            display: inline-block;
            background: #ff4757;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="navbar">
            <h2>???? Emergency Response System</h2>
            <div>
                <a href="dashboard.php">Dashboard</a>
                <a href="appointments.php">Appointments</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
        
        <h1>???? Active Emergency Response</h1>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $my_active; ?></div>
                <div class="stat-label">Active Cases</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $my_total; ?></div>
                <div class="stat-label">Total Handled</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo round($avg_response ?? 0); ?> min</div>
                <div class="stat-label">Avg Response</div>
            </div>
        </div>
        
        <!-- My Active Cases -->
        <div class="card">
            <h2>????????????? My Active Emergency Cases (<?php echo $my_active; ?>)</h2>
            
            <?php if (!empty($my_emergencies_list)): ?>
                <?php foreach ($my_emergencies_list as $emergency): ?>
                    <div class="emergency-alert">
                        <div class="alert-header">
                            <div class="alert-info">
                                <h3>???? Patient #<?php echo $emergency['pid']; ?> - <?php echo htmlspecialchars($emergency['patient_name']); ?>
                                    <span class="assigned-badge">??? ASSIGNED TO YOU</span>
                                </h3>
                                <p><strong>Alert Time:</strong> <?php echo date('M d, Y H:i:s', strtotime($emergency['alert_time'])); ?></p>
                                <p><strong>Location:</strong> ???? <?php echo htmlspecialchars($emergency['patient_location']); ?></p>
                            </div>
                            <div>
                                <p style="font-size: 1.2rem; font-weight: bold; color: #ff4757;">
                                    ?????? <?php echo intval((time() - strtotime($emergency['alert_time'])) / 60); ?> min ago
                                </p>
                            </div>
                        </div>
                        
                        <div class="alert-details">
                            <div class="detail">
                                <strong>???? Description</strong>
                                <?php echo htmlspecialchars($emergency['description']); ?>
                            </div>
                            <div class="detail">
                                <strong>???? Phone</strong>
                                <?php echo htmlspecialchars($emergency['patient_phone'] ?? 'N/A'); ?>
                            </div>
                            <div class="detail">
                                <strong>???? Email</strong>
                                <?php echo htmlspecialchars($emergency['p_email'] ?? 'N/A'); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    ??? <strong>No Active Cases</strong> - You don't have any active emergency cases assigned.
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Available Emergencies -->
        <div class="card">
            <h2>???? Available Emergency Cases</h2>
            <p style="color: #666; margin-bottom: 1rem;">These emergencies need doctor assignment. Click "Accept" to take the case.</p>
            
            <?php if (!empty($available_list)): ?>
                <?php foreach ($available_list as $emergency): ?>
                    <div class="emergency-alert">
                        <div class="alert-header">
                            <div class="alert-info">
                                <h3>???? Patient #<?php echo $emergency['pid']; ?> - <?php echo htmlspecialchars($emergency['patient_name']); ?>
                                    <span class="new-badge">???? NEW</span>
                                </h3>
                                <p><strong>Alert Time:</strong> <?php echo date('M d, Y H:i:s', strtotime($emergency['alert_time'])); ?></p>
                                <p><strong>Location:</strong> ???? <?php echo htmlspecialchars($emergency['patient_location']); ?></p>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="eid" value="<?php echo $emergency['eid']; ?>">
                                <button type="submit" name="accept_emergency" class="btn btn-success" onclick="return confirm('Accept this emergency case?');">
                                    ??? ACCEPT CASE
                                </button>
                            </form>
                        </div>
                        
                        <div class="alert-details">
                            <div class="detail">
                                <strong>???? Description</strong>
                                <?php echo htmlspecialchars($emergency['description']); ?>
                            </div>
                            <div class="detail">
                                <strong>???? Phone</strong>
                                <?php echo htmlspecialchars($emergency['patient_phone'] ?? 'N/A'); ?>
                            </div>
                            <div class="detail">
                                <strong>???? Email</strong>
                                <?php echo htmlspecialchars($emergency['p_email'] ?? 'N/A'); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    ??? <strong>No Available Cases</strong> - All emergencies are currently assigned.
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>


