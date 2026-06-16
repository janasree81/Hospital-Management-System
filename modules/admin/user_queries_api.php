<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] !== 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Get all queries from all users
if ($action === 'get_all') {
    $filter_role = $_GET['filter_role'] ?? '';
    $filter_status = $_GET['filter_status'] ?? '';
    $limit = intval($_GET['limit'] ?? 100);
    
    $query = "SELECT * FROM user_query_submissions WHERE 1=1";
    
    if ($filter_role && $filter_role !== 'all') {
        $filter_role = $database->real_escape_string($filter_role);
        $query .= " AND user_role = '$filter_role'";
    }
    
    if ($filter_status && $filter_status !== 'all') {
        $filter_status = $database->real_escape_string($filter_status);
        $query .= " AND status = '$filter_status'";
    }
    
    $query .= " ORDER BY submission_date DESC LIMIT $limit";
    
    $result = $database->query($query);
    $submissions = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // Get user name based on role
            switch($row['user_role']) {
                case 'patient':
                    $name_result = $database->query("SELECT pname FROM patient WHERE pid = " . $row['user_id']);
                    $user = $name_result ? $name_result->fetch_assoc()['pname'] : 'Unknown Patient';
                    break;
                case 'doctor':
                    $name_result = $database->query("SELECT docname FROM doctor WHERE docid = " . $row['user_id']);
                    $user = $name_result ? $name_result->fetch_assoc()['docname'] : 'Unknown Doctor';
                    break;
                case 'nurse':
                    $name_result = $database->query("SELECT name FROM nurse WHERE nid = " . $row['user_id']);
                    $user = $name_result ? $name_result->fetch_assoc()['name'] : 'Unknown Nurse';
                    break;
                default:
                    $user = 'Unknown';
            }
            
            $row['user_name'] = $user;
            $submissions[] = $row;
        }
    }
    
    echo json_encode([
        'success' => true,
        'submissions' => $submissions,
        'count' => count($submissions)
    ]);
    exit;
}

// Update submission status
if ($action === 'update_status') {
    $submission_id = intval($_POST['submission_id'] ?? 0);
    $status = $_POST['status'] ?? 'pending';
    $admin_notes = $_POST['admin_notes'] ?? '';
    
    $stmt = $database->prepare("
        UPDATE user_query_submissions 
        SET status = ?, admin_notes = ?, updated_at = NOW()
        WHERE submission_id = ?
    ");
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $database->error]);
        exit;
    }
    
    $stmt->bind_param('ssi', $status, $admin_notes, $submission_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Status updated successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update: ' . $stmt->error]);
    }
    exit;
}

// Get statistics
if ($action === 'stats') {
    $stats_result = $database->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
            SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed,
            SUM(CASE WHEN user_role = 'doctor' THEN 1 ELSE 0 END) as doctor_count,
            SUM(CASE WHEN user_role = 'nurse' THEN 1 ELSE 0 END) as nurse_count,
            SUM(CASE WHEN user_role = 'patient' THEN 1 ELSE 0 END) as patient_count
        FROM user_query_submissions
    ");
    
    $stats = $stats_result ? $stats_result->fetch_assoc() : [];
    
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action']);
?>


