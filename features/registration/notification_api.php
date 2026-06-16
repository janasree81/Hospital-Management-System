<?php
/**
 * Appointment Reminder & Notification System
 * Handles SMS, Email, and App notifications
 */

session_start();

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

class NotificationService {
    private $database;
    
    public function __construct($db) {
        $this->database = $db;
    }
    
    /**
     * Send appointment reminder
     */
    public function sendReminder($registration_id, $patient_id, $reminder_type = 'sms') {
        $registration = $this->database->query("
            SELECT ar.*, p.pname, p.pemail, p.ptel, d.docname
            FROM appointment_registrations ar
            LEFT JOIN patient p ON ar.patient_id = p.pid
            LEFT JOIN doctor d ON ar.doctor_preference = d.docid
            WHERE ar.reg_id = $registration_id
        ")->fetch_assoc();
        
        if (!$registration) {
            return false;
        }
        
        $message = $this->buildReminderMessage($registration);
        $sent = false;
        
        switch ($reminder_type) {
            case 'sms':
                $sent = $this->sendSMS($registration['ptel'], $message['sms']);
                break;
            case 'email':
                $sent = $this->sendEmail($registration['pemail'], $message['email_subject'], $message['email_body']);
                break;
            case 'app_notification':
                $sent = $this->sendAppNotification($patient_id, $message['app']);
                break;
        }
        
        // Log the reminder
        $this->logReminder($registration_id, $patient_id, $reminder_type, $sent);
        
        return $sent;
    }
    
    /**
     * Build reminder message in multiple formats
     */
    private function buildReminderMessage($reg) {
        $date = date('d/m/Y', strtotime($reg['appointment_date']));
        $time = date('h:i A', strtotime($reg['appointment_time']));
        
        return [
            'sms' => "Reminder: Your appointment is on $date at $time with Dr. {$reg['docname']}. Please arrive 10 minutes early.",
            'email_subject' => 'Appointment Reminder - ' . $date . ' at ' . $time,
            'email_body' => "
                <html>
                <body style='font-family: Arial, sans-serif;'>
                    <h2>Appointment Reminder</h2>
                    <p>Dear {$reg['first_name']},</p>
                    <p>This is a reminder of your upcoming appointment:</p>
                    <p><strong>Date:</strong> $date<br>
                    <strong>Time:</strong> $time<br>
                    <strong>Department:</strong> {$reg['department']}<br>
                    <strong>Doctor:</strong> Dr. {$reg['docname']}</p>
                    <p>Please arrive 10 minutes before your appointment time. Bring your ID and any relevant medical records.</p>
                    <p>Thank you!</p>
                </body>
                </html>
            ",
            'app' => "Your appointment with Dr. {$reg['docname']} is scheduled for $date at $time"
        ];
    }
    
    /**
     * Send SMS notification
     */
    private function sendSMS($phone, $message) {
        // Integration with SMS gateway (Twilio, AWS SNS, etc.)
        // For now, we'll just log it
        $log_stmt = $this->database->prepare("
            INSERT INTO appointment_reminders (reminder_type, status, delivery_status)
            VALUES ('sms', 'sent', ?)
        ");
        $delivery_status = 'SMS sent to ' . substr($phone, -4);
        $log_stmt->bind_param("s", $delivery_status);
        return $log_stmt->execute();
    }
    
    /**
     * Send email notification
     */
    private function sendEmail($email, $subject, $body) {
        // In production, use PHPMailer or similar
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: appointments@hospital.local\r\n";
        
        // For testing, just return true
        // In production: return mail($email, $subject, $body, $headers);
        return true;
    }
    
    /**
     * Send app notification (in-app message)
     */
    private function sendAppNotification($patient_id, $message) {
        // Store notification in database for app to retrieve
        $stmt = $this->database->prepare("
            INSERT INTO appointment_reminders (patient_id, reminder_type, status)
            VALUES (?, 'app_notification', 'delivered')
        ");
        $stmt->bind_param("i", $patient_id);
        return $stmt->execute();
    }
    
    /**
     * Log reminder in database
     */
    private function logReminder($registration_id, $patient_id, $reminder_type, $sent) {
        $status = $sent ? 'sent' : 'failed';
        $stmt = $this->database->prepare("
            INSERT INTO appointment_reminders 
            (registration_id, patient_id, reminder_type, status, delivery_time)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iiss", $registration_id, $patient_id, $reminder_type, $status);
        return $stmt->execute();
    }
    
    /**
     * Schedule reminders for upcoming appointments
     */
    public function scheduleReminders() {
        $reminders_config = $this->database->query("
            SELECT s.sms_reminder_minutes, s.send_sms_reminder, s.send_email_reminder
            FROM queue_settings s
            LIMIT 1
        ")->fetch_assoc();
        
        $minutes_before = $reminders_config['sms_reminder_minutes'] ?? 15;
        
        // Get appointments that need reminders
        $pending_appointments = $this->database->query("
            SELECT ar.reg_id, ar.patient_id, ar.appointment_date, ar.appointment_time
            FROM appointment_registrations ar
            WHERE ar.registration_status = 'confirmed'
            AND DATE_ADD(CONCAT(ar.appointment_date, ' ', ar.appointment_time), INTERVAL -$minutes_before MINUTE) <= NOW()
            AND ar.reg_id NOT IN (
                SELECT registration_id FROM appointment_reminders 
                WHERE reminder_type = 'sms' AND status IN ('sent', 'delivered')
            )
            AND ar.appointment_date >= CURDATE()
        ");
        
        $sent_count = 0;
        while ($appointment = $pending_appointments->fetch_assoc()) {
            if ($reminders_config['send_sms_reminder']) {
                $this->sendReminder($appointment['reg_id'], $appointment['patient_id'], 'sms');
                $sent_count++;
            }
            if ($reminders_config['send_email_reminder']) {
                $this->sendReminder($appointment['reg_id'], $appointment['patient_id'], 'email');
                $sent_count++;
            }
        }
        
        return $sent_count;
    }
    
    /**
     * Get reminder statistics
     */
    public function getReminderStats($date_range = '7 days') {
        $stats = $this->database->query("
            SELECT 
                reminder_type,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
            FROM appointment_reminders
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL $date_range)
            GROUP BY reminder_type
        ");
        
        $results = [];
        while ($row = $stats->fetch_assoc()) {
            $results[] = $row;
        }
        
        return $results;
    }
}

// Initialize service
$notificationService = new NotificationService($database);

try {
    switch ($action) {
        // Send manual reminder
        case 'send_reminder':
            $registration_id = $_POST['registration_id'];
            $patient_id = $_POST['patient_id'];
            $reminder_type = $_POST['reminder_type'] ?? 'sms';
            
            $sent = $notificationService->sendReminder($registration_id, $patient_id, $reminder_type);
            $response['success'] = $sent;
            $response['message'] = $sent ? "Reminder sent via $reminder_type" : "Failed to send reminder";
            break;
        
        // Schedule all pending reminders
        case 'schedule_all':
            $count = $notificationService->scheduleReminders();
            $response['success'] = true;
            $response['message'] = "$count reminders scheduled";
            $response['count'] = $count;
            break;
        
        // Get reminder statistics
        case 'stats':
            $date_range = $_GET['range'] ?? '7 days';
            $stats = $notificationService->getReminderStats($date_range);
            $response['success'] = true;
            $response['data'] = $stats;
            break;
        
        // Get pending reminders
        case 'get_pending':
            $pending = $database->query("
                SELECT ar.*, p.pname
                FROM appointment_registrations ar
                LEFT JOIN patient p ON ar.patient_id = p.pid
                WHERE ar.registration_status = 'confirmed'
                AND ar.appointment_date >= CURDATE()
                AND ar.reg_id NOT IN (
                    SELECT registration_id FROM appointment_reminders 
                    WHERE reminder_type = 'sms'
                )
                LIMIT 50
            ");
            
            $data = [];
            while ($row = $pending->fetch_assoc()) {
                $data[] = $row;
            }
            
            $response['success'] = true;
            $response['data'] = $data;
            $response['count'] = count($data);
            break;
        
        // Update reminder status
        case 'update_status':
            $reminder_id = $_POST['reminder_id'];
            $new_status = $_POST['status'];
            
            $update = $database->prepare("
                UPDATE appointment_reminders 
                SET status = ? 
                WHERE reminder_id = ?
            ");
            $update->bind_param("si", $new_status, $reminder_id);
            
            if ($update->execute()) {
                $response['success'] = true;
                $response['message'] = 'Reminder status updated';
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

