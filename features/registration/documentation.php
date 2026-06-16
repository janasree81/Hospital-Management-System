<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration System Documentation</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px; border-radius: 8px; margin-bottom: 30px; }
        h1 { margin-bottom: 10px; font-size: 28px; }
        .subtitle { opacity: 0.9; font-size: 14px; }
        .nav { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .nav-btn { background: white; padding: 15px; border-radius: 6px; text-decoration: none; color: #667eea; font-weight: 600; border: 2px solid #667eea; transition: all 0.3s; text-align: center; }
        .nav-btn:hover { background: #667eea; color: white; }
        .section { background: white; padding: 30px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #667eea; margin-bottom: 15px; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        h3 { color: #333; margin-top: 20px; margin-bottom: 10px; }
        p { color: #555; line-height: 1.8; margin-bottom: 10px; }
        ul, ol { margin-left: 20px; margin-bottom: 15px; }
        li { margin-bottom: 8px; color: #555; }
        .code-block { background: #f4f4f4; padding: 15px; border-left: 4px solid #667eea; margin: 15px 0; border-radius: 4px; font-family: monospace; overflow-x: auto; }
        .feature-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 20px 0; }
        .feature-card { background: #f9f9f9; padding: 20px; border-radius: 6px; border-left: 4px solid #667eea; }
        .feature-card h4 { color: #667eea; margin-bottom: 10px; }
        .feature-card p { font-size: 14px; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; border-radius: 4px; margin: 15px 0; }
        .success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; border-radius: 4px; margin: 15px 0; }
        .back-btn { display: inline-block; background: #667eea; color: white; padding: 12px 25px; border-radius: 6px; text-decoration: none; margin-bottom: 20px; }
        .back-btn:hover { background: #764ba2; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; font-weight: 600; color: #333; }
        tr:hover { background: #f5f5f5; }
    </style>
</head>
<body>
    <div class="container">
        <a href="admin_dashboard.php" class="back-btn">← Back to Dashboard</a>
        
        <div class="header">
            <h1>📖 Registration System Documentation</h1>
            <p class="subtitle">Complete guide to using the Hospital Management System's Registration Module</p>
        </div>

        <div class="nav">
            <a href="#overview" class="nav-btn">Overview</a>
            <a href="#online" class="nav-btn">Online Registration</a>
            <a href="#kiosk" class="nav-btn">Kiosk Registration</a>
            <a href="#queue" class="nav-btn">Queue Management</a>
            <a href="#appointments" class="nav-btn">Appointments</a>
            <a href="#troubleshoot" class="nav-btn">Troubleshooting</a>
        </div>

        <!-- Overview Section -->
        <div class="section" id="overview">
            <h2>🏥 System Overview</h2>
            <p>The Registration System is designed to manage patient appointments, queue management, and appointment scheduling. It supports multiple registration channels and provides real-time queue tracking.</p>
            
            <h3>Key Features:</h3>
            <div class="feature-grid">
                <div class="feature-card">
                    <h4>👥 Online Registration</h4>
                    <p>Patients can book appointments via the web portal without visiting the facility.</p>
                </div>
                <div class="feature-card">
                    <h4>🖥️ Kiosk Registration</h4>
                    <p>Self-service kiosks at the hospital for on-site registration and check-in.</p>
                </div>
                <div class="feature-card">
                    <h4>📊 Queue Management</h4>
                    <p>Real-time management of patient queues with token/ticket system.</p>
                </div>
                <div class="feature-card">
                    <h4>📅 Appointment Scheduling</h4>
                    <p>Doctor-wise appointment slots with availability management.</p>
                </div>
                <div class="feature-card">
                    <h4>🔔 Reminders</h4>
                    <p>Automated SMS/email reminders for upcoming appointments.</p>
                </div>
                <div class="feature-card">
                    <h4>💳 Payment Processing</h4>
                    <p>Multiple payment methods: Cash, Card, Insurance, Online.</p>
                </div>
            </div>
        </div>

        <!-- Online Registration -->
        <div class="section" id="online">
            <h2>💻 Online Registration</h2>
            <p>Patients can register for appointments through the web portal.</p>
            
            <h3>Steps:</h3>
            <ol>
                <li>Click "Online Registration" button</li>
                <li>Fill in patient details (Name, Email, Phone, DOB)</li>
                <li>Select appointment date and time</li>
                <li>Choose department and doctor preference</li>
                <li>Enter appointment reason</li>
                <li>Select payment method</li>
                <li>Click "Register" to complete</li>
            </ol>

            <h3>Fields Required:</h3>
            <table>
                <tr>
                    <th>Field</th>
                    <th>Description</th>
                    <th>Required</th>
                </tr>
                <tr>
                    <td>First Name</td>
                    <td>Patient's first name</td>
                    <td>✓</td>
                </tr>
                <tr>
                    <td>Last Name</td>
                    <td>Patient's last name</td>
                    <td>✓</td>
                </tr>
                <tr>
                    <td>Email</td>
                    <td>Patient's email address</td>
                    <td>✓</td>
                </tr>
                <tr>
                    <td>Phone</td>
                    <td>Contact phone number</td>
                    <td>✓</td>
                </tr>
                <tr>
                    <td>Date of Birth</td>
                    <td>Patient's DOB (YYYY-MM-DD)</td>
                    <td>✓</td>
                </tr>
                <tr>
                    <td>Gender</td>
                    <td>Male/Female/Other</td>
                    <td>✗</td>
                </tr>
                <tr>
                    <td>Appointment Date</td>
                    <td>Desired appointment date</td>
                    <td>✓</td>
                </tr>
                <tr>
                    <td>Appointment Time</td>
                    <td>Desired appointment time</td>
                    <td>✓</td>
                </tr>
            </table>

            <div class="success">
                <strong>✓ Success:</strong> After successful registration, you'll receive a confirmation with your token number and appointment details.
            </div>
        </div>

        <!-- Kiosk Registration -->
        <div class="section" id="kiosk">
            <h2>🖥️ Kiosk Registration</h2>
            <p>Hospital staff can use kiosks for patient check-in and registration.</p>
            
            <h3>Features:</h3>
            <ul>
                <li>Touchscreen interface for easy navigation</li>
                <li>Receipt printing with appointment details</li>
                <li>Offline mode with automatic sync</li>
                <li>Multi-language support</li>
                <li>Real-time queue updates</li>
            </ul>

            <h3>Operating the Kiosk:</h3>
            <ol>
                <li>Patient approaches the kiosk</li>
                <li>Select "New Registration" or "Check-in"</li>
                <li>Fill patient details on screen</li>
                <li>Select appointment preferences</li>
                <li>Confirm payment method</li>
                <li>Print receipt with token number</li>
            </ol>

            <div class="warning">
                <strong>⚠️ Note:</strong> Kiosk devices sync with the main system periodically. In case of network outage, kiosks save data locally and sync when connection is restored.
            </div>
        </div>

        <!-- Queue Management -->
        <div class="section" id="queue">
            <h2>📊 Queue Management</h2>
            <p>Manage patient queues in real-time. Access the Queue Management interface to call patients, update status, and manage wait times.</p>
            
            <h3>Queue Management Functions:</h3>
            <ul>
                <li><strong>Call Next Patient:</strong> Automatically calls the next waiting patient and displays on the digital board</li>
                <li><strong>Update Status:</strong> Change patient status (Waiting → Called → In Progress → Completed)</li>
                <li><strong>No-Show Mark:</strong> Mark patients who don't appear within the call timeout</li>
                <li><strong>Priority Reorder:</strong> Move emergency cases to the front of the queue</li>
                <li><strong>Pause Queue:</strong> Temporarily stop calling patients</li>
                <li><strong>View Statistics:</strong> See queue metrics and wait times</li>
            </ul>

            <h3>Staff Permissions:</h3>
            <table>
                <tr>
                    <th>Staff Role</th>
                    <th>Can Call</th>
                    <th>Can Mark Completed</th>
                    <th>Can Reorder</th>
                </tr>
                <tr>
                    <td>Receptionist</td>
                    <td>✓</td>
                    <td>✓</td>
                    <td>✗</td>
                </tr>
                <tr>
                    <td>Doctor</td>
                    <td>✓</td>
                    <td>✓</td>
                    <td>✓</td>
                </tr>
                <tr>
                    <td>Admin</td>
                    <td>✓</td>
                    <td>✓</td>
                    <td>✓</td>
                </tr>
            </table>

            <div class="success">
                <strong>✓ Tip:</strong> Use the "No-Show Mark" feature after 10 minutes of the scheduled time to free up the queue.
            </div>
        </div>

        <!-- Appointments -->
        <div class="section" id="appointments">
            <h2>📅 Appointment Management</h2>
            
            <h3>Creating Appointment Slots:</h3>
            <p>To create appointment slots for doctors, go to the Admin Dashboard:</p>
            <ol>
                <li>Select a doctor from the dropdown</li>
                <li>Choose start and end dates</li>
                <li>Set slot duration (15, 30, 45, or 60 minutes)</li>
                <li>Select multiple time slots</li>
                <li>Click "Create Slots"</li>
            </ol>

            <div class="code-block">
Example: Create 30-minute slots for Dr. Smith from 1/2/2025 to 1/7/2025
- Select: Dr. Smith
- Start Date: 2025-01-02
- End Date: 2025-01-07
- Duration: 30 minutes
- Times: 09:00, 10:00, 11:00, 14:00, 15:00, 16:00
            </div>

            <h3>Viewing Available Slots:</h3>
            <ul>
                <li>Green = Available slots</li>
                <li>Yellow = Almost full (1-2 spots left)</li>
                <li>Red = Completely booked</li>
            </ul>
        </div>

        <!-- Troubleshooting -->
        <div class="section" id="troubleshoot">
            <h2>🔧 Troubleshooting</h2>
            
            <h3>❌ "System Not Initialized" Error</h3>
            <p><strong>Solution:</strong> Run the setup script to create database tables.</p>
            <p>Go to: Admin Dashboard → Setup Registration System</p>

            <h3>❌ Registration Not Saving</h3>
            <p><strong>Possible Causes:</strong></p>
            <ul>
                <li>Database connection issue - Check database credentials</li>
                <li>Missing required fields - Ensure all marked fields are filled</li>
                <li>Invalid appointment date - Date must be today or in the future</li>
                <li>Slot not available - Try selecting a different time</li>
            </ul>

            <h3>❌ Queue Not Updating</h3>
            <p><strong>Solution:</strong></p>
            <ul>
                <li>Refresh the page (Ctrl+F5)</li>
                <li>Check browser console for errors (F12)</li>
                <li>Verify database connection</li>
                <li>Restart queue management interface</li>
            </ul>

            <h3>❌ Can't Access Kiosk Integration</h3>
            <p><strong>Solution:</strong> Ensure kiosk device is connected to the network and has the latest software version.</p>

            <h3>❌ Reminders Not Sending</h3>
            <p><strong>Check:</strong> Enable SMS/Email reminders in Queue Settings. Verify gateway credentials are configured.</p>

            <div class="warning">
                <strong>⚠️ Important:</strong> For technical support, contact the system administrator with:
                <ul style="margin-top: 10px;">
                    <li>Error message screenshot</li>
                    <li>Steps to reproduce the issue</li>
                    <li>Browser console error (F12)</li>
                    <li>System logs from admin panel</li>
                </ul>
            </div>
        </div>

        <div class="section">
            <h3>📞 Support</h3>
            <p>For any issues or questions about the Registration System, contact the Hospital IT Department or System Administrator.</p>
            <p><strong>Email:</strong> support@hospital.com</p>
            <p><strong>Phone:</strong> +1-800-HOSPITAL</p>
        </div>

        <a href="admin_dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>
</body>
</html>
