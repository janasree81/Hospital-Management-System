<?php
/**
 * Counter System Auto-Setup
 * Initializes database tables for Counter & Queue Management
 * Run once during initial setup
 */

include 'system/config/connection.php';
/** @var mysqli $database */

$setup_messages = [];
$setup_errors = [];

try {
    // 1. Create hospital_counters table
    $sql1 = "CREATE TABLE IF NOT EXISTS hospital_counters (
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
    
    if ($database->query($sql1)) {
        $setup_messages[] = '✓ Created table: hospital_counters';
    } else {
        $setup_errors[] = '✗ Failed to create hospital_counters: ' . $database->error;
    }

    // 2. Create counter_allocations table
    $sql2 = "CREATE TABLE IF NOT EXISTS counter_allocations (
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
    
    if ($database->query($sql2)) {
        $setup_messages[] = '✓ Created table: counter_allocations';
    } else {
        $setup_errors[] = '✗ Failed to create counter_allocations: ' . $database->error;
    }

    // 3. Create counter_service_history table
    $sql3 = "CREATE TABLE IF NOT EXISTS counter_service_history (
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
    
    if ($database->query($sql3)) {
        $setup_messages[] = '✓ Created table: counter_service_history';
    } else {
        $setup_errors[] = '✗ Failed to create counter_service_history: ' . $database->error;
    }

    // 4. Initialize 5 counters (only if not exists)
    $check_counters = $database->query("SELECT COUNT(*) as count FROM hospital_counters");
    $counter_count = $check_counters->fetch_assoc()['count'];

    if ($counter_count == 0) {
        $counters_data = [
            ['Counter 1 - Admission', 1, 'Main Entrance - Admission Desk', 10, 'Patient admission and check-in'],
            ['Counter 2 - Registration', 2, 'Ground Floor', 10, 'Patient registration and documents'],
            ['Counter 3 - Billing', 3, 'Ground Floor', 10, 'Billing and payment inquiries'],
            ['Counter 4 - Pharmacy', 4, 'Ground Floor', 10, 'Prescription and pharmacy services'],
            ['Counter 5 - Consultation', 5, 'First Floor', 10, 'Doctor consultation assistance']
        ];

        $insert_stmt = $database->prepare("
            INSERT INTO hospital_counters (counter_name, counter_number, location, capacity, description)
            VALUES (?, ?, ?, ?, ?)
        ");

        foreach ($counters_data as $counter) {
            $insert_stmt->bind_param("sisis", $counter[0], $counter[1], $counter[2], $counter[3], $counter[4]);
            if ($insert_stmt->execute()) {
                $setup_messages[] = '✓ Initialized: ' . $counter[0];
            } else {
                $setup_errors[] = '✗ Failed to initialize ' . $counter[0];
            }
        }
    } else {
        $setup_messages[] = '→ Counters already initialized (' . $counter_count . ' found)';
    }

} catch (Exception $e) {
    $setup_errors[] = 'Exception: ' . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Counter System Setup</title>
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
            max-width: 600px;
            width: 100%;
            padding: 40px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
            font-size: 14px;
        }

        .status-section {
            margin-bottom: 25px;
        }

        .status-section h3 {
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
            padding: 12px;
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

        .status-item.info {
            background: #e3f2fd;
            border-left-color: #2196f3;
            color: #1565c0;
        }

        .status-item.error {
            background: #ffebee;
            border-left-color: #f44336;
            color: #c62828;
        }

        .next-steps {
            background: #fffde7;
            border: 2px solid #fbc02d;
            border-radius: 8px;
            padding: 15px;
            margin-top: 25px;
        }

        .next-steps h4 {
            color: #f57f17;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .next-steps ol {
            margin-left: 20px;
            font-size: 13px;
            line-height: 1.6;
        }

        .next-steps li {
            color: #666;
            margin-bottom: 8px;
        }

        .button-container {
            display: flex;
            gap: 10px;
            margin-top: 25px;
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
            background: #ddd;
            color: #333;
        }

        .button-secondary:hover {
            background: #ccc;
        }

        .success-icon {
            font-size: 48px;
            text-align: center;
            margin-bottom: 20px;
        }

        .error-icon {
            font-size: 48px;
            text-align: center;
            margin-bottom: 20px;
            color: #f44336;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏥 Counter System Setup</h1>
            <p>Hospital Queue & Counter Management System</p>
        </div>

        <?php if (empty($setup_errors)): ?>
            <div class="success-icon">✅</div>
        <?php else: ?>
            <div class="error-icon">⚠️</div>
        <?php endif; ?>

        <?php if (!empty($setup_messages)): ?>
            <div class="status-section">
                <h3>✓ Setup Messages</h3>
                <div class="status-list">
                    <?php foreach ($setup_messages as $msg): ?>
                        <div class="status-item success"><?php echo htmlspecialchars($msg); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($setup_errors)): ?>
            <div class="status-section">
                <h3>✗ Errors</h3>
                <div class="status-list">
                    <?php foreach ($setup_errors as $error): ?>
                        <div class="status-item error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="next-steps">
            <h4>📋 Next Steps:</h4>
            <ol>
                <li><strong>Go to Admin Dashboard</strong> - Login as admin</li>
                <li><strong>Click "Admission Desk"</strong> from sidebar (orange button)</li>
                <li><strong>Search for a patient</strong> by Patient ID or Phone Number</li>
                <li><strong>Click "Allocate Counter"</strong> to assign queue number</li>
                <li><strong>View Display Terminal</strong> to see queue status</li>
                <li><strong>Mobile patients</strong> can access display terminal with patient ID</li>
            </ol>
        </div>

        <div class="button-container">
            <a href="admin/dashboard.php" class="button button-primary">Go to Dashboard</a>
            <a href="admin/admission_desk.php" class="button button-primary">Open Admission Desk</a>
        </div>

        <div style="margin-top: 20px; text-align: center;">
            <a href="COUNTER_WORKFLOW_GUIDE.md" style="color: #667eea; text-decoration: none; font-size: 14px;">📖 View Full Documentation</a>
        </div>
    </div>
</body>
</html>
