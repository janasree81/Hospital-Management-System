<?php
/**
 * Counter System Implementation
 * Sets up database, initializes tables, and deploys the system
 */

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$status = [
    'success' => [],
    'errors' => [],
    'warnings' => []
];

try {
    // ========== STEP 1: CREATE TABLES ==========
    
    // Create hospital_counters table
    $sql = "CREATE TABLE IF NOT EXISTS hospital_counters (
        counter_id INT PRIMARY KEY AUTO_INCREMENT,
        counter_name VARCHAR(50) NOT NULL UNIQUE,
        counter_number INT NOT NULL,
        location VARCHAR(100),
        capacity INT DEFAULT 10,
        status ENUM('active', 'inactive', 'maintenance') DEFAULT 'active',
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_status (status),
        INDEX idx_counter_number (counter_number)
    )";
    
    if ($database->query($sql)) {
        $status['success'][] = 'Created table: hospital_counters';
    } else {
        $status['errors'][] = 'Failed to create hospital_counters: ' . $database->error;
    }

    // Create counter_allocations table
    $sql = "CREATE TABLE IF NOT EXISTS counter_allocations (
        allocation_id INT PRIMARY KEY AUTO_INCREMENT,
        patient_id INT NOT NULL,
        counter_id INT NOT NULL,
        queue_number INT NOT NULL,
        arrival_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        assigned_time TIMESTAMP NULL DEFAULT NULL,
        check_in_time TIMESTAMP NULL DEFAULT NULL,
        called_time TIMESTAMP NULL DEFAULT NULL,
        completed_time TIMESTAMP NULL DEFAULT NULL,
        status ENUM('waiting', 'called', 'in_service', 'completed', 'no_show') DEFAULT 'waiting',
        notes TEXT,
        assigned_by_admin_id INT,
        INDEX idx_status (status),
        INDEX idx_counter_id (counter_id),
        INDEX idx_patient_id (patient_id),
        INDEX idx_assigned_date (assigned_time)
    )";
    
    if ($database->query($sql)) {
        $status['success'][] = 'Created table: counter_allocations';
    } else {
        $status['errors'][] = 'Failed to create counter_allocations: ' . $database->error;
    }

    // Create counter_service_history table
    $sql = "CREATE TABLE IF NOT EXISTS counter_service_history (
        history_id INT PRIMARY KEY AUTO_INCREMENT,
        allocation_id INT,
        patient_id INT NOT NULL,
        counter_id INT NOT NULL,
        queue_number INT,
        arrival_time TIMESTAMP NULL DEFAULT NULL,
        assigned_time TIMESTAMP NULL DEFAULT NULL,
        service_start_time TIMESTAMP NULL DEFAULT NULL,
        service_end_time TIMESTAMP NULL DEFAULT NULL,
        service_duration INT COMMENT 'Duration in seconds',
        status VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_counter_id (counter_id),
        INDEX idx_patient_id (patient_id),
        INDEX idx_created_date (created_at)
    )";
    
    if ($database->query($sql)) {
        $status['success'][] = 'Created table: counter_service_history';
    } else {
        $status['errors'][] = 'Failed to create counter_service_history: ' . $database->error;
    }

    // ========== STEP 2: INITIALIZE COUNTERS ==========
    
    $check_counters = $database->query("SELECT COUNT(*) as count FROM hospital_counters");
    $counter_count = $check_counters->fetch_assoc()['count'];

    if ($counter_count == 0) {
        $counters_data = [
            ['Counter 1 - Admission', 1, 'Main Entrance', 10, 'Patient admission and registration'],
            ['Counter 2 - Registration', 2, 'Ground Floor - Left Wing', 10, 'Patient document registration'],
            ['Counter 3 - Billing', 3, 'Ground Floor - Right Wing', 10, 'Billing and payment processing'],
            ['Counter 4 - Pharmacy', 4, 'Ground Floor - Pharmacy Area', 10, 'Medication dispensing'],
            ['Counter 5 - Consultation', 5, 'First Floor - OPD', 10, 'Doctor consultation assistance']
        ];

        $insert_stmt = $database->prepare("
            INSERT INTO hospital_counters (counter_name, counter_number, location, capacity, description)
            VALUES (?, ?, ?, ?, ?)
        ");

        if ($insert_stmt) {
            foreach ($counters_data as $counter) {
                $insert_stmt->bind_param("sisis", $counter[0], $counter[1], $counter[2], $counter[3], $counter[4]);
                if ($insert_stmt->execute()) {
                    $status['success'][] = 'Deployed: ' . $counter[0];
                } else {
                    $status['errors'][] = 'Failed to deploy ' . $counter[0] . ': ' . $database->error;
                }
            }
        } else {
            $status['errors'][] = 'Failed to prepare insert statement: ' . $database->error;
        }
    } else {
        $status['warnings'][] = "System already initialized with $counter_count counters";
    }

    // ========== STEP 3: VERIFY CORE FILES ==========
    
    $files_to_check = [
        '../../modules/admin/admission_desk.php' => 'Admission Desk Interface',
        '../../modules/admin/counter_allocation_api.php' => 'Counter API Endpoints',
        '../../modules/admin/counter_display_terminal.php' => 'Display Terminal Interface'
    ];

    foreach ($files_to_check as $path => $name) {
        if (file_exists($path)) {
            $status['success'][] = "??? Core component deployed: $name";
        } else {
            $status['errors'][] = "??? Missing component: $name at $path";
        }
    }

    // ========== STEP 4: VERIFY DATABASE CONNECTION ==========
    
    $test_query = $database->query("SELECT COUNT(*) as total FROM hospital_counters");
    if ($test_query) {
        $result = $test_query->fetch_assoc();
        $status['success'][] = "Database connection verified - {$result['total']} counters active";
    } else {
        $status['errors'][] = "Database verification failed: " . $database->error;
    }

    // ========== STEP 5: TEST SAMPLE ALLOCATION (Optional) ==========
    
    // Check if we have any test patients
    $patient_check = $database->query("SELECT pid FROM patient LIMIT 1");
    if ($patient_check && $patient_check->num_rows > 0) {
        $test_patient = $patient_check->fetch_assoc();
        $status['success'][] = "Test patient available: PID={$test_patient['pid']}";
    } else {
        $status['warnings'][] = "No test patients found - create patient record first";
    }

} catch (Exception $e) {
    $status['errors'][] = 'Exception: ' . $e->getMessage();
}

// Check if we should redirect after success
$all_success = empty($status['errors']);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Counter System Implementation</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 700px;
            width: 100%;
            padding: 40px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #333;
            font-size: 32px;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
            font-size: 15px;
        }

        .status-panel {
            margin-bottom: 25px;
        }

        .status-panel h3 {
            color: #667eea;
            font-size: 16px;
            margin-bottom: 12px;
            font-weight: 600;
        }

        .status-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .status-item {
            padding: 12px 15px;
            background: #f5f5f5;
            border-radius: 6px;
            font-size: 14px;
            border-left: 4px solid #ddd;
            word-break: break-word;
        }

        .status-item.success {
            background: #e8f5e9;
            border-left-color: #4caf50;
            color: #2e7d32;
        }

        .status-item.warning {
            background: #fff3e0;
            border-left-color: #ff9800;
            color: #e65100;
        }

        .status-item.error {
            background: #ffebee;
            border-left-color: #f44336;
            color: #c62828;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4caf50, #45a049);
            width: 100%;
            animation: progress 0.5s ease;
        }

        @keyframes progress {
            from { width: 0; }
            to { width: 100%; }
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .button {
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .button-primary {
            background: #667eea;
            color: white;
        }

        .button-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .button-secondary {
            background: #f44336;
            color: white;
        }

        .button-secondary:hover {
            background: #da190b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(244, 67, 54, 0.4);
        }

        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .status-badge.implementation-complete {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .status-badge.implementation-partial {
            background: #fff3e0;
            color: #e65100;
        }

        .icon {
            font-size: 48px;
            text-align: center;
            margin-bottom: 15px;
        }

        .checklist {
            background: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
        }

        .checklist h4 {
            color: #333;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .checklist-item {
            padding: 8px;
            font-size: 13px;
            color: #666;
            display: flex;
            align-items: center;
        }

        .checklist-item:before {
            content: "???";
            color: #4caf50;
            font-weight: bold;
            margin-right: 10px;
        }

        .info-box {
            background: #e3f2fd;
            border: 2px solid #2196f3;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
        }

        .info-box h4 {
            color: #1565c0;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .info-box p {
            color: #0d47a1;
            font-size: 13px;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="icon">
                <?php echo $all_success ? '???' : '??????'; ?>
            </div>
            <h1>Counter System Implementation</h1>
            <p>Hospital Queue & Counter Management</p>
        </div>

        <div class="progress-bar">
            <div class="progress-fill"></div>
        </div>

        <div style="text-align: center;">
            <span class="status-badge <?php echo $all_success ? 'implementation-complete' : 'implementation-partial'; ?>">
                <?php echo $all_success ? '??? IMPLEMENTATION SUCCESSFUL' : '??? REVIEW ERRORS'; ?>
            </span>
        </div>

        <?php if (!empty($status['success'])): ?>
            <div class="status-panel">
                <h3>??? Completed (<?php echo count($status['success']); ?>)</h3>
                <div class="status-list">
                    <?php foreach ($status['success'] as $msg): ?>
                        <div class="status-item success"><?php echo htmlspecialchars($msg); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($status['warnings'])): ?>
            <div class="status-panel">
                <h3>??? Warnings (<?php echo count($status['warnings']); ?>)</h3>
                <div class="status-list">
                    <?php foreach ($status['warnings'] as $msg): ?>
                        <div class="status-item warning"><?php echo htmlspecialchars($msg); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($status['errors'])): ?>
            <div class="status-panel">
                <h3>??? Errors (<?php echo count($status['errors']); ?>)</h3>
                <div class="status-list">
                    <?php foreach ($status['errors'] as $msg): ?>
                        <div class="status-item error"><?php echo htmlspecialchars($msg); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="checklist">
            <h4>???? System Components Deployed:</h4>
            <div class="checklist-item">Admission Desk Interface (admission_desk.php)</div>
            <div class="checklist-item">Counter API with 7 Endpoints (counter_allocation_api.php)</div>
            <div class="checklist-item">Display Terminal Interface (counter_display_terminal.php)</div>
            <div class="checklist-item">Database Tables (3 tables created)</div>
            <div class="checklist-item">Smart Load-Balancing Algorithm</div>
            <div class="checklist-item">Real-time Queue Management</div>
        </div>

        <div class="info-box">
            <h4>???? Next Steps:</h4>
            <p>
                1. <strong>Go to Admission Desk</strong> - Search for patient by PID<br>
                2. <strong>Allocate Counter</strong> - System automatically assigns best counter<br>
                3. <strong>View Display Terminal</strong> - See real-time queue status<br>
                4. <strong>Test with Multiple Patients</strong> - Verify load-balancing
            </p>
        </div>

        <div class="action-buttons">
            <a href="admission_desk.php" class="button button-primary">???? Open Admission Desk</a>
            <a href="counter_display_terminal.php" class="button button-primary">??????? View Display Terminal</a>
            <a href="dashboard.php" class="button button-secondary">???? Back to Dashboard</a>
        </div>
    </div>
</body>
</html>

