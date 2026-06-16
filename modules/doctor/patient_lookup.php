<?php
session_start();
include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$patient_details = null;
$error_message = '';

// Handle patient search
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_pid'])) {
    $pid = intval($_POST['patient_id'] ?? 0);
    
    if ($pid <= 0) {
        $error_message = "??? Please enter a valid Patient ID";
    } else {
        $stmt = $database->prepare("SELECT pid, pname, pemail, ptel, pnic, pdob, paddress, pstatus FROM patient WHERE pid = ?");
        $stmt->bind_param("i", $pid);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $patient_details = $result->fetch_assoc();
        } else {
            $error_message = "??? No patient found with ID: " . $pid;
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Lookup - HMS Doctor</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        .container { max-width: 500px; margin: 0 auto; }
        h1 { color: white; margin-bottom: 2rem; text-align: center; }
        
        .card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .search-form {
            display: grid;
            gap: 1rem;
        }
        
        .form-group {
            display: grid;
            gap: 0.5rem;
        }
        
        label {
            font-weight: 600;
            color: #333;
        }
        
        input {
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            font-size: 1rem;
            transition: transform 0.2s;
        }
        
        button:hover { transform: translateY(-2px); }
        
        .alert {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .alert-error {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            color: #c53030;
        }
        
        .alert-success {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
            color: #166534;
        }
        
        .patient-info {
            background: #f9f9f9;
            border-radius: 6px;
            padding: 1.5rem;
            margin-top: 1rem;
        }
        
        .info-row {
            display: grid;
            grid-template-columns: 120px 1fr;
            gap: 1rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 600;
            color: #667eea;
        }
        
        .info-value {
            color: #333;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .actions button {
            padding: 0.75rem;
            font-size: 0.9rem;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .info-box {
            background: #f0f7ff;
            border-left: 4px solid #667eea;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 4px;
            color: #333;
        }
        
        .hint {
            font-size: 0.9rem;
            color: #666;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>????????????? Patient Lookup - Doctor</h1>
        
        <div class="card">
            <div class="info-box">
                <strong>???? How to use:</strong> Enter a patient ID to view their complete details for diagnosis and treatment.
                <div class="hint">Patient IDs are automatically assigned during registration.</div>
            </div>
            
            <form method="POST" class="search-form">
                <div class="form-group">
                    <label for="patient_id">Patient ID:</label>
                    <input 
                        type="number" 
                        id="patient_id" 
                        name="patient_id" 
                        placeholder="Enter Patient ID (e.g., 1, 2, 3...)" 
                        min="1"
                        required
                        autofocus
                    >
                </div>
                <button type="submit" name="search_pid">???? Search Patient</button>
            </form>
        </div>
        
        <?php if ($error_message): ?>
            <div class="card">
                <div class="alert alert-error"><?php echo $error_message; ?></div>
            </div>
        <?php endif; ?>
        
        <?php if ($patient_details): ?>
            <div class="card">
                <div class="alert alert-success">
                    ??? Patient found! Here are the details:
                </div>
                
                <div class="patient-info">
                    <div class="info-row">
                        <div class="info-label">Patient ID:</div>
                        <div class="info-value"><strong><?php echo $patient_details['pid']; ?></strong></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Name:</div>
                        <div class="info-value"><?php echo htmlspecialchars($patient_details['pname']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Email:</div>
                        <div class="info-value"><?php echo htmlspecialchars($patient_details['pemail']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Phone:</div>
                        <div class="info-value"><?php echo htmlspecialchars($patient_details['ptel']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">NIC/ID:</div>
                        <div class="info-value">
                            <?php echo !empty($patient_details['pnic']) ? htmlspecialchars($patient_details['pnic']) : '?????? Not assigned yet'; ?>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Date of Birth:</div>
                        <div class="info-value"><?php echo htmlspecialchars($patient_details['pdob']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Address:</div>
                        <div class="info-value"><?php echo htmlspecialchars($patient_details['paddress']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Status:</div>
                        <div class="info-value">
                            <?php if ($patient_details['pstatus'] == 1): ?>
                                <span class="status-badge status-active">??? Active</span>
                            <?php else: ?>
                                <span class="status-badge status-inactive">??? Inactive</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="actions">
                    <button type="button" onclick="window.print()">??????? Print</button>
                    <button type="button" class="btn-secondary" onclick="location.reload()">???? Search Another</button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>


