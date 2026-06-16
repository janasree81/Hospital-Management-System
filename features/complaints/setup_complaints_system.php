<?php
/**
 * Hospital Management System - Complaints System Setup
 * Creates all required database tables for the complaints management system
 */

session_start();
include '../../system/config/connection.php';
/** @var mysqli $database */

$status_messages = [];
$errors = [];

// Check if user is admin
if (!isset($_SESSION['email']) || $_SESSION['usertype'] !== 'a') {
    die('<h1 style="color: red;">❌ Access Denied - Admin Login Required</h1>');
}

// Define all SQL for complaints system
$sql_scripts = [
    'complaint_categories' => "
        CREATE TABLE IF NOT EXISTS complaint_categories (
            category_id INT PRIMARY KEY AUTO_INCREMENT,
            category_name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            priority_weight INT DEFAULT 1,
            escalation_level VARCHAR(50),
            sla_hours INT DEFAULT 24,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'complaints' => "
        CREATE TABLE IF NOT EXISTS complaints (
            complaint_id INT PRIMARY KEY AUTO_INCREMENT,
            patient_id INT NOT NULL,
            complaint_text TEXT NOT NULL,
            complaint_title VARCHAR(255) NOT NULL,
            category_id INT,
            status ENUM('new', 'in_progress', 'resolved', 'closed', 'escalated') DEFAULT 'new',
            priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
            urgency_score INT DEFAULT 50,
            channel_source ENUM('web', 'app', 'phone', 'in_person', 'email') DEFAULT 'web',
            ai_category_confidence DECIMAL(3,2) DEFAULT 0.00,
            ai_suggestions TEXT,
            complaint_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            resolved_date DATETIME NULL,
            resolution_notes TEXT,
            patient_satisfaction_rating INT DEFAULT NULL,
            feedback TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_patient (patient_id),
            INDEX idx_status (status),
            INDEX idx_priority (priority),
            INDEX idx_complaint_date (complaint_date),
            INDEX idx_category (category_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'complaint_attachments' => "
        CREATE TABLE IF NOT EXISTS complaint_attachments (
            attachment_id INT PRIMARY KEY AUTO_INCREMENT,
            complaint_id INT NOT NULL,
            filename VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_size INT,
            file_type VARCHAR(50),
            uploaded_by INT,
            uploaded_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_complaint (complaint_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'complaint_assignments' => "
        CREATE TABLE IF NOT EXISTS complaint_assignments (
            assignment_id INT PRIMARY KEY AUTO_INCREMENT,
            complaint_id INT NOT NULL,
            staff_id INT,
            assigned_by INT,
            assigned_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            status ENUM('assigned', 'in_progress', 'completed', 'escalated') DEFAULT 'assigned',
            priority INT DEFAULT 3,
            notes TEXT,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_complaint (complaint_id),
            INDEX idx_staff (staff_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'complaint_notes' => "
        CREATE TABLE IF NOT EXISTS complaint_notes (
            note_id INT PRIMARY KEY AUTO_INCREMENT,
            complaint_id INT NOT NULL,
            staff_id INT,
            note_text TEXT NOT NULL,
            note_type ENUM('internal', 'customer_facing', 'escalation', 'resolution') DEFAULT 'internal',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_complaint (complaint_id),
            INDEX idx_created_date (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'complaint_escalations' => "
        CREATE TABLE IF NOT EXISTS complaint_escalations (
            escalation_id INT PRIMARY KEY AUTO_INCREMENT,
            complaint_id INT NOT NULL,
            escalation_level INT DEFAULT 1,
            escalated_from INT,
            escalated_to INT,
            escalation_reason TEXT,
            escalation_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            resolved_date DATETIME NULL,
            status ENUM('pending', 'in_progress', 'resolved') DEFAULT 'pending',
            INDEX idx_complaint (complaint_id),
            INDEX idx_escalation_date (escalation_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'complaint_sla_monitoring' => "
        CREATE TABLE IF NOT EXISTS complaint_sla_monitoring (
            sla_id INT PRIMARY KEY AUTO_INCREMENT,
            complaint_id INT NOT NULL,
            category_sla_hours INT DEFAULT 24,
            expected_response_time DATETIME,
            expected_resolution_time DATETIME,
            actual_response_time DATETIME NULL,
            actual_resolution_time DATETIME NULL,
            response_breached TINYINT DEFAULT 0,
            resolution_breached TINYINT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_complaint (complaint_id),
            INDEX idx_breached (response_breached, resolution_breached)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'complaint_notifications' => "
        CREATE TABLE IF NOT EXISTS complaint_notifications (
            notification_id INT PRIMARY KEY AUTO_INCREMENT,
            complaint_id INT NOT NULL,
            recipient_id INT,
            recipient_type ENUM('patient', 'staff', 'admin', 'doctor', 'nurse') DEFAULT 'staff',
            notification_type ENUM('status_change', 'assignment', 'escalation', 'response', 'resolution') DEFAULT 'status_change',
            message TEXT NOT NULL,
            is_read TINYINT DEFAULT 0,
            read_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_complaint (complaint_id),
            INDEX idx_recipient (recipient_id),
            INDEX idx_is_read (is_read)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "
];

// Execute each SQL script
foreach ($sql_scripts as $table_name => $sql) {
    if ($database->query($sql)) {
        $status_messages[] = "✅ Table '$table_name' created successfully";
    } else {
        if (strpos($database->error, 'already exists') !== false) {
            $status_messages[] = "✓ Table '$table_name' already exists";
        } else {
            $errors[] = "❌ Error creating '$table_name': " . $database->error;
        }
    }
}

// Insert default categories if table is new
$database->query("INSERT IGNORE INTO complaint_categories (category_name, description, priority_weight, sla_hours, escalation_level) VALUES
    ('Medical Quality', 'Issues with medical diagnosis, treatment quality, or clinical care', 5, 4, 'Level 2'),
    ('Staff Behavior', 'Complaints about staff conduct, professionalism, or attitude', 3, 8, 'Level 1'),
    ('Billing & Payment', 'Billing errors, overcharging, payment issues', 2, 12, 'Level 1'),
    ('Facility & Cleanliness', 'Hospital facility, hygiene, room conditions', 2, 24, 'Level 1'),
    ('Wait Times', 'Long queues, delayed appointments, slow service', 1, 24, 'None'),
    ('Technology & Systems', 'App issues, online system problems, technical glitches', 2, 8, 'Level 1'),
    ('Communication', 'Poor communication, lack of updates, unclear instructions', 2, 12, 'Level 1'),
    ('Medication Issues', 'Wrong medication, dosage errors, side effects', 4, 2, 'Level 3'),
    ('Privacy & Confidentiality', 'Data breach, privacy violation concerns', 4, 2, 'Level 3'),
    ('Equipment & Supplies', 'Missing equipment, supply issues, maintenance', 2, 12, 'Level 1'),
    ('Insurance & Eligibility', 'Insurance claim issues, coverage questions', 2, 24, 'Level 1'),
    ('Other', 'General queries and miscellaneous issues', 1, 48, 'None')
");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaints System Setup - HMS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); padding: 40px; }
        h1 { color: #333; margin-bottom: 10px; }
        .subtitle { color: #999; margin-bottom: 30px; font-size: 14px; }
        .message { padding: 12px 16px; border-radius: 6px; margin-bottom: 10px; border-left: 4px solid; }
        .success { background: #c8e6c9; color: #2e7d32; border-left-color: #66bb6a; }
        .error { background: #ffcdd2; color: #c62828; border-left-color: #ef5350; }
        .info { background: #e3f2fd; color: #1976d2; border-left-color: #42a5f5; }
        .complete { background: #b2dfdb; color: #00695c; border-left-color: #4db6ac; }
        .button-group { margin-top: 30px; display: flex; gap: 12px; }
        button { padding: 12px 30px; border: none; border-radius: 6px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3); }
        .btn-secondary { background: #f0f0f0; color: #333; }
        .btn-secondary:hover { background: #e0e0e0; }
        a { text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🛠️ Complaints System Setup</h1>
        <p class="subtitle">Setting up database tables for complaint management</p>

        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $error): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($status_messages)): ?>
            <?php foreach ($status_messages as $msg): ?>
                <div class="message <?php echo strpos($msg, '✅') !== false ? 'success' : 'info'; ?>">
                    <?php echo htmlspecialchars($msg); ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (empty($errors)): ?>
            <div class="message complete">
                ✅ <strong>Complaints System Ready!</strong> All tables have been created successfully.
            </div>
        <?php endif; ?>

        <div class="button-group">
            <a href="../admin/dashboard.php" class="btn-primary" style="display: inline-block;">← Back to Admin</a>
            <a href="../complaints/admin_complaints_dashboard.php" class="btn-secondary" style="display: inline-block;">📋 View Complaints</a>
        </div>
    </div>
</body>
</html>
