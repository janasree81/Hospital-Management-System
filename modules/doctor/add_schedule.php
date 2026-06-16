<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'd') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $docid = $_SESSION['docid'];
    $title = $_POST['title'];
    $scheduledate = $_POST['scheduledate'];
    $scheduletime = $_POST['scheduletime'];
    $nop = $_POST['nop'];
    $schedstatus = 1;
    
    // Validate inputs
    if (empty($title) || empty($scheduledate) || empty($scheduletime) || empty($nop)) {
        header("Location: schedules.php?error=All fields are required");
        exit;
    }
    
    // Insert schedule
    $stmt = $database->prepare("INSERT INTO schedule (docid, title, scheduledate, scheduletime, nop, schedstatus) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssii", $docid, $title, $scheduledate, $scheduletime, $nop, $schedstatus);
    
    if ($stmt->execute()) {
        header("Location: schedules.php?message=Schedule added successfully");
    } else {
        header("Location: schedules.php?error=Error adding schedule");
    }
    
    $stmt->close();
} else {
    header("Location: schedules.php");
}
?>


