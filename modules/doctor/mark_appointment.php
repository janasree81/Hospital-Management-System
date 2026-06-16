<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'd') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$appointmentid = isset($_GET['appointmentid']) ? $_GET['appointmentid'] : (isset($_GET['id']) ? $_GET['id'] : 0);

if ($appointmentid > 0) {
    // Verify appointment belongs to this doctor
    $docid = $_SESSION['docid'];
    $stmt = $database->prepare("
        UPDATE appointment SET appstatus = 'Completed' 
        WHERE appoid = ? AND scheduleid IN (
            SELECT scheduleid FROM schedule WHERE docid = ?
        )
    ");
    $stmt->bind_param("ii", $appointmentid, $docid);
    
    if ($stmt->execute()) {
        header("Location: appointments.php?message=Appointment marked as completed");
    } else {
        header("Location: appointments.php?error=Error marking appointment");
    }
    $stmt->close();
} else {
    header("Location: appointments.php?error=Invalid appointment ID");
}
?>


