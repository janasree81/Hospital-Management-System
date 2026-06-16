<?php
// Quick test to check if counter tables exist
include 'system/config/connection.php';
/** @var mysqli $database */

echo "<h2>Testing Counter System Tables</h2>";

// Check if hospital_counters table exists
$result = $database->query("SHOW TABLES LIKE 'hospital_counters'");
if ($result && $result->num_rows > 0) {
    echo "✓ hospital_counters table EXISTS<br>";
    $count = $database->query("SELECT COUNT(*) as c FROM hospital_counters")->fetch_assoc()['c'];
    echo "  - Contains $count counters<br>";
} else {
    echo "✗ hospital_counters table NOT FOUND<br>";
}

// Check if counter_allocations table exists
$result = $database->query("SHOW TABLES LIKE 'counter_allocations'");
if ($result && $result->num_rows > 0) {
    echo "✓ counter_allocations table EXISTS<br>";
} else {
    echo "✗ counter_allocations table NOT FOUND<br>";
}

// Check if counter_service_history table exists
$result = $database->query("SHOW TABLES LIKE 'counter_service_history'");
if ($result && $result->num_rows > 0) {
    echo "✓ counter_service_history table EXISTS<br>";
} else {
    echo "✗ counter_service_history table NOT FOUND<br>";
}

echo "<br><strong>Connection Test:</strong><br>";
echo "Database: " . (isset($database) ? "CONNECTED" : "FAILED") . "<br>";
?>
