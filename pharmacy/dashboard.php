<?php
/**
 * Pharmacy Dashboard - Prescription Management & Verification
 */

session_start();
if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'h') {
    header('Location: ../index.php');
    exit;
}

include __DIR__ . '/../config/connection.php';

$message = '';
$error = '';

// Get statistics
$pending_rx = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status IN ('draft', 'validated', 'signed', 'sent_to_pharmacy')")->fetch_assoc()['count'] ?? 0;
$verified_rx = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'sent_to_pharmacy'")->fetch_assoc()['count'] ?? 0;
$completed_rx = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'dispensed'")->fetch_assoc()['count'] ?? 0;

// Get pending prescriptions with patient info
$pending_query = $database->query("
    SELECT 
        pr.prescription_id,
        pr.patient_id,
        pr.created_at,
        pr.status,
        p.pname,
        p.pemail,
        COUNT(DISTINCT pi.item_id) as drug_count
    FROM prescriptions pr
    LEFT JOIN patient p ON pr.patient_id = p.pid
    LEFT JOIN prescription_items pi ON pr.prescription_id = pi.prescription_id
    WHERE pr.status IN ('draft', 'validated', 'signed', 'sent_to_pharmacy')
    GROUP BY pr.prescription_id
    ORDER BY pr.created_at DESC
    LIMIT 50
");
$pending_list = $pending_query->fetch_all(MYSQLI_ASSOC) ?: [];

// Get today's statistics
$today_new = $database->query("
    SELECT COUNT(DISTINCT pr.prescription_id) as count 
    FROM prescriptions pr 
    WHERE DATE(pr.created_at) = CURDATE()
")->fetch_assoc()['count'] ?? 0;

$today_verified = $database->query("
    SELECT COUNT(DISTINCT pr.prescription_id) as count 
    FROM prescriptions pr 
    WHERE DATE(pr.created_at) = CURDATE() AND pr.status = 'sent_to_pharmacy'
")->fetch_assoc()['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Dashboard - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f5f5; }
        .navbar { background: #2c3e50; color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .navbar-brand { font-size: 1.5rem; font-weight: bold; }
        .navbar-menu { list-style: none; display: flex; gap: 2rem; }
        .navbar-menu a { color: white; text-decoration: none; }
        .navbar-menu a:hover { color: #3498db; }
        .navbar-user { display: flex; gap: 1rem; align-items: center; }
        .btn { padding: 0.75rem 1.5rem; border-radius: 5px; border: none; cursor: pointer; text-decoration: none; display: inline-block; font-weight: bold; }
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-success { background: #27ae60; color: white; }
        .btn-success:hover { background: #229954; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-danger:hover { background: #c0392b; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 1rem; }
        h1 { color: #2c3e50; margin-bottom: 2rem; border-bottom: 3px solid #3498db; padding-bottom: 1rem; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border-left: 4px solid; }
        .stat-card.pending { border-left-color: #e67e22; }
        .stat-card.verified { border-left-color: #3498db; }
        .stat-card.completed { border-left-color: #27ae60; }
        .stat-label { font-size: 0.9rem; color: #7f8c8d; }
        .stat-value { font-size: 2.5rem; font-weight: bold; margin: 0.5rem 0; }
        
        .card { background: white; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); overflow: hidden; margin-bottom: 2rem; }
        .card-header { background: #34495e; color: white; padding: 1rem; font-weight: bold; }
        .card-body { padding: 1.5rem; }
        
        table { width: 100%; border-collapse: collapse; }
        th { background: #34495e; color: white; padding: 1rem; text-align: left; }
        td { padding: 0.75rem; border-bottom: 1px solid #ecf0f1; }
        tr:hover { background: #f9f9f9; }
        
        .message { background: #d4edda; color: #155724; padding: 1rem; border-radius: 5px; margin-bottom: 1rem; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 1rem; border-left: 4px solid #dc3545; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<!-- Main Content -->
<div class="container">
    <h1>💊 Pharmacy Dashboard</h1>
    
    <?php if ($message): ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card pending">
            <div class="stat-label">⏳ Pending Verification</div>
            <div class="stat-value"><?php echo $pending_rx; ?></div>
        </div>
        <div class="stat-card verified">
            <div class="stat-label">✓ Verified</div>
            <div class="stat-value"><?php echo $verified_rx; ?></div>
        </div>
        <div class="stat-card completed">
            <div class="stat-label">✓ Completed</div>
            <div class="stat-value"><?php echo $completed_rx; ?></div>
        </div>
        <div class="stat-card pending">
            <div class="stat-label">📅 Today - New</div>
            <div class="stat-value"><?php echo $today_new; ?></div>
        </div>
        <div class="stat-card verified">
            <div class="stat-label">📅 Today - Verified</div>
            <div class="stat-value"><?php echo $today_verified; ?></div>
        </div>
    </div>
    
    <!-- Pending Prescriptions -->
    <div class="card">
        <div class="card-header">📋 Pending & Verified Prescriptions (Last 50)</div>
        <div class="card-body">
            <div style="margin-bottom: 1.5rem;">
                <form action="../modules/admin/patient_lookup.php" method="GET" style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <input type="number" name="patient_id" placeholder="Enter Patient ID" min="1" style="padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px; flex: 1; min-width: 200px;">
                    <button type="submit" class="btn btn-primary">View Patient Record</button>
                </form>
            </div>
            <?php if (count($pending_list) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Rx ID</th>
                            <th>Patient</th>
                            <th>Date</th>
                            <th>Drugs</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_list as $rx): ?>
                            <tr>
                                <td><strong>#<?php echo $rx['prescription_id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($rx['pname'] ?? 'N/A'); ?></td>
                                <td><?php echo date('M d, Y', strtotime($rx['created_at'])); ?></td>
                                <td><?php echo $rx['drug_count']; ?> drug(s)</td>
                                <td>
                                    <span style="background: <?php echo $rx['status'] == 'verified' ? '#d4edda' : '#fff3cd'; ?>; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.85rem;">
                                        <?php echo ucfirst($rx['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="prescription_verification.php?prescription_id=<?php echo $rx['prescription_id']; ?>" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.85rem;">Review</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #7f8c8d; padding: 2rem;">✓ No pending prescriptions</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">🔧 Quick Actions</div>
        <div class="card-body" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem;">
            <a href="prescription_verification.php" class="btn btn-primary">📋 Verify Prescriptions</a>
            <a href="../modules/admin/dashboard.php" class="btn btn-primary">📊 Back to Admin</a>
            <a href="../logout.php" class="btn btn-danger">🚪 Logout</a>
        </div>
    </div>
    
</div>

</body>
</html>

