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

// Create nursing notes table if not exists
$database->query("CREATE TABLE IF NOT EXISTS nursing_notes (
    nid INT PRIMARY KEY AUTO_INCREMENT,
    pid INT NOT NULL,
    nurse_id INT NOT NULL,
    note_text TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Get patient ID from URL or POST
$patient_id = isset($_GET['pid']) ? intval($_GET['pid']) : (isset($_POST['patient_id']) ? intval($_POST['patient_id']) : 0);

// Add new note
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_note'])) {
    $patient_id = intval($_POST['patient_id']);
    $note_text = trim($_POST['note_text']);
    
    if ($patient_id > 0 && !empty($note_text)) {
        $stmt = $database->prepare("INSERT INTO nursing_notes (pid, nurse_id, note_text) VALUES (?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param("iis", $patient_id, $nurse_id, $note_text);
            
            if ($stmt->execute()) {
                $message = '<div style="background: #d4edda; padding: 1rem; border-radius: 4px; color: #155724; margin-bottom: 1rem;">Note saved successfully!</div>';
            } else {
                $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Error: ' . $stmt->error . '</div>';
            }
            $stmt->close();
        } else {
            $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Database error: ' . $database->error . '</div>';
        }
    } else {
        $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Please fill in all fields</div>';
    }
}

// Get all patients
$patients_result = $database->query("SELECT pid, pname FROM patient ORDER BY pname");
$patients_list = ($patients_result && $patients_result->num_rows > 0) ? $patients_result->fetch_all(MYSQLI_ASSOC) : [];

// Get selected patient info
$selected_patient = null;
$notes = [];
if ($patient_id > 0) {
    $patient_result = $database->query("SELECT pid, pname FROM patient WHERE pid = $patient_id");
    $selected_patient = ($patient_result && $patient_result->num_rows > 0) ? $patient_result->fetch_assoc() : null;
    
    // Get notes for this patient
    if ($selected_patient) {
        $notes_result = $database->query("SELECT nn.*, p.nursename as nurse_name FROM nursing_notes nn LEFT JOIN nurse p ON nn.nurse_id = p.nurseid WHERE nn.pid = $patient_id ORDER BY nn.created_at DESC LIMIT 50");
        $notes = ($notes_result && $notes_result->num_rows > 0) ? $notes_result->fetch_all(MYSQLI_ASSOC) : [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nursing Notes - HMS Nurse</title>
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
        
        select,
        textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
            font-size: 1rem;
            font-family: inherit;
        }
        
        select:focus,
        textarea:focus {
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
        
        .btn-secondary {
            background: #757575;
        }
        
        .btn-secondary:hover {
            background: #616161;
        }
        
        .note-card {
            background: #f5f5f5;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid #2196F3;
        }
        
        .note-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .note-time {
            font-size: 0.85rem;
            color: #999;
            font-weight: 600;
        }
        
        .note-nurse {
            font-size: 0.9rem;
            color: #666;
            background: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        .note-text {
            color: #333;
            line-height: 1.6;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        
        .forms-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        @media (max-width: 768px) {
            .forms-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="container">
        <div class="navbar">
            <h2>Nursing Notes</h2>
            <div>
                <a href="dashboard.php">Dashboard</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
        
        <?php echo $message; ?>
        
        <div class="card">
            <div class="form-group">
                <label>Select Patient *</label>
                <select onchange="window.location.href='nursing_notes.php?pid=' + this.value" required>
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
                
                <h3 style="margin-bottom: 1.5rem; color: #333;">Add New Progress Note</h3>
                
                <form method="POST">
                    <input type="hidden" name="patient_id" value="<?php echo $patient_id; ?>">
                    
                    <div class="form-group">
                        <label>Progress Note *</label>
                        <textarea name="note_text" rows="6" placeholder="Document patient observations, symptoms, interventions, and responses to treatment.

Example:
- Patient alert and oriented. BP 120/80, HR 72, Temp 37.2 C
- Complaining of mild pain on left side (3/10)
- Administered paracetamol 500mg at 2:00 PM
- Dressing changed, wound appears clean
- Encouraged fluid intake, patient drinking well
- Next check at 4:00 PM" required></textarea>
                    </div>
                    
                    <div style="display: flex; gap: 1rem;">
                        <button type="submit" name="add_note" class="btn">Save Note</button>
                        <button type="button" onclick="document.querySelector('textarea').value = ''" class="btn btn-secondary">Clear</button>
                    </div>
                </form>
            </div>
            
            <?php if (!empty($notes)): ?>
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem; color: #333;">Progress Notes History</h3>
                    
                    <?php foreach ($notes as $note): ?>
                        <div class="note-card">
                            <div class="note-header">
                                <div class="note-time">
                                    <?php echo date('M d, Y H:i', strtotime($note['created_at'])); ?>
                                </div>
                                <div class="note-nurse">
                                    Recorded by: <?php echo htmlspecialchars($note['nurse_name'] ?? 'Nurse ID: ' . $note['nurse_id']); ?>
                                </div>
                            </div>
                            <div class="note-text"><?php echo htmlspecialchars($note['note_text']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card" style="text-align: center; padding: 2rem; background: #fff3cd; border: 1px solid #ffc107;">
                    No progress notes have been added for this patient yet. Be the first to document!
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <p style="color: #999; font-size: 1.1rem;">Please select a patient to view and add nursing notes</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>


