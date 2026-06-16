<?php
/**
 * Hospital Admission Desk - Counter Allocation Interface
 * Patient registration and counter allocation system
 */

// Only include connection if not already included via require_once
if (!isset($database)) {
    include __DIR__ . '/../../config/connection.php';
}

session_start();

/** @var mysqli $database */

$message = '';
$error = '';
$patient_found = null;
$current_allocations = [];

// Handle patient search
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_patient'])) {
    $search_value = trim($_POST['search_value'] ?? '');
    
    if (empty($search_value)) {
        $error = 'Please enter Patient ID or Phone Number';
    } else {
        // Search by PID or Phone Number
        $stmt = $database->prepare("
            SELECT pid, pname, pemail, ptel, pdob, paddress, pstatus 
            FROM patient 
            WHERE pid = ? OR ptel = ?
            LIMIT 1
        ");
        
        if ($stmt) {
            $stmt->bind_param("ss", $search_value, $search_value);
            $stmt->execute();
            $result = $stmt->get_result();
            $patient_found = $result->fetch_assoc();
            
            if (!$patient_found) {
                $error = 'Patient not found. Please verify the Patient ID or Phone Number.';
            }
        }
    }
}

// Handle counter allocation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['allocate_counter'])) {
    $patient_id = intval($_POST['patient_id'] ?? 0);
    $auto_allocate = $_POST['auto_allocate'] ?? 'no';
    
    if ($patient_id <= 0) {
        $error = 'Invalid patient ID';
    } else {
        // Check if already allocated today
        $check_stmt = $database->prepare("
            SELECT * FROM counter_allocations 
            WHERE patient_id = ? 
            AND DATE(assigned_time) = CURDATE()
            AND status IN ('waiting', 'called', 'in_service')
            LIMIT 1
        ");
        
        if ($check_stmt) {
            $check_stmt->bind_param("i", $patient_id);
            $check_stmt->execute();
            $existing = $check_stmt->get_result()->fetch_assoc();
            
            if ($existing) {
                $error = 'Patient already allocated to Counter ' . $existing['counter_id'] . 
                         ' with Queue #' . $existing['queue_number'] . '. Status: ' . $existing['status'];
            } else {
                // Get best counter (least occupied, active only)
                $best_counter = $database->query("
                    SELECT 
                        hc.counter_id,
                        hc.counter_name,
                        hc.counter_number,
                        hc.capacity,
                        COALESCE(COUNT(ca.allocation_id), 0) as current_count
                    FROM hospital_counters hc
                    LEFT JOIN counter_allocations ca ON hc.counter_id = ca.counter_id 
                        AND ca.status IN ('waiting', 'called', 'in_service')
                        AND DATE(ca.assigned_time) = CURDATE()
                    WHERE hc.status = 'active'
                    GROUP BY hc.counter_id, hc.counter_name, hc.counter_number, hc.capacity
                    HAVING current_count < hc.capacity
                    ORDER BY current_count ASC, hc.counter_number ASC
                    LIMIT 1
                ");
                
                $counter = $best_counter->fetch_assoc();
                
                if (!$counter) {
                    $error = 'All counters are at full capacity. Please try again later.';
                } else {
                    // Get next queue number for this counter
                    $queue_stmt = $database->prepare("
                        SELECT COALESCE(MAX(queue_number), 0) + 1 as next_queue
                        FROM counter_allocations 
                        WHERE counter_id = ? AND DATE(assigned_time) = CURDATE()
                    ");
                    
                    $queue_stmt->bind_param("i", $counter['counter_id']);
                    $queue_stmt->execute();
                    $queue_result = $queue_stmt->get_result()->fetch_assoc();
                    $next_queue = $queue_result['next_queue'];
                    
                    // Insert allocation
                    $admin_id = $_SESSION['admin_id'] ?? $_SESSION['aemail'] ?? null;
                    $insert_stmt = $database->prepare("
                        INSERT INTO counter_allocations 
                        (patient_id, counter_id, queue_number, assigned_time, status, assigned_by_admin_id)
                        VALUES (?, ?, ?, NOW(), 'waiting', ?)
                    ");
                    
                    if ($insert_stmt) {
                        $insert_stmt->bind_param("iiii", $patient_id, $counter['counter_id'], $next_queue, $admin_id);
                        
                        if ($insert_stmt->execute()) {
                            $message = '✓ Patient allocated successfully!<br>' .
                                      '<strong>Counter ' . $counter['counter_number'] . ':</strong> ' . $counter['counter_name'] . '<br>' .
                                      '<strong>Queue #:</strong> ' . $next_queue . '<br>' .
                                      '<strong>Current occupancy:</strong> ' . ($counter['current_count'] + 1) . '/' . $counter['capacity'];
                            $patient_found = null; // Clear form after successful allocation
                        } else {
                            $error = 'Failed to allocate counter: ' . $insert_stmt->error;
                        }
                    }
                }
            }
        }
    }
}

// Get all current allocations
$allocations_query = $database->query("
    SELECT 
        ca.allocation_id,
        ca.patient_id,
        p.pname,
        p.ptel,
        hc.counter_number,
        hc.counter_name,
        ca.queue_number,
        ca.status,
        ca.assigned_time,
        ca.called_time,
        ca.completed_time,
        COUNT(*) OVER (PARTITION BY hc.counter_id) as counter_occupancy
    FROM counter_allocations ca
    JOIN patient p ON ca.patient_id = p.pid
    JOIN hospital_counters hc ON ca.counter_id = hc.counter_id
    WHERE DATE(ca.assigned_time) = CURDATE()
    AND ca.status IN ('waiting', 'called', 'in_service')
    ORDER BY hc.counter_number, ca.queue_number
");

if ($allocations_query) {
    while ($row = $allocations_query->fetch_assoc()) {
        $current_allocations[] = $row;
    }
}

// Get counter summary
$counter_summary = [];
$summary_query = $database->query("
    SELECT 
        hc.counter_id,
        hc.counter_number,
        hc.counter_name,
        hc.capacity,
        COALESCE(COUNT(CASE WHEN ca.status IN ('waiting', 'called', 'in_service') THEN 1 END), 0) as active_count,
        COALESCE(COUNT(CASE WHEN ca.status = 'completed' THEN 1 END), 0) as completed_count
    FROM hospital_counters hc
    LEFT JOIN counter_allocations ca ON hc.counter_id = ca.counter_id 
        AND DATE(ca.assigned_time) = CURDATE()
    WHERE hc.status = 'active'
    GROUP BY hc.counter_id, hc.counter_number, hc.counter_name, hc.capacity
    ORDER BY hc.counter_number
");

if ($summary_query) {
    while ($row = $summary_query->fetch_assoc()) {
        $counter_summary[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Admission Desk - Counter Allocation</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }

        .header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .main-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .card h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 18px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }

        .search-section {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }

        .form-group input,
        .form-group select {
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .button {
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: #4caf50;
            color: white;
        }

        .btn-success:hover {
            background: #45a049;
        }

        .message {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .patient-card {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 6px;
            border-left: 4px solid #667eea;
            margin-bottom: 15px;
        }

        .patient-card .label {
            font-weight: 600;
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
        }

        .patient-card .value {
            font-size: 16px;
            color: #333;
            margin-bottom: 10px;
        }

        .counter-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .counter-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }

        .counter-box.full {
            background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
        }

        .counter-box.warning {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
        }

        .counter-number {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .counter-status {
            font-size: 12px;
            opacity: 0.9;
        }

        .occupancy-bar {
            width: 100%;
            height: 20px;
            background: rgba(255,255,255,0.3);
            border-radius: 10px;
            margin-top: 10px;
            overflow: hidden;
        }

        .occupancy-fill {
            height: 100%;
            background: rgba(255,255,255,0.7);
            border-radius: 10px;
            transition: width 0.3s;
        }

        .queue-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .queue-table th {
            background: #f0f0f0;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #ddd;
        }

        .queue-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        .queue-table tr:hover {
            background: #f9f9f9;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-waiting {
            background: #e3f2fd;
            color: #1976d2;
        }

        .status-called {
            background: #fff3e0;
            color: #f57c00;
        }

        .status-in-service {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .status-completed {
            background: #e8f5e9;
            color: #388e3c;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        @media (max-width: 768px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏥 Hospital Admission Desk</h1>
            <p>Patient Check-in & Counter Allocation System</p>
        </div>

        <div class="main-grid">
            <!-- Left: Patient Search & Allocation -->
            <div class="card">
                <h2>Patient Check-in</h2>

                <?php if ($message): ?>
                    <div class="message success"><?php echo $message; ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="message error"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" class="search-section">
                    <div class="form-group">
                        <label>Search by Patient ID or Phone Number</label>
                        <input type="text" name="search_value" placeholder="e.g., 1 or 9443095690" required>
                    </div>
                    <button type="submit" name="search_patient" class="button btn-primary">🔍 Search Patient</button>
                </form>

                <?php if ($patient_found): ?>
                    <div style="margin-top: 20px;">
                        <h3 style="color: #333; margin-bottom: 15px;">Patient Details</h3>
                        <div class="patient-card">
                            <div class="label">Patient ID</div>
                            <div class="value"><?php echo htmlspecialchars($patient_found['pid']); ?></div>

                            <div class="label">Name</div>
                            <div class="value"><?php echo htmlspecialchars($patient_found['pname']); ?></div>

                            <div class="label">Phone</div>
                            <div class="value"><?php echo htmlspecialchars($patient_found['ptel']); ?></div>

                            <div class="label">Email</div>
                            <div class="value"><?php echo htmlspecialchars($patient_found['pemail']); ?></div>

                            <div class="label">Address</div>
                            <div class="value"><?php echo htmlspecialchars($patient_found['paddress']); ?></div>
                        </div>

                        <form method="POST">
                            <input type="hidden" name="patient_id" value="<?php echo $patient_found['pid']; ?>">
                            <button type="submit" name="allocate_counter" class="button btn-success" style="width: 100%; margin-top: 15px;">
                                ✓ Allocate Counter (Auto-Select Best)
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Counter Status & Queue -->
            <div class="card">
                <h2>Counter Status & Occupancy</h2>

                <div class="counter-summary">
                    <?php foreach ($counter_summary as $counter): 
                        $occupancy_percent = ($counter['active_count'] / $counter['capacity']) * 100;
                        $class = '';
                        if ($counter['active_count'] >= $counter['capacity']) {
                            $class = 'full';
                        } elseif ($occupancy_percent >= 80) {
                            $class = 'warning';
                        }
                    ?>
                        <div class="counter-box <?php echo $class; ?>">
                            <div class="counter-number">Counter <?php echo $counter['counter_number']; ?></div>
                            <div class="counter-status">
                                <?php echo $counter['active_count']; ?>/<?php echo $counter['capacity']; ?> Patients
                            </div>
                            <div class="occupancy-bar">
                                <div class="occupancy-fill" style="width: <?php echo min($occupancy_percent, 100); ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <h3 style="color: #333; margin: 20px 0 15px 0; font-size: 16px;">Current Queue</h3>

                <?php if (empty($current_allocations)): ?>
                    <p style="color: #999; font-size: 14px;">No active allocations today</p>
                <?php else: ?>
                    <table class="queue-table">
                        <thead>
                            <tr>
                                <th>Counter</th>
                                <th>Queue</th>
                                <th>Patient</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($current_allocations as $alloc): ?>
                                <tr>
                                    <td><strong>#<?php echo $alloc['counter_number']; ?></strong></td>
                                    <td><strong><?php echo $alloc['queue_number']; ?></strong></td>
                                    <td><?php echo htmlspecialchars(substr($alloc['pname'], 0, 30)); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo str_replace('_', '-', $alloc['status']); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $alloc['status'])); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Full-width Queue Details -->
        <div class="card full-width">
            <h2>Detailed Queue Information (All Counters)</h2>

            <?php 
            // Group allocations by counter for detailed view
            $counters_detail = [];
            foreach ($current_allocations as $alloc) {
                $counter_num = $alloc['counter_number'];
                if (!isset($counters_detail[$counter_num])) {
                    $counters_detail[$counter_num] = [];
                }
                $counters_detail[$counter_num][] = $alloc;
            }

            if (empty($counters_detail)):
            ?>
                <p style="color: #999;">No patients allocated yet</p>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 15px;">
                    <?php foreach ($counters_detail as $counter_num => $queues): ?>
                        <div style="border: 2px solid #667eea; border-radius: 8px; padding: 15px;">
                            <h3 style="color: #667eea; margin-bottom: 10px;">Counter <?php echo $counter_num; ?> (<?php echo count($queues); ?> Patients)</h3>
                            <table class="queue-table" style="margin: 0;">
                                <thead>
                                    <tr>
                                        <th>Q#</th>
                                        <th>Patient Name</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($queues as $q): ?>
                                        <tr>
                                            <td><strong><?php echo $q['queue_number']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($q['pname']); ?></td>
                                            <td><span class="status-badge status-<?php echo str_replace('_', '-', $q['status']); ?>"><?php echo ucfirst(str_replace('_', ' ', $q['status'])); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-refresh every 5 seconds
        setInterval(() => {
            location.reload();
        }, 5000);
    </script>
</body>
</html>
