<?php
/**
 * Counter Management API
 * Provides real-time counter status, queue information, and allocation updates
 * Used by all admin portals and display terminals
 */

session_start();

include 'system/config/connection.php';
/** @var mysqli $database */

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['success' => false, 'message' => '', 'data' => null];

try {
    switch ($action) {
        // Get all counter statuses
        case 'get_counter_status':
            $result = $database->query("
                SELECT 
                    hc.counter_id,
                    hc.counter_number,
                    hc.counter_name,
                    hc.capacity,
                    hc.status as counter_status,
                    COALESCE(COUNT(CASE WHEN ca.status IN ('waiting', 'called', 'in_service') THEN 1 END), 0) as active_count,
                    COALESCE(COUNT(CASE WHEN ca.status = 'completed' THEN 1 END), 0) as completed_count,
                    COALESCE(COUNT(CASE WHEN ca.status = 'no_show' THEN 1 END), 0) as no_show_count
                FROM hospital_counters hc
                LEFT JOIN counter_allocations ca ON hc.counter_id = ca.counter_id 
                    AND DATE(ca.assigned_time) = CURDATE()
                WHERE hc.status = 'active'
                GROUP BY hc.counter_id, hc.counter_number, hc.counter_name, hc.capacity, hc.status
                ORDER BY hc.counter_number
            ");

            if ($result) {
                $counters = [];
                while ($row = $result->fetch_assoc()) {
                    $row['occupancy_percent'] = ($row['active_count'] / $row['capacity']) * 100;
                    $row['is_full'] = $row['active_count'] >= $row['capacity'];
                    $counters[] = $row;
                }
                $response['success'] = true;
                $response['data'] = $counters;
            } else {
                $response['message'] = 'Failed to fetch counter status';
            }
            break;

        // Get queue for specific counter
        case 'get_counter_queue':
            $counter_id = intval($_GET['counter_id'] ?? 0);

            if ($counter_id <= 0) {
                $response['message'] = 'Invalid counter ID';
                break;
            }

            $result = $database->query("
                SELECT 
                    ca.allocation_id,
                    ca.patient_id,
                    p.pname,
                    p.ptel,
                    ca.queue_number,
                    ca.status,
                    ca.assigned_time,
                    ca.called_time
                FROM counter_allocations ca
                JOIN patient p ON ca.patient_id = p.pid
                WHERE ca.counter_id = $counter_id
                AND DATE(ca.assigned_time) = CURDATE()
                AND ca.status IN ('waiting', 'called', 'in_service')
                ORDER BY ca.queue_number ASC
            ");

            if ($result) {
                $queue = [];
                while ($row = $result->fetch_assoc()) {
                    $queue[] = $row;
                }
                $response['success'] = true;
                $response['data'] = $queue;
            }
            break;

        // Get patient allocation
        case 'get_patient_allocation':
            $patient_id = intval($_GET['patient_id'] ?? 0);

            if ($patient_id <= 0) {
                $response['message'] = 'Invalid patient ID';
                break;
            }

            $stmt = $database->prepare("
                SELECT 
                    ca.allocation_id,
                    ca.patient_id,
                    ca.counter_id,
                    hc.counter_number,
                    hc.counter_name,
                    ca.queue_number,
                    ca.status,
                    ca.assigned_time,
                    ca.called_time,
                    ca.completed_time,
                    p.pname,
                    p.ptel
                FROM counter_allocations ca
                JOIN hospital_counters hc ON ca.counter_id = hc.counter_id
                JOIN patient p ON ca.patient_id = p.pid
                WHERE ca.patient_id = ?
                AND DATE(ca.assigned_time) = CURDATE()
                AND ca.status IN ('waiting', 'called', 'in_service', 'completed')
                LIMIT 1
            ");

            if ($stmt) {
                $stmt->bind_param("i", $patient_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $allocation = $result->fetch_assoc();

                if ($allocation) {
                    $response['success'] = true;
                    $response['data'] = $allocation;
                } else {
                    $response['message'] = 'No allocation found for this patient';
                }
            }
            break;

        // Update allocation status (called from counter display terminals)
        case 'update_allocation_status':
            $data = json_decode(file_get_contents('php://input'), true);
            $allocation_id = intval($data['allocation_id'] ?? 0);
            $status = $data['status'] ?? ''; // 'called', 'in_service', 'completed', 'no_show'

            $allowed_statuses = ['called', 'in_service', 'completed', 'no_show'];
            if (!in_array($status, $allowed_statuses)) {
                $response['message'] = 'Invalid status';
                break;
            }

            if ($allocation_id <= 0) {
                $response['message'] = 'Invalid allocation ID';
                break;
            }

            $update_field = '';
            switch ($status) {
                case 'called':
                    $update_field = 'called_time = NOW()';
                    break;
                case 'in_service':
                    $update_field = 'check_in_time = NOW()';
                    break;
                case 'completed':
                    $update_field = 'completed_time = NOW()';
                    break;
            }

            $stmt = $database->prepare("
                UPDATE counter_allocations 
                SET status = ?, $update_field
                WHERE allocation_id = ?
            ");

            if ($stmt) {
                $stmt->bind_param("si", $status, $allocation_id);
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Status updated successfully';
                } else {
                    $response['message'] = 'Failed to update status: ' . $stmt->error;
                }
            }
            break;

        // Get daily statistics
        case 'get_daily_stats':
            $result = $database->query("
                SELECT 
                    COUNT(DISTINCT patient_id) as total_patients,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
                    COUNT(CASE WHEN status = 'no_show' THEN 1 END) as no_show,
                    COUNT(CASE WHEN status IN ('waiting', 'called', 'in_service') THEN 1 END) as in_progress,
                    ROUND(AVG(TIMESTAMPDIFF(SECOND, assigned_time, completed_time))/60, 2) as avg_service_time_minutes
                FROM counter_allocations
                WHERE DATE(assigned_time) = CURDATE()
            ");

            if ($result) {
                $stats = $result->fetch_assoc();
                $response['success'] = true;
                $response['data'] = $stats;
            }
            break;

        // Search patient for allocation
        case 'search_patient':
            $search_value = $database->real_escape_string($_GET['search'] ?? '');

            $result = $database->query("
                SELECT pid, pname, ptel, pemail, paddress, pstatus 
                FROM patient 
                WHERE pid LIKE '%$search_value%' 
                OR ptel LIKE '%$search_value%' 
                OR pname LIKE '%$search_value%'
                LIMIT 10
            ");

            if ($result) {
                $patients = [];
                while ($row = $result->fetch_assoc()) {
                    $patients[] = $row;
                }
                $response['success'] = true;
                $response['data'] = $patients;
            }
            break;

        // Quick allocate patient
        case 'quick_allocate':
            $data = json_decode(file_get_contents('php://input'), true);
            $patient_id = intval($data['patient_id'] ?? 0);

            if ($patient_id <= 0) {
                $response['message'] = 'Invalid patient ID';
                break;
            }

            // Check if already allocated
            $check = $database->prepare("
                SELECT * FROM counter_allocations 
                WHERE patient_id = ? 
                AND DATE(assigned_time) = CURDATE()
                AND status IN ('waiting', 'called', 'in_service')
                LIMIT 1
            ");

            $check->bind_param("i", $patient_id);
            $check->execute();
            
            if ($check->get_result()->fetch_assoc()) {
                $response['message'] = 'Patient already allocated today';
                break;
            }

            // Find best counter
            $best = $database->query("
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

            $counter = $best->fetch_assoc();

            if (!$counter) {
                $response['message'] = 'All counters at full capacity';
                break;
            }

            // Get next queue number
            $q = $database->query("
                SELECT COALESCE(MAX(queue_number), 0) + 1 as next_queue
                FROM counter_allocations 
                WHERE counter_id = {$counter['counter_id']} 
                AND DATE(assigned_time) = CURDATE()
            ");

            $queue_row = $q->fetch_assoc();
            $next_queue = $queue_row['next_queue'];

            // Create allocation
            $admin_id = $_SESSION['admin_id'] ?? $_SESSION['aemail'] ?? null;
            $insert = $database->prepare("
                INSERT INTO counter_allocations 
                (patient_id, counter_id, queue_number, assigned_time, status, assigned_by_admin_id)
                VALUES (?, ?, ?, NOW(), 'waiting', ?)
            ");

            if ($insert) {
                $insert->bind_param("iiii", $patient_id, $counter['counter_id'], $next_queue, $admin_id);
                if ($insert->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Patient allocated successfully';
                    $response['data'] = [
                        'counter_id' => $counter['counter_id'],
                        'counter_number' => $counter['counter_number'],
                        'counter_name' => $counter['counter_name'],
                        'queue_number' => $next_queue
                    ];
                }
            }
            break;

        default:
            $response['message'] = 'Unknown action: ' . $action;
    }
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>
