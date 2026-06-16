<?php
/**
 * Doctor Consultation & E-Prescription Dashboard
 * Complete interface for consultations, prescriptions, and investigations
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

if (!isset($_SESSION['email']) || ($_SESSION['usertype'] ?? '') !== 'd') {
    header("Location: ../index.php");
    exit;
}

// Include dependencies
include '../system/config/connection.php';
include '../modules/consultation/ConsultationManager.php';
include '../modules/consultation/PrescriptionEngine.php';
include '../modules/consultation/DrugInteractionChecker.php';
include '../modules/consultation/PrescriptionValidator.php';

/** @var mysqli $database */

// Session check (implement your session logic here)
$doctor_id = $_SESSION['docid'] ?? $_SESSION['doctor_id'] ?? 1;
$doctor_name = $_SESSION['name'] ?? $_SESSION['doctor_name'] ?? 'Doctor';

// Initialize managers
$consultation_mgr = new ConsultationManager($database);
$drug_checker = new DrugInteractionChecker($database);
$validator = new PrescriptionValidator($database, $drug_checker);
$prescription_engine = new PrescriptionEngine($database, $validator, $drug_checker);

// Get current consultation if in edit mode
$current_consultation = null;
$consultation_id = $_GET['consultation_id'] ?? null;

if ($consultation_id) {
    $current_consultation = $consultation_mgr->getConsultationWithDetails($consultation_id);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>👨‍⚕️ Doctor Consultation & E-Prescription Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #2563eb;
            --secondary: #7c3aed;
            --success: #059669;
            --danger: #dc2626;
            --warning: #f59e0b;
            --info: #0891b2;
            --light: #f3f4f6;
            --dark: #111827;
            --border: #e5e7eb;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            font-size: 28px;
            color: var(--primary);
        }

        header .user-info {
            text-align: right;
        }

        .layout {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
        }

        aside {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        aside h3 {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary);
            color: var(--primary);
        }

        aside nav ul {
            list-style: none;
        }

        aside nav li {
            margin: 8px 0;
        }

        aside nav a {
            display: block;
            padding: 12px 15px;
            color: var(--dark);
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        aside nav a:hover,
        aside nav a.active {
            background: var(--primary);
            color: white;
        }

        .content {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .tabs {
            display: flex;
            border-bottom: 2px solid var(--border);
            background: var(--light);
        }

        .tab-button {
            flex: 1;
            padding: 15px 20px;
            border: none;
            background: transparent;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            color: #666;
            transition: all 0.3s ease;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
        }

        .tab-button.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background: white;
        }

        .tab-content {
            padding: 30px;
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--dark);
        }

        input, textarea, select {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        button {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(37, 99, 235, 0.3);
        }

        .btn-secondary {
            background: var(--secondary);
            color: white;
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .card {
            background: var(--light);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .drug-search {
            position: relative;
        }

        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid var(--border);
            border-top: none;
            border-radius: 0 0 6px 6px;
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }

        .search-results.active {
            display: block;
        }

        .search-result-item {
            padding: 12px 15px;
            cursor: pointer;
            border-bottom: 1px solid var(--border);
            transition: all 0.2s ease;
        }

        .search-result-item:hover {
            background: var(--light);
        }

        .drug-item {
            background: var(--light);
            border: 1px solid var(--warning);
            border-left: 4px solid var(--warning);
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .interaction-alert {
            background: #fef3c7;
            border: 1px solid #fcd34d;
            border-left: 4px solid var(--warning);
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 4px;
            color: #92400e;
        }

        .critical-warning {
            background: #fee2e2;
            border: 1px solid #fecaca;
            border-left: 4px solid var(--danger);
            color: #7f1d1d;
        }

        .success-alert {
            background: #dcfce7;
            border: 1px solid #bbf7d0;
            border-left: 4px solid var(--success);
            color: #166534;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }

        th {
            background: var(--light);
            font-weight: 600;
            color: var(--dark);
        }

        tr:hover {
            background: #fafafa;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-success {
            background: #dcfce7;
            color: #166534;
        }

        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-danger {
            background: #fee2e2;
            color: #7f1d1d;
        }

        .badge-info {
            background: #cffafe;
            color: #0c4a6e;
        }

        .signature-area {
            border: 2px dashed var(--border);
            padding: 40px;
            text-align: center;
            border-radius: 8px;
            background: var(--light);
            margin: 20px 0;
        }

        .signature-canvas {
            border: 1px solid var(--border);
            border-radius: 4px;
            background: white;
            cursor: crosshair;
            display: block;
            margin: 10px auto;
        }

        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid var(--light);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            max-width: 600px;
            width: 90%;
            padding: 30px;
            border-radius: 10px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border);
        }

        .modal-header h2 {
            color: var(--primary);
        }

        .close-modal {
            float: right;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }

        .close-modal:hover {
            color: var(--dark);
        }

        @media (max-width: 768px) {
            .layout {
                grid-template-columns: 1fr;
            }

            aside {
                position: static;
            }

            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div>
                <h1>👨‍⚕️ Doctor Consultation & E-Prescription</h1>
            </div>
            <div class="user-info">
                <p><strong><?php echo htmlspecialchars($doctor_name); ?></strong></p>
                <p style="font-size: 12px; color: #999;"><?php echo date('D, M d, Y H:i'); ?></p>
            </div>
        </header>

        <div class="layout">
            <!-- Sidebar -->
            <aside>
                <h3>📋 Quick Actions</h3>
                <nav>
                    <ul>
                        <li><a href="#" class="nav-link active" data-tab="consultations">New Consultation</a></li>
                        <li><a href="#" class="nav-link" data-tab="prescriptions">E-Prescriptions</a></li>
                        <li><a href="#" class="nav-link" data-tab="investigations">Investigations</a></li>
                        <li><a href="#" class="nav-link" data-tab="referrals">Referrals</a></li>
                        <li><a href="#" class="nav-link" data-tab="drug-search">Drug Formulary</a></li>
                    </ul>
                </nav>
                <hr style="margin: 20px 0; border: none; border-top: 1px solid var(--border);">
                <h3>📊 Recent</h3>
                <div id="recent-list" style="font-size: 12px; color: #666;"></div>
            </aside>

            <!-- Main Content -->
            <div class="content">
                <!-- Tab Navigation -->
                <div class="tabs">
                    <button class="tab-button active" data-tab="consultations">🏥 Consultation</button>
                    <button class="tab-button" data-tab="prescriptions">💊 E-Prescriptions</button>
                    <button class="tab-button" data-tab="investigations">🔬 Investigations</button>
                    <button class="tab-button" data-tab="referrals">📤 Referrals</button>
                    <button class="tab-button" data-tab="drug-search">🔍 Drug Search</button>
                </div>

                <!-- TAB 1: CONSULTATIONS -->
                <div class="tab-content active" id="consultations-tab">
                    <h2>🏥 Consultation Management</h2>
                    <form id="consultation-form">
                        <div class="grid-2">
                            <div class="form-group">
                                <label for="patient_id">Patient ID <span style="color: var(--danger);">*</span></label>
                                <input type="number" id="patient_id" name="patient_id" placeholder="Enter patient ID" required>
                                <input type="hidden" id="current_consultation_id" name="current_consultation_id">
                                <small id="patient-name-display" style="display: block; margin-top: 6px; color: #4b5563;"></small>
                                <small id="active-consultation-display" style="display: block; margin-top: 4px; color: #2563eb;"></small>
                            </div>
                            <div class="form-group">
                                <label for="consultation_type">Consultation Type</label>
                                <select id="consultation_type" name="consultation_type">
                                    <option value="general">General</option>
                                    <option value="follow_up">Follow-up</option>
                                    <option value="emergency">Emergency</option>
                                    <option value="telemedicine">Telemedicine</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="chief_complaint">Chief Complaint <span style="color: var(--danger);">*</span></label>
                            <input type="text" id="chief_complaint" name="chief_complaint" placeholder="e.g., Headache, Fever" required>
                        </div>

                        <div class="form-group">
                            <label for="reason_visit">Reason for Visit</label>
                            <textarea id="reason_visit" name="reason_visit" placeholder="Detailed reason for visit"></textarea>
                        </div>

                        <div class="grid-2">
                            <div class="form-group">
                                <label for="temperature">Temperature (°C)</label>
                                <input type="number" id="temperature" name="temperature" step="0.1" placeholder="98.6">
                            </div>
                            <div class="form-group">
                                <label for="bp">Blood Pressure (mmHg)</label>
                                <input type="text" id="bp" name="bp" placeholder="120/80">
                            </div>
                            <div class="form-group">
                                <label for="hr">Heart Rate (bpm)</label>
                                <input type="number" id="hr" name="hr" placeholder="72">
                            </div>
                            <div class="form-group">
                                <label for="rr">Respiratory Rate</label>
                                <input type="number" id="rr" name="rr" placeholder="20">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="consultation_notes">Consultation Notes</label>
                            <textarea id="consultation_notes" name="consultation_notes" placeholder="Detailed clinical notes..."></textarea>
                        </div>

                        <div class="form-group">
                            <label for="physical_exam">Physical Examination</label>
                            <textarea id="physical_exam" name="physical_exam" placeholder="Physical examination findings..."></textarea>
                        </div>

                        <h3 style="margin-top: 30px; margin-bottom: 15px;">📋 Diagnoses</h3>
                        <div id="diagnoses-list"></div>
                        <button type="button" class="btn-secondary btn-small" onclick="addDiagnosisRow()">+ Add Diagnosis</button>

                        <div style="margin-top: 20px;">
                            <button type="submit" class="btn-primary">💾 Save Consultation</button>
                            <button type="button" class="btn-secondary" onclick="switchTab('prescriptions')">Next: Add Prescriptions →</button>
                        </div>
                        <div id="consultation-status" style="margin-top: 12px; color: #0f172a; font-size: 0.9rem;"></div>
                    </form>
                </div>

                <!-- TAB 2: PRESCRIPTIONS -->
                <div class="tab-content" id="prescriptions-tab">
                    <h2>💊 E-Prescriptions</h2>
                    
                    <div id="interaction-alerts"></div>

                    <form id="prescription-form">
                        <h3>Drug Selection</h3>
                        <div class="form-group drug-search">
                            <label for="drug-search-input">Search Drug</label>
                            <input type="text" id="drug-search-input" placeholder="Search by name or generic name..." autocomplete="off">
                            <div class="search-results" id="drug-search-results"></div>
                        </div>

                        <h3 style="margin-top: 20px;">Selected Drugs</h3>
                        <div id="prescription-drugs-list"></div>

                        <div id="selected-drugs" style="margin-top: 20px;"></div>

                        <h3 style="margin-top: 30px;">Special Instructions</h3>
                        <div class="form-group">
                            <label for="special_instructions">Special Instructions</label>
                            <textarea id="special_instructions" name="special_instructions" placeholder="e.g., Do not take with dairy..."></textarea>
                        </div>

                        <div class="form-group">
                            <label for="patient_instructions">Patient Instructions</label>
                            <textarea id="patient_instructions" name="patient_instructions" placeholder="Instructions for patient..."></textarea>
                        </div>

                        <div class="form-group">
                            <label>
                                <input type="checkbox" id="allow_refills" name="allow_refills">
                                Allow Refills?
                            </label>
                            <input type="number" id="refill_count" name="refill_count" placeholder="Number of refills allowed" min="0">
                        </div>

                        <h3 style="margin-top: 30px;">Digital Signature</h3>
                        <div class="signature-area">
                            <p>Sign below to authorize this prescription</p>
                            <canvas id="signature-pad" class="signature-canvas" width="500" height="150" style="border: 1px solid var(--border);"></canvas>
                            <button type="button" class="btn-small" onclick="clearSignature()">Clear</button>
                        </div>

                        <div style="margin-top: 20px;">
                            <button type="submit" class="btn-primary">✅ Create & Sign Prescription</button>
                            <button type="button" class="btn-secondary" onclick="validatePrescription()">🔍 Validate Prescription</button>
                        </div>
                    </form>

                    <div id="prescription-validation-results" style="margin-top: 20px;"></div>
                </div>

                <!-- TAB 3: INVESTIGATIONS -->
                <div class="tab-content" id="investigations-tab">
                    <h2>🔬 Investigation Orders</h2>
                    <form id="investigation-form">
                        <div class="grid-2">
                            <div class="form-group">
                                <label for="inv_type">Investigation Type</label>
                                <select id="inv_type" name="inv_type">
                                    <option value="lab">Laboratory</option>
                                    <option value="imaging">Imaging</option>
                                    <option value="ecg">ECG</option>
                                    <option value="echo">Echocardiography</option>
                                    <option value="endoscopy">Endoscopy</option>
                                    <option value="biopsy">Biopsy</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="inv_urgency">Urgency</label>
                                <select id="inv_urgency" name="inv_urgency">
                                    <option value="routine">Routine</option>
                                    <option value="urgent">Urgent</option>
                                    <option value="stat">STAT</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inv_name">Investigation Name</label>
                            <input type="text" id="inv_name" name="inv_name" placeholder="e.g., Complete Blood Count">
                        </div>

                        <div class="form-group">
                            <label for="inv_indication">Clinical Indication</label>
                            <textarea id="inv_indication" name="inv_indication" placeholder="Why this test is being ordered..."></textarea>
                        </div>

                        <div class="form-group">
                            <label for="inv_tests">Tests to be performed</label>
                            <textarea id="inv_tests" name="inv_tests" placeholder="List of tests separated by commas..."></textarea>
                        </div>

                        <button type="submit" class="btn-primary">🔬 Place Investigation Order</button>
                    </form>

                    <h3 style="margin-top: 30px;">Previous Orders</h3>
                    <table id="investigation-history"></table>
                </div>

                <!-- TAB 4: REFERRALS -->
                <div class="tab-content" id="referrals-tab">
                    <h2>📤 Patient Referrals</h2>
                    <form id="referral-form">
                        <div class="grid-2">
                            <div class="form-group">
                                <label for="ref_type">Referral Type</label>
                                <select id="ref_type" name="ref_type">
                                    <option value="internal">Internal (Cross-Consultation)</option>
                                    <option value="external">External</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="ref_urgency">Urgency</label>
                                <select id="ref_urgency" name="ref_urgency">
                                    <option value="routine">Routine</option>
                                    <option value="urgent">Urgent</option>
                                    <option value="emergency">Emergency</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="ref_department">Department/Specialty</label>
                            <input type="text" id="ref_department" name="ref_department" placeholder="e.g., Cardiology">
                        </div>

                        <div class="form-group">
                            <label for="ref_doctor">Referred to Doctor (if known)</label>
                            <input type="text" id="ref_doctor" name="ref_doctor" placeholder="Doctor name">
                        </div>

                        <div class="form-group" id="ref_facility_group" style="display: none;">
                            <label for="ref_facility">External Facility Name</label>
                            <input type="text" id="ref_facility" name="ref_facility" placeholder="Hospital or clinic name">
                        </div>

                        <div class="form-group" id="ref_specialty_group" style="display: none;">
                            <label for="ref_specialty">Specialty</label>
                            <input type="text" id="ref_specialty" name="ref_specialty" placeholder="e.g., Cardiology">
                        </div>

                        <div class="form-group">
                            <label for="ref_reason">Reason for Referral</label>
                            <textarea id="ref_reason" name="ref_reason" placeholder="Detailed reason for referral..."></textarea>
                        </div>

                        <div id="consultation-id-field" style="display: none;">
                            <input type="hidden" id="ref_consultation_id" name="ref_consultation_id">
                        </div>

                        <button type="submit" class="btn-primary">📤 Create Referral</button>
                    </form>
                </div>

                <!-- TAB 5: DRUG SEARCH -->
                <div class="tab-content" id="drug-search-tab">
                    <h2>🔍 Drug Formulary Search</h2>
                    <div class="form-group">
                        <label for="global-drug-search">Search Drugs</label>
                        <input type="text" id="global-drug-search" placeholder="Search by name, generic name, or class...">
                    </div>
                    <table id="drug-search-results-table"></table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for drug details -->
    <div class="modal" id="drug-details-modal">
        <div class="modal-content">
            <div class="modal-header">
                <span class="close-modal" onclick="closeDrugModal()">&times;</span>
                <h2 id="drug-modal-title"></h2>
            </div>
            <div id="drug-modal-content"></div>
        </div>
    </div>

    <script>
        let currentConsultationId = <?php echo $consultation_id ? (int)$consultation_id : 'null'; ?>;
        const currentDoctorId = <?php echo (int)$doctor_id; ?>;

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            setupTabNavigation();
            setupDrugSearch();
            setupSignaturePad();
            loadRecentPatients();
            setupFormHandlers();
            setupReferralTypeToggle();
            setupPatientLookup();
        });

        // Tab Navigation
        function setupTabNavigation() {
            const tabButtons = document.querySelectorAll('.tab-button');
            const tabContents = document.querySelectorAll('.tab-content');
            const navLinks = document.querySelectorAll('.nav-link');

            tabButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const tabName = this.getAttribute('data-tab');
                    switchTab(tabName);
                    this.classList.add('active');
                    tabButtons.forEach(b => {
                        if (b !== this) b.classList.remove('active');
                    });
                });
            });

            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const tabName = this.getAttribute('data-tab');
                    switchTab(tabName);
                    navLinks.forEach(l => l.classList.remove('active'));
                    this.classList.add('active');
                    // Also update top tabs
                    tabButtons.forEach(b => {
                        if (b.getAttribute('data-tab') === tabName) {
                            b.classList.add('active');
                        } else {
                            b.classList.remove('active');
                        }
                    });
                });
            });
        }

        function switchTab(tabName) {
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(content => content.classList.remove('active'));
            const activeTab = document.getElementById(tabName + '-tab') || document.getElementById(tabName);
            if (activeTab) activeTab.classList.add('active');
        }

        // Drug Search functionality
        function setupDrugSearch() {
            const searchInput = document.getElementById('drug-search-input');
            const searchResults = document.getElementById('drug-search-results');

            searchInput.addEventListener('input', function() {
                const term = this.value.trim();
                if (term.length < 1) {
                    searchResults.classList.remove('active');
                    searchResults.innerHTML = '';
                    return;
                }

                fetch('consultation_apis.php?action=search_drugs', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ search_term: term })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        searchResults.innerHTML = data.drugs.map(drug => `
                            <div class="search-result-item" onclick="selectDrug(${drug.drug_id}, '${drug.drug_name}', ${drug.drug_id})">
                                <strong>${drug.drug_name}</strong><br>
                                <small>${drug.generic_name} (${drug.drug_category})</small>
                            </div>
                        `).join('');
                        if (data.drugs.length > 0) {
                            searchResults.classList.add('active');
                        } else {
                            searchResults.classList.remove('active');
                        }
                    }
                });
            });

            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    searchResults.classList.remove('active');
                }
            });

            document.addEventListener('click', function(e) {
                if (!searchResults.contains(e.target) && e.target !== searchInput) {
                    searchResults.classList.remove('active');
                }
            });
        }

        function selectDrug(drugId, drugName, drugIdVal) {
            const drugList = document.getElementById('prescription-drugs-list');
            const existingDrug = document.getElementById('drug-row-' + drugId);
            const searchInput = document.getElementById('drug-search-input');
            const searchResults = document.getElementById('drug-search-results');

            if (existingDrug) {
                alert('Drug already added to prescription');
                return;
            }

            const html = `
                <div class="drug-item" id="drug-row-${drugId}">
                    <div>
                        <strong>${drugName}</strong>
                        <div style="font-size: 12px; color: #666;">
                            <input type="hidden" name="drug_ids[]" value="${drugId}">
                            Dose: <input type="number" style="width: 60px;" placeholder="Value" name="dose_values[]" step="0.1" required>
                            <select style="width: 80px;" name="dose_units[]" required>
                                <option value="mg">mg</option>
                                <option value="ml">ml</option>
                                <option value="mcg">mcg</option>
                                <option value="g">g</option>
                            </select>
                            Freq: <input type="text" style="width: 100px;" placeholder="e.g., twice daily" name="frequencies[]" required>
                            Route: <select style="width: 80px;" name="routes[]" required>
                                <option value="oral">Oral</option>
                                <option value="IV">IV</option>
                                <option value="IM">IM</option>
                                <option value="topical">Topical</option>
                                <option value="inhaled">Inhaled</option>
                            </select>
                            Duration (days): <input type="number" style="width: 60px;" name="durations[]" placeholder="7">
                            Qty: <input type="number" style="width: 60px;" name="quantities[]" placeholder="14" required>
                        </div>
                    </div>
                    <button type="button" class="btn-danger btn-small" onclick="removeDrug(${drugId})">✕</button>
                </div>
            `;

            drugList.appendChild(document.createElement('div'));
            drugList.lastChild.innerHTML = html;

            if (searchInput) {
                searchInput.value = '';
            }
            if (searchResults) {
                searchResults.classList.remove('active');
                searchResults.innerHTML = '';
            }

            // Check interactions
            checkInteractionsForPrescription();
        }

        function removeDrug(drugId) {
            const drugRow = document.getElementById('drug-row-' + drugId);
            if (drugRow) drugRow.remove();
            checkInteractionsForPrescription();
        }

        function addDiagnosisRow() {
            const list = document.getElementById('diagnoses-list');
            const html = `
                <div class="card diagnosis-row" style="display: flex; gap: 10px; align-items: center;">
                    <input type="text" class="diag-icd" placeholder="ICD Code" style="width: 100px;">
                    <input type="text" class="diag-desc" placeholder="Diagnosis Description" style="flex: 1;">
                    <label><input type="checkbox" class="diag-primary"> Primary</label>
                    <select class="diag-severity" style="width: 100px;">
                        <option value="mild">Mild</option>
                        <option value="moderate" selected>Moderate</option>
                        <option value="severe">Severe</option>
                        <option value="critical">Critical</option>
                    </select>
                    <button type="button" class="btn-danger btn-small" onclick="this.parentElement.remove()">✕</button>
                </div>
            `;
            list.insertAdjacentHTML('beforeend', html);
        }

        // Signature Pad
        let signaturePad = null;
        function setupSignaturePad() {
            const canvas = document.getElementById('signature-pad');
            signaturePad = {
                strokeColor: "#333",
                lastX: null,
                lastY: null,
                isDrawing: false
            };

            canvas.addEventListener('mousedown', (e) => {
                signaturePad.isDrawing = true;
                [signaturePad.lastX, signaturePad.lastY] = [e.offsetX, e.offsetY];
            });

            canvas.addEventListener('mousemove', (e) => {
                if (!signaturePad.isDrawing) return;
                const ctx = canvas.getContext('2d');
                ctx.strokeStyle = signaturePad.strokeColor;
                ctx.lineWidth = 2;
                ctx.lineCap = 'round';
                ctx.lineJoin = 'round';
                ctx.beginPath();
                ctx.moveTo(signaturePad.lastX, signaturePad.lastY);
                ctx.lineTo(e.offsetX, e.offsetY);
                ctx.stroke();
                [signaturePad.lastX, signaturePad.lastY] = [e.offsetX, e.offsetY];
            });

            canvas.addEventListener('mouseup', () => {
                signaturePad.isDrawing = false;
            });

            canvas.addEventListener('mouseleave', () => {
                signaturePad.isDrawing = false;
            });
        }

        function clearSignature() {
            const canvas = document.getElementById('signature-pad');
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        }

        function checkInteractionsForPrescription() {
            const drugIds = Array.from(document.querySelectorAll('input[name="drug_ids[]"]'))
                .map(input => parseInt(input.value));

            if (drugIds.length < 2) return;

            fetch('consultation_apis.php?action=check_interactions', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ drug_ids: drugIds })
            })
            .then(r => r.json())
            .then(data => {
                const alertsDiv = document.getElementById('interaction-alerts');
                alertsDiv.innerHTML = '';

                if (data.interactions && data.interactions.length > 0) {
                    data.interactions.forEach(interaction => {
                        const severity = interaction.severity_score >= 75 ? 'critical-warning' : '';
                        alertsDiv.innerHTML += `
                            <div class="interaction-alert ${severity}">
                                <strong>⚠️ Interaction:</strong> ${interaction.drug_1_name} + ${interaction.drug_2_name}<br>
                                <small>${interaction.description}</small>
                            </div>
                        `;
                    });
                } else if (data.success) {
                    alertsDiv.innerHTML = '<div class="success-alert">✅ No significant interactions detected</div>';
                }
            });
        }

        function validatePrescription() {
            alert('Validation feature coming soon');
        }

        function loadRecentPatients() {
            fetch('consultation_apis.php?action=get_recent_patients')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const recentList = document.getElementById('recent-list');
                    recentList.innerHTML = data.recent.map(p => `
                        <div style="padding: 8px; border-bottom: 1px solid var(--border); cursor: pointer;">
                            ${p.patient_name} <br/> <small>ID: ${p.patient_id}</small>
                        </div>
                    `).join('');
                }
            });
        }

        function closeDrugModal() {
            document.getElementById('drug-details-modal').classList.remove('active');
        }

        function setupFormHandlers() {
            const consultationForm = document.getElementById('consultation-form');
            const prescriptionForm = document.getElementById('prescription-form');
            const investigationForm = document.getElementById('investigation-form');
            const referralForm = document.getElementById('referral-form');
            const consultationStatus = document.getElementById('consultation-status');

            consultationForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                const patientId = getPatientId();
                if (!patientId) {
                    alert('Enter a valid patient ID');
                    return;
                }

                const payload = {
                    patient_id: patientId,
                    doctor_id: currentDoctorId,
                    consultation_type: document.getElementById('consultation_type').value,
                    department: '',
                    reason_for_visit: document.getElementById('reason_visit').value,
                    chief_complaint: document.getElementById('chief_complaint').value,
                    consultation_notes: document.getElementById('consultation_notes').value,
                    physical_exam: document.getElementById('physical_exam').value,
                    temperature: document.getElementById('temperature').value,
                    bp: document.getElementById('bp').value,
                    hr: document.getElementById('hr').value,
                    rr: document.getElementById('rr').value
                };

                const result = await postJson('create_consultation', payload);
                if (!result.success) {
                    const message = result.error || result.message || 'Unable to save consultation';
                    if (consultationStatus) {
                        consultationStatus.textContent = 'Save failed: ' + message;
                    }
                    alert('Error: ' + message);
                    return;
                }

                currentConsultationId = result.consultation_id;
                const currentIdField = document.getElementById('current_consultation_id');
                if (currentIdField) {
                    currentIdField.value = currentConsultationId;
                }
                persistConsultationId(currentConsultationId, patientId);
                updateActiveConsultationLabel();
                const diagRows = document.querySelectorAll('.diagnosis-row');
                for (const row of diagRows) {
                    const icd = row.querySelector('.diag-icd').value.trim();
                    const desc = row.querySelector('.diag-desc').value.trim();
                    if (!icd && !desc) {
                        continue;
                    }
                    await postJson('add_diagnosis', {
                        consultation_id: currentConsultationId,
                        icd_code: icd,
                        diagnosis_description: desc,
                        is_primary: row.querySelector('.diag-primary').checked,
                        severity: row.querySelector('.diag-severity').value
                    });
                }

                const refIdField = document.getElementById('ref_consultation_id');
                if (refIdField) {
                    refIdField.value = currentConsultationId;
                }

                if (consultationStatus) {
                    consultationStatus.textContent = 'Saved consultation #' + currentConsultationId + ' for patient #' + patientId;
                }
                alert('Consultation saved successfully. ID: ' + currentConsultationId);
            });

            prescriptionForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                const patientId = getPatientId();
                if (!currentConsultationId) {
                    const currentIdField = document.getElementById('current_consultation_id');
                    if (currentIdField && currentIdField.value) {
                        currentConsultationId = parseInt(currentIdField.value, 10);
                    } else {
                        currentConsultationId = loadConsultationId(patientId);
                    }
                }

                if (!patientId || !currentConsultationId) {
                    alert('Save the consultation first. Patient ID: ' + patientId + ', Consultation ID: ' + currentConsultationId);
                    return;
                }

                const allowRefills = document.getElementById('allow_refills').checked;
                const refillCount = parseInt(document.getElementById('refill_count').value, 10) || 0;

                const createResult = await postJson('create_prescription', {
                    consultation_id: currentConsultationId,
                    patient_id: patientId,
                    doctor_id: currentDoctorId,
                    prescription_type: 'new',
                    special_instructions: document.getElementById('special_instructions').value,
                    patient_instructions: document.getElementById('patient_instructions').value,
                    refill_allowed: allowRefills ? refillCount : 0
                });

                if (!createResult.success) {
                    alert('Error: ' + (createResult.error || createResult.message || 'Unable to create prescription'));
                    return;
                }

                const prescriptionId = createResult.prescription_id;
                const drugRows = document.querySelectorAll('#prescription-drugs-list .drug-item');
                for (const row of drugRows) {
                    const drugId = parseInt(row.querySelector('input[name="drug_ids[]"]').value, 10);
                    const doseValue = parseFloat(row.querySelector('input[name="dose_values[]"]').value || 0);
                    const doseUnit = row.querySelector('select[name="dose_units[]"]').value;
                    const frequency = row.querySelector('input[name="frequencies[]"]').value;
                    const route = row.querySelector('select[name="routes[]"]').value;
                    const durationDays = parseInt(row.querySelector('input[name="durations[]"]').value, 10) || null;
                    const quantity = parseInt(row.querySelector('input[name="quantities[]"]').value, 10) || 0;

                    await postJson('add_drug_to_prescription', {
                        prescription_id: prescriptionId,
                        drug_id: drugId,
                        dose_value: doseValue,
                        dose_unit: doseUnit,
                        frequency: frequency,
                        route_of_admin: route,
                        duration_days: durationDays,
                        quantity: quantity,
                        special_instructions: ''
                    });
                }

                const password = prompt('Enter your doctor password to sign (optional):');
                if (password) {
                    const signResult = await postJson('sign_prescription', {
                        prescription_id: prescriptionId,
                        doctor_id: currentDoctorId,
                        password: password
                    });

                    if (signResult.success) {
                        await postJson('send_prescription_to_pharmacy', {
                            prescription_id: prescriptionId
                        });
                    } else {
                        alert('Prescription saved but not signed: ' + (signResult.error || signResult.message));
                    }
                }

                alert('Prescription saved successfully.');
            });

            investigationForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                const patientId = getPatientId();
                if (!currentConsultationId) {
                    const currentIdField = document.getElementById('current_consultation_id');
                    if (currentIdField && currentIdField.value) {
                        currentConsultationId = parseInt(currentIdField.value, 10);
                    } else {
                        currentConsultationId = loadConsultationId(patientId);
                    }
                }

                if (!patientId || !currentConsultationId) {
                    alert('Save the consultation first.');
                    return;
                }

                const testsRaw = document.getElementById('inv_tests').value;
                const tests = testsRaw
                    .split(',')
                    .map(name => name.trim())
                    .filter(Boolean)
                    .map(name => ({ test_name: name }));

                const result = await postJson('order_investigation', {
                    consultation_id: currentConsultationId,
                    patient_id: patientId,
                    doctor_id: currentDoctorId,
                    investigation_type: document.getElementById('inv_type').value,
                    investigation_name: document.getElementById('inv_name').value,
                    clinical_indication: document.getElementById('inv_indication').value,
                    urgency: document.getElementById('inv_urgency').value,
                    tests: tests
                });

                if (!result.success) {
                    alert('Error: ' + (result.error || result.message || 'Unable to place investigation'));
                    return;
                }

                alert('Investigation order placed successfully.');
            });

            referralForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                const patientId = getPatientId();
                if (!currentConsultationId) {
                    const currentIdField = document.getElementById('current_consultation_id');
                    if (currentIdField && currentIdField.value) {
                        currentConsultationId = parseInt(currentIdField.value, 10);
                    } else {
                        currentConsultationId = loadConsultationId(patientId);
                    }
                }

                if (!patientId || !currentConsultationId) {
                    alert('Save the consultation first.');
                    return;
                }

                const referralType = document.getElementById('ref_type').value;
                const result = await postJson('create_referral', {
                    consultation_id: currentConsultationId,
                    patient_id: patientId,
                    doctor_id: currentDoctorId,
                    facility_name: document.getElementById('ref_facility')?.value || '',
                    department: document.getElementById('ref_department').value,
                    doctor_name: document.getElementById('ref_doctor').value,
                    specialty: document.getElementById('ref_specialty')?.value || '',
                    reason: document.getElementById('ref_reason').value,
                    urgency: document.getElementById('ref_urgency').value,
                    referral_type: referralType
                });

                if (!result.success) {
                    alert('Error: ' + (result.error || result.message || 'Unable to create referral'));
                    return;
                }

                alert('Referral created successfully.');
            });
        }

        function setupReferralTypeToggle() {
            const refType = document.getElementById('ref_type');
            const facilityGroup = document.getElementById('ref_facility_group');
            const specialtyGroup = document.getElementById('ref_specialty_group');

            if (!refType || !facilityGroup || !specialtyGroup) return;

            const toggle = () => {
                const isExternal = refType.value === 'external';
                facilityGroup.style.display = isExternal ? 'block' : 'none';
                specialtyGroup.style.display = isExternal ? 'block' : 'none';
            };

            refType.addEventListener('change', toggle);
            toggle();
        }

        function getPatientId() {
            const value = document.getElementById('patient_id').value;
            return parseInt(value, 10);
        }

        function setupPatientLookup() {
            const input = document.getElementById('patient_id');
            const display = document.getElementById('patient-name-display');
            const currentIdField = document.getElementById('current_consultation_id');
            if (!input || !display) return;

            let lastValue = '';
            const update = () => {
                const patientId = input.value.trim();
                if (!patientId) {
                    display.textContent = '';
                    return;
                }
                if (patientId === lastValue) return;
                lastValue = patientId;

                fetch(`consultation_apis.php?action=get_patient_info&patient_id=${encodeURIComponent(patientId)}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success && data.patient) {
                            display.textContent = `Patient: ${data.patient.pname}`;
                            const storedId = loadConsultationId(parseInt(patientId, 10));
                            if (storedId && currentIdField) {
                                currentConsultationId = storedId;
                                currentIdField.value = storedId;
                                updateActiveConsultationLabel();
                            }
                        } else {
                            display.textContent = 'Patient not found.';
                            updateActiveConsultationLabel();
                        }
                    })
                    .catch(() => {
                        display.textContent = 'Unable to load patient.';
                        updateActiveConsultationLabel();
                    });
            };

            input.addEventListener('change', update);
            input.addEventListener('blur', update);
        }

        function persistConsultationId(consultationId, patientId) {
            if (!consultationId || !patientId) return;
            localStorage.setItem('hms_consultation_id', String(consultationId));
            localStorage.setItem('hms_consultation_patient', String(patientId));
        }

        function loadConsultationId(patientId) {
            const storedId = localStorage.getItem('hms_consultation_id');
            const storedPatient = localStorage.getItem('hms_consultation_patient');
            if (!storedId || !storedPatient) return null;
            if (String(patientId) !== String(storedPatient)) return null;
            return parseInt(storedId, 10);
        }

        function updateActiveConsultationLabel() {
            const label = document.getElementById('active-consultation-display');
            if (!label) return;
            if (currentConsultationId) {
                label.textContent = `Active Consultation: #${currentConsultationId}`;
            } else {
                label.textContent = '';
            }
        }

        function postJson(action, payload) {
            return fetch(`consultation_apis.php?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            }).then(async (r) => {
                const text = await r.text();
                try {
                    return JSON.parse(text);
                } catch (error) {
                    return { success: false, message: text || 'Server error' };
                }
            }).catch((error) => ({ success: false, message: error.message }));
        }
    </script>
</body>
</html>
