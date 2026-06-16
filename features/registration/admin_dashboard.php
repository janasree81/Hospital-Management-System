<?php
/**
 * Registration System Admin Dashboard
 * Comprehensive monitoring and management of registration & queue system
 */

session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$message = '';
$error = '';

// Check if system is initialized (tables exist)
$check_table = $database->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'edoc' AND TABLE_NAME = 'queue_management'");
$system_initialized = $check_table && $check_table->num_rows > 0;

if (!$system_initialized) {
    die('
    <div style="max-width: 600px; margin: 50px auto; padding: 30px; background: #fff3cd; border: 2px solid #ff9800; border-radius: 8px; font-family: Arial, sans-serif;">
        <h2 style="color: #d32f2f; margin-top: 0;">???? System Not Initialized</h2>
        <p style="color: #333; font-size: 16px; line-height: 1.6;">The registration system has not been set up yet. Database tables are missing.</p>
        <p style="color: #666; font-size: 14px;"><strong>Next Step:</strong> Click the button below to initialize the system and create all required tables.</p>
        <a href="setup_registration_system.php" style="display: inline-block; background: #2196F3; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; font-weight: bold; font-size: 16px; margin-top: 20px;">
            ?????? Run System Setup
        </a>
        <p style="color: #666; font-size: 12px; margin-top: 30px;">This will create all necessary database tables and configure the registration system.</p>
    </div>
    ');
}

// Handle slot creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_slots'])) {
    $doctor_id = $_POST['doctor_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $time_slots = isset($_POST['time_slots']) ? $_POST['time_slots'] : [];
    $duration = $_POST['duration'] ?? 30;
    
    if (!$doctor_id || !$start_date || !$end_date || empty($time_slots)) {
        $error = 'Please fill in all required fields';
    } else {
        $created = 0;
        $current_date = new DateTime($start_date);
        $end = new DateTime($end_date);
        
        while ($current_date <= $end) {
            if ($current_date->format('N') < 6) {
                foreach ($time_slots as $time) {
                    $date_str = $current_date->format('Y-m-d');
                    $stmt = $database->prepare("
                        INSERT INTO appointment_slots 
                        (doctor_id, appointment_date, appointment_time, duration_minutes, max_patients, slot_status)
                        VALUES (?, ?, ?, ?, ?, 'available')
                        ON DUPLICATE KEY UPDATE duration_minutes = VALUES(duration_minutes)
                    ");
                    $max_patients = 1;
                    $stmt->bind_param("issii", $doctor_id, $date_str, $time, $duration, $max_patients);
                    if ($stmt->execute()) {
                        $created++;
                    }
                }
            }
            $current_date->add(new DateInterval('P1D'));
        }
        
        $message = "Created $created appointment slots";
    }
}

// Fetch statistics
$today = date('Y-m-d');
$stats = [
    'today_appointments' => 0,
    'today_completed' => 0,
    'today_no_show' => 0,
    'current_waiting' => 0,
    'pending_reminders' => 0,
    'pending_sync' => 0
];

// Safely fetch each statistic
$result = $database->query("SELECT COUNT(*) as count FROM queue_management WHERE appointment_date = '$today'");
if ($result) $stats['today_appointments'] = $result->fetch_assoc()['count'];

$result = $database->query("SELECT COUNT(*) as count FROM queue_management WHERE appointment_date = '$today' AND status = 'completed'");
if ($result) $stats['today_completed'] = $result->fetch_assoc()['count'];

$result = $database->query("SELECT COUNT(*) as count FROM queue_management WHERE appointment_date = '$today' AND status = 'no_show'");
if ($result) $stats['today_no_show'] = $result->fetch_assoc()['count'];

$result = $database->query("SELECT COUNT(*) as count FROM queue_management WHERE appointment_date = '$today' AND status = 'waiting'");
if ($result) $stats['current_waiting'] = $result->fetch_assoc()['count'];

$result = $database->query("SELECT COUNT(*) as count FROM appointment_reminders WHERE status = 'scheduled'");
if ($result) $stats['pending_reminders'] = $result->fetch_assoc()['count'];

$result = $database->query("SELECT COUNT(*) as count FROM offline_sync_log WHERE sync_status = 'pending'");
if ($result) $stats['pending_sync'] = $result->fetch_assoc()['count'];

// Get recent registrations
$recent_regs = $database->query("
    SELECT ar.*, q.token_number FROM appointment_registrations ar
    LEFT JOIN queue_management q ON ar.patient_id = q.patient_id
    ORDER BY ar.created_at DESC
    LIMIT 10
");

// Get dept-wise stats
$dept_stats = $database->query("
    SELECT department, COUNT(*) as total, 
           SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
           AVG(TIMESTAMPDIFF(MINUTE, call_time, completion_time)) as avg_service_time
    FROM queue_management
    WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY department
");

// Get doctors
$doctors = $database->query("SELECT docid, docname FROM doctor WHERE docstatus = 1 ORDER BY docname");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration System Admin</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        .dashboard-container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 0 20px;
        }
        .dashboard-header {
            margin-bottom: 30px;
        }
        .dashboard-header h1 {
            color: #1976d2;
            margin-bottom: 10px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stat-card.blue {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .stat-card.green {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
        }
        .stat-card.orange {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
        }
        .stat-card.red {
            background: linear-gradient(135deg, #f44336 0%, #e53935 100%);
        }
        .stat-label {
            font-size: 12px;
            opacity: 0.9;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .stat-value {
            font-size: 36px;
            font-weight: bold;
        }
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        .content-grid.full {
            grid-template-columns: 1fr;
        }
        .panel {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 25px;
        }
        .panel h3 {
            color: #1976d2;
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 16px;
            text-transform: uppercase;
        }
        .form-section {
            margin-bottom: 20px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            margin-bottom: 15px;
        }
        .form-group label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            font-family: Arial, sans-serif;
        }
        .time-slots-select {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }
        .time-slot-option {
            display: flex;
            align-items: center;
            padding: 8px;
            background: #f5f5f5;
            border-radius: 4px;
            cursor: pointer;
            border: 2px solid transparent;
        }
        .time-slot-option input {
            margin-right: 8px;
            cursor: pointer;
        }
        .time-slot-option:hover {
            background: #eeeeee;
        }
        .time-slot-option input:checked + label {
            font-weight: bold;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #1976d2;
            color: white;
        }
        .btn-primary:hover {
            background: #1565c0;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            text-align: center;
        }
        .message.success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        .message.error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }
        .table-responsive {
            overflow-x: auto;
            margin-top: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        table th {
            background: #f5f5f5;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #ddd;
        }
        table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        table tr:hover {
            background: #f9f9f9;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-badge.completed {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .status-badge.waiting {
            background: #fff3e0;
            color: #e65100;
        }
        .status-badge.no-show {
            background: #ffebee;
            color: #c62828;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        .action-buttons button {
            padding: 6px 12px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>???? Registration System Admin Dashboard</h1>
            <p>Manage appointments, queues, and notifications</p>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-label">Today's Appointments</div>
                <div class="stat-value"><?php echo $stats['today_appointments']; ?></div>
            </div>
            <div class="stat-card green">
                <div class="stat-label">Completed Today</div>
                <div class="stat-value"><?php echo $stats['today_completed']; ?></div>
            </div>
            <div class="stat-card orange">
                <div class="stat-label">No-Show</div>
                <div class="stat-value"><?php echo $stats['today_no_show']; ?></div>
            </div>
            <div class="stat-card red">
                <div class="stat-label">Currently Waiting</div>
                <div class="stat-value"><?php echo $stats['current_waiting']; ?></div>
            </div>
            <div class="stat-card blue">
                <div class="stat-label">Pending Reminders</div>
                <div class="stat-value"><?php echo $stats['pending_reminders']; ?></div>
            </div>
        </div>

        <!-- Create Appointment Slots & Recent Registrations -->
        <div class="content-grid">
            <!-- Create Slots Panel -->
            <div class="panel">
                <h3>???? Create Appointment Slots</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Doctor</label>
                        <select name="doctor_id" required>
                            <option value="">Select Doctor</option>
                            <?php while ($doc = $doctors->fetch_assoc()): ?>
                                <option value="<?php echo $doc['docid']; ?>"><?php echo htmlspecialchars($doc['docname']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" name="start_date" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" name="end_date" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Duration (minutes)</label>
                        <input type="number" name="duration" value="30" min="10" max="120" required>
                    </div>
                    <div class="form-group">
                        <label>Time Slots (Select multiple)</label>
                        <div class="time-slots-select">
                            <?php $times = ['09:00', '09:30', '10:00', '10:30', '11:00', '14:00', '14:30', '15:00', '15:30', '16:00']; ?>
                            <?php foreach ($times as $time): ?>
                            <div class="time-slot-option">
                                <input type="checkbox" name="time_slots[]" value="<?php echo $time; ?>" id="slot_<?php echo str_replace(':', '', $time); ?>">
                                <label for="slot_<?php echo str_replace(':', '', $time); ?>"><?php echo $time; ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button type="submit" name="create_slots" class="btn btn-primary">Create Slots</button>
                </form>
            </div>

            <!-- Recent Registrations -->
            <div class="panel">
                <h3>???? Recent Registrations</h3>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Patient Name</th>
                                <th>Date</th>
                                <th>Token</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($reg = $recent_regs->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($reg['appointment_date'])); ?></td>
                                <td><strong><?php echo htmlspecialchars($reg['token_number']); ?></strong></td>
                                <td>
                                    <span class="status-badge <?php echo strtolower($reg['registration_status']); ?>">
                                        <?php echo htmlspecialchars(ucfirst($reg['registration_status'])); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Department Statistics -->
        <div class="panel">
            <h3>???? Department-wise Statistics (Last 7 days)</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Total Patients</th>
                            <th>Completed</th>
                            <th>Avg Service Time (min)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($dept = $dept_stats->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($dept['department'] ?? 'N/A'); ?></strong></td>
                            <td><?php echo $dept['total']; ?></td>
                            <td><?php echo $dept['completed']; ?></td>
                            <td><?php echo round($dept['avg_service_time'] ?? 0); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="content-grid full">
            <div class="panel">
                <h3>???? Quick Links</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <a href="online_registration.php" class="btn btn-primary" style="text-decoration: none; text-align: center;">Online Registration</a>
                    <a href="kiosk_registration.php" class="btn btn-primary" style="text-decoration: none; text-align: center;">Kiosk Registration</a>
                    <a href="queue_display.php" class="btn btn-primary" style="text-decoration: none; text-align: center;">Queue Display</a>
                    <a href="queue_management.php" class="btn btn-primary" style="text-decoration: none; text-align: center;">Queue Management</a>
                    <a href="REGISTRATION_SYSTEM.md" class="btn btn-primary" style="text-decoration: none; text-align: center;">Documentation</a>
                    <a href="../admin/dashboard.php" class="btn btn-primary" style="text-decoration: none; text-align: center;">Back to Admin</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

