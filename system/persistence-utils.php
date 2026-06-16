<?php
/**
 * SESSION & DATA PERSISTENCE UTILITIES
 * Ensures data survives across page visits
 */

// Ensure database connection
if (!isset($database)) {
    include __DIR__ . '/system/config/connection.php';
}

/**
 * Save user data to session and persistent storage
 */
function save_session_data($key, $value) {
    $_SESSION[$key] = $value;
    // Also save to database audit log for persistence
    global $database;
    
    if ($database && isset($_SESSION['email'])) {
        $email = $_SESSION['email'];
        $timestamp = date('Y-m-d H:i:s');
        
        $check = $database->query("SHOW TABLES LIKE 'session_data'");
        if ($check->num_rows == 0) {
            $database->query("CREATE TABLE IF NOT EXISTS session_data (
                id INT PRIMARY KEY AUTO_INCREMENT,
                email VARCHAR(255),
                data_key VARCHAR(255),
                data_value LONGTEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");
        }
        
        $database->query("INSERT INTO session_data (email, data_key, data_value) VALUES ('$email', '$key', '$value') ON DUPLICATE KEY UPDATE data_value='$value', updated_at=NOW()");
    }
}

/**
 * Retrieve user data from persistent storage
 */
function get_persistent_data($key, $user_email = null) {
    global $database;
    
    if (!$user_email && isset($_SESSION['email'])) {
        $user_email = $_SESSION['email'];
    }
    
    if ($database && $user_email) {
        $query = "SELECT data_value FROM session_data WHERE email = '$user_email' AND data_key = '$key' ORDER BY updated_at DESC LIMIT 1";
        $result = $database->query($query);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc()['data_value'];
        }
    }
    
    return isset($_SESSION[$key]) ? $_SESSION[$key] : null;
}

/**
 * Log all form submissions for verification
 */
function log_form_submission($form_name, $data) {
    global $database;
    
    $check = $database->query("SHOW TABLES LIKE 'form_submissions'");
    if ($check->num_rows == 0) {
        $database->query("CREATE TABLE IF NOT EXISTS form_submissions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            form_name VARCHAR(255),
            user_email VARCHAR(255),
            form_data LONGTEXT,
            status VARCHAR(50),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }
    
    $email = $_SESSION['email'] ?? 'unknown';
    $data_json = addslashes(json_encode($data));
    $timestamp = date('Y-m-d H:i:s');
    
    $database->query("INSERT INTO form_submissions (form_name, user_email, form_data, status, created_at) VALUES ('$form_name', '$email', '$data_json', 'submitted', '$timestamp')");
}

/**
 * Ensure data persistence by checking and restoring from database
 */
function verify_data_persistence() {
    global $database;
    
    if (!$database) return false;
    
    $checks = [
        'patients' => "SELECT COUNT(*) as c FROM patient WHERE pstatus=1",
        'doctors' => "SELECT COUNT(*) as c FROM doctor WHERE docstatus=1",
        'appointments' => "SELECT COUNT(*) as c FROM appointment",
        'schedules' => "SELECT COUNT(*) as c FROM schedule",
    ];
    
    $status = [];
    foreach ($checks as $name => $query) {
        $result = $database->query($query);
        $count = $result->fetch_assoc()['c'];
        $status[$name] = $count > 0 ? 'OK' : 'EMPTY';
    }
    
    return $status;
}

?>
