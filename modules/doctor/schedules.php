<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'd') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$docid = $_SESSION['docid'];

// Get doctor's schedules
$schedules_result = $database->query("
    SELECT * FROM schedule
    WHERE docid = $docid
    ORDER BY scheduledate DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Schedules - HMS</title>
    <link rel="stylesheet" href="../../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">HMS Doctor</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="schedules.php">Schedules</a></li>
        </ul>
        <div class="navbar-user">
            <span>Dr. <?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="appointments.php">My Appointments</a></li>
            <li><a href="patients.php">My Patients</a></li>
            <li><a href="schedules.php" class="active">My Schedules</a></li>
            <li><a href="../../profile.php">Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h1>My Schedules</h1>
            <button class="btn btn-primary" onclick="openModal('addScheduleModal')">Add Schedule</button>
        </div>

        <!-- Schedules Table -->
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Available Slots</th>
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
                                echo "<td>" . htmlspecialchars($sched['title']) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($sched['scheduledate'])) . "</td>";
                                echo "<td>" . $sched['scheduletime'] . "</td>";
                                echo "<td>" . $sched['nop'] . "</td>";
                                echo "<td>" . $status . "</td>";
                                echo "<td>";
                                echo "<a href='edit_schedule.php?id=" . $sched['scheduleid'] . "' class='btn btn-sm btn-info'>Edit</a> ";
                                echo "<a href='delete_schedule.php?id=" . $sched['scheduleid'] . "' class='btn btn-sm btn-danger' onclick=\"return confirm('Delete this schedule?')\">Delete</a>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center'>No schedules</td></tr>";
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
                <span class="close" onclick="closeModal('addScheduleModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="addScheduleForm" method="POST" action="add_schedule.php">
                    <div class="form-group">
                        <label for="title">Title</label>
                        <input type="text" id="title" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="scheduledate">Date</label>
                        <input type="date" id="scheduledate" name="scheduledate" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="scheduletime">Time</label>
                        <input type="time" id="scheduletime" name="scheduletime" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="nop">Number of Patients</label>
                        <input type="number" id="nop" name="nop" class="form-control" min="1" required>
                    </div>
                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('addScheduleModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            width: 500px;
            max-width: 90%;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
        }

        .close {
            font-size: 28px;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
            border: none;
            background: none;
        }

        .close:hover {
            color: #000;
        }

        .modal-body {
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.3);
        }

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
    </script>
</body>
</html>


