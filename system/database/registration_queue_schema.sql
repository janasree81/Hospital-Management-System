-- ============================================
-- UNIFIED DIGITAL REGISTRATION & APPOINTMENT SCHEDULER
-- Database Schema for Queue Management, Registration, and Offline Sync
-- ============================================

-- 1. QUEUE MANAGEMENT TABLE
-- Manages real-time queue for walk-ins and kiosk registrations
CREATE TABLE IF NOT EXISTS queue_management (
    queue_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT,
    queue_number INT UNIQUE NOT NULL,
    queue_type ENUM('appointment', 'walk_in', 'general', 'emergency') DEFAULT 'walk_in',
    registration_mode ENUM('online', 'offline', 'kiosk', 'manual') DEFAULT 'kiosk',
    appointment_date DATE NOT NULL,
    appointment_time TIME,
    token_number VARCHAR(50) UNIQUE,
    status ENUM('waiting', 'called', 'in_progress', 'completed', 'no_show', 'cancelled') DEFAULT 'waiting',
    priority INT DEFAULT 0,
    check_in_time DATETIME,
    call_time DATETIME,
    completion_time DATETIME,
    department VARCHAR(100),
    doctor_id INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patient(pid),
    FOREIGN KEY (doctor_id) REFERENCES doctor(docid),
    INDEX idx_date_status (appointment_date, status),
    INDEX idx_appointment_time (appointment_time),
    INDEX idx_priority (priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. APPOINTMENT REGISTRATIONS TABLE
-- Stores all appointment registrations (online, offline, kiosk)
CREATE TABLE IF NOT EXISTS appointment_registrations (
    reg_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone_number VARCHAR(20) NOT NULL,
    date_of_birth DATE,
    gender ENUM('M', 'F', 'Other'),
    address TEXT,
    city VARCHAR(50),
    postal_code VARCHAR(20),
    medical_record_number VARCHAR(50),
    
    -- Appointment Details
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    department VARCHAR(100),
    doctor_preference INT,
    appointment_reason TEXT,
    
    -- Registration Details
    registration_mode ENUM('online', 'offline', 'kiosk', 'walk_in') DEFAULT 'online',
    registration_status ENUM('registered', 'confirmed', 'checked_in', 'completed', 'no_show', 'cancelled') DEFAULT 'registered',
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50),
    registration_fee DECIMAL(10,2),
    
    -- Offline Sync
    sync_status ENUM('synced', 'pending', 'failed') DEFAULT 'synced',
    sync_attempts INT DEFAULT 0,
    last_sync_time DATETIME,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patient(pid),
    FOREIGN KEY (doctor_preference) REFERENCES doctor(docid),
    INDEX idx_registration_date (created_at),
    INDEX idx_appointment_datetime (appointment_date, appointment_time),
    INDEX idx_registration_mode (registration_mode),
    INDEX idx_sync_status (sync_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. QUEUE HISTORY TABLE
-- Audit trail for all queue movements
CREATE TABLE IF NOT EXISTS appointment_queue_history (
    history_id INT PRIMARY KEY AUTO_INCREMENT,
    queue_id INT NOT NULL,
    patient_id INT,
    action VARCHAR(100),
    old_status VARCHAR(50),
    new_status VARCHAR(50),
    old_priority INT,
    new_priority INT,
    changed_by VARCHAR(100),
    change_reason TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (queue_id) REFERENCES queue_management(queue_id),
    FOREIGN KEY (patient_id) REFERENCES patient(pid),
    INDEX idx_queue_id (queue_id),
    INDEX idx_timestamp (timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. OFFLINE SYNC LOG TABLE
-- Tracks offline data synchronization
CREATE TABLE IF NOT EXISTS offline_sync_log (
    sync_id INT PRIMARY KEY AUTO_INCREMENT,
    device_id VARCHAR(100),
    data_type VARCHAR(50),
    record_count INT,
    sync_status ENUM('success', 'partial', 'failed') DEFAULT 'success',
    error_message TEXT,
    local_records INT,
    synced_records INT,
    conflicted_records INT,
    sync_direction ENUM('upload', 'download', 'bidirectional') DEFAULT 'bidirectional',
    last_sync_at DATETIME,
    sync_time_ms INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_device_id (device_id),
    INDEX idx_sync_status (sync_status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. QUEUE SETTINGS TABLE
-- Hospital-specific queue configuration
CREATE TABLE IF NOT EXISTS queue_settings (
    setting_id INT PRIMARY KEY AUTO_INCREMENT,
    department VARCHAR(100),
    max_queue_length INT DEFAULT 50,
    avg_appointment_duration INT DEFAULT 30,
    waiting_time_limit INT DEFAULT 120,
    priority_threshold INT DEFAULT 3,
    auto_call_next TINYINT DEFAULT 1,
    send_sms_reminder TINYINT DEFAULT 1,
    send_email_reminder TINYINT DEFAULT 1,
    sms_reminder_minutes INT DEFAULT 15,
    queue_reset_time TIME DEFAULT '08:00:00',
    max_online_concurrent INT DEFAULT 100,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_department (department),
    INDEX idx_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. APPOINTMENT SLOTS TABLE
-- Doctor availability and appointment slots
CREATE TABLE IF NOT EXISTS appointment_slots (
    slot_id INT PRIMARY KEY AUTO_INCREMENT,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    duration_minutes INT DEFAULT 30,
    slot_status ENUM('available', 'booked', 'blocked', 'break') DEFAULT 'available',
    max_patients INT DEFAULT 1,
    current_booking INT DEFAULT 0,
    is_walk_in_slot TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctor(docid),
    UNIQUE KEY uk_doctor_datetime (doctor_id, appointment_date, appointment_time),
    INDEX idx_date (appointment_date),
    INDEX idx_slot_status (slot_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. PAYMENT RECORDS TABLE
-- Payment tracking for registrations
CREATE TABLE IF NOT EXISTS payment_records (
    payment_id INT PRIMARY KEY AUTO_INCREMENT,
    registration_id INT,
    patient_id INT,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'online', 'insurance') DEFAULT 'cash',
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    transaction_reference VARCHAR(100),
    payment_date DATETIME,
    receipt_number VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (registration_id) REFERENCES appointment_registrations(reg_id),
    FOREIGN KEY (patient_id) REFERENCES patient(pid),
    INDEX idx_payment_status (payment_status),
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. APPOINTMENT REMINDERS TABLE
-- Notification tracking
CREATE TABLE IF NOT EXISTS appointment_reminders (
    reminder_id INT PRIMARY KEY AUTO_INCREMENT,
    registration_id INT,
    patient_id INT,
    reminder_type ENUM('sms', 'email', 'app_notification', 'call'),
    reminder_time DATETIME NOT NULL,
    status ENUM('scheduled', 'sent', 'failed', 'delivered') DEFAULT 'scheduled',
    delivery_status VARCHAR(50),
    delivery_time DATETIME,
    retry_count INT DEFAULT 0,
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (registration_id) REFERENCES appointment_registrations(reg_id),
    FOREIGN KEY (patient_id) REFERENCES patient(pid),
    INDEX idx_reminder_time (reminder_time),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default queue settings
INSERT INTO queue_settings (department, max_queue_length, avg_appointment_duration) VALUES
('General', 50, 30),
('Cardiology', 40, 45),
('Orthopedics', 35, 40),
('Pediatrics', 60, 20),
('Dermatology', 30, 25)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- ============================================
-- INDEX SUMMARY FOR OPTIMIZATION
-- ============================================
-- Queue Performance Indexes:
--   - idx_date_status: Fast queue filtering by date and status
--   - idx_appointment_time: Quick time-based lookups
--   - idx_priority: Priority queue sorting

-- Registration Performance Indexes:
--   - idx_registration_date: Audit and historical queries
--   - idx_appointment_datetime: Slot availability checks
--   - idx_registration_mode: Mode-specific analytics
--   - idx_sync_status: Offline sync monitoring

-- Sync & History Indexes:
--   - appointment_queue_history: Quick audit trails
--   - offline_sync_log: Sync monitoring and debugging
--   - appointment_slots: Fast availability queries
--   - appointment_reminders: Scheduled job queries
