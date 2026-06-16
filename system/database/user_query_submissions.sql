-- User Query Submissions Table
-- Allows Patients, Doctors, and Nurses to raise queries/complaints

CREATE TABLE IF NOT EXISTS user_query_submissions (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- MariaDB-compatible index for admin query listing
CREATE INDEX idx_pending_queries ON user_query_submissions(status, priority, submission_date);
