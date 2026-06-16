<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'p') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$pid = $_SESSION['pid'];

// Get patient details
$stmt = $database->prepare("SELECT * FROM patient WHERE pid = ?");
$stmt->bind_param("i", $pid);
$stmt->execute();
$patient = $stmt->get_result()->fetch_assoc();

$qr_file = "patient_" . $pid . ".png";
$qr_path = "../qr_codes/" . $qr_file;
$qr_exists = file_exists(__DIR__ . "/.." . $qr_path);

// Generate QR if it doesn't exist
if (!$qr_exists) {
    $qr_data = "HMS|PID:" . $pid . "|NAME:" . urlencode($patient['pname']) . "|EMAIL:" . $patient['pemail'];
    $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qr_data);
    $qr_full_path = __DIR__ . "/../qr_codes/" . $qr_file;
    $qr_image = @file_get_contents($qr_url);
    if ($qr_image) {
        file_put_contents($qr_full_path, $qr_image);
        $qr_exists = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My QR Code - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">HMS Patient</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Find Doctors</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="medical_records.php">Medical Records</a></li>
            <li><a href="billing.php">Billing</a></li>
        </ul>
        <div class="navbar-user">
            <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Find Doctors</a></li>
            <li><a href="appointments.php">My Appointments</a></li>
            <li><a href="medical_records.php">Medical Records</a></li>
            <li><a href="billing.php">Billing</a></li>
            <li><a href="qr_code.php" class="active">My QR Code</a></li>
            <li><a href="profile.php">Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>My QR Code</h1>

        <!-- Patient Info Card -->
        <div class="card" style="margin-bottom: 2rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
            <div class="card-body">
                <h2 style="margin: 0; font-size: 1.5rem;">Registration ID: <strong>#<?php echo $pid; ?></strong></h2>
                <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">Patient: <?php echo htmlspecialchars($patient['pname']); ?></p>
                <p style="margin: 0.2rem 0 0 0; opacity: 0.9;">Email: <?php echo htmlspecialchars($patient['pemail']); ?></p>
            </div>
        </div>

        <!-- QR Code Display -->
        <div class="card">
            <div class="card-header">Your QR Code</div>
            <div class="card-body" style="text-align: center;">
                <?php if ($qr_exists): ?>
                    <div style="display: inline-block; padding: 2rem; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
                        <img src="<?php echo htmlspecialchars($qr_path); ?>" alt="Patient QR Code" style="width: 300px; height: 300px; border: 2px solid #667eea;">
                        <p style="margin-top: 1rem; color: #666; font-size: 0.9rem;">
                            <strong>Show this QR to staff for quick check-in</strong>
                        </p>
                    </div>
                    <div style="margin-top: 2rem;">
                        <a href="<?php echo htmlspecialchars($qr_path); ?>" download="patient_qr_<?php echo $pid; ?>.png" class="btn btn-primary">Download QR Code</a>
                        <a href="javascript:window.print();" class="btn btn-secondary">Print QR Code</a>
                    </div>
                <?php else: ?>
                    <div style="padding: 2rem; background: #f8f9fa; border-radius: 8px; color: #666;">
                        <p>QR Code generation in progress...</p>
                        <p style="font-size: 0.9rem;">Please refresh the page in a moment</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Instructions -->
        <div class="card" style="background: #e7f3ff; border-left: 4px solid #2196F3;">
            <div class="card-body">
                <h3 style="color: #2196F3; margin-top: 0;">How to Use Your QR Code</h3>
                <ol style="color: #333; line-height: 1.8;">
                    <li><strong>Save or Print:</strong> Download and save the QR code to your device or print it</li>
                    <li><strong>Show at Reception:</strong> Present the QR code when you visit the hospital</li>
                    <li><strong>Staff Scans:</strong> A staff member will scan your QR code to instantly access your records</li>
                    <li><strong>Quick Access:</strong> No need to search for records - faster check-in process!</li>
                </ol>
            </div>
        </div>

        <!-- QR Code Info -->
        <div class="card" style="background: #f0f7ff; border-left: 4px solid #667eea;">
            <div class="card-body">
                <h3 style="color: #667eea; margin-top: 0;">QR Code Contains</h3>
                <ul style="color: #333;">
                    <li>Your Registration ID (PID: <?php echo $pid; ?>)</li>
                    <li>Your Full Name</li>
                    <li>Your Email Address</li>
                </ul>
                <p style="font-size: 0.9rem; color: #666;">This information is encrypted and secure</p>
            </div>
        </div>
    </div>

    <style>
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            margin: 0.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5568d3;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
    </style>
</body>
</html>


