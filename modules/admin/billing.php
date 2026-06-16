<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$message = '';

// Add Billing
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_billing'])) {
    $pid = $_POST['pid'];
    $amount = $_POST['amount'];
    $billdate = $_POST['billdate'];
    $billstatus = $_POST['billstatus'];
    $description = $_POST['description'];
    
    if (empty($pid) || empty($amount) || empty($billdate)) {
        $message = '<div class="alert alert-danger">All fields are required</div>';
    } else {
        $stmt = $database->prepare("INSERT INTO billing (pid, amount, billdate, billstatus, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("idsss", $pid, $amount, $billdate, $billstatus, $description);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Billing record added successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error adding billing record</div>';
        }
    }
}

// Delete Billing
if (isset($_GET['delete_billid'])) {
    $billid = $_GET['delete_billid'];
    $stmt = $database->prepare("DELETE FROM billing WHERE billid = ?");
    $stmt->bind_param("i", $billid);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Billing record deleted successfully!</div>';
    }
}

// Update Billing Status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_billing'])) {
    $billid = $_POST['billid'];
    $billstatus = $_POST['billstatus'];
    
    $stmt = $database->prepare("UPDATE billing SET billstatus = ? WHERE billid = ?");
    $stmt->bind_param("si", $billstatus, $billid);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Billing status updated successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error updating billing status</div>';
    }
}

// Get all billing records
$billing_result = $database->query("
    SELECT b.billid, b.pid, b.amount, b.billdate, b.billstatus, b.description, p.pname, p.pemail
    FROM billing b
    JOIN patient p ON b.pid = p.pid
    ORDER BY b.billdate DESC
");

// Get patients for dropdown
$patients_result = $database->query("SELECT pid, pname FROM patient ORDER BY pname");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing Management - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">HMS Admin</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="patients.php">Patients</a></li>
            <li><a href="doctors.php">Doctors</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="schedules.php">Schedules</a></li>
            <li><a href="billing.php">Billing</a></li>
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
            <li><a href="patients.php">Patients</a></li>
            <li><a href="doctors.php">Doctors</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="schedules.php">Schedules</a></li>
            <li><a href="billing.php" class="active">Billing</a></li>
            <li><a href="reports.php">Reports</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>Billing Management</h1>

        <?php echo $message; ?>

        <!-- Add Billing Form -->
        <div class="card" style="margin-bottom: 2rem;">
            <div class="card-header">Add New Billing Record</div>
            <div class="card-body">
                <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                    <div>
                        <label>Patient Name *</label>
                        <select name="pid" class="form-control" required>
                            <option value="">Select Patient</option>
                            <?php
                            $patients_result->data_seek(0);
                            while ($patient = $patients_result->fetch_assoc()) {
                                echo "<option value='" . $patient['pid'] . "'>" . htmlspecialchars($patient['pname']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div>
                        <label>Bill Amount (Rs.) *</label>
                        <input type="number" name="amount" class="form-control" step="0.01" required>
                    </div>
                    <div>
                        <label>Bill Date *</label>
                        <input type="date" name="billdate" class="form-control" required>
                    </div>
                    <div>
                        <label>Status *</label>
                        <select name="billstatus" class="form-control" required>
                            <option value="Paid">Paid</option>
                            <option value="Pending">Pending</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Consultation fees, medicines, procedures, etc."></textarea>
                    </div>
                    <button type="submit" name="add_billing" class="btn btn-primary" style="grid-column: 1 / -1;">Add Billing Record</button>
                </form>
            </div>
        </div>

        <!-- Billing Records Table -->
        <div class="card">
            <div class="card-header">All Billing Records</div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Bill ID</th>
                            <th>Patient Name</th>
                            <th>Email</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($billing_result->num_rows > 0) {
                            while ($bill = $billing_result->fetch_assoc()) {
                                $status_color = '';
                                if ($bill['billstatus'] == 'Paid') $status_color = 'badge-success';
                                elseif ($bill['billstatus'] == 'Pending') $status_color = 'badge-warning';
                                else $status_color = 'badge-danger';
                                
                                echo "<tr>";
                                echo "<td>#" . $bill['billid'] . "</td>";
                                echo "<td>" . htmlspecialchars($bill['pname']) . "</td>";
                                echo "<td>" . htmlspecialchars($bill['pemail']) . "</td>";
                                echo "<td>Rs " . number_format($bill['amount'], 2) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($bill['billdate'])) . "</td>";
                                echo "<td><span class='badge $status_color'>" . $bill['billstatus'] . "</span></td>";
                                echo "<td>" . htmlspecialchars(substr($bill['description'] ?? 'N/A', 0, 30)) . "...</td>";
                                echo "<td>";
                                echo "<button class='btn btn-sm btn-info' onclick=\"editBilling(" . $bill['billid'] . ", '" . $bill['billstatus'] . "')\">Edit</button> ";
                                echo "<a href='?delete_billid=" . $bill['billid'] . "' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure?')\">Delete</a>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='8' class='text-center'>No billing records found</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 2rem; border-radius: 12px; width: 90%; max-width: 400px;">
            <h2>Update Billing Status</h2>
            <form method="POST">
                <input type="hidden" name="billid" id="billid">
                <div class="form-group">
                    <label>Status</label>
                    <select name="billstatus" id="billstatus" class="form-control" required>
                        <option value="Paid">Paid</option>
                        <option value="Pending">Pending</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" name="update_billing" class="btn btn-primary" style="flex: 1;">Update</button>
                    <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="closeEditModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editBilling(billid, status) {
            document.getElementById('billid').value = billid;
            document.getElementById('billstatus').value = status;
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>


