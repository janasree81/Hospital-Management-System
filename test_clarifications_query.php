<?php
// Quick test to verify clarifications are retrievable for doctor_id = 5
require 'config/database.php';

$docid = 5; // Dr. Priya Sharma's ID

echo "<h3>Testing Clarifications Query for Doctor ID: $docid</h3>";

// Test 1: Count query
$count_query = "SELECT COUNT(*) as pending_count FROM prescription_clarifications WHERE doctor_id = $docid AND status = 'pending'";
$count_result = $database->query($count_query);
$pending_count = 0;
if ($count_result && ($row = $count_result->fetch_assoc())) {
    $pending_count = $row['pending_count'];
}
echo "<p><strong>Pending Count Query Result:</strong> $pending_count</p>";

// Test 2: SELECT query
$query = "SELECT pc.clarification_id, pc.medical_record_id, pc.patient_id, 
       pc.prescription_text, pc.clarification_details, pc.status, 
       pc.doctor_response, pc.pharmacy_notes, pc.created_at, pc.resolved_at,
       p.pname as patient_name, p.pid
FROM prescription_clarifications pc
LEFT JOIN patient p ON pc.patient_id = p.pid
WHERE pc.doctor_id = $docid
ORDER BY CASE WHEN pc.status = 'pending' THEN 1 
              WHEN pc.status = 'reviewed' THEN 2 
              WHEN pc.status = 'resolved' THEN 3 
              ELSE 4 END, 
         pc.created_at DESC";

$clarifications = $database->query($query);

if (!$clarifications) {
    echo "<p><strong style='color:red;'>Query Error:</strong> " . $database->error . "</p>";
} else {
    echo "<p><strong>SELECT Query Result:</strong> " . $clarifications->num_rows . " rows</p>";
    
    if ($clarifications->num_rows > 0) {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr>";
        echo "<th>ID</th>";
        echo "<th>Patient</th>";
        echo "<th>Status</th>";
        echo "<th>Clarification Details</th>";
        echo "<th>Created</th>";
        echo "</tr>";
        while ($row = $clarifications->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['clarification_id'] . "</td>";
            echo "<td>" . ($row['patient_name'] ?? 'Unknown') . "</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "<td>" . substr($row['clarification_details'], 0, 50) . "...</td>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No clarifications found for this doctor.</p>";
    }
}
?>
