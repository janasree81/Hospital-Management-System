<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit;
}

include '../../system/config/connection.php';
/** @var mysqli $database */

include 'complaint_helpers.php';

$complaint_id = intval($_GET['id'] ?? 0);

if ($complaint_id === 0) {
    header("Location: admin_complaints_dashboard.php");
    exit;
}

// Get complaint details
$stmt = $database->prepare("
    SELECT c.*, cc.category_name, p.pname, p.pemail, p.ptel
    FROM complaints c
    LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
    LEFT JOIN patient p ON c.patient_id = p.pid
    WHERE c.complaint_id = ?
");
$stmt->bind_param("i", $complaint_id);
$stmt->execute();
$complaint = $stmt->get_result()->fetch_assoc();

if (!$complaint) {
    header("Location: admin_complaints_dashboard.php");
    exit;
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

// Get SLA info
$sla_stmt = $database->prepare("
    SELECT * FROM complaint_sla_monitoring WHERE complaint_id = ?
");
$sla_stmt->bind_param("i", $complaint_id);
$sla_stmt->execute();
$sla = $sla_stmt->get_result()->fetch_assoc();

// Handle form submissions
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_note'])) {
        $note_text = trim($_POST['note_text']);
        $note_type = $_POST['note_type'] ?? 'internal';
        $staff_id = $_SESSION['nid'] ?? 1;
        
        if (!empty($note_text)) {
            $note_stmt = $database->prepare("
                INSERT INTO complaint_notes (complaint_id, staff_id, note_text, note_type)
                VALUES (?, ?, ?, ?)
            ");
            $note_stmt->bind_param("iiss", $complaint_id, $staff_id, $note_text, $note_type);
            
            if ($note_stmt->execute()) {
                // Update SLA response time
                if ($sla && $sla['actual_response_time'] === null) {
                    $sla_update = $database->prepare("
                        UPDATE complaint_sla_monitoring 
                        SET actual_response_time = NOW(), response_sla_met = 1
                        WHERE complaint_id = ?
                    ");
                    $sla_update->bind_param("i", $complaint_id);
                    $sla_update->execute();
                }
                
                $success_msg = "Note added successfully!";
                $_GET['notes_refresh'] = 1;
            } else {
                $error_msg = "Failed to add note.";
            }
        }
    } elseif (isset($_POST['update_status'])) {
        $new_status = $_POST['status'];
        updateComplaintStatus($complaint_id, $new_status, $database, $_SESSION['nid'] ?? 1);
        
        if ($new_status === 'resolved') {
            $sla_update = $database->prepare("
                UPDATE complaint_sla_monitoring 
                SET actual_resolution_time = NOW()
                WHERE complaint_id = ?
            ");
            $sla_update->bind_param("i", $complaint_id);
            $sla_update->execute();
            
            $resolved_update = $database->prepare("
                UPDATE complaints SET resolved_date = NOW() WHERE complaint_id = ?
            ");
            $resolved_update->bind_param("i", $complaint_id);
            $resolved_update->execute();
        }
        
        $success_msg = "Status updated successfully!";
    } elseif (isset($_POST['escalate'])) {
        $reason = trim($_POST['escalation_reason']);
        $staff_id = $_SESSION['nid'] ?? 1;
        
        // Get next escalation level
        $level_result = $database->query("SELECT COUNT(*) as count FROM complaint_escalations WHERE complaint_id = $complaint_id");
        $level_row = $level_result->fetch_assoc();
        $next_level = $level_row['count'] + 1;
        
        $escalate_stmt = $database->prepare("
            INSERT INTO complaint_escalations 
            (complaint_id, escalation_level, escalated_from, escalation_reason)
            VALUES (?, ?, ?, ?)
        ");
        $escalate_stmt->bind_param("iis", $complaint_id, $next_level, $staff_id, $reason);
        
        if ($escalate_stmt->execute()) {
            $update = $database->prepare("UPDATE complaints SET status = 'escalated' WHERE complaint_id = ?");
            $update->bind_param("i", $complaint_id);
            $update->execute();
            
            $success_msg = "Complaint escalated to level $next_level!";
        }
    }
    
    // Refresh data
    if ($_GET['notes_refresh'] ?? false or $success_msg) {
        $stmt = $database->prepare("SELECT c.*, cc.category_name, p.pname, p.pemail, p.ptel FROM complaints c LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id LEFT JOIN patient p ON c.patient_id = p.pid WHERE c.complaint_id = ?");
        $stmt->bind_param("i", $complaint_id);
        $stmt->execute();
        $complaint = $stmt->get_result()->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint Details - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .breadcrumb {
            color: rgba(255,255,255,0.8);
            margin-bottom: 2rem;
        }

        .breadcrumb a {
            color: white;
            text-decoration: none;
        }

        .grid-3-1 {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .card h2 {
            color: #667eea;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .complaint-header {
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .complaint-title {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 0.5rem;
        }

        .badges {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }

        .badge {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-status {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge-priority {
            background: #fff3e0;
            color: #f57c00;
        }

        .badge-category {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .info-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .info-item {
            background: #f9f9f9;
            padding: 1rem;
            border-radius: 6px;
        }

        .info-label {
            color: #999;
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
        }

        .info-value {
            color: #333;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .timeline {
            position: relative;
            padding: 2rem 0;
        }

        .timeline-item {
            padding-left: 2rem;
            margin-bottom: 1.5rem;
            position: relative;
        }

        .timeline-item:before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 10px;
            height: 10px;
            background: #667eea;
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 0 0 2px #667eea;
        }

        .note-form {
            background: #f9f9f9;
            padding: 1.5rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }

        textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-family: inherit;
            font-size: 1rem;
            margin-bottom: 1rem;
            min-height: 120px;
        }

        textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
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

        .priority-critical { color: #b71c1c; font-weight: bold; }
        .priority-high { color: #d32f2f; font-weight: bold; }
        .priority-medium { color: #f57c00; }
        .priority-low { color: #2e7d32; }

        .sla-status {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .sla-met { background: #c8e6c9; color: #2e7d32; }
        .sla-pending { background: #fff3e0; color: #f57c00; }
        .sla-breached { background: #ffcdd2; color: #c62828; }

        @media (max-width: 768px) {
            .grid-3-1 {
                grid-template-columns: 1fr;
            }

            .info-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="breadcrumb">
            <a href="admin_complaints_dashboard.php">← Complaints</a> / Complaint #<?php echo $complaint['complaint_id']; ?>
        </div>

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-error"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <div class="grid-3-1">
            <!-- Main Content -->
            <div>
                <!-- Complaint Header -->
                <div class="card">
                    <div class="complaint-header">
                        <div class="complaint-title"><?php echo htmlspecialchars($complaint['complaint_title']); ?></div>
                        
                        <div class="badges">
                            <span class="badge badge-status"><?php echo strtoupper(str_replace('_', ' ', $complaint['status'])); ?></span>
                            <span class="badge badge-priority priority-<?php echo $complaint['priority']; ?>">
                                ● <?php echo strtoupper($complaint['priority']); ?>
                            </span>
                            <span class="badge badge-category"><?php echo $complaint['category_name'] ?? 'Uncategorized'; ?></span>
                        </div>
                    </div>

                    <!-- Complaint Details -->
                    <h3 style="color: #333; margin-top: 1.5rem;">📋 Details</h3>
                    <div class="info-row">
                        <div class="info-item">
                            <div class="info-label">Patient Name</div>
                            <div class="info-value"><?php echo htmlspecialchars($complaint['pname']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Patient ID</div>
                            <div class="info-value">#<?php echo $complaint['patient_id']; ?></div>
                        </div>
                    </div>

                    <div class="info-row">
                        <div class="info-item">
                            <div class="info-label">Filed Date</div>
                            <div class="info-value"><?php echo date('M d, Y H:i', strtotime($complaint['complaint_date'])); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Urgency Score</div>
                            <div class="info-value"><?php echo intval($complaint['urgency_score']); ?>/100</div>
                        </div>
                    </div>

                    <!-- Complaint Text -->
                    <h3 style="color: #333; margin-top: 1.5rem;">💬 Complaint Description</h3>
                    <div style="background: #f9f9f9; padding: 1rem; border-radius: 6px; line-height: 1.6;">
                        <?php echo nl2br(htmlspecialchars($complaint['complaint_text'])); ?>
                    </div>

                    <!-- AI Insights -->
                    <?php if (!empty($complaint['ai_suggestions'])): ?>
                        <h3 style="color: #333; margin-top: 1.5rem;">🤖 AI-Suggested Resolutions</h3>
                        <div style="background: #f0f7ff; border-left: 4px solid #667eea; padding: 1rem; border-radius: 6px;">
                            <strong>Confidence:</strong> <?php echo intval($complaint['ai_category_confidence'] * 100); ?>%<br>
                            <strong>Suggestions:</strong> <?php echo htmlspecialchars($complaint['ai_suggestions']); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Notes Section -->
                <div class="card">
                    <h2>📝 Notes & Updates</h2>

                    <!-- Add Note Form -->
                    <div class="note-form">
                        <form method="POST">
                            <textarea name="note_text" placeholder="Add an internal or customer-facing note..." required></textarea>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <select name="note_type" required>
                                    <option value="internal">Internal Note (Staff Only)</option>
                                    <option value="customer_facing">Customer Facing</option>
                                    <option value="update">Update</option>
                                </select>
                                <button type="submit" name="add_note">✓ Add Note</button>
                            </div>
                        </form>
                    </div>

                    <!-- Notes Timeline -->
                    <?php if (!empty($notes)): ?>
                        <div class="timeline">
                            <?php foreach ($notes as $note): ?>
                                <div class="timeline-item">
                                    <strong><?php echo ucfirst(str_replace('_', ' ', $note['note_type'])); ?></strong>
                                    <div style="font-size: 0.9rem; color: #999; margin: 0.3rem 0;">
                                        <?php echo date('M d, Y H:i', strtotime($note['created_at'])); ?>
                                    </div>
                                    <div style="margin-top: 0.5rem; color: #555;">
                                        <?php echo nl2br(htmlspecialchars($note['note_text'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #999;">No notes yet.</p>
                    <?php endif; ?>
                </div>

                <!-- Escalations -->
                <?php if (!empty($escalations)): ?>
                    <div class="card">
                        <h2>📈 Escalation History</h2>
                        <div class="timeline">
                            <?php foreach ($escalations as $esc): ?>
                                <div class="timeline-item">
                                    <strong>Level <?php echo $esc['escalation_level']; ?> Escalation</strong>
                                    <div style="font-size: 0.9rem; color: #999; margin: 0.3rem 0;">
                                        <?php echo date('M d, Y H:i', strtotime($esc['escalation_date'])); ?>
                                    </div>
                                    <div style="margin-top: 0.5rem; color: #555;">
                                        <?php echo htmlspecialchars($esc['escalation_reason']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div>
                <!-- Actions -->
                <div class="card">
                    <h2>⚙️ Actions</h2>

                    <!-- Update Status -->
                    <form method="POST" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #333;">
                            Change Status
                        </label>
                        <select name="status" style="width: 100%; padding: 0.8rem; border: 2px solid #e0e0e0; border-radius: 6px; margin-bottom: 0.8rem;">
                            <option value="new" <?php echo $complaint['status'] === 'new' ? 'selected' : ''; ?>>New</option>
                            <option value="in_progress" <?php echo $complaint['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="resolved" <?php echo $complaint['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                            <option value="escalated" <?php echo $complaint['status'] === 'escalated' ? 'selected' : ''; ?>>Escalated</option>
                            <option value="closed" <?php echo $complaint['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                        <button type="submit" name="update_status" style="width: 100%;">Update Status</button>
                    </form>

                    <!-- Escalate -->
                    <form method="POST" style="margin-bottom: 1.5rem;">
                        <textarea name="escalation_reason" placeholder="Why are you escalating this complaint?" style="margin-bottom: 0.8rem;"></textarea>
                        <button type="submit" name="escalate" style="width: 100%; background: #d32f2f;">🔼 Escalate</button>
                    </form>
                </div>

                <!-- SLA Information -->
                <?php if ($sla): ?>
                    <div class="card">
                        <h2>⏱️ SLA Status</h2>

                        <div class="info-item" style="margin-bottom: 1rem;">
                            <div class="info-label">Response Time</div>
                            <div style="margin-top: 0.5rem;">
                                <span class="sla-status <?php echo ($sla['actual_response_time'] !== null) ? 'sla-met' : (strtotime($sla['expected_response_time']) < time() ? 'sla-breached' : 'sla-pending'); ?>">
                                    <?php echo ($sla['actual_response_time'] !== null) ? 'Responded' : (strtotime($sla['expected_response_time']) < time() ? 'Breached' : 'On Track'); ?>
                                </span>
                            </div>
                            <small style="color: #999; display: block; margin-top: 0.3rem;">
                                Expected: <?php echo date('M d H:i', strtotime($sla['expected_response_time'])); ?>
                            </small>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Resolution Time</div>
                            <div style="margin-top: 0.5rem;">
                                <span class="sla-status <?php echo ($sla['actual_resolution_time'] !== null) ? 'sla-met' : (strtotime($sla['expected_resolution_time']) < time() ? 'sla-breached' : 'sla-pending'); ?>">
                                    <?php echo ($sla['actual_resolution_time'] !== null) ? 'Resolved' : (strtotime($sla['expected_resolution_time']) < time() ? 'Breached' : 'On Track'); ?>
                                </span>
                            </div>
                            <small style="color: #999; display: block; margin-top: 0.3rem;">
                                Expected: <?php echo date('M d H:i', strtotime($sla['expected_resolution_time'])); ?>
                            </small>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Patient Info -->
                <div class="card">
                    <h2>👤 Patient Info</h2>

                    <div class="info-item" style="margin-bottom: 0.8rem;">
                        <div class="info-label">Email</div>
                        <div class="info-value" style="font-size: 0.95rem; word-break: break-all;">
                            <?php echo htmlspecialchars($complaint['pemail']); ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Phone</div>
                        <div class="info-value"><?php echo htmlspecialchars($complaint['ptel']); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
