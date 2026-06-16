<?php
include 'system/config/connection.php';

echo "=== Database Check ===\n\n";

// Check patients
$result = $database->query("SELECT COUNT(*) as count FROM patient");
if ($result) {
    $row = $result->fetch_assoc();
    echo "✓ Total Patients: " . $row["count"] . "\n";
} else {
    echo "✗ Patient table error: " . $database->error . "\n";
}

// Check counters
$result2 = $database->query("SELECT COUNT(*) as count FROM hospital_counters");
if ($result2) {
    $row2 = $result2->fetch_assoc();
    echo "✓ Total Counters: " . $row2["count"] . "\n";
} else {
    echo "✗ Counter table error: " . $database->error . "\n";
}

// Check counter allocations
$result3 = $database->query("SELECT COUNT(*) as count FROM counter_allocations");
if ($result3) {
    $row3 = $result3->fetch_assoc();
    echo "✓ Total Allocations: " . $row3["count"] . "\n";
} else {
    echo "✗ Allocation table error: " . $database->error . "\n";
}

echo "\n=== Done ===\n";
?>
