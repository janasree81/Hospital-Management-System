<?php
/**
 * Consultation & E-Prescription Platform
 * REST API Endpoints
 * 
 * Handles all API requests from the doctor interface and other modules
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

session_start();

function respond_error($message, $http_code = 500) {
    http_response_code($http_code);
    echo json_encode([
        'success' => false,
        'message' => $message
    ]);
    exit;
}

set_exception_handler(function ($e) {
    respond_error('Exception: ' . $e->getMessage());
});

set_error_handler(function ($severity, $message, $file, $line) {
    respond_error('PHP Error: ' . $message . ' in ' . basename($file) . ':' . $line);
});

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        respond_error('Fatal Error: ' . $error['message'] . ' in ' . basename($error['file']) . ':' . $error['line']);
    }
});

include '../system/config/connection.php';
include '../modules/consultation/ConsultationManager.php';
include '../modules/consultation/PrescriptionEngine.php';
include '../modules/consultation/DrugInteractionChecker.php';
include '../modules/consultation/PrescriptionValidator.php';

/** @var mysqli $database */

// Get action
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Initialize managers
$consultation_mgr = new ConsultationManager($database);
$drug_checker = new DrugInteractionChecker($database);
$validator = new PrescriptionValidator($database, $drug_checker);
$prescription_engine = new PrescriptionEngine($database, $validator, $drug_checker);

$session_doctor_id = $_SESSION['docid'] ?? $_SESSION['doctor_id'] ?? 1;

$response = ['success' => false, 'message' => 'Unknown action'];

try {
    switch ($action) {
        // ============================================================================
        // CONSULTATION ENDPOINTS
        // ============================================================================
        
        case 'create_consultation':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                $vital_signs = [
                    'temperature' => $data['temperature'] ?? null,
                    'bp' => $data['bp'] ?? null,
                    'hr' => $data['hr'] ?? null,
                    'rr' => $data['rr'] ?? null
                ];
                
                $result = $consultation_mgr->createConsultation([
                    'patient_id' => intval($data['patient_id']),
                    'doctor_id' => intval($data['doctor_id'] ?? $session_doctor_id),
                    'consultation_type' => $data['consultation_type'] ?? 'general',
                    'department' => $data['department'] ?? '',
                    'reason_for_visit' => $data['reason_for_visit'] ?? '',
                    'chief_complaint' => $data['chief_complaint'] ?? '',
                    'initial_notes' => $data['consultation_notes'] ?? '',
                    'vital_signs' => $vital_signs
                ]);
                
                $response = $result;
            }
            break;

        case 'update_consultation':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $result = $consultation_mgr->updateConsultationNotes(
                    intval($data['consultation_id']),
                    $data['notes'] ?? '',
                    $data['physical_exam'] ?? null,
                    $data['vital_signs'] ?? null
                );
                $response = $result;
            }
            break;

        case 'add_diagnosis':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $result = $consultation_mgr->addDiagnosis(
                    intval($data['consultation_id']),
                    $data['icd_code'] ?? '',
                    $data['diagnosis_description'] ?? '',
                    boolval($data['is_primary'] ?? false),
                    $data['severity'] ?? 'moderate'
                );
                $response = $result;
            }
            break;

        case 'get_consultation':
            $consultation_id = intval($_GET['consultation_id'] ?? 0);
            if ($consultation_id > 0) {
                $consultation = $consultation_mgr->getConsultationWithDetails($consultation_id);
                $response = [
                    'success' => $consultation !== null,
                    'consultation' => $consultation
                ];
            }
            break;

        // ============================================================================
        // PRESCRIPTION ENDPOINTS
        // ============================================================================
        
        case 'create_prescription':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $result = $prescription_engine->createPrescription([
                    'consultation_id' => intval($data['consultation_id']),
                    'patient_id' => intval($data['patient_id']),
                    'doctor_id' => intval($data['doctor_id'] ?? $session_doctor_id),
                    'prescription_type' => $data['prescription_type'] ?? 'new',
                    'special_instructions' => $data['special_instructions'] ?? '',
                    'patient_instructions' => $data['patient_instructions'] ?? '',
                    'refill_allowed' => intval($data['refill_allowed'] ?? 0)
                ]);
                
                $response = $result;
            }
            break;

        case 'add_drug_to_prescription':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $result = $prescription_engine->addDrugToPrescription(
                    intval($data['prescription_id']),
                    [
                        'drug_id' => intval($data['drug_id']),
                        'brand_id' => intval($data['brand_id'] ?? 0) ?: null,
                        'dose_value' => floatval($data['dose_value']),
                        'dose_unit' => $data['dose_unit'] ?? 'mg',
                        'frequency' => $data['frequency'] ?? '',
                        'route_of_admin' => $data['route_of_admin'] ?? 'oral',
                        'duration_days' => intval($data['duration_days'] ?? 0) ?: null,
                        'quantity' => intval($data['quantity'] ?? 0),
                        'special_instructions' => $data['special_instructions'] ?? '',
                        'substitution_allowed' => intval($data['substitution_allowed'] ?? 1)
                    ]
                );
                $response = $result;
            }
            break;

        case 'sign_prescription':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $result = $prescription_engine->signPrescription(
                    intval($data['prescription_id']),
                    intval($data['doctor_id'] ?? $session_doctor_id),
                    $data['password'] ?? ''
                );
                $response = $result;
            }
            break;

        case 'send_prescription_to_pharmacy':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $result = $prescription_engine->sendToPharmacy(intval($data['prescription_id']));
                $response = $result;
            }
            break;

        case 'validate_prescription':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $validation = $validator->validatePrescription(
                    intval($data['prescription_id']),
                    intval($data['patient_id'])
                );
                $response = [
                    'success' => true,
                    'validation' => $validation
                ];
            }
            break;

        case 'get_prescription':
            $prescription_id = intval($_GET['prescription_id'] ?? 0);
            if ($prescription_id > 0) {
                $prescription = $prescription_engine->getPrescriptionWithDetails($prescription_id);
                $response = [
                    'success' => $prescription !== null,
                    'prescription' => $prescription
                ];
            }
            break;

        // ============================================================================
        // DRUG INTERACTION & CHECKING ENDPOINTS
        // ============================================================================
        
        case 'search_drugs':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $search_term = $data['search_term'] ?? '';
                
                if (strlen($search_term) >= 2) {
                    $drugs = $consultation_mgr->searchDrugs($search_term, 20);
                    $response = [
                        'success' => true,
                        'drugs' => $drugs,
                        'count' => count($drugs)
                    ];
                } else {
                    $response = ['success' => false, 'message' => 'Search term too short'];
                }
            }
            break;

        case 'get_drug_brands':
            $drug_id = intval($_GET['drug_id'] ?? 0);
            if ($drug_id > 0) {
                $brands = $consultation_mgr->getDrugBrands($drug_id);
                $response = [
                    'success' => true,
                    'brands' => $brands
                ];
            }
            break;

        case 'check_interactions':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $drug_ids = $data['drug_ids'] ?? [];
                
                if (count($drug_ids) >= 2) {
                    $patient_data = $data['patient_data'] ?? [];
                    $interaction_result = $drug_checker->checkMultiDrugInteractions($drug_ids, $patient_data);
                    
                    $response = [
                        'success' => true,
                        'interactions' => $interaction_result['drug_interactions'],
                        'contraindications' => $interaction_result['contraindications'],
                        'warnings' => $interaction_result['warnings'],
                        'risk_level' => $interaction_result['risk_level'],
                        'summary' => $interaction_result['summary']
                    ];
                } else {
                    $response = ['success' => true, 'interactions' => []];
                }
            }
            break;

        case 'get_drug_info':
            $drug_id = intval($_GET['drug_id'] ?? 0);
            if ($drug_id > 0) {
                $drug_info = $drug_checker->getDrugInfo($drug_id);
                $response = [
                    'success' => $drug_info !== null,
                    'drug' => $drug_info
                ];
            }
            break;

        // ============================================================================
        // INVESTIGATION ENDPOINTS
        // ============================================================================
        
        case 'order_investigation':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $result = $consultation_mgr->orderInvestigation([
                    'consultation_id' => intval($data['consultation_id']),
                    'patient_id' => intval($data['patient_id']),
                    'doctor_id' => intval($data['doctor_id'] ?? $session_doctor_id),
                    'investigation_type' => $data['investigation_type'] ?? 'lab',
                    'investigation_name' => $data['investigation_name'] ?? '',
                    'investigation_code' => $data['investigation_code'] ?? '',
                    'clinical_indication' => $data['clinical_indication'] ?? '',
                    'urgency' => $data['urgency'] ?? 'routine',
                    'tests' => $data['tests'] ?? []
                ]);
                $response = $result;
            }
            break;

        // ============================================================================
        // REFERRAL ENDPOINTS
        // ============================================================================
        
        case 'create_referral':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $result = $consultation_mgr->createReferral([
                    'consultation_id' => intval($data['consultation_id']),
                    'patient_id' => intval($data['patient_id']),
                    'doctor_id' => intval($data['doctor_id'] ?? $session_doctor_id),
                    'facility_name' => $data['facility_name'] ?? '',
                    'department' => $data['department'] ?? '',
                    'doctor_name' => $data['doctor_name'] ?? '',
                    'specialty' => $data['specialty'] ?? '',
                    'reason' => $data['reason'] ?? '',
                    'urgency' => $data['urgency'] ?? 'routine',
                    'referral_type' => $data['referral_type'] ?? 'specialist'
                ]);
                $response = $result;
            }
            break;

        case 'create_cross_consultation':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $result = $consultation_mgr->requestCrossConsultation(
                    intval($data['consultation_id']),
                    intval($data['doctor_id'] ?? $session_doctor_id),
                    $data['department'] ?? '',
                    $data['reason'] ?? '',
                    boolval($data['urgent'] ?? false)
                );
                $response = $result;
            }
            break;

        // ============================================================================
        // UTILITY ENDPOINTS
        // ============================================================================
        
        case 'get_recent_patients':
            $query = "SELECT pid as patient_id, pname as patient_name FROM patient LIMIT 5";
            $result = $database->query($query);
            $recent = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $recent[] = $row;
                }
            }
            $response = [
                'success' => true,
                'recent' => $recent
            ];
            break;

        case 'get_consultation_history':
            $patient_id = intval($_GET['patient_id'] ?? 0);
            if ($patient_id > 0) {
                $query = "SELECT consultation_id, consultation_date, chief_complaint, status FROM consultations WHERE patient_id = ? ORDER BY consultation_date DESC LIMIT 10";
                $stmt = $database->prepare($query);
                if ($stmt) {
                    $stmt->bind_param("i", $patient_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $consultations = $result->fetch_all(MYSQLI_ASSOC);
                    
                    $response = [
                        'success' => true,
                        'consultations' => $consultations
                    ];
                }
            }
            break;

        case 'get_patient_info':
            $patient_id = intval($_GET['patient_id'] ?? 0);
            if ($patient_id > 0) {
                $query = "SELECT * FROM patient WHERE pid = ?";
                $stmt = $database->prepare($query);
                if ($stmt) {
                    $stmt->bind_param("i", $patient_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    if ($patient = $result->fetch_assoc()) {
                        $response = [
                            'success' => true,
                            'patient' => $patient
                        ];
                    }
                }
            }
            break;

        case 'emr_audit_log':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $query = "
                    INSERT INTO emr_audit_log (record_type, record_id, action_type, actor_id, actor_role, changes_made, ip_address)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ";
                $stmt = $database->prepare($query);
                if ($stmt) {
                    $changes = json_encode($data['changes'] ?? []);
                    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
                    $doctor_id = intval($_SESSION['doctor_id'] ?? 1);
                    $actor_role = $data['actor_role'] ?? 'doctor';
                    $stmt->bind_param(
                        "siissss",
                        $data['record_type'],
                        $data['record_id'],
                        $data['action_type'],
                        $doctor_id,
                        $actor_role,
                        $changes,
                        $ip
                    );
                    
                    $response = [
                        'success' => $stmt->execute(),
                        'message' => 'Action logged successfully'
                    ];
                }
            }
            break;

        default:
            $response = ['success' => false, 'message' => 'Unknown action: ' . $action];
    }
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error: ' . $e->getMessage(),
        'error' => $e->getMessage()
    ];
}

echo json_encode($response);
exit;
