<?php
/**
 * Counter Display API
 * Provides JSON data for AJAX-based real-time queue updates
 */

include 'system/config/connection.php';
/** @var mysqli $database */

header('Content-Type: application/json');

$patient_id = intval($_GET['patient_id'] ?? 0);
$response = [
    'success' => false,
    'current_allocation' => null,
    'queues' => [],
    'timestamp' => date('Y-m-d H:i:s')
];

try {
    // Get patient allocation if provided
    if ($patient_id > 0) {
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
            if ($result->num_rows > 0) {
                $response['current_allocation'] = $result->fetch_assoc();
            }
        }
    }

    // Get queue information for all counters
    $q_result = $database->query("
        SELECT 
            ca.allocation_id,
            ca.queue_number,
            hc.counter_number,
            hc.counter_name,
            ca.status,
            hc.counter_id,
            COUNT(*) OVER (PARTITION BY hc.counter_id ORDER BY ca.queue_number) as position_in_queue
        FROM counter_allocations ca
        JOIN hospital_counters hc ON ca.counter_id = hc.counter_id
        WHERE DATE(ca.assigned_time) = CURDATE()
        AND ca.status IN ('waiting', 'called', 'in_service')
        ORDER BY hc.counter_number, ca.queue_number ASC
    ");

    $queues_by_counter = [];
    if ($q_result) {
        while ($row = $q_result->fetch_assoc()) {
            $counter_num = $row['counter_number'];
            if (!isset($queues_by_counter[$counter_num])) {
                $queues_by_counter[$counter_num] = [];
            }
            
            // Only pass necessary fields
            $queues_by_counter[$counter_num][] = [
                'queue_number' => $row['queue_number'],
                'status' => $row['status'],
                'counter_id' => $row['counter_id'],
                'position' => $row['position_in_queue']
            ];
        }
    }
    
    $response['queues'] = $queues_by_counter;
    $response['success'] = true;
    
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
?>
