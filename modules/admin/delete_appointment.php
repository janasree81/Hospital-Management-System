<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$appointmentid = isset($_GET['appointmentid']) ? $_GET['appointmentid'] : (isset($_GET['id']) ? $_GET['id'] : 0);

if ($appointmentid > 0) {
    $stmt = $database->prepare("DELETE FROM appointment WHERE appoid = ?");
    $stmt->bind_param("i", $appointmentid);
    
    if ($stmt->execute()) {
        header("Location: appointments.php?message=Appointment deleted successfully");
    } else {
        header("Location: appointments.php?error=Error deleting appointment");
    }
    $stmt->close();
} else {
    header("Location: appointments.php?error=Invalid appointment ID");
}
?>


