<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'd') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$doctor_id = $_SESSION['docid'];
$doctor_name = $_SESSION['name'];
$message = '';

// Create prescriptions table if not exists
$database->query("CREATE TABLE IF NOT EXISTS prescriptions (
    prescription_id INT PRIMARY KEY AUTO_INCREMENT,
    pid INT NOT NULL,
    docid INT NOT NULL,
    appointment_id INT,
    medicine_name VARCHAR(200),
    dosage VARCHAR(100),
    route VARCHAR(50) DEFAULT 'Oral',
    frequency VARCHAR(100),
    duration VARCHAR(100),
    special_instructions TEXT,
    prescription_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) DEFAULT 'Active'
)");

// Add new prescription
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_prescription'])) {
    $patient_id = intval($_POST['patient_id']);
    $medicines = $_POST['medicine_name'] ?? [];
    $dosages = $_POST['dosage'] ?? [];
    $routes = $_POST['route'] ?? [];
    $frequencies = $_POST['frequency'] ?? [];
    $durations = $_POST['duration'] ?? [];
    $special_instructions = trim($_POST['special_instructions'] ?? '');
    
    if ($patient_id > 0 && !empty($medicines[0])) {
        $error_count = 0;
        $success_count = 0;
        
        foreach ($medicines as $index => $medicine_name) {
            if (!empty($medicine_name)) {
                $medicine_name = trim($medicine_name);
                $dosage = trim($dosages[$index] ?? '');
                $route = trim($routes[$index] ?? 'Oral');
                $frequency = trim($frequencies[$index] ?? '');
                $duration = trim($durations[$index] ?? '');
                
                $stmt = $database->prepare("INSERT INTO prescriptions (pid, docid, medicine_name, dosage, route, frequency, duration, special_instructions) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                if ($stmt) {
                    $stmt->bind_param("iisssss", $patient_id, $doctor_id, $medicine_name, $dosage, $route, $frequency, $duration, $special_instructions);
                    
                    if ($stmt->execute()) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                    $stmt->close();
                } else {
                    $error_count++;
                }
            }
        }
        
        if ($success_count > 0) {
            $message = '<div style="background: #d4edda; padding: 1rem; border-radius: 4px; color: #155724; margin-bottom: 1rem;">??? ' . $success_count . ' prescription(s) added successfully!</div>';
        }
        if ($error_count > 0) {
            $message .= '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">?????? ' . $error_count . ' prescription(s) failed to save</div>';
        }
    } else {
        $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">??? Please select a patient and add at least one medicine</div>';
    }
}

// Get all patients
$patients_result = $database->query("SELECT pid, pname FROM patient ORDER BY pname");
$patients_list = ($patients_result && $patients_result->num_rows > 0) ? $patients_result->fetch_all(MYSQLI_ASSOC) : [];

// Get prescriptions history
$prescriptions = [];
$prescriptions_result = $database->query("SELECT p.*, pt.pname FROM prescriptions p JOIN patient pt ON p.pid = pt.pid WHERE p.docid = $doctor_id ORDER BY p.prescription_date DESC LIMIT 50");
$prescriptions = ($prescriptions_result && $prescriptions_result->num_rows > 0) ? $prescriptions_result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescription Management - HMS Doctor</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        
        .container { max-width: 1200px; margin: 0 auto; }
        
        .navbar {
            background: #5e35b1;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .navbar h2 { font-size: 1.6rem; }
        
        .navbar a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: background 0.3s;
        }
        
        .navbar a:hover {
            background: rgba(255,255,255,0.1);
        }
        
        .card {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        input[type="text"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
            font-size: 1rem;
            font-family: inherit;
        }
        
        input:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: #5e35b1;
        }
        
        .btn-small {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }
        
        .btn-danger {
            background: #f44336;
        }
        
        .btn-danger:hover {
            background: #d32f2f;
        }
        
        .medicine-row {
            background: #f5f5f5;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid #667eea;
            position: relative;
        }
        
        .medicine-row.last {
            border-left-color: #4caf50;
        }
        
        .row-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .row-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .remove-btn {
            background: #f44336;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .remove-btn:hover {
            background: #d32f2f;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        th {
            background: #e3f2fd;
            padding: 0.75rem;
            text-align: left;
            border-bottom: 2px solid #667eea;
            color: #333;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        td {
            padding: 0.75rem;
            border-bottom: 1px solid #e0e0e0;
            font-size: 0.9rem;
        }
        
        tr:hover {
            background: #f9f9f9;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            background: #4caf50;
            color: white;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .patient-info {
            background: #e3f2fd;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #667eea;
        }
        
        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .form-section:last-child {
            border-bottom: none;
        }
        
        .add-medicine-btn {
            background: #4caf50;
            display: inline-block;
            margin-top: 1rem;
        }
        
        .add-medicine-btn:hover {
            background: #388e3c;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="navbar">
            <h2>???? Prescription Management</h2>
            <div>
                <a href="dashboard.php">??? Dashboard</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
        
        <?php echo $message; ?>
        
        <div class="card">
            <h3 style="margin-bottom: 1.5rem; color: #333;">?????? Write New Prescription</h3>
            
            <form method="POST" id="prescriptionForm">
                <!-- Patient Selection -->
                <div class="form-section">
                    <div class="form-group">
                        <label>Select Patient *</label>
                        <select name="patient_id" id="patientSelect" required onchange="updatePatientInfo()">
                            <option value="">-- Choose Patient --</option>
                            <?php foreach ($patients_list as $patient): ?>
                                <option value="<?php echo $patient['pid']; ?>">
                                    #<?php echo $patient['pid']; ?> - <?php echo htmlspecialchars($patient['pname']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div id="patientInfo"></div>
                </div>
                
                <!-- Medicines Section -->
                <div class="form-section">
                    <h4 style="margin-bottom: 1.5rem; color: #333;">???? Medicines</h4>
                    
                    <div id="medicinesContainer">
                        <div class="medicine-row" id="medicine0">
                            <div class="row-grid">
                                <div class="form-group">
                                    <label>Medicine Name *</label>
                                    <input type="text" name="medicine_name[]" placeholder="e.g., Paracetamol, Amoxicillin" required>
                                </div>
                                <div class="form-group">
                                    <label>Dosage *</label>
                                    <input type="text" name="dosage[]" placeholder="e.g., 500 mg" required>
                                </div>
                                <div class="form-group">
                                    <label>Route *</label>
                                    <select name="route[]" required>
                                        <option value="Oral">Oral</option>
                                        <option value="IV">IV</option>
                                        <option value="IM">IM</option>
                                        <option value="Subcutaneous">Subcutaneous</option>
                                        <option value="Topical">Topical</option>
                                        <option value="Inhalation">Inhalation</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row-grid">
                                <div class="form-group">
                                    <label>Frequency *</label>
                                    <input type="text" name="frequency[]" placeholder="e.g., Twice daily" required>
                                </div>
                                <div class="form-group">
                                    <label>Duration *</label>
                                    <input type="text" name="duration[]" placeholder="e.g., 7 days" required>
                                </div>
                            </div>
                            
                            <div class="row-actions">
                                <button type="button" class="remove-btn" onclick="removeMedicineRow(0)" style="display: none;">??? Remove Medicine</button>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" class="btn add-medicine-btn" onclick="addMedicineRow()">??? Add Another Medicine</button>
                </div>
                
                <!-- Special Instructions -->
                <div class="form-section">
                    <div class="form-group">
                        <label>Special Instructions (Optional)</label>
                        <textarea name="special_instructions" rows="3" placeholder="e.g., Take after food, Avoid dairy products, Complete full course"></textarea>
                    </div>
                </div>
                
                <!-- Submit -->
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" name="add_prescription" class="btn">???? Save Prescription</button>
                    <button type="button" onclick="document.getElementById('prescriptionForm').reset();" class="btn" style="background: #757575;">Clear Form</button>
                </div>
            </form>
        </div>
        
        <!-- Prescription History -->
        <?php if (!empty($prescriptions)): ?>
            <div class="card">
                <h3 style="margin-bottom: 1.5rem; color: #333;">???? Recent Prescriptions</h3>
                
                <table>
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Medicine</th>
                            <th>Dosage</th>
                            <th>Frequency</th>
                            <th>Duration</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($prescriptions as $presc): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($presc['pname']); ?></strong></td>
                                <td><?php echo htmlspecialchars($presc['medicine_name']); ?></td>
                                <td><?php echo htmlspecialchars($presc['dosage']); ?></td>
                                <td><?php echo htmlspecialchars($presc['frequency']); ?></td>
                                <td><?php echo htmlspecialchars($presc['duration']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($presc['prescription_date'])); ?></td>
                                <td><span class="status-badge"><?php echo $presc['status']; ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        let medicineCount = 0;
        
        function addMedicineRow() {
            medicineCount++;
            const container = document.getElementById('medicinesContainer');
            const newRow = document.createElement('div');
            newRow.className = 'medicine-row';
            newRow.id = 'medicine' + medicineCount;
            
            newRow.innerHTML = `
                <div class="row-grid">
                    <div class="form-group">
                        <label>Medicine Name *</label>
                        <input type="text" name="medicine_name[]" placeholder="e.g., Paracetamol, Amoxicillin" required>
                    </div>
                    <div class="form-group">
                        <label>Dosage *</label>
                        <input type="text" name="dosage[]" placeholder="e.g., 500 mg" required>
                    </div>
                    <div class="form-group">
                        <label>Route *</label>
                        <select name="route[]" required>
                            <option value="Oral">Oral</option>
                            <option value="IV">IV</option>
                            <option value="IM">IM</option>
                            <option value="Subcutaneous">Subcutaneous</option>
                            <option value="Topical">Topical</option>
                            <option value="Inhalation">Inhalation</option>
                        </select>
                    </div>
                </div>
                
                <div class="row-grid">
                    <div class="form-group">
                        <label>Frequency *</label>
                        <input type="text" name="frequency[]" placeholder="e.g., Twice daily" required>
                    </div>
                    <div class="form-group">
                        <label>Duration *</label>
                        <input type="text" name="duration[]" placeholder="e.g., 7 days" required>
                    </div>
                </div>
                
                <div class="row-actions">
                    <button type="button" class="remove-btn" onclick="removeMedicineRow(${medicineCount})">??? Remove Medicine</button>
                </div>
            `;
            
            container.appendChild(newRow);
        }
        
        function removeMedicineRow(index) {
            const row = document.getElementById('medicine' + index);
            if (document.querySelectorAll('.medicine-row').length > 1) {
                row.remove();
            } else {
                alert('You must have at least one medicine!');
            }
        }
        
        function updatePatientInfo() {
            const patientId = document.getElementById('patientSelect').value;
            if (patientId) {
                document.getElementById('patientInfo').innerHTML = '<div class="patient-info">???? <strong>Patient Selected:</strong> Patient ID #' + patientId + '</div>';
            } else {
                document.getElementById('patientInfo').innerHTML = '';
            }
        }
    </script>
</body>
</html>


