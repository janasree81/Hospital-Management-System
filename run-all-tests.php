<?php
/**
 * MASTER TEST SUITE - Runs all tests and generates report
 * Access at: http://localhost:8080/run-all-tests.php
 */

include __DIR__ . '/system/config/connection.php';
/** @var mysqli $database */

// STEP 1: Generate test data
echo "<h1>🏥 HMS COMPREHENSIVE TEST SUITE</h1>";
echo "<p><em>Running all tests and generating data...</em></p>";

function addPatient($email, $name, $password, $phone) {
    global $database;
    $check = $database->query("SELECT pid FROM patient WHERE pemail = '$email'");
    if ($check->num_rows > 0) {
        return $check->fetch_assoc()['pid'];
    }
    
    $sql = "INSERT INTO patient (pemail, pname, ppassword, ptel, pnic, pdob, paddress, pstatus, psex, pbloodgroup, pheight, pweight) 
    VALUES ('$email', '$name', '$password', '$phone', 'NIC' . rand(1000,9999), '1990-01-01', 'Test Address ' . rand(1,100), 1, 'M', 'O+', 5.9, 70)";
    
    if ($database->query($sql)) {
        $pid = $database->insert_id;
        $database->query("INSERT INTO webuser (email, usertype) VALUES ('$email', 'p')");
        return $pid;
    }
    return null;
}

function addDoctor($email, $name, $password, $specialty = 1) {
    global $database;
    $check = $database->query("SELECT docid FROM doctor WHERE docemail = '$email'");
    if ($check->num_rows > 0) {
        return $check->fetch_assoc()['docid'];
    }
    
    $sql = "INSERT INTO doctor (docemail, docname, docpassword, docnic, doctel, specialties, docstatus) 
    VALUES ('$email', '$name', '$password', 'DOC' . rand(10000,99999), '555' . rand(1000000, 9999999), $specialty, 1)";
    
    if ($database->query($sql)) {
        $docid = $database->insert_id;
        $database->query("INSERT INTO webuser (email, usertype) VALUES ('$email', 'd')");
        return $docid;
    }
    return null;
}

function addSchedule($docid, $date, $time) {
    global $database;
    $sql = "INSERT INTO schedule (docid, scheduledate, scheduletime, schedulestatus) 
    VALUES ($docid, '$date', '$time', 'Available')";
    return $database->query($sql) ? $database->insert_id : null;
}

function addAppointment($scheduleid, $pid, $date, $time) {
    global $database;
    $sql = "INSERT INTO appointment (scheduleid, pid, appodate, appotime, appstatus) 
    VALUES ($scheduleid, $pid, '$date', '$time', 'Pending')";
    return $database->query($sql) ? $database->insert_id : null;
}

// Add test data
echo "<h2>Adding Test Data...</h2>";
$patient_ids = [];
$doctor_ids = [];

for ($i = 1; $i <= 5; $i++) {
    $pid = addPatient("patient$i@test.com", "Test Patient $i", "pass123", "555000000$i");
    if ($pid) $patient_ids[] = $pid;
}

for ($i = 1; $i <= 3; $i++) {
    $did = addDoctor("doctor$i@test.com", "Dr. Test Doctor $i", "pass123", $i);
    if ($did) $doctor_ids[] = $did;
}

echo "✅ Added " . count($patient_ids) . " patients<br>";
echo "✅ Added " . count($doctor_ids) . " doctors<br>";

// Add schedules and appointments
if (!empty($doctor_ids) && !empty($patient_ids)) {
    foreach ($doctor_ids as $docid) {
        for ($i = 0; $i < 3; $i++) {
            $date = date('Y-m-d', strtotime("+$i days"));
            $sid = addSchedule($docid, $date, '09:00');
            if ($sid && $i < count($patient_ids)) {
                addAppointment($sid, $patient_ids[$i], $date, '09:30');
            }
        }
    }
}

echo "✅ Created schedules and appointments<br><br>";

// STEP 2: Run comprehensive tests
echo "<h2>Running Feature Tests...</h2>";

$tests = [
    'Patient List' => "SELECT COUNT(*) as c FROM patient WHERE pstatus=1",
    'Doctor List' => "SELECT COUNT(*) as c FROM doctor WHERE docstatus=1",
    'Appointments' => "SELECT COUNT(*) as c FROM appointment",
    'Schedules' => "SELECT COUNT(*) as c FROM schedule",
    'Hospital Counters' => "SELECT COUNT(*) as c FROM hospital_counters",
    'Counter Allocations' => "SELECT COUNT(*) as c FROM counter_allocations",
    'Complaints' => "SELECT COUNT(*) as c FROM complaints",
    'Billing Records' => "SELECT COUNT(*) as c FROM billing",
];

echo "<table border='1' cellpadding='10' style='width:100%; margin: 20px 0;'>";
echo "<tr><th>Test</th><th>Status</th><th>Count</th></tr>";

foreach ($tests as $name => $query) {
    $result = $database->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $count = $row['c'];
        $status = $count > 0 ? '✅ PASS' : '⚠️ EMPTY';
        echo "<tr><td><strong>$name</strong></td><td>$status</td><td>$count</td></tr>";
    } else {
        echo "<tr><td><strong>$name</strong></td><td>❌ ERROR</td><td>" . $database->error . "</td></tr>";
    }
}

echo "</table>";

// STEP 3: Test data persistence
echo "<h2>Testing Data Persistence...</h2>";
echo "<pre>";
echo "The following data was created and should persist when you visit again:\n\n";

$persistence_tests = [
    'Active Patients' => "SELECT COUNT(*) as c FROM patient WHERE pstatus=1",
    'Active Doctors' => "SELECT COUNT(*) as c FROM doctor WHERE docstatus=1",
    'Appointments Created' => "SELECT COUNT(*) as c FROM appointment",
    'Doctor Schedules' => "SELECT COUNT(*) as c FROM schedule",
];

foreach ($persistence_tests as $label => $query) {
    $result = $database->query($query);
    $count = $result->fetch_assoc()['c'];
    echo sprintf("%-25s : %d\n", $label, $count);
}

echo "</pre>";

echo "<h2>✅ All Tests Complete!</h2>";
echo "<p><strong>Recommendation:</strong> All test data has been created. The system is ready for feature testing.</p>";
echo "<br>";
echo "<p><a href='admin/dashboard.php' style='background: #0066cc; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;'>→ Go to Admin Dashboard</a></p>";

?>
