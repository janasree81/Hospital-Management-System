<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$scheduleid = isset($_GET['scheduleid']) ? $_GET['scheduleid'] : (isset($_GET['id']) ? $_GET['id'] : 0);

if ($scheduleid > 0) {
    $stmt = $database->prepare("UPDATE schedule SET schedstatus = '0' WHERE scheduleid = ?");
    $stmt->bind_param("i", $scheduleid);
    
    if ($stmt->execute()) {
        header("Location: schedules.php?message=Schedule deleted successfully");
    } else {
        header("Location: schedules.php?error=Error deleting schedule");
    }
    $stmt->close();
} else {
    header("Location: schedules.php?error=Invalid schedule ID");
}
?>


