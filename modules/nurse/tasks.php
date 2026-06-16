<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'n') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$message = '';

// Add task
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_task'])) {
    $taskname = $database->real_escape_string(trim($_POST['taskname']));
    $description = $database->real_escape_string(trim($_POST['description']));
    $duedate = $_POST['duedate'];
    $priority = $_POST['priority'];
    
    $database->query("INSERT INTO tasks (taskname, description, duedate, priority, status) VALUES ('$taskname', '$description', '$duedate', '$priority', 'Pending')");
    $message = '<div class="alert alert-success">Task added successfully!</div>';
}

// Get all tasks
$tasks_result = $database->query("SELECT * FROM tasks ORDER BY duedate ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tasks - HMS Nurse</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">HMS Nurse</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="tasks.php" class="active">Tasks</a></li>
        </ul>
        <div class="navbar-user">
            <span>Nurse <?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h1>My Tasks</h1>
            <button class="btn btn-primary" onclick="openModal('addTaskModal')">Add Task</button>
        </div>

        <?php echo $message; ?>

        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Description</th>
                            <th>Due Date</th>
                            <th>Priority</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($tasks_result && $tasks_result->num_rows > 0) {
                            while ($task = $tasks_result->fetch_assoc()) {
                                $priority_color = $task['priority'] == 'High' ? '#d32f2f' : ($task['priority'] == 'Medium' ? '#ff9800' : '#4caf50');
                                $status_badge = $task['status'] == 'Completed' ? '<span style="background:#4caf50;color:white;padding:4px 8px;border-radius:3px;">' . $task['status'] . '</span>' : '<span style="background:#ff9800;color:white;padding:4px 8px;border-radius:3px;">' . $task['status'] . '</span>';
                                echo "<tr>";
                                echo "<td><strong>" . htmlspecialchars($task['taskname']) . "</strong></td>";
                                echo "<td>" . htmlspecialchars(substr($task['description'], 0, 50)) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($task['duedate'])) . "</td>";
                                echo "<td><span style='color:" . $priority_color . ";font-weight:600;'>" . $task['priority'] . "</span></td>";
                                echo "<td>" . $status_badge . "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center'>No tasks yet</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Task Modal -->
    <div id="addTaskModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Task</h2>
                <span class="close" onclick="closeModal('addTaskModal')">&times;</span>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Task Name</label>
                    <input type="text" name="taskname" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Due Date</label>
                    <input type="date" name="duedate" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Priority</label>
                    <select name="priority" class="form-control">
                        <option value="Low">Low</option>
                        <option value="Medium" selected>Medium</option>
                        <option value="High">High</option>
                    </select>
                </div>
                <button type="submit" name="add_task" class="btn btn-primary btn-block">Add Task</button>
            </form>
        </div>
    </div>

    <style>
        .modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal.show { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid #ddd; padding-bottom: 10px; }
        .close { cursor: pointer; font-size: 24px; color: #aaa; }
        .close:hover { color: #000; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .form-control:focus { outline: none; border-color: #007bff; box-shadow: 0 0 5px rgba(0,123,255,0.3); }
        .btn-block { width: 100%; }
        .table { width: 100%; border-collapse: collapse; }
        .table th { background: #f5f5f5; padding: 12px; text-align: left; font-weight: 600; border-bottom: 2px solid #ddd; }
        .table td { padding: 12px; border-bottom: 1px solid #eee; }
        .card { background: white; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-top: 20px; }
        .card-body { padding: 20px; }
        .alert { padding: 12px 15px; border-radius: 4px; margin-bottom: 15px; }
        .alert-success { background: #c8e6c9; color: #1b5e20; border: 1px solid #a5d6a7; }
    </style>

    <script>
        function openModal(id) { document.getElementById(id).classList.add('show'); }
        function closeModal(id) { document.getElementById(id).classList.remove('show'); }
    </script>
</body>
</html>


