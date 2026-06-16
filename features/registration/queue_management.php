<?php
// Staff Queue Management Interface
session_start();

if (!isset($_SESSION['email']) || !in_array($_SESSION['usertype'], ['a', 'd'])) {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$usertype = $_SESSION['usertype'];
$staff_id = $usertype === 'a' ? $_SESSION['aemail'] : $_SESSION['docid'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Management</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        .queue-management {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            max-width: 1400px;
            margin: 20px auto;
            padding: 0 20px;
        }
        .control-panel {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
        }
        .display-panel {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .control-section {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        .control-section:last-child {
            border-bottom: none;
        }
        .control-section h3 {
            color: #1976d2;
            margin-bottom: 15px;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .btn-control {
            width: 100%;
            padding: 12px;
            margin-bottom: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-control.primary {
            background: #1976d2;
            color: white;
        }
        .btn-control.primary:hover {
            background: #1565c0;
        }
        .btn-control.secondary {
            background: #f5f5f5;
            color: #333;
            border: 1px solid #ddd;
        }
        .btn-control.secondary:hover {
            background: #eeeeee;
        }
        .btn-control.danger {
            background: #f44336;
            color: white;
        }
        .btn-control.danger:hover {
            background: #da190b;
        }
        .department-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .dept-btn {
            padding: 10px;
            border: 2px solid #ddd;
            background: white;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .dept-btn.active {
            background: #1976d2;
            color: white;
            border-color: #1976d2;
        }
        .queue-list {
            max-height: 500px;
            overflow-y: auto;
        }
        .queue-item-staff {
            background: #f5f5f5;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 4px;
            border-left: 4px solid #1976d2;
            cursor: pointer;
            transition: all 0.3s;
        }
        .queue-item-staff:hover {
            background: #eeeeee;
        }
        .queue-item-staff.selected {
            background: #e3f2fd;
            border-left-color: #1976d2;
        }
        .queue-item-staff.calling {
            background: linear-gradient(135deg, #c8e6c9 0%, #a5d6a7 100%);
            border-left-color: #4caf50;
        }
        .queue-number-staff {
            font-size: 20px;
            font-weight: bold;
            color: #1976d2;
            margin-bottom: 5px;
        }
        .queue-info {
            font-size: 13px;
            color: #666;
            line-height: 1.5;
        }
        .counter-display {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 4px;
            text-align: center;
            margin-bottom: 15px;
        }
        .counter-number {
            font-size: 28px;
            font-weight: bold;
            color: #1976d2;
        }
        .statistics-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 4px;
            text-align: center;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #1976d2;
            margin: 10px 0;
        }
        .stat-label {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
        }
        .large-display {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
        }
        .current-token {
            font-size: 16px;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        .token-display {
            font-size: 48px;
            font-weight: bold;
            font-family: 'Courier New', monospace;
            margin: 15px 0;
        }
        .prompt-dialog {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .dialog-content {
            background: white;
            padding: 25px;
            border-radius: 8px;
            min-width: 300px;
        }
        .dialog-content label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #333;
        }
        .dialog-content input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        .dialog-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        .dialog-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
        }
        .dialog-btn.cancel {
            background: #f5f5f5;
            color: #333;
        }
        .dialog-btn.confirm {
            background: #1976d2;
            color: white;
        }
    </style>
</head>
<body>
    <div class="queue-management">
        <!-- Control Panel -->
        <div class="control-panel">
            <h2 style="margin-bottom: 20px; color: #333;">Queue Control</h2>

            <div class="counter-display">
                <div class="counter-number" id="counterNumber">Counter 1</div>
            </div>

            <!-- Department Selection -->
            <div class="control-section">
                <h3>Department</h3>
                <div class="department-buttons">
                    <button class="dept-btn active" data-dept="General">General</button>
                    <button class="dept-btn" data-dept="Cardiology">Cardiology</button>
                    <button class="dept-btn" data-dept="Orthopedics">Orthopedics</button>
                    <button class="dept-btn" data-dept="Pediatrics">Pediatrics</button>
                    <button class="dept-btn" data-dept="Dermatology">Dermatology</button>
                </div>
            </div>

            <!-- Queue Actions -->
            <div class="control-section">
                <h3>Queue Actions</h3>
                <button class="btn-control primary" onclick="callNextPatient()">???? Call Next Patient</button>
                <button class="btn-control secondary" onclick="skipPatient()">??? Skip / Defer</button>
                <button class="btn-control secondary" onclick="completePatient()">??? Mark as Completed</button>
                <button class="btn-control danger" onclick="markNoShow()">??? Mark as No-Show</button>
            </div>

            <!-- Statistics -->
            <div class="control-section">
                <h3>Queue Status</h3>
                <div class="statistics-grid">
                    <div class="stat-card">
                        <div class="stat-label">Waiting</div>
                        <div class="stat-value" id="statWaiting">0</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">In Progress</div>
                        <div class="stat-value" id="statInProgress">0</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Completed</div>
                        <div class="stat-value" id="statCompleted">0</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Avg Wait</div>
                        <div class="stat-value" id="statAvgWait">--</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Display Panel -->
        <div class="display-panel">
            <div class="large-display">
                <div class="current-token">Now Serving</div>
                <div class="token-display" id="currentToken">--</div>
                <div style="font-size: 14px; margin-top: 10px;">
                    <div id="currentPatientName">No patient</div>
                </div>
            </div>

            <h3 style="color: #1976d2; margin-bottom: 15px;">Queue List</h3>
            <div class="queue-list" id="queueList">
                <div style="text-align: center; padding: 20px; color: #999;">Loading queue...</div>
            </div>
        </div>
    </div>

    <!-- Dialog -->
    <div id="priorityDialog" class="prompt-dialog">
        <div class="dialog-content">
            <label for="priorityInput">Enter Priority (1-10):</label>
            <input type="number" id="priorityInput" min="1" max="10" value="3">
            <div class="dialog-buttons">
                <button class="dialog-btn cancel" onclick="closePriorityDialog()">Cancel</button>
                <button class="dialog-btn confirm" onclick="savePriority()">Apply</button>
            </div>
        </div>
    </div>

    <script>
        const API_URL = './queue_api.php';
        let currentDepartment = 'General';
        let selectedPatientId = null;
        let currentPatient = null;
        let refreshInterval;

        // Department selection
        document.querySelectorAll('.dept-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.dept-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                currentDepartment = this.dataset.dept;
                loadQueue();
            });
        });

        async function loadQueue() {
            try {
                const response = await fetch(API_URL + '?action=get_queue&department=' + currentDepartment);
                const data = await response.json();

                if (data.success) {
                    displayQueue(data.data);
                    updateStatistics();
                }
            } catch (error) {
                console.error('Error loading queue:', error);
            }
        }

        function displayQueue(queue) {
            const queueList = document.getElementById('queueList');
            queueList.innerHTML = '';

            if (queue.length === 0) {
                queueList.innerHTML = '<div style="text-align: center; padding: 20px; color: #999;">No patients in queue</div>';
                return;
            }

            queue.forEach((patient, index) => {
                const item = document.createElement('div');
                item.className = 'queue-item-staff ' + patient.status;
                if (patient.status === 'called') {
                    item.classList.add('calling');
                    currentPatient = patient;
                    updateCurrentDisplay(patient);
                }

                item.innerHTML = `
                    <div class="queue-number-staff">${patient.token_number || 'APT-' + patient.queue_id}</div>
                    <div class="queue-info">
                        <strong>${patient.pname || 'N/A'}</strong><br>
                        Time: ${patient.appointment_time || 'N/A'}<br>
                        Status: <strong>${patient.status.toUpperCase()}</strong><br>
                        Reason: ${patient.appointment_reason || 'N/A'}
                    </div>
                `;

                item.addEventListener('click', () => selectPatient(patient));
                queueList.appendChild(item);
            });
        }

        function updateCurrentDisplay(patient) {
            document.getElementById('currentToken').textContent = patient.token_number || 'APT-' + patient.queue_id;
            document.getElementById('currentPatientName').textContent = (patient.pname || 'N/A') + ' - ' + (patient.appointment_time || 'TBD');
        }

        function selectPatient(patient) {
            selectedPatientId = patient.queue_id;
        }

        async function callNextPatient() {
            try {
                const response = await fetch(API_URL + '?action=call_next', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'department=' + currentDepartment + '&counter_number=1'
                });
                const data = await response.json();

                if (data.success && data.patient) {
                    currentPatient = data.patient;
                    updateCurrentDisplay(data.patient);
                    loadQueue();
                    // Play sound notification
                    playNotification();
                } else {
                    alert('No more patients in queue');
                }
            } catch (error) {
                console.error('Error calling next patient:', error);
            }
        }

        async function completePatient() {
            if (!currentPatient) {
                alert('No patient selected');
                return;
            }

            try {
                const response = await fetch(API_URL + '?action=complete_patient', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'queue_id=' + currentPatient.queue_id
                });
                const data = await response.json();

                if (data.success) {
                    currentPatient = null;
                    document.getElementById('currentToken').textContent = '--';
                    document.getElementById('currentPatientName').textContent = 'Calling...';
                    loadQueue();
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }

        async function markNoShow() {
            if (!currentPatient) {
                alert('No patient selected');
                return;
            }

            if (confirm('Mark this patient as no-show?')) {
                try {
                    const response = await fetch(API_URL + '?action=no_show', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'queue_id=' + currentPatient.queue_id + '&auto_call_next=true'
                    });
                    const data = await response.json();

                    if (data.success) {
                        currentPatient = null;
                        loadQueue();
                        callNextPatient();
                    }
                } catch (error) {
                    console.error('Error:', error);
                }
            }
        }

        function skipPatient() {
            if (!currentPatient) {
                alert('No patient selected');
                return;
            }
            document.getElementById('priorityDialog').style.display = 'flex';
        }

        async function updateStatistics() {
            try {
                const response = await fetch(API_URL + '?action=get_statistics&department=' + currentDepartment);
                const data = await response.json();

                if (data.success && data.data) {
                    const stats = data.data;
                    document.getElementById('statWaiting').textContent = stats.waiting || 0;
                    document.getElementById('statInProgress').textContent = stats.in_progress || 0;
                    document.getElementById('statCompleted').textContent = stats.completed || 0;
                    document.getElementById('statAvgWait').textContent = (stats.avg_service_time || 0).toFixed(0) + 'm';
                }
            } catch (error) {
                console.error('Error loading statistics:', error);
            }
        }

        function playNotification() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gain = audioContext.createGain();
            
            oscillator.connect(gain);
            gain.connect(audioContext.destination);
            
            oscillator.frequency.value = 800;
            oscillator.type = 'sine';
            
            gain.gain.setValueAtTime(0.3, audioContext.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.5);
        }

        function closePriorityDialog() {
            document.getElementById('priorityDialog').style.display = 'none';
        }

        function savePriority() {
            closePriorityDialog();
            // Implement priority update
        }

        // Initial load and auto-refresh
        loadQueue();
        refreshInterval = setInterval(loadQueue, 3000);
    </script>
</body>
</html>

