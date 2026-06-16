<?php
/**
 * Consultation & E-Prescription Platform
 * Prescription Engine
 * 
 * Main engine for managing e-prescriptions
 */

class PrescriptionEngine {
    private $database;
    private $validator;
    private $drug_checker;
    
    public function __construct($database, $validator, $drug_checker) {
        $this->database = $database;
        $this->validator = $validator;
        $this->drug_checker = $drug_checker;
    }
    
    /**
     * Create new prescription
     */
    public function createPrescription($data) {
        $query = "
            INSERT INTO prescriptions 
            (consultation_id, patient_id, prescribed_by_doctor_id, prescription_type, status, special_instructions, patient_instructions, refill_allowed, expiry_date)
            VALUES (?, ?, ?, ?, 'draft', ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY))
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        $consultation_id = intval($data['consultation_id'] ?? 0);
        $patient_id = intval($data['patient_id'] ?? 0);
        $doctor_id = intval($data['doctor_id'] ?? 0);
        $prescription_type = $data['prescription_type'] ?? 'new';
        $special_instructions = $data['special_instructions'] ?? '';
        $patient_instructions = $data['patient_instructions'] ?? '';
        $refill_allowed = intval($data['refill_allowed'] ?? 0);
        $validity_days = 30;
        
        $stmt->bind_param(
            "iiisssii",
            $consultation_id,
            $patient_id,
            $doctor_id,
            $prescription_type,
            $special_instructions,
            $patient_instructions,
            $refill_allowed,
            $validity_days
        );
        
        if ($stmt->execute()) {
            return [
                'success' => true,
                'prescription_id' => $this->database->insert_id,
                'message' => 'Prescription created successfully'
            ];
        }
        
        return ['success' => false, 'error' => $stmt->error];
    }
    
    /**
     * Add drug to prescription
     */
    public function addDrugToPrescription($prescription_id, $drug_data) {
        $query = "
            INSERT INTO prescription_items 
            (prescription_id, drug_id, brand_id, dose_value, dose_unit, frequency, route_of_admin, duration_days, quantity, special_instructions, substitution_allowed)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        $drug_id = intval($drug_data['drug_id'] ?? 0);
        $brand_id = isset($drug_data['brand_id']) ? intval($drug_data['brand_id']) : null;
        $dose_value = floatval($drug_data['dose_value'] ?? 0);
        $dose_unit = $drug_data['dose_unit'] ?? 'mg';
        $frequency = $drug_data['frequency'] ?? '';
        $route = $drug_data['route_of_admin'] ?? 'oral';
        $duration_days = isset($drug_data['duration_days']) ? intval($drug_data['duration_days']) : null;
        $quantity = intval($drug_data['quantity'] ?? 0);
        $special_notes = $drug_data['special_instructions'] ?? '';
        $substitution = intval($drug_data['substitution_allowed'] ?? 1);
        
        $stmt->bind_param(
            "iiidsssiisi",
            $prescription_id,
            $drug_id,
            $brand_id,
            $dose_value,
            $dose_unit,
            $frequency,
            $route,
            $duration_days,
            $quantity,
            $special_notes,
            $substitution
        );
        
        if ($stmt->execute()) {
            // Check interaction risk after adding
            $this->checkInteractionRisk($prescription_id);
            
            return [
                'success' => true,
                'prescription_item_id' => $this->database->insert_id,
                'message' => 'Drug added to prescription'
            ];
        }
        
        return ['success' => false, 'error' => $stmt->error];
    }
    
    /**
     * Check drug interactions for prescription
     */
    private function checkInteractionRisk($prescription_id) {
        $items_query = "SELECT drug_id FROM prescription_items WHERE prescription_id = ?";
        $stmt = $this->database->prepare($items_query);
        if (!$stmt) {
            return;
        }
        
        $stmt->bind_param("i", $prescription_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $drug_ids = [];
        while ($row = $result->fetch_assoc()) {
            $drug_ids[] = $row['drug_id'];
        }
        
        if (empty($drug_ids)) {
            return;
        }
        
        // Get patient info for context
        $prescription_query = "SELECT patient_id FROM prescriptions WHERE prescription_id = ?";
        $p_stmt = $this->database->prepare($prescription_query);
        if ($p_stmt) {
            $p_stmt->bind_param("i", $prescription_id);
            $p_stmt->execute();
            $p_result = $p_stmt->get_result();
            
            if ($p_row = $p_result->fetch_assoc()) {
                // Get patient data
                $patient_query = "SELECT * FROM patient WHERE pid = ?";
                $pat_stmt = $this->database->prepare($patient_query);
                if ($pat_stmt) {
                    $pat_stmt->bind_param("i", $p_row['patient_id']);
                    $pat_stmt->execute();
                    $pat_result = $pat_stmt->get_result();
                    
                    if ($patient = $pat_result->fetch_assoc()) {
                        // Check interactions
                        $interactions = $this->drug_checker->checkMultiDrugInteractions($drug_ids, [
                            'age' => $patient['age'] ?? 0,
                            'allergies' => $patient['pallergies'] ?? ''
                        ]);
                        
                        // Update prescription item with interaction risk
                        foreach ($interactions['drug_interactions'] as $interaction) {
                            $risk_level = 'low';
                            if ($interaction['severity_score'] >= 75) {
                                $risk_level = 'critical';
                            } elseif ($interaction['severity_score'] >= 50) {
                                $risk_level = 'high';
                            } elseif ($interaction['severity_score'] >= 25) {
                                $risk_level = 'moderate';
                            }
                            
                            // Store interaction flag
                            $flag_query = "
                                INSERT INTO prescription_validations
                                (prescription_id, validation_type, severity, message, flag_status)
                                VALUES (?, 'drug_interaction', ?, ?, 'flagged')
                            ";
                            
                            $flag_stmt = $this->database->prepare($flag_query);
                            if ($flag_stmt) {
                                $msg = "Interaction between " . $interaction['drug_1_name'] . " and " . $interaction['drug_2_name'];
                                $flag_stmt->bind_param("iss", $prescription_id, $risk_level, $msg);
                                $flag_stmt->execute();
                            }
                        }
                    }
                }
            }
        }
    }
    
    /**
     * Sign prescription digitally
     */
    public function signPrescription($prescription_id, $doctor_id, $password) {
        // Verify doctor password
        $doctor_query = "SELECT docid, docpassword, dpassword FROM doctor WHERE docid = ?";
        $stmt = $this->database->prepare($doctor_query);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Cannot verify doctor'];
        }
        
        $stmt->bind_param("i", $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if (!($doctor = $result->fetch_assoc())) {
            return ['success' => false, 'error' => 'Doctor not found'];
        }
        
        // Verify password
        $stored_password = $doctor['docpassword'] ?? ($doctor['dpassword'] ?? '');
        if (!password_verify($password, $stored_password) && $password !== $stored_password) {
            return ['success' => false, 'error' => 'Invalid doctor credentials'];
        }
        
        // Create digital signature
        $signature = hash('sha256', $prescription_id . $doctor_id . date('Y-m-d H:i:s') . $password);
        
        // Update prescription
        $update_query = "
            UPDATE prescriptions 
            SET digital_signature = ?, signature_timestamp = NOW(), status = 'validated'
            WHERE prescription_id = ?
        ";
        
        $update_stmt = $this->database->prepare($update_query);
        if (!$update_stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        $update_stmt->bind_param("si", $signature, $prescription_id);
        
        if ($update_stmt->execute()) {
            // Log action
            $this->logAction($prescription_id, 'signed', $doctor_id, 'doctor');
            
            return [
                'success' => true,
                'message' => 'Prescription signed successfully',
                'signature' => $signature
            ];
        }
        
        return ['success' => false, 'error' => $update_stmt->error];
    }
    
    /**
     * Send prescription to pharmacy
     */
    public function sendToPharmacy($prescription_id) {
        // Validate prescription
        $validation = $this->validator->validatePrescription($prescription_id, $this->getPatientId($prescription_id));
        
        if (!$validation['valid']) {
            return [
                'success' => false,
                'error' => 'Prescription validation failed: ' . implode(', ', $validation['errors']),
                'validation_details' => $validation
            ];
        }
        
        // Update status
        $query = "UPDATE prescriptions SET status = 'sent_to_pharmacy' WHERE prescription_id = ?";
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        $stmt->bind_param("i", $prescription_id);
        
        if ($stmt->execute()) {
            // Create pharmacy order
            $patient_id = $this->getPatientId($prescription_id);
            $this->createPharmacyOrder($prescription_id, $patient_id);
            
            // Log action
            $this->logAction($prescription_id, 'sent_to_pharmacy', 0, 'system');
            
            // Send notification to patient
            $this->notifyPatient($patient_id, 'prescription_ready', 'Your prescription is ready at the pharmacy');
            
            return [
                'success' => true,
                'message' => 'Prescription sent to pharmacy successfully'
            ];
        }
        
        return ['success' => false, 'error' => $stmt->error];
    }
    
    /**
     * Create pharmacy order from prescription
     */
    private function createPharmacyOrder($prescription_id, $patient_id) {
        $query = "
            INSERT INTO pharmacy_orders (prescription_id, patient_id, status)
            VALUES (?, ?, 'pending')
        ";
        
        $stmt = $this->database->prepare($query);
        if ($stmt) {
            $stmt->bind_param("ii", $prescription_id, $patient_id);
            $stmt->execute();
            return $this->database->insert_id;
        }
        
        return null;
    }
    
    /**
     * Get patient ID from prescription
     */
    private function getPatientId($prescription_id) {
        $query = "SELECT patient_id FROM prescriptions WHERE prescription_id = ?";
        $stmt = $this->database->prepare($query);
        if ($stmt) {
            $stmt->bind_param("i", $prescription_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                return $row['patient_id'];
            }
        }
        return null;
    }
    
    /**
     * Log prescription action
     */
    private function logAction($prescription_id, $action_type, $actor_id, $actor_role) {
        $query = "
            INSERT INTO prescription_history (prescription_id, action_type, action_by_role, action_by_id, notes)
            VALUES (?, ?, ?, ?, ?)
        ";
        
        $stmt = $this->database->prepare($query);
        if ($stmt) {
            $note = 'auto';
            $stmt->bind_param("issis", $prescription_id, $action_type, $actor_role, $actor_id, $note);
            $stmt->execute();
        }
    }
    
    /**
     * Notify patient of prescription
     */
    private function notifyPatient($patient_id, $notification_type, $message) {
        $query = "
            INSERT INTO consultation_notifications (patient_id, notification_type, title, message, send_via)
            VALUES (?, ?, 'Prescription Update', ?, 'all')
        ";
        
        $stmt = $this->database->prepare($query);
        if ($stmt) {
            $stmt->bind_param("iss", $patient_id, $notification_type, $message);
            $stmt->execute();
        }
    }
    
    /**
     * Get prescription with full details
     */
    public function getPrescriptionWithDetails($prescription_id) {
        $prescription_query = "SELECT * FROM prescriptions WHERE prescription_id = ?";
        $stmt = $this->database->prepare($prescription_query);
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("i", $prescription_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if (!($prescription = $result->fetch_assoc())) {
            return null;
        }
        
        // Get items
        $items_query = "
            SELECT pi.*, df.drug_name, df.generic_name, df.therapeutic_class AS drug_category
            FROM prescription_items pi
            LEFT JOIN drugs_formulary df ON pi.drug_id = df.drug_id
            WHERE pi.prescription_id = ?
        ";
        
        $items_stmt = $this->database->prepare($items_query);
        if ($items_stmt) {
            $items_stmt->bind_param("i", $prescription_id);
            $items_stmt->execute();
            $items_result = $items_stmt->get_result();
            $prescription['items'] = $items_result->fetch_all(MYSQLI_ASSOC);
        }
        
        // Get validations
        $validation_query = "SELECT * FROM prescription_validations WHERE prescription_id = ? ORDER BY created_at DESC";
        $val_stmt = $this->database->prepare($validation_query);
        if ($val_stmt) {
            $val_stmt->bind_param("i", $prescription_id);
            $val_stmt->execute();
            $val_result = $val_stmt->get_result();
            $prescription['validations'] = $val_result->fetch_all(MYSQLI_ASSOC);
        }
        
        return $prescription;
    }
}
