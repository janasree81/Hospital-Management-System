<?php
/**
 * Counter System - DIRECT INITIALIZATION
 * This script directly creates tables and initializes the counter system
 * No session check - direct execution
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

include __DIR__ . '/config/connection.php';
/** @var mysqli $database */

if (!$database) {
    die("Database connection failed!");
}

echo "<h1>🏥 Counter System Initialization</h1>";

// ===========================================
// STEP 1: CREATE HOSPITAL_COUNTERS TABLE
// ===========================================

echo "<h3>Step 1: Creating hospital_counters table...</h3>";

$sql = "CREATE TABLE IF NOT EXISTS hospital_counters (
    counter_id INT PRIMARY KEY AUTO_INCREMENT,
    counter_name VARCHAR(50) NOT NULL UNIQUE,
    counter_number INT NOT NULL,
    location VARCHAR(100),
    capacity INT DEFAULT 10,
    status ENUM('active', 'inactive', 'maintenance') DEFAULT 'active',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_counter_number (counter_number)
)";

if ($database->query($sql)) {
    echo "✅ hospital_counters table created successfully<br>";
} else {
    echo "❌ Error creating hospital_counters: " . $database->error . "<br>";
}

// ===========================================
// STEP 2: CREATE COUNTER_ALLOCATIONS TABLE
// ===========================================

echo "<h3>Step 2: Creating counter_allocations table...</h3>";

$sql = "CREATE TABLE IF NOT EXISTS counter_allocations (
    allocation_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    counter_id INT NOT NULL,
    queue_number INT NOT NULL,
    arrival_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    assigned_time TIMESTAMP NULL DEFAULT NULL,
    check_in_time TIMESTAMP NULL DEFAULT NULL,
    called_time TIMESTAMP NULL DEFAULT NULL,
    completed_time TIMESTAMP NULL DEFAULT NULL,
    status ENUM('waiting', 'called', 'in_service', 'completed', 'no_show') DEFAULT 'waiting',
    notes TEXT,
    assigned_by_admin_id INT,
    INDEX idx_status (status),
    INDEX idx_counter_id (counter_id),
    INDEX idx_patient_id (patient_id),
    INDEX idx_assigned_date (assigned_time)
)";

if ($database->query($sql)) {
    echo "✅ counter_allocations table created successfully<br>";
} else {
    echo "❌ Error creating counter_allocations: " . $database->error . "<br>";
}

// ===========================================
// STEP 3: CREATE COUNTER_SERVICE_HISTORY TABLE
// ===========================================

echo "<h3>Step 3: Creating counter_service_history table...</h3>";

$sql = "CREATE TABLE IF NOT EXISTS counter_service_history (
    history_id INT PRIMARY KEY AUTO_INCREMENT,
    allocation_id INT,
    patient_id INT NOT NULL,
    counter_id INT NOT NULL,
    queue_number INT,
    arrival_time TIMESTAMP NULL DEFAULT NULL,
    assigned_time TIMESTAMP NULL DEFAULT NULL,
    service_start_time TIMESTAMP NULL DEFAULT NULL,
    service_end_time TIMESTAMP NULL DEFAULT NULL,
    service_duration INT COMMENT 'Duration in seconds',
    status VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_counter_id (counter_id),
    INDEX idx_patient_id (patient_id),
    INDEX idx_created_date (created_at)
)";

if ($database->query($sql)) {
    echo "✅ counter_service_history table created successfully<br>";
} else {
    echo "❌ Error creating counter_service_history: " . $database->error . "<br>";
}

// ===========================================
// STEP 4: INITIALIZE 5 COUNTERS
// ===========================================

echo "<h3>Step 4: Initializing 5 counters...</h3>";

$check = $database->query("SELECT COUNT(*) as c FROM hospital_counters");
$existing_count = $check->fetch_assoc()['c'];

if ($existing_count == 0) {
    $counters = [
        ['Counter 1 - Admission', 1, 'Main Entrance', 'Patient admission and check-in'],
        ['Counter 2 - Registration', 2, 'Ground Floor - Left', 'Patient registration'],
        ['Counter 3 - Billing', 3, 'Ground Floor - Right', 'Billing and payment'],
        ['Counter 4 - Pharmacy', 4, 'Pharmacy Area', 'Medication dispensing'],
        ['Counter 5 - Consultation', 5, 'First Floor OPD', 'Doctor consultation']
    ];

    $stmt = $database->prepare("INSERT INTO hospital_counters (counter_name, counter_number, location, description) VALUES (?, ?, ?, ?)");

    foreach ($counters as $counter) {
        $stmt->bind_param("siss", $counter[0], $counter[1], $counter[2], $counter[3]);
        if ($stmt->execute()) {
            echo "✅ " . $counter[0] . " created<br>";
        } else {
            echo "❌ Failed to create " . $counter[0] . ": " . $database->error . "<br>";
        }
    }

    $stmt->close();
} else {
    echo "ℹ️ Counters already initialized ($existing_count found)<br>";
}

// ===========================================
// STEP 5: VERIFICATION
// ===========================================

echo "<h3>Step 5: Verifying installation...</h3>";

$tables_check = $database->query("SELECT COUNT(*) as c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()");
$total_tables = $tables_check->fetch_assoc()['c'];

echo "✅ Total tables in database: " . $total_tables . "<br>";

$counters_check = $database->query("SELECT COUNT(*) as c FROM hospital_counters");
$total_counters = $counters_check->fetch_assoc()['c'];

echo "✅ Total counters initialized: " . $total_counters . "<br>";

echo "<h3 style='color: green;'>✅ COUNTER SYSTEM INITIALIZATION COMPLETE!</h3>";

echo "<h4>Next Steps:</h4>";
echo "<ul>";
echo "<li><a href='modules/admin/admission_desk.php' style='font-weight: bold; color: blue;'>🎫 Open Admission Desk</a></li>";
echo "<li><a href='modules/admin/counter_display_terminal.php' style='font-weight: bold; color: blue;'>📺 Open Display Terminal</a></li>";
echo "<li><a href='modules/admin/dashboard.php' style='font-weight: bold; color: blue;'>📊 Back to Dashboard</a></li>";
echo "</ul>";

?>
