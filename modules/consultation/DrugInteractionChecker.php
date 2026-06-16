<?php
/**
 * Consultation & E-Prescription Platform
 * Drug Interaction Checker Engine
 * 
 * Analyzes drug interactions and contraindications
 */

class DrugInteractionChecker {
    private $database;
    private $logger;
    
    public function __construct($database) {
        $this->database = $database;
    }
    
    /**
     * Check interactions between multiple drugs
     * 
     * @param array $drug_ids Array of drug IDs to check
     * @param array $patient_data Patient medical history (conditions, allergies, etc)
     * @return array Array of interaction findings
     */
    public function checkMultiDrugInteractions($drug_ids, $patient_data = []) {
        $interactions = [];
        $contraindications = [];
        $warnings = [];
        
        // Check pairwise interactions
        for ($i = 0; $i < count($drug_ids); $i++) {
            for ($j = $i + 1; $j < count($drug_ids); $j++) {
                $interaction = $this->checkDrugPair($drug_ids[$i], $drug_ids[$j]);
                if ($interaction) {
                    $interactions[] = $interaction;
                }
            }
        }
        
        // Check contraindications for patient conditions
        if (!empty($patient_data['conditions']) || !empty($patient_data['allergies'])) {
            foreach ($drug_ids as $drug_id) {
                $contra = $this->checkContraindications($drug_id, $patient_data);
                if ($contra) {
                    $contraindications = array_merge($contraindications, $contra);
                }
            }
        }
        
        // Check age-appropriate dosing
        if (!empty($patient_data['age'])) {
            foreach ($drug_ids as $drug_id) {
                $age_warning = $this->checkAgeAppropriate($drug_id, $patient_data['age']);
                if ($age_warning) {
                    $warnings[] = $age_warning;
                }
            }
        }
        
        return [
            'drug_interactions' => $interactions,
            'contraindications' => $contraindications,
            'warnings' => $warnings,
            'risk_level' => $this->calculateOverallRisk($interactions, $contraindications),
            'summary' => $this->generateSummary($interactions, $contraindications, $warnings)
        ];
    }
    
    /**
     * Check interaction between two specific drugs
     */
    private function checkDrugPair($drug_id_1, $drug_id_2) {
        $query = "
            SELECT di.*, 
                   d1.drug_name as drug_1_name,
                   d2.drug_name as drug_2_name
            FROM drug_interactions di
            LEFT JOIN drugs_formulary d1 ON di.drug_id_1 = d1.drug_id
            LEFT JOIN drugs_formulary d2 ON di.drug_id_2 = d2.drug_id
            WHERE (di.drug_id_1 = ? AND di.drug_id_2 = ?)
               OR (di.drug_id_1 = ? AND di.drug_id_2 = ?)
            LIMIT 1
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("iiii", $drug_id_1, $drug_id_2, $drug_id_2, $drug_id_1);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $interaction = $result->fetch_assoc();
            return [
                'drug_1_id' => $drug_id_1,
                'drug_2_id' => $drug_id_2,
                'drug_1_name' => $interaction['drug_1_name'] ?? 'Unknown',
                'drug_2_name' => $interaction['drug_2_name'] ?? 'Unknown',
                'type' => $interaction['interaction_type'],
                'severity_score' => $interaction['severity_score'],
                'description' => $interaction['interaction_description'],
                'management' => $interaction['management_notes'],
                'evidence_level' => $interaction['evidence_level']
            ];
        }
        
        return null;
    }
    
    /**
     * Check drug contraindications for patient conditions
     */
    private function checkContraindications($drug_id, $patient_data) {
        $contraindications = [];
        
        // Check for contraindicated conditions
        if (!empty($patient_data['conditions'])) {
            $placeholders = implode(',', array_fill(0, count($patient_data['conditions']), '?'));
            $query = "
                SELECT dc.*, d.drug_name
                FROM drug_contraindications dc
                LEFT JOIN drugs_formulary d ON dc.drug_id = d.drug_id
                WHERE dc.drug_id = ? 
                  AND dc.contraindication_type = 'condition'
                  AND dc.contraindication_value IN ($placeholders)
            ";
            
            $stmt = $this->database->prepare($query);
            if ($stmt) {
                $types = 'i' . str_repeat('s', count($patient_data['conditions']));
                $params = array_merge([$drug_id], $patient_data['conditions']);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    $contraindications[] = [
                        'drug_id' => $drug_id,
                        'drug_name' => $row['drug_name'],
                        'contraindicated_condition' => $row['contraindication_value'],
                        'severity' => $row['severity'],
                        'notes' => $row['notes']
                    ];
                }
            }
        }
        
        // Check for allergies
        if (!empty($patient_data['allergies'])) {
            foreach ($patient_data['allergies'] as $allergen) {
                $query = "
                    SELECT dc.*, d.drug_name
                    FROM drug_contraindications dc
                    LEFT JOIN drugs_formulary d ON dc.drug_id = d.drug_id
                    WHERE dc.drug_id = ? 
                      AND dc.contraindication_type = 'allergy'
                      AND dc.contraindication_value = ?
                ";
                
                $stmt = $this->database->prepare($query);
                if ($stmt) {
                    $stmt->bind_param("is", $drug_id, $allergen);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($row = $result->fetch_assoc()) {
                        $contraindications[] = [
                            'drug_id' => $drug_id,
                            'drug_name' => $row['drug_name'],
                            'allergen' => $allergen,
                            'severity' => 'absolute',
                            'notes' => "Patient has documented allergy to {$allergen}"
                        ];
                    }
                }
            }
        }
        
        return $contraindications;
    }
    
    /**
     * Check if drug is age-appropriate
     */
    private function checkAgeAppropriate($drug_id, $patient_age) {
        $query = "
            SELECT * FROM drug_contraindications
            WHERE drug_id = ? AND contraindication_type = 'age'
        ";
        
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("i", $drug_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $age_parts = explode('-', $row['contraindication_value']);
            $min_age = intval($age_parts[0] ?? 0);
            $max_age = intval($age_parts[1] ?? 150);
            
            if ($patient_age < $min_age || $patient_age > $max_age) {
                return [
                    'drug_id' => $drug_id,
                    'warning' => "Drug may not be age-appropriate for patient aged {$patient_age} years",
                    'recommended_age' => $row['contraindication_value'],
                    'severity' => $row['severity']
                ];
            }
        }
        
        return null;
    }
    
    /**
     * Calculate overall risk level from interactions
     */
    private function calculateOverallRisk($interactions, $contraindications) {
        if (empty($interactions) && empty($contraindications)) {
            return 'none';
        }
        
        // Check for critical contraindications
        foreach ($contraindications as $c) {
            if (isset($c['severity']) && $c['severity'] === 'absolute') {
                return 'critical';
            }
        }
        
        // Calculate from interactions
        $max_severity = 0;
        foreach ($interactions as $interaction) {
            $max_severity = max($max_severity, intval($interaction['severity_score'] ?? 0));
        }
        
        if ($max_severity >= 80) {
            return 'critical';
        } elseif ($max_severity >= 50) {
            return 'high';
        } elseif ($max_severity >= 25) {
            return 'moderate';
        } else {
            return 'low';
        }
    }
    
    /**
     * Generate human-readable summary
     */
    private function generateSummary($interactions, $contraindications, $warnings) {
        $summary = [
            'total_interactions' => count($interactions),
            'total_contraindications' => count($contraindications),
            'total_warnings' => count($warnings),
            'details' => []
        ];
        
        if ($interactions) {
            $summary['details'][] = "⚠️ Found " . count($interactions) . " drug interaction(s)";
        }
        
        if ($contraindications) {
            $summary['details'][] = "🚫 Found " . count($contraindications) . " contraindication(s)";
        }
        
        if ($warnings) {
            $summary['details'][] = "⚡ Found " . count($warnings) . " warning(s)";
        }
        
        if (empty($summary['details'])) {
            $summary['details'][] = "✅ No interactions or contraindications detected";
        }
        
        return implode("; ", $summary['details']);
    }
    
    /**
     * Get drug information including interactions
     */
    public function getDrugInfo($drug_id) {
        $query = "SELECT * FROM drugs_formulary WHERE drug_id = ?";
        $stmt = $this->database->prepare($query);
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("i", $drug_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $drug = $result->fetch_assoc();
            
            // Get brands
            $brand_query = "SELECT * FROM drug_brands WHERE drug_id = ?";
            $brand_stmt = $this->database->prepare($brand_query);
            if ($brand_stmt) {
                $brand_stmt->bind_param("i", $drug_id);
                $brand_stmt->execute();
                $brand_result = $brand_stmt->get_result();
                $drug['brands'] = $brand_result->fetch_all(MYSQLI_ASSOC);
            }
            
            // Get dosage guidelines
            $dose_query = "SELECT * FROM drugs_dosage_guidelines WHERE drug_id = ? ORDER BY patient_age_min ASC";
            $dose_stmt = $this->database->prepare($dose_query);
            if ($dose_stmt) {
                $dose_stmt->bind_param("i", $drug_id);
                $dose_stmt->execute();
                $dose_result = $dose_stmt->get_result();
                $drug['dosage_guidelines'] = $dose_result->fetch_all(MYSQLI_ASSOC);
            }
            
            return $drug;
        }
        
        return null;
    }
}
