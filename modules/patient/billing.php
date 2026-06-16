<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'p') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

$pid = $_SESSION['pid'];

// Get billing records
$bills = $database->query("
    SELECT b.*, p.pname 
    FROM billing b
    JOIN patient p ON b.pid = p.pid
    WHERE b.pid = $pid
    ORDER BY b.billdate DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing - HMS</title>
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
            <li><a href="doctors.php">Find Doctors</a></li>
            <li><a href="appointments.php">My Appointments</a></li>
            <li><a href="medical_records.php">Medical Records</a></li>
            <li><a href="billing.php" class="active">Billing</a></li>
            <li><a href="profile.php">Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>My Billing</h1>

        <!-- Summary Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
            <?php
            $total_result = $database->query("SELECT SUM(amount) as total FROM billing WHERE pid = $pid");
            $total_row = $total_result->fetch_assoc();
            $total = $total_row['total'] ?? 0;
            
            $pending_result = $database->query("SELECT SUM(amount) as pending FROM billing WHERE pid = $pid AND billstatus = 'Pending'");
            $pending_row = $pending_result->fetch_assoc();
            $pending = $pending_row['pending'] ?? 0;
            
            $paid_result = $database->query("SELECT SUM(amount) as paid FROM billing WHERE pid = $pid AND billstatus = 'Paid'");
            $paid_row = $paid_result->fetch_assoc();
            $paid = $paid_row['paid'] ?? 0;
            ?>
            <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <div style="padding: 1.5rem;">
                    <p style="margin: 0; opacity: 0.8;">Total Charges</p>
                    <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem;">Rs. <?php echo number_format($total, 2); ?></h3>
                </div>
            </div>
            <div class="card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                <div style="padding: 1.5rem;">
                    <p style="margin: 0; opacity: 0.8;">Pending Payment</p>
                    <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem;">Rs. <?php echo number_format($pending, 2); ?></h3>
                </div>
            </div>
            <div class="card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
                <div style="padding: 1.5rem;">
                    <p style="margin: 0; opacity: 0.8;">Paid Amount</p>
                    <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem;">Rs. <?php echo number_format($paid, 2); ?></h3>
                </div>
            </div>
        </div>

        <!-- Billing Table -->
        <div class="card">
            <div class="card-header">Billing Records</div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Bill ID</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($bills->num_rows > 0) {
                            while ($bill = $bills->fetch_assoc()) {
                                $status_color = $bill['billstatus'] == 'Paid' ? '#28a745' : '#ffc107';
                                echo "<tr>";
                                echo "<td><strong>#" . htmlspecialchars($bill['billid']) . "</strong></td>";
                                echo "<td>" . date('M d, Y', strtotime($bill['billdate'])) . "</td>";
                                echo "<td><strong>Rs. " . number_format($bill['amount'], 2) . "</strong></td>";
                                echo "<td>" . htmlspecialchars($bill['description']) . "</td>";
                                echo "<td>";
                                echo "<span style='background: " . $status_color . "; color: white; padding: 0.4rem 0.8rem; border-radius: 4px; font-size: 0.85rem;'>";
                                echo htmlspecialchars($bill['billstatus']);
                                echo "</span>";
                                echo "</td>";
                                echo "<td>";
                                if ($bill['billstatus'] == 'Pending') {
                                    echo "<button class='btn btn-sm btn-success' onclick='payBill(" . $bill['billid'] . ", " . $bill['amount'] . ")'>Pay</button>";
                                } else {
                                    echo "<span style='color: #28a745;'>Paid</span>";
                                }
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center'>No billing records</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function payBill(billid, amount) {
            if (confirm('Process payment of Rs. ' + parseFloat(amount).toFixed(2) + '?')) {
                // In a real system, this would integrate with a payment gateway
                alert('Redirecting to payment gateway...\n\nNote: Payment gateway integration pending.');
                // window.location.href = '../payments/process.php?billid=' + billid;
            }
        }
    </script>

    <style>
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        .table thead {
            background: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
        }
        .table th, .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        .table tbody tr:hover {
            background: #f9f9f9;
        }
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-sm {
            padding: 0.3rem 0.6rem;
            font-size: 0.85rem;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-success:hover {
            background: #218838;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            font-weight: 600;
        }
        .card-body {
            padding: 1.5rem;
        }
        .text-center {
            text-align: center;
        }
    </style>
</body>
</html>


