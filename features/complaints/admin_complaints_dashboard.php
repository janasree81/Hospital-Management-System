<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] !== 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

// Check if complaints table exists
$table_check = $database->query("SHOW TABLES LIKE 'complaints'");
if (!$table_check || $table_check->num_rows === 0) {
    die('<div style="background: #ffebee; padding: 30px; border-radius: 8px; text-align: center; margin: 30px;">
        <h2 style="color: #c62828;">⚠️ System Not Initialized</h2>
        <p style="font-size: 16px; margin: 20px 0;">The complaints system needs to be set up first.</p>
        <p><a href="setup_complaints_system.php" style="background: #667eea; color: white; padding: 12px 30px; border-radius: 6px; text-decoration: none; display: inline-block; font-weight: bold; font-size: 16px;">🔧 Click Here to Initialize System</a></p>
        <p style="margin-top: 20px; color: #666;">After setup completes, come back to this page.</p>
    </div>');
}

include 'complaint_helpers.php';

$status_filter = $_GET['status'] ?? '';
$priority_filter = $_GET['priority'] ?? '';
$category_filter = $_GET['category'] ?? '';
$page = intval($_GET['page'] ?? 1);
$limit = 15;
$offset = ($page - 1) * $limit;

// Build where clause
$where = "WHERE 1=1";
if (!empty($status_filter)) {
    $where .= " AND c.status = '" . $database->real_escape_string($status_filter) . "'";
}
if (!empty($priority_filter)) {
    $where .= " AND c.priority = '" . $database->real_escape_string($priority_filter) . "'";
}
if (!empty($category_filter)) {
    $where .= " AND cc.category_name = '" . $database->real_escape_string($category_filter) . "'";
}

// Get all complaints
$result = $database->query("
    SELECT c.*, cc.category_name, p.pname, ca.staff_id, ca.assignment_id
    FROM complaints c
    LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
    LEFT JOIN patient p ON c.patient_id = p.pid
    LEFT JOIN complaint_assignments ca ON c.complaint_id = ca.complaint_id AND ca.status IN ('assigned', 'in_progress')
    $where
    ORDER BY c.urgency_score DESC, c.complaint_date DESC
    LIMIT $offset, $limit
");

if (!$result) {
    die('<h1 style="color: red;">❌ Database Error</h1><p>Error: ' . htmlspecialchars($database->error) . '</p><p>Please ensure the database tables are set up. Visit: <a href="http://localhost/hms/registration/setup_registration_system.php">Setup Page</a></p>');
}

$complaints = $result->fetch_all(MYSQLI_ASSOC) ?? [];

// Get total count
$count_result = $database->query("
    SELECT COUNT(*) as total FROM complaints c
    LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
    $where
");
$total = $count_result ? $count_result->fetch_assoc()['total'] : 0;
$total_pages = ceil($total / $limit);

// Get categories for filter
$cat_query = $database->query("SELECT category_name FROM complaint_categories ORDER BY category_name");
$categories = $cat_query ? $cat_query->fetch_all(MYSQLI_ASSOC) : [];

// Get statistics
$stats_query = $database->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_count,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_count,
        SUM(CASE WHEN priority = 'critical' THEN 1 ELSE 0 END) as critical_count,
        AVG(patient_satisfaction_rating) as avg_rating
    FROM complaints
");
$stats = $stats_query ? $stats_query->fetch_assoc() : ['total' => 0, 'new_count' => 0, 'in_progress_count' => 0, 'resolved_count' => 0, 'critical_count' => 0, 'avg_rating' => 0];

// Get analytics
$start_date = date('Y-m-d', strtotime('-30 days'));
$end_date = date('Y-m-d');
$analytics = function_exists('getComplaintAnalytics') ? getComplaintAnalytics($start_date, $end_date, $database) : [];
if (!is_array($analytics)) $analytics = [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint Management - HMS Admin</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e88e5 0%, #26c6da 100%);
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .header h1 {
            color: #1e88e5;
            margin-bottom: 1rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
        }

        .stat-card h3 {
            font-size: 2rem;
            margin: 0;
        }

        .stat-card p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
            font-size: 0.9rem;
        }

        .filters {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        select {
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 1rem;
        }

        select:focus {
            outline: none;
            border-color: #1e88e5;
        }

        button {
            background: #1e88e5;
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        button:hover {
            background: #1565c0;
            transform: translateY(-2px);
        }

        .complaints-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f5f5f5;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e0e0e0;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e0e0e0;
        }

        tr:hover {
            background: #f9f9f9;
        }

        .status-badge {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-new { background: #e3f2fd; color: #1976d2; }
        .status-in_progress { background: #fff3e0; color: #f57c00; }
        .status-resolved { background: #c8e6c9; color: #2e7d32; }
        .status-closed { background: #f3e5f5; color: #7b1fa2; }
        .status-escalated { background: #ffcdd2; color: #c62828; }

        .priority-low { color: #2e7d32; }
        .priority-medium { color: #f57c00; }
        .priority-high { color: #d32f2f; }
        .priority-critical { color: #b71c1c; font-weight: bold; }

        .action-btn {
            padding: 0.4rem 0.8rem;
            font-size: 0.9rem;
            margin-right: 0.5rem;
            text-decoration: none;
            border-radius: 4px;
            display: inline-block;
            background: #e0e0e0;
            color: #333;
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            background: #1e88e5;
            color: white;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
            padding: 1rem;
            background: white;
            border-radius: 10px;
        }

        .pagination a, .pagination span {
            padding: 0.5rem 0.8rem;
            border-radius: 4px;
            border: 1px solid #e0e0e0;
            text-decoration: none;
            color: #1e88e5;
        }

        .pagination a:hover {
            background: #1e88e5;
            color: white;
        }

        .pagination .current {
            background: #1e88e5;
            color: white;
            border-color: #1e88e5;
        }

        .no-data {
            text-align: center;
            padding: 2rem;
            color: #999;
        }

        @media (max-width: 768px) {
            .filter-row {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 0.9rem;
            }

            td, th {
                padding: 0.7rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Navigation Bar -->
        <div style="display: flex; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap;">
            <a href="admin_complaints_dashboard.php" style="padding: 0.8rem 1.2rem; background: white; color: #667eea; text-decoration: none; border-radius: 6px; font-weight: 600; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">📊 Dashboard</a>
            <a href="query_management_ui.php" style="padding: 0.8rem 1.2rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 6px; font-weight: 600; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">🔍 Query Manager</a>
        </div>

        <!-- Header with Stats -->
        <div class="header">
            <h1>🛠️ Complaint Management Dashboard</h1>
            <p>Track and manage patient complaints with AI-driven categorization and SLA monitoring</p>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total Complaints</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['new_count']; ?></h3>
                    <p>New Complaints</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['in_progress_count']; ?></h3>
                    <p>In Progress</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['critical_count']; ?></h3>
                    <p>Critical Priority</p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters">
            <h3>🔍 Filter Complaints</h3>
            <form method="GET" class="filter-row">
                <select name="status">
                    <option value="">All Status</option>
                    <option value="new" <?php echo $status_filter === 'new' ? 'selected' : ''; ?>>New</option>
                    <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    <option value="escalated" <?php echo $status_filter === 'escalated' ? 'selected' : ''; ?>>Escalated</option>
                    <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                </select>

                <select name="priority">
                    <option value="">All Priorities</option>
                    <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                    <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                    <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
                    <option value="critical" <?php echo $priority_filter === 'critical' ? 'selected' : ''; ?>>Critical</option>
                </select>

                <select name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['category_name']; ?>" 
                            <?php echo $category_filter === $cat['category_name'] ? 'selected' : ''; ?>>
                            <?php echo $cat['category_name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">🔎 Apply Filters</button>
            </form>
        </div>

        <!-- Complaints Table -->
        <div class="complaints-table">
            <?php if (empty($complaints)): ?>
                <div class="no-data">
                    <p>No complaints found with the selected filters.</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Patient</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Score</th>
                            <th>Filed</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $complaint): ?>
                            <tr>
                                <td>#<?php echo $complaint['complaint_id']; ?></td>
                                <td><?php echo htmlspecialchars($complaint['pname']); ?></td>
                                <td><?php echo htmlspecialchars(substr($complaint['complaint_title'], 0, 30)); ?>...</td>
                                <td><?php echo $complaint['category_name'] ?? 'N/A'; ?></td>
                                <td><span class="status-badge status-<?php echo $complaint['status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
                                </span></td>
                                <td><span class="priority-<?php echo $complaint['priority']; ?>">
                                    ● <?php echo ucfirst($complaint['priority']); ?>
                                </span></td>
                                <td><?php echo intval($complaint['urgency_score']); ?>/100</td>
                                <td><?php echo date('M d', strtotime($complaint['complaint_date'])); ?></td>
                                <td>
                                    <a href="complaint_details.php?id=<?php echo $complaint['complaint_id']; ?>" class="action-btn">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>a
                    <a href="?page=1<?php echo !empty($status_filter) ? "&status=$status_filter" : ''; ?><?php echo !empty($priority_filter) ? "&priority=$priority_filter" : ''; ?><?php echo !empty($category_filter) ? "&category=$category_filter" : ''; ?>">« First</a>
                    <a href="?page=<?php echo $page-1; ?><?php echo !empty($status_filter) ? "&status=$status_filter" : ''; ?><?php echo !empty($priority_filter) ? "&priority=$priority_filter" : ''; ?><?php echo !empty($category_filter) ? "&category=$category_filter" : ''; ?>">‹ Previous</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?><?php echo !empty($status_filter) ? "&status=$status_filter" : ''; ?><?php echo !empty($priority_filter) ? "&priority=$priority_filter" : ''; ?><?php echo !empty($category_filter) ? "&category=$category_filter" : ''; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?><?php echo !empty($status_filter) ? "&status=$status_filter" : ''; ?><?php echo !empty($priority_filter) ? "&priority=$priority_filter" : ''; ?><?php echo !empty($category_filter) ? "&category=$category_filter" : ''; ?>">Next ›</a>
                    <a href="?page=<?php echo $total_pages; ?><?php echo !empty($status_filter) ? "&status=$status_filter" : ''; ?><?php echo !empty($priority_filter) ? "&priority=$priority_filter" : ''; ?><?php echo !empty($category_filter) ? "&category=$category_filter" : ''; ?>">Last »</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
