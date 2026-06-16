<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'p') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$pid = $_SESSION['pid'];
$message = '';

// Book appointment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    $scheduleid = $_POST['schedule_id'];
    $apponum = $_POST['appo_num'] ?? 1;
    
    // Check if slot is available
    $sched_check = $database->prepare("SELECT nop FROM schedule WHERE scheduleid = ?");
    $sched_check->bind_param("i", $scheduleid);
    $sched_check->execute();
    $sched_data = $sched_check->get_result()->fetch_assoc();
    
    if ($sched_data) {
        // Get schedule details
        $sched_details = $database->query("SELECT scheduledate, scheduletime FROM schedule WHERE scheduleid = $scheduleid")->fetch_assoc();
        
        $stmt = $database->prepare("INSERT INTO appointment (pid, apponum, scheduleid, appodate, appotime, appstatus) VALUES (?, ?, ?, ?, ?, 'Pending')");
        $stmt->bind_param("iiiss", $pid, $apponum, $scheduleid, $sched_details['scheduledate'], $sched_details['scheduletime']);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Appointment booked successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error booking appointment!</div>';
        }
    }
}

// Get doctor ID if passed
$docid = $_GET['docid'] ?? null;

// Get schedules
if ($docid) {
    $schedules_result = $database->query("
        SELECT s.*, d.docname FROM schedule s
        JOIN doctor d ON s.docid = d.docid
        WHERE s.docid = $docid AND s.scheduledate >= CURDATE() AND s.schedstatus = 1
        ORDER BY s.scheduledate, s.scheduletime
    ");
} else {
    $schedules_result = $database->query("
        SELECT s.*, d.docname FROM schedule s
        JOIN doctor d ON s.docid = d.docid
        WHERE s.scheduledate >= CURDATE() AND s.schedstatus = 1
        ORDER BY s.scheduledate, s.scheduletime
    ");
}

// Get my appointments
$my_appointments = $database->query("
    SELECT a.*, d.docname, s.scheduledate, s.scheduletime
    FROM appointment a
    JOIN schedule s ON a.scheduleid = s.scheduleid
    JOIN doctor d ON s.docid = d.docid
    WHERE a.pid = $pid
    ORDER BY a.appodate DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">HMS Patient</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="doctors.php">Find Doctors</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="medical_records.php">Medical Records</a></li>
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
            <li><a href="doctors.php">Find Doctors</a></li>
            <li><a href="appointments.php" class="active">My Appointments</a></li>
            <li><a href="medical_records.php">Medical Records</a></li>
            <li><a href="profile.php">Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>My Appointments</h1>

        <?php echo $message; ?>

        <!-- Available Schedules -->
        <div class="card">
            <div class="card-header">Book New Appointment</div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Title</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Available Slots</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($schedules_result->num_rows > 0) {
                            while ($sched = $schedules_result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>Dr. " . htmlspecialchars($sched['docname']) . "</td>";
                                echo "<td>" . htmlspecialchars($sched['title']) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($sched['scheduledate'])) . "</td>";
                                echo "<td>" . $sched['scheduletime'] . "</td>";
                                echo "<td>" . $sched['nop'] . " slots</td>";
                                echo "<td>";
                                echo "<button class='btn btn-sm btn-primary' onclick=\"bookAppointment(" . $sched['scheduleid'] . ")\">Book</button>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center'>No available schedules</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- My Appointments -->
        <div class="card">
            <div class="card-header">My Appointments</div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($my_appointments->num_rows > 0) {
                            while ($appo = $my_appointments->fetch_assoc()) {
                                $status_badge = '';
                                if ($appo['appstatus'] == 'Confirmed') {
                                    $status_badge = '<span class="badge success">Confirmed</span>';
                                } elseif ($appo['appstatus'] == 'Cancelled') {
                                    $status_badge = '<span class="badge danger">Cancelled</span>';
                                } else {
                                    $status_badge = '<span class="badge warning">Pending</span>';
                                }
                                
                                echo "<tr>";
                                echo "<td>Dr. " . htmlspecialchars($appo['docname']) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($appo['appodate'])) . "</td>";
                                echo "<td>" . $appo['appotime'] . "</td>";
                                echo "<td>" . $status_badge . "</td>";
                                echo "<td>";
                                echo "<a href='cancel_appointment.php?id=" . $appo['appoid'] . "' class='btn btn-sm btn-danger' onclick=\"return confirm('Cancel this appointment?')\">Cancel</a>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center'>No appointments booked yet</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Book Appointment Modal -->
    <div id="bookModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Book Appointment</h2>
                <button class="modal-close" onclick="closeModal('bookModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="schedule_id" id="schedule_id">
                <div class="form-group">
                    <label>Appointment Number</label>
                    <input type="number" name="appo_num" class="form-control" min="1" value="1" required>
                </div>
                <button type="submit" name="book_appointment" class="btn btn-primary btn-block">Confirm Booking</button>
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
        .badge.warning { background-color: #ffe0b2; color: #e65100; }
    </style>

    <script>
        function bookAppointment(scheduleid) {
            document.getElementById('schedule_id').value = scheduleid;
            openModal('bookModal');
        }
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


