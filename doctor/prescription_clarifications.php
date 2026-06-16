<?php
session_start();

// Check if doctor is logged in
if (!isset($_SESSION['email']) || $_SESSION['usertype'] !== 'd') {
    header('Location: ../doctor_login.php');
    exit;
}

require '../config/database.php';

// Ensure clarifications table exists
$create_table_sql = "CREATE TABLE IF NOT EXISTS prescription_clarifications (
    clarification_id INT AUTO_INCREMENT PRIMARY KEY,
    medical_record_id INT DEFAULT NULL,
    prescription_id INT DEFAULT NULL,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    prescription_text TEXT,
    clarification_details TEXT,
    status ENUM('pending', 'reviewed', 'resolved', 'closed') DEFAULT 'pending',
    doctor_response TEXT,
    pharmacy_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    INDEX (patient_id),
    INDEX (doctor_id),
    INDEX (status)
) ENGINE=InnoDB";

$database->query($create_table_sql);

$docid = $_SESSION['docid'];
$docname = $_SESSION['name'] ?? 'Doctor';

// Get pending count
$count_query = "SELECT COUNT(*) as pending_count FROM prescription_clarifications WHERE doctor_id = $docid AND status = 'pending'";
$count_result = $database->query($count_query);
$pending_count = 0;
if ($count_result && ($row = $count_result->fetch_assoc())) {
    $pending_count = $row['pending_count'];
}

// Get all clarifications for this doctor with error checking
$query = "SELECT pc.clarification_id, pc.medical_record_id, pc.patient_id, 
       pc.prescription_text, pc.clarification_details, pc.status, 
       pc.doctor_response, pc.pharmacy_notes, pc.created_at, pc.resolved_at,
       p.pname as patient_name, p.pid
FROM prescription_clarifications pc
LEFT JOIN patient p ON pc.patient_id = p.pid
WHERE pc.doctor_id = $docid
ORDER BY CASE WHEN pc.status = 'pending' THEN 1 
              WHEN pc.status = 'reviewed' THEN 2 
              WHEN pc.status = 'resolved' THEN 3 
              ELSE 4 END, 
         pc.created_at DESC";

$clarifications = $database->query($query);

if (!$clarifications) {
    die("Query Error: " . $database->error);
}

// Handle response submission
$response_message = '';
$response_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'respond') {
    $clarification_id = intval($_POST['clarification_id']);
    $doctor_response = $_POST['response_text'];
    
    // Update clarification with doctor response
    $update_query = "UPDATE prescription_clarifications 
                     SET doctor_response = '$doctor_response', 
                         status = 'reviewed',
                         resolved_at = NOW()
                     WHERE clarification_id = $clarification_id AND doctor_id = $docid";
    
    if ($database->query($update_query)) {
        $response_message = "Response submitted successfully!";
        $response_type = "success";
        // Refresh clarifications
        $clarifications = $database->query($query);
    } else {
        $response_message = "Error submitting response: " . $database->error;
        $response_type = "error";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescription Clarifications - Hospital Management System</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }

        header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .content {
            padding: 30px;
        }

        .response-message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 500;
        }

        .response-message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .response-message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }

        .stat-card h3 {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
        }

        .clarifications-section {
            margin-top: 30px;
        }

        .no-clarifications {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .no-clarifications p {
            font-size: 16px;
            margin-bottom: 10px;
        }

        .clarification-card {
            background: #f9f9f9;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .clarification-card:hover {
            border-color: #667eea;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
        }

        .clarification-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .clarification-patient {
            font-weight: bold;
            color: #333;
            font-size: 16px;
        }

        .clarification-date {
            font-size: 12px;
            color: #999;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-badge.pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-badge.reviewed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-badge.resolved {
            background: #d4edda;
            color: #155724;
        }

        .clarification-details {
            margin: 15px 0;
            padding: 15px;
            background: white;
            border-left: 4px solid #667eea;
            border-radius: 5px;
        }

        .clarification-details h4 {
            color: #667eea;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .clarification-details p {
            color: #555;
            line-height: 1.6;
            font-size: 14px;
        }

        .prescription-text {
            margin: 15px 0;
            padding: 15px;
            background: #f0f0f0;
            border-radius: 5px;
            font-family: monospace;
            font-size: 13px;
            color: #333;
            border-left: 4px solid #ff9800;
        }

        .response-section {
            margin-top: 15px;
            padding: 15px;
            background: #e3f2fd;
            border-radius: 5px;
        }

        .response-section h5 {
            color: #1976d2;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .response-section p {
            color: #333;
            line-height: 1.6;
            font-size: 14px;
        }

        .response-form {
            margin-top: 20px;
            padding: 20px;
            background: #f5f5f5;
            border-radius: 8px;
        }

        .response-form textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
            min-height: 120px;
            resize: vertical;
            margin-bottom: 15px;
        }

        .response-form textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }

        .button-group {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #999;
            color: white;
        }

        .btn-secondary:hover {
            background: #777;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 16px;
            border: 2px solid #667eea;
            background: white;
            color: #667eea;
            border-radius: 20px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .filter-btn.active {
            background: #667eea;
            color: white;
        }

        .filter-btn:hover {
            background: #667eea;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>❓ Prescription Clarifications</h1>
            <p>Requests from Pharmacy Staff for Clarification</p>
        </header>

        <div class="content">
            <a href="dashboard.php" class="back-link">← Back to Dashboard</a>

            <?php if ($response_message): ?>
            <div class="response-message <?php echo $response_type; ?>">
                <?php echo htmlspecialchars($response_message); ?>
            </div>
            <?php endif; ?>

            <div class="stats">
                <div class="stat-card">
                    <h3>Pending Requests</h3>
                    <div class="number"><?php echo $pending_count; ?></div>
                </div>
            </div>

            <div class="clarifications-section">
                <?php
                if ($clarifications->num_rows === 0) {
                    echo '<div class="no-clarifications">';
                    echo '<p>✓ No Clarifications Pending</p>';
                    echo '<p style="font-size: 13px; color: #bbb;">All prescriptions are clear!</p>';
                    echo '</div>';
                } else {
                    while ($row = $clarifications->fetch_assoc()) {
                        ?>
                        <div class="clarification-card">
                            <div class="clarification-header">
                                <div>
                                    <div class="clarification-patient">Patient: <?php echo htmlspecialchars($row['patient_name'] ?? 'Unknown'); ?></div>
                                    <div class="clarification-date">Requested: <?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></div>
                                </div>
                                <span class="status-badge <?php echo strtolower($row['status']); ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </div>

                            <?php if ($row['prescription_text']): ?>
                            <div class="prescription-text">
                                <strong>Prescription:</strong><br>
                                <?php echo nl2br(htmlspecialchars($row['prescription_text'])); ?>
                            </div>
                            <?php endif; ?>

                            <div class="clarification-details">
                                <h4>❓ Clarification Needed:</h4>
                                <p><?php echo nl2br(htmlspecialchars($row['clarification_details'])); ?></p>
                            </div>

                            <?php if ($row['doctor_response']): ?>
                            <div class="response-section">
                                <h5>✓ Your Response:</h5>
                                <p><?php echo nl2br(htmlspecialchars($row['doctor_response'])); ?></p>
                            </div>
                            <?php endif; ?>

                            <?php if ($row['pharmacy_notes']): ?>
                            <div class="response-section">
                                <h5>📝 Pharmacy Notes:</h5>
                                <p><?php echo nl2br(htmlspecialchars($row['pharmacy_notes'])); ?></p>
                            </div>
                            <?php endif; ?>

                            <?php if ($row['status'] === 'pending'): ?>
                            <div class="response-form">
                                <h5 style="color: #667eea; margin-bottom: 15px;">Provide Your Response</h5>
                                <form method="POST">
                                    <input type="hidden" name="action" value="respond">
                                    <input type="hidden" name="clarification_id" value="<?php echo $row['clarification_id']; ?>">
                                    <textarea name="response_text" placeholder="Enter your response to clarify the prescription..." required></textarea>
                                    <div class="button-group">
                                        <button type="submit" class="btn btn-primary">Submit Response</button>
                                    </div>
                                </form>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php
                    }
                }
                ?>
            </div>
        </div>
    </div>
</body>
</html>
