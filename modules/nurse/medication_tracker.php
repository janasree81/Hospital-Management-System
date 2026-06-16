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

// Create medication logs table if not exists
$database->query("CREATE TABLE IF NOT EXISTS medication_logs (
    mid INT PRIMARY KEY AUTO_INCREMENT,
    prescription_id INT NOT NULL,
    pid INT NOT NULL,
    nurse_id INT NOT NULL,
    administered_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(50) DEFAULT 'Administered'
)");

// Get patient ID from URL or POST
$patient_id = isset($_GET['pid']) ? intval($_GET['pid']) : (isset($_POST['patient_id']) ? intval($_POST['patient_id']) : 0);

// Mark medication as administered
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['administer_med'])) {
    $prescription_id = intval($_POST['prescription_id']);
    $patient_id = intval($_POST['patient_id']);
    
    $stmt = $database->prepare("INSERT INTO medication_logs (prescription_id, pid, nurse_id, status) VALUES (?, ?, ?, 'Administered')");
    
    if ($stmt) {
        $stmt->bind_param("iii", $prescription_id, $patient_id, $nurse_id);
        
        if ($stmt->execute()) {
            $message = '<div style="background: #d4edda; padding: 1rem; border-radius: 4px; color: #155724; margin-bottom: 1rem;">Medication marked as administered!</div>';
        } else {
            $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Error: ' . $stmt->error . '</div>';
        }
        $stmt->close();
    } else {
        $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Database error: ' . $database->error . '</div>';
    }
}

// Get all patients
$patients_result = $database->query("SELECT pid, pname FROM patient ORDER BY pname");
$patients_list = ($patients_result && $patients_result->num_rows > 0) ? $patients_result->fetch_all(MYSQLI_ASSOC) : [];

// Get selected patient info
$selected_patient = null;
$prescriptions = [];
if ($patient_id > 0) {
    $patient_result = $database->query("SELECT pid, pname FROM patient WHERE pid = $patient_id");
    $selected_patient = ($patient_result && $patient_result->num_rows > 0) ? $patient_result->fetch_assoc() : null;
    
    // Get prescriptions for this patient
    if ($selected_patient) {
        $presc_result = $database->query(
            "SELECT p.prescription_id, p.prescription_date, p.status, "
            . "i.dose_value AS dosage_quantity, i.dose_unit AS dosage_unit, "
            . "i.frequency, i.route_of_admin AS route, i.duration_days, i.special_instructions, "
            . "COALESCE(df.drug_name, df.generic_name, 'Medication') AS medicine_name "
            . "FROM prescriptions p "
            . "JOIN prescription_items i ON p.prescription_id = i.prescription_id "
            . "LEFT JOIN drugs_formulary df ON i.drug_id = df.drug_id "
            . "WHERE p.patient_id = $patient_id "
            . "ORDER BY p.prescription_date DESC, i.prescription_item_id ASC"
        );
        $prescriptions = ($presc_result && $presc_result->num_rows > 0) ? $presc_result->fetch_all(MYSQLI_ASSOC) : [];
    }
}

// Get medication administration history
$history = [];
if ($patient_id > 0) {
    $history_result = $database->query(
        "SELECT ml.*, "
        . "GROUP_CONCAT(COALESCE(df.drug_name, df.generic_name, 'Medication') SEPARATOR ', ') AS medicine_name "
        . "FROM medication_logs ml "
        . "JOIN prescription_items i ON ml.prescription_id = i.prescription_id "
        . "LEFT JOIN drugs_formulary df ON i.drug_id = df.drug_id "
        . "WHERE ml.pid = $patient_id "
        . "GROUP BY ml.mid "
        . "ORDER BY ml.administered_time DESC LIMIT 20"
    );
    $history = ($history_result && $history_result->num_rows > 0) ? $history_result->fetch_all(MYSQLI_ASSOC) : [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medication Tracker - HMS Nurse</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        
        .container { max-width: 1000px; margin: 0 auto; }
        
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
        
        select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
            font-size: 1rem;
            font-family: inherit;
        }
        
        select:focus {
            outline: none;
            border-color: #2196F3;
            box-shadow: 0 0 0 3px rgba(33, 150, 243, 0.1);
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
        
        .btn-smaller {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }
        
        .btn-secondary {
            background: #757575;
        }
        
        .btn-secondary:hover {
            background: #616161;
        }
        
        .medication-card {
            background: #f5f5f5;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid #2196F3;
        }
        
        .med-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .med-details {
            color: #666;
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .med-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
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
            border-bottom: 2px solid #2196F3;
            color: #333;
            font-weight: 600;
        }
        
        td {
            padding: 0.75rem;
            border-bottom: 1px solid #e0e0e0;
        }
        
        tr:hover {
            background: #f9f9f9;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="container">
        <div class="navbar">
            <h2>Medication Tracker (MAR)</h2>
            <div>
                <a href="dashboard.php">Dashboard</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
        
        <?php echo $message; ?>
        
        <div class="card">
            <div class="form-group">
                <label>Select Patient *</label>
                <select onchange="window.location.href='medication_tracker.php?pid=' + this.value" required>
                    <option value="">-- Choose Patient --</option>
                    <?php foreach ($patients_list as $patient): ?>
                        <option value="<?php echo $patient['pid']; ?>" <?php echo ($patient_id == $patient['pid']) ? 'selected' : ''; ?>>
                            #<?php echo $patient['pid']; ?> - <?php echo htmlspecialchars($patient['pname']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <?php if ($selected_patient): ?>
            <div class="card">
                <div style="background: #e3f2fd; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; border-left: 4px solid #2196F3;">
                    <strong>Patient:</strong> <?php echo htmlspecialchars($selected_patient['pname']); ?> (ID: #<?php echo $selected_patient['pid']; ?>)
                </div>
                
                <h3 style="margin-bottom: 1.5rem; color: #333;">Current Prescriptions</h3>
                
                <?php if (!empty($prescriptions)): ?>
                    <?php foreach ($prescriptions as $med): ?>
                        <div class="medication-card">
                            <div class="med-name"><?php echo htmlspecialchars($med['medicine_name']); ?></div>
                            <div class="med-details">
                                <div><strong>Dosage:</strong> <?php echo htmlspecialchars($med['dosage_quantity']); ?> <?php echo htmlspecialchars($med['dosage_unit']); ?></div>
                                <div><strong>Route:</strong> <?php echo htmlspecialchars($med['route'] ?? 'Oral'); ?></div>
                                <div><strong>Frequency:</strong> <?php echo htmlspecialchars($med['frequency']); ?></div>
                                <div><strong>Prescribed on:</strong> <?php echo date('M d, Y', strtotime($med['prescription_date'])); ?></div>
                            </div>
                            <div class="med-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="patient_id" value="<?php echo $patient_id; ?>">
                                    <input type="hidden" name="prescription_id" value="<?php echo $med['prescription_id']; ?>">
                                    <button type="submit" name="administer_med" class="btn btn-smaller" onclick="return confirm('Mark medication as administered?');">
                                        Administer Now
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="background: #fff3cd; padding: 1.5rem; border-radius: 4px; text-align: center; border-left: 4px solid #ff9800;">
                        No active medications for this patient
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($history)): ?>
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem; color: #333;">Administration History</h3>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Medication</th>
                                <th>Administration Time</th>
                                <th>Administered By</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $log): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($log['medicine_name']); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($log['administered_time'])); ?></td>
                                    <td>Nurse ID: <?php echo $log['nurse_id']; ?></td>
                                    <td><span style="background: #4caf50; color: white; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.85rem;"><?php echo $log['status']; ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <p style="color: #999; font-size: 1.1rem;">Please select a patient to view and administer medications</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>


