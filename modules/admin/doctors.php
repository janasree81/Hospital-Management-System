<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$message = '';

// Add Doctor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_doctor'])) {
    $email = trim($_POST['doc_email']);
    $name = trim($_POST['doc_name']);
    $password = trim($_POST['doc_password']);
    $nic = trim($_POST['doc_nic']);
    $phone = trim($_POST['doc_phone']);
    $specialty = $_POST['doc_specialty'];
    
    // Check if email exists
    $stmt = $database->prepare("SELECT docid FROM doctor WHERE docemail = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows == 0) {
        $stmt = $database->prepare("INSERT INTO doctor (docemail, docname, docpassword, docnic, doctel, specialties, docstatus) VALUES (?, ?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("sssssi", $email, $name, $password, $nic, $phone, $specialty);
        
        if ($stmt->execute()) {
            $usertype = 'd';
            $stmt = $database->prepare("INSERT INTO webuser (email, usertype) VALUES (?, ?)");
            $stmt->bind_param("ss", $email, $usertype);
            $stmt->execute();
            $message = '<div class="alert alert-success">Doctor added successfully!</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Email already exists!</div>';
    }
}

// Get all doctors
$doctors_result = $database->query("SELECT d.*, s.sname FROM doctor d LEFT JOIN specialties s ON d.specialties = s.id ORDER BY d.docid DESC");
$specialties_result = $database->query("SELECT * FROM specialties ORDER BY sname");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Doctors - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">???? HMS Admin</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Doctors</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="appointments.php">Appointments</a></li>
        </ul>
        <div class="navbar-user">
            <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php">???? Dashboard</a></li>
            <li><a href="doctors.php" class="active">????????????? Manage Doctors</a></li>
            <li><a href="patients.php">???? Manage Patients</a></li>
            <li><a href="appointments.php">???? Appointments</a></li>
            <li><a href="schedules.php">??? Schedules</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h1>Manage Doctors</h1>
            <button class="btn btn-primary" onclick="openModal('addDoctorModal')">??? Add New Doctor</button>
        </div>

        <?php echo $message; ?>

        <!-- Doctors Table -->
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Specialty</th>
                            <th>NIC</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($doctors_result->num_rows > 0) {
                            while ($doctor = $doctors_result->fetch_assoc()) {
                                $status = $doctor['docstatus'] == 1 ? '<span class="badge success">Active</span>' : '<span class="badge danger">Inactive</span>';
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($doctor['docname']) . "</td>";
                                echo "<td>" . htmlspecialchars($doctor['docemail']) . "</td>";
                                echo "<td>" . htmlspecialchars($doctor['doctel']) . "</td>";
                                echo "<td>" . ($doctor['sname'] ?? 'N/A') . "</td>";
                                echo "<td>" . htmlspecialchars($doctor['docnic']) . "</td>";
                                echo "<td>" . $status . "</td>";
                                echo "<td>";
                                echo "<a href='edit_doctor.php?id=" . $doctor['docid'] . "' class='btn btn-sm btn-info'>Edit</a> ";
                                echo "<a href='delete_doctor.php?id=" . $doctor['docid'] . "' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure?')\">Delete</a>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center'>No doctors found</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Doctor Modal -->
    <div id="addDoctorModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Doctor</h2>
                <button class="modal-close" onclick="closeModal('addDoctorModal')">&times;</button>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="doc_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="doc_email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="doc_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="doc_phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>NIC/ID</label>
                    <input type="text" name="doc_nic" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Specialty</label>
                    <select name="doc_specialty" class="form-control" required>
                        <option value="">Select Specialty</option>
                        <?php
                        $specialties_result->data_seek(0);
                        while ($spec = $specialties_result->fetch_assoc()) {
                            echo "<option value='" . $spec['id'] . "'>" . $spec['sname'] . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" name="add_doctor" class="btn btn-primary btn-block">Add Doctor</button>
            </form>
        </div>
    </div>

    <style>
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .badge.success { background-color: #c8e6c9; color: #1b5e20; }
        .badge.danger { background-color: #ffcdd2; color: #b71c1c; }
    </style>

    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('show');
        }
        function closeModal(id) {
            document.getElementById(id).classList.remove('show');
        }
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
    </script>
</body>
</html>


