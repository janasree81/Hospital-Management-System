<?php
session_start();

// Check if already logged in
if (isset($_SESSION['email'])) {
    if ($_SESSION['usertype'] == 'a') {
        header("Location: admin/dashboard.php");
        exit;
    } elseif ($_SESSION['usertype'] == 'd') {
        header("Location: doctor/dashboard.php");
        exit;
    } elseif ($_SESSION['usertype'] == 'p') {
        header("Location: patient/dashboard.php");
        exit;
    } elseif ($_SESSION['usertype'] == 'n') {
        header("Location: nurse/dashboard.php");
        exit;
    } elseif ($_SESSION['usertype'] == 'h') {
        header("Location: pharmacy/dashboard.php");
        exit;
    }
}

include __DIR__ . '/config/connection.php';
/** @var mysqli $database */

// Ensure pharmacy staff table exists and seed default account if missing.
$database->query("CREATE TABLE IF NOT EXISTS pharmacy_staff (
    staff_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    status TINYINT DEFAULT 1
)");

$seed_email = 'pharmacy@edoc.com';
$seed_password = '123';
$seed_name = 'Pharmacy Staff';

$seed_check = $database->prepare("SELECT staff_id FROM pharmacy_staff WHERE email = ?");
if ($seed_check) {
    $seed_check->bind_param("s", $seed_email);
    $seed_check->execute();
    $seed_result = $seed_check->get_result();
    if ($seed_result->num_rows === 0) {
        $insert_seed = $database->prepare("INSERT INTO pharmacy_staff (name, email, password, status) VALUES (?, ?, ?, 1)");
        if ($insert_seed) {
            $insert_seed->bind_param("sss", $seed_name, $seed_email, $seed_password);
            $insert_seed->execute();
            $insert_seed->close();
        }
    }
    $seed_check->close();
}

$webuser_check = $database->prepare("SELECT email FROM webuser WHERE email = ?");
if ($webuser_check) {
    $webuser_check->bind_param("s", $seed_email);
    $webuser_check->execute();
    $webuser_result = $webuser_check->get_result();
    if ($webuser_result->num_rows === 0) {
        $insert_webuser = $database->prepare("INSERT INTO webuser (email, usertype) VALUES (?, 'h')");
        if ($insert_webuser) {
            $insert_webuser->bind_param("s", $seed_email);
            $insert_webuser->execute();
            $insert_webuser->close();
        }
    }
    $webuser_check->close();
}

$loginError = '';
$signupError = '';

// Handle Login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['login_email']);
    $password = trim($_POST['login_password']);
    
    if (empty($email) || empty($password)) {
        $loginError = "Email and password are required";
    } else {
        // Check in webuser table
        $stmt = $database->prepare("SELECT usertype FROM webuser WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            $usertype = $user['usertype'];
            
            // Check credentials based on user type
            if ($usertype == 'a') {
                $stmt = $database->prepare("SELECT * FROM admin WHERE aemail = ? AND apassword = ?");
                $stmt->bind_param("ss", $email, $password);
                $stmt->execute();
                $auth_result = $stmt->get_result();
                
                if ($auth_result->num_rows == 1) {
                    $admin = $auth_result->fetch_assoc();
                    $_SESSION['email'] = $email;
                    $_SESSION['usertype'] = 'a';
                    $_SESSION['name'] = $admin['aname'];
                    header("Location: admin/dashboard.php");
                    exit;
                } else {
                    $loginError = "Invalid email or password";
                }
            } elseif ($usertype == 'd') {
                $stmt = $database->prepare("SELECT * FROM doctor WHERE docemail = ? AND docpassword = ?");
                $stmt->bind_param("ss", $email, $password);
                $stmt->execute();
                $auth_result = $stmt->get_result();
                
                if ($auth_result->num_rows == 1) {
                    $doctor = $auth_result->fetch_assoc();
                    $_SESSION['email'] = $email;
                    $_SESSION['usertype'] = 'd';
                    $_SESSION['name'] = $doctor['docname'];
                    $_SESSION['docid'] = $doctor['docid'];
                    header("Location: doctor/dashboard.php");
                    exit;
                } else {
                    $loginError = "Invalid email or password";
                }
            } elseif ($usertype == 'p') {
                $stmt = $database->prepare("SELECT * FROM patient WHERE pemail = ? AND ppassword = ?");
                $stmt->bind_param("ss", $email, $password);
                $stmt->execute();
                $auth_result = $stmt->get_result();
                
                if ($auth_result->num_rows == 1) {
                    $patient = $auth_result->fetch_assoc();
                    $_SESSION['email'] = $email;
                    $_SESSION['usertype'] = 'p';
                    $_SESSION['name'] = $patient['pname'];
                    $_SESSION['pid'] = $patient['pid'];
                    header("Location: patient/dashboard.php");
                    exit;
                } else {
                    $loginError = "Invalid email or password";
                }
            } elseif ($usertype == 'n') {
                $stmt = $database->prepare("SELECT * FROM nurse WHERE nurseemail = ? AND nursepassword = ?");
                $stmt->bind_param("ss", $email, $password);
                $stmt->execute();
                $auth_result = $stmt->get_result();

                if ($auth_result->num_rows == 1) {
                    $nurse = $auth_result->fetch_assoc();
                    $_SESSION['email'] = $email;
                    $_SESSION['usertype'] = 'n';
                    $_SESSION['name'] = $nurse['nursename'];
                    $_SESSION['nurseid'] = $nurse['nurseid'];
                    header("Location: nurse/dashboard.php");
                    exit;
                } else {
                    $loginError = "Invalid email or password";
                }
            } elseif ($usertype == 'h') {
                $stmt = $database->prepare("SELECT * FROM pharmacy_staff WHERE email = ? AND password = ?");
                $stmt->bind_param("ss", $email, $password);
                $stmt->execute();
                $auth_result = $stmt->get_result();

                if ($auth_result->num_rows == 1) {
                    $pharmacy_staff = $auth_result->fetch_assoc();
                    $_SESSION['email'] = $email;
                    $_SESSION['phemail'] = $email;
                    $_SESSION['usertype'] = 'h';
                    $_SESSION['phname'] = $pharmacy_staff['name'];
                    $_SESSION['phid'] = $pharmacy_staff['staff_id'];
                    header("Location: pharmacy/dashboard.php");
                    exit;
                } else {
                    $loginError = "Invalid email or password";
                }
            }
        } else {
            $loginError = "Invalid email or password";
        }
    }
}

// Handle Signup
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup'])) {
    $name = trim($_POST['signup_name'] ?? '');
    $email = trim($_POST['signup_email'] ?? '');
    $password = trim($_POST['signup_password'] ?? '');
    $confirm_password = trim($_POST['signup_confirm_password'] ?? '');
    $phone = trim($_POST['signup_phone'] ?? '');
    $dob = $_POST['signup_dob'] ?? '';
    $address = trim($_POST['signup_address'] ?? '');
    
    // Debug: Check form data received
    error_log("Signup attempt - Name: $name, Email: $email, Phone: $phone");
    
    if (empty($name) || empty($email) || empty($password) || empty($phone) || empty($dob) || empty($address)) {
        $signupError = "⚠️ WARNING: All fields are required! Please fill in Name, Email, Phone, Date of Birth, Address, and Password.";
        error_log("Signup failed - Missing fields");
    } elseif (strlen($password) < 6) {
        $signupError = "⚠️ WARNING: Password is too short! You entered " . strlen($password) . " characters. Password must be at least 6 characters (like 'password123').";
    } elseif ($password !== $confirm_password) {
        $signupError = "⚠️ WARNING: Passwords do not match! Please re-enter both passwords carefully and make sure they are exactly the same.";
    } else {
        // Check if email exists
        $stmt = $database->prepare("SELECT email FROM webuser WHERE email = ?");
        if (!$stmt) {
            $signupError = "Database error: " . $database->error;
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $signupError = "Email already registered";
            } else {
            // Insert patient record (Patient ID auto-generated, NIC managed by admin)
            $stmt = $database->prepare("INSERT INTO patient (pemail, pname, ppassword, ptel, pdob, paddress, pstatus) VALUES (?, ?, ?, ?, ?, ?, 1)");
            
            if (!$stmt) {
                $signupError = "Database error: " . $database->error;
            } else {
                $stmt->bind_param("ssssss", $email, $name, $password, $phone, $dob, $address);
                
                if ($stmt->execute()) {
                    $pid = $database->insert_id;  // Get patient ID right after insert
                    
                    // First, insert into webuser to ensure authentication works
                    $usertype = 'p';
                    $stmt_webuser = $database->prepare("INSERT INTO webuser (email, usertype) VALUES (?, ?)");
                    $stmt_webuser->bind_param("ss", $email, $usertype);
                    
                    if ($stmt_webuser->execute()) {
                        // Generate QR Code for patient
                        $qr_data = "HMS|PID:" . $pid . "|NAME:" . urlencode($name) . "|EMAIL:" . $email;
                        $qr_file = "patient_" . $pid . ".png";
                        $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qr_data);
                        $qr_path = __DIR__ . "/qr_codes/" . $qr_file;
                        
                        // Ensure QR directory exists
                        if (!is_dir(__DIR__ . "/qr_codes")) {
                            mkdir(__DIR__ . "/qr_codes", 0755, true);
                        }
                        
                        // Download and save QR code with better error handling
                        $context = stream_context_create([
                            'http' => [
                                'timeout' => 5
                            ]
                        ]);
                        $qr_image = @file_get_contents($qr_url, false, $context);
                        if ($qr_image && strlen($qr_image) > 0) {
                            @file_put_contents($qr_path, $qr_image);
                        }
                        
                        $_SESSION['email'] = $email;
                        $_SESSION['usertype'] = 'p';
                        $_SESSION['name'] = $name;
                        $_SESSION['pid'] = $pid;
                        
                        header("Location: patient/dashboard.php");
                        exit;
                    } else {
                        $signupError = "Error creating user authentication. Please try again.";
                    }
                } else {
                    $signupError = "Error creating account: " . $stmt->error;
                }
            }
        }
    }
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>FIVORA - Unified Healthcare Platform</title>
    <link rel="stylesheet" href="css/main.css?v=<?php echo time(); ?>">
    <style>
        body {
            background: linear-gradient(135deg, #1e88e5 0%, #26c6da 100%);
            min-height: 100vh;
        }
        .welcome-section {
            padding: 3rem 2rem;
            text-align: center;
            color: white;
            margin-bottom: 3rem;
        }
        .welcome-section h1 {
            font-size: 3rem;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        .welcome-section p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- Welcome Section -->
    <div class="welcome-section">
        <h1>FIVORA</h1>
        <p>One Platform. One Workflow. Better Care.</p>
    </div>

    <!-- Demo Credentials Section -->
    <div style="max-width: 1200px; margin: 0 auto 3rem; padding: 0 2rem;">
        <div style="background: rgba(255,255,255,0.95); border-radius: 12px; padding: 2rem; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <h2 style="color: #1e88e5; margin-top: 0; text-align: center;">🔑 Demo Credentials for Testing</h2>
            <p style="text-align: center; color: #666; margin-bottom: 1.5rem;">Use these credentials to test different roles:</p>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem;">
                <!-- Admin Demo -->
                <div style="background: #f5f5f5; padding: 1.5rem; border-left: 4px solid #ff9800; border-radius: 8px;">
                    <h4 style="margin-top: 0; color: #ff9800;">👔 Administrator</h4>
                    <p style="margin: 0.5rem 0; font-size: 0.95rem;"><strong>Email:</strong> <code style="background: #fff; padding: 0.25rem 0.5rem; border-radius: 4px; font-family: monospace;">admin@edoc.com</code></p>
                    <p style="margin: 0.5rem 0 0; font-size: 0.95rem;"><strong>Password:</strong> <code style="background: #fff; padding: 0.25rem 0.5rem; border-radius: 4px; font-family: monospace;">123</code></p>
                </div>

                <!-- Doctor Demo -->
                <div style="background: #f5f5f5; padding: 1.5rem; border-left: 4px solid #2196f3; border-radius: 8px;">
                    <h4 style="margin-top: 0; color: #2196f3;">👨‍⚕️ Doctor</h4>
                    <p style="margin: 0.5rem 0; font-size: 0.95rem;"><strong>Email:</strong> <code style="background: #fff; padding: 0.25rem 0.5rem; border-radius: 4px; font-family: monospace;">zara@edoc.com</code></p>
                    <p style="margin: 0.5rem 0 0; font-size: 0.95rem;"><strong>Password:</strong> <code style="background: #fff; padding: 0.25rem 0.5rem; border-radius: 4px; font-family: monospace;">123</code></p>
                </div>

                <!-- Nurse Demo -->
                <div style="background: #f5f5f5; padding: 1.5rem; border-left: 4px solid #4caf50; border-radius: 8px;">
                    <h4 style="margin-top: 0; color: #4caf50;">🩺 Nurse</h4>
                    <p style="margin: 0.5rem 0; font-size: 0.95rem;"><strong>Email:</strong> <code style="background: #fff; padding: 0.25rem 0.5rem; border-radius: 4px; font-family: monospace;">sarah@edoc.com</code></p>
                    <p style="margin: 0.5rem 0 0; font-size: 0.95rem;"><strong>Password:</strong> <code style="background: #fff; padding: 0.25rem 0.5rem; border-radius: 4px; font-family: monospace;">123</code></p>
                </div>

                <!-- Patient Demo -->
                <div style="background: #f5f5f5; padding: 1.5rem; border-left: 4px solid #e91e63; border-radius: 8px;">
                    <h4 style="margin-top: 0; color: #e91e63;">🧑‍⚕️ Patient</h4>
                    <p style="margin: 0.5rem 0; font-size: 0.95rem;"><strong>Email:</strong> <code style="background: #fff; padding: 0.25rem 0.5rem; border-radius: 4px; font-family: monospace;">jana@edoc.com</code></p>
                    <p style="margin: 0.5rem 0 0; font-size: 0.95rem;"><strong>Password:</strong> <code style="background: #fff; padding: 0.25rem 0.5rem; border-radius: 4px; font-family: monospace;">123</code></p>
                </div>

                <!-- Pharmacy Demo -->
                <div style="background: #f5f5f5; padding: 1.5rem; border-left: 4px solid #9c27b0; border-radius: 8px;">
                    <h4 style="margin-top: 0; color: #9c27b0;">💊 Pharmacy</h4>
                    <p style="margin: 0.5rem 0; font-size: 0.95rem;"><strong>Email:</strong> <code style="background: #fff; padding: 0.25rem 0.5rem; border-radius: 4px; font-family: monospace;">rajesh@hospital.com</code></p>
                    <p style="margin: 0.5rem 0 0; font-size: 0.95rem;"><strong>Password:</strong> <code style="background: #fff; padding: 0.25rem 0.5rem; border-radius: 4px; font-family: monospace;">password123</code></p>
                </div>
            </div>

            <p style="text-align: center; color: #666; font-size: 0.9rem; margin-top: 1.5rem; margin-bottom: 0;">💡 <strong>Tip:</strong> Click on any role below to login with demo credentials, or use your own account</p>
        </div>
    </div>

    <!-- Role Selection (hidden until Login clicked) -->
    <div id="roleSelection" style="text-align: center; margin-bottom: 3rem; display:none;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; max-width: 1200px; margin: 0 auto; padding: 0 2rem;">
            <!-- Book Appointment Button (NEW) -->
            <div class="role-card" onclick="window.location.href='registration/public_landing.php'" style="cursor: pointer; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3); transition: all 0.3s;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">🎯</div>
                <h3 style="margin: 0 0 0.5rem 0; color: white;">Book Appointment</h3>
                <p style="color: rgba(255,255,255,0.9); margin: 0; font-size: 0.9rem;">Online or Walk-In Registration</p>
            </div>

            <!-- Admin Button -->
            <div class="role-card" onclick="switchRole('admin')" style="cursor: pointer; background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: all 0.3s;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">👔</div>
                <h3 style="margin: 0 0 0.5rem 0; color: #333;">Administrator</h3>
                <p style="color: #666; margin: 0; font-size: 0.9rem;">System Management & Oversight</p>
            </div>

            <!-- Doctor Button -->
            <div class="role-card" onclick="switchRole('doctor')" style="cursor: pointer; background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: all 0.3s;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">👨‍⚕️</div>
                <h3 style="margin: 0 0 0.5rem 0; color: #333;">Doctor</h3>
                <p style="color: #666; margin: 0; font-size: 0.9rem;">Patient Care & Appointments</p>
            </div>

            <!-- Nurse Button -->
            <div class="role-card" onclick="switchRole('nurse')" style="cursor: pointer; background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: all 0.3s;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">🩺</div>
                <h3 style="margin: 0 0 0.5rem 0; color: #333;">Nurse</h3>
                <p style="color: #666; margin: 0; font-size: 0.9rem;">Patient Support & Tasks</p>
            </div>

            <!-- Patient Button -->
            <div class="role-card" onclick="switchRole('patient')" style="cursor: pointer; background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: all 0.3s;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">🧑‍⚕️</div>
                <h3 style="margin: 0 0 0.5rem 0; color: #333;">Patient</h3>
                <p style="color: #666; margin: 0; font-size: 0.9rem;">Health Records & Visits</p>
            </div>

            <!-- Pharmacy Button -->
            <div class="role-card" onclick="switchRole('pharmacy')" style="cursor: pointer; background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: all 0.3s;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">💊</div>
                <h3 style="margin: 0 0 0.5rem 0; color: #333;">Pharmacy</h3>
                <p style="color: #666; margin: 0; font-size: 0.9rem;">Prescription & Dispensing</p>
            </div>
        </div>
    </div>

    <!-- Login Container -->
    <div class="login-container" style="max-width: 500px; margin: 2rem auto; padding: 0 2rem;">
        <!-- Admin Login -->
        <div id="admin" class="role-login" style="display: none;">
            <div class="login-box">
                <h2>👔 Administrator Login</h2>
                <?php if ($loginError): ?><div class="alert alert-danger"><?php echo $loginError; ?></div><?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="login_role" value="admin">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="login_email" class="form-control" placeholder="admin@edoc.com" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="login_password" class="form-control" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary btn-block">Login as Admin</button>
                </form>
                <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem; color: #666;">Demo: admin@edoc.com / 123</p>
            </div>
        </div>

        <!-- Doctor Login -->
        <div id="doctor" class="role-login" style="display: none;">
            <div class="login-box">
                <h2>👨‍⚕️ Doctor Login</h2>
                <?php if ($loginError): ?><div class="alert alert-danger"><?php echo $loginError; ?></div><?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="login_role" value="doctor">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="login_email" class="form-control" placeholder="doctor@edoc.com" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="login_password" class="form-control" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary btn-block">Login as Doctor</button>
                </form>
                <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem; color: #666;">Demo: zara@edoc.com / 123</p>
            </div>
        </div>

        <!-- Nurse Login -->
        <div id="nurse" class="role-login" style="display: none;">
            <div class="login-box">
                <h2>🩺 Nurse Login</h2>
                <?php if ($loginError): ?><div class="alert alert-danger"><?php echo $loginError; ?></div><?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="login_role" value="nurse">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="login_email" class="form-control" placeholder="sarah@edoc.com" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="login_password" class="form-control" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary btn-block">Login as Nurse</button>
                </form>
                <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem; color: #666;">Demo: sarah@edoc.com / 123</p>
            </div>
        </div>

        <!-- Patient Login & Register -->
        <div id="patient" class="role-login" style="display: none;">
            <div class="login-box">
                <div class="login-tabs">
                    <button class="tab-button active" onclick="switchPatientTab('patient-login')">Login</button>
                    <button class="tab-button" onclick="switchPatientTab('patient-register')">Register</button>
                </div>

                <!-- Patient Login -->
                <div id="patient-login" class="tab-content active">
                    <h2>🧑‍⚕️ Patient Login</h2>
                    <?php if ($loginError): ?><div class="alert alert-danger"><?php echo $loginError; ?></div><?php endif; ?>
                    <form method="POST">
                        <input type="hidden" name="login_role" value="patient">
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="login_email" class="form-control" placeholder="patient@edoc.com" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="login_password" class="form-control" required>
                        </div>
                        <button type="submit" name="login" class="btn btn-primary btn-block">Login as Patient</button>
                    </form>
                    <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem; color: #666;">Demo: jana@edoc.com / 123</p>
                </div>

                <!-- Patient Register -->
                <div id="patient-register" class="tab-content">
                    <h2>Create Patient Account</h2>
                    <?php if ($signupError): ?>
                        <div class="alert alert-danger" style="padding: 1rem; background: #fee; color: #c33; border-left: 4px solid #c33; margin-bottom: 1rem; border-radius: 4px;">
                            ⚠️ <?php echo htmlspecialchars($signupError); ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST" id="signupForm">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="signup_name" class="form-control" placeholder="John Doe" required>
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="signup_email" class="form-control" placeholder="john@edoc.com" required>
                        </div>
                        <div class="form-group">
                            <label>Phone *</label>
                            <input type="tel" name="signup_phone" class="form-control" placeholder="1234567890" required>
                        </div>
                        <div class="form-group">
                            <label>Date of Birth *</label>
                            <input type="date" name="signup_dob" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Address *</label>
                            <textarea name="signup_address" class="form-control" rows="2" placeholder="Your residential address" required></textarea>
                        </div>
                        <div class="form-group">
                            <label>Password * (Minimum 6 characters)</label>
                            <input type="password" name="signup_password" id="signup_password" class="form-control" placeholder="Min. 6 characters" required oninput="updatePasswordStrength()">
                            <small id="password_strength" style="display: block; margin-top: 0.25rem; font-size: 0.85rem; color: #666;"></small>
                        </div>
                        <div class="form-group">
                            <label>Confirm Password *</label>
                            <input type="password" name="signup_confirm_password" id="signup_confirm_password" class="form-control" placeholder="Re-enter password" required oninput="updatePasswordMatch()">
                            <small id="password_match" style="display: block; margin-top: 0.25rem; font-size: 0.85rem; color: #666;"></small>
                        </div>
                        <button type="submit" name="signup" class="btn btn-primary btn-block">Create Account</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Pharmacy Login -->
        <div id="pharmacy" class="role-login" style="display: none;">
            <div class="login-box">
                <h2>💊 Pharmacy Staff Login</h2>
                <?php if ($loginError): ?><div class="alert alert-danger"><?php echo $loginError; ?></div><?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="login_role" value="pharmacy">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="login_email" class="form-control" placeholder="rajesh@hospital.com" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="login_password" class="form-control" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary btn-block">Login as Pharmacist</button>
                </form>
                <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem; color: #666;">Demo: rajesh@hospital.com / password123</p>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
        function showRoleSelection() {
            var el = document.getElementById('roleSelection');
            if (el) {
                el.style.display = 'block';
                el.scrollIntoView({behavior: 'smooth', block: 'start'});
            }
        }
        // Force page refresh on every load
        window.addEventListener('load', function() {
            if (!sessionStorage.getItem('pageRefreshed')) {
                sessionStorage.setItem('pageRefreshed', 'true');
                location.reload();
            }
        });
        
        function switchRole(role) {
            document.querySelectorAll('.role-login').forEach(el => el.style.display = 'none');
            document.getElementById(role).style.display = 'block';
            window.scrollTo(0, document.querySelector('.login-container').offsetTop - 100);
        }
        
        function switchPatientTab(tab) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-button').forEach(el => el.classList.remove('active'));
            document.getElementById(tab).classList.add('active');
            event.target.classList.add('active');
        }
        
        // Real-time password strength check
        function updatePasswordStrength() {
            const password = document.getElementById('signup_password').value;
            const strengthDisplay = document.getElementById('password_strength');
            const length = password.length;
            
            if (length === 0) {
                strengthDisplay.innerHTML = '';
            } else if (length < 6) {
                strengthDisplay.innerHTML = '❌ Too short: ' + length + ' characters (need 6+)';
                strengthDisplay.style.color = '#dc3545';
            } else if (length < 10) {
                strengthDisplay.innerHTML = '✅ Acceptable: ' + length + ' characters';
                strengthDisplay.style.color = '#28a745';
            } else {
                strengthDisplay.innerHTML = '✅ Strong: ' + length + ' characters';
                strengthDisplay.style.color = '#28a745';
            }
        }
        
        // Real-time password match check
        function updatePasswordMatch() {
            const password = document.getElementById('signup_password').value;
            const confirm = document.getElementById('signup_confirm_password').value;
            const matchDisplay = document.getElementById('password_match');
            
            if (confirm === '') {
                matchDisplay.innerHTML = '';
            } else if (password === confirm) {
                matchDisplay.innerHTML = '✅ Passwords match';
                matchDisplay.style.color = '#28a745';
            } else {
                matchDisplay.innerHTML = '❌ Passwords do not match';
                matchDisplay.style.color = '#dc3545';
            }
        }
        
        // Debug form submission
        document.addEventListener('DOMContentLoaded', function() {
            const signupForm = document.getElementById('signupForm');
            if (signupForm) {
                signupForm.addEventListener('submit', function(e) {
                    console.log('Signup form submitted!');
                    const formData = {
                        'signup_name': document.querySelector('input[name="signup_name"]').value,
                        'signup_email': document.querySelector('input[name="signup_email"]').value,
                        'signup_phone': document.querySelector('input[name="signup_phone"]').value
                    };
                    console.log('Form data:', formData);
                });
            }
        });
    </script>
</body>
</html>
