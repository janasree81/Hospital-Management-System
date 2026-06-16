-- ============================================================================
-- CONSULTATION & E-PRESCRIPTION PLATFORM DATABASE SCHEMA
-- ============================================================================
-- Comprehensive system for doctor consultations, e-prescriptions, investigations,
-- and referrals with EMR integration, drug interaction checks, and formulary search
-- ============================================================================

-- ============================================================================
-- 1. FORMULARY & DRUG CATALOG
-- ============================================================================

CREATE TABLE IF NOT EXISTS drugs_formulary (
    drug_id INT PRIMARY KEY AUTO_INCREMENT,
    drug_name VARCHAR(255) NOT NULL,
    generic_name VARCHAR(255) NOT NULL,
    drug_category VARCHAR(100) NOT NULL,
    therapeutic_class VARCHAR(100),
    dosage_form VARCHAR(50),
    strength VARCHAR(50),
    manufacturer VARCHAR(255),
    price DECIMAL(10, 2),
    stock_available INT DEFAULT 0,
    status ENUM('active', 'inactive', 'discontinued') DEFAULT 'active',
    approval_status ENUM('approved', 'conditional', 'restricted') DEFAULT 'approved',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_drug_name (drug_name),
    INDEX idx_generic_name (generic_name),
    INDEX idx_category (drug_category),
    INDEX idx_status (status)
);

-- Drug Brands (brands/variants of the same drug)
CREATE TABLE IF NOT EXISTS drug_brands (
    brand_id INT PRIMARY KEY AUTO_INCREMENT,
    drug_id INT NOT NULL,
    brand_name VARCHAR(255) NOT NULL,
    manufacturer VARCHAR(255),
    price DECIMAL(10, 2),
    pack_size VARCHAR(50),
    availability_status ENUM('available', 'low_stock', 'unavailable', 'discontinued') DEFAULT 'available',
    preferred BOOLEAN DEFAULT 0 COMMENT '1 = preferred brand for this drug',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_drug_id (drug_id),
    INDEX idx_brand_name (brand_name),
    INDEX idx_availability (availability_status)
);

-- Drug Interactions Database
CREATE TABLE IF NOT EXISTS drug_interactions (
    interaction_id INT PRIMARY KEY AUTO_INCREMENT,
    drug_id_1 INT NOT NULL,
    drug_id_2 INT NOT NULL,
    interaction_type ENUM('major', 'moderate', 'minor') DEFAULT 'moderate',
    severity_score INT DEFAULT 0 COMMENT '0-100 severity rating',
    interaction_description TEXT,
    management_notes TEXT,
    evidence_level VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_drug_1 (drug_id_1),
    INDEX idx_drug_2 (drug_id_2),
    INDEX idx_interaction_type (interaction_type)
);

-- Drug Contraindications (conditions/patient factors where drug is contraindicated)
CREATE TABLE IF NOT EXISTS drug_contraindications (
    contraindication_id INT PRIMARY KEY AUTO_INCREMENT,
    drug_id INT NOT NULL,
    contraindication_type VARCHAR(100),
    contraindication_value VARCHAR(255),
    severity ENUM('absolute', 'relative', 'caution') DEFAULT 'caution',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_drug_id (drug_id)
);

CREATE TABLE IF NOT EXISTS drugs_dosage_guidelines (
    guideline_id INT PRIMARY KEY AUTO_INCREMENT,
    drug_id INT NOT NULL,
    patient_age_min INT COMMENT 'Minimum age in years (0 = all ages)',
    patient_age_max INT COMMENT 'Maximum age in years (0 = unlimited)',
    dose_value DECIMAL(10, 2),
    dose_unit VARCHAR(50),
    frequency VARCHAR(100),
    route VARCHAR(50),
    max_daily_dose DECIMAL(10, 2),
    duration_max INT COMMENT 'Maximum duration in days (0 = as needed)',
    special_instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_drug_id (drug_id),
    INDEX idx_age_range (patient_age_min, patient_age_max)
);

-- ============================================================================
-- 2. CONSULTATIONS
-- ============================================================================

CREATE TABLE IF NOT EXISTS consultations (
    consultation_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    consultation_type ENUM('general', 'follow_up', 'emergency', 'telemedicine') DEFAULT 'general',
    consultation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    department VARCHAR(100),
    reason_for_visit TEXT,
    chief_complaint VARCHAR(255),
    status ENUM('ongoing', 'completed', 'cancelled') DEFAULT 'ongoing',
    consultation_notes LONGTEXT,
    physical_examination TEXT,
    vital_signs JSON COMMENT '{"temperature": 98.6, "bp": "120/80", "hr": 72, "rr": 20}',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_patient_id (patient_id),
    INDEX idx_doctor_id (doctor_id),
    INDEX idx_consultation_date (consultation_date),
    INDEX idx_status (status)
);

-- Consultation Diagnoses (ICD codes)
CREATE TABLE IF NOT EXISTS consultation_diagnoses (
    diagnosis_id INT PRIMARY KEY AUTO_INCREMENT,
    consultation_id INT NOT NULL,
    icd_code VARCHAR(20),
    diagnosis_description VARCHAR(255),
    is_primary BOOLEAN DEFAULT 0,
    severity ENUM('mild', 'moderate', 'severe', 'critical') DEFAULT 'moderate',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_consultation_id (consultation_id),
    INDEX idx_icd_code (icd_code)
);

-- Cross-Consultations / Referrals within hospital
CREATE TABLE IF NOT EXISTS cross_consultations (
    cross_consult_id INT PRIMARY KEY AUTO_INCREMENT,
    consultation_id INT NOT NULL,
    requested_by_doctor_id INT NOT NULL,
    requested_from_department VARCHAR(100),
    consulting_doctor_id INT,
    status ENUM('requested', 'accepted', 'rejected', 'completed') DEFAULT 'requested',
    urgent BOOLEAN DEFAULT 0,
    reason_for_consult TEXT,
    consultant_notes TEXT,
    requested_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_date TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_consultation_id (consultation_id),
    INDEX idx_requested_by (requested_by_doctor_id),
    INDEX idx_consulting_doctor (consulting_doctor_id),
    INDEX idx_status (status)
);

-- ============================================================================
-- 3. E-PRESCRIPTIONS
-- ============================================================================

CREATE TABLE IF NOT EXISTS prescriptions (
    prescription_id INT PRIMARY KEY AUTO_INCREMENT,
    consultation_id INT NOT NULL,
    patient_id INT NOT NULL,
    prescribed_by_doctor_id INT NOT NULL,
    prescription_type ENUM('new', 'repeat', 'refill') DEFAULT 'new',
    prescription_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('draft', 'validated', 'sent_to_pharmacy', 'dispensed', 'cancelled', 'expired') DEFAULT 'draft',
    digital_signature VARCHAR(500),
    signature_timestamp TIMESTAMP NULL,
    special_instructions TEXT,
    patient_instructions TEXT,
    refill_count INT DEFAULT 0,
    refill_allowed INT DEFAULT 0,
    expiry_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_patient_id (patient_id),
    INDEX idx_prescribed_by (prescribed_by_doctor_id),
    INDEX idx_consultation_id (consultation_id),
    INDEX idx_prescription_date (prescription_date),
    INDEX idx_status (status)
);

-- Prescription Items (individual drug entries in a prescription)
CREATE TABLE IF NOT EXISTS prescription_items (
    prescription_item_id INT PRIMARY KEY AUTO_INCREMENT,
    prescription_id INT NOT NULL,
    drug_id INT NOT NULL,
    brand_id INT,
    dose_value DECIMAL(10, 2) NOT NULL,
    dose_unit VARCHAR(50) NOT NULL,
    frequency VARCHAR(100) NOT NULL COMMENT 'e.g., once daily, twice daily',
    route_of_admin VARCHAR(50) NOT NULL COMMENT 'oral, IV, IM, topical, etc.',
    duration_days INT,
    quantity INT,
    special_instructions TEXT,
    substitution_allowed BOOLEAN DEFAULT 0,
    interaction_risk_level ENUM('none', 'low', 'moderate', 'high', 'critical') DEFAULT 'none',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_prescription_id (prescription_id),
    INDEX idx_drug_id (drug_id),
    INDEX idx_brand_id (brand_id)
);

-- Prescription Validation & Flag System
CREATE TABLE IF NOT EXISTS prescription_validations (
    validation_id INT PRIMARY KEY AUTO_INCREMENT,
    prescription_id INT NOT NULL,
    prescription_item_id INT,
    validation_type ENUM('drug_interaction', 'contraindication', 'dosage_check', 'allergy_check', 'renal_function', 'hepatic_function', 'age_appropriate') DEFAULT 'drug_interaction',
    severity ENUM('info', 'warning', 'error', 'critical') DEFAULT 'warning',
    message TEXT,
    flag_status ENUM('flagged', 'reviewed', 'acknowledged', 'overridden') DEFAULT 'flagged',
    reviewed_by_doctor_id INT,
    review_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_prescription_id (prescription_id),
    INDEX idx_flag_status (flag_status)
);

-- Prescription History (for refills and dispensing)
CREATE TABLE IF NOT EXISTS prescription_history (
    history_id INT PRIMARY KEY AUTO_INCREMENT,
    prescription_id INT NOT NULL,
    action_type ENUM('created', 'validated', 'signed', 'sent_to_pharmacy', 'dispensed', 'partially_dispensed', 'refilled', 'cancelled') DEFAULT 'created',
    action_by_role VARCHAR(50),
    action_by_id INT,
    action_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    INDEX idx_prescription_id (prescription_id),
    INDEX idx_action_timestamp (action_timestamp)
);

-- ============================================================================
-- 4. INVESTIGATION ORDERS
-- ============================================================================

CREATE TABLE IF NOT EXISTS investigation_orders (
    order_id INT PRIMARY KEY AUTO_INCREMENT,
    consultation_id INT NOT NULL,
    patient_id INT NOT NULL,
    ordered_by_doctor_id INT NOT NULL,
    investigation_type ENUM('lab', 'imaging', 'ecg', 'echo', 'endoscopy', 'biopsy', 'other') DEFAULT 'lab',
    investigation_name VARCHAR(255) NOT NULL,
    investigation_code VARCHAR(50),
    clinical_indication TEXT,
    urgency ENUM('routine', 'urgent', 'stat') DEFAULT 'routine',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('ordered', 'in_progress', 'completed', 'report_ready', 'cancelled') DEFAULT 'ordered',
    estimated_completion_date DATE,
    priority_level INT DEFAULT 0 COMMENT '0=normal, 1=urgent, 2=stat',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_patient_id (patient_id),
    INDEX idx_ordered_by (ordered_by_doctor_id),
    INDEX idx_consultation_id (consultation_id),
    INDEX idx_status (status)
);

-- Investigation Order Details (panel of tests)
CREATE TABLE IF NOT EXISTS investigation_order_items (
    order_item_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    test_name VARCHAR(255) NOT NULL,
    test_code VARCHAR(50),
    reference_range TEXT,
    special_instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_id (order_id)
);

-- Investigation Results
CREATE TABLE IF NOT EXISTS investigation_results (
    result_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    order_item_id INT,
    result_value VARCHAR(255),
    result_unit VARCHAR(50),
    reference_range VARCHAR(100),
    abnormal_flag BOOLEAN DEFAULT 0,
    result_status ENUM('pending', 'preliminary', 'final', 'amended') DEFAULT 'pending',
    test_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_by_technician INT,
    reviewed_by_doctor_id INT,
    interpretation_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_id (order_id),
    INDEX idx_result_status (result_status)
);

-- ============================================================================
-- 5. REFERRALS (EXTERNAL)
-- ============================================================================

CREATE TABLE IF NOT EXISTS referrals (
    referral_id INT PRIMARY KEY AUTO_INCREMENT,
    consultation_id INT NOT NULL,
    patient_id INT NOT NULL,
    referred_by_doctor_id INT NOT NULL,
    referred_to_facility_name VARCHAR(255),
    referred_to_department VARCHAR(100),
    referred_to_doctor_name VARCHAR(255),
    referred_to_specialty VARCHAR(100),
    referral_reason TEXT,
    urgency ENUM('routine', 'urgent', 'emergency') DEFAULT 'routine',
    referral_type ENUM('specialist', 'secondary_care', 'tertiary_care', 'diagnostic') DEFAULT 'specialist',
    referral_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'accepted', 'completed', 'rejected', 'cancelled') DEFAULT 'pending',
    expected_completion_date DATE,
    supporting_documents TEXT COMMENT 'JSON array of document names',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_patient_id (patient_id),
    INDEX idx_referred_by (referred_by_doctor_id),
    INDEX idx_referral_date (referral_date),
    INDEX idx_status (status)
);

-- ============================================================================
-- 6. PHARMACY OPERATIONS
-- ============================================================================

CREATE TABLE IF NOT EXISTS pharmacy_orders (
    pharmacy_order_id INT PRIMARY KEY AUTO_INCREMENT,
    prescription_id INT NOT NULL,
    patient_id INT NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'preparing', 'ready', 'dispensed', 'partially_dispensed', 'cancelled') DEFAULT 'pending',
    verified_by_pharmacist_id INT,
    verification_timestamp TIMESTAMP NULL,
    dispensed_by_pharmacist_id INT,
    dispensed_at TIMESTAMP NULL,
    dispensed_brand_info JSON COMMENT 'Store actual brands dispensed',
    notes_from_pharmacy TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_prescription_id (prescription_id),
    INDEX idx_patient_id (patient_id),
    INDEX idx_status (status)
);

-- Pharmacy Order Verification Log
CREATE TABLE IF NOT EXISTS pharmacy_verification_log (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    pharmacy_order_id INT NOT NULL,
    verification_type ENUM('drug_interaction', 'contraindication', 'quantity', 'brand_availability', 'price', 'patient_allergy', 'general_check') DEFAULT 'general_check',
    checked_by_pharmacist_id INT NOT NULL,
    finding VARCHAR(500),
    action_taken VARCHAR(500),
    status ENUM('approved', 'rejected', 'requires_doctor_contact') DEFAULT 'approved',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pharmacy_order_id (pharmacy_order_id),
    INDEX idx_checked_by (checked_by_pharmacist_id)
);

-- ============================================================================
-- 7. PATIENT NOTIFICATIONS
-- ============================================================================

CREATE TABLE IF NOT EXISTS consultation_notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    notification_type ENUM('prescription_ready', 'investigation_result', 'follow_up_reminder', 'referral_status', 'sample_ready', 'medication_dispensed', 'consultation_scheduled', 'doctor_message') DEFAULT 'prescription_ready',
    title VARCHAR(255),
    message TEXT,
    related_entity_type VARCHAR(50),
    related_entity_id INT,
    priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
    send_via ENUM('sms', 'email', 'app', 'all') DEFAULT 'app',
    is_read BOOLEAN DEFAULT 0,
    read_at TIMESTAMP NULL,
    send_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_patient_id (patient_id),
    INDEX idx_notification_type (notification_type),
    INDEX idx_is_read (is_read)
);

-- ============================================================================
-- 8. EMR AUDIT & TRACKING
-- ============================================================================

CREATE TABLE IF NOT EXISTS emr_audit_log (
    audit_id INT PRIMARY KEY AUTO_INCREMENT,
    record_type ENUM('consultation', 'prescription', 'investigation', 'referral') DEFAULT 'consultation',
    record_id INT,
    action_type ENUM('created', 'updated', 'viewed', 'exported', 'deleted') DEFAULT 'created',
    actor_id INT,
    actor_role VARCHAR(50),
    changes_made JSON COMMENT 'Track what fields changed',
    ip_address VARCHAR(50),
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_record_type (record_type),
    INDEX idx_timestamp (timestamp)
);

-- ============================================================================
-- 9. SYSTEM CONFIGURATION & DEFAULTS
-- ============================================================================

CREATE TABLE IF NOT EXISTS consultation_settings (
    setting_id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type VARCHAR(50),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================================
-- 10. SAMPLE DATA - DRUG FORMULARY
-- ============================================================================

INSERT INTO drugs_formulary (drug_name, generic_name, drug_category, therapeutic_class, dosage_form, strength, manufacturer, price, approval_status) VALUES
('Paracetamol', 'Paracetamol', 'Analgesic', 'Antipyretic', 'Tablet', '500mg', 'Generic Pharma', 2.50, 'approved'),
('Ibuprofen', 'Ibuprofen', 'NSAID', 'Anti-inflammatory', 'Tablet', '400mg', 'Generic Pharma', 3.50, 'approved'),
('Amoxicillin', 'Amoxicillin', 'Antibiotic', ' Beta-lactam', 'Capsule', '500mg', 'Generic Pharma', 5.00, 'approved'),
('Omeprazole', 'Omeprazole', 'Gastric', 'Proton Pump Inhibitor', 'Capsule', '20mg', 'Generic Pharma', 4.00, 'approved'),
('Atorvastatin', 'Atorvastatin', 'Cardiovascular', 'Statin', 'Tablet', '10mg', 'Generic Pharma', 6.00, 'approved'),
('Lisinopril', 'Lisinopril', 'Cardiovascular', 'ACE Inhibitor', 'Tablet', '5mg', 'Generic Pharma', 7.00, 'approved'),
('Metformin', 'Metformin', 'Endocrine', 'Antidiabetic', 'Tablet', '500mg', 'Generic Pharma', 3.00, 'approved'),
('Levothyroxine', 'Levothyroxine', 'Endocrine', 'Thyroid Hormone', 'Tablet', '50mcg', 'Generic Pharma', 2.00, 'approved'),
('Ciprofloxacin', 'Ciprofloxacin', 'Antibiotic', 'Fluoroquinolone', 'Tablet', '500mg', 'Generic Pharma', 8.00, 'approved'),
('Azithromycin', 'Azithromycin', 'Antibiotic', 'Macrolide', 'Tablet', '250mg', 'Generic Pharma', 6.50, 'approved')
ON DUPLICATE KEY UPDATE drug_name=VALUES(drug_name);

-- ============================================================================
-- Initial Drug Interactions (Sample)
-- ============================================================================

INSERT INTO drug_interactions (drug_id_1, drug_id_2, interaction_type, severity_score, interaction_description, management_notes) VALUES
(3, 1, 'minor', 15, 'Amoxicillin may reduce effectiveness of other drugs', 'Monitor for efficacy'),
(5, 6, 'moderate', 45, 'Atorvastatin and Lisinopril - moderate interaction', 'Monitor liver function'),
(7, 8, 'moderate', 40, 'Metformin and Levothyroxine may interact', 'Space doses 4 hours apart')
ON DUPLICATE KEY UPDATE interaction_description=VALUES(interaction_description);

-- ============================================================================
-- Initial System Configuration
-- ============================================================================

INSERT INTO consultation_settings (setting_key, setting_value, setting_type, description) VALUES
('prescription_validation_enabled', '1', 'boolean', 'Enable automatic prescription validation'),
('drug_interaction_check_enabled', '1', 'boolean', 'Enable drug interaction checking'),
('max_prescription_validity_days', '30', 'integer', 'Maximum days prescription remains valid'),
('refill_check_balance', '1', 'boolean', 'Check patient balance before dispensing'),
('pharmacy_verification_required', '1', 'boolean', 'Require pharmacist verification before dispensing'),
('doctor_signature_required', '1', 'boolean', 'Require digital signature for e-prescriptions'),
('investigation_turnaround_time', '24', 'integer', 'Expected turnaround time for investigations in hours'),
('referral_tracking_enabled', '1', 'boolean', 'Enable referral status tracking')
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value);
