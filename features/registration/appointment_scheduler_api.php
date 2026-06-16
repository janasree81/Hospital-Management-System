<?php
/**
 * Appointment Scheduler - Slot Management & Availability
 */

session_start();

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    switch ($action) {
        // Get available slots for a doctor/date
        case 'get_available_slots':
            $doctor_id = $_GET['doctor_id'] ?? null;
            $date = $_GET['date'] ?? date('Y-m-d');
            $duration = $_GET['duration'] ?? 30;
            
            $where = "WHERE appointment_date >= '$date' AND slot_status = 'available' AND current_booking < max_patients";
            if ($doctor_id) {
                $where .= " AND doctor_id = $doctor_id";
            }
            
            $slots = $database->query("
                SELECT 
                    slot_id, doctor_id, appointment_date, appointment_time, 
                    duration_minutes, max_patients, current_booking,
                    (max_patients - current_booking) as available_seats
                FROM appointment_slots
                $where
                ORDER BY appointment_date ASC, appointment_time ASC
                LIMIT 100
            ");
            
            $available = [];
            while ($row = $slots->fetch_assoc()) {
                $available[] = $row;
            }
            
            $response['success'] = true;
            $response['data'] = $available;
            $response['count'] = count($available);
            break;

        // Create appointment slots for a doctor
        case 'create_slots':
            $doctor_id = $_POST['doctor_id'];
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $time_slots = $_POST['time_slots'] ?? ['09:00', '10:00', '11:00', '14:00', '15:00', '16:00'];
            $duration = $_POST['duration'] ?? 30;
            $max_patients = $_POST['max_patients'] ?? 1;
            
            $created_count = 0;
            $current_date = new DateTime($start_date);
            $end = new DateTime($end_date);
            
            while ($current_date <= $end) {
                // Skip weekends
                if ($current_date->format('N') < 6) {
                    foreach ($time_slots as $time) {
                        $check = $database->prepare("
                            SELECT slot_id FROM appointment_slots 
                            WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?
                        ");
                        $date_str = $current_date->format('Y-m-d');
                        $check->bind_param("iss", $doctor_id, $date_str, $time);
                        $check->execute();
                        
                        if ($check->get_result()->num_rows === 0) {
                            $insert = $database->prepare("
                                INSERT INTO appointment_slots 
                                (doctor_id, appointment_date, appointment_time, duration_minutes, max_patients, slot_status)
                                VALUES (?, ?, ?, ?, ?, 'available')
                            ");
                            $insert->bind_param("issii", $doctor_id, $date_str, $time, $duration, $max_patients);
                            if ($insert->execute()) {
                                $created_count++;
                            }
                        }
                    }
                }
                $current_date->add(new DateInterval('P1D'));
            }
            
            $response['success'] = true;
            $response['message'] = "Created $created_count appointment slots";
            $response['slots_created'] = $created_count;
            break;

        // Get doctor schedule
        case 'get_doctor_schedule':
            $doctor_id = $_GET['doctor_id'];
            $date = $_GET['date'] ?? date('Y-m-d');
            
            $schedule = $database->query("
                SELECT * FROM appointment_slots
                WHERE doctor_id = $doctor_id 
                AND appointment_date = '$date'
                ORDER BY appointment_time ASC
            ");
            
            $slots = [];
            while ($row = $schedule->fetch_assoc()) {
                $slots[] = $row;
            }
            
            $response['success'] = true;
            $response['data'] = $slots;
            break;

        // Book a slot
        case 'book_slot':
            $slot_id = $_POST['slot_id'];
            $patient_id = $_POST['patient_id'];
            
            // Check if slot is still available
            $slot = $database->query("
                SELECT * FROM appointment_slots WHERE slot_id = $slot_id
            ")->fetch_assoc();
            
            if ($slot && $slot['current_booking'] < $slot['max_patients']) {
                $update = $database->prepare("
                    UPDATE appointment_slots 
                    SET current_booking = current_booking + 1 
                    WHERE slot_id = ?
                ");
                $update->bind_param("i", $slot_id);
                
                if ($update->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Slot booked successfully';
                    $response['slot'] = $slot;
                } else {
                    $response['message'] = 'Failed to book slot';
                }
            } else {
                $response['message'] = 'Slot is not available';
            }
            break;

        // Get slot availability heatmap (for visual display)
        case 'get_availability_heatmap':
            $doctor_id = $_GET['doctor_id'];
            $month = $_GET['month'] ?? date('Y-m');
            
            $heatmap = $database->query("
                SELECT 
                    DATE(appointment_date) as date,
                    COUNT(*) as total_slots,
                    SUM(max_patients - current_booking) as available_slots,
                    SUM(CASE WHEN current_booking >= max_patients THEN 1 ELSE 0 END) as fully_booked
                FROM appointment_slots
                WHERE doctor_id = $doctor_id 
                AND DATE_FORMAT(appointment_date, '%Y-%m') = '$month'
                AND slot_status = 'available'
                GROUP BY DATE(appointment_date)
                ORDER BY appointment_date ASC
            ");
            
            $availability = [];
            while ($row = $heatmap->fetch_assoc()) {
                $availability[$row['date']] = $row;
            }
            
            $response['success'] = true;
            $response['data'] = $availability;
            break;

        // Cancel a slot
        case 'cancel_slot':
            $slot_id = $_POST['slot_id'];
            
            $update = $database->prepare("
                UPDATE appointment_slots 
                SET slot_status = 'cancelled'
                WHERE slot_id = ?
            ");
            $update->bind_param("i", $slot_id);
            
            if ($update->execute()) {
                $response['success'] = true;
                $response['message'] = 'Slot cancelled successfully';
            }
            break;

        // Get peak hours
        case 'get_peak_hours':
            $date = $_GET['date'] ?? date('Y-m-d');
            $department = $_GET['department'] ?? '';
            
            $where = "WHERE DATE(q.appointment_time) >= DATE('$date') - INTERVAL 7 DAY";
            if ($department) {
                $where .= " AND q.department = '$department'";
            }
            
            $peak = $database->query("
                SELECT 
                    HOUR(q.appointment_time) as hour,
                    COUNT(*) as appointment_count,
                    AVG(TIMESTAMPDIFF(MINUTE, q.call_time, q.completion_time)) as avg_duration
                FROM queue_management q
                $where
                GROUP BY HOUR(q.appointment_time)
                ORDER BY appointment_count DESC
            ");
            
            $hours = [];
            while ($row = $peak->fetch_assoc()) {
                $hours[] = $row;
            }
            
            $response['success'] = true;
            $response['data'] = $hours;
            break;

        // Get recommended appointment times
        case 'get_recommended_times':
            $doctor_id = $_GET['doctor_id'];
            $date = $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));
            
            $recommended = $database->query("
                SELECT 
                    appointment_time,
                    (max_patients - current_booking) as available,
                    max_patients,
                    current_booking
                FROM appointment_slots
                WHERE doctor_id = $doctor_id 
                AND appointment_date = '$date'
                AND slot_status = 'available'
                AND current_booking < max_patients
                ORDER BY appointment_time ASC
            ");
            
            $times = [];
            while ($row = $recommended->fetch_assoc()) {
                $times[] = $row;
            }
            
            $response['success'] = true;
            $response['recommended_times'] = $times;
            break;

        default:
            $response['message'] = 'Unknown action';
    }
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);

