<?php
session_start();

if (!isset($_SESSION['registration_id'])) {
    header("Location: online_registration.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$registration_id = $_SESSION['registration_id'];
$token = $_SESSION['token'] ?? '';

// Fetch registration details
$registration = $database->prepare("
    SELECT ar.*, q.token_number, q.queue_number, q.created_at as queued_at
    FROM appointment_registrations ar
    LEFT JOIN queue_management q ON ar.patient_id = q.patient_id
    WHERE ar.reg_id = ?
    LIMIT 1
");
$registration->bind_param("i", $registration_id);
$registration->execute();
$reg_data = $registration->get_result()->fetch_assoc();

if (!$reg_data) {
    header("Location: online_registration.php");
    exit;
}

// Fetch payment status
$payment = $database->prepare("
    SELECT * FROM payment_records WHERE registration_id = ?
");
$payment->bind_param("i", $registration_id);
$payment->execute();
$payment_data = $payment->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Confirmation</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        .confirmation-container {
            max-width: 900px;
            margin: 20px auto;
            padding: 0 20px;
        }
        .confirmation-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .confirmation-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        .confirmation-header h1 {
            margin: 0 0 10px 0;
            font-size: 32px;
        }
        .success-icon {
            font-size: 48px;
            margin-bottom: 15px;
            display: block;
        }
        .token-box {
            background: rgba(255,255,255,0.1);
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 8px;
            padding: 20px;
            margin: 20px 30px;
            text-align: center;
        }
        .token-label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        .token-number {
            font-size: 36px;
            font-weight: bold;
            font-family: 'Courier New', monospace;
            margin: 10px 0;
            letter-spacing: 2px;
        }
        .queue-info {
            font-size: 14px;
            opacity: 0.9;
        }
        .section {
            padding: 30px;
            border-bottom: 1px solid #e0e0e0;
        }
        .section:last-child {
            border-bottom: none;
        }
        .section h3 {
            color: #1976d2;
            margin-top: 0;
            font-size: 16px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 15px;
        }
        .info-grid.full {
            grid-template-columns: 1fr;
        }
        .info-item {
            display: flex;
            flex-direction: column;
        }
        .info-label {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .info-value {
            font-size: 16px;
            color: #333;
            font-weight: 500;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-badge.confirmed {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .status-badge.pending {
            background: #fff3e0;
            color: #e65100;
        }
        .status-badge.paid {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .action-area {
            padding: 30px;
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #1976d2;
            color: white;
        }
        .btn-primary:hover {
            background: #1565c0;
        }
        .btn-secondary {
            background: #f5f5f5;
            color: #333;
            border: 1px solid #ddd;
        }
        .btn-secondary:hover {
            background: #eeeeee;
        }
        .print-button {
            background: #f5f5f5;
            color: #333;
            border: 1px solid #ddd;
            padding: 8px 15px;
            font-size: 12px;
        }
        .alert {
            padding: 15px;
            margin: 20px 30px;
            border-radius: 4px;
            border-left: 4px solid;
        }
        .alert.info {
            background: #e3f2fd;
            border-color: #1976d2;
            color: #0d47a1;
        }
        .alert.warning {
            background: #fff3e0;
            border-color: #f57c00;
            color: #e65100;
        }
        .timeline {
            margin: 20px 30px;
        }
        .timeline-item {
            display: flex;
            margin-bottom: 20px;
        }
        .timeline-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e3f2fd;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1976d2;
            font-weight: bold;
            margin-right: 15px;
            flex-shrink: 0;
        }
        .timeline-content {
            flex: 1;
        }
        .timeline-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }
        .timeline-time {
            font-size: 12px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <div class="confirmation-card">
            <!-- Header -->
            <div class="confirmation-header">
                <span class="success-icon">???</span>
                <h1>Appointment Confirmed!</h1>
                <p style="margin: 0; opacity: 0.9;">Your registration has been successfully processed</p>
            </div>

            <!-- Token Box -->
            <div class="token-box">
                <div class="token-label">YOUR QUEUE TOKEN</div>
                <div class="token-number"><?php echo htmlspecialchars($reg_data['token_number']); ?></div>
                <div class="queue-info">Queue #<?php echo htmlspecialchars($reg_data['queue_number']); ?></div>
            </div>

            <!-- Alerts -->
            <?php if (!$payment_data || $payment_data['payment_status'] === 'pending'): ?>
            <div class="alert warning">
                <strong>Payment Pending:</strong> Please complete payment at the registration counter or online to confirm your appointment.
            </div>
            <?php endif; ?>

            <div class="alert info">
                <strong>Important:</strong> Please arrive 10 minutes before your appointment time. Bring this confirmation and your ID.
            </div>

            <!-- Personal Information -->
            <div class="section">
                <h3>???? Personal Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Patient Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($reg_data['first_name'] . ' ' . $reg_data['last_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Contact Number</span>
                        <span class="info-value"><?php echo htmlspecialchars($reg_data['phone_number']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email</span>
                        <span class="info-value"><?php echo htmlspecialchars($reg_data['email']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Date of Birth</span>
                        <span class="info-value"><?php echo $reg_data['date_of_birth'] ? date('d/m/Y', strtotime($reg_data['date_of_birth'])) : 'N/A'; ?></span>
                    </div>
                </div>
            </div>

            <!-- Appointment Details -->
            <div class="section">
                <h3>???? Appointment Details</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Date</span>
                        <span class="info-value"><?php echo date('d/m/Y', strtotime($reg_data['appointment_date'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Time</span>
                        <span class="info-value"><?php echo date('h:i A', strtotime($reg_data['appointment_time'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Department</span>
                        <span class="info-value"><?php echo htmlspecialchars($reg_data['department']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Registration Status</span>
                        <span class="status-badge confirmed"><?php echo htmlspecialchars($reg_data['registration_status']); ?></span>
                    </div>
                </div>
                <?php if ($reg_data['appointment_reason']): ?>
                <div class="info-grid full">
                    <div class="info-item">
                        <span class="info-label">Reason for Appointment</span>
                        <span class="info-value"><?php echo htmlspecialchars($reg_data['appointment_reason']); ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Payment Information -->
            <div class="section">
                <h3>???? Payment Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Registration Fee</span>
                        <span class="info-value">Rs. <?php echo number_format($reg_data['registration_fee'], 2); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Payment Method</span>
                        <span class="info-value"><?php echo htmlspecialchars(ucfirst($reg_data['payment_method'])); ?></span>
                    </div>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Payment Status</span>
                        <span class="status-badge <?php echo $payment_data['payment_status'] === 'completed' ? 'paid' : 'pending'; ?>">
                            <?php echo htmlspecialchars(ucfirst($payment_data['payment_status'] ?? 'Pending')); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- What to Expect -->
            <div class="section">
                <h3>???? What to Expect</h3>
                <div class="timeline">
                    <div class="timeline-item">
                        <div class="timeline-icon">1</div>
                        <div class="timeline-content">
                            <div class="timeline-title">Arrive Early</div>
                            <div class="timeline-time">Please arrive 10 minutes before your appointment time</div>
                        </div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-icon">2</div>
                        <div class="timeline-content">
                            <div class="timeline-title">Check-in at Reception</div>
                            <div class="timeline-time">Present your token number and ID for verification</div>
                        </div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-icon">3</div>
                        <div class="timeline-content">
                            <div class="timeline-title">Wait for Your Turn</div>
                            <div class="timeline-time">Monitor the queue display for your token to be called</div>
                        </div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-icon">4</div>
                        <div class="timeline-content">
                            <div class="timeline-title">Medical Consultation</div>
                            <div class="timeline-time">Meet with the doctor for your appointment</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="action-area">
                <button onclick="window.print()" class="btn print-button">???? Print Confirmation</button>
                <button onclick="downloadPDF()" class="btn print-button">???? Download PDF</button>
                <a href="../patient/dashboard.php" class="btn btn-primary">??? Back to Dashboard</a>
            </div>
        </div>
    </div>

    <script>
        function downloadPDF() {
            // In a real implementation, you would generate a PDF here
            alert('PDF download feature coming soon!');
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.3s';
                alert.style.opacity = '0.7';
            });
        }, 5000);
    </script>
</body>
</html>

