<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$message = '';

// Add Patient and create appointment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_patient'])) {
    // Collect and escape all input
    $email = $database->real_escape_string(trim($_POST['pat_email']));
    $name = $database->real_escape_string(trim($_POST['pat_name']));
    $password = $database->real_escape_string(trim($_POST['pat_password']));
    $phone = $database->real_escape_string(trim($_POST['pat_phone']));
    $nic = $database->real_escape_string(trim($_POST['pat_nic']));
    $dob = $database->real_escape_string($_POST['pat_dob']);
    $address = $database->real_escape_string(trim($_POST['pat_address']));
    $docid = (int)$_POST['assigned_doctor'];
    $reason_of_visit = $database->real_escape_string(trim($_POST['reason_of_visit']));
    
    $sex = $database->real_escape_string($_POST['pat_sex']);
    $maritalstatus = $database->real_escape_string($_POST['pat_maritalstatus']);
    $occupation = $database->real_escape_string(trim($_POST['pat_occupation']));
    $emergencyname = $database->real_escape_string(trim($_POST['pat_emergencyname']));
    $emergencyrelation = $database->real_escape_string($_POST['pat_emergencyrelation']);
    $emergencyphone = $database->real_escape_string(trim($_POST['pat_emergencyphone']));
    $medicalhistory = $database->real_escape_string(trim($_POST['pat_medicalhistory']));
    $surgicalhistory = $database->real_escape_string(trim($_POST['pat_surgicalhistory']));
    $allergies = $database->real_escape_string(trim($_POST['pat_allergies']));
    $medications = $database->real_escape_string(trim($_POST['pat_medications']));
    $smoking = $database->real_escape_string($_POST['pat_smoking']);
    $alcohol = $database->real_escape_string($_POST['pat_alcohol']);
    $bloodgroup = $database->real_escape_string($_POST['pat_bloodgroup']);
    $height = (float)($_POST['pat_height'] ?? 0);
    $weight = (float)($_POST['pat_weight'] ?? 0);
    $insuranceprovider = $database->real_escape_string(trim($_POST['pat_insuranceprovider']));
    $policynumber = $database->real_escape_string(trim($_POST['pat_policynumber']));
    $guarantorname = $database->real_escape_string(trim($_POST['pat_guarantorname']));
    $guarantorrelation = $database->real_escape_string($_POST['pat_guarantorrelation']);
    $guarantorphone = $database->real_escape_string(trim($_POST['pat_guarantorphone']));
    
    // Check if email exists
    $check_email = $database->query("SELECT pid FROM patient WHERE pemail = '$email'");
    
    if ($check_email->num_rows == 0) {
        // Insert patient - using direct values
        $insert_sql = "INSERT INTO patient (pemail, pname, ppassword, ptel, pnic, pdob, paddress, pstatus, psex, pmaritalstatus, poccupation, pemergencyname, pemergencyrelation, pemergencyphone, pmedicalhistory, psurgicalhistory, pallergies, pmedications, psmoking, palcohol, pbloodgroup, pheight, pweight, pinsuranceprovider, ppolicynumber, pguarantorname, pguarantorrelation, pguarantorphone) 
        VALUES ('$email', '$name', '$password', '$phone', '$nic', '$dob', '$address', 1, '$sex', '$maritalstatus', '$occupation', '$emergencyname', '$emergencyrelation', '$emergencyphone', '$medicalhistory', '$surgicalhistory', '$allergies', '$medications', '$smoking', '$alcohol', '$bloodgroup', $height, $weight, '$insuranceprovider', '$policynumber', '$guarantorname', '$guarantorrelation', '$guarantorphone')";
        
        if ($database->query($insert_sql)) {
            $patient_id = $database->insert_id;
            
            // Create webuser for login
            $database->query("INSERT INTO webuser (email, usertype) VALUES ('$email', 'p')");
            
            // Get doctor's latest schedule
            $schedule_result = $database->query("SELECT scheduleid, scheduledate, scheduletime FROM schedule WHERE docid = $docid ORDER BY scheduledate DESC LIMIT 1");
            
            if ($schedule_result->num_rows > 0) {
                $schedule = $schedule_result->fetch_assoc();
                $scheduleid = $schedule['scheduleid'];
                $appointment_date = $schedule['scheduledate'];
                $appointment_time = $schedule['scheduletime'];
                
                // Create appointment
                $database->query("INSERT INTO appointment (scheduleid, pid, appodate, appotime, appstatus) VALUES ($scheduleid, $patient_id, '$appointment_date', '$appointment_time', 'Pending')");
            }
            
            $message = '<div class="alert alert-success">??? Patient added successfully and assigned to doctor!</div>';
        } else {
            $message = '<div class="alert alert-danger">??? Error adding patient: ' . $database->error . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">??? Email already exists!</div>';
    }
}

// Get all doctors for dropdown
$doctors_result = $database->query("SELECT docid, docname FROM doctor WHERE docstatus = 1 ORDER BY docname");

// Get all patients with their assigned doctors
$patients_query = "
    SELECT DISTINCT p.*, d.docname as assigned_doctor
    FROM patient p 
    LEFT JOIN appointment a ON p.pid = a.pid 
    LEFT JOIN schedule s ON a.scheduleid = s.scheduleid
    LEFT JOIN doctor d ON s.docid = d.docid
    ORDER BY p.pid DESC
";
$patients_result = $database->query($patients_query);

if (!$patients_result) {
    die("Query error: " . $database->error);
}

// Reload doctors for the form (since it was used in the loop above)
$doctors_result = $database->query("SELECT docid, docname FROM doctor WHERE docstatus = 1 ORDER BY docname");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Patients - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">???? HMS Admin</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Doctors</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="appointments.php">Appointments</a></li>
        </ul>
        <div class="navbar-user">
            <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php">???? Dashboard</a></li>
            <li><a href="doctors.php">????????????? Manage Doctors</a></li>
            <li><a href="patients.php" class="active">???? Manage Patients</a></li>
            <li><a href="appointments.php">???? Appointments</a></li>
            <li><a href="schedules.php">??? Schedules</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h1>Manage Patients</h1>
            <button class="btn btn-primary" onclick="openModal('addPatientModal')">??? Add New Patient</button>
        </div>

        <?php echo $message; ?>

        <!-- Patients Table -->
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Assigned Doctor</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($patients_result->num_rows > 0) {
                            while ($patient = $patients_result->fetch_assoc()) {
                                $status = $patient['pstatus'] == 1 ? '<span class="badge success">Active</span>' : '<span class="badge danger">Inactive</span>';
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($patient['pname']) . "</td>";
                                echo "<td>" . htmlspecialchars($patient['pemail']) . "</td>";
                                echo "<td>" . htmlspecialchars($patient['ptel']) . "</td>";
                                echo "<td>" . htmlspecialchars($patient['assigned_doctor'] ?? 'N/A') . "</td>";
                                echo "<td>" . $status . "</td>";
                                echo "<td>";
                                echo "<a href='edit_patient.php?id=" . $patient['pid'] . "' class='btn btn-sm btn-info'>Edit</a> ";
                                echo "<a href='delete_patient.php?id=" . $patient['pid'] . "' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure?')\">Delete</a>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center'>No patients found</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Patient Modal -->
    <div id="addPatientModal" class="modal">
        <div class="modal-content" style="width: 700px; max-height: 90vh; overflow-y: auto;">
            <div class="modal-header">
                <h2>Add New Patient - Comprehensive Form</h2>
                <button class="modal-close" onclick="closeModal('addPatientModal')">&times;</button>
            </div>
            <form method="POST">
                <!-- 1. DEMOGRAPHICS SECTION -->
                <fieldset style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 5px;">
                    <legend style="font-weight: bold; font-size: 1.1rem; padding: 0 10px;">???? Demographics</legend>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="pat_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Email Address *</label>
                            <input type="email" name="pat_email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Date of Birth *</label>
                            <input type="date" name="pat_dob" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Gender/Sex *</label>
                            <select name="pat_sex" class="form-control" required>
                                <option value="">-- Select --</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>NIC/ID *</label>
                            <input type="text" name="pat_nic" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Marital Status</label>
                            <select name="pat_maritalstatus" class="form-control">
                                <option value="">-- Select --</option>
                                <option value="Single">Single</option>
                                <option value="Married">Married</option>
                                <option value="Divorced">Divorced</option>
                                <option value="Widowed">Widowed</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Occupation</label>
                        <input type="text" name="pat_occupation" class="form-control" placeholder="e.g., Software Engineer, Teacher">
                    </div>
                </fieldset>

                <!-- 2. CONTACT & ADDRESS SECTION -->
                <fieldset style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 5px;">
                    <legend style="font-weight: bold; font-size: 1.1rem; padding: 0 10px;">???? Contact & Address</legend>
                    
                    <div class="form-group">
                        <label>Address *</label>
                        <textarea name="pat_address" class="form-control" rows="2" required></textarea>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Phone Number *</label>
                            <input type="tel" name="pat_phone" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Password *</label>
                            <input type="password" name="pat_password" class="form-control" required>
                        </div>
                    </div>
                </fieldset>

                <!-- 3. EMERGENCY CONTACT SECTION -->
                <fieldset style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 5px;">
                    <legend style="font-weight: bold; font-size: 1.1rem; padding: 0 10px;">???? Emergency Contact</legend>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Emergency Contact Name</label>
                            <input type="text" name="pat_emergencyname" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Relationship</label>
                            <select name="pat_emergencyrelation" class="form-control">
                                <option value="">-- Select --</option>
                                <option value="Spouse">Spouse</option>
                                <option value="Parent">Parent</option>
                                <option value="Child">Child</option>
                                <option value="Sibling">Sibling</option>
                                <option value="Friend">Friend</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Emergency Contact Phone</label>
                            <input type="tel" name="pat_emergencyphone" class="form-control">
                        </div>
                    </div>
                </fieldset>

                <!-- 4. MEDICAL HISTORY SECTION -->
                <fieldset style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 5px;">
                    <legend style="font-weight: bold; font-size: 1.1rem; padding: 0 10px;">???? Medical History</legend>
                    
                    <div class="form-group">
                        <label>Previous Medical Conditions (Chronic diseases, ongoing treatments)</label>
                        <textarea name="pat_medicalhistory" class="form-control" rows="2" placeholder="e.g., Diabetes Type 2, Hypertension"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Surgical History (Past operations and dates)</label>
                        <textarea name="pat_surgicalhistory" class="form-control" rows="2" placeholder="e.g., Appendectomy (2015), Knee Surgery (2020)"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Allergies (Medications, Food, Latex)</label>
                        <textarea name="pat_allergies" class="form-control" rows="2" placeholder="e.g., Penicillin, Shellfish, Latex"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Current Medications (with dosages)</label>
                        <textarea name="pat_medications" class="form-control" rows="2" placeholder="e.g., Metformin 500mg twice daily, Lisinopril 10mg once daily"></textarea>
                    </div>
                </fieldset>

                <!-- 5. LIFESTYLE & BIOMETRICS SECTION -->
                <fieldset style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 5px;">
                    <legend style="font-weight: bold; font-size: 1.1rem; padding: 0 10px;">???? Lifestyle & Biometrics</legend>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Smoking Status</label>
                            <select name="pat_smoking" class="form-control">
                                <option value="">-- Select --</option>
                                <option value="Never">Never</option>
                                <option value="Former">Former</option>
                                <option value="Current">Current</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Alcohol Consumption</label>
                            <select name="pat_alcohol" class="form-control">
                                <option value="">-- Select --</option>
                                <option value="None">None</option>
                                <option value="Moderate">Moderate</option>
                                <option value="Regular">Regular</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Blood Group</label>
                            <select name="pat_bloodgroup" class="form-control">
                                <option value="">-- Select --</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Height (cm)</label>
                            <input type="number" name="pat_height" class="form-control" step="0.1" min="50" max="250">
                        </div>
                        <div class="form-group">
                            <label>Weight (kg)</label>
                            <input type="number" name="pat_weight" class="form-control" step="0.1" min="20" max="500">
                        </div>
                    </div>
                </fieldset>

                <!-- 6. INSURANCE & BILLING SECTION -->
                <fieldset style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 5px;">
                    <legend style="font-weight: bold; font-size: 1.1rem; padding: 0 10px;">???? Insurance & Billing</legend>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Insurance Provider</label>
                            <input type="text" name="pat_insuranceprovider" class="form-control" placeholder="e.g., Blue Cross">
                        </div>
                        <div class="form-group">
                            <label>Policy Number</label>
                            <input type="text" name="pat_policynumber" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Guarantor Name (Bill Payer)</label>
                            <input type="text" name="pat_guarantorname" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Guarantor Relationship</label>
                            <select name="pat_guarantorrelation" class="form-control">
                                <option value="">-- Select --</option>
                                <option value="Self">Self</option>
                                <option value="Spouse">Spouse</option>
                                <option value="Parent">Parent</option>
                                <option value="Child">Child</option>
                                <option value="Employer">Employer</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Guarantor Phone</label>
                            <input type="tel" name="pat_guarantorphone" class="form-control">
                        </div>
                    </div>
                </fieldset>

                <!-- 7. CLINICAL INTAKE SECTION -->
                <fieldset style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 5px;">
                    <legend style="font-weight: bold; font-size: 1.1rem; padding: 0 10px;">???? Clinical Intake</legend>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Assign to Doctor *</label>
                            <select name="assigned_doctor" class="form-control" required>
                                <option value="">-- Select a Doctor --</option>
                                <?php
                                if ($doctors_result->num_rows > 0) {
                                    while ($doctor = $doctors_result->fetch_assoc()) {
                                        echo "<option value='" . $doctor['docid'] . "'>" . htmlspecialchars($doctor['docname']) . "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Reason for Visit / Chief Complaint *</label>
                        <textarea name="reason_of_visit" class="form-control" rows="2" placeholder="e.g., Chest pain, Fever, Routine checkup, Back pain" required></textarea>
                    </div>
                </fieldset>

                <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addPatientModal')">Cancel</button>
                    <button type="submit" name="add_patient" class="btn btn-primary">Add Patient</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .badge.success { background-color: #c8e6c9; color: #1b5e20; }
        .badge.danger { background-color: #ffcdd2; color: #b71c1c; }
        
        .modal-content {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 0;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #007bff;
            padding: 20px;
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .modal-close {
            font-size: 28px;
            font-weight: bold;
            color: white;
            cursor: pointer;
            border: none;
            background: none;
        }
        
        .modal-close:hover {
            color: #ffcccc;
        }
        
        form {
            padding: 20px;
        }
        
        fieldset {
            background-color: #f9f9f9;
        }
        
        legend {
            color: #333;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
            font-family: inherit;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
            background-color: #f0f8ff;
        }
        
        .btn-block {
            width: 100%;
        }
    </style>

    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('show');
        }
        function closeModal(id) {
            document.getElementById(id).classList.remove('show');
        }
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
    </script>
</body>
</html>


