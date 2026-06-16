<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$docid = isset($_GET['docid']) ? $_GET['docid'] : (isset($_GET['id']) ? $_GET['id'] : 0);

if ($docid > 0) {
    $stmt = $database->prepare("UPDATE doctor SET docstatus = '0' WHERE docid = ?");
    $stmt->bind_param("i", $docid);
    
    if ($stmt->execute()) {
        header("Location: doctors.php?message=Doctor deleted successfully");
    } else {
        header("Location: doctors.php?error=Error deleting doctor");
    }
    $stmt->close();
} else {
    header("Location: doctors.php?error=Invalid doctor ID");
}
?>


