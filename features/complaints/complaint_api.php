<?php
/**
 * Complaint Management API
 * Handles all complaint-related operations
 */

session_start();
include '../../system/config/connection.php';
/** @var mysqli $database */

include 'complaint_helpers.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    switch ($action) {
        // File a new complaint
        case 'file_complaint':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception("Invalid request method");
            }
            
            $patient_id = intval($_POST['patient_id'] ?? 0);
            $complaint_text = trim($_POST['complaint_text'] ?? '');
            $complaint_title = trim($_POST['complaint_title'] ?? '');
            $channel = $_POST['channel_source'] ?? 'web';
            
            // Validate
            $errors = validateComplaint([
                'patient_id' => $patient_id,
                'complaint_text' => $complaint_text,
                'complaint_title' => $complaint_title
            ]);
            
            if (!empty($errors)) {
                throw new Exception(implode(", ", $errors));
            }
            
            // AI Categorization
            $ai_result = categorizeComplaintAI($complaint_text, $database);
            $urgency_score = calculateUrgencyScore($complaint_text, $ai_result['priority'], $database);
            $priority_level = determinePriorityLevel($urgency_score);
            
            // Get category info
            $category_info = getCategoryInfo($ai_result['category'], $database);
            $category_id = $category_info['category_id'] ?? null;
            
            // Insert complaint
            $stmt = $database->prepare("
                INSERT INTO complaints 
                (patient_id, complaint_text, complaint_title, category_id, channel_source, 
                 priority, urgency_score, ai_category_confidence, ai_suggestions)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $suggestions = generateAISuggestions($complaint_text, $ai_result['category']);
            $stmt->bind_param(
                "ississdds",
                $patient_id,
                $complaint_text,
                $complaint_title,
                $category_id,
                $channel,
                $priority_level,
                $urgency_score,
                $ai_result['confidence'],
                $suggestions
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to create complaint: " . $database->error);
            }
            
            $complaint_id = $database->insert_id;
            
            // Create SLA record
            createSLARecord($complaint_id, $category_id, $database);
            
            // Auto-assign to staff
            autoAssignComplaint($complaint_id, $category_id, $priority_level, $database);
            
            // Log notification
            $notification_msg = "Your complaint has been filed and assigned for resolution.";
            logNotification($complaint_id, 'patient', $patient_id, 'filed', $notification_msg, $database);
            
            $response = [
                'success' => true,
                'message' => 'Complaint filed successfully',
                'complaint_id' => $complaint_id,
                'category' => $ai_result['category'],
                'confidence' => $ai_result['confidence'],
                'priority' => $priority_level,
                'urgency_score' => $urgency_score
            ];
            break;
        
        // Get complaint details
        case 'get_complaint':
            $complaint_id = intval($_GET['complaint_id'] ?? 0);
            
            $stmt = $database->prepare("
                SELECT c.*, cc.category_name, ca.expected_resolution_time
                FROM complaints c
                LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
                LEFT JOIN complaint_sla_monitoring ca ON c.complaint_id = ca.complaint_id
                WHERE c.complaint_id = ?
            ");
            $stmt->bind_param("i", $complaint_id);
            $stmt->execute();
            $complaint = $stmt->get_result()->fetch_assoc();
            
            if (!$complaint) {
                throw new Exception("Complaint not found");
            }
            
            // Get notes
            $notes_stmt = $database->prepare("
                SELECT * FROM complaint_notes 
                WHERE complaint_id = ? 
                ORDER BY created_at DESC
            ");
            $notes_stmt->bind_param("i", $complaint_id);
            $notes_stmt->execute();
            $notes = $notes_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            // Get escalations
            $escalation_stmt = $database->prepare("
                SELECT * FROM complaint_escalations 
                WHERE complaint_id = ? 
                ORDER BY escalation_date DESC
            ");
            $escalation_stmt->bind_param("i", $complaint_id);
            $escalation_stmt->execute();
            $escalations = $escalation_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            $response = [
                'success' => true,
                'complaint' => $complaint,
                'notes' => $notes,
                'escalations' => $escalations
            ];
            break;
        
        // Add note to complaint
        case 'add_note':
            $complaint_id = intval($_POST['complaint_id'] ?? 0);
            $note_text = trim($_POST['note_text'] ?? '');
            $staff_id = intval($_POST['staff_id'] ?? 1);
            $note_type = $_POST['note_type'] ?? 'internal';
            
            if (empty($note_text)) {
                throw new Exception("Note text is required");
            }
            
            $stmt = $database->prepare("
                INSERT INTO complaint_notes (complaint_id, staff_id, note_text, note_type)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("iiss", $complaint_id, $staff_id, $note_text, $note_type);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to add note");
            }
            
            // Update SLA if first response
            $sla_update = $database->prepare("
                UPDATE complaint_sla_monitoring 
                SET actual_response_time = NOW(), response_sla_met = 1
                WHERE complaint_id = ? AND actual_response_time IS NULL
            ");
            $sla_update->bind_param("i", $complaint_id);
            $sla_update->execute();
            
            $response = ['success' => true, 'message' => 'Note added successfully'];
            break;
        
        // Update complaint status
        case 'update_status':
            $complaint_id = intval($_POST['complaint_id'] ?? 0);
            $new_status = $_POST['status'] ?? '';
            $staff_id = intval($_POST['staff_id'] ?? 1);
            
            if (!in_array($new_status, ['new', 'in_progress', 'resolved', 'closed', 'escalated'])) {
                throw new Exception("Invalid status");
            }
            
            updateComplaintStatus($complaint_id, $new_status, $database, $staff_id);
            
            // If resolving, update SLA
            if ($new_status === 'resolved') {
                $sla_update = $database->prepare("
                    UPDATE complaint_sla_monitoring 
                    SET actual_resolution_time = NOW()
                    WHERE complaint_id = ?
                ");
                $sla_update->bind_param("i", $complaint_id);
                $sla_update->execute();
                
                // Update complaint resolved_date
                $update = $database->prepare("
                    UPDATE complaints SET resolved_date = NOW() WHERE complaint_id = ?
                ");
                $update->bind_param("i", $complaint_id);
                $update->execute();
            }
            
            $response = ['success' => true, 'message' => 'Status updated successfully'];
            break;
        
        // Escalate complaint
        case 'escalate':
            $complaint_id = intval($_POST['complaint_id'] ?? 0);
            $reason = trim($_POST['escalation_reason'] ?? '');
            $staff_id = intval($_POST['staff_id'] ?? 1);
            
            if (empty($reason)) {
                throw new Exception("Escalation reason is required");
            }
            
            // Get current escalation level
            $level_stmt = $database->prepare("
                SELECT COUNT(*) as count FROM complaint_escalations WHERE complaint_id = ?
            ");
            $level_stmt->bind_param("i", $complaint_id);
            $level_stmt->execute();
            $level_result = $level_stmt->get_result()->fetch_assoc();
            $next_level = ($level_result['count'] + 1);
            
            // Create escalation
            $escalate_stmt = $database->prepare("
                INSERT INTO complaint_escalations 
                (complaint_id, escalation_level, escalated_from, escalation_reason)
                VALUES (?, ?, ?, ?)
            ");
            $escalate_stmt->bind_param("iis", $complaint_id, $next_level, $staff_id, $reason);
            
            if (!$escalate_stmt->execute()) {
                throw new Exception("Failed to escalate complaint");
            }
            
            // Update complaint status
            $update = $database->prepare("UPDATE complaints SET status = 'escalated' WHERE complaint_id = ?");
            $update->bind_param("i", $complaint_id);
            $update->execute();
            
            $response = [
                'success' => true,
                'message' => 'Complaint escalated',
                'escalation_level' => $next_level
            ];
            break;
        
        // Get staff pending complaints
        case 'get_pending':
            $staff_id = intval($_POST['staff_id'] ?? $_SESSION['nid'] ?? 0);
            
            $complaints = getStaffPendingComplaints($staff_id, $database);
            $response = [
                'success' => true,
                'complaints' => $complaints,
                'count' => count($complaints)
            ];
            break;
        
        // Get analytics
        case 'get_analytics':
            $start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
            $end_date = $_GET['end_date'] ?? date('Y-m-d');
            
            $analytics = getComplaintAnalytics($start_date, $end_date, $database);
            
            // Get SLA compliance
            $sla_stmt = $database->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN response_sla_met = 1 THEN 1 ELSE 0 END) as response_met,
                    SUM(CASE WHEN resolution_sla_met = 1 THEN 1 ELSE 0 END) as resolution_met
                FROM complaint_sla_monitoring
                WHERE DATE(created_at) BETWEEN ? AND ?
            ");
            $sla_stmt->bind_param("ss", $start_date, $end_date);
            $sla_stmt->execute();
            $sla_data = $sla_stmt->get_result()->fetch_assoc();
            
            $response = [
                'success' => true,
                'analytics' => $analytics,
                'sla_compliance' => [
                    'response_rate' => $sla_data['total'] > 0 ? round(($sla_data['response_met'] / $sla_data['total']) * 100) : 0,
                    'resolution_rate' => $sla_data['total'] > 0 ? round(($sla_data['resolution_met'] / $sla_data['total']) * 100) : 0
                ]
            ];
            break;
        
        // Get all complaints (admin view)
        case 'get_all_complaints':
            $status = $_GET['status'] ?? '';
            $priority = $_GET['priority'] ?? '';
            $category = $_GET['category'] ?? '';
            $page = intval($_GET['page'] ?? 1);
            $limit = 20;
            $offset = ($page - 1) * $limit;
            
            $where = "WHERE 1=1";
            if (!empty($status)) {
                $where .= " AND c.status = '" . $database->real_escape_string($status) . "'";
            }
            if (!empty($priority)) {
                $where .= " AND c.priority = '" . $database->real_escape_string($priority) . "'";
            }
            if (!empty($category)) {
                $where .= " AND cc.category_name = '" . $database->real_escape_string($category) . "'";
            }
            
            $result = $database->query("
                SELECT c.*, cc.category_name, p.pname, ca.staff_id
                FROM complaints c
                LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
                LEFT JOIN patient p ON c.patient_id = p.pid
                LEFT JOIN complaint_assignments ca ON c.complaint_id = ca.complaint_id
                $where
                ORDER BY c.urgency_score DESC, c.complaint_date DESC
                LIMIT $offset, $limit
            ");
            
            $complaints = $result->fetch_all(MYSQLI_ASSOC);
            
            // Get total count
            $count_result = $database->query("
                SELECT COUNT(*) as total FROM complaints c
                LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
                $where
            ");
            $count = $count_result->fetch_assoc()['total'];
            
            $response = [
                'success' => true,
                'complaints' => $complaints,
                'total' => $count,
                'page' => $page,
                'total_pages' => ceil($count / $limit)
            ];
            break;
        
        // Rate complaint resolution
        case 'rate_complaint':
            $complaint_id = intval($_POST['complaint_id'] ?? 0);
            $rating = intval($_POST['rating'] ?? 0);
            $feedback = trim($_POST['feedback'] ?? '');
            
            if ($rating < 1 || $rating > 5) {
                throw new Exception("Rating must be between 1 and 5");
            }
            
            $stmt = $database->prepare("
                UPDATE complaints 
                SET patient_satisfaction_rating = ?, feedback = ?, status = 'closed'
                WHERE complaint_id = ?
            ");
            $stmt->bind_param("isi", $rating, $feedback, $complaint_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to rate complaint");
            }
            
            $response = ['success' => true, 'message' => 'Rating submitted successfully'];
            break;
        
        default:
            throw new Exception("Invalid action: $action");
    }
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
    http_response_code(400);
}

echo json_encode($response);
?>
