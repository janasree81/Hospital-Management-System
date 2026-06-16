<?php
/**
 * Hospital Management System - Registration System Setup
 * Creates all required database tables for the registration and queue management system
 */

session_start();
include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$status_messages = [];
$errors = [];

// Check if user is admin
if (!isset($_SESSION['email']) || $_SESSION['usertype'] !== 'a') {
    die('<h1 style="color: red;">??? Access Denied - Admin Login Required</h1>');
}

// Define all SQL for creation
$sql_scripts = [
    'queue_management' => "
        CREATE TABLE IF NOT EXISTS queue_management (
            queue_id INT PRIMARY KEY AUTO_INCREMENT,
            patient_id INT,
            queue_number INT NOT NULL,
            queue_type ENUM('appointment', 'walk_in', 'general', 'emergency') DEFAULT 'walk_in',
            registration_mode ENUM('online', 'offline', 'kiosk', 'manual') DEFAULT 'kiosk',
            appointment_date DATE NOT NULL,
            appointment_time TIME,
            token_number VARCHAR(50) UNIQUE,
            status ENUM('waiting', 'called', 'in_progress', 'completed', 'no_show', 'cancelled') DEFAULT 'waiting',
            priority INT DEFAULT 0,
            check_in_time DATETIME,
            call_time DATETIME,
            completion_time DATETIME,
            department VARCHAR(100),
            doctor_id INT,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_date_status (appointment_date, status),
            INDEX idx_appointment_time (appointment_time),
            INDEX idx_priority (priority),
            INDEX idx_status (status),
            INDEX idx_patient_id (patient_id),
            UNIQUE KEY unique_date_queue (appointment_date, queue_number),
            INDEX idx_doctor_id (doctor_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'appointment_registrations' => "
        CREATE TABLE IF NOT EXISTS appointment_registrations (
            reg_id INT PRIMARY KEY AUTO_INCREMENT,
            patient_id INT,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            email VARCHAR(100),
            phone_number VARCHAR(20) NOT NULL,
            date_of_birth DATE,
            gender ENUM('M', 'F', 'Other'),
            address TEXT,
            city VARCHAR(50),
            postal_code VARCHAR(20),
            medical_record_number VARCHAR(50),
            appointment_date DATE NOT NULL,
            appointment_time TIME NOT NULL,
            department VARCHAR(100),
            doctor_preference INT,
            appointment_reason TEXT,
            registration_mode ENUM('online', 'offline', 'kiosk', 'walk_in') DEFAULT 'online',
            registration_status ENUM('registered', 'confirmed', 'checked_in', 'completed', 'no_show', 'cancelled') DEFAULT 'registered',
            payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
            payment_method VARCHAR(50),
            registration_fee DECIMAL(10,2),
            sync_status ENUM('synced', 'pending', 'failed') DEFAULT 'synced',
            sync_attempts INT DEFAULT 0,
            last_sync_time DATETIME,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_registration_date (created_at),
            INDEX idx_appointment_datetime (appointment_date, appointment_time),
            INDEX idx_registration_mode (registration_mode),
            INDEX idx_sync_status (sync_status),
            INDEX idx_phone (phone_number),
            INDEX idx_patient_id (patient_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'appointment_slots' => "
        CREATE TABLE IF NOT EXISTS appointment_slots (
            slot_id INT PRIMARY KEY AUTO_INCREMENT,
            doctor_id INT NOT NULL,
            appointment_date DATE NOT NULL,
            appointment_time TIME NOT NULL,
            duration_minutes INT DEFAULT 30,
            slot_status ENUM('available', 'booked', 'cancelled') DEFAULT 'available',
            max_patients INT DEFAULT 1,
            current_bookings INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_slot (doctor_id, appointment_date, appointment_time),
            INDEX idx_doctor_date (doctor_id, appointment_date),
            INDEX idx_availability (appointment_date, slot_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'appointment_reminders' => "
        CREATE TABLE IF NOT EXISTS appointment_reminders (
            reminder_id INT PRIMARY KEY AUTO_INCREMENT,
            registration_id INT,
            patient_id INT,
            reminder_type ENUM('sms', 'email', 'app', 'call') DEFAULT 'sms',
            reminder_message TEXT,
            scheduled_time DATETIME,
            sent_time DATETIME,
            status ENUM('scheduled', 'sent', 'failed', 'cancelled') DEFAULT 'scheduled',
            recipient_phone VARCHAR(20),
            recipient_email VARCHAR(100),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_scheduled_time (scheduled_time),
            INDEX idx_status (status),
            INDEX idx_registration_id (registration_id),
            INDEX idx_patient_id (patient_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'offline_sync_log' => "
        CREATE TABLE IF NOT EXISTS offline_sync_log (
            sync_id INT PRIMARY KEY AUTO_INCREMENT,
            device_id VARCHAR(100),
            kiosk_id VARCHAR(100),
            sync_type ENUM('registration', 'queue_update', 'appointment', 'full_sync') DEFAULT 'registration',
            synced_records INT,
            sync_status ENUM('success', 'partial', 'failed') DEFAULT 'success',
            sync_message TEXT,
            synced_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_sync_id INT,
            INDEX idx_device_id (device_id),
            INDEX idx_synced_at (synced_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'queue_settings' => "
        CREATE TABLE IF NOT EXISTS queue_settings (
            setting_id INT PRIMARY KEY AUTO_INCREMENT,
            setting_name VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            description TEXT,
            updated_by INT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_setting_name (setting_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'user_query_submissions' => "
        CREATE TABLE IF NOT EXISTS user_query_submissions (
            submission_id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            user_role ENUM('patient', 'doctor', 'nurse', 'admin') NOT NULL,
            query_title VARCHAR(255) NOT NULL,
            query_description TEXT NOT NULL,
            category VARCHAR(100),
            priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
            status ENUM('submitted', 'acknowledged', 'in_progress', 'resolved', 'closed') DEFAULT 'submitted',
            assigned_to INT,
            query_type ENUM('complaint', 'suggestion', 'issue', 'feedback') DEFAULT 'complaint',
            attachment_path VARCHAR(500),
            attachment_type VARCHAR(50),
            response_text TEXT,
            resolved_date DATETIME NULL,
            submission_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            related_complaint_id INT,
            related_patient_id INT,
            INDEX idx_user (user_id),
            INDEX idx_user_role (user_role),
            INDEX idx_status (status),
            INDEX idx_submission_date (submission_date),
            INDEX idx_priority (priority),
            INDEX idx_assigned_to (assigned_to)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'payment_records' => "
        CREATE TABLE IF NOT EXISTS payment_records (
            payment_id INT PRIMARY KEY AUTO_INCREMENT,
            registration_id INT NOT NULL,
            patient_id INT NOT NULL,
            amount DECIMAL(10, 2) NOT NULL,
            payment_method ENUM('cash', 'card', 'insurance', 'online') DEFAULT 'cash',
            payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
            transaction_id VARCHAR(100),
            transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            completed_at DATETIME NULL,
            INDEX idx_registration (registration_id),
            INDEX idx_patient (patient_id),
            INDEX idx_payment_status (payment_status),
            INDEX idx_transaction_date (transaction_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "
];

// Execute each SQL script
foreach ($sql_scripts as $table_name => $sql) {
    if ($database->query($sql)) {
        $status_messages[] = "??? Table '$table_name' created successfully";
    } else {
        if (strpos($database->error, 'already exists') !== false) {
            $status_messages[] = "??? Table '$table_name' already exists";
        } else {
            $errors[] = "??? Error creating '$table_name': " . $database->error;
        }
    }
}

// Insert default queue settings if table is new
$database->query("INSERT IGNORE INTO queue_settings (setting_name, setting_value, description) VALUES
    ('max_queue_number', '999', 'Maximum queue number before reset'),
    ('call_timeout_seconds', '300', 'Seconds before auto-cancelling uncalled queue'),
    ('enable_sms_reminders', '1', 'Enable SMS reminders'),
    ('enable_email_reminders', '1', 'Enable email reminders'),
    ('reminder_advance_hours', '24', 'Send reminder this many hours before appointment'),
    ('emergency_priority_level', '10', 'Priority level for emergency cases'),
    ('appointment_slot_duration', '30', 'Default appointment duration in minutes')
");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration System Setup - HMS</title>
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
        .table-info { background: #f9f9f9; border: 1px solid #e0e0e0; border-radius: 6px; padding: 15px; margin-top: 20px; }
        .table-info h3 { color: #333; margin-bottom: 10px; }
        .table-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; }
        .table-item { background: white; padding: 10px; border: 1px solid #e0e0e0; border-radius: 4px; font-size: 13px; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f5f5f5; font-weight: 600; color: #333; }
        tr:hover { background: #fafafa; }
    </style>
</head>
<body>
    <div class="container">
        <h1>???? Registration & Query System Setup</h1>
        <p class="subtitle">Setting up database tables for registration, queue management, and patient queries</p>

        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $error): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($status_messages)): ?>
            <?php foreach ($status_messages as $msg): ?>
                <div class="message <?php echo strpos($msg, '???') !== false ? 'success' : 'info'; ?>">
                    <?php echo htmlspecialchars($msg); ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (empty($errors)): ?>
            <div class="message complete">
                ??? <strong>Setup Complete!</strong> All database tables have been successfully created or verified.
            </div>
        <?php endif; ?>

        <div class="table-info">
            <h3>???? Tables Created/Verified:</h3>
            <div class="table-list">
                <div class="table-item">??? queue_management</div>
                <div class="table-item">??? appointment_registrations</div>
                <div class="table-item">??? appointment_slots</div>
                <div class="table-item">??? appointment_reminders</div>
                <div class="table-item">??? offline_sync_log</div>
                <div class="table-item">??? queue_settings</div>
                <div class="table-item">??? user_query_submissions</div>
            </div>
        </div>

        <h2 style="margin-top: 30px; color: #333; font-size: 18px;">???? Features Now Enabled:</h2>
        <table>
            <thead>
                <tr>
                    <th>Feature</th>
                    <th>URL</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Online Registration</strong></td>
                    <td><code>/registration/online_registration.php</code></td>
                    <td>Web-based appointment booking</td>
                </tr>
                <tr>
                    <td><strong>Kiosk Registration</strong></td>
                    <td><code>/registration/kiosk_registration.php</code></td>
                    <td>Self-service terminal registration</td>
                </tr>
                <tr>
                    <td><strong>Queue Management</strong></td>
                    <td><code>/registration/queue_management.php</code></td>
                    <td>Staff queue control interface</td>
                </tr>
                <tr>
                    <td><strong>Queue Display</strong></td>
                    <td><code>/registration/queue_display.php</code></td>
                    <td>Patient display board with tokens</td>
                </tr>
                <tr>
                    <td><strong>Admin Dashboard</strong></td>
                    <td><code>/registration/admin_dashboard.php</code></td>
                    <td>Registration analytics and stats</td>
                </tr>
                <tr>
                    <td><strong>Query Submissions</strong></td>
                    <td><code>/patient/raise_query.php</code></td>
                    <td>Patients can raise queries</td>
                </tr>
                <tr>
                    <td><strong>Doctor Issues</strong></td>
                    <td><code>/doctor/raise_query.php</code></td>
                    <td>Doctors can report issues</td>
                </tr>
                <tr>
                    <td><strong>Nurse Reports</strong></td>
                    <td><code>/nurse/raise_query.php</code></td>
                    <td>Nurses can submit reports</td>
                </tr>
            </tbody>
        </table>

        <div class="button-group">
            <a href="../admin/dashboard.php" class="btn-primary" style="text-decoration: none; display: inline-block;">??? Back to Admin Panel</a>
            <a href="online_registration.php" class="btn-secondary" style="text-decoration: none; display: inline-block;">???? Test Registration</a>
            <a href="queue_display.php" class="btn-secondary" style="text-decoration: none; display: inline-block;">???? View Queue Display</a>
        </div>
    </div>
</body>
</html>

