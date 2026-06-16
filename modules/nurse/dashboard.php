<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'n') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$nurse_id = $_SESSION['nid'] ?? $_SESSION['nurseid'];
$nurse_name = $_SESSION['name'];

// Create vitals log table if not exists
    <!-- nurse inline styles moved to css/fivora.css -->
        
        .btn {
            padding: 0.75rem 1.5rem;
            background: #2196F3;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn:hover {
            background: #1976D2;
        }
        
        .btn-secondary {
            background: #757575;
        }
        
        .btn-secondary:hover {
            background: #616161;
        }

        .legend {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .legend-color {
            width: 20px;
            height: 20px;
            border-radius: 4px;
        }

        .btn-emergency {
            background: #d32f2f !important;
            animation: pulse 2s infinite;
        }

        .btn-emergency:hover {
            background: #c62828 !important;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        }

        .modal-header {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 1.5rem;
            color: #333;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #2196F3;
            box-shadow: 0 0 4px rgba(33, 150, 243, 0.3);
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .btn-close {
            background: #757575;
        }

        .btn-close:hover {
            background: #616161;
        }

        .alert {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background: #c8e6c9;
            color: #2e7d32;
            border-left: 4px solid #4caf50;
        }

        .alert-error {
            background: #ffcdd2;
            color: #c62828;
            border-left: 4px solid #f44336;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/../../includes/header.php'; ?>
        
        <?php if (!empty($bed_success)): ?>
            <div class="alert alert-success"><?php echo $bed_success; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($bed_error)): ?>
            <div class="alert alert-error"><?php echo $bed_error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($emergency_success)): ?>
            <div class="alert alert-success"><?php echo $emergency_success; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($emergency_error)): ?>
            <div class="alert alert-error"><?php echo $emergency_error; ?></div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($patients_list); ?></div>
                <div class="stat-label">Active Patients</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($patients_list, function($p) use ($vitals_by_patient) {
                    $status = get_bed_status($vitals_by_patient[$p['pid']] ?? []);
                    return $status['status'] === 'Critical';
                })); ?></div>
                <div class="stat-label">Critical Cases</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($patients_list, function($p) use ($vitals_by_patient) {
                    $status = get_bed_status($vitals_by_patient[$p['pid']] ?? []);
                    return $status['status'] === 'Needs Attention';
                })); ?></div>
                <div class="stat-label">Needs Attention</div>
            </div>
        </div>
        
        <div class="ward-section">
            <div class="ward-title">Ward Overview - Patient Beds</div>
            
            <div class="action-bar">
                <a href="vitals_entry.php" class="btn">Log New Vitals</a>
                <a href="../registration/queue_management.php" class="btn">Manage Queue</a>
                <a href="medication_tracker.php" class="btn">Administer Medication</a>
                <a href="nursing_notes.php" class="btn">Add Nursing Note</a>
                <button class="btn" onclick="openModal('bed-assignment-modal')">Assign Bed</button>
            </div>
            
            <?php if (!empty($patients_list)): ?>
                <div class="beds-grid">
                    <?php foreach ($patients_list as $patient): 
                        $vitals = $vitals_by_patient[$patient['pid']] ?? [];
                        $status_info = get_bed_status($vitals);
                    ?>
                        <div class="bed-card" style="background: <?php echo $status_info['color']; ?>;">
                            <div class="bed-number">Bed #<?php echo isset($patient_beds[$patient['pid']]) ? $patient_beds[$patient['pid']] : 'N/A'; ?></div>
                            <div class="patient-name">Patient: <?php echo htmlspecialchars($patient['pname']); ?></div>
                            
                            <?php if (!empty($vitals)): ?>
                                <div class="vitals-mini">
                                    Temp: <?php echo round($vitals['temperature'], 1); ?> C<br>
                                    HR: <?php echo $vitals['heart_rate']; ?> bpm<br>
                                    SpO2: <?php echo $vitals['spo2']; ?>%<br>
                                    BP: <?php echo $vitals['bp_systolic']; ?>/<?php echo $vitals['bp_diastolic']; ?> mmHg
                                </div>
                            <?php endif; ?>
                            
                            <div class="bed-status">Status: <?php echo $status_info['status']; ?></div>
                            
                            <div class="btn-group">
                                <button class="btn-small" onclick="goToVitals(<?php echo $patient['pid']; ?>)">Vitals</button>
                                <button class="btn-small" onclick="goToMeds(<?php echo $patient['pid']; ?>)">Meds</button>
                                <button class="btn-small" onclick="goToNotes(<?php echo $patient['pid']; ?>)">Notes</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 2rem; color: #999;">
                    No active patients at the moment.
                </div>
            <?php endif; ?>
        </div>
        
        <div class="ward-section">
            <h3 style="margin-bottom: 1.5rem; color: #333;">Legend</h3>
            <div class="legend">
                <div class="legend-item">
                    <div class="legend-color" style="background: #4caf50;"></div>
                    <span>Stable - All vitals normal</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color" style="background: #ff9800;"></div>
                    <span>Attention - Slight deviation</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color" style="background: #f44336;"></div>
                    <span>Critical - Needs intervention</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color" style="background: #9e9e9e;"></div>
                    <span>No Data - Vitals not logged</span>
                </div>
            </div>
        </div>
        
        <!-- Emergency Modal -->
        <div id="emergency-modal" class="modal">
            <div class="modal-content">
                <div class="modal-header">Emergency Alert</div>
                <form method="POST">
                    <div class="form-group">
                        <label for="emergency-patient">Select Patient</label>
                        <select id="emergency-patient" name="emergency_patient_id" required>
                            <option value="">-- Choose Patient --</option>
                            <?php foreach ($patients_list as $p): ?>
                                <option value="<?php echo $p['pid']; ?>"><?php echo htmlspecialchars($p['pname']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="emergency-message">Emergency Message</label>
                        <textarea id="emergency-message" name="emergency_message" rows="4" placeholder="Describe the emergency situation..." style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-family: Arial, sans-serif;" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="emergency-priority">Priority Level</label>
                        <select id="emergency-priority" name="emergency_priority" required>
                            <option value="High">High</option>
                            <option value="Critical">Critical - Immediate Response</option>
                        </select>
                    </div>
                    <div class="modal-buttons">
                        <button type="button" class="btn btn-close" onclick="closeModal('emergency-modal')">Cancel</button>
                        <input type="hidden" name="emergency_alert" value="1">
                        <button type="button" class="btn" onclick="submitEmergency()">Submit Alert</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Bed Assignment Modal -->
        <div id="bed-assignment-modal" class="modal">
            <div class="modal-content">
                <div class="modal-header">Assign Patient to Bed</div>
                <form method="POST">
                    <div class="form-group">
                        <label for="patient-select">Select Patient</label>
                        <select id="patient-select" name="patient_id" required>
                            <option value="">-- Choose Patient --</option>
                            <?php foreach ($patients_list as $p): ?>
                                <option value="<?php echo $p['pid']; ?>"><?php echo htmlspecialchars($p['pname']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="bed-number">Bed Number</label>
                        <input type="number" id="bed-number" name="bed_number" min="1" max="50" placeholder="Enter bed number (1-50)" required>
                    </div>
                    <div class="modal-buttons">
                        <button type="button" class="btn btn-close" onclick="closeModal('bed-assignment-modal')">Cancel</button>
                        <input type="hidden" name="assign_bed" value="1">
                        <button type="submit" class="btn">Assign Bed</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function goToVitals(pid) {
            window.location.href = 'vitals_entry.php?pid=' + pid;
        }
        
        function goToMeds(pid) {
            window.location.href = 'medication_tracker.php?pid=' + pid;
        }
        
        function goToNotes(pid) {
            window.location.href = 'nursing_notes.php?pid=' + pid;
        }
        
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('show');
            }
        }
        
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('show');
            }
        }
        
        function triggerEmergency() {
            openModal('emergency-modal');
        }
        
        function submitEmergency() {
            const patientId = document.getElementById('emergency-patient').value;
            const message = document.getElementById('emergency-message').value;
            
            if (!patientId) {
                alert('Please select a patient');
                return;
            }
            
            if (!message.trim()) {
                alert('Please enter an emergency message');
                return;
            }
            
            // Submit the form
            document.querySelector('#emergency-modal form').submit();
        }
        
        // Close modals when clicking outside them
        window.onclick = function(event) {
            const emergencyModal = document.getElementById('emergency-modal');
            const bedModal = document.getElementById('bed-assignment-modal');
            
            if (event.target === emergencyModal) {
                closeModal('emergency-modal');
            }
            if (event.target === bedModal) {
                closeModal('bed-assignment-modal');
            }
        }
    </script>
</body>
</html>


