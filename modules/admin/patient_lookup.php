<?php
session_start();
include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$patient_details = null;
$error_message = '';
$patient_id = 0;

if (isset($_GET['patient_id'])) {
    $patient_id = intval($_GET['patient_id']);
}

// Handle patient search
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_pid'])) {
    $patient_id = intval($_POST['patient_id'] ?? 0);
    
    if ($patient_id <= 0) {
        $error_message = "Please enter a valid Patient ID";
    } else {
        $stmt = $database->prepare("SELECT pid, pname, pemail, ptel, pnic, pdob, paddress, pstatus FROM patient WHERE pid = ?");
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $patient_details = $result->fetch_assoc();
        } else {
            $error_message = "No patient found with ID: " . $patient_id;
        }
    }
}

if ($patient_id > 0 && !$patient_details && $error_message === '') {
    $stmt = $database->prepare("SELECT pid, pname, pemail, ptel, pnic, pdob, paddress, pstatus FROM patient WHERE pid = ?");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $patient_details = $result->fetch_assoc();
    } else {
        $error_message = "No patient found with ID: " . $patient_id;
    }
}

$consultations = [];
$prescriptions = [];
$investigations = [];
$referrals = [];

if ($patient_details) {
    $pid = intval($patient_details['pid']);

    $consult_query = $database->prepare(
        "SELECT consultation_id, consultation_type, chief_complaint, status, created_at
         FROM consultations
         WHERE patient_id = ?
         ORDER BY created_at DESC"
    );
    if ($consult_query) {
        $consult_query->bind_param("i", $pid);
        $consult_query->execute();
        $consultations = $consult_query->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    $rx_query = $database->prepare(
        "SELECT p.prescription_id, p.status, p.prescription_type, p.created_at,
                COUNT(pi.item_id) AS item_count
         FROM prescriptions p
         LEFT JOIN prescription_items pi ON p.prescription_id = pi.prescription_id
         WHERE p.patient_id = ?
         GROUP BY p.prescription_id
         ORDER BY p.created_at DESC"
    );
    if ($rx_query) {
        $rx_query->bind_param("i", $pid);
        $rx_query->execute();
        $prescriptions = $rx_query->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    $inv_query = $database->prepare(
        "SELECT order_id, investigation_type, investigation_name, urgency, status, created_at
         FROM investigation_orders
         WHERE patient_id = ?
         ORDER BY created_at DESC"
    );
    if ($inv_query) {
        $inv_query->bind_param("i", $pid);
        $inv_query->execute();
        $investigations = $inv_query->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    $ref_query = $database->prepare(
        "SELECT referral_id, referral_type, referred_to_department, referred_to_doctor_name, urgency, status, created_at
         FROM referrals
         WHERE patient_id = ?
         ORDER BY created_at DESC"
    );
    if ($ref_query) {
        $ref_query->bind_param("i", $pid);
        $ref_query->execute();
        $referrals = $ref_query->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Lookup - HMS</title>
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
        <h1>Patient Lookup</h1>
        
        <div class="card">
            <div class="info-box">
                <strong>How to use:</strong> Enter a patient ID to view their complete details instantly.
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
                <button type="submit" name="search_pid">Search Patient</button>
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
                    Patient found! Here are the details:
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
                            <?php echo !empty($patient_details['pnic']) ? htmlspecialchars($patient_details['pnic']) : 'Not assigned yet'; ?>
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

            <div class="card">
                <h2 style="margin-bottom: 1rem;">Consultations</h2>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Chief Complaint</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($consultations)): ?>
                            <?php foreach ($consultations as $consultation): ?>
                                <tr>
                                    <td>#<?php echo $consultation['consultation_id']; ?></td>
                                    <td><?php echo htmlspecialchars($consultation['consultation_type']); ?></td>
                                    <td><?php echo htmlspecialchars($consultation['chief_complaint'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($consultation['status']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($consultation['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center">No consultations</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h2 style="margin-bottom: 1rem;">Prescriptions</h2>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($prescriptions)): ?>
                            <?php foreach ($prescriptions as $rx): ?>
                                <tr>
                                    <td>#<?php echo $rx['prescription_id']; ?></td>
                                    <td><?php echo htmlspecialchars($rx['prescription_type']); ?></td>
                                    <td><?php echo (int)($rx['item_count'] ?? 0); ?></td>
                                    <td><?php echo htmlspecialchars($rx['status']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($rx['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center">No prescriptions</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h2 style="margin-bottom: 1rem;">Investigations</h2>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Name</th>
                            <th>Urgency</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($investigations)): ?>
                            <?php foreach ($investigations as $inv): ?>
                                <tr>
                                    <td>#<?php echo $inv['order_id']; ?></td>
                                    <td><?php echo htmlspecialchars($inv['investigation_type']); ?></td>
                                    <td><?php echo htmlspecialchars($inv['investigation_name'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($inv['urgency']); ?></td>
                                    <td><?php echo htmlspecialchars($inv['status']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($inv['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center">No investigations</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h2 style="margin-bottom: 1rem;">Referrals</h2>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Department</th>
                            <th>Doctor</th>
                            <th>Urgency</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($referrals)): ?>
                            <?php foreach ($referrals as $ref): ?>
                                <tr>
                                    <td>#<?php echo $ref['referral_id']; ?></td>
                                    <td><?php echo htmlspecialchars($ref['referral_type']); ?></td>
                                    <td><?php echo htmlspecialchars($ref['referred_to_department'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($ref['referred_to_doctor_name'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($ref['urgency']); ?></td>
                                    <td><?php echo htmlspecialchars($ref['status']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($ref['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center">No referrals</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <!-- Quick Links -->
        <div class="card">
            <h3 style="color: #667eea; margin-bottom: 1rem;">???? Quick Links:</h3>
            <div style="display: grid; gap: 0.5rem;">
                <a href="../patient_qr_gallery.php" style="display: block; padding: 0.75rem; background: #f0f7ff; border-left: 4px solid #667eea; border-radius: 4px; text-decoration: none; color: #667eea; font-weight: 600;">
                    ???? View QR Codes
                </a>
                <a href="dashboard.php" style="display: block; padding: 0.75rem; background: #f0f7ff; border-left: 4px solid #667eea; border-radius: 4px; text-decoration: none; color: #667eea; font-weight: 600;">
                    ???? Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</body>
</html>


