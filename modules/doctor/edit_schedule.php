<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'd') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_schedule'])) {
    $scheduleid = $_POST['scheduleid'];
    $doctitle = $_POST['doctitle'];
    $scheduledate = $_POST['scheduledate'];
    $scheduletime = $_POST['scheduletime'];
    $nop = $_POST['nop'];
    $docid = $_SESSION['docid'];

    $stmt = $database->prepare("UPDATE schedule SET doctitle = ?, scheduledate = ?, scheduletime = ?, nop = ? WHERE scheduleid = ? AND docid = ?");
    $stmt->bind_param("sssi??", $doctitle, $scheduledate, $scheduletime, $nop, $scheduleid, $docid);
    
    if ($stmt->execute()) {
        $success = "Schedule updated successfully!";
        header("Refresh: 2; url=schedules.php");
    } else {
        $error = "Error updating schedule: " . $stmt->error;
    }
    $stmt->close();
} else if (isset($_GET['scheduleid']) || isset($_GET['id'])) {
    $scheduleid = $_GET['scheduleid'] ?? $_GET['id'];
    $docid = $_SESSION['docid'];
    $result = $database->query("SELECT * FROM schedule WHERE scheduleid = $scheduleid AND docid = $docid");
    $schedule = $result->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Schedule - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">???? HMS Doctor</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="schedules.php">Schedules</a></li>
        </ul>
        <div class="navbar-user">
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" style="max-width: 600px; margin: 50px auto;">
        <h1>Edit Schedule</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($schedule)): ?>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="scheduleid" value="<?php echo $schedule['scheduleid']; ?>">
                    
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="doctitle" class="form-control" value="<?php echo htmlspecialchars($schedule['doctitle']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" name="scheduledate" class="form-control" value="<?php echo htmlspecialchars($schedule['scheduledate']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Time</label>
                        <input type="time" name="scheduletime" class="form-control" value="<?php echo htmlspecialchars($schedule['scheduletime']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Number of Patients</label>
                        <input type="number" name="nop" class="form-control" value="<?php echo htmlspecialchars($schedule['nop']); ?>" required>
                    </div>

                    <button type="submit" name="update_schedule" class="btn btn-primary">Update Schedule</button>
                    <a href="schedules.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
        <?php else: ?>
            <div class="alert alert-danger">Schedule not found</div>
        <?php endif; ?>
    </div>
</body>
</html>


