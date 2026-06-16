<?php
/**
 * Consultation & E-Prescription Platform
 * Consultation Manager
 * 
 * Manages consultations, investigations, and referrals
 */

class ConsultationManager {
    private $database;
    
    public function __construct($database) {
        $this->database = $database;
    }
    
    /**
     * Create new consultation
     */
    public function createConsultation($data) {
        $query = "
            INSERT INTO consultations 
            (patient_id, doctor_id, consultation_type, department, reason_for_visit, chief_complaint, status, consultation_notes, vital_signs)
            VALUES (?, ?, ?, ?, ?, ?, 'active', ?, ?)
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        $patient_id = intval($data['patient_id'] ?? 0);
        $doctor_id = intval($data['doctor_id'] ?? 0);
        $consultation_type = $data['consultation_type'] ?? 'general';
        $department = $data['department'] ?? '';
        $reason_for_visit = $data['reason_for_visit'] ?? '';
        $chief_complaint = $data['chief_complaint'] ?? '';
        $initial_notes = $data['initial_notes'] ?? '';
        $vital_signs_json = json_encode($data['vital_signs'] ?? []);

        $stmt->bind_param(
            "iissssss",
            $patient_id,
            $doctor_id,
            $consultation_type,
            $department,
            $reason_for_visit,
            $chief_complaint,
            $initial_notes,
            $vital_signs_json
        );
        
        if ($stmt->execute()) {
            return [
                'success' => true,
                'consultation_id' => $this->database->insert_id,
                'message' => 'Consultation created successfully'
            ];
        }
        
        return ['success' => false, 'error' => $stmt->error];
    }
    
    /**
     * Update consultation notes and status
     */
    public function updateConsultationNotes($consultation_id, $notes, $physical_exam = null, $vital_signs = null) {
        $query = "
            UPDATE consultations 
            SET consultation_notes = ?, physical_examination = ?, vital_signs = ?, updated_at = NOW()
            WHERE consultation_id = ?
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        $vital_json = $vital_signs ? json_encode($vital_signs) : null;
        
        $stmt->bind_param("sssi", $notes, $physical_exam, $vital_json, $consultation_id);
        
        if ($stmt->execute()) {
            return [
                'success' => true,
                'message' => 'Consultation notes updated'
            ];
        }
        
        return ['success' => false, 'error' => $stmt->error];
    }
    
    /**
     * Add diagnosis to consultation
     */
    public function addDiagnosis($consultation_id, $icd_code, $diagnosis_description, $is_primary = false, $severity = 'moderate') {
        $query = "
            INSERT INTO consultation_diagnoses 
            (consultation_id, icd_code, diagnosis_description, is_primary, severity)
            VALUES (?, ?, ?, ?, ?)
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        $is_primary_int = $is_primary ? 1 : 0;
        $stmt->bind_param("issis", $consultation_id, $icd_code, $diagnosis_description, $is_primary_int, $severity);
        
        if ($stmt->execute()) {
            return [
                'success' => true,
                'diagnosis_id' => $this->database->insert_id,
                'message' => 'Diagnosis added'
            ];
        }
        
        return ['success' => false, 'error' => $stmt->error];
    }
    
    /**
     * Request cross-consultation (referral within hospital)
     */
    public function requestCrossConsultation($consultation_id, $requested_by_doctor_id, $requested_from_dept, $reason, $urgent = false) {
        $query = "
            INSERT INTO cross_consultations 
            (consultation_id, requested_by_doctor_id, requested_from_department, status, urgent, reason_for_consult)
            VALUES (?, ?, ?, 'requested', ?, ?)
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        $urgent_int = $urgent ? 1 : 0;
        
        $stmt->bind_param("iisis", $consultation_id, $requested_by_doctor_id, $requested_from_dept, $urgent_int, $reason);
        
        if ($stmt->execute()) {
            // Notify appropriate department/doctor
            $this->notifyForCrossConsultation($this->database->insert_id, $requested_from_dept);
            
            return [
                'success' => true,
                'cross_consult_id' => $this->database->insert_id,
                'message' => 'Cross-consultation requested'
            ];
        }
        
        return ['success' => false, 'error' => $stmt->error];
    }
    
    /**
     * Complete consultation and set status
     */
    public function completeConsultation($consultation_id, $notes = null) {
        $query = "
            UPDATE consultations 
            SET status = 'completed', consultation_notes = CONCAT(COALESCE(consultation_notes, ''), '\\n\\n[COMPLETION SUMMARY]\\n', ?), updated_at = NOW()
            WHERE consultation_id = ?
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        $completion_notes = $notes ?? 'Consultation completed.';
        
        $stmt->bind_param("si", $completion_notes, $consultation_id);
        
        if ($stmt->execute()) {
            return [
                'success' => true,
                'message' => 'Consultation marked as completed'
            ];
        }
        
        return ['success' => false, 'error' => $stmt->error];
    }
    
    /**
     * Order investigations
     */
    public function orderInvestigation($data) {
        $query = "
            INSERT INTO investigation_orders 
            (consultation_id, patient_id, ordered_by_doctor_id, investigation_type, investigation_name, investigation_code, clinical_indication, urgency, status, estimated_completion_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ordered', DATE_ADD(NOW(), INTERVAL ? DAY))
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        $days_to_complete = match($data['urgency'] ?? 'routine') {
            'stat' => 0,
            'urgent' => 1,
            default => 3
        };
        
        $consultation_id = intval($data['consultation_id'] ?? 0);
        $patient_id = intval($data['patient_id'] ?? 0);
        $doctor_id = intval($data['doctor_id'] ?? 0);
        $investigation_type = $data['investigation_type'] ?? 'lab';
        $investigation_name = $data['investigation_name'] ?? '';
        $investigation_code = $data['investigation_code'] ?? '';
        $clinical_indication = $data['clinical_indication'] ?? '';
        $urgency = $data['urgency'] ?? 'routine';

        $stmt->bind_param(
            "iiisssssi",
            $consultation_id,
            $patient_id,
            $doctor_id,
            $investigation_type,
            $investigation_name,
            $investigation_code,
            $clinical_indication,
            $urgency,
            $days_to_complete
        );
        
        if ($stmt->execute()) {
            $order_id = $this->database->insert_id;
            
            // Add investigation items if provided
            if (!empty($data['tests'])) {
                foreach ($data['tests'] as $test) {
                    $this->addInvestigationTest($order_id, $test);
                }
            }
            
            return [
                'success' => true,
                'order_id' => $order_id,
                'message' => 'Investigation order placed'
            ];
        }
        
        return ['success' => false, 'error' => $stmt->error];
    }
    
    /**
     * Add test to investigation order
     */
    private function addInvestigationTest($order_id, $test_data) {
        $query = "
            INSERT INTO investigation_order_items (order_id, test_name, test_code, special_instructions)
            VALUES (?, ?, ?, ?)
        ";
        
        $stmt = $this->database->prepare($query);
        if ($stmt) {
            $test_name = $test_data['test_name'] ?? '';
            $test_code = $test_data['test_code'] ?? '';
            $special_instructions = $test_data['special_instructions'] ?? '';

            $stmt->bind_param(
                "isss",
                $order_id,
                $test_name,
                $test_code,
                $special_instructions
            );
            $stmt->execute();
        }
    }
    
    /**
     * Create external referral
     */
    public function createReferral($data) {
        $query = "
            INSERT INTO referrals 
            (consultation_id, patient_id, referred_by_doctor_id, referred_to_facility_name, referred_to_department, referred_to_doctor_name, referred_to_specialty, referral_reason, urgency, referral_type, expected_completion_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY))
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }
        
        $days = match($data['urgency'] ?? 'routine') {
            'emergency' => 0,
            'urgent' => 7,
            default => 30
        };
        
        $consultation_id = intval($data['consultation_id'] ?? 0);
        $patient_id = intval($data['patient_id'] ?? 0);
        $doctor_id = intval($data['doctor_id'] ?? 0);
        $facility_name = $data['facility_name'] ?? '';
        $department = $data['department'] ?? '';
        $doctor_name = $data['doctor_name'] ?? '';
        $specialty = $data['specialty'] ?? '';
        $reason = $data['reason'] ?? '';
        $urgency = $data['urgency'] ?? 'routine';
        $referral_type = $data['referral_type'] ?? 'specialist';

        $stmt->bind_param(
            "iiisssssssi",
            $consultation_id,
            $patient_id,
            $doctor_id,
            $facility_name,
            $department,
            $doctor_name,
            $specialty,
            $reason,
            $urgency,
            $referral_type,
            $days
        );
        
        if ($stmt->execute()) {
            $referral_id = $this->database->insert_id;
            
            // Notify external facility/doctor
            $this->notifyExternalReferral($referral_id, $data);
            
            return [
                'success' => true,
                'referral_id' => $referral_id,
                'message' => 'Referral created successfully'
            ];
        }
        
        return ['success' => false, 'error' => $stmt->error];
    }
    
    /**
     * Get consultation with all details
     */
    public function getConsultationWithDetails($consultation_id) {
        $consultation_query = "SELECT * FROM consultations WHERE consultation_id = ?";
        $stmt = $this->database->prepare($consultation_query);
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("i", $consultation_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if (!($consultation = $result->fetch_assoc())) {
            return null;
        }
        
        // Parse vital signs JSON
        if ($consultation['vital_signs']) {
            $consultation['vital_signs'] = json_decode($consultation['vital_signs'], true);
        }
        
        // Get diagnoses
        $diag_query = "SELECT * FROM consultation_diagnoses WHERE consultation_id = ?";
        $diag_stmt = $this->database->prepare($diag_query);
        if ($diag_stmt) {
            $diag_stmt->bind_param("i", $consultation_id);
            $diag_stmt->execute();
            $consultation['diagnoses'] = $diag_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        
        // Get prescriptions
        $rx_query = "SELECT * FROM prescriptions WHERE consultation_id = ?";
        $rx_stmt = $this->database->prepare($rx_query);
        if ($rx_stmt) {
            $rx_stmt->bind_param("i", $consultation_id);
            $rx_stmt->execute();
            $consultation['prescriptions'] = $rx_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        
        // Get investigations
        $inv_query = "SELECT * FROM investigation_orders WHERE consultation_id = ?";
        $inv_stmt = $this->database->prepare($inv_query);
        if ($inv_stmt) {
            $inv_stmt->bind_param("i", $consultation_id);
            $inv_stmt->execute();
            $consultation['investigations'] = $inv_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        
        // Get referrals
        $ref_query = "SELECT * FROM referrals WHERE consultation_id = ?";
        $ref_stmt = $this->database->prepare($ref_query);
        if ($ref_stmt) {
            $ref_stmt->bind_param("i", $consultation_id);
            $ref_stmt->execute();
            $consultation['referrals'] = $ref_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        
        return $consultation;
    }
    
    /**
     * Search drugs formulary
     */
    public function searchDrugs($search_term, $limit = 10) {
        $query = "
            SELECT drug_id, drug_name, generic_name, therapeutic_class AS drug_category
            FROM drugs_formulary
            WHERE (drug_name LIKE ? OR generic_name LIKE ? OR therapeutic_class LIKE ?)
            AND approval_status = 'approved'
            ORDER BY drug_name ASC
            LIMIT ?
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return [];
        }
        
        $term = '%' . $search_term . '%';
        $stmt->bind_param("sssi", $term, $term, $term, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Get drug brands for a drug
     */
    public function getDrugBrands($drug_id) {
        $query = "SELECT * FROM drug_brands WHERE drug_id = ? AND stock_available > 0";
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return [];
        }
        
        $stmt->bind_param("i", $drug_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Notify department for cross-consultation
     */
    private function notifyForCrossConsultation($cross_consult_id, $department) {
        // TODO: Implement notification system
    }
    
    /**
     * Notify external facility for referral
     */
    private function notifyExternalReferral($referral_id, $data) {
        // TODO: Implement external notification system
    }
}
