<?php
include '../config/connection.php';
/** @var mysqli $database */

echo "<h1>Setting up User Query Submission Table...</h1>";

$sql = "CREATE TABLE IF NOT EXISTS user_query_submissions (
    submission_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    user_role ENUM('patient', 'doctor', 'nurse', 'admin') NOT NULL,
    query_title VARCHAR(255) NOT NULL,
    query_description TEXT NOT NULL,
    category VARCHAR(100),
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    status ENUM('submitted', 'acknowledged', 'in_progress', 'resolved', 'closed') DEFAULT 'submitted',
    assigned_to INT,
    query_type ENUM('complaint', 'suggestion', 'issue', 'feedback') DEFAULT 'complaint',
    attachment_path VARCHAR(500),
    attachment_type VARCHAR(50),
    response_text TEXT,
    resolved_date DATETIME NULL,
    submission_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    related_complaint_id INT,
    related_patient_id INT,
    INDEX idx_user (user_id),
    INDEX idx_user_role (user_role),
    INDEX idx_status (status),
    INDEX idx_submission_date (submission_date),
    INDEX idx_priority (priority),
    INDEX idx_assigned_to (assigned_to),
    FOREIGN KEY (related_complaint_id) REFERENCES complaints(complaint_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($database->query($sql)) {
    echo "<div style='background: #c8e6c9; color: #2e7d32; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "✅ Table 'user_query_submissions' created successfully!";
    echo "</div>";
} else {
    echo "<div style='background: #ffcdd2; color: #c62828; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "❌ Error: " . $database->error;
    echo "</div>";
}

// Create indexes
$indexes = [
    "CREATE INDEX idx_pending_queries ON user_query_submissions(status, priority, submission_date)",
];

echo "<h2>Creating Indexes...</h2>";
foreach ($indexes as $index_sql) {
    if ($database->query($index_sql)) {
        echo "✅ Index created<br>";
    } else {
        echo "⚠️ Index creation note: " . $database->error . "<br>";
    }
}

echo "<br><br>";
echo "<a href='../admin/dashboard.php' class='btn' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>← Back to Admin Dashboard</a>";
?>
