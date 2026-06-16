<?php
/**
 * Consultation & E-Prescription Platform
 * Prescription Validator Engine
 * 
 * Validates prescriptions before dispensing
 */

class PrescriptionValidator {
    private $database;
    private $drug_checker;
    private $validation_flags = [];
    
    public function __construct($database, $drug_checker) {
        $this->database = $database;
        $this->drug_checker = $drug_checker;
        $this->validation_flags = [];
    }
    
    /**
     * Validate entire prescription before dispensing
     */
    public function validatePrescription($prescription_id, $patient_id) {
        $this->validation_flags = [];
        
        // Get prescription details
        $prescription = $this->getPrescriptionDetails($prescription_id);
        if (!$prescription) {
            return [
                'valid' => false,
                'errors' => ['Prescription not found']
            ];
        }
        
        // Get patient details
        $patient = $this->getPatientDetails($patient_id);
        if (!$patient) {
            return [
                'valid' => false,
                'errors' => ['Patient not found']
            ];
        }
        
        // Get prescription items
        $items = $this->getPrescriptionItems($prescription_id);
        
        $errors = [];
        $warnings = [];
        $critical_flags = [];
        
        /**
         * Validation Checks
         */
        
        // 1. Check prescription expiry
        if (strtotime($prescription['expiry_date']) < time()) {
            $errors[] = "Prescription has expired";
        }
        
        // 2. Check patient allergies against drugs
        foreach ($items as $item) {
            $allergies = $patient['pallergies'] ?? ($patient['allergies'] ?? '');
            $allergy_list = is_array($allergies) ? $allergies : array_filter(array_map('trim', explode(',', (string)$allergies)));
            $allergy_check = $this->checkPatientAllergies($item['drug_id'], $allergy_list);
            if ($allergy_check) {
                $critical_flags[] = [
                    'type' => 'allergy_conflict',
                    'severity' => 'critical',
                    'message' => "Patient has documented allergy: {$allergy_check}"
                ];
            }
        }
        
        // 3. Check drug interactions
        $drug_ids = array_column($items, 'drug_id');
        $interaction_check = $this->drug_checker->checkMultiDrugInteractions($drug_ids, [
            'age' => $patient['age'] ?? 0,
            'conditions' => explode(',', $patient['conditions'] ?? ''),
            'allergies' => explode(',', $patient['allergies'] ?? '')
        ]);
        
        if ($interaction_check['risk_level'] === 'critical') {
            $critical_flags = array_merge($critical_flags, $interaction_check['drug_interactions']);
        } elseif ($interaction_check['risk_level'] === 'high') {
            $warnings[] = "⚠️ HIGH RISK: " . $interaction_check['summary'];
        } elseif (!empty($interaction_check['drug_interactions'])) {
            $warnings[] = $interaction_check['summary'];
        }
        
        // 4. Validate doses for each item
        foreach ($items as $item) {
            $dose_validation = $this->validateDose($item);
            if ($dose_validation['error']) {
                $errors[] = $dose_validation['message'];
            } elseif ($dose_validation['warning']) {
                $warnings[] = $dose_validation['message'];
            }
        }
        
        // 5. Check for duplicate drug classes
        $duplicate_check = $this->checkDuplicateDrugClasses($items);
        if (!empty($duplicate_check)) {
            $warnings[] = "⚠️ Potential duplicate therapy: " . implode(", ", $duplicate_check);
        }
        
        // 6. Check for drug-condition interactions
        foreach ($items as $item) {
            $condition_check = $this->checkDrugConditionInteraction($item['drug_id'], $patient);
            if ($condition_check) {
                if ($condition_check['severity'] === 'critical') {
                    $critical_flags[] = $condition_check;
                } else {
                    $warnings[] = $condition_check['message'];
                }
            }
        }
        
        // 7. Check for drug-lab value interactions (if available)
        if (!empty($patient['recent_labs'])) {
            foreach ($items as $item) {
                $lab_check = $this->checkDrugLabInteraction($item['drug_id'], $patient['recent_labs']);
                if ($lab_check) {
                    $warnings[] = $lab_check;
                }
            }
        }
        
        // 8. Check quantity and duration validity
        foreach ($items as $item) {
            $quantity_check = $this->validateQuantityDuration($item);
            if (!$quantity_check['valid']) {
                $errors[] = $quantity_check['message'];
            }
        }
        
        // 9. Check refill limit
        if ($prescription['prescription_type'] === 'refill') {
            if ($prescription['refill_count'] >= $prescription['refill_allowed']) {
                $warnings[] = "⚠️ Refill limit reached or exceeded. Prescription must be renewed by doctor.";
            }
        }
        
        // 10. Verify doctor signature for e-prescription
        if (empty($prescription['digital_signature'])) {
            $errors[] = "Prescription must be digitally signed by doctor before dispensing";
        }
        
        // Determine validation result
        $is_valid = empty($errors) && empty($critical_flags);
        
        // Record validation flags
        $this->recordValidationFlags($prescription_id, array_merge($critical_flags, $warnings), $errors);
        
        return [
            'valid' => $is_valid,
            'prescription_id' => $prescription_id,
            'errors' => $errors,
            'warnings' => $warnings,
            'critical_flags' => $critical_flags,
            'interaction_summary' => $interaction_check['summary'] ?? '',
            'ready_for_dispensing' => empty($critical_flags),
            'requires_doctor_override' => count($critical_flags) > 0
        ];
    }
    
    /**
     * Validate dose for safety
     */
    private function validateDose($item) {
        $query = "
            SELECT * FROM drugs_dosage_guidelines 
            WHERE drug_id = ? 
            AND (patient_age_min = 0 OR patient_age_min <= ?)
            AND (patient_age_max = 0 OR patient_age_max >= ?)
            ORDER BY patient_age_min DESC
            LIMIT 1
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return ['error' => true, 'message' => 'Cannot validate dose for drug ID ' . $item['drug_id']];
        }
        
        $age = isset($item['patient_age']) ? intval($item['patient_age']) : 30;
        $stmt->bind_param("iii", $item['drug_id'], $age, $age);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $guideline = $result->fetch_assoc();
            
            // Check if dose is within recommended
            if ($item['dose_value'] > $guideline['dose_value'] * 1.5) {
                return [
                    'error' => false,
                    'warning' => true,
                    'message' => "Dose {$item['dose_value']}{$item['dose_unit']} is higher than recommended {$guideline['dose_value']}{$guideline['dose_unit']}"
                ];
            }
            
            // Check daily maximum
            $daily_dose = $item['dose_value'] * (strpos($guideline['frequency'], 'once') !== false ? 1 : 
                                                  (strpos($guideline['frequency'], 'twice') !== false ? 2 : 3));
            if ($daily_dose > $guideline['max_daily_dose']) {
                return [
                    'error' => true,
                    'message' => "Daily dose exceeds maximum of {$guideline['max_daily_dose']}{$item['dose_unit']}"
                ];
            }
        }
        
        return ['error' => false, 'warning' => false];
    }
    
    /**
     * Check for duplicate drug classes (same therapeutic class)
     */
    private function checkDuplicateDrugClasses($items) {
        $classes = [];
        $duplicates = [];
        
        foreach ($items as $item) {
            $query = "SELECT therapeutic_class FROM drugs_formulary WHERE drug_id = ?";
            $stmt = $this->database->prepare($query);
            if ($stmt) {
                $stmt->bind_param("i", $item['drug_id']);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($row = $result->fetch_assoc()) {
                    if (isset($classes[$row['therapeutic_class']])) {
                        $duplicates[] = $row['therapeutic_class'];
                    }
                    $classes[$row['therapeutic_class']] = true;
                }
            }
        }
        
        return array_unique($duplicates);
    }
    
    /**
     * Check drug-condition interactions
     */
    private function checkDrugConditionInteraction($drug_id, $patient) {
        if (empty($patient['conditions'])) {
            return null;
        }
        
        $conditions = explode(',', $patient['conditions']);
        
        foreach ($conditions as $condition) {
            $query = "
                SELECT dc.* FROM drug_contraindications dc
                WHERE dc.drug_id = ? 
                AND dc.contraindication_type = 'condition'
                AND dc.contraindication_value LIKE ?
            ";
            
            $stmt = $this->database->prepare($query);
            if ($stmt) {
                $pattern = '%' . trim($condition) . '%';
                $stmt->bind_param("is", $drug_id, $pattern);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($row = $result->fetch_assoc()) {
                    return [
                        'severity' => $row['severity'],
                        'message' => "Drug contraindicated in patient's condition ({$condition}): " . ($row['notes'] ?? '')
                    ];
                }
            }
        }
        
        return null;
    }
    
    /**
     * Check for patient allergies
     */
    private function checkPatientAllergies($drug_id, $allergies) {
        if (empty($allergies)) {
            return null;
        }
        
        $query = "
            SELECT d.drug_name, d.generic_name FROM drugs_formulary d
            WHERE d.drug_id = ?
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("i", $drug_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            foreach ($allergies as $allergy) {
                if (stripos($row['drug_name'], $allergy) !== false || 
                    stripos($row['generic_name'], $allergy) !== false) {
                    return $row['drug_name'];
                }
            }
        }
        
        return null;
    }
    
    /**
     * Check drug-lab value interactions
     */
    private function checkDrugLabInteraction($drug_id, $labs) {
        // Check if drug is contraindicated based on lab values
        $query = "
            SELECT dc.* FROM drug_contraindications dc
            WHERE dc.drug_id = ? AND dc.contraindication_type = 'lab_value'
        ";
        
        $stmt = $this->database->prepare($query);
        if ($stmt) {
            $stmt->bind_param("i", $drug_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                // Parse lab requirement
                // Format: lab_name:min-max (e.g., "creatinine:1.0-2.0")
                $parts = explode(':', $row['contraindication_value']);
                if (count($parts) === 2) {
                    $lab_name = strtolower($parts[0]);
                    $range = explode('-', $parts[1]);
                    
                    if (isset($labs[$lab_name])) {
                        $value = floatval($labs[$lab_name]);
                        if ($value < floatval($range[0]) || $value > floatval($range[1])) {
                            return "⚠️ Drug may be contraindicated based on lab value ({$lab_name}: {$value})";
                        }
                    }
                }
            }
        }
        
        return null;
    }
    
    /**
     * Validate quantity and duration
     */
    private function validateQuantityDuration($item) {
        if (empty($item['quantity']) || empty($item['duration_days'])) {
            return ['valid' => false, 'message' => 'Quantity or duration missing for prescription item'];
        }
        
        // Rough validation: quantity should be reasonable for duration
        // Assuming average 2-3 doses per day
        $expected_qty_min = $item['duration_days'] * 1;
        $expected_qty_max = $item['duration_days'] * 4;
        
        if ($item['quantity'] < $expected_qty_min || $item['quantity'] > $expected_qty_max) {
            return [
                'valid' => true,
                'warning' => true,
                'message' => "Quantity {$item['quantity']} seems unusual for {$item['duration_days']}-day duration"
            ];
        }
        
        return ['valid' => true];
    }
    
    /**
     * Record validation flags in database
     */
    private function recordValidationFlags($prescription_id, $warnings, $errors) {
        foreach ($warnings as $warning) {
            $severity = is_array($warning) ? ($warning['severity'] ?? 'warning') : 'warning';
            $message = is_array($warning) ? ($warning['message'] ?? json_encode($warning)) : $warning;
            
            $query = "
                INSERT INTO prescription_validations 
                (prescription_id, validation_type, severity, message, flag_status)
                VALUES (?, 'general_check', ?, ?, 'flagged')
            ";
            
            $stmt = $this->database->prepare($query);
            if ($stmt) {
                $stmt->bind_param("iss", $prescription_id, $severity, $message);
                $stmt->execute();
            }
        }
        
        foreach ($errors as $error) {
            $query = "
                INSERT INTO prescription_validations 
                (prescription_id, validation_type, severity, message, flag_status)
                VALUES (?, 'error_check', 'error', ?, 'flagged')
            ";
            
            $stmt = $this->database->prepare($query);
            if ($stmt) {
                $stmt->bind_param("is", $prescription_id, $error);
                $stmt->execute();
            }
        }
    }
    
    /**
     * Get prescription details
     */
    private function getPrescriptionDetails($prescription_id) {
        $query = "SELECT * FROM prescriptions WHERE prescription_id = ?";
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("i",$prescription_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return ($result && $result->num_rows > 0) ? $result->fetch_assoc() : null;
    }
    
    /**
     * Get patient details
     */
    private function getPatientDetails($patient_id) {
        $query = "SELECT * FROM patient WHERE pid = ?";
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return ($result && $result->num_rows > 0) ? $result->fetch_assoc() : null;
    }
    
    /**
     * Get prescription items
     */
    private function getPrescriptionItems($prescription_id) {
        $query = "SELECT * FROM prescription_items WHERE prescription_id = ?";
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return [];
        }
        
        $stmt->bind_param("i", $prescription_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }
}
