<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

// Check if complaints table exists
$table_check = $database->query("SHOW TABLES LIKE 'complaints'");
if (!$table_check || $table_check->num_rows === 0) {
    die('<div style="background: #ffebee; padding: 30px; border-radius: 8px; text-align: center;">
        <h2 style="color: #c62828;">⚠️ System Not Initialized</h2>
        <p style="font-size: 16px; margin: 20px 0;">The complaints system needs to be set up first.</p>
        <p><a href="setup_complaints_system.php" style="background: #667eea; color: white; padding: 12px 30px; border-radius: 6px; text-decoration: none; display: inline-block; font-weight: bold; font-size: 16px;">🔧 Click Here to Initialize System</a></p>
        <p style="margin-top: 20px; color: #666;">After setup completes, come back to this page.</p>
    </div>');
}

include 'complaint_helpers.php';

$patient_id = $_SESSION['pid'] ?? 0;
$success_message = '';
$error_message = '';

// Get patient complaints history
$history = getPatientComplaintHistory($patient_id, $database);

// Handle complaint form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['file_complaint'])) {
    $complaint_title = trim($_POST['complaint_title']);
    $complaint_text = trim($_POST['complaint_text']);
    $channel = 'web';
    
    // Validate
    $errors = validateComplaint([
        'patient_id' => $patient_id,
        'complaint_text' => $complaint_text,
        'complaint_title' => $complaint_title
    ]);
    
    if (!empty($errors)) {
        $error_message = implode(", ", $errors);
    } else {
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
        
        if ($stmt->execute()) {
            $complaint_id = $database->insert_id;
            
            // Create SLA record
            createSLARecord($complaint_id, $category_id, $database);
            
            // Auto-assign to staff
            autoAssignComplaint($complaint_id, $category_id, $priority_level, $database);
            
            // Log notification
            $notification_msg = "Your complaint has been filed successfully.";
            logNotification($complaint_id, 'patient', $patient_id, 'filed', $notification_msg, $database);
            
            $success_message = "✅ Complaint filed successfully! Your complaint ID is #" . $complaint_id . 
                             " in the category: " . $ai_result['category'] . 
                             " (Confidence: " . ($ai_result['confidence'] * 100) . "%)";
            
            // Refresh history
            $history = getPatientComplaintHistory($patient_id, $database);
        } else {
            $error_message = "Failed to file complaint. Please try again.";
        }
    }
}

// Get patient info
$stmt = $database->prepare("SELECT pname, pemail, ptel FROM patient WHERE pid = ?");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$patient = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File a Complaint - HMS</title>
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

        .header {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .header h1 {
            color: #667eea;
            margin-bottom: 0.5rem;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .card h2 {
            color: #333;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 600;
        }

        input, textarea, select {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-family: inherit;
            font-size: 1rem;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        .char-count {
            font-size: 0.9rem;
            color: #999;
            margin-top: 0.3rem;
        }

        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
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

        .history-item {
            background: #f5f5f5;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            border-left: 4px solid #667eea;
        }

        .history-item h4 {
            margin: 0 0 0.5rem 0;
            color: #333;
        }

        .status-badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-right: 0.5rem;
        }

        .status-new { background: #e3f2fd; color: #1976d2; }
        .status-in_progress { background: #fff3e0; color: #f57c00; }
        .status-resolved { background: #c8e6c9; color: #2e7d32; }
        .status-closed { background: #f3e5f5; color: #7b1fa2; }
        .status-escalated { background: #ffcdd2; color: #c62828; }

        .priority-high { color: #c62828; font-weight: bold; }
        .priority-medium { color: #f57c00; font-weight: bold; }
        .priority-low { color: #2e7d32; font-weight: bold; }
        .priority-critical { color: #b71c1c; font-weight: bold; }

        .ai-info {
            background: #f0f7ff;
            border-left: 4px solid #667eea;
            padding: 1rem;
            border-radius: 6px;
            margin-top: 1rem;
            font-size: 0.9rem;
            color: #555;
        }

        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📝 File a Complaint or Query</h1>
            <p>We value your feedback. Please describe your concern below.</p>
        </div>

        <!-- Main Grid -->
        <div class="grid-2">
            <!-- File Complaint Form -->
            <div class="card">
                <h2>📋 New Complaint</h2>
                
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success"><?php echo $success_message; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-error"><?php echo $error_message; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Complaint Title (Required)</label>
                        <input type="text" name="complaint_title" placeholder="Brief summary of your complaint" 
                               maxlength="255" required>
                        <div class="char-count"><span id="titleCount">0</span>/255</div>
                    </div>

                    <div class="form-group">
                        <label>Detailed Description (Required)</label>
                        <textarea name="complaint_text" placeholder="Please provide details about your complaint..." 
                                  maxlength="5000" required></textarea>
                        <div class="char-count"><span id="textCount">0</span>/5000</div>
                    </div>

                    <div class="ai-info">
                        <strong>🤖 AI-Powered Categorization</strong><br>
                        Our system will automatically categorize your complaint and assign it to the appropriate department. 
                        Your complaint will be given a priority level and resolution timeline.
                    </div>

                    <button type="submit" name="file_complaint">📤 Submit Complaint</button>
                </form>

                <script>
                    document.querySelector('input[name="complaint_title"]').addEventListener('input', function() {
                        document.getElementById('titleCount').textContent = this.value.length;
                    });
                    
                    document.querySelector('textarea[name="complaint_text"]').addEventListener('input', function() {
                        document.getElementById('textCount').textContent = this.value.length;
                    });
                </script>
            </div>

            <!-- Complaint History -->
            <div class="card">
                <h2>📚 Your Complaints</h2>

                <?php if (empty($history)): ?>
                    <p style="color: #999;">No complaints filed yet.</p>
                <?php else: ?>
                    <?php foreach ($history as $complaint): ?>
                        <div class="history-item">
                            <h4>#<?php echo $complaint['complaint_id']; ?> - <?php echo htmlspecialchars($complaint['complaint_title']); ?></h4>
                            
                            <div style="margin: 0.5rem 0;">
                                <span class="status-badge status-<?php echo $complaint['status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
                                </span>
                                <span class="priority-<?php echo $complaint['priority']; ?>">
                                    ● <?php echo ucfirst($complaint['priority']); ?>
                                </span>
                            </div>

                            <small style="color: #666;">
                                <strong>Category:</strong> <?php echo $complaint['category_name'] ?? 'Uncategorized'; ?><br>
                                <strong>Filed:</strong> <?php echo date('M d, Y', strtotime($complaint['complaint_date'])); ?>
                                <?php if (!empty($complaint['resolved_date'])): ?>
                                    <br><strong>Resolved:</strong> <?php echo date('M d, Y', strtotime($complaint['resolved_date'])); ?>
                                <?php endif; ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tips Section -->
        <div class="card">
            <h2>💡 Tips for Better Resolution</h2>
            <ul style="color: #666; line-height: 1.8;">
                <li><strong>Be Specific:</strong> Include dates, times, and names when applicable.</li>
                <li><strong>Provide Details:</strong> Describe what happened and how it affected you.</li>
                <li><strong>Be Constructive:</strong> Suggest solutions if possible.</li>
                <li><strong>Stay Factual:</strong> Stick to facts rather than opinions.</li>
                <li><strong>Include Evidence:</strong> Mention any documents or witnesses.</li>
            </ul>
        </div>
    </div>
</body>
</html>
