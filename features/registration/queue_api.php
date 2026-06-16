<?php
/**
 * Queue Management API
 * Handles all queue operations: display, update, call, prioritize
 */

session_start();

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    switch ($action) {
        // Get real-time queue by department
        case 'get_queue':
            $department = $_GET['department'] ?? '';
            $date = $_GET['date'] ?? date('Y-m-d');
            
            $where = "WHERE appointment_date = '$date' AND status IN ('waiting', 'called')";
            if ($department) {
                $where .= " AND department = '$department'";
            }
            
            $result = $database->query("
                SELECT q.*, p.pname, d.docname, ar.appointment_reason
                FROM queue_management q
                LEFT JOIN patient p ON q.patient_id = p.pid
                LEFT JOIN doctor d ON q.doctor_id = d.docid
                LEFT JOIN appointment_registrations ar ON q.patient_id = ar.patient_id
                $where
                ORDER BY q.priority DESC, q.status DESC, q.created_at ASC
            ");
            
            $queue = [];
            while ($row = $result->fetch_assoc()) {
                $queue[] = $row;
            }
            
            $response['success'] = true;
            $response['data'] = $queue;
            $response['count'] = count($queue);
            $response['timestamp'] = date('Y-m-d H:i:s');
            break;

        // Get queue statistics for dashboard
        case 'get_statistics':
            $date = $_GET['date'] ?? date('Y-m-d');
            $department = $_GET['department'] ?? '';
            
            $where = "WHERE appointment_date = '$date'";
            if ($department) {
                $where .= " AND department = '$department'";
            }
            
            $stats = $database->query("
                SELECT 
                    COUNT(*) as total_patients,
                    SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) as waiting,
                    SUM(CASE WHEN status = 'called' THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'no_show' THEN 1 ELSE 0 END) as no_show,
                    AVG(TIMESTAMPDIFF(MINUTE, call_time, completion_time)) as avg_service_time
                FROM queue_management
                $where
            ")->fetch_assoc();
            
            $response['success'] = true;
            $response['data'] = $stats;
            break;

        // Call next patient from queue
        case 'call_next':
            $department = $_POST['department'] ?? '';
            $counter_number = $_POST['counter_number'] ?? 1;
            $date = date('Y-m-d');
            
            // Get next waiting patient with highest priority
            $next_patient = $database->query("
                SELECT * FROM queue_management 
                WHERE appointment_date = '$date' 
                AND department = '$department'
                AND status = 'waiting'
                ORDER BY priority DESC, created_at ASC
                LIMIT 1
            ")->fetch_assoc();
            
            if ($next_patient) {
                $update = $database->prepare("
                    UPDATE queue_management 
                    SET status = 'called', call_time = NOW()
                    WHERE queue_id = ?
                ");
                $update->bind_param("i", $next_patient['queue_id']);
                $update->execute();
                
                // Log this action
                $history = $database->prepare("
                    INSERT INTO appointment_queue_history
                    (queue_id, patient_id, action, old_status, new_status, changed_by)
                    VALUES (?, ?, 'CALLED', 'waiting', 'called', ?)
                ");
                $changed_by = "Counter-" . $counter_number;
                $history->bind_param("iss", $next_patient['queue_id'], $next_patient['patient_id'], $changed_by);
                $history->execute();
                
                $response['success'] = true;
                $response['message'] = 'Patient called';
                $response['patient'] = $next_patient;
            } else {
                $response['success'] = true;
                $response['message'] = 'No more patients in queue';
                $response['patient'] = null;
            }
            break;

        // Mark patient as completed
        case 'complete_patient':
            $queue_id = $_POST['queue_id'];
            
            $update = $database->prepare("
                UPDATE queue_management 
                SET status = 'completed', completion_time = NOW()
                WHERE queue_id = ?
            ");
            $update->bind_param("i", $queue_id);
            
            if ($update->execute()) {
                // Get patient info for notification
                $patient = $database->query("
                    SELECT * FROM queue_management WHERE queue_id = $queue_id
                ")->fetch_assoc();
                
                $history = $database->prepare("
                    INSERT INTO appointment_queue_history
                    (queue_id, patient_id, action, old_status, new_status)
                    VALUES (?, ?, 'COMPLETED', 'called', 'completed')
                ");
                $history->bind_param("ii", $queue_id, $patient['patient_id']);
                $history->execute();
                
                $response['success'] = true;
                $response['message'] = 'Patient marked as completed';
            }
            break;

        // Mark patient as no-show
        case 'no_show':
            $queue_id = $_POST['queue_id'];
            
            $update = $database->prepare("
                UPDATE queue_management 
                SET status = 'no_show'
                WHERE queue_id = ?
            ");
            $update->bind_param("i", $queue_id);
            
            if ($update->execute()) {
                $patient = $database->query("
                    SELECT * FROM queue_management WHERE queue_id = $queue_id
                ")->fetch_assoc();
                
                $history = $database->prepare("
                    INSERT INTO appointment_queue_history
                    (queue_id, patient_id, action, old_status, new_status, change_reason)
                    VALUES (?, ?, 'NO_SHOW', 'called', 'no_show', 'Patient did not appear')
                ");
                $history->bind_param("ii", $queue_id, $patient['patient_id']);
                $history->execute();
                
                $response['success'] = true;
                $response['message'] = 'Patient marked as no-show';
                
                // Call next patient automatically
                if (isset($_POST['auto_call_next']) && $_POST['auto_call_next'] === 'true') {
                    // Recursive call to get next patient
                }
            }
            break;

        // Update patient priority
        case 'update_priority':
            $queue_id = $_POST['queue_id'];
            $priority = $_POST['priority'];
            
            $current = $database->query("
                SELECT priority FROM queue_management WHERE queue_id = $queue_id
            ")->fetch_assoc();
            
            $update = $database->prepare("
                UPDATE queue_management 
                SET priority = ?
                WHERE queue_id = ?
            ");
            $update->bind_param("ii", $priority, $queue_id);
            
            if ($update->execute()) {
                $history = $database->prepare("
                    INSERT INTO appointment_queue_history
                    (queue_id, action, old_priority, new_priority, change_reason)
                    VALUES (?, 'PRIORITY_UPDATE', ?, ?, 'Priority adjusted by staff')
                ");
                $history->bind_param("iii", $queue_id, $current['priority'], $priority);
                $history->execute();
                
                $response['success'] = true;
                $response['message'] = 'Priority updated';
            }
            break;

        // Get queue history/analytics
        case 'get_history':
            $start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
            $end_date = $_GET['end_date'] ?? date('Y-m-d');
            $department = $_GET['department'] ?? '';
            
            $where = "WHERE DATE(h.timestamp) BETWEEN '$start_date' AND '$end_date'";
            if ($department) {
                $where .= " AND q.department = '$department'";
            }
            
            $history = $database->query("
                SELECT h.*, q.token_number, p.pname
                FROM appointment_queue_history h
                LEFT JOIN queue_management q ON h.queue_id = q.queue_id
                LEFT JOIN patient p ON h.patient_id = p.pid
                $where
                ORDER BY h.timestamp DESC
            ");
            
            $data = [];
            while ($row = $history->fetch_assoc()) {
                $data[] = $row;
            }
            
            $response['success'] = true;
            $response['data'] = $data;
            break;

        // Get average wait time
        case 'get_avg_wait_time':
            $date = $_GET['date'] ?? date('Y-m-d');
            $department = $_GET['department'] ?? '';
            
            $where = "WHERE appointment_date = '$date'";
            if ($department) {
                $where .= " AND department = '$department'";
            }
            
            $wait = $database->query("
                SELECT 
                    AVG(TIMESTAMPDIFF(MINUTE, created_at, call_time)) as avg_wait,
                    AVG(TIMESTAMPDIFF(MINUTE, call_time, completion_time)) as avg_service,
                    MIN(TIMESTAMPDIFF(MINUTE, created_at, call_time)) as min_wait,
                    MAX(TIMESTAMPDIFF(MINUTE, created_at, call_time)) as max_wait
                FROM queue_management
                $where
                AND status IN ('completed', 'no_show')
            ")->fetch_assoc();
            
            $response['success'] = true;
            $response['data'] = $wait;
            break;

        // Get next available appointment slot
        case 'get_available_slots':
            $doctor_id = $_GET['doctor_id'] ?? null;
            $date = $_GET['date'] ?? date('Y-m-d');
            
            $where = "WHERE appointment_date >= '$date' AND slot_status = 'available'";
            if ($doctor_id) {
                $where .= " AND doctor_id = $doctor_id";
            }
            
            $slots = $database->query("
                SELECT * FROM appointment_slots
                $where
                AND current_booking < max_patients
                ORDER BY appointment_date ASC, appointment_time ASC
                LIMIT 50
            ");
            
            $available = [];
            while ($row = $slots->fetch_assoc()) {
                $available[] = $row;
            }
            
            $response['success'] = true;
            $response['data'] = $available;
            break;

        default:
            $response['message'] = 'Unknown action';
    }
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);

