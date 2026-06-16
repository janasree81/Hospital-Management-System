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
$message = '';

// Create vitals table if not exists
$database->query("CREATE TABLE IF NOT EXISTS patient_vitals (
    vid INT PRIMARY KEY AUTO_INCREMENT,
    pid INT NOT NULL,
    nurse_id INT NOT NULL,
    temperature DECIMAL(5,2),
    heart_rate INT,
    bp_systolic INT,
    bp_diastolic INT,
    spo2 INT,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Get patient ID from URL or use current param
$patient_id = isset($_GET['pid']) ? intval($_GET['pid']) : (isset($_POST['patient_id']) ? intval($_POST['patient_id']) : 0);

// Add vitals
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['log_vitals'])) {
    $patient_id = intval($_POST['patient_id']);
    $temperature = floatval($_POST['temperature']);
    $heart_rate = intval($_POST['heart_rate']);
    $bp_systolic = intval($_POST['bp_systolic']);
    $bp_diastolic = intval($_POST['bp_diastolic']);
    $spo2 = intval($_POST['spo2']);
    $notes = trim($_POST['notes'] ?? '');
    
    if ($patient_id > 0 && $temperature > 0 && $heart_rate > 0) {
        $stmt = $database->prepare("INSERT INTO patient_vitals (pid, nurse_id, temperature, heart_rate, bp_systolic, bp_diastolic, spo2, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param("iidiiiis", $patient_id, $nurse_id, $temperature, $heart_rate, $bp_systolic, $bp_diastolic, $spo2, $notes);
            
            if ($stmt->execute()) {
                $message = '<div style="background: #d4edda; padding: 1rem; border-radius: 4px; color: #155724; margin-bottom: 1rem;">Vitals logged successfully!</div>';
                $patient_id = 0; // Reset form
            } else {
                $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Error: ' . $stmt->error . '</div>';
            }
            $stmt->close();
        } else {
            $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Database error: ' . $database->error . '</div>';
        }
    } else {
        $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Please fill in all required fields</div>';
    }
}

// Get all patients
$patients_result = $database->query("SELECT pid, pname FROM patient ORDER BY pname");
$patients_list = ($patients_result && $patients_result->num_rows > 0) ? $patients_result->fetch_all(MYSQLI_ASSOC) : [];

// Get selected patient info
$selected_patient = null;
if ($patient_id > 0) {
    $patient_result = $database->query("SELECT pid, pname FROM patient WHERE pid = $patient_id");
    $selected_patient = ($patient_result && $patient_result->num_rows > 0) ? $patient_result->fetch_assoc() : null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vitals Entry - HMS Nurse</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        
        .container { max-width: 800px; margin: 0 auto; }
        
        .navbar {
            background: #1565C0;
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
        input[type="email"],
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
            border-color: #2196F3;
            box-shadow: 0 0 0 3px rgba(33, 150, 243, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            background: #2196F3;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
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
        
        .vitals-chart {
            background: #f9f9f9;
            padding: 1.5rem;
            border-radius: 4px;
            margin-top: 1rem;
            border-left: 4px solid #2196F3;
        }
        
        .vitals-item {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .vitals-item:last-child {
            border-bottom: none;
        }
        
        .vitals-label {
            font-weight: 600;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="navbar">
            <h2>Vitals Entry</h2>
            <div>
                <a href="dashboard.php">Dashboard</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
        
        <?php echo $message; ?>
        
        <div class="card">
            <h3 style="margin-bottom: 1.5rem; color: #333;">Log Patient Vitals</h3>
            
            <form method="POST">
                <div class="form-group">
                    <label>Select Patient *</label>
                    <select name="patient_id" onchange="this.form.submit()" required>
                        <option value="">-- Choose Patient --</option>
                        <?php foreach ($patients_list as $patient): ?>
                            <option value="<?php echo $patient['pid']; ?>" <?php echo ($patient_id == $patient['pid']) ? 'selected' : ''; ?>>
                                #<?php echo $patient['pid']; ?> - <?php echo htmlspecialchars($patient['pname']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <?php if ($selected_patient): ?>
                    <div style="background: #e3f2fd; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; border-left: 4px solid #2196F3;">
                        <strong>Patient:</strong> <?php echo htmlspecialchars($selected_patient['pname']); ?> (ID: #<?php echo $selected_patient['pid']; ?>)
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Temperature (C) *</label>
                            <input type="number" name="temperature" placeholder="e.g., 37.5" step="0.1" min="35" max="42" required>
                        </div>
                        <div class="form-group">
                            <label>Heart Rate (bpm) *</label>
                            <input type="number" name="heart_rate" placeholder="e.g., 72" min="30" max="200" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>BP Systolic (mmHg) *</label>
                            <input type="number" name="bp_systolic" placeholder="e.g., 120" min="60" max="220" required>
                        </div>
                        <div class="form-group">
                            <label>BP Diastolic (mmHg) *</label>
                            <input type="number" name="bp_diastolic" placeholder="e.g., 80" min="40" max="130" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>SpO2 (%) *</label>
                        <input type="number" name="spo2" placeholder="e.g., 98" min="75" max="100" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Notes (Optional)</label>
                        <textarea name="notes" rows="3" placeholder="e.g., Patient seems restless, complained of dizziness"></textarea>
                    </div>
                    
                    <div style="display: flex; gap: 1rem;">
                        <button type="submit" name="log_vitals" class="btn">Log Vitals</button>
                        <button type="button" onclick="window.location.href='dashboard.php'" class="btn btn-secondary">Cancel</button>
                    </div>
                    
                    <div class="vitals-chart">
                        <h4 style="margin-bottom: 1rem; color: #333;">Normal Ranges Reference</h4>
                        <div class="vitals-item">
                            <div class="vitals-label">Temperature</div>
                            <div>36.5 - 37.5 C</div>
                        </div>
                        <div class="vitals-item">
                            <div class="vitals-label">Heart Rate</div>
                            <div>60 - 100 bpm</div>
                        </div>
                        <div class="vitals-item">
                            <div class="vitals-label">Blood Pressure</div>
                            <div>90-120 / 60-80 mmHg</div>
                        </div>
                        <div class="vitals-item">
                            <div class="vitals-label">SpO2</div>
                            <div>95 - 100%</div>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="background: #fff3cd; padding: 1.5rem; border-radius: 4px; text-align: center; border-left: 4px solid #ff9800;">
                        Please select a patient to log vitals
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</body>
</html>


