<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'p') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$pid = $_SESSION['pid'];
$message = '';

// Create emergency contact table if not exists
$create_table = "CREATE TABLE IF NOT EXISTS emergency_contact (
    ecid INT PRIMARY KEY AUTO_INCREMENT,
    pid INT NOT NULL,
    contact_name VARCHAR(100),
    relation VARCHAR(50),
    phone VARCHAR(20),
    email VARCHAR(100),
    priority INT DEFAULT 1
)";

if (!$database->query($create_table)) {
    $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Table setup error: ' . $database->error . '</div>';
}

// Add new contact
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_contact'])) {
    $contact_name = trim($_POST['contact_name']);
    $relation = trim($_POST['relation']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $priority = intval($_POST['priority'] ?? 1);
    
    if (!empty($contact_name) && !empty($phone)) {
        $stmt = $database->prepare("INSERT INTO emergency_contact (pid, contact_name, relation, phone, email, priority) VALUES (?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param("issssi", $pid, $contact_name, $relation, $phone, $email, $priority);
            
            if ($stmt->execute()) {
                $message = '<div style="background: #d4edda; padding: 1rem; border-radius: 4px; color: #155724; margin-bottom: 1rem;">Emergency contact added successfully!</div>';
            } else {
                $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Error adding contact: ' . $stmt->error . '</div>';
            }
            $stmt->close();
        } else {
            $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Database error: ' . $database->error . '</div>';
        }
    } else {
        $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Please fill in all required fields</div>';
    }
}

// Delete contact
if (isset($_GET['delete_ecid'])) {
    $ecid = intval($_GET['delete_ecid']);
    $stmt = $database->prepare("DELETE FROM emergency_contact WHERE ecid = ? AND pid = ?");
    
    if ($stmt) {
        $stmt->bind_param("ii", $ecid, $pid);
        
        if ($stmt->execute()) {
            $message = '<div style="background: #d4edda; padding: 1rem; border-radius: 4px; color: #155724; margin-bottom: 1rem;">Contact deleted successfully!</div>';
        } else {
            $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Error deleting contact: ' . $stmt->error . '</div>';
        }
        $stmt->close();
    } else {
        $message = '<div style="background: #f8d7da; padding: 1rem; border-radius: 4px; color: #721c24; margin-bottom: 1rem;">Database error: ' . $database->error . '</div>';
    }
}

// Get all contacts
$contacts_result = $database->query("SELECT * FROM emergency_contact WHERE pid = $pid ORDER BY priority ASC");
$contact_list = ($contacts_result && $contacts_result->num_rows > 0) ? $contacts_result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency Contacts - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        
        .container { max-width: 900px; margin: 0 auto; }
        
        h1 { color: white; text-align: center; margin-bottom: 2rem; }
        
        .card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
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
        
        input, select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
            font-size: 1rem;
            font-family: inherit;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s ease;
        }
        
        .btn:hover { background: #764ba2; }
        
        .btn-danger {
            background: #ff4757;
            float: right;
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }
        
        .btn-danger:hover { background: #ff3838; }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover { background: #5a6268; }
        
        .contact-list {
            display: grid;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .contact-item {
            background: #f9f9f9;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .contact-info h3 {
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .contact-info p {
            margin: 0.3rem 0;
            font-size: 0.9rem;
            color: #666;
        }
        
        .priority-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: #667eea;
            color: white;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .navbar {
            background: #2c3e50;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }
        
        .navbar a {
            color: white;
            text-decoration: none;
            margin-left: 1.5rem;
        }
        
        .navbar a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <div class="container">
        <div class="navbar">
            <h2>Manage Emergency Contacts</h2>
            <div>
                <a href="emergency_sos.php">Back to SOS</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
        
        <?php echo $message; ?>
        
        <!-- Add Contact Form -->
        <div class="card">
            <h2>Add New Emergency Contact</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Contact Name *</label>
                        <input type="text" name="contact_name" placeholder="e.g., John (Brother)" required>
                    </div>
                    <div class="form-group">
                        <label>Relation *</label>
                        <input type="text" name="relation" placeholder="e.g., Brother, Mother, Friend" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="tel" name="phone" placeholder="e.g., 03001234567" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="e.g., john@example.com">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Priority Level</label>
                    <select name="priority">
                        <option value="1">Priority 1 (Notify First)</option>
                        <option value="2">Priority 2 (Notify Second)</option>
                        <option value="3">Priority 3 (Notify Third)</option>
                    </select>
                </div>
                
                <button type="submit" name="add_contact" class="btn">Add Contact</button>
            </form>
        </div>
        
        <!-- Current Contacts -->
        <div class="card">
            <h2>Your Emergency Contacts</h2>
            
            <?php if (!empty($contact_list)): ?>
                <div class="contact-list">
                    <?php foreach ($contact_list as $contact): ?>
                        <div class="contact-item">
                            <div class="contact-info">
                                <h3><?php echo htmlspecialchars($contact['contact_name']); ?> 
                                    <span class="priority-badge">Priority <?php echo $contact['priority']; ?></span>
                                </h3>
                                <p><strong>Relation:</strong> <?php echo htmlspecialchars($contact['relation']); ?></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($contact['phone']); ?></p>
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($contact['email'] ?? 'Not provided'); ?></p>
                            </div>
                            <a href="?delete_ecid=<?php echo $contact['ecid']; ?>" class="btn btn-danger" onclick="return confirm('Delete this contact?');">Delete</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="background: #fff3cd; padding: 1.5rem; border-radius: 4px; text-align: center;">
                    No emergency contacts added yet. Add at least one contact above.
                </div>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h2>Tips</h2>
            <ul style="margin-left: 2rem; line-height: 1.8;">
                <li>Add at least 2-3 emergency contacts</li>
                <li>Prioritize contacts who are usually available</li>
                <li>Keep phone numbers and emails updated</li>
                <li>Family members should be contacted first</li>
                <li>Priority 1 contact will be called/messaged first during emergency</li>
            </ul>
        </div>
    </div>
</body>
</html>


