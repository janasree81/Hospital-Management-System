<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_appointment'])) {
    $appointmentid = $_POST['appointmentid'];
    $appstatus = $_POST['appstatus'];

    $stmt = $database->prepare("UPDATE appointment SET appstatus = ? WHERE appoid = ?");
    $stmt->bind_param("si", $appstatus, $appointmentid);
    
    if ($stmt->execute()) {
        $success = "Appointment updated successfully!";
        header("Refresh: 2; url=appointments.php");
    } else {
        $error = "Error updating appointment: " . $stmt->error;
    }
    $stmt->close();
} else if (isset($_GET['appointmentid']) || isset($_GET['id'])) {
    $appointmentid = $_GET['appointmentid'] ?? $_GET['id'];
    $result = $database->query("
        SELECT a.*, p.pname, d.docname, s.scheduletime, s.docid
        FROM appointment a
        JOIN patient p ON a.pid = p.pid
        JOIN schedule s ON a.scheduleid = s.scheduleid
        JOIN doctor d ON s.docid = d.docid
        WHERE a.appoid = $appointmentid
    ");
    $appointment = $result->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Appointment - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">???? HMS Admin</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="appointments.php">Appointments</a></li>
        </ul>
        <div class="navbar-user">
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" style="max-width: 600px; margin: 50px auto;">
        <h1>Edit Appointment</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($appointment)): ?>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="appointmentid" value="<?php echo $appointment['appoid']; ?>">
                    
                    <div class="form-group">
                        <label>Patient</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($appointment['pname']); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label>Doctor</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($appointment['docname']); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label>Time</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($appointment['scheduletime']); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select name="appstatus" class="form-control" required>
                            <option value="Pending" <?php echo ($appointment['appstatus'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="Confirmed" <?php echo ($appointment['appstatus'] == 'Confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="Cancelled" <?php echo ($appointment['appstatus'] == 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                            <option value="Completed" <?php echo ($appointment['appstatus'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>

                    <button type="submit" name="update_appointment" class="btn btn-primary">Update Appointment</button>
                    <a href="appointments.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
        <?php else: ?>
            <div class="alert alert-danger">Appointment not found</div>
        <?php endif; ?>
    </div>
</body>
</html>


