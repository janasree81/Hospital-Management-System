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

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_patient'])) {
    $pid = $_POST['pid'];
    $pname = $_POST['pname'];
    $pemail = $_POST['pemail'];
    $ptel = $_POST['ptel'];
    $paddress = $_POST['paddress'];
    $pnic = $_POST['pnic'];
    $pdob = $_POST['pdob'];

    $stmt = $database->prepare("UPDATE patient SET pname = ?, pemail = ?, ptel = ?, paddress = ?, pnic = ?, pdob = ? WHERE pid = ?");
    $stmt->bind_param("ssssssi", $pname, $pemail, $ptel, $paddress, $pnic, $pdob, $pid);
    
    if ($stmt->execute()) {
        $success = "Patient updated successfully!";
        header("Refresh: 2; url=patients.php");
    } else {
        $error = "Error updating patient: " . $stmt->error;
    }
    $stmt->close();
} else if (isset($_GET['pid']) || isset($_GET['id'])) {
    $pid = $_GET['pid'] ?? $_GET['id'];
    $result = $database->query("SELECT * FROM patient WHERE pid = $pid");
    $patient = $result->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Patient - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">???? HMS Admin</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="appointments.php">Appointments</a></li>
        </ul>
        <div class="navbar-user">
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" style="max-width: 600px; margin: 50px auto;">
        <h1>Edit Patient</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($patient)): ?>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="pid" value="<?php echo $patient['pid']; ?>">
                    
                    <div class="form-group">
                        <label>Patient Name</label>
                        <input type="text" name="pname" class="form-control" value="<?php echo htmlspecialchars($patient['pname'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="pemail" class="form-control" value="<?php echo htmlspecialchars($patient['pemail'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="ptel" class="form-control" value="<?php echo htmlspecialchars($patient['ptel'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Address</label>
                        <input type="text" name="paddress" class="form-control" value="<?php echo htmlspecialchars($patient['paddress'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>NIC</label>
                        <input type="text" name="pnic" class="form-control" value="<?php echo htmlspecialchars($patient['pnic'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" name="pdob" class="form-control" value="<?php echo htmlspecialchars($patient['pdob'] ?? ''); ?>" required>
                    </div>

                    <button type="submit" name="update_patient" class="btn btn-primary">Update Patient</button>
                    <a href="patients.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
        <?php else: ?>
            <div class="alert alert-danger">Patient not found</div>
        <?php endif; ?>
    </div>
</body>
</html>


