<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'd') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$scheduleid = isset($_GET['scheduleid']) ? $_GET['scheduleid'] : (isset($_GET['id']) ? $_GET['id'] : 0);
$docid = $_SESSION['docid'];

if ($scheduleid > 0) {
    $stmt = $database->prepare("DELETE FROM schedule WHERE scheduleid = ? AND docid = ?");
    $stmt->bind_param("ii", $scheduleid, $docid);
    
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


