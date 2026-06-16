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

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_doctor'])) {
    $docid = $_POST['docid'];
    $docname = $_POST['docname'];
    $docemail = $_POST['docemail'];
    $docphone = $_POST['docphone'];
    $doctitle = $_POST['doctitle'];
    $specialization = $_POST['specialization'];
    $docnic = $_POST['docnic'];

    $stmt = $database->prepare("UPDATE doctor SET docname = ?, docemail = ?, docphone = ?, doctitle = ?, specialization = ?, docnic = ? WHERE docid = ?");
    $stmt->bind_param("ssssssi", $docname, $docemail, $docphone, $doctitle, $specialization, $docnic, $docid);
    
    if ($stmt->execute()) {
        $success = "Doctor updated successfully!";
        header("Refresh: 2; url=doctors.php");
    } else {
        $error = "Error updating doctor: " . $stmt->error;
    }
    $stmt->close();
} else if (isset($_GET['docid']) || isset($_GET['id'])) {
    $docid = $_GET['docid'] ?? $_GET['id'];
    $result = $database->query("SELECT * FROM doctor WHERE docid = $docid");
    $doctor = $result->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Doctor - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">???? HMS Admin</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Doctors</a></li>
            <li><a href="patients.php">Patients</a></li>
        </ul>
        <div class="navbar-user">
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" style="max-width: 600px; margin: 50px auto;">
        <h1>Edit Doctor</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($doctor)): ?>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="docid" value="<?php echo $doctor['docid']; ?>">
                    
                    <div class="form-group">
                        <label>Doctor Name</label>
                        <input type="text" name="docname" class="form-control" value="<?php echo htmlspecialchars($doctor['docname']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="docemail" class="form-control" value="<?php echo htmlspecialchars($doctor['docemail']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="docphone" class="form-control" value="<?php echo htmlspecialchars($doctor['docphone']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="doctitle" class="form-control" value="<?php echo htmlspecialchars($doctor['doctitle']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Specialization</label>
                        <input type="text" name="specialization" class="form-control" value="<?php echo htmlspecialchars($doctor['specialization']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>NIC</label>
                        <input type="text" name="docnic" class="form-control" value="<?php echo htmlspecialchars($doctor['docnic']); ?>" required>
                    </div>

                    <button type="submit" name="update_doctor" class="btn btn-primary">Update Doctor</button>
                    <a href="doctors.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
        <?php else: ?>
            <div class="alert alert-danger">Doctor not found</div>
        <?php endif; ?>
    </div>
</body>
</html>


