<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$message = '';

// Add Schedule
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_schedule'])) {
    $docid = $_POST['doc_id'];
    $title = trim($_POST['sched_title']);
    $date = $_POST['sched_date'];
    $time = $_POST['sched_time'];
    $slots = $_POST['sched_slots'];
    
    $stmt = $database->prepare("INSERT INTO schedule (docid, title, scheduledate, scheduletime, nop, schedstatus) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->bind_param("isssi", $docid, $title, $date, $time, $slots);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Schedule added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error adding schedule!</div>';
    }
}

// Get all schedules
$schedules_result = $database->query("
    SELECT s.*, d.docname FROM schedule s
    JOIN doctor d ON s.docid = d.docid
    ORDER BY s.scheduledate DESC
");

// Get doctors for dropdown
$doctors_result = $database->query("SELECT docid, docname FROM doctor");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Schedules - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">HMS Admin</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Doctors</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="schedules.php">Schedules</a></li>
        </ul>
        <div class="navbar-user">
            <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Manage Doctors</a></li>
            <li><a href="patients.php">Manage Patients</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="schedules.php" class="active">Schedules</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h1>Manage Schedules</h1>
            <button class="btn btn-primary" onclick="openModal('addScheduleModal')">Add New Schedule</button>
        </div>

        <?php echo $message; ?>

        <!-- Schedules Table -->
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Title</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Slots</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($schedules_result->num_rows > 0) {
                            while ($sched = $schedules_result->fetch_assoc()) {
                                $status = $sched['schedstatus'] == 1 ? '<span class="badge success">Active</span>' : '<span class="badge danger">Inactive</span>';
                                echo "<tr>";
                                echo "<td>Dr. " . htmlspecialchars($sched['docname']) . "</td>";
                                echo "<td>" . htmlspecialchars($sched['title']) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($sched['scheduledate'])) . "</td>";
                                echo "<td>" . $sched['scheduletime'] . "</td>";
                                echo "<td>" . $sched['nop'] . "</td>";
                                echo "<td>" . $status . "</td>";
                                echo "<td>";
                                echo "<a href='edit_schedule.php?id=" . $sched['scheduleid'] . "' class='btn btn-sm btn-info'>Edit</a> ";
                                echo "<a href='delete_schedule.php?id=" . $sched['scheduleid'] . "' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure?')\">Delete</a>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center'>No schedules found</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Schedule Modal -->
    <div id="addScheduleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Schedule</h2>
                <button class="modal-close" onclick="closeModal('addScheduleModal')">&times;</button>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Select Doctor</label>
                    <select name="doc_id" class="form-control" required>
                        <option value="">Choose a doctor...</option>
                        <?php
                        $doctors_result->data_seek(0);
                        while ($doc = $doctors_result->fetch_assoc()) {
                            echo "<option value='" . $doc['docid'] . "'>Dr. " . htmlspecialchars($doc['docname']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="sched_title" class="form-control" placeholder="e.g., General Consultation" required>
                </div>
                <div class="form-group">
                    <label>Schedule Date</label>
                    <input type="date" name="sched_date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Schedule Time</label>
                    <input type="time" name="sched_time" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Number of Slots</label>
                    <input type="number" name="sched_slots" class="form-control" min="1" value="10" required>
                </div>
                <button type="submit" name="add_schedule" class="btn btn-primary btn-block">Add Schedule</button>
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


