-- Hospital Counter & Queue Management System
-- Handles counter allocation with load balancing

-- Counter Configuration Table
CREATE TABLE IF NOT EXISTS hospital_counters (
    counter_id INT PRIMARY KEY AUTO_INCREMENT,
    counter_name VARCHAR(50) NOT NULL UNIQUE,
    counter_number INT NOT NULL,
    location VARCHAR(100),
    capacity INT DEFAULT 10,
    status ENUM('active', 'inactive', 'maintenance') DEFAULT 'active',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Counter Allocations (real-time queue tracking)
CREATE TABLE IF NOT EXISTS counter_allocations (
    allocation_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    counter_id INT NOT NULL,
    queue_number INT NOT NULL,
    arrival_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    assigned_time TIMESTAMP NULL DEFAULT NULL,
    check_in_time TIMESTAMP NULL DEFAULT NULL,
    called_time TIMESTAMP NULL DEFAULT NULL,
    completed_time TIMESTAMP NULL DEFAULT NULL,
    status ENUM('waiting', 'called', 'in_service', 'completed', 'no_show') DEFAULT 'waiting',
    notes TEXT,
    assigned_by_admin_id INT,
    INDEX idx_status (status),
    INDEX idx_counter_id (counter_id),
    INDEX idx_patient_id (patient_id),
    INDEX idx_assigned_time (assigned_time)
);

-- Counter Service History (for analytics)
CREATE TABLE IF NOT EXISTS counter_service_history (
    history_id INT PRIMARY KEY AUTO_INCREMENT,
    allocation_id INT,
    patient_id INT NOT NULL,
    counter_id INT NOT NULL,
    queue_number INT,
    arrival_time TIMESTAMP NULL DEFAULT NULL,
    assigned_time TIMESTAMP NULL DEFAULT NULL,
    service_start_time TIMESTAMP NULL DEFAULT NULL,
    service_end_time TIMESTAMP NULL DEFAULT NULL,
    service_duration INT COMMENT 'Duration in seconds',
    status VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_counter_id (counter_id),
    INDEX idx_patient_id (patient_id),
    INDEX idx_created_at (created_at)
);

-- Initialize 5 Counters
INSERT INTO hospital_counters (counter_name, counter_number, location, capacity, status, description) VALUES
('Counter 1 - Admission', 1, 'Main Entrance - Admission Desk', 10, 'active', 'Patient admission and check-in'),
('Counter 2 - Registration', 2, 'Ground Floor', 10, 'active', 'Patient registration and documents'),
('Counter 3 - Billing', 3, 'Ground Floor', 10, 'active', 'Billing and payment inquiries'),
('Counter 4 - Pharmacy', 4, 'Ground Floor', 10, 'active', 'Prescription and pharmacy services'),
('Counter 5 - Consultation', 5, 'First Floor', 10, 'active', 'Doctor consultation assistance')
ON DUPLICATE KEY UPDATE status='active';
