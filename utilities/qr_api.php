<?php
session_start();
include '../system/config/connection.php';
/** @var mysqli $database */

header('Content-Type: application/json');

$response = [
    'success' => false,
    'patient' => null,
    'message' => ''
];

if (!isset($_GET['pid'])) {
    $response['message'] = 'Patient ID is required';
    echo json_encode($response);
    exit;
}

$pid = intval($_GET['pid']);

if ($pid <= 0) {
    $response['message'] = 'Invalid Patient ID';
    echo json_encode($response);
    exit;
}

// Get patient details
$stmt = $database->prepare("SELECT pid, pname, pemail, ptel, pnic, pdob, paddress, pstatus FROM patient WHERE pid = ?");
$stmt->bind_param("i", $pid);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $patient = $result->fetch_assoc();
    $response['success'] = true;
    $response['patient'] = $patient;
} else {
    $response['message'] = 'Patient not found';
}

echo json_encode($response);
?>
