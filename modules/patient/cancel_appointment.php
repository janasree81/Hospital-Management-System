<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'p') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$appointmentid = isset($_GET['appointmentid']) ? $_GET['appointmentid'] : (isset($_GET['id']) ? $_GET['id'] : 0);

if ($appointmentid > 0) {
    // Verify appointment belongs to this patient
    $pid = $_SESSION['pid'];
    $stmt = $database->prepare("UPDATE appointment SET appstatus = 'Cancelled' WHERE appoid = ? AND pid = ?");
    $stmt->bind_param("ii", $appointmentid, $pid);
    
    if ($stmt->execute()) {
        header("Location: appointments.php?message=Appointment cancelled successfully");
    } else {
        header("Location: appointments.php?error=Error cancelling appointment");
    }
    $stmt->close();
} else {
    header("Location: appointments.php?error=Invalid appointment ID");
}
?>


