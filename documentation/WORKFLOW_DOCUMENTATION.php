<?php
/**
 * HOSPITAL MANAGEMENT SYSTEM - COMPLETE WORKFLOW DOCUMENTATION
 * 
 * This page explains the complete patient registration and queue management workflow
 * After implementing Options A, B, C, and D
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HMS Workflow Documentation</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
            background: #f5f5f5;
            line-height: 1.6;
            color: #333;
        }

        h1 {
            color: #667eea;
            border-bottom: 3px solid #667eea;
            padding-bottom: 1rem;
        }

        h2 {
            color: #764ba2;
            margin-top: 2rem;
        }

        h3 {
            color: #4facfe;
        }

        .workflow-section {
            background: white;
            padding: 2rem;
            margin: 1.5rem 0;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .flow-diagram {
            background: #f0f0f0;
            padding: 1.5rem;
            border-left: 5px solid #667eea;
            margin: 1rem 0;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            overflow-x: auto;
        }

        .option-box {
            background: #e3f2fd;
            border-left: 5px solid #1976d2;
            padding: 1.5rem;
            margin: 1rem 0;
            border-radius: 4px;
        }

        .option-box strong {
            color: #1976d2;
        }

        .step-list {
            list-style: none;
            padding: 0;
        }

        .step-list li {
            margin: 1rem 0;
            padding: 1rem;
            background: #f9f9f9;
            border-left: 4px solid #667eea;
            border-radius: 4px;
        }

        .step-list li strong {
            color: #667eea;
        }

        .table-container {
            overflow-x: auto;
            margin: 1.5rem 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        table th {
            background: #667eea;
            color: white;
            padding: 1rem;
            text-align: left;
        }

        table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }

        table tr:hover {
            background: #f9f9f9;
        }

        .url-box {
            background: #f5f5f5;
            border: 1px solid #ddd;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            margin: 0.5rem 0;
        }

        .status-ready {
            background: #c8e6c9;
            color: #1b5e20;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            display: inline-block;
        }

        .warning {
            background: #fff3cd;
            border-left: 5px solid #ff9800;
            padding: 1rem;
            border-radius: 4px;
            margin: 1rem 0;
        }

        .info {
            background: #d1ecf1;
            border-left: 5px solid #0c5460;
            padding: 1rem;
            border-radius: 4px;
            margin: 1rem 0;
        }

        .back-button {
            display: inline-block;
            margin-top: 2rem;
            padding: 0.75rem 1.5rem;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            border: none;
            cursor: pointer;
        }

        .back-button:hover {
            background: #5568d3;
        }

        .flow-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin: 1.5rem 0;
        }

        .flow-card {
            background: white;
            border: 2px solid #667eea;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
        }

        .flow-card h3 {
            margin-top: 0;
        }

        .flow-card .icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <h1>🏥 Hospital Management System - Complete Patient Workflow</h1>

    <div class="info">
        <strong>✅ Status:</strong> All 4 workflow options have been implemented and integrated. The system now has a unified patient management flow.
    </div>

    <!-- === OVERVIEW === -->
    <div class="workflow-section">
        <h2>📋 System Overview</h2>
        <p>The HMS now supports <strong>three registration channels</strong> (Online, Kiosk, Manual Admin Entry) that all feed into <strong>one queue management system</strong>. All patients are visible from the admin dashboard with real-time queue status.</p>

        <h3>Key Components:</h3>
        <div class="flow-grid">
            <div class="flow-card">
                <div class="icon">📱</div>
                <h3>Online Registration</h3>
                <p>Patients self-register via web form</p>
            </div>
            <div class="flow-card">
                <div class="icon">🖥️</div>
                <h3>Kiosk Registration</h3>
                <p>Patients register at physical kiosk</p>
            </div>
            <div class="flow-card">
                <div class="icon">👨‍💼</div>
                <h3>Admin Manual Entry</h3>
                <p>Staff enter patient details directly</p>
            </div>
            <div class="flow-card">
                <div class="icon">📊</div>
                <h3>Unified Queue</h3>
                <p>All patients in one queue system</p>
            </div>
        </div>
    </div>

    <!-- === OPTION A === -->
    <div class="workflow-section">
        <h2>✅ Option A: Online Registration → Auto Queue Entry</h2>
        <p>When a patient registers online, they are automatically added to the queue system.</p>

        <h3>What Happens:</h3>
        <ol class="step-list">
            <li>
                <strong>1. Patient Registers:</strong>
                <br/>Patient visits <code>/register.php</code>, fills form with email, phone, DOB, address
            </li>
            <li>
                <strong>2. Patient Record Created:</strong>
                <br/>System inserts record into <code>patient</code> table with auto-generated PID (Patient ID)
            </li>
            <li>
                <strong>3. Queue Entry Auto-Created:</strong>
                <br/>NEW: System automatically inserts entry into <code>queue_management</code> table
            </li>
            <li>
                <strong>4. Token Generated:</strong>
                <br/>Unique token format: <code>PID-YYMMDD-#### </code><br/>
                Example: <code>PID-260216-0001</code>
            </li>
            <li>
                <strong>5. Patient Sees Success:</strong>
                <br/>Success message shows token: "Your Queue Token: PID-260216-0001"
            </li>
        </ol>

        <h3>Database Flow:</h3>
        <div class="flow-diagram">
register.php
    ↓
INSERT INTO patient (email, phone, dob, address...)
    ↓ (PID generated)
INSERT INTO queue_management (patient_id, token_number, status='waiting'...)
    ↓
Patient can login & see their queue status
        </div>

        <h3>Database Tables Involved:</h3>
        <ul>
            <li><code>patient</code> - Main patient record</li>
            <li><code>queue_management</code> - Queue entry with token</li>
            <li><code>webuser</code> - Login credentials</li>
        </ul>

        <div class="url-box">
            📍 URL: http://localhost/hms/register.php
        </div>
    </div>

    <!-- === OPTION B === -->
    <div class="workflow-section">
        <h2>✅ Option B: Kiosk Registration → Auto Patient Record</h2>
        <p>When a patient registers at the kiosk, a patient record is automatically created, then added to queue.</p>

        <h3>What Happens:</h3>
        <ol class="step-list">
            <li>
                <strong>1. Patient Uses Kiosk:</strong>
                <br/>Visits <code>/registration/kiosk_registration.php</code>, enters details on touchscreen
            </li>
            <li>
                <strong>2. Kiosk Saves Offline:</strong>
                <br/>Form submitted to <code>offline_sync_api.php?action=save_offline</code>
            </li>
            <li>
                <strong>3. Patient Record AUTO-Created:</strong>
                <br/>NEW: System checks if patient exists by email/phone
                <br/>If NO: Creates new patient record in <code>patient</code> table
                <br/>If YES: Uses existing patient ID
            </li>
            <li>
                <strong>4. Queue Entry Created:</strong>
                <br/>Inserts into <code>queue_management</code> with kiosk registration token
                <br/>Token format: <code>APT-YYMMDD-####</code><br/>
                Example: <code>APT-260216-0001</code>
            </li>
            <li>
                <strong>5. Kiosk Displays Token:</strong>
                <br/>Shows large token on screen for patient to note
            </li>
        </ol>

        <h3>Database Flow:</h3>
        <div class="flow-diagram">
kiosk_registration.php
    ↓
offline_sync_api.php (save_offline)
    ↓
Check if patient EXISTS (by email/phone)
    ├─ IF NO: INSERT INTO patient (creates new PID)
    └─ IF YES: Use existing PID
    ↓
INSERT INTO appointment_registrations (reg_id)
INSERT INTO queue_management (patient_id, token_number...)
    ↓
Return token to kiosk display
        </div>

        <h3>Key Difference from Before:</h3>
        <div class="option-box">
            <strong>BEFORE:</strong> Kiosk only created appointment_registrations. Admin couldn't see patient in patient list.
            <br/><br/>
            <strong>NOW:</strong> Kiosk creates patient record. Patient visible everywhere with PID.
        </div>

        <div class="url-box">
            📍 URLs:
            <br/>Kiosk Registration: http://localhost/hms/registration/kiosk_registration.php
            <br/>API: http://localhost/hms/registration/offline_sync_api.php
        </div>
    </div>

    <!-- === OPTION C === -->
    <div class="workflow-section">
        <h2>✅ Option C: Unified Patient Dashboard for Admin</h2>
        <p>Admin can see ALL patients from all sources (online, kiosk, manual) in ONE dashboard with real-time queue status.</p>

        <h3>What Admin Sees:</h3>
        <ul>
            <li>✅ All online-registered patients</li>
            <li>✅ All kiosk-registered patients</li>
            <li>✅ All manually-entered patients</li>
            <li>✅ Real-time queue status (Waiting, Called, In Progress, Completed, No Show)</li>
            <li>✅ Patient tokens with appointment dates/times</li>
            <li>✅ Source of registration (Online, Kiosk, Manual)</li>
        </ul>

        <h3>Dashboard Features:</h3>
        <ol class="step-list">
            <li>
                <strong>Statistics Cards:</strong>
                <br/>Shows total patients, waiting count, completed count, no-show count
            </li>
            <li>
                <strong>Filter by Status:</strong>
                <br/>View All / Waiting / Called / Completed / No Show
            </li>
            <li>
                <strong>Search Functionality:</strong>
                <br/>Search by name, email, phone number, or token
            </li>
            <li>
                <strong>Quick Actions:</strong>
                <br/>View patient details or edit patient information
            </li>
            <li>
                <strong>Registration Source Badge:</strong>
                <br/>Color-coded: Online (blue), Kiosk (purple), Manual (green)
            </li>
        </ol>

        <h3>Database Query (Simplified):</h3>
        <div class="flow-diagram">
UNION QUERY:
├─ SELECT FROM patient p
│  LEFT JOIN queue_management q ON p.pid = q.patient_id
│
└─ SELECT FROM appointment_registrations ar
   LEFT JOIN queue_management q ON ar.patient_id = q.patient_id

ORDER BY appointment_date DESC, queue_number ASC
        </div>

        <div class="url-box">
            📍 URL: http://localhost/hms/admin/unified_patients.php
            <br/>📌 Accessible only to admin users
        </div>

        <h3>Workflow Connection:</h3>
        <div class="option-box">
            When patient registers (any method) → Gets added to queue → Appears on unified dashboard
        </div>
    </div>

    <!-- === OPTION D === -->
    <div class="workflow-section">
        <h2>✅ Option D: Kiosk Check-In System</h2>
        <p>Existing patients can check in via phone number or QR code to update their queue status in real-time.</p>

        <h3>Use Case:</h3>
        <p>Patient has an appointment scheduled. They arrive at hospital and use kiosk to check in, which:</p>
        <ul>
            <li>Updates their queue status from "Waiting" to "Called"</li>
            <li>Records check-in time</li>
            <li>Displays their position in queue</li>
            <li>Generates/displays their token number</li>
        </ul>

        <h3>Check-In Methods:</h3>
        <ol class="step-list">
            <li>
                <strong>Method 1: QR Code Scan</strong>
                <br/>Patient scans their appointment card QR code
                <br/>QR contains: <code>HMS|PID:123|NAME:John|EMAIL:john@email.com</code>
            </li>
            <li>
                <strong>Method 2: Phone Number</strong>
                <br/>Patient enters their phone number registered in system
                <br/>Example: <code>0312-3456789</code>
            </li>
        </ol>

        <h3>What Happens During Check-In:</h3>
        <ol class="step-list">
            <li>
                <strong>1. Patient Input:</strong>
                <br/>Patient either scans QR or enters phone number
            </li>
            <li>
                <strong>2. Patient Found:</strong>
                <br/>System queries <code>patient</code> table to find matching record
            </li>
            <li>
                <strong>3. Check Queue for Today:</strong>
                <br/>Looks up queue_management entry for today's appointment
            </li>
            <li>
                <strong>4. Update Status:</strong>
                <br/>If appointment exists:<br/>
                <code>UPDATE queue_management SET status='called', check_in_time=NOW()</code>
                <br/><br/>
                If NO appointment (walk-in):<br/>
                Creates new queue entry with type='walk_in', generates new token
            </li>
            <li>
                <strong>5. Display Confirmation:</strong>
                <br/>Shows patient token, queue number, check-in time
                <br/>Displays message: "Please show your token to receptionist"
            </li>
        </ol>

        <h3>Database Operations:</h3>
        <div class="flow-diagram">
kiosk_checkin.php (UI)
    ↓
kiosk_checkin_api.php (Backend)
    ├─ find_patient: 
    │  SELECT pid FROM patient WHERE ptel = ? OR QR contains PID
    │
    ├─ check_in:
    │  ├─ IF appointment today:
    │  │  UPDATE queue_management SET status='called'
    │  │
    │  └─ IF walk-in:
    │     INSERT INTO queue_management (patient_id, queue_type='walk_in'...)
    │
    └─ Return token & status to display

API Response JSON:
{
  "success": true,
  "data": {
    "patient_name": "John Doe",
    "token": "PID-260216-0001",
    "queue_status": "called",
    "appointment_date": "2026-02-16"
  }
}
        </div>

        <div class="url-box">
            📍 URLs:
            <br/>Check-In UI: http://localhost/hms/registration/kiosk_checkin.php
            <br/>API: http://localhost/hms/registration/kiosk_checkin_api.php
        </div>

        <h3>UI Features:</h3>
        <ul>
            <li>Large, touchscreen-friendly buttons</li>
            <li>Mobile responsive design</li>
            <li>Real-time camera QR scanning (camera permission required)</li>
            <li>Clear error/success messages</li>
            <li>Auto-resets after check-in for next patient</li>
            <li>Shows queue information (token, position, check-in time)</li>
        </ul>
    </div>

    <!-- === COMPLETE WORKFLOW === -->
    <div class="workflow-section">
        <h2>🔄 Complete Patient Journey</h2>
        <p>Here's how all pieces work together from patient's first interaction to completion:</p>

        <h3>Day 1: Patient Registration</h3>
        <div class="option-box" style="border-left-color: #4CAF50;">
            <strong>Scenario A: Online Registration</strong>
            <br/>
            Patient → Register form → Patient created → Queue entry created → Gets token → Can login
            <br/><br/>
            Result: ✅ Visible in admin unified dashboard with status "WAITING"
        </div>

        <div class="option-box" style="border-left-color: #2196F3;">
            <strong>Scenario B: Kiosk Registration</strong>
            <br/>
            Patient → Kiosk form → Patient record created → Appointment registration → Queue entry → Token printed
            <br/><br/>
            Result: ✅ Visible in admin unified dashboard with status "WAITING"
        </div>

        <div class="option-box" style="border-left-color: #FF9800;">
            <strong>Scenario C: Admin Manual Entry</strong>
            <br/>
            Admin → Patients page → Enter all details → Patient created → Appointment scheduled → Added to queue
            <br/><br/>
            Result: ✅ Visible in admin unified dashboard with appointment and doctor assigned
        </div>

        <h3>Day 2: Patient Appointment</h3>
        <div class="option-box" style="border-left-color: #9C27B0;">
            <strong>Patient Arrives</strong>
            <br/>
            Patient → Check-in kiosk → Scan QR or enter phone → System finds patient → Updates queue status to "CALLED"
            <br/>
            → Token displayed → Ready for doctor
            <br/><br/>
            Admin sees: Queue display updates automatically → Shows patient status "Called" → Ready to call next patient
        </div>

        <h3>Admin Dashboard Real-Time View:</h3>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Token</th>
                        <th>Patient</th>
                        <th>Source</th>
                        <th>Appointment</th>
                        <th>Status</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>PID-260216-0001</td>
                        <td>John Doe</td>
                        <td><span style="background:#e3f2fd; padding:5px;">ONLINE</span></td>
                        <td>Feb 16, 09:00 AM</td>
                        <td><span style="background:#90EE90; padding:5px; border-radius:4px;">CALLED</span></td>
                        <td>Just checked in via kiosk</td>
                    </tr>
                    <tr>
                        <td>APT-260216-0002</td>
                        <td>Jane Smith</td>
                        <td><span style="background:#f3e5f5; padding:5px;">KIOSK</span></td>
                        <td>Feb 16, 09:30 AM</td>
                        <td><span style="background:#FFEB3B; padding:5px; border-radius:4px;">WAITING</span></td>
                        <td>Registered at kiosk, waiting for call</td>
                    </tr>
                    <tr>
                        <td>PID-260216-0003</td>
                        <td>Bob Wilson</td>
                        <td><span style="background:#e8f5e9; padding:5px;">MANUAL</span></td>
                        <td>Feb 16, 10:00 AM</td>
                        <td><span style="background:#FFCDD2; padding:5px; border-radius:4px;">WAITING</span></td>
                        <td>Admin created entry</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- === BENEFITS === -->
    <div class="workflow-section">
        <h2>✨ Benefits of Unified Workflow</h2>
        <ul>
            <li>
                <strong>🎯 One Source of Truth:</strong> All patient data in one place, no duplicates
            </li>
            <li>
                <strong>📊 Real-Time Visibility:</strong> Admin sees all patients with current queue status
            </li>
            <li>
                <strong>⚡ Instant Updates:</strong> Check-in updates propagate immediately to queue display
            </li>
            <li>
                <strong>🔄 Multiple Registration Channels:</strong> Patients can register online, at kiosk, or via admin
            </li>
            <li>
                <strong>🎫 Automatic Token Generation:</strong> Unique tokens for tracking and calling
            </li>
            <li>
                <strong>📱 Mobile-Friendly:</strong> Works on phones, tablets, touchscreens
            </li>
            <li>
                <strong>🔒 Data Consistency:</strong> All systems stay synchronized automatically
            </li>
            <li>
                <strong>📈 Scalability:</strong> Built to handle 100s of concurrent registrations/check-ins
            </li>
        </ul>
    </div>

    <!-- === TESTING === -->
    <div class="workflow-section">
        <h2>🧪 How to Test the Workflow</h2>

        <h3>Test Case 1: Online Registration → Queue Visibility</h3>
        <ol class="step-list">
            <li>Go to <a href="http://localhost/hms/register.php">http://localhost/hms/register.php</a></li>
            <li>Register new patient: John Test (email: john@test.com, phone: 0300-0000001)</li>
            <li>Note the token shown (e.g., PID-260216-0001)</li>
            <li>Go to Admin → Unified Patients</li>
            <li>✅ Search for "John Test" - should appear with ONLINE source and token</li>
        </ol>

        <h3>Test Case 2: Kiosk Registration → Patient Record Creation</h3>
        <ol class="step-list">
            <li>Go to <a href="http://localhost/hms/registration/kiosk_registration.php">Kiosk Registration</a></li>
            <li>Fill form: Jane Kiosk (phone: 0300-0000002), Appointment date: 2026-02-16</li>
            <li>Complete registration and note token</li>
            <li>Go to Admin → Unified Patients</li>
            <li>✅ Search for "Jane Kiosk" - should appear with KIOSK source</li>
            <li>✅ Should have Patient ID (PID) auto-created</li>
        </ol>

        <h3>Test Case 3: Filter & Search</h3>
        <ol class="step-list">
            <li>Admin → Unified Patients</li>
            <li>✅ Filter "Waiting" - shows only patients with waiting status</li>
            <li>✅ Search by phone "0300-0000001" - returns John's record</li>
            <li>✅ Click "View" to see full patient details</li>
        </ol>

        <h3>Test Case 4: Check-In System</h3>
        <ol class="step-list">
            <li>Go to <a href="http://localhost/hms/registration/kiosk_checkin.php">Kiosk Check-In</a></li>
            <li>Enter phone number: 0300-0000001 (John from Test Case 1)</li>
            <li>✅ Should show "Check-In Successful!"</li>
            <li>✅ Token should display: PID-260216-0001</li>
            <li>✅ Status should show "CALLED"</li>
            <li>Go back to Admin → Unified Patients</li>
            <li>✅ John's status should now be "CALLED" (not WAITING)</li>
        </ol>
    </div>

    <!-- === URLS SUMMARY === -->
    <div class="workflow-section">
        <h2>🔗 Quick Links to All Components</h2>

        <h3>Patient Interfaces:</h3>
        <ul>
            <li>Online Registration: <a href="http://localhost/hms/register.php">http://localhost/hms/register.php</a></li>
            <li>Kiosk Registration: <a href="http://localhost/hms/registration/kiosk_registration.php">http://localhost/hms/registration/kiosk_registration.php</a></li>
            <li>Kiosk Check-In: <a href="http://localhost/hms/registration/kiosk_checkin.php">http://localhost/hms/registration/kiosk_checkin.php</a></li>
            <li>Patient Dashboard: <a href="http://localhost/hms/patient/dashboard.php">http://localhost/hms/patient/dashboard.php</a></li>
        </ul>

        <h3>Admin Interfaces:</h3>
        <ul>
            <li>Unified Patients: <a href="http://localhost/hms/admin/unified_patients.php">http://localhost/hms/admin/unified_patients.php</a></li>
            <li>Queue Management: <a href="http://localhost/hms/registration/queue_management.php">http://localhost/hms/registration/queue_management.php</a></li>
            <li>Admin Dashboard: <a href="http://localhost/hms/admin/dashboard.php">http://localhost/hms/admin/dashboard.php</a></li>
            <li>Manage Patients: <a href="http://localhost/hms/admin/patients.php">http://localhost/hms/admin/patients.php</a></li>
        </ul>

        <h3>APIs:</h3>
        <ul>
            <li>Offline Sync: <code>/registration/offline_sync_api.php</code></li>
            <li>Check-In API: <code>/registration/kiosk_checkin_api.php</code></li>
            <li>Queue API: <code>/registration/queue_api.php</code></li>
        </ul>
    </div>

    <!-- === KEY TABLES === -->
    <div class="workflow-section">
        <h2>🗄️ Database Tables Involved</h2>

        <h3>patient</h3>
        <p><strong>Purpose:</strong> Main patient record for all registration methods</p>
        <p><strong>Key Fields:</strong> pid (auto-increment), pname, pemail, ptel, pdob, paddress, pstatus</p>
        <p><strong>Auto-Populated By:</strong> register.php, offline_sync_api.php, patients.php (admin)</p>

        <h3>queue_management</h3>
        <p><strong>Purpose:</strong> Real-time queue tracking for all patients</p>
        <p><strong>Key Fields:</strong> queue_id, patient_id, queue_number, token_number, status (waiting/called/in_progress/completed/no_show), appointment_date, check_in_time</p>
        <p><strong>Auto-Populated By:</strong> register.php, offline_sync_api.php, kiosk_checkin_api.php</p>

        <h3>appointment_registrations</h3>
        <p><strong>Purpose:</strong> Temporary storage for kiosk/offline registrations before syncing</p>
        <p><strong>Key Fields:</strong> reg_id, patient_id, first_name, last_name, email, phone_number, appointment_date, appointment_time, registration_mode (online/kiosk/offline/manual), sync_status</p>
        <p><strong>Used By:</strong> Kiosk registration system, offline sync</p>

        <h3>webuser</h3>
        <p><strong>Purpose:</strong> Login authentication for patients</p>
        <p><strong>Key Fields:</strong> email, usertype (p for patient, d for doctor, a for admin)</p>
        <p><strong>Auto-Populated By:</strong> register.php, offline_sync_api.php</p>
    </div>

    <div class="info">
        <strong>📖 Notes:</strong>
        <br/>• All patient IDs (PID) are auto-generated and unique
        <br/>• Tokens are generated in format: PID/APT/WI-YYMMDD-####
        <br/>• Queue status updates are real-time visible in admin dashboard
        <br/>• System maintains data consistency across all three registration methods
        <br/>• Check-in updates propagate immediately to queue display
    </div>

    <a href="http://localhost/hms/admin/dashboard.php" class="back-button">← Back to Admin Dashboard</a>

</body>
</html>
