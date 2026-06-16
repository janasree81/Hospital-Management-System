<?php
/**
 * Consultation & E-Prescription System: Database Initialization
 * Initialize all tables and load sample data
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../system/config/connection.php';

/** @var mysqli $database */

$init_status = [];
$errors = [];

function logStatus($message, $success = true) {
    global $init_status;
    $init_status[] = [
        'message' => $message,
        'success' => $success,
        'time' => date('Y-m-d H:i:s')
    ];
}

try {
    // ============ TABLE CREATION ============
    
    logStatus('Starting consultation system initialization...');

    // 1. Drugs Formulary
    $sql = "CREATE TABLE IF NOT EXISTS drugs_formulary (
        drug_id INT PRIMARY KEY AUTO_INCREMENT,
        drug_name VARCHAR(100) NOT NULL UNIQUE,
        generic_name VARCHAR(100),
        therapeutic_class VARCHAR(50),
        strength VARCHAR(50),
        approval_status ENUM('approved', 'restricted', 'investigational') DEFAULT 'approved',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (drug_name)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created drugs_formulary table');
    } else {
        logStatus('❌ Failed to create drugs_formulary: ' . $database->error, false);
    }

    // 2. Drug Brands
    $sql = "CREATE TABLE IF NOT EXISTS drug_brands (
        brand_id INT PRIMARY KEY AUTO_INCREMENT,
        drug_id INT NOT NULL,
        brand_name VARCHAR(100) NOT NULL,
        manufacturer VARCHAR(100),
        price_per_unit DECIMAL(10,2),
        stock_available INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (drug_id) REFERENCES drugs_formulary(drug_id),
        INDEX (drug_id)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created drug_brands table');
    } else {
        logStatus('❌ Failed to create drug_brands: ' . $database->error, false);
    }

    // 3. Drug Interactions
    $sql = "CREATE TABLE IF NOT EXISTS drug_interactions (
        interaction_id INT PRIMARY KEY AUTO_INCREMENT,
        drug_id_1 INT NOT NULL,
        drug_id_2 INT NOT NULL,
        severity_score INT CHECK (severity_score BETWEEN 0 AND 100),
        interaction_description TEXT,
        management TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (drug_id_1) REFERENCES drugs_formulary(drug_id),
        FOREIGN KEY (drug_id_2) REFERENCES drugs_formulary(drug_id),
        UNIQUE KEY (drug_id_1, drug_id_2),
        INDEX (drug_id_1, drug_id_2)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created drug_interactions table');
    } else {
        logStatus('❌ Failed to create drug_interactions: ' . $database->error, false);
    }

    // 4. Drug Contraindications
    $sql = "CREATE TABLE IF NOT EXISTS drug_contraindications (
        contraindication_id INT PRIMARY KEY AUTO_INCREMENT,
        drug_id INT NOT NULL,
        condition_code VARCHAR(20),
        condition_name VARCHAR(100),
        severity ENUM('mild', 'moderate', 'severe', 'critical') DEFAULT 'moderate',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (drug_id) REFERENCES drugs_formulary(drug_id),
        INDEX (drug_id)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created drug_contraindications table');
    } else {
        logStatus('❌ Failed to create drug_contraindications: ' . $database->error, false);
    }

    // 5. Dosage Guidelines
    $sql = "CREATE TABLE IF NOT EXISTS drugs_dosage_guidelines (
        guideline_id INT PRIMARY KEY AUTO_INCREMENT,
        drug_id INT NOT NULL,
        age_min INT DEFAULT 0,
        age_max INT DEFAULT 120,
        min_dose_value DECIMAL(10,2),
        max_dose_value DECIMAL(10,2),
        dose_unit VARCHAR(20),
        frequency VARCHAR(50),
        route_of_admin VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (drug_id) REFERENCES drugs_formulary(drug_id),
        INDEX (drug_id)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created drugs_dosage_guidelines table');
    } else {
        logStatus('❌ Failed to create drugs_dosage_guidelines: ' . $database->error, false);
    }

    // 6. Consultations
    $sql = "CREATE TABLE IF NOT EXISTS consultations (
        consultation_id INT PRIMARY KEY AUTO_INCREMENT,
        patient_id INT NOT NULL,
        doctor_id INT NOT NULL,
        consultation_type ENUM('general', 'follow_up', 'emergency', 'telemedicine') DEFAULT 'general',
        department VARCHAR(100),
        reason_for_visit TEXT,
        chief_complaint VARCHAR(255),
        consultation_notes TEXT,
        physical_examination TEXT,
        vital_signs JSON,
        status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (patient_id),
        INDEX (doctor_id),
        INDEX (consultation_id)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created consultations table');
    } else {
        logStatus('❌ Failed to create consultations: ' . $database->error, false);
    }

    // 7. Consultation Diagnoses
    $sql = "CREATE TABLE IF NOT EXISTS consultation_diagnoses (
        diagnosis_id INT PRIMARY KEY AUTO_INCREMENT,
        consultation_id INT NOT NULL,
        icd_code VARCHAR(20),
        diagnosis_description VARCHAR(255),
        is_primary BOOLEAN DEFAULT false,
        severity ENUM('mild', 'moderate', 'severe', 'critical') DEFAULT 'moderate',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (consultation_id) REFERENCES consultations(consultation_id),
        INDEX (consultation_id)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created consultation_diagnoses table');
    } else {
        logStatus('❌ Failed to create consultation_diagnoses: ' . $database->error, false);
    }

    // 8. Prescriptions
    $sql = "CREATE TABLE IF NOT EXISTS prescriptions (
        prescription_id INT PRIMARY KEY AUTO_INCREMENT,
        consultation_id INT NOT NULL,
        patient_id INT NOT NULL,
        prescribed_by_doctor_id INT NOT NULL,
        prescription_type ENUM('new', 'refill') DEFAULT 'new',
        status ENUM('draft', 'validated', 'signed', 'sent_to_pharmacy', 'dispensed', 'cancelled') DEFAULT 'draft',
        special_instructions TEXT,
        patient_instructions TEXT,
        refill_allowed INT DEFAULT 0,
        expiry_date DATE,
        digital_signature VARCHAR(255),
        signature_timestamp TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (consultation_id) REFERENCES consultations(consultation_id),
        INDEX (patient_id),
        INDEX (prescribed_by_doctor_id),
        INDEX (status)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created prescriptions table');
    } else {
        logStatus('❌ Failed to create prescriptions: ' . $database->error, false);
    }

    // 9. Prescription Items
    $sql = "CREATE TABLE IF NOT EXISTS prescription_items (
        item_id INT PRIMARY KEY AUTO_INCREMENT,
        prescription_id INT NOT NULL,
        drug_id INT NOT NULL,
        brand_id INT,
        dose_value DECIMAL(10,2),
        dose_unit VARCHAR(20),
        frequency VARCHAR(50),
        route_of_admin VARCHAR(50),
        duration_days INT,
        quantity INT,
        special_instructions TEXT,
        substitution_allowed BOOLEAN DEFAULT true,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (prescription_id) REFERENCES prescriptions(prescription_id),
        FOREIGN KEY (drug_id) REFERENCES drugs_formulary(drug_id),
        FOREIGN KEY (brand_id) REFERENCES drug_brands(brand_id),
        INDEX (prescription_id)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created prescription_items table');
    } else {
        logStatus('❌ Failed to create prescription_items: ' . $database->error, false);
    }

    // 10. Prescription Validations
    $sql = "CREATE TABLE IF NOT EXISTS prescription_validations (
        validation_id INT PRIMARY KEY AUTO_INCREMENT,
        prescription_id INT NOT NULL,
        validation_type VARCHAR(50),
        severity ENUM('info', 'warning', 'critical') DEFAULT 'info',
        message TEXT,
        flag_status ENUM('pending', 'approved', 'overridden', 'flagged') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (prescription_id) REFERENCES prescriptions(prescription_id),
        INDEX (prescription_id)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created prescription_validations table');
    } else {
        logStatus('❌ Failed to create prescription_validations: ' . $database->error, false);
    }

    // 11. Pharmacy Orders
    $sql = "CREATE TABLE IF NOT EXISTS pharmacy_orders (
        pharmacy_order_id INT PRIMARY KEY AUTO_INCREMENT,
        prescription_id INT NOT NULL,
        patient_id INT NOT NULL,
        order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('pending', 'preparing', 'ready', 'dispensed', 'rejected') DEFAULT 'pending',
        pharmacist_id INT,
        rejection_reason TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (prescription_id) REFERENCES prescriptions(prescription_id),
        INDEX (patient_id),
        INDEX (status)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created pharmacy_orders table');
    } else {
        logStatus('❌ Failed to create pharmacy_orders: ' . $database->error, false);
    }

        // 11b. Prescription History
        $sql = "CREATE TABLE IF NOT EXISTS prescription_history (
            history_id INT PRIMARY KEY AUTO_INCREMENT,
            prescription_id INT NOT NULL,
            action_type VARCHAR(50),
            action_by_role VARCHAR(20),
            action_by_id INT,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (prescription_id) REFERENCES prescriptions(prescription_id),
            INDEX (prescription_id)
        ) ENGINE=InnoDB";

        if ($database->query($sql)) {
            logStatus('✅ Created prescription_history table');
        } else {
            logStatus('❌ Failed to create prescription_history: ' . $database->error, false);
        }

        // 11c. Cross Consultations
        $sql = "CREATE TABLE IF NOT EXISTS cross_consultations (
            cross_consult_id INT PRIMARY KEY AUTO_INCREMENT,
            consultation_id INT NOT NULL,
            requested_by_doctor_id INT NOT NULL,
            requested_from_department VARCHAR(100),
            status ENUM('requested', 'accepted', 'completed', 'cancelled') DEFAULT 'requested',
            urgent BOOLEAN DEFAULT false,
            reason_for_consult TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (consultation_id) REFERENCES consultations(consultation_id),
            INDEX (consultation_id)
        ) ENGINE=InnoDB";

        if ($database->query($sql)) {
            logStatus('✅ Created cross_consultations table');
        } else {
            logStatus('❌ Failed to create cross_consultations: ' . $database->error, false);
        }

    // 12. Investigation Orders
    $sql = "CREATE TABLE IF NOT EXISTS investigation_orders (
        order_id INT PRIMARY KEY AUTO_INCREMENT,
        consultation_id INT NOT NULL,
        patient_id INT NOT NULL,
        ordered_by_doctor_id INT NOT NULL,
        investigation_type ENUM('lab', 'imaging', 'ecg', 'echo', 'endoscopy', 'biopsy', 'other') DEFAULT 'lab',
        investigation_name VARCHAR(150),
        investigation_code VARCHAR(50),
        clinical_indication TEXT,
        urgency ENUM('routine', 'urgent', 'stat') DEFAULT 'routine',
        status ENUM('ordered', 'in_progress', 'completed', 'cancelled') DEFAULT 'ordered',
        estimated_completion_date DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (consultation_id) REFERENCES consultations(consultation_id),
        INDEX (patient_id),
        INDEX (status)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created investigation_orders table');
    } else {
        logStatus('❌ Failed to create investigation_orders: ' . $database->error, false);
    }

    // 12b. Investigation Order Items
    $sql = "CREATE TABLE IF NOT EXISTS investigation_order_items (
        item_id INT PRIMARY KEY AUTO_INCREMENT,
        order_id INT NOT NULL,
        test_name VARCHAR(150) NOT NULL,
        test_code VARCHAR(50),
        special_instructions TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES investigation_orders(order_id),
        INDEX (order_id)
    ) ENGINE=InnoDB";

    if ($database->query($sql)) {
        logStatus('✅ Created investigation_order_items table');
    } else {
        logStatus('❌ Failed to create investigation_order_items: ' . $database->error, false);
    }

    // 13. Investigation Results
    $sql = "CREATE TABLE IF NOT EXISTS investigation_results (
        result_id INT PRIMARY KEY AUTO_INCREMENT,
        order_id INT NOT NULL,
        test_name VARCHAR(100),
        result_value VARCHAR(100),
        result_unit VARCHAR(50),
        normal_range VARCHAR(100),
        is_abnormal BOOLEAN DEFAULT false,
        result_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES investigation_orders(order_id),
        INDEX (order_id)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created investigation_results table');
    } else {
        logStatus('❌ Failed to create investigation_results: ' . $database->error, false);
    }

    // 14. Referrals
    $sql = "CREATE TABLE IF NOT EXISTS referrals (
        referral_id INT PRIMARY KEY AUTO_INCREMENT,
        consultation_id INT NOT NULL,
        patient_id INT NOT NULL,
        referred_by_doctor_id INT NOT NULL,
        referred_to_facility_name VARCHAR(150),
        referred_to_department VARCHAR(100),
        referred_to_doctor_name VARCHAR(100),
        referred_to_specialty VARCHAR(100),
        referral_reason TEXT,
        urgency ENUM('routine', 'urgent', 'emergency') DEFAULT 'routine',
        referral_type ENUM('internal', 'external') DEFAULT 'internal',
        expected_completion_date DATE,
        status ENUM('open', 'in_progress', 'completed', 'cancelled') DEFAULT 'open',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (consultation_id) REFERENCES consultations(consultation_id),
        INDEX (patient_id)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created referrals table');
    } else {
        logStatus('❌ Failed to create referrals: ' . $database->error, false);
    }

    // 15. Consultation Notifications
    $sql = "CREATE TABLE IF NOT EXISTS consultation_notifications (
        notification_id INT PRIMARY KEY AUTO_INCREMENT,
        patient_id INT NOT NULL,
        notification_type VARCHAR(50) DEFAULT 'prescription',
        title VARCHAR(150),
        message TEXT,
        send_via VARCHAR(20) DEFAULT 'app',
        delivery_status ENUM('pending', 'sent', 'delivered', 'failed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        sent_at TIMESTAMP NULL,
        INDEX (patient_id),
        INDEX (delivery_status)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created consultation_notifications table');
    } else {
        logStatus('❌ Failed to create consultation_notifications: ' . $database->error, false);
    }

    // 16. EMR Audit Log
    $sql = "CREATE TABLE IF NOT EXISTS emr_audit_log (
        audit_id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT,
        user_role VARCHAR(50),
        action_type VARCHAR(100),
        resource_type VARCHAR(100),
        resource_id INT,
        old_data JSON,
        new_data JSON,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (user_id),
        INDEX (created_at)
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created emr_audit_log table');
    } else {
        logStatus('❌ Failed to create emr_audit_log: ' . $database->error, false);
    }

    // 17. Consultation Settings
    $sql = "CREATE TABLE IF NOT EXISTS consultation_settings (
        setting_id INT PRIMARY KEY AUTO_INCREMENT,
        setting_name VARCHAR(100) UNIQUE,
        setting_value VARCHAR(255),
        setting_type VARCHAR(20),
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";
    
    if ($database->query($sql)) {
        logStatus('✅ Created consultation_settings table');
    } else {
        logStatus('❌ Failed to create consultation_settings: ' . $database->error, false);
    }

    // ============ SAMPLE DATA INSERTION ============

    logStatus('Loading sample drug data...');

    $drugs = [
        ['Paracetamol (Acetaminophen)', 'Paracetamol', 'Analgesic', '500mg'],
        ['Ibuprofen', 'Ibuprofen', 'NSAID', '400mg'],
        ['Amoxicillin', 'Amoxicillin', 'Antibiotic', '500mg'],
        ['Omeprazole', 'Omeprazole', 'PPI', '20mg'],
        ['Atorvastatin', 'Atorvastatin', 'Statin', '10mg'],
        ['Lisinopril', 'Lisinopril', 'ACE Inhibitor', '10mg'],
        ['Metformin', 'Metformin', 'Antidiabetic', '500mg'],
        ['Levothyroxine', 'Levothyroxine', 'Thyroid', '50mcg'],
        ['Ciprofloxacin', 'Ciprofloxacin', 'Antibiotic', '500mg'],
        ['Azithromycin', 'Azithromycin', 'Antibiotic', '250mg'],
    ];

    $inserted_drugs = 0;
    foreach ($drugs as [$name, $generic, $class, $strength]) {
        $sql = "INSERT IGNORE INTO drugs_formulary (drug_name, generic_name, therapeutic_class, strength) VALUES (?, ?, ?, ?)";
        $stmt = $database->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ssss", $name, $generic, $class, $strength);
            if ($stmt->execute()) {
                $inserted_drugs++;
            }
        }
    }
    logStatus("✅ Loaded $inserted_drugs drug records");

    // Sample Interactions
    logStatus('Loading sample drug interactions...');
    $interactions = [
        [1, 2, 60, 'Paracetamol + Ibuprofen increases GI toxicity'],
        [2, 5, 45, 'NSAIDs reduced effectiveness of statins'],
        [3, 6, 30, 'Amoxicillin may interact with ACE inhibitors'],
    ];

    $inserted_interactions = 0;
    foreach ($interactions as [$drug1, $drug2, $severity, $desc]) {
        $sql = "INSERT IGNORE INTO drug_interactions (drug_id_1, drug_id_2, severity_score, interaction_description) VALUES (?, ?, ?, ?)";
        $stmt = $database->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("iiis", $drug1, $drug2, $severity, $desc);
            if ($stmt->execute()) {
                $inserted_interactions++;
            }
        }
    }
    logStatus("✅ Loaded $inserted_interactions interaction records");

    // System Configuration
    logStatus('Initializing system settings...');
    $settings = [
        ['prescription_validation_enabled', '1', 'boolean', 'Enable prescription validation checks'],
        ['digital_signature_required', '1', 'boolean', 'Require digital signatures for prescriptions'],
        ['interaction_check_enabled', '1', 'boolean', 'Enable drug interaction checking'],
        ['allergy_check_enabled', '1', 'boolean', 'Enable patient allergy checking'],
        ['max_refills_default', '3', 'integer', 'Default maximum refills for prescriptions'],
        ['prescription_expiry_days', '90', 'integer', 'Days before prescription expires'],
        ['pharmacy_order_timeout_minutes', '120', 'integer', 'Minutes to complete pharmacy order'],
        ['audit_logging_enabled', '1', 'boolean', 'Enable EMR audit logging'],
    ];

    $inserted_settings = 0;
    foreach ($settings as [$setting_name, $value, $type, $desc]) {
        $sql = "INSERT IGNORE INTO consultation_settings (setting_name, setting_value, setting_type, description) VALUES (?, ?, ?, ?)";
        $stmt = $database->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ssss", $setting_name, $value, $type, $desc);
            if ($stmt->execute()) {
                $inserted_settings++;
            }
        }
    }
    logStatus("✅ Loaded $inserted_settings system settings");

    logStatus('✅ Consultation system initialization complete!');

} catch (Exception $e) {
    logStatus('❌ Error: ' . $e->getMessage(), false);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultation System Initialization</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 10px;
            padding: 40px;
            max-width: 600px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }

        h1 {
            text-align: center;
            color: #667eea;
            margin-bottom: 30px;
        }

        .status-item {
            padding: 12px;
            margin: 8px 0;
            border-radius: 6px;
            font-size: 14px;
            border-left: 4px solid #ddd;
        }

        .status-item.success {
            background: #d1fae5;
            border-left-color: #10b981;
            color: #047857;
        }

        .status-item.error {
            background: #fee2e2;
            border-left-color: #ef4444;
            color: #7f1d1d;
        }

        .summary {
            background: #f3f4f6;
            padding: 20px;
            border-radius: 6px;
            margin-top: 20px;
            text-align: center;
        }

        .summary h3 {
            color: #667eea;
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏥 Consultation System Initialization</h1>

        <div>
            <?php foreach ($init_status as $status): ?>
                <div class="status-item <?php echo $status['success'] ? 'success' : 'error'; ?>">
                    [<?php echo $status['time']; ?>] <?php echo htmlspecialchars($status['message']); ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="summary">
            <h3>✅ Status: <?php echo count(array_filter($init_status, fn($s) => $s['success'])); ?> / <?php echo count($init_status); ?> Complete</h3>
            <p>Consultation & E-Prescription Platform initialized successfully!</p>
        </div>
    </div>
</body>
</html>
