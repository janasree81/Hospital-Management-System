<?php
/**
 * Registration & Queue Management Helper Functions
 * Utility functions for the unified digital registration system
 */

/** @var mysqli $database */

/**
 * Generate unique queue token
 * Format: APT-YYYYMMDD-NNNN
 */
function generateQueueToken($appointment_date = null) {
    global $database;
    /** @var mysqli $database */
    
    $date = $appointment_date ?? date('Y-m-d');
    $date_str = str_replace('-', '', $date);
    
    // Get next queue number for the day
    $result = $database->query("
        SELECT COALESCE(MAX(queue_number), 0) + 1 as next_num 
        FROM queue_management 
        WHERE appointment_date = '$date'
    ");
    $next_num = $result->fetch_assoc()['next_num'];
    
    return "APT-" . $date_str . "-" . str_pad($next_num, 4, '0', STR_PAD_LEFT);
}

/**
 * Create queue entry safely handling duplicate global queue_number constraints.
 * Returns array with success, queue_number, token, queue_id or error.
 */
function createQueueEntry($patient_id, $appointment_date, $appointment_time, $department = 'General', $mode = 'kiosk', $queue_type = 'appointment', $priority = 0) {
    global $database;
    /** @var mysqli $database */

    $attempts = 0;
    while ($attempts < 10) {
        $date_esc = $database->real_escape_string($appointment_date);
        $res = $database->query("SELECT COALESCE(MAX(queue_number), 0) + 1 as next_q FROM queue_management WHERE appointment_date = '" . $date_esc . "'");
        if (!$res) {
            return ['success' => false, 'error' => $database->error];
        }
        $row = $res->fetch_assoc();
        $queue_num = (int)($row['next_q'] ?? 1);
        $token = "APT-" . str_replace('-', '', $appointment_date) . "-" . str_pad($queue_num, 4, '0', STR_PAD_LEFT);

        $stmt = $database->prepare("INSERT INTO queue_management (patient_id, queue_number, queue_type, registration_mode, appointment_date, appointment_time, token_number, status, department, priority) VALUES (?, ?, ?, ?, ?, ?, ?, 'waiting', ?, ?)");
        if (!$stmt) {
            return ['success' => false, 'error' => $database->error];
        }

        $stmt->bind_param("iissssssi", $patient_id, $queue_num, $queue_type, $mode, $appointment_date, $appointment_time, $token, $department, $priority);
        if ($stmt->execute()) {
            return ['success' => true, 'queue_number' => $queue_num, 'token' => $token, 'queue_id' => $database->insert_id];
        }

        // If duplicate key error, try next number
        $errno = $database->errno;
        if ($errno == 1062) {
            $attempts++;
            continue;
        }

        return ['success' => false, 'error' => $stmt->error ?: $database->error];
    }

    return ['success' => false, 'error' => 'Could not allocate queue number (max attempts reached)'];
}

/**
 * Check appointment slot availability
 */
function isSlotAvailable($doctor_id, $appointment_date, $appointment_time) {
    global $database;
    /** @var mysqli $database */
    
    $stmt = $database->prepare("
        SELECT current_booking, max_patients FROM appointment_slots
        WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND slot_status = 'available'
    ");
    $stmt->bind_param("iss", $doctor_id, $appointment_date, $appointment_time);
    $stmt->execute();
    $slot = $stmt->get_result()->fetch_assoc();
    
    return $slot && $slot['current_booking'] < $slot['max_patients'];
}

/**
 * Calculate estimated wait time
 */
function estimateWaitTime($appointment_date, $appointment_time, $department = null) {
    global $database;
    /** @var mysqli $database */
    
    $where = "WHERE appointment_date = '$appointment_date' AND appointment_time <= '$appointment_time' AND status IN ('waiting', 'called')";
    
    if ($department) {
        $where .= " AND department = '$department'";
    }
    
    $count = $database->query("SELECT COUNT(*) as waiting FROM queue_management $where")->fetch_assoc()['waiting'];
    
    // Assume average 20 minutes per patient
    return $count * 20;
}

/**
 * Get queue position from token
 */
function getQueuePosition($token_number) {
    global $database;
    /** @var mysqli $database */
    
    $result = $database->query("
        SELECT queue_number FROM queue_management 
        WHERE token_number = '$token_number'
    ");
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc()['queue_number'];
    }
    
    return null;
}

/**
 * Get patient's current queue status
 */
function getPatientQueueStatus($patient_id, $appointment_date = null) {
    global $database;
    /** @var mysqli $database */
    
    $date_filter = $appointment_date ? "AND appointment_date = '$appointment_date'" : "AND appointment_date >= CURDATE()";
    
    $result = $database->query("
        SELECT * FROM queue_management 
        WHERE patient_id = $patient_id $date_filter
        ORDER BY created_at DESC
        LIMIT 1
    ");
    
    return $result->fetch_assoc();
}

/**
 * Auto-prioritize patients (medical priority)
 */
function prioritizePatient($queue_id, $medical_condition = null) {
    global $database;
    /** @var mysqli $database */
    
    $priority = 0;
    
    if ($medical_condition) {
        // High priority conditions
        $critical_conditions = ['cardiac', 'respiratory', 'severe', 'bleeding', 'fracture'];
        foreach ($critical_conditions as $condition) {
            if (stripos($medical_condition, $condition) !== false) {
                $priority = 10;
                break;
            }
        }
    }
    
    if ($priority > 0) {
        $stmt = $database->prepare("UPDATE queue_management SET priority = ? WHERE queue_id = ?");
        $stmt->bind_param("ii", $priority, $queue_id);
        return $stmt->execute();
    }
    
    return false;
}

/**
 * Calculate average appointment duration
 */
function getAverageDuration($department = null, $days = 30) {
    global $database;
    /** @var mysqli $database */
    
    $where = "WHERE completion_time IS NOT NULL AND created_at >= DATE_SUB(NOW(), INTERVAL $days DAY)";
    
    if ($department) {
        $where .= " AND department = '$department'";
    }
    
    $result = $database->query("
        SELECT AVG(TIMESTAMPDIFF(MINUTE, call_time, completion_time)) as avg_duration
        FROM queue_management
        $where
    ");
    
    $avg = $result->fetch_assoc()['avg_duration'];
    return $avg ? round($avg) : 30;
}

/**
 * Get no-show rate
 */
function getNoShowRate($department = null, $days = 30) {
    global $database;
    /** @var mysqli $database */
    
    $where = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL $days DAY)";
    if ($department) {
        $where .= " AND department = '$department'";
    }
    
    $total = $database->query("SELECT COUNT(*) as total FROM queue_management $where")->fetch_assoc()['total'];
    $no_show = $database->query("SELECT COUNT(*) as no_show FROM queue_management $where AND status = 'no_show'")->fetch_assoc()['no_show'];
    
    return $total > 0 ? round(($no_show / $total) * 100, 2) : 0;
}

/**
 * Sync offline registrations
 */
function syncOfflineRegistrations($device_id = null) {
    global $database;
    /** @var mysqli $database */
    
    $pending = $database->query("
        SELECT * FROM appointment_registrations 
        WHERE sync_status = 'pending'
        ORDER BY created_at ASC
    ");
    
    $synced = 0;
    $failed = 0;
    
    while ($registration = $pending->fetch_assoc()) {
        // Create queue entry
        $queue_num = generateQueueToken(substr($registration['appointment_date'], 0, 10));
        
        $stmt = $database->prepare("
            INSERT INTO queue_management 
            (patient_id, queue_type, registration_mode, appointment_date, appointment_time, token_number, status, department)
            VALUES (?, 'appointment', 'offline', ?, ?, ?, 'waiting', ?)
        ");
        
        if ($stmt->execute()) {
            // Update registration sync status
            $update = $database->prepare("
                UPDATE appointment_registrations 
                SET sync_status = 'synced', last_sync_time = NOW()
                WHERE reg_id = ?
            ");
            $update->bind_param("i", $registration['reg_id']);
            $update->execute();
            $synced++;
        } else {
            $failed++;
        }
    }
    
    // Log sync
    $log = $database->prepare("
        INSERT INTO offline_sync_log 
        (device_id, data_type, record_count, sync_status, synced_records, conflicted_records)
        VALUES (?, 'registrations', ?, ?, ?, ?)
    ");
    $total = $synced + $failed;
    $status = $failed === 0 ? 'success' : 'partial';
    $log->bind_param("sisii", $device_id, $total, $status, $synced, $failed);
    $log->execute();
    
    return ['synced' => $synced, 'failed' => $failed];
}

/**
 * Get queue analytics
 */
function getQueueAnalytics($start_date = null, $end_date = null, $department = null) {
    global $database;
    /** @var mysqli $database */
    
    $start = $start_date ?? date('Y-m-d', strtotime('-30 days'));
    $end = $end_date ?? date('Y-m-d');
    
    $where = "WHERE DATE(created_at) BETWEEN '$start' AND '$end'";
    if ($department) {
        $where .= " AND department = '$department'";
    }
    
    $analytics = $database->query("
        SELECT 
            COUNT(*) as total_patients,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'no_show' THEN 1 ELSE 0 END) as no_show,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
            AVG(TIMESTAMPDIFF(MINUTE, created_at, call_time)) as avg_wait_time,
            AVG(TIMESTAMPDIFF(MINUTE, call_time, completion_time)) as avg_service_time,
            MIN(TIMESTAMPDIFF(MINUTE, created_at, call_time)) as min_wait_time,
            MAX(TIMESTAMPDIFF(MINUTE, created_at, call_time)) as max_wait_time
        FROM queue_management
        $where
    ")->fetch_assoc();
    
    return $analytics;
}

/**
 * Generate queue report
 */
function generateQueueReport($start_date, $end_date, $department = null) {
    global $database;
    /** @var mysqli $database */
    
    $where = "WHERE DATE(q.created_at) BETWEEN '$start_date' AND '$end_date'";
    if ($department) {
        $where .= " AND q.department = '$department'";
    }
    
    $report = $database->query("
        SELECT 
            q.queue_number,
            q.token_number,
            p.pname,
            q.appointment_date,
            q.appointment_time,
            q.status,
            TIMESTAMPDIFF(MINUTE, q.created_at, q.call_time) as wait_time_minutes,
            TIMESTAMPDIFF(MINUTE, q.call_time, q.completion_time) as service_time_minutes,
            q.created_at,
            q.completion_time
        FROM queue_management q
        LEFT JOIN patient p ON q.patient_id = p.pid
        $where
        ORDER BY q.created_at DESC
    ");
    
    $data = [];
    while ($row = $report->fetch_assoc()) {
        $data[] = $row;
    }
    
    return $data;
}

/**
 * Export queue data to CSV
 */
function exportQueueDataToCSV($start_date, $end_date, $filename = 'queue_report.csv') {
    $report = generateQueueReport($start_date, $end_date);
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Headers
    fputcsv($output, ['Queue #', 'Token', 'Patient Name', 'Date', 'Time', 'Status', 'Wait Time (min)', 'Service Time (min)', 'Check-in', 'Completion']);
    
    // Data
    foreach ($report as $row) {
        fputcsv($output, [
            $row['queue_number'],
            $row['token_number'],
            $row['pname'],
            $row['appointment_date'],
            $row['appointment_time'],
            $row['status'],
            $row['wait_time_minutes'],
            $row['service_time_minutes'],
            $row['created_at'],
            $row['completion_time']
        ]);
    }
    
    fclose($output);
    exit;
}

/**
 * Validate registration data
 */
function validateRegistration($data) {
    $errors = [];
    
    if (empty($data['first_name'])) {
        $errors[] = 'First name is required';
    }
    
    if (empty($data['last_name'])) {
        $errors[] = 'Last name is required';
    }
    
    if (empty($data['phone_number']) || !preg_match('/[0-9\-\+\s]{10,}/', $data['phone_number'])) {
        $errors[] = 'Valid phone number is required';
    }
    
    if (empty($data['appointment_date'])) {
        $errors[] = 'Appointment date is required';
    } elseif (strtotime($data['appointment_date']) < strtotime(date('Y-m-d'))) {
        $errors[] = 'Appointment date cannot be in the past';
    }
    
    if (empty($data['appointment_time'])) {
        $errors[] = 'Appointment time is required';
    }
    
    if (empty($data['department'])) {
        $errors[] = 'Department is required';
    }
    
    return $errors;
}

/**
 * Get dashboard statistics
 */
function getDashboardStats() {
    global $database;
    /** @var mysqli $database */
    
    $today = date('Y-m-d');
    
    return [
        'today_appointments' => $database->query("
            SELECT COUNT(*) as count FROM queue_management WHERE appointment_date = '$today'"
        )->fetch_assoc()['count'],
        
        'today_completed' => $database->query("
            SELECT COUNT(*) as count FROM queue_management 
            WHERE appointment_date = '$today' AND status = 'completed'"
        )->fetch_assoc()['count'],
        
        'today_no_show' => $database->query("
            SELECT COUNT(*) as count FROM queue_management 
            WHERE appointment_date = '$today' AND status = 'no_show'"
        )->fetch_assoc()['count'],
        
        'current_waiting' => $database->query("
            SELECT COUNT(*) as count FROM queue_management 
            WHERE appointment_date = '$today' AND status = 'waiting'"
        )->fetch_assoc()['count'],
        
        'avg_wait_time' => $database->query("
            SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, call_time)) as avg 
            FROM queue_management WHERE appointment_date = '$today' AND call_time IS NOT NULL"
        )->fetch_assoc()['avg'],
        
        'no_show_rate' => getNoShowRate(null, 1)
    ];
}

?>
