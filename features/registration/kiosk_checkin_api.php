            } else {
                // No appointment for today - add to general queue (use helper)
                $create = createQueueEntry($patient_id, $today, '', 'General', 'manual', 'walk_in', 0);
                if ($create['success']) {
                    $response['success'] = true;
                    $response['message'] = 'Walk-in check-in successful!';
                    $response['data'] = [
                        'patient_name' => $patient['pname'],
                        'token' => $create['token'],
                        'appointment_date' => $today,
                        'queue_type' => 'walk_in'
                    ];
                } else {
                    $response['message'] = 'Failed to create queue entry: ' . ($create['error'] ?? 'unknown');
                }
            }
            
            // Search by phone or QR
            $query = "
                SELECT p.pid, p.pname, p.ptel, p.pemail 
                FROM patient p 
                WHERE ";
            
            if (!empty($phone)) {
                $query .= "p.ptel = '" . $database->real_escape_string($phone) . "'";
            } else {
                // QR code format: HMS|PID:123|NAME:...
                preg_match('/PID:(\d+)/', $qr_code, $matches);
                if (!empty($matches[1])) {
                    $query .= "p.pid = " . (int)$matches[1];
                } else {
                    $response['message'] = 'Invalid QR code format';
                    break;
                }
            }
            
            $result = $database->query($query);
            if ($result && $result->num_rows > 0) {
                $patient = $result->fetch_assoc();
                $response['success'] = true;
                $response['data'] = $patient;
                $response['message'] = 'Patient found';
            } else {
                $response['message'] = 'Patient not found';
            }
            break;

        // Check in patient and update queue
        case 'check_in':
            $patient_id = (int)($_POST['patient_id'] ?? 0);
            
            if ($patient_id <= 0) {
                $response['message'] = 'Patient ID required';
                break;
            }
            
            // Get patient info
            $patient = $database->query("
                SELECT pname, ptel FROM patient WHERE pid = $patient_id
            ")->fetch_assoc();
            
            if (!$patient) {
                $response['message'] = 'Patient not found';
                break;
            }
            
            // Find queue entry for today
            $today = date('Y-m-d');
            $queue = $database->query("
                SELECT queue_id, status, token_number FROM queue_management 
                WHERE patient_id = $patient_id AND appointment_date = '$today' 
                ORDER BY created_at DESC LIMIT 1
            ")->fetch_assoc();
            
            if ($queue) {
                // Update queue status
                $update = $database->query("
                    UPDATE queue_management 
                    SET status = 'called', check_in_time = NOW() 
                    WHERE queue_id = " . $queue['queue_id']
                );
                
                $response['success'] = true;
                $response['message'] = 'Check-in successful!';
                $response['data'] = [
                    'patient_name' => $patient['pname'],
                    'token' => $queue['token_number'],
                    'appointment_date' => $today,
                    'queue_status' => 'called'
                ];
            } else {
                // No appointment for today - add to general queue
                $queue_num_result = $database->query("
                    SELECT MAX(queue_number) as max_q FROM queue_management 
                    WHERE appointment_date = '$today'
                ");
                $queue_row = $queue_num_result->fetch_assoc();
                $queue_num = ($queue_row['max_q'] ?? 0) + 1;
                $token = "WI-" . date('ymd') . "-" . str_pad($queue_num, 4, '0', STR_PAD_LEFT);
                
                // Create walk-in queue entry
                $insert = $database->prepare("
                    INSERT INTO queue_management 
                    (patient_id, queue_number, queue_type, registration_mode, appointment_date, 
                     token_number, status, check_in_time, department, priority)
                    VALUES (?, ?, 'walk_in', 'manual', ?, ?, 'called', NOW(), 'General', 0)
                ");
                
                if ($insert) {
                    $insert->bind_param("iiss", $patient_id, $queue_num, $today, $token);
                    $insert->execute();
                    
                    $response['success'] = true;
                    $response['message'] = 'Walk-in check-in successful!';
                    $response['data'] = [
                        'patient_name' => $patient['pname'],
                        'token' => $token,
                        'appointment_date' => $today,
                        'queue_type' => 'walk_in'
                    ];
                } else {
                    $response['message'] = 'Failed to create queue entry';
                }
            }
            break;

        // Get current queue status
        case 'get_status':
            $patient_id = (int)($_GET['patient_id'] ?? 0);
            $today = date('Y-m-d');
            
            $queue = $database->query("
                SELECT queue_id, token_number, status, queue_number, appointment_time 
                FROM queue_management 
                WHERE patient_id = $patient_id AND appointment_date = '$today' 
                ORDER BY created_at DESC LIMIT 1
            ")->fetch_assoc();
            
            if ($queue) {
                $response['success'] = true;
                $response['data'] = $queue;
            } else {
                $response['message'] = 'No queue entry found for today';
            }
            break;

        default:
            $response['message'] = 'Unknown action';
    }
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>

