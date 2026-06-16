<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
// include registration helpers
include __DIR__ . '/registration_helpers.php';
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register_patient'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $dob = $_POST['dob'] ?? null;
    $gender = $_POST['gender'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $department = $_POST['department'];
    $doctor_id = $_POST['doctor_id'] ?? null;
    $appointment_reason = trim($_POST['appointment_reason']);
    $registration_mode = 'online';
    $payment_method = $_POST['payment_method'] ?? 'cash';

    // Validate inputs
    if (empty($first_name) || empty($last_name) || empty($phone) || empty($appointment_date)) {
        $error = "Please fill in all required fields";
    } elseif (strtotime($appointment_date) < strtotime(date('Y-m-d'))) {
        $error = "Appointment date cannot be in the past";
    } else {
        // Check if patient already exists
        $check_stmt = $database->prepare("SELECT pid FROM patient WHERE pemail = ? OR ptel = ?");
        $check_stmt->bind_param("ss", $email, $phone);
        $check_stmt->execute();
        $existing = $check_stmt->get_result()->fetch_assoc();
        $patient_id = $existing ? $existing['pid'] : null;

        if (!$patient_id) {
            // Create new patient
            $hashed_password = password_hash($phone, PASSWORD_DEFAULT);
            $full_name = $first_name . ' ' . $last_name;
            $patient_nic = $_POST['nic'] ?? '';
            $patient_blood_group = $_POST['blood_group'] ?? 'Unknown';
            $stmt = $database->prepare("INSERT INTO patient (pname, pemail, pphone, ppassword, pnic, pdob, pbloodgroup, pstatus) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->bind_param("sssssss", 
                $full_name,
                $email,
                $phone,
                $hashed_password,
                $patient_nic,
                $dob,
                $patient_blood_group
            );
            if ($stmt->execute()) {
                $patient_id = $database->insert_id;
            } else {
                $error = "Failed to create patient record";
            }
        }

        if (!$error && $patient_id) {
            // Check slot availability
            $slot_check = $database->prepare("
                SELECT slot_id, current_booking, max_patients 
                FROM appointment_slots 
                WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND slot_status = 'available'
            ");
            $slot_check->bind_param("iss", $doctor_id, $appointment_date, $appointment_time);
            $slot_check->execute();
            $slot = $slot_check->get_result()->fetch_assoc();

            if (!$slot || $slot['current_booking'] >= $slot['max_patients']) {
                $error = "Selected time slot is not available";
            } else {
                // Register appointment
                $stmt = $database->prepare("
                    INSERT INTO appointment_registrations 
                    (patient_id, first_name, last_name, email, phone_number, date_of_birth, gender, address, city, postal_code, 
                     appointment_date, appointment_time, department, doctor_preference, appointment_reason, 
                     registration_mode, registration_status, payment_method, registration_fee, sync_status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $reg_status = 'registered';
                $reg_fee = 25.00;
                $sync_status = 'synced';

                $stmt->bind_param("issssssssssissssssds",
                    // Create queue entry using helper
                    if (function_exists('createQueueEntry')) {
                        $create = createQueueEntry($patient_id, $appointment_date, $appointment_time, $department, $registration_mode, 'appointment', 0);
                        if ($create['success']) {
                            $token = $create['token'];
                        } else {
                            $error = "Failed to create queue entry: " . ($create['error'] ?? 'unknown');
                        }
                    } else {
                        // Fallback to legacy behavior
                        $queue_num = $database->query("SELECT MAX(queue_number) as max_q FROM queue_management WHERE appointment_date = '$appointment_date'")->fetch_assoc()['max_q'] + 1;
                        $token = "APT-" . date('Ymd') . "-" . str_pad($queue_num, 4, '0', STR_PAD_LEFT);

                        $queue_stmt = $database->prepare("\n                            INSERT INTO queue_management \n                            (patient_id, queue_number, queue_type, registration_mode, appointment_date, appointment_time, token_number, status, department, doctor_id)\n                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)\n                        ");
                        $queue_type = 'appointment';
                        $queue_status = 'waiting';

                        $queue_stmt->bind_param("iissssssi",
                            $patient_id, $queue_num, $queue_type, $registration_mode, $appointment_date, $appointment_time, $token, $queue_status, $department, $doctor_id
                        );
                        $queue_stmt->execute();
                    }
                    $queue_stmt = $database->prepare("
                        INSERT INTO queue_management 
                        (patient_id, queue_number, queue_type, registration_mode, appointment_date, appointment_time, token_number, status, department, doctor_id)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $queue_type = 'appointment';
                    $queue_status = 'waiting';

                    $queue_stmt->bind_param("iissssssi",
                        $patient_id, $queue_num, $queue_type, $registration_mode, $appointment_date, $appointment_time, $token, $queue_status, $department, $doctor_id
                    );
                    $queue_stmt->execute();

                    // Record payment
                    if ($payment_method != 'insurance') {
                        $payment_stmt = $database->prepare("
                            INSERT INTO payment_records (registration_id, patient_id, amount, payment_method, payment_status)
                            VALUES (?, ?, ?, ?, 'pending')
                        ");
                        $payment_stmt->bind_param("iids", $reg_id, $patient_id, $reg_fee, $payment_method);
                        $payment_stmt->execute();
                    }

                    // Update slot booking
                    $update_slot = $database->prepare("UPDATE appointment_slots SET current_booking = current_booking + 1 WHERE slot_id = ?");
                    $update_slot->bind_param("i", $slot['slot_id']);
                    $update_slot->execute();

                    // Schedule reminder
                    $reminder_time = date('Y-m-d H:i:s', strtotime($appointment_date . ' ' . $appointment_time . ' -15 minutes'));
                    $reminder_stmt = $database->prepare("
                        INSERT INTO appointment_reminders (registration_id, patient_id, reminder_type, reminder_time, status)
                        VALUES (?, ?, ?, ?, 'scheduled')
                    ");
                    $reminder_type = 'sms';
                    $reminder_stmt->bind_param("iiss", $reg_id, $patient_id, $reminder_type, $reminder_time);
                    $reminder_stmt->execute();

                    $message = "Registration successful! Your token is: " . $token;
                    $_SESSION['registration_id'] = $reg_id;
                    $_SESSION['token'] = $token;
                } else {
                    $error = "Failed to register appointment: " . $database->error;
                }
            }
        }
    }
}

// Fetch available doctors and slots
$doctors = $database->query("SELECT docid, docname, specialties FROM doctor WHERE docstatus = 1 ORDER BY docname");
$departments = $database->query("SELECT DISTINCT sname FROM specialties ORDER BY sname");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Appointment Registration</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        .registration-container {
            max-width: 800px;
            margin: 20px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        .form-section h3 {
            color: #1976d2;
            margin-bottom: 15px;
            font-size: 16px;
            font-weight: 600;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        .form-row.full {
            grid-template-columns: 1fr;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            font-weight: 500;
            margin-bottom: 5px;
            color: #333;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            font-family: Arial, sans-serif;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        .required::after {
            content: " *";
            color: #f44336;
            font-weight: bold;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            text-align: center;
        }
        .message.success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        .message.error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }
        .btn {
            background: #1976d2;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #1565c0;
        }
        .btn-secondary {
            background: #757575;
        }
        .btn-secondary:hover {
            background: #616161;
        }
        .button-group {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
    </style>
</head>
<body>
    <div class="registration-container">
        <h1>Online Appointment Registration</h1>
        
        <?php if ($message): ?>
            <div class="message success">
                <?php echo htmlspecialchars($message); ?>
                <p style="margin-top: 10px;">
                    <a href="registration_confirmation.php" style="color: #2e7d32; font-weight: bold;">View Confirmation</a>
                </p>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <!-- Personal Information -->
            <div class="form-section">
                <h3>Personal Information</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label class="required">First Name</label>
                        <input type="text" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label class="required">Last Name</label>
                        <input type="text" name="last_name" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="required">Email</label>
                        <input type="email" name="email">
                    </div>
                    <div class="form-group">
                        <label class="required">Phone Number</label>
                        <input type="tel" name="phone" required pattern="[0-9\-\+\s]{10,}">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" name="dob">
                    </div>
                    <div class="form-group">
                        <label>Gender</label>
                        <select name="gender">
                            <option value="">Select</option>
                            <option value="M">Male</option>
                            <option value="F">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="form-row full">
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address"></textarea>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city">
                    </div>
                    <div class="form-group">
                        <label>Postal Code</label>
                        <input type="text" name="postal_code">
                    </div>
                </div>
            </div>

            <!-- Appointment Details -->
            <div class="form-section">
                <h3>Appointment Details</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label class="required">Department</label>
                        <select name="department" required id="department">
                            <option value="">Select Department</option>
                            <?php while ($dept = $departments->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($dept['sname']); ?>">
                                    <?php echo htmlspecialchars($dept['sname']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Doctor</label>
                        <select name="doctor_id" id="doctor">
                            <option value="">Any Doctor</option>
                            <?php $doctors->data_seek(0); while ($doc = $doctors->fetch_assoc()): ?>
                                <option value="<?php echo $doc['docid']; ?>">
                                    <?php echo htmlspecialchars($doc['docname']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="required">Appointment Date</label>
                        <input type="date" name="appointment_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label class="required">Preferred Time</label>
                        <input type="time" name="appointment_time" required>
                    </div>
                </div>
                <div class="form-row full">
                    <div class="form-group">
                        <label class="required">Reason for Appointment</label>
                        <textarea name="appointment_reason" required placeholder="Describe your medical concern..."></textarea>
                    </div>
                </div>
            </div>

            <!-- Payment Information -->
            <div class="form-section">
                <h3>Payment Method</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label class="required">Payment Method</label>
                        <select name="payment_method" required>
                            <option value="cash">Cash</option>
                            <option value="card">Debit/Credit Card</option>
                            <option value="online">Online Payment</option>
                            <option value="insurance">Insurance</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="button-group">
                <button type="button" class="btn btn-secondary" onclick="window.history.back()">Cancel</button>
                <button type="submit" name="register_patient" class="btn">Register Appointment</button>
            </div>
        </form>
    </div>
</body>
</html>

