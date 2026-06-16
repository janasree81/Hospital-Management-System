<?php
session_start();
include 'config/connection.php';
/** @var mysqli $database */

// Get recent registrations
$recent_patients = $database->query("
    SELECT p.pid, p.pemail, p.pname, p.ppassword, p.ptel, p.pdob, p.pstatus, 
           (SELECT COUNT(*) FROM webuser WHERE email = p.pemail) as has_webuser
    FROM patient p 
    ORDER BY p.pid DESC 
    LIMIT 15
");

// Get webuser count
$webuser_count = $database->query("SELECT COUNT(*) as count FROM webuser")->fetch_assoc();

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Registration Test - HMS</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background: #f5f5f5; 
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        .container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        h1 { color: #667eea; margin-top: 0; }
        h2 { color: #333; border-bottom: 2px solid #667eea; padding-bottom: 0.5rem; }
        table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
        th { background: #667eea; color: white; padding: 0.75rem; text-align: left; }
        td { padding: 0.75rem; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f9f9f9; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .status { padding: 0.5rem 1rem; border-radius: 4px; display: inline-block; }
        .status.active { background: #d4edda; color: #155724; }
        .status.inactive { background: #f8d7da; color: #721c24; }
        .test-form {
            background: #f9f9f9;
            padding: 1.5rem;
            border-radius: 6px;
            margin: 1rem 0;
        }
        .test-form input { padding: 0.5rem; margin-right: 0.5rem; }
        button { 
            background: #667eea; 
            color: white; 
            border: none; 
            padding: 0.5rem 1.5rem; 
            border-radius: 4px; 
            cursor: pointer;
        }
        button:hover { background: #764ba2; }
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin: 1rem 0;
        }
        .stat-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 6px;
            text-align: center;
        }
        .stat-number { font-size: 2.5rem; font-weight: bold; }
        .stat-label { font-size: 0.9rem; opacity: 0.9; }
    </style>
</head>
<body>
    <div class="container">
        <h1>✅ Registration & Database Test</h1>
        
        <div class="stats">
            <div class="stat-box">
                <div class="stat-number"><?php echo $recent_patients->num_rows; ?></div>
                <div class="stat-label">Recent Patients</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $webuser_count['count']; ?></div>
                <div class="stat-label">Webuser Records</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo "✅"; ?></div>
                <div class="stat-label">Database Connected</div>
            </div>
        </div>
        
        <h2>📝 Latest Patient Registrations</h2>
        <?php if ($recent_patients->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>PID</th>
                        <th>Email</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Password</th>
                        <th>Status</th>
                        <th>In Webuser?</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($patient = $recent_patients->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo $patient['pid']; ?></strong></td>
                        <td><code><?php echo $patient['pemail']; ?></code></td>
                        <td><?php echo $patient['pname']; ?></td>
                        <td><?php echo $patient['ptel']; ?></td>
                        <td><code><?php echo $patient['ppassword']; ?></code></td>
                        <td>
                            <span class="status <?php echo $patient['pstatus'] == 1 ? 'active' : 'inactive'; ?>">
                                <?php echo $patient['pstatus'] == 1 ? '✅ Active' : '❌ Inactive'; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($patient['has_webuser'] == 1): ?>
                                <span class="success">✅ Yes</span>
                            <?php else: ?>
                                <span class="error">❌ No</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color: #dc3545; font-weight: bold;">❌ No patients found in database!</p>
        <?php endif; ?>
        
        <div class="test-form">
            <h3>🔗 Quick Links</h3>
            <p>
                <a href="register.php" style="display: inline-block; background: #667eea; color: white; padding: 0.75rem 1.5rem; border-radius: 4px; text-decoration: none; margin-right: 1rem;">📝 Go to Registration Page</a>
                <a href="patient_login.php" style="display: inline-block; background: #764ba2; color: white; padding: 0.75rem 1.5rem; border-radius: 4px; text-decoration: none;">🔐 Go to Login Page</a>
            </p>
        </div>
    </div>
</body>
</html>
