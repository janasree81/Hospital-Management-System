<?php
/**
 * HOSPITAL MANAGEMENT SYSTEM - AUTOMATED TEST DATA GENERATOR
 * This script automatically creates test data for all features
 */

include __DIR__ . '/system/config/connection.php';
/** @var mysqli $database */

$results = [];
$test_data_summary = [];

function addPatient($email, $name, $password, $phone, $doctor_id) {
    global $database, $results;
    
    // Check if exists
    $check = $database->query("SELECT pid FROM patient WHERE pemail = '$email'");
    if ($check->num_rows > 0) {
        return "exists";
    }
    
    $sql = "INSERT INTO patient (pemail, pname, ppassword, ptel, pnic, pdob, paddress, pstatus, psex, pmaritalstatus, poccupation, pbloodgroup, pheight, pweight) 
    VALUES ('$email', '$name', '$password', '$phone', 'NIC123', '1990-01-01', 'Test Address', 1, 'M', 'Single', 'Professional', 'O+', 5.9, 70)";
    
    if ($database->query($sql)) {
        $pid = $database->insert_id;
        $database->query("INSERT INTO webuser (email, usertype) VALUES ('$email', 'p')");
        return $pid;
    }
    return false;
}

function addDoctor($email, $name, $password, $specialty) {
    global $database;
    
    $check = $database->query("SELECT docid FROM doctor WHERE docemail = '$email'");
    if ($check->num_rows > 0) {
        $result = $check->fetch_assoc();
        return $result['docid'];
    }
    
    $sql = "INSERT INTO doctor (docemail, docname, docpassword, docnic, doctel, specialties, docstatus) 
    VALUES ('$email', '$name', '$password', 'DOCNIC123', '1234567890', $specialty, 1)";
    
    if ($database->query($sql)) {
        $docid = $database->insert_id;
        $database->query("INSERT INTO webuser (email, usertype) VALUES ('$email', 'd')");
        return $docid;
    }
    return false;
}

function addSchedule($docid, $date, $time) {
    global $database;
    
    $sql = "INSERT INTO schedule (docid, scheduledate, scheduletime, schedulestatus) 
    VALUES ($docid, '$date', '$time', 'Available')";
    
    if ($database->query($sql)) {
        return $database->insert_id;
    }
    return false;
}

function addAppointment($scheduleid, $pid, $date, $time) {
    global $database;
    
    $sql = "INSERT INTO appointment (scheduleid, pid, appodate, appotime, appstatus) 
    VALUES ($scheduleid, $pid, '$date', '$time', 'Pending')";
    
    if ($database->query($sql)) {
        return $database->insert_id;
    }
    return false;
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>HMS Test Data Generator</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        h1, h2 { color: #333; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; }
        pre { background: #f0f0f0; padding: 10px; border-radius: 5px; overflow-x: auto; }
        .section { background: white; padding: 20px; margin: 10px 0; border-radius: 5px; }
    </style>
</head>
<body>

<h1>🏥 HMS Test Data Generator</h1>

<div class="section">
    <h2>📝 Generating Test Data...</h2>
    
    <?php
    
    // ===== GENERATE TEST PATIENTS =====
    echo "<h3>1️⃣ Adding Test Patients</h3>";
    
    $test_patients = [
        ['p1@test.com', 'Test Patient 1', 'pass123', '1234567890'],
        ['p2@test.com', 'Test Patient 2', 'pass123', '0987654321'],
        ['p3@test.com', 'Test Patient 3', 'pass123', '5555555555'],
        ['p4@test.com', 'Test Patient 4', 'pass123', '4444444444'],
        ['p5@test.com', 'Test Patient 5', 'pass123', '3333333333'],
    ];
    
    $patient_ids = [];
    foreach ($test_patients as $patient) {
        $result = addPatient($patient[0], $patient[1], $patient[2], $patient[3], 1);
        if ($result === 'exists') {
            echo "<p><span class='info'>⏭️  Patient {$patient[1]} already exists</span></p>";
            // Get ID
            $check = $database->query("SELECT pid FROM patient WHERE pemail = '{$patient[0]}'");
            $row = $check->fetch_assoc();
            $patient_ids[] = $row['pid'];
        } elseif ($result) {
            echo "<p><span class='success'>✅ Created {$patient[1]} (ID: $result)</span></p>";
            $patient_ids[] = $result;
        } else {
            echo "<p><span class='error'>❌ Failed to create {$patient[1]}</span></p>";
        }
    }
    
    // ===== GENERATE TEST DOCTORS =====
    echo "<h3>2️⃣ Adding Test Doctors</h3>";
    
    $test_doctors = [
        ['dr1@test.com', 'Dr. Ahmed Hassan', 'pass123', 1],  // General Practitioner
        ['dr2@test.com', 'Dr. Fatima Khan', 'pass123', 2],   // Cardiology
        ['dr3@test.com', 'Dr. Muhammad Ali', 'pass123', 3],  // Neurology
    ];
    
    $doctor_ids = [];
    foreach ($test_doctors as $doctor) {
        $result = addDoctor($doctor[0], $doctor[1], $doctor[2], $doctor[3]);
        if ($result) {
            echo "<p><span class='success'>✅ Created {$doctor[1]} (ID: $result)</span></p>";
            $doctor_ids[] = $result;
        }
    }
    
    // ===== GENERATE TEST SCHEDULES =====
    echo "<h3>3️⃣ Creating Doctor Schedules</h3>";
    
    $schedule_ids = [];
    foreach ($doctor_ids as $docid) {
        for ($i = 0; $i < 3; $i++) {
            $date = date('Y-m-d', strtotime("+$i days"));
            $time = "09:00";
            $result = addSchedule($docid, $date, $time);
            if ($result) {
                $schedule_ids[] = $result;
                echo "<p><span class='success'>✅ Created schedule for Dr ID $docid on $date</span></p>";
            }
        }
    }
    
    // ===== GENERATE TEST APPOINTMENTS =====
    echo "<h3>4️⃣ Creating Appointments</h3>";
    
    $appt_count = 0;
    foreach ($patient_ids as $pid) {
        if (isset($schedule_ids[$appt_count])) {
            $scheduleid = $schedule_ids[$appt_count];
            $date = date('Y-m-d', strtotime("+0 days"));
            $time = "09:30";
            $result = addAppointment($scheduleid, $pid, $date, $time);
            if ($result) {
                echo "<p><span class='success'>✅ Created appointment (ID: $result) for Patient $pid</span></p>";
            }
            $appt_count++;
        }
    }
    
    // ===== TEST COMPLAINTS =====
    echo "<h3>5️⃣ Adding Test Complaints</h3>";
    
    if (!empty($patient_ids)) {
        $patient_id = $patient_ids[0];
        $complaint_sql = "INSERT INTO complaints (patient_id, complaint_text, complaint_type, complaint_date, status) 
        VALUES ($patient_id, 'Test complaint for verification', 'Service Quality', NOW(), 'Open')";
        
        if ($database->query($complaint_sql)) {
            echo "<p><span class='success'>✅ Created test complaint</span></p>";
        } else {
            echo "<p><span class='info'>ℹ️ Complaints table might have constraints</span></p>";
        }
    }
    
    // ===== COUNTER SYSTEM TEST =====
    echo "<h3>6️⃣ Verifying Counter System</h3>";
    
    $counter_check = $database->query("SELECT COUNT(*) as count FROM hospital_counters");
    $counter_count = $counter_check->fetch_assoc()['count'];
    echo "<p><span class='success'>✅ Hospital Counters: $counter_count/5</span></p>";
    
    // ===== DISPLAY SUMMARY =====
    echo "<h3>📊 Test Data Summary</h3>";
    echo "<pre>";
    
    $summary = [];
    $summary['Active Patients'] = $database->query("SELECT COUNT(*) as c FROM patient WHERE pstatus=1")->fetch_assoc()['c'];
    $summary['Active Doctors'] = $database->query("SELECT COUNT(*) as c FROM doctor WHERE docstatus=1")->fetch_assoc()['c'];
    $summary['Appointments'] = $database->query("SELECT COUNT(*) as c FROM appointment")->fetch_assoc()['c'];
    $summary['Schedules'] = $database->query("SELECT COUNT(*) as c FROM schedule")->fetch_assoc()['c'];
    $summary['Counters'] = $database->query("SELECT COUNT(*) as c FROM hospital_counters")->fetch_assoc()['c'];
    $summary['Complaints'] = $database->query("SELECT COUNT(*) as c FROM complaints")->fetch_assoc()['c'];
    
    foreach ($summary as $label => $count) {
        echo sprintf("%-20s : %d\n", $label, $count);
    }
    
    echo "</pre>";
    
    echo "<h3>✅ Test Data Generation Complete!</h3>";
    echo "<p><a href='feature-test.php' style='background: #0066cc; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>→ Run Feature Diagnostic Tests</a></p>";
    
    ?>
</div>

</body>
</html>
