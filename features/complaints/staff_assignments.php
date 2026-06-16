<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

include __DIR__ . '/complaint_helpers.php';

$staff_id = $_SESSION['nid'] ?? $_SESSION['nurseid'] ?? 0;

// Get staff info
$staff_info = $database->query("SELECT * FROM nurse WHERE nurseid = $staff_id")->fetch_assoc();

// Get workload stats
$workload = $database->query("
    SELECT 
        COUNT(*) as total_count,
        SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as new_count,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_count,
        SUM(CASE WHEN priority = 1 THEN 1 ELSE 0 END) as critical_count
    FROM 
        complaint_assignments
    WHERE 
        staff_id = $staff_id AND status != 'completed'
")->fetch_assoc();

// Get assigned complaints
$page = intval($_GET['page'] ?? 1);
$per_page = 10;
$offset = ($page - 1) * $per_page;

$complaints_result = $database->query("
    SELECT c.*, ca.assigned_date, cc.category_name
    FROM complaint_assignments ca
    JOIN complaints c ON ca.complaint_id = c.complaint_id
    LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
    WHERE ca.staff_id = $staff_id AND ca.status != 'completed'
    ORDER BY c.urgency_score DESC, c.complaint_date DESC
    LIMIT $offset, $per_page
");

$total_result = $database->query("
    SELECT COUNT(*) as total FROM complaint_assignments 
    WHERE staff_id = $staff_id AND status != 'completed'
");
$total_complaints = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_complaints / $per_page);

// Handle form submissions
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_status'])) {
        $complaint_id = intval($_POST['complaint_id']);
        $new_status = $_POST['status'];
        
        // Update complaint status
        $update = $database->prepare("UPDATE complaints SET status = ? WHERE complaint_id = ?");
        $update->bind_param("si", $new_status, $complaint_id);
        
        if ($update->execute()) {
            // Update assignment status
            $assign_update = $database->prepare("
                UPDATE complaint_assignments SET status = ? WHERE complaint_id = ? AND staff_id = ?
            ");
            $assign_update->bind_param("sii", $new_status, $complaint_id, $staff_id);
            $assign_update->execute();
            
            $success_msg = "Status updated successfully!";
        } else {
            $error_msg = "Failed to update status.";
        }
    } elseif (isset($_POST['add_quick_note'])) {
        $complaint_id = intval($_POST['complaint_id']);
        $note_text = trim($_POST['quick_note']);
        
        if (!empty($note_text)) {
            $note_stmt = $database->prepare("
                INSERT INTO complaint_notes (complaint_id, staff_id, note_text, note_type)
                VALUES (?, ?, ?, 'internal')
            ");
            $note_stmt->bind_param("iis", $complaint_id, $staff_id, $note_text);
            
            if ($note_stmt->execute()) {
                $success_msg = "Note added!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Assigned Complaints - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        body {
            background: linear-gradient(135deg, #26c6da 0%, #1e88e5 100%);
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            color: white;
            margin-bottom: 2rem;
        }

        .header h1 {
            margin: 0;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .header p {
            margin: 0;
            opacity: 0.9;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #1e88e5;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #999;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .card h2 {
            color: #1e88e5;
            margin: 0 0 1.5rem 0;
        }

        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }

        .alert-success {
            background: #c8e6c9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }

        .alert-error {
            background: #ffcdd2;
            color: #b71c1c;
            border-left: 4px solid #b71c1c;
        }

        .complaint-row {
            display: grid;
            grid-template-columns: 2fr 1.5fr 1.5fr 1.5fr 1.2fr auto;
            gap: 1rem;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #f0f0f0;
            background: #fafafa;
            border-radius: 6px;
            margin-bottom: 0.5rem;
        }

        .complaint-row:last-child {
            border-bottom: none;
        }

        .complaint-title {
            font-weight: 600;
            color: #333;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .urgency-bar {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .urgency-number {
            font-weight: bold;
            color: #1e88e5;
            min-width: 35px;
        }

        .urgency-meter {
            width: 100%;
            height: 6px;
            background: #e0e0e0;
            border-radius: 3px;
            overflow: hidden;
        }

        .urgency-fill {
            height: 100%;
            background: linear-gradient(90deg, #4caf50 0%, #ff9800 50%, #d32f2f 100%);
        }

        .badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge-status-new { background: #e3f2fd; color: #1976d2; }
        .badge-status-in_progress { background: #fff3e0; color: #f57c00; }
        .badge-status-resolved { background: #c8e6c9; color: #2e7d32; }
        .badge-priority-critical { background: #ffcdd2; color: #c62828; }
        .badge-priority-high { background: #ffebee; color: #d32f2f; }
        .badge-priority-medium { background: #fff8e1; color: #f57f17; }
        .badge-priority-low { background: #c8e6c9; color: #2e7d32; }

        .action-buttons {
            display: flex;
            gap: 0.3rem;
        }

        .btn {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-view {
            background: #1e88e5;
            color: white;
        }

        .btn-view:hover {
            background: #1565c0;
        }

        .btn-quick-action {
            background: #26c6da;
            color: white;
        }

        .btn-quick-action:hover {
            background: #00acc1;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.4);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
        }

        .modal-content h3 {
            color: #1e88e5;
            margin-top: 0;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }

        select, textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-family: inherit;
            font-size: 1rem;
        }

        select:focus, textarea:focus {
            outline: none;
            border-color: #1e88e5;
        }

        button.btn-submit {
            background: linear-gradient(135deg, #26c6da 0%, #1e88e5 100%);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }

        button.btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 136, 229, 0.3);
        }

        .btn-close {
            background: #ccc;
            color: #333;
            padding: 0.6rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            border: none;
            margin-top: 1rem;
        }

        .pagination {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .pagination a, .pagination span {
            padding: 0.5rem 0.8rem;
            border-radius: 4px;
            background: white;
            color: #1e88e5;
            text-decoration: none;
            cursor: pointer;
        }

        .pagination a:hover {
            background: #f0f0f0;
        }

        .pagination .active {
            background: #1e88e5;
            color: white;
        }

        @media (max-width: 768px) {
            .complaint-row {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 My Assigned Complaints</h1>
            <p>Staff Member: <?php echo htmlspecialchars($staff_info['nname']); ?></p>
        </div>

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-error"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $workload['total_count'] ?? 0; ?></div>
                <div class="stat-label">Total Assigned</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $workload['new_count'] ?? 0; ?></div>
                <div class="stat-label">New</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $workload['in_progress_count'] ?? 0; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #d32f2f;"><?php echo $workload['critical_count'] ?? 0; ?></div>
                <div class="stat-label">Critical</div>
            </div>
        </div>

        <!-- Complaints List -->
        <div class="card">
            <h2>📌 Complaints Details</h2>

            <?php if ($total_complaints > 0): ?>
                <div style="overflow-x: auto;">
                    <?php while ($complaint = $complaints_result->fetch_assoc()): ?>
                        <div class="complaint-row">
                            <div>
                                <div class="complaint-title"><?php echo htmlspecialchars(substr($complaint['complaint_title'], 0, 50)); ?></div>
                                <small style="color: #999;">Patient: <?php echo htmlspecialchars($complaint['patient_id']); ?> • <?php echo date('M d H:i', strtotime($complaint['complaint_date'])); ?></small>
                            </div>

                            <div class="urgency-bar">
                                <span class="urgency-number"><?php echo intval($complaint['urgency_score']); ?></span>
                                <div class="urgency-meter">
                                    <div class="urgency-fill" style="width: <?php echo min(100, $complaint['urgency_score']); ?>%"></div>
                                </div>
                            </div>

                            <div>
                                <span class="badge badge-status-<?php echo $complaint['status']; ?>">
                                    <?php echo strtoupper(str_replace('_', ' ', $complaint['status'])); ?>
                                </span>
                            </div>

                            <div>
                                <span class="badge badge-priority-<?php echo $complaint['priority']; ?>">
                                    <?php echo strtoupper(str_replace('_', ' ', $complaint['priority'])); ?>
                                </span>
                            </div>

                            <div style="font-size: 0.9rem; color: #666;">
                                <?php echo htmlspecialchars(substr($complaint['category_name'], 0, 12)); ?>
                            </div>

                            <div class="action-buttons">
                                <a href="complaint_details.php?id=<?php echo $complaint['complaint_id']; ?>" class="btn btn-view">View</a>
                                <button class="btn btn-quick-action" onclick="openQuickUpdate(<?php echo $complaint['complaint_id']; ?>, '<?php echo $complaint['status']; ?>')">✓</button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=1">First</a>
                            <a href="?page=<?php echo $page - 1; ?>">Previous</a>
                        <?php endif; ?>

                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <span class="<?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></span>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>">Next</a>
                            <a href="?page=<?php echo $total_pages; ?>">Last</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p style="color: #999; text-align: center; padding: 2rem;">No assigned complaints. Great work! 🎉</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Status Update Modal -->
    <div id="quickUpdateModal" class="modal">
        <div class="modal-content">
            <h3>Quick Status Update</h3>
            <form method="POST">
                <input type="hidden" id="complaint_id" name="complaint_id">
                
                <div class="form-group">
                    <label>Update Status</label>
                    <select name="status" required>
                        <option value="">Select New Status</option>
                        <option value="new">New</option>
                        <option value="in_progress">In Progress</option>
                        <option value="resolved">Resolved</option>
                        <option value="escalated">Escalated</option>
                    </select>
                </div>

                <button type="submit" name="update_status" class="btn-submit">✓ Update</button>
                <button type="button" class="btn-close" onclick="closeQuickUpdate()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function openQuickUpdate(complaintId, currentStatus) {
            document.getElementById('complaint_id').value = complaintId;
            document.getElementById('quickUpdateModal').classList.add('active');
        }

        function closeQuickUpdate() {
            document.getElementById('quickUpdateModal').classList.remove('active');
        }

        window.onclick = function(event) {
            const modal = document.getElementById('quickUpdateModal');
            if (event.target == modal) {
                modal.classList.remove('active');
            }
        }
    </script>
</body>
</html>
