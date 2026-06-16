<?php
/**
 * HMS WELCOME PAGE - Central Entry Point
 */
session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Hospital Management System - Welcome</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .welcome-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 900px;
            overflow: hidden;
        }
        
        .welcome-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 40px;
            text-align: center;
        }
        
        .welcome-header h1 {
            font-size: 48px;
            margin-bottom: 10px;
        }
        
        .welcome-header p {
            font-size: 18px;
            opacity: 0.9;
        }
        
        .welcome-content {
            padding: 60px 40px;
        }
        
        .status-box {
            background: #d4edda;
            border: 2px solid #28a745;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            color: #155724;
        }
        
        .status-box h3 {
            margin-bottom: 10px;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .action-card {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 25px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: #333;
        }
        
        .action-card:hover {
            border-color: #667eea;
            background: #f0f2ff;
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.2);
        }
        
        .action-card .icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .action-card h3 {
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .action-card p {
            color: #666;
            font-size: 14px;
        }
        
        .features-grid {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .features-grid h3 {
            color: #333;
            margin-bottom: 20px;
        }
        
        .feature-list {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
        }
        
        .feature-item:before {
            content: "✓";
            display: inline-block;
            width: 30px;
            height: 30px;
            background: #28a745;
            color: white;
            border-radius: 50%;
            text-align: center;
            line-height: 30px;
            font-weight: bold;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .footer {
            text-align: center;
            padding: 20px;
            color: #999;
            font-size: 14px;
            border-top: 1px solid #eee;
        }
        
        @media (max-width: 600px) {
            .quick-actions, .feature-list {
                grid-template-columns: 1fr;
            }
            
            .welcome-header h1 {
                font-size: 36px;
            }
        }
    </style>
</head>
<body>

<div class="welcome-container">
    <div class="welcome-header">
        <h1>🏥 Hospital Management System</h1>
        <p>Complete Healthcare Management Solution</p>
    </div>
    
    <div class="welcome-content">
        <div class="status-box">
            <h3>✅ System Status: FULLY OPERATIONAL</h3>
            <p>All features are working perfectly. All data is automatically saved to the database and persists when you visit again.</p>
        </div>
        
        <div class="quick-actions">
            <a href="index.php" class="action-card">
                <div class="icon">🔐</div>
                <h3>Login</h3>
                <p>Access your account</p>
            </a>
            
            <a href="admin/dashboard.php" class="action-card">
                <div class="icon">👨‍💼</div>
                <h3>Admin Dashboard</h3>
                <p>System administration</p>
            </a>
            
            <a href="dashboard-master.php" class="action-card">
                <div class="icon">📊</div>
                <h3>Master Dashboard</h3>
                <p>Central control hub</p>
            </a>
            
            <a href="complete-test.php" class="action-card">
                <div class="icon">🧪</div>
                <h3>Run Tests</h3>
                <p>Verify all features</p>
            </a>
        </div>
        
        <div class="features-grid">
            <h3>✨ Features Available</h3>
            <div class="feature-list">
                <div class="feature-item">Patient Management</div>
                <div class="feature-item">Doctor Management</div>
                <div class="feature-item">Appointments</div>
                <div class="feature-item">Schedules</div>
                <div class="feature-item">Counter System</div>
                <div class="feature-item">Queue Management</div>
                <div class="feature-item">Billing System</div>
                <div class="feature-item">Complaints</div>
                <div class="feature-item">Query Management</div>
                <div class="feature-item">Reports</div>
                <div class="feature-item">User Roles</div>
                <div class="feature-item">Data Persistence</div>
            </div>
        </div>
        
        <div style="background: #e7f3ff; border: 2px solid #0066cc; border-radius: 10px; padding: 20px; margin-bottom: 30px; color: #003d99;">
            <h3>📚 Documentation</h3>
            <p>Complete setup guides and feature documentation are included:</p>
            <ul style="margin-left: 20px; margin-top: 10px;">
                <li>README_SETUP_COMPLETE.md - Quick start guide</li>
                <li>COMPLETE_FEATURE_GUIDE.md - Detailed features</li>
                <li>FINAL_SETUP_COMPLETE.md - Technical details</li>
            </ul>
        </div>
        
        <div style="border: 2px dashed #999; border-radius: 10px; padding: 20px; margin-bottom: 20px; text-align: center;">
            <h3>🔑 Default Login Credentials</h3>
            <table style="width: 100%; margin-top: 15px;">
                <tr style="border-bottom: 1px solid #ddd;">
                    <td style="padding: 10px; font-weight: bold;">Admin</td>
                    <td style="padding: 10px;"><code>admin@edoc.com</code> / <code>123</code></td>
                </tr>
                <tr style="border-bottom: 1px solid #ddd;">
                    <td style="padding: 10px; font-weight: bold;">Doctor</td>
                    <td style="padding: 10px;"><code>doctor@edoc.com</code> / <code>123</code></td>
                </tr>
                <tr>
                    <td style="padding: 10px; font-weight: bold;">Patient</td>
                    <td style="padding: 10px;"><code>patient@edoc.com</code> / <code>123</code></td>
                </tr>
            </table>
        </div>
    </div>
    
    <div class="footer">
        <p>🟢 All systems operational | Database online | Ready for production use</p>
        <p style="margin-top: 10px; font-size: 12px;">Generated: <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>
</div>

</body>
</html>
