<?php
/**
 * Offline Registration & Sync Handler
 * Handles offline patient registration with local caching and sync when online
 */

session_start();

// Public API - No authentication required for offline registrations
// (authentication handled via device token if needed)

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */
// registration helpers (createQueueEntry, etc.)
include __DIR__ . '/registration_helpers.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

// Check database connection
if (!isset($database) || !$database || $database->connect_error) {
    $response['success'] = false;
    $response['message'] = 'Database connection failed: ' . ($database->connect_error ?? 'Connection not initialized');
    http_response_code(500);
    echo json_encode($response);
    exit;
}

try {
    switch ($action) {
        // Save registration data for offline use
        case 'save_offline':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data) {
                $response['success'] = false;
                $response['message'] = 'Invalid JSON data received';
                http_response_code(400);
                break;
            }
            
            $device_id = $data['device_id'] ?? uniqid('device_');
            
            $stmt = $database->prepare("
                INSERT INTO appointment_registrations 
                (patient_id, first_name, last_name, email, phone_number, date_of_birth, gender, 
                 appointment_date, appointment_time, department, appointment_reason, 
                 registration_mode, registration_status, sync_status)
                VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'offline', 'registered', 'pending')
            ");
            
            if (!$stmt) {
                $response['success'] = false;
                $response['message'] = 'Database prepare error: ' . $database->error;
                break;
            }
            
            $stmt->bind_param("ssssssssss",
                $data['first_name'],
                $data['last_name'],
                $data['email'],
                $data['phone_number'],
                $data['date_of_birth'],
                $data['gender'],
                $data['appointment_date'],
                $data['appointment_time'],
                $data['department'],
                $data['appointment_reason']
            );
            
            if ($stmt->execute()) {
                $reg_id = $database->insert_id;
                $appointment_date = $data['appointment_date'];
                
                // AUTO: Create patient record from kiosk registration (Option B - Workflow Integration)
                // Check if patient email already exists
                $patient_check = $database->prepare("SELECT pid FROM patient WHERE pemail = ?");
                if ($patient_check) {
                    $patient_check->bind_param("s", $data['email']);
                    $patient_check->execute();
                    $existing = $patient_check->get_result()->fetch_assoc();
                    $patient_id = $existing['pid'] ?? null;
                } else {
                    $patient_id = null;
                }
                
                // If no existing patient, create one
                if (!$patient_id) {
                    // Generate a temporary password for kiosk registration
                    $temp_password = 'Kiosk' . substr(md5(microtime()), 0, 10);
                    $patient_stmt = $database->prepare("
                        INSERT INTO patient (pemail, pname, ppassword, ptel, pdob, paddress, pstatus)
                        VALUES (?, ?, ?, ?, ?, ?, 1)
                    ");
                    
                    if ($patient_stmt) {
                        $full_name = $data['first_name'] . ' ' . $data['last_name'];
                        $patient_stmt->bind_param("ssssss", 
                            $data['email'],
                            $full_name,
                            $temp_password,
                            $data['phone_number'],
                            $data['date_of_birth'],
                            $data['address']
                        );
                        
                        if ($patient_stmt->execute()) {
                            $patient_id = $database->insert_id;
                            // Create webuser for kiosk patient
                            $webuser_stmt = $database->prepare("INSERT INTO webuser (email, usertype) VALUES (?, 'p')");
                            if ($webuser_stmt) {
                                $webuser_stmt->bind_param("s", $data['email']);
                                $webuser_stmt->execute();
                            }
                            error_log("[KIOSK] Patient record created - PID: $patient_id from kiosk registration");
                        }
                    }
                }
                
                // Update appointment_registrations with patient_id
                if ($patient_id) {
                    $update_ar = $database->prepare("UPDATE appointment_registrations SET patient_id = ? WHERE reg_id = ?");
                    if ($update_ar) {
                        $update_ar->bind_param("ii", $patient_id, $reg_id);
                        $update_ar->execute();
                    }
                }
                
                // Generate token
                $queue_result = $database->query("
                    SELECT COALESCE(MAX(queue_number), 0) as max_q FROM queue_management 
                    WHERE appointment_date = '$appointment_date'
                ");
                $queue_row = $queue_result->fetch_assoc();
                $queue_num = $queue_row['max_q'] + 1;
                $token = "APT-" . str_replace('-', '', $appointment_date) . "-" . str_pad($queue_num, 4, '0', STR_PAD_LEFT);
                
                // Create queue entry WITH patient_id now available
                $queue_stmt = $database->prepare("
                    INSERT INTO queue_management 
                    (patient_id, queue_number, queue_type, registration_mode, appointment_date, appointment_time, token_number, status, department)
                    VALUES (?, ?, 'appointment', 'kiosk', ?, ?, ?, 'waiting', ?)
                ");
                if ($queue_stmt) {
                    $queue_stmt->bind_param("iissss", $patient_id, $queue_num, $appointment_date, $data['appointment_time'], $token, $data['department']);
                    $queue_stmt->execute();
                    error_log("[KIOSK] Queue entry created - PID: $patient_id, Token: $token");
                }
                    // Create queue entry WITH patient_id now available
                    if (false) {
                        $queue_stmt = $database->prepare("
                            INSERT INTO queue_management 
                            (patient_id, queue_number, queue_type, registration_mode, appointment_date, appointment_time, token_number, status, department)
                            VALUES (?, ?, 'appointment', 'kiosk', ?, ?, ?, 'waiting', ?)
                        ");
                        if ($queue_stmt) {
                            $queue_stmt->bind_param("iissss", $patient_id, $queue_num, $appointment_date, $data['appointment_time'], $token, $data['department']);
                            $queue_stmt->execute();
                            error_log("[KIOSK] Queue entry created - PID: $patient_id, Token: $token");
                        }
                    }
                
                // Attempt to create queue entry (robust helper)
                if ($patient_id) {
                    $create = createQueueEntry($patient_id, $appointment_date, $data['appointment_time'], $data['department'], 'kiosk', 'appointment');
                    if ($create['success']) {
                        $queue_num = $create['queue_number'];
                        $token = $create['token'];
                        error_log("[KIOSK] Queue entry created - PID: $patient_id, Token: $token (via helper)");
                    } else {
                        error_log("[KIOSK] createQueueEntry failed: " . ($create['error'] ?? 'unknown'));
                    }
                }

                $response['success'] = true;
                $response['message'] = 'Registration saved successfully';
                $response['reg_id'] = $reg_id;
                $response['patient_id'] = $patient_id;
                $response['token'] = $token;
                $response['device_id'] = $device_id;
                $response['appointment_date'] = $data['appointment_date'];
                $response['appointment_time'] = $data['appointment_time'];
            } else {
                $response['success'] = false;
                $response['message'] = 'Failed to save registration: ' . $stmt->error;
            }
            break;

        // Get pending offline registrations for sync
        case 'get_pending_sync':
            $result = $database->query("
                SELECT * FROM appointment_registrations 
                WHERE sync_status = 'pending' 
                ORDER BY created_at ASC 
                LIMIT 100
            ");
            
            $pending = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $pending[] = $row;
                }
            }
            
            $response['success'] = true;
            $response['data'] = $pending;
            $response['count'] = count($pending);
            break;

        // Sync offline registrations to server
        case 'sync_registrations':
            $data = json_decode(file_get_contents('php://input'), true);
            $registrations = $data['registrations'] ?? [];
            $device_id = $data['device_id'] ?? 'unknown';
            
            $synced_count = 0;
            $failed_count = 0;
            $errors = [];
            
            foreach ($registrations as $reg) {
                // Re-fetch from database to get latest data
                $check = $database->prepare("SELECT pid FROM patient WHERE pemail = ? OR ptel = ?");
                if (!$check) {
                    $failed_count++;
                    $errors[] = "Database error checking patient";
                    continue;
                }
                $check->bind_param("ss", $reg['email'], $reg['phone_number']);
                $check->execute();
                $patient = $check->get_result()->fetch_assoc();
                
                if ($patient) {
                    // Update existing patient
                    $update = $database->prepare("
                        UPDATE appointment_registrations 
                        SET patient_id = ?, sync_status = 'synced', last_sync_time = NOW(), sync_attempts = sync_attempts + 1
                        WHERE reg_id = ?
                    ");
                    if (!$update) {
                        $failed_count++;
                        $errors[] = "Database error updating registration";
                        continue;
                    }
                    $patient_id = $patient['pid'];
                    $update->bind_param("ii", $patient_id, $reg['reg_id']);
                    
                    if ($update->execute()) {
                        // Create queue entry using helper to avoid duplicate queue_number errors
                        $create = createQueueEntry($patient_id, $reg['appointment_date'], $reg['appointment_time'], $reg['department'], 'offline', 'appointment');
                        if ($create['success']) {
                            $synced_count++;
                            continue;
                        } else {
                            // Fall through to legacy insertion attempt (will be skipped) and record error
                            $errors[] = "createQueueEntry failed: " . ($create['error'] ?? 'unknown');
                        }
                        // Create queue entry
                        $queue_num = $database->query("
                            SELECT COALESCE(MAX(queue_number), 0) + 1 as next_q 
                            FROM queue_management 
                            WHERE appointment_date = '{$reg['appointment_date']}'
                        ")->fetch_assoc()['next_q'];
                        
                        $token = "APT-" . date('Ymd') . "-" . str_pad($queue_num, 4, '0', STR_PAD_LEFT);
                        
                        $queue = $database->prepare("
                            INSERT INTO queue_management 
                            (patient_id, queue_number, queue_type, registration_mode, appointment_date, appointment_time, token_number, status, department)
                            VALUES (?, ?, 'appointment', 'offline', ?, ?, ?, 'waiting', ?)
                        ");
                        if (!$queue) {
                            $failed_count++;
                            $errors[] = "Database error creating queue entry";
                            continue;
                        }
                        $queue->bind_param("iissss", $patient_id, $queue_num, $reg['appointment_date'], $reg['appointment_time'], $token, $reg['department']);
                        
                        if ($queue->execute()) {
                            $synced_count++;
                        } else {
                            $failed_count++;
                            $errors[] = "Queue creation failed for reg_id: {$reg['reg_id']}";
                        }
                    }
                } else {
                    $failed_count++;
                    $errors[] = "Patient not found for registration: {$reg['phone_number']}";
                }
            }
            
            // Log sync operation
            $sync_log = $database->prepare("
                INSERT INTO offline_sync_log 
                (device_id, data_type, record_count, sync_status, synced_records, conflicted_records, sync_time_ms)
                VALUES (?, 'registrations', ?, ?, ?, ?, ?)
            ");
            $data_type = 'registrations';
            $record_count = count($registrations);
            $sync_status = ($failed_count === 0) ? 'success' : 'partial';
            $time_ms = 0;
            
            $sync_log->bind_param("siisii", $device_id, $record_count, $sync_status, $synced_count, $failed_count, $time_ms);
            $sync_log->execute();
            
            $response['success'] = ($failed_count === 0);
            $response['message'] = "Synced: $synced_count, Failed: $failed_count";
            $response['synced'] = $synced_count;
            $response['failed'] = $failed_count;
            $response['errors'] = $errors;
            break;

        // Get sync status
        case 'sync_status':
            $device_id_param = $_GET['device_id'] ?? 'unknown';
            $stmt = $database->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN synced_records = record_count THEN 1 ELSE 0 END) as successful,
                    SUM(CASE WHEN synced_records < record_count THEN 1 ELSE 0 END) as partial,
                    MAX(created_at) as last_sync
                FROM offline_sync_log
                WHERE device_id = ?
                AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            if ($stmt) {
                $stmt->bind_param("s", $device_id_param);
                $stmt->execute();
                $status = $stmt->get_result()->fetch_assoc();
                $response['success'] = true;
                $response['data'] = $status;
            } else {
                $response['success'] = false;
                $response['message'] = 'Database error';
            }
            break;

        default:
            $response['message'] = 'Unknown action';
    }
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);

