<?php
/**
 * User Query Submission API
 * Handles query submissions from patients, doctors, and nurses
 */

session_start();
include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

header('Content-Type: application/json');

// Check if user is authenticated
if (!isset($_SESSION['email'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

// Define user role and ID
$user_role = $_SESSION['usertype'] ?? null;
$user_id = null;

// Map user role to ID
if ($user_role === 'p') {
    $user_role = 'patient';
    $user_id = $_SESSION['pid'] ?? null;
} elseif ($user_role === 'd') {
    $user_role = 'doctor';
    $user_id = $_SESSION['docid'] ?? null;
} elseif ($user_role === 'n') {
    $user_role = 'nurse';
    $user_id = $_SESSION['nid'] ?? $_SESSION['nurseid'] ?? null;
} elseif ($user_role === 'a') {
    $user_role = 'admin';
    $user_id = $_SESSION['admin_id'] ?? null;
} else {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid user role']);
    exit;
}

if (!$user_id) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'User ID not found']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ============= SUBMIT NEW QUERY =============
if ($action === 'submit') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? 'Other');
    $priority = $_POST['priority'] ?? 'medium';
    $query_type = $_POST['query_type'] ?? 'complaint';

    if (!$title || !$description) {
        echo json_encode(['success' => false, 'message' => 'Title and description required']);
        exit;
    }

    // Insert the query submission
    $stmt = $database->prepare("
        INSERT INTO user_query_submissions 
        (user_id, user_role, query_title, query_description, category, priority, query_type, submission_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $database->error]);
        exit;
    }
    
    $stmt->bind_param('issssss', $user_id, $user_role, $title, $description, $category, $priority, $query_type);
    
    if ($stmt->execute()) {
        $submission_id = $database->insert_id;
        echo json_encode([
            'success' => true,
            'message' => 'Query submitted successfully',
            'submission_id' => $submission_id
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to submit query: ' . $database->error]);
    }
    exit;
}

// ============= GET MY SUBMISSIONS =============
if ($action === 'get_my_submissions') {
    $result = $database->query("
        SELECT submission_id, query_title, query_description, category, priority, status, 
               submission_date, updated_at, query_type
        FROM user_query_submissions
        WHERE user_id = $user_id AND user_role = '$user_role'
        ORDER BY submission_date DESC
        LIMIT 50
    ");

    $submissions = [];
    while ($row = $result->fetch_assoc()) {
        $submissions[] = $row;
    }

    echo json_encode([
        'success' => true,
        'submissions' => $submissions,
        'count' => count($submissions)
    ]);
    exit;
}

// ============= GET SUBMISSION DETAILS =============
if ($action === 'get_details') {
    $submission_id = intval($_GET['submission_id'] ?? 0);

    $result = $database->query("
        SELECT * FROM user_query_submissions
        WHERE submission_id = $submission_id AND user_id = $user_id
    ");

    if ($result && $result->num_rows > 0) {
        $submission = $result->fetch_assoc();
        echo json_encode(['success' => true, 'submission' => $submission]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Submission not found']);
    }
    exit;
}

// ============= ADMIN: GET ALL SUBMISSIONS =============
if ($action === 'admin_get_all' && $user_role === 'admin') {
    $filter_role = $_GET['filter_role'] ?? '';
    $filter_status = $_GET['filter_status'] ?? '';
    $limit = intval($_GET['limit'] ?? 50);

    $query = "SELECT * FROM user_query_submissions WHERE 1=1";
    
    if ($filter_role) {
        $filter_role = $database->real_escape_string($filter_role);
        $query .= " AND user_role = '$filter_role'";
    }
    
    if ($filter_status) {
        $filter_status = $database->real_escape_string($filter_status);
        $query .= " AND status = '$filter_status'";
    }

    $query .= " ORDER BY priority DESC, submission_date DESC LIMIT $limit";

    $result = $database->query($query);
    $submissions = [];
    
    while ($row = $result->fetch_assoc()) {
        $submissions[] = $row;
    }

    echo json_encode([
        'success' => true,
        'submissions' => $submissions,
        'count' => count($submissions)
    ]);
    exit;
}

// ============= ADMIN: UPDATE SUBMISSION STATUS =============
if ($action === 'admin_update_status' && $user_role === 'admin') {
    $submission_id = intval($_POST['submission_id'] ?? 0);
    $status = $database->real_escape_string($_POST['status'] ?? '');
    $response = trim($_POST['response'] ?? '');

    if (!$submission_id || !in_array($status, ['submitted', 'acknowledged', 'in_progress', 'resolved', 'closed'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    $update_query = "UPDATE user_query_submissions SET status = '$status'";
    
    if ($response) {
        $response = $database->real_escape_string($response);
        $update_query .= ", response_text = '$response'";
    }
    
    if ($status === 'resolved' || $status === 'closed') {
        $update_query .= ", resolved_date = NOW()";
    }

    $update_query .= " WHERE submission_id = $submission_id";

    if ($database->query($update_query)) {
        echo json_encode(['success' => true, 'message' => 'Submission updated']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Update failed']);
    }
    exit;
}

// Default response
http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
