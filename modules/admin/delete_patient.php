<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$pid = isset($_GET['pid']) ? $_GET['pid'] : (isset($_GET['id']) ? $_GET['id'] : 0);

if ($pid > 0) {
    $stmt = $database->prepare("UPDATE patient SET pstatus = '0' WHERE pid = ?");
    $stmt->bind_param("i", $pid);
    
    if ($stmt->execute()) {
        header("Location: patients.php?message=Patient deleted successfully");
    } else {
        header("Location: patients.php?error=Error deleting patient");
    }
    $stmt->close();
} else {
    header("Location: patients.php?error=Invalid patient ID");
}
?>


