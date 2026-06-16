-- Complaint & Query Management System Database Schema
-- Created: February 15, 2026

-- 1. Complaint Categories
CREATE TABLE IF NOT EXISTS complaint_categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    priority_weight INT DEFAULT 1,
    escalation_level VARCHAR(50),
    sla_hours INT DEFAULT 24,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Main Complaints Table
CREATE TABLE IF NOT EXISTS complaints (
    complaint_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    complaint_text TEXT NOT NULL,
    complaint_title VARCHAR(255) NOT NULL,
    category_id INT,
    status ENUM('new', 'in_progress', 'resolved', 'closed', 'escalated') DEFAULT 'new',
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    urgency_score INT DEFAULT 50,
    channel_source ENUM('web', 'app', 'phone', 'in_person', 'email') DEFAULT 'web',
    ai_category_confidence DECIMAL(3,2) DEFAULT 0.00,
    ai_suggestions TEXT,
    complaint_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    resolved_date DATETIME NULL,
    resolution_notes TEXT,
    patient_satisfaction_rating INT DEFAULT NULL,
    feedback TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patient(pid),
    FOREIGN KEY (category_id) REFERENCES complaint_categories(category_id),
    INDEX idx_patient (patient_id),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_complaint_date (complaint_date),
    INDEX idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Complaint Attachments
CREATE TABLE IF NOT EXISTS complaint_attachments (
    attachment_id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT,
    file_type VARCHAR(50),
    uploaded_by INT,
    uploaded_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id) ON DELETE CASCADE,
    INDEX idx_complaint (complaint_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Staff Assignments
CREATE TABLE IF NOT EXISTS complaint_assignments (
    assignment_id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    staff_id INT,
    assigned_by INT,
    assigned_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('assigned', 'in_progress', 'completed', 'escalated') DEFAULT 'assigned',
    priority INT DEFAULT 3,
    notes TEXT,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id),
    INDEX idx_complaint (complaint_id),
    INDEX idx_staff (staff_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Complaint Notes & Internal Communication
CREATE TABLE IF NOT EXISTS complaint_notes (
    note_id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    staff_id INT,
    note_text TEXT NOT NULL,
    note_type ENUM('internal', 'customer_facing', 'escalation', 'resolution') DEFAULT 'internal',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id) ON DELETE CASCADE,
    INDEX idx_complaint (complaint_id),
    INDEX idx_created_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Escalation History
CREATE TABLE IF NOT EXISTS complaint_escalations (
    escalation_id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    escalation_level INT DEFAULT 1,
    escalated_from INT,
    escalated_to INT,
    escalation_reason TEXT,
    escalation_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    resolved_date DATETIME NULL,
    status ENUM('pending', 'in_progress', 'resolved') DEFAULT 'pending',
    FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id),
    INDEX idx_complaint (complaint_id),
    INDEX idx_escalation_date (escalation_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. SLA Monitoring
CREATE TABLE IF NOT EXISTS complaint_sla_monitoring (
    sla_id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    category_sla_hours INT DEFAULT 24,
    expected_response_time DATETIME,
    actual_response_time DATETIME NULL,
    expected_resolution_time DATETIME,
    actual_resolution_time DATETIME NULL,
    response_sla_met BOOLEAN DEFAULT FALSE,
    resolution_sla_met BOOLEAN DEFAULT FALSE,
    breach_alert_sent BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id),
    INDEX idx_complaint (complaint_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Complaint Analytics
CREATE TABLE IF NOT EXISTS complaint_analytics (
    analytics_id INT PRIMARY KEY AUTO_INCREMENT,
    report_date DATE NOT NULL UNIQUE,
    total_complaints INT DEFAULT 0,
    new_complaints INT DEFAULT 0,
    resolved_complaints INT DEFAULT 0,
    avg_resolution_time_hours DECIMAL(8,2),
    sla_compliance_percentage DECIMAL(5,2),
    critical_count INT DEFAULT 0,
    high_count INT DEFAULT 0,
    escalated_count INT DEFAULT 0,
    top_category VARCHAR(100),
    patient_satisfaction_avg DECIMAL(3,2),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Notification Log (for tracking patient & staff notifications)
CREATE TABLE IF NOT EXISTS complaint_notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    recipient_type ENUM('patient', 'staff', 'manager') DEFAULT 'patient',
    recipient_id INT,
    notification_type ENUM('filed', 'acknowledged', 'assigned', 'update', 'resolved', 'escalated') DEFAULT 'filed',
    notification_method ENUM('email', 'sms', 'app', 'in_system') DEFAULT 'in_system',
    notification_title VARCHAR(255),
    notification_message TEXT,
    read_status BOOLEAN DEFAULT FALSE,
    sent_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    read_date DATETIME NULL,
    FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id),
    INDEX idx_complaint (complaint_id),
    INDEX idx_recipient (recipient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Query Management - Saved Searches
CREATE TABLE IF NOT EXISTS complaint_queries (
    query_id INT PRIMARY KEY AUTO_INCREMENT,
    query_name VARCHAR(100) NOT NULL,
    query_description TEXT,
    created_by INT NOT NULL,
    status_filter VARCHAR(50),
    priority_filter VARCHAR(50),
    category_filter VARCHAR(100),
    date_from DATE,
    date_to DATE,
    urgency_min INT,
    urgency_max INT,
    sorting_field VARCHAR(50) DEFAULT 'complaint_date',
    sorting_order ENUM('ASC', 'DESC') DEFAULT 'DESC',
    is_public BOOLEAN DEFAULT FALSE,
    is_favorite BOOLEAN DEFAULT FALSE,
    execution_count INT DEFAULT 0,
    last_executed DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_created_by (created_by),
    INDEX idx_is_public (is_public),
    INDEX idx_is_favorite (is_favorite),
    CONSTRAINT fk_query_admin FOREIGN KEY (created_by) REFERENCES admin(admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Query Templates (Pre-built common searches)
CREATE TABLE IF NOT EXISTS query_templates (
    template_id INT PRIMARY KEY AUTO_INCREMENT,
    template_name VARCHAR(100) NOT NULL UNIQUE,
    template_description TEXT,
    template_category VARCHAR(50),
    query_config JSON NOT NULL,
    icon VARCHAR(50),
    color_tag VARCHAR(20),
    usage_count INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_template_category (template_category),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. Query Execution History (Audit trail)
CREATE TABLE IF NOT EXISTS query_execution_history (
    execution_id INT PRIMARY KEY AUTO_INCREMENT,
    query_id INT,
    admin_id INT,
    query_string TEXT,
    results_count INT,
    execution_time_ms DECIMAL(10,2),
    executed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    FOREIGN KEY (query_id) REFERENCES complaint_queries(query_id) ON DELETE SET NULL,
    INDEX idx_admin (admin_id),
    INDEX idx_executed_at (executed_at),
    INDEX idx_query (query_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. Query Suggestions (AI-powered)
CREATE TABLE IF NOT EXISTS query_suggestions (
    suggestion_id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    suggestion_text VARCHAR(255),
    query_params JSON,
    suggested_reason VARCHAR(100),
    clicked_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME,
    INDEX idx_admin (admin_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 14. Shared Query Collections (Query Groups)
CREATE TABLE IF NOT EXISTS query_collections (
    collection_id INT PRIMARY KEY AUTO_INCREMENT,
    collection_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_by INT NOT NULL,
    is_shared BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admin(admin_id),
    INDEX idx_created_by (created_by),
    INDEX idx_is_shared (is_shared)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 15. Collection Queries (M-to-M relationship)
CREATE TABLE IF NOT EXISTS collection_queries (
    collection_query_id INT PRIMARY KEY AUTO_INCREMENT,
    collection_id INT NOT NULL,
    query_id INT NOT NULL,
    display_order INT DEFAULT 0,
    FOREIGN KEY (collection_id) REFERENCES query_collections(collection_id) ON DELETE CASCADE,
    FOREIGN KEY (query_id) REFERENCES complaint_queries(query_id) ON DELETE CASCADE,
    UNIQUE KEY unique_collection_query (collection_id, query_id),
    INDEX idx_collection (collection_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert Default Complaint Categories with AI keywords
INSERT INTO complaint_categories (category_name, description, priority_weight, sla_hours, escalation_level) VALUES
('Medical Quality', 'Issues with medical diagnosis, treatment quality, or clinical care', 5, 4, 'Level 2'),
('Staff Behavior', 'Complaints about staff conduct, professionalism, or attitude', 3, 8, 'Level 1'),
('Billing & Payment', 'Billing errors, overcharging, payment issues', 2, 12, 'Level 1'),
('Facility & Cleanliness', 'Hospital facility, hygiene, room conditions', 2, 24, 'Level 1'),
('Wait Times', 'Long queues, delayed appointments, slow service', 1, 24, 'None'),
('Technology & Systems', 'App issues, online system problems, technical glitches', 2, 8, 'Level 1'),
('Communication', 'Poor communication, lack of updates, unclear instructions', 2, 12, 'Level 1'),
('Medication Issues', 'Wrong medication, dosage errors, side effects', 4, 2, 'Level 3'),
('Privacy & Confidentiality', 'Data breach, privacy violation concerns', 4, 2, 'Level 3'),
('Equipment & Supplies', 'Missing equipment, supply issues, maintenance', 2, 12, 'Level 1'),
('Insurance & Eligibility', 'Insurance claim issues, coverage questions', 2, 24, 'Level 1'),
('Other', 'General queries and miscellaneous issues', 1, 48, 'None');

-- Insert Default Query Templates
INSERT INTO query_templates (template_name, template_description, template_category, query_config, icon, color_tag, is_active) VALUES
('Critical Issues', 'Show all critical priority complaints unresolved', 'priority', '{"priority":"critical","status":["new","in_progress","escalated"]}', '🔴', 'red', TRUE),
('Unresolved High Priority', 'High priority complaints still pending', 'priority', '{"priority":"high","status":["new","in_progress"]}', '🟠', 'orange', TRUE),
('Recent Medical Issues', 'Medical quality complaints from last 7 days', 'category', '{"category":"Medical Quality","days":7}', '⚕️', 'blue', TRUE),
('SLA Violations', 'Complaints exceeding SLA response time', 'sla', '{"sla_breached":true}', '⏰', 'red', TRUE),
('Highly Escalated', 'Complaints escalated 2+ times', 'escalation', '{"escalation_level":">=2"}', '📈', 'darkred', TRUE),
('Patient Rated Low', 'Low satisfaction ratings (≤2)', 'satisfaction', '{"satisfaction_rating":"<=2"}', '😞', 'red', TRUE),
('Resolved This Week', 'Successfully closed complaints this week', 'resolution', '{"status":"closed","resolved_days":7}', '✅', 'green', TRUE);

-- Set SQL_MODE to handle any strict mode issues
SET SQL_MODE='';
