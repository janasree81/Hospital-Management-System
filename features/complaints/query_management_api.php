<?php
/**
 * Query Management API - Advanced Search & Filter Management
 * Handles saved queries, query templates, and execution history
 */

session_start();
include '../../system/config/connection.php';
/** @var mysqli $database */

header('Content-Type: application/json');

// Authentication check
if (!isset($_SESSION['email']) || $_SESSION['usertype'] !== 'a') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    switch ($action) {
        // ===== SAVED QUERIES =====
        
        case 'save_query':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception("Invalid request method");
            }
            
            $query_name = trim($_POST['query_name'] ?? '');
            $query_description = trim($_POST['query_description'] ?? '');
            $status_filter = $_POST['status_filter'] ?? '';
            $priority_filter = $_POST['priority_filter'] ?? '';
            $category_filter = $_POST['category_filter'] ?? '';
            $date_from = $_POST['date_from'] ?? null;
            $date_to = $_POST['date_to'] ?? null;
            $urgency_min = intval($_POST['urgency_min'] ?? 0);
            $urgency_max = intval($_POST['urgency_max'] ?? 100);
            $sorting_field = $_POST['sorting_field'] ?? 'complaint_date';
            $sorting_order = $_POST['sorting_order'] ?? 'DESC';
            $is_public = intval($_POST['is_public'] ?? 0);
            $admin_id = $_SESSION['admin_id'] ?? intval($_SESSION['nid'] ?? 1);
            
            if (empty($query_name)) {
                throw new Exception("Query name is required");
            }
            
            if (strlen($query_name) > 100) {
                throw new Exception("Query name cannot exceed 100 characters");
            }
            
            // Insert saved query
            $stmt = $database->prepare("
                INSERT INTO complaint_queries 
                (query_name, query_description, created_by, status_filter, priority_filter, 
                 category_filter, date_from, date_to, urgency_min, urgency_max, 
                 sorting_field, sorting_order, is_public)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->bind_param(
                "ssisssssiiis",
                $query_name,
                $query_description,
                $admin_id,
                $status_filter,
                $priority_filter,
                $category_filter,
                $date_from,
                $date_to,
                $urgency_min,
                $urgency_max,
                $sorting_field,
                $sorting_order,
                $is_public
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to save query: " . $database->error);
            }
            
            $query_id = $database->insert_id;
            
            $response = [
                'success' => true,
                'message' => 'Query saved successfully',
                'query_id' => $query_id,
                'query_name' => $query_name
            ];
            break;
        
        case 'get_saved_queries':
            $admin_id = $_SESSION['admin_id'] ?? intval($_SESSION['nid'] ?? 1);
            $include_public = intval($_GET['include_public'] ?? 1);
            
            $where = "WHERE created_by = ? OR (is_public = 1 AND ? = 1)";
            $stmt = $database->prepare("
                SELECT query_id, query_name, query_description, 
                       status_filter, priority_filter, category_filter, 
                       date_from, date_to, urgency_min, urgency_max,
                       sorting_field, sorting_order, is_public, is_favorite,
                       execution_count, last_executed, created_at
                FROM complaint_queries
                $where
                ORDER BY is_favorite DESC, last_executed DESC, query_name ASC
            ");
            $stmt->bind_param("ii", $admin_id, $include_public);
            $stmt->execute();
            $queries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            $response = [
                'success' => true,
                'queries' => $queries,
                'count' => count($queries)
            ];
            break;
        
        case 'execute_query':
            $query_id = intval($_GET['query_id'] ?? 0);
            $page = intval($_GET['page'] ?? 1);
            $limit = 20;
            $offset = ($page - 1) * $limit;
            $admin_id = $_SESSION['admin_id'] ?? intval($_SESSION['nid'] ?? 1);
            
            if ($query_id === 0) {
                throw new Exception("Query ID is required");
            }
            
            // Get query configuration
            $query_stmt = $database->prepare("
                SELECT * FROM complaint_queries WHERE query_id = ? 
                AND (created_by = ? OR is_public = 1)
            ");
            $query_stmt->bind_param("ii", $query_id, $admin_id);
            $query_stmt->execute();
            $query_config = $query_stmt->get_result()->fetch_assoc();
            
            if (!$query_config) {
                throw new Exception("Query not found or access denied");
            }
            
            // Build WHERE clause from query config
            $where = "WHERE 1=1";
            $params = [];
            $types = "";
            
            if (!empty($query_config['status_filter'])) {
                $where .= " AND c.status = ?";
                $params[] = $query_config['status_filter'];
                $types .= "s";
            }
            
            if (!empty($query_config['priority_filter'])) {
                $where .= " AND c.priority = ?";
                $params[] = $query_config['priority_filter'];
                $types .= "s";
            }
            
            if (!empty($query_config['category_filter'])) {
                $where .= " AND cc.category_name = ?";
                $params[] = $query_config['category_filter'];
                $types .= "s";
            }
            
            if (!empty($query_config['date_from'])) {
                $where .= " AND DATE(c.complaint_date) >= ?";
                $params[] = $query_config['date_from'];
                $types .= "s";
            }
            
            if (!empty($query_config['date_to'])) {
                $where .= " AND DATE(c.complaint_date) <= ?";
                $params[] = $query_config['date_to'];
                $types .= "s";
            }
            
            if ($query_config['urgency_min'] > 0 || $query_config['urgency_max'] < 100) {
                if ($query_config['urgency_min'] > 0) {
                    $where .= " AND c.urgency_score >= ?";
                    $params[] = $query_config['urgency_min'];
                    $types .= "i";
                }
                if ($query_config['urgency_max'] < 100) {
                    $where .= " AND c.urgency_score <= ?";
                    $params[] = $query_config['urgency_max'];
                    $types .= "i";
                }
            }
            
            // Build ORDER BY
            $sort_field = $query_config['sorting_field'] ?? 'complaint_date';
            $sort_order = strtoupper($query_config['sorting_order'] ?? 'DESC');
            if (!in_array($sort_field, ['complaint_date', 'urgency_score', 'priority', 'status', 'complaint_id'])) {
                $sort_field = 'complaint_date';
            }
            $order_by = "ORDER BY c.$sort_field $sort_order";
            
            // Get results
            $sql = "
                SELECT c.complaint_id, c.complaint_title, c.status, c.priority, 
                       c.urgency_score, c.complaint_date, cc.category_name, p.pname
                FROM complaints c
                LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
                LEFT JOIN patient p ON c.patient_id = p.pid
                $where
                $order_by
                LIMIT $offset, $limit
            ";
            
            $stmt = $database->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            
            $start_time = microtime(true);
            $stmt->execute();
            $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $exec_time = (microtime(true) - $start_time) * 1000;
            
            // Get total count
            $count_sql = "
                SELECT COUNT(*) as total FROM complaints c
                LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
                LEFT JOIN patient p ON c.patient_id = p.pid
                $where
            ";
            
            $count_stmt = $database->prepare($count_sql);
            if (!empty($params)) {
                $count_stmt->bind_param($types, ...$params);
            }
            $count_stmt->execute();
            $count_result = $count_stmt->get_result()->fetch_assoc();
            $total = $count_result['total'];
            
            // Update execution stats
            $update_stmt = $database->prepare("
                UPDATE complaint_queries 
                SET execution_count = execution_count + 1, last_executed = NOW()
                WHERE query_id = ?
            ");
            $update_stmt->bind_param("i", $query_id);
            $update_stmt->execute();
            
            // Log execution to history
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $history_stmt = $database->prepare("
                INSERT INTO query_execution_history 
                (query_id, admin_id, query_string, results_count, execution_time_ms, ip_address, user_agent)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $history_stmt->bind_param(
                "iisiiss",
                $query_id,
                $admin_id,
                $sql,
                $total,
                $exec_time,
                $ip_address,
                $user_agent
            );
            $history_stmt->execute();
            
            $response = [
                'success' => true,
                'results' => $results,
                'total' => $total,
                'page' => $page,
                'total_pages' => ceil($total / $limit),
                'execution_time_ms' => round($exec_time, 2),
                'query_config' => $query_config
            ];
            break;
        
        case 'update_query':
            $query_id = intval($_POST['query_id'] ?? 0);
            $admin_id = $_SESSION['admin_id'] ?? intval($_SESSION['nid'] ?? 1);
            
            if ($query_id === 0) {
                throw new Exception("Query ID is required");
            }
            
            // Verify ownership
            $check_stmt = $database->prepare("SELECT created_by FROM complaint_queries WHERE query_id = ?");
            $check_stmt->bind_param("i", $query_id);
            $check_stmt->execute();
            $query = $check_stmt->get_result()->fetch_assoc();
            
            if (!$query || $query['created_by'] !== $admin_id) {
                throw new Exception("You can only modify your own queries");
            }
            
            $query_name = trim($_POST['query_name'] ?? '');
            $query_description = trim($_POST['query_description'] ?? '');
            $status_filter = $_POST['status_filter'] ?? '';
            $priority_filter = $_POST['priority_filter'] ?? '';
            $category_filter = $_POST['category_filter'] ?? '';
            $date_from = $_POST['date_from'] ?? null;
            $date_to = $_POST['date_to'] ?? null;
            $urgency_min = intval($_POST['urgency_min'] ?? 0);
            $urgency_max = intval($_POST['urgency_max'] ?? 100);
            $sorting_field = $_POST['sorting_field'] ?? 'complaint_date';
            $sorting_order = $_POST['sorting_order'] ?? 'DESC';
            $is_public = intval($_POST['is_public'] ?? 0);
            
            $update_stmt = $database->prepare("
                UPDATE complaint_queries SET
                query_name = ?, query_description = ?, status_filter = ?,
                priority_filter = ?, category_filter = ?, date_from = ?,
                date_to = ?, urgency_min = ?, urgency_max = ?,
                sorting_field = ?, sorting_order = ?, is_public = ?
                WHERE query_id = ?
            ");
            
            $update_stmt->bind_param(
                "ssissssiisii",
                $query_name,
                $query_description,
                $status_filter,
                $priority_filter,
                $category_filter,
                $date_from,
                $date_to,
                $urgency_min,
                $urgency_max,
                $sorting_field,
                $sorting_order,
                $is_public,
                $query_id
            );
            
            if (!$update_stmt->execute()) {
                throw new Exception("Failed to update query");
            }
            
            $response = [
                'success' => true,
                'message' => 'Query updated successfully'
            ];
            break;
        
        case 'delete_query':
            $query_id = intval($_POST['query_id'] ?? 0);
            $admin_id = $_SESSION['admin_id'] ?? intval($_SESSION['nid'] ?? 1);
            
            if ($query_id === 0) {
                throw new Exception("Query ID is required");
            }
            
            // Verify ownership
            $check_stmt = $database->prepare("SELECT created_by FROM complaint_queries WHERE query_id = ?");
            $check_stmt->bind_param("i", $query_id);
            $check_stmt->execute();
            $query = $check_stmt->get_result()->fetch_assoc();
            
            if (!$query || $query['created_by'] !== $admin_id) {
                throw new Exception("You can only delete your own queries");
            }
            
            $delete_stmt = $database->prepare("DELETE FROM complaint_queries WHERE query_id = ?");
            $delete_stmt->bind_param("i", $query_id);
            
            if (!$delete_stmt->execute()) {
                throw new Exception("Failed to delete query");
            }
            
            $response = [
                'success' => true,
                'message' => 'Query deleted successfully'
            ];
            break;
        
        case 'toggle_favorite':
            $query_id = intval($_POST['query_id'] ?? 0);
            $admin_id = $_SESSION['admin_id'] ?? intval($_SESSION['nid'] ?? 1);
            
            if ($query_id === 0) {
                throw new Exception("Query ID is required");
            }
            
            // Get current favorite status
            $check_stmt = $database->prepare("
                SELECT is_favorite, created_by FROM complaint_queries WHERE query_id = ?
            ");
            $check_stmt->bind_param("i", $query_id);
            $check_stmt->execute();
            $query = $check_stmt->get_result()->fetch_assoc();
            
            if (!$query || $query['created_by'] !== $admin_id) {
                throw new Exception("You can only favorite your own queries");
            }
            
            $new_favorite = !$query['is_favorite'];
            $update_stmt = $database->prepare("
                UPDATE complaint_queries SET is_favorite = ? WHERE query_id = ?
            ");
            $update_stmt->bind_param("ii", $new_favorite, $query_id);
            
            if (!$update_stmt->execute()) {
                throw new Exception("Failed to update favorite status");
            }
            
            $response = [
                'success' => true,
                'message' => 'Favorite status updated',
                'is_favorite' => $new_favorite
            ];
            break;
        
        // ===== QUERY TEMPLATES =====
        
        case 'get_templates':
            $stmt = $database->query("
                SELECT template_id, template_name, template_description, 
                       template_category, icon, color_tag, usage_count
                FROM query_templates
                WHERE is_active = 1
                ORDER BY template_category, usage_count DESC
            ");
            
            $templates = $stmt->fetch_all(MYSQLI_ASSOC);
            
            $response = [
                'success' => true,
                'templates' => $templates,
                'count' => count($templates)
            ];
            break;
        
        case 'create_from_template':
            $template_id = intval($_POST['template_id'] ?? 0);
            $query_name = trim($_POST['query_name'] ?? '');
            $admin_id = $_SESSION['admin_id'] ?? intval($_SESSION['nid'] ?? 1);
            
            if ($template_id === 0) {
                throw new Exception("Template ID is required");
            }
            
            if (empty($query_name)) {
                throw new Exception("Query name is required");
            }
            
            // Get template
            $template_stmt = $database->prepare("
                SELECT query_config FROM query_templates WHERE template_id = ?
            ");
            $template_stmt->bind_param("i", $template_id);
            $template_stmt->execute();
            $template = $template_stmt->get_result()->fetch_assoc();
            
            if (!$template) {
                throw new Exception("Template not found");
            }
            
            // Parse JSON config
            $config = json_decode($template['query_config'], true);
            if (!is_array($config)) {
                throw new Exception("Template configuration is invalid");
            }
            
            // Create query from template
            $status = $config['status'] ?? $config['status_filter'] ?? '';
            $priority = $config['priority'] ?? $config['priority_filter'] ?? '';
            $category = $config['category'] ?? $config['category_filter'] ?? '';
            $description = "Created from template";
            
            $insert_stmt = $database->prepare("
                INSERT INTO complaint_queries 
                (query_name, query_description, created_by, status_filter, 
                 priority_filter, category_filter, is_public)
                VALUES (?, ?, ?, ?, ?, ?, 0)
            ");
            
            $insert_stmt->bind_param(
                "ssisss",
                $query_name,
                $description,
                $admin_id,
                $status,
                $priority,
                $category
            );
            
            if (!$insert_stmt->execute()) {
                throw new Exception("Failed to create query from template");
            }
            
            $query_id = $database->insert_id;
            
            // Update template usage
            $update_template = $database->prepare("
                UPDATE query_templates SET usage_count = usage_count + 1 WHERE template_id = ?
            ");
            $update_template->bind_param("i", $template_id);
            $update_template->execute();
            
            $response = [
                'success' => true,
                'message' => 'Query created from template',
                'query_id' => $query_id
            ];
            break;
        
        // ===== EXECUTION HISTORY =====
        
        case 'get_history':
            $admin_id = $_SESSION['admin_id'] ?? intval($_SESSION['nid'] ?? 1);
            $limit = intval($_GET['limit'] ?? 50);
            
            $stmt = $database->prepare("
                SELECT eh.execution_id, eh.query_id, cq.query_name, 
                       eh.results_count, eh.execution_time_ms, eh.executed_at
                FROM query_execution_history eh
                LEFT JOIN complaint_queries cq ON eh.query_id = cq.query_id
                WHERE eh.admin_id = ?
                ORDER BY eh.executed_at DESC
                LIMIT ?
            ");
            $stmt->bind_param("ii", $admin_id, $limit);
            $stmt->execute();
            $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            $response = [
                'success' => true,
                'history' => $history,
                'count' => count($history)
            ];
            break;
        
        // ===== QUERY COLLECTIONS =====
        
        case 'create_collection':
            $collection_name = trim($_POST['collection_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $admin_id = $_SESSION['admin_id'] ?? intval($_SESSION['nid'] ?? 1);
            $is_shared = intval($_POST['is_shared'] ?? 0);
            
            if (empty($collection_name)) {
                throw new Exception("Collection name is required");
            }
            
            $stmt = $database->prepare("
                INSERT INTO query_collections 
                (collection_name, description, created_by, is_shared)
                VALUES (?, ?, ?, ?)
            ");
            
            $stmt->bind_param("ssii", $collection_name, $description, $admin_id, $is_shared);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to create collection");
            }
            
            $collection_id = $database->insert_id;
            
            $response = [
                'success' => true,
                'message' => 'Collection created successfully',
                'collection_id' => $collection_id
            ];
            break;
        
        case 'add_to_collection':
            $collection_id = intval($_POST['collection_id'] ?? 0);
            $query_id = intval($_POST['query_id'] ?? 0);
            $admin_id = $_SESSION['admin_id'] ?? intval($_SESSION['nid'] ?? 1);
            
            if ($collection_id === 0 || $query_id === 0) {
                throw new Exception("Collection ID and Query ID are required");
            }
            
            // Verify ownership
            $check_stmt = $database->prepare("
                SELECT created_by FROM query_collections WHERE collection_id = ?
            ");
            $check_stmt->bind_param("i", $collection_id);
            $check_stmt->execute();
            $collection = $check_stmt->get_result()->fetch_assoc();
            
            if (!$collection || $collection['created_by'] !== $admin_id) {
                throw new Exception("You can only modify your own collections");
            }
            
            // Add query to collection (ignore if already exists)
            $insert_stmt = $database->prepare("
                INSERT IGNORE INTO collection_queries (collection_id, query_id)
                VALUES (?, ?)
            ");
            
            $insert_stmt->bind_param("ii", $collection_id, $query_id);
            
            if (!$insert_stmt->execute()) {
                throw new Exception("Failed to add to collection");
            }
            
            $response = [
                'success' => true,
                'message' => 'Query added to collection'
            ];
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
