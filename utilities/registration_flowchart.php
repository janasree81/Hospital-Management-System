<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Patient Registration Flowchart - HMS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { color: white; text-align: center; margin-bottom: 2rem; }
        
        .flowchart {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .flow-box {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
            align-items: start;
        }
        
        .box {
            background: white;
            border: 2px solid #667eea;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            position: relative;
        }
        
        .box.start { background: #e0e7ff; border-color: #667eea; }
        .box.process { background: #f0f7ff; border-color: #667eea; }
        .box.decision { background: #fef3c7; border-color: #f59e0b; }
        .box.end { background: #d1fae5; border-color: #10b981; }
        .box.system { background: #fce7f3; border-color: #ec4899; }
        
        .box-title { font-weight: 600; font-size: 1rem; margin-bottom: 0.5rem; }
        .box-content { font-size: 0.9rem; color: #555; }
        
        .arrow {
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 1.5rem;
            color: #667eea;
            height: 50px;
        }
        
        .workflow-section {
            background: #f9f9f9;
            border-left: 4px solid #667eea;
            padding: 1.5rem;
            margin: 2rem 0;
            border-radius: 4px;
        }
        
        .step-list {
            display: grid;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .step-item {
            display: flex;
            gap: 1rem;
            padding: 1rem;
            background: white;
            border-radius: 4px;
            border-left: 3px solid #667eea;
        }
        
        .step-number {
            background: #667eea;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-weight: 600;
        }
        
        .step-content { flex: 1; }
        .step-title { font-weight: 600; margin-bottom: 0.25rem; }
        .step-desc { font-size: 0.9rem; color: #666; }
        
        .timeline {
            position: relative;
            padding: 2rem 0;
        }
        
        .timeline-item {
            display: flex;
            margin-bottom: 2rem;
            position: relative;
        }
        
        .timeline-marker {
            width: 30px;
            height: 30px;
            background: #667eea;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            flex-shrink: 0;
            z-index: 2;
        }
        
        .timeline-content {
            margin-left: 2rem;
            background: white;
            padding: 1rem;
            border-radius: 4px;
            border-left: 2px solid #667eea;
            flex: 1;
        }
        
        .timeline-item:not(:last-child)::before {
            content: '';
            position: absolute;
            left: 14px;
            top: 30px;
            width: 2px;
            height: calc(100% - 30px);
            background: #667eea;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
        }
        
        th {
            background: #667eea;
            color: white;
            padding: 0.75rem;
            text-align: left;
        }
        
        td {
            padding: 0.75rem;
            border-bottom: 1px solid #e0e0e0;
        }
        
        code {
            background: #f0f0f0;
            padding: 0.2rem 0.5rem;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
        
        .db-table {
            background: #f5f5f5;
            border-radius: 4px;
            overflow: hidden;
            margin: 1rem 0;
        }
        
        .db-header {
            background: #667eea;
            color: white;
            padding: 0.75rem;
            font-weight: 600;
        }
        
        .db-cell {
            padding: 0.75rem;
            border-bottom: 1px solid #e0e0e0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔄 Patient Registration Process Flowchart</h1>
        
        <!-- Main Registration Flow -->
        <div class="flowchart">
            <h2 style="color: #667eea; margin-bottom: 1.5rem;">📋 Registration Flow Overview</h2>
            
            <div class="timeline">
                <div class="timeline-item">
                    <div class="timeline-marker">1</div>
                    <div class="timeline-content">
                        <div style="font-weight: 600;">Patient Accesses Registration</div>
                        <div style="font-size: 0.9rem; color: #666;">
                            Patient visits: <code>register.php</code> or <code>index.php</code>
                        </div>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-marker">2</div>
                    <div class="timeline-content">
                        <div style="font-weight: 600;">Fills Registration Form</div>
                        <div style="font-size: 0.9rem; color: #666;">
                            Name, Email, Phone, DOB, Address, Password (6+ chars)<br>
                            <strong>❌ NO NIC Field</strong>
                        </div>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-marker">3</div>
                    <div class="timeline-content">
                        <div style="font-weight: 600;">Client-Side Validation</div>
                        <div style="font-size: 0.9rem; color: #666;">
                            • Real-time password strength check<br>
                            • All required fields check<br>
                            • Email format validation<br>
                            ✅ Live feedback as user types
                        </div>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-marker">4</div>
                    <div class="timeline-content">
                        <div style="font-weight: 600;">Submit to Server</div>
                        <div style="font-size: 0.9rem; color: #666;">
                            POST request to <code>register.php</code><br>
                            Data: name, email, phone, dob, address, password
                        </div>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-marker">5</div>
                    <div class="timeline-content">
                        <div style="font-weight: 600;">Server-Side Validation</div>
                        <div style="font-size: 0.9rem; color: #666;">
                            • Trim whitespace<br>
                            • Check all required fields<br>
                            • Validate email format<br>
                            • Check email not already registered<br>
                            • Verify password ≥ 6 chars
                        </div>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-marker">6</div>
                    <div class="timeline-content">
                        <div style="font-weight: 600;">Hash Password & Create Patient Record</div>
                        <div style="font-size: 0.9rem; color: #666;">
                            <code>password_hash($password, PASSWORD_DEFAULT)</code><br>
                            INSERT INTO patient (pemail, pname, ppassword, ptel, pdob, paddress, pstatus)
                        </div>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-marker">7</div>
                    <div class="timeline-content">
                        <div style="font-weight: 600; color: #10b981;">✅ Patient ID Auto-Generated!</div>
                        <div style="font-size: 0.9rem; color: #666;">
                            System gets: <code>$pid = $database->insert_id</code><br>
                            Example: PID = 1, 2, 3, ... (auto-increment)
                        </div>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-marker">8</div>
                    <div class="timeline-content">
                        <div style="font-weight: 600;">Create WebUser Entry</div>
                        <div style="font-size: 0.9rem; color: #666;">
                            INSERT INTO webuser (email, usertype)<br>
                            usertype = 'p' (patient)<br>
                            ✅ Patient can now login
                        </div>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-marker">9</div>
                    <div class="timeline-content">
                        <div style="font-weight: 600; color: #ec4899;">🎯 Generate QR Code</div>
                        <div style="font-size: 0.9rem; color: #666;">
                            Format: <code>HMS|PID:1|NAME:John Doe|EMAIL:john@edoc.com</code><br>
                            Save to: <code>/qr_codes/patient_1.png</code>
                        </div>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-marker">10</div>
                    <div class="timeline-content">
                        <div style="font-weight: 600; color: #10b981;">✅ Registration Complete!</div>
                        <div style="font-size: 0.9rem; color: #666;">
                            • Patient record created ✓<br>
                            • Unique PID assigned ✓<br>
                            • QR code created ✓<br>
                            • Auto-login or redirect to login ✓
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Database Schema -->
        <div class="flowchart">
            <h2 style="color: #667eea; margin-bottom: 1.5rem;">🗄️ Database Records Created</h2>
            
            <h3 style="margin-top: 1.5rem; color: #667eea;">PATIENT TABLE - New Record</h3>
            <table>
                <tr>
                    <th>Column</th>
                    <th>Value</th>
                    <th>Description</th>
                </tr>
                <tr>
                    <td><code>pid</code></td>
                    <td>1</td>
                    <td>✅ Auto-generated (PRIMARY KEY AUTO_INCREMENT)</td>
                </tr>
                <tr>
                    <td><code>pemail</code></td>
                    <td>john@edoc.com</td>
                    <td>Patient email (unique)</td>
                </tr>
                <tr>
                    <td><code>pname</code></td>
                    <td>John Doe</td>
                    <td>Patient name</td>
                </tr>
                <tr>
                    <td><code>ppassword</code></td>
                    <td>$2y$10$hash...</td>
                    <td>Hashed password (very long)</td>
                </tr>
                <tr>
                    <td><code>ptel</code></td>
                    <td>03001234567</td>
                    <td>Phone number</td>
                </tr>
                <tr>
                    <td><code>pnic</code></td>
                    <td>NULL</td>
                    <td>Optional - can be added by admin later</td>
                </tr>
                <tr>
                    <td><code>pdob</code></td>
                    <td>1990-01-15</td>
                    <td>Date of birth</td>
                </tr>
                <tr>
                    <td><code>paddress</code></td>
                    <td>123 Main St, City</td>
                    <td>Patient address</td>
                </tr>
                <tr>
                    <td><code>pstatus</code></td>
                    <td>1</td>
                    <td>Status (1=active, 0=inactive)</td>
                </tr>
            </table>
            
            <h3 style="margin-top: 1.5rem; color: #667eea;">WEBUSER TABLE - New Record</h3>
            <table>
                <tr>
                    <th>Column</th>
                    <th>Value</th>
                    <th>Description</th>
                </tr>
                <tr>
                    <td><code>email</code></td>
                    <td>john@edoc.com</td>
                    <td>Patient email (PRIMARY KEY)</td>
                </tr>
                <tr>
                    <td><code>usertype</code></td>
                    <td>p</td>
                    <td>User type (p=patient, d=doctor, a=admin)</td>
                </tr>
            </table>
            
            <h3 style="margin-top: 1.5rem; color: #667eea;">QR CODE FILE - New File</h3>
            <table>
                <tr>
                    <th>Property</th>
                    <th>Value</th>
                </tr>
                <tr>
                    <td><strong>Filepath</strong></td>
                    <td><code>/qr_codes/patient_1.png</code></td>
                </tr>
                <tr>
                    <td><strong>Format</strong></td>
                    <td>PNG image (scannable)</td>
                </tr>
                <tr>
                    <td><strong>Content (Encoded)</strong></td>
                    <td><code>HMS|PID:1|NAME:John Doe|EMAIL:john@edoc.com</code></td>
                </tr>
            </table>
        </div>
        
        <!-- What Happens After Registration -->
        <div class="flowchart">
            <h2 style="color: #667eea; margin-bottom: 1.5rem;">➡️ After Registration</h2>
            
            <div class="workflow-section">
                <strong>🔐 Patient Login</strong>
                <div class="step-list">
                    <div class="step-item">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <div class="step-title">Patient visits login page</div>
                            <div class="step-desc">URL: index.php</div>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <div class="step-title">Enters email + password</div>
                            <div class="step-desc">Email: john@edoc.com, Password: (same as registered)</div>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <div class="step-title">Check webuser table</div>
                            <div class="step-desc">SELECT * FROM webuser WHERE email='john@edoc.com'</div>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">4</div>
                        <div class="step-content">
                            <div class="step-title">Verify usertype</div>
                            <div class="step-desc">usertype must = 'p' (patient)</div>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">5</div>
                        <div class="step-content">
                            <div class="step-title">Get patient record</div>
                            <div class="step-desc">SELECT * FROM patient WHERE pemail='john@edoc.com'</div>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">6</div>
                        <div class="step-content">
                            <div class="step-title">Verify password</div>
                            <div class="step-desc">password_verify($input_password, $db_password)</div>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">7</div>
                        <div class="step-content">
                            <div class="step-title">✅ Login successful</div>
                            <div class="step-desc">Set session + Redirect to patient/dashboard.php</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="workflow-section">
                <strong>🔍 Admin/Doctor Lookup</strong>
                <div class="step-list">
                    <div class="step-item">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <div class="step-title">Admin goes to patient lookup</div>
                            <div class="step-desc">URL: admin/patient_lookup.php</div>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <div class="step-title">Enters Patient ID</div>
                            <div class="step-desc">Example: 1 (for John Doe)</div>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <div class="step-title">System queries database</div>
                            <div class="step-desc">SELECT * FROM patient WHERE pid=1</div>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">4</div>
                        <div class="step-content">
                            <div class="step-title">✅ Details pop up!</div>
                            <div class="step-desc">Name, Email, Phone, DOB, Address, etc.</div>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">5</div>
                        <div class="step-content">
                            <div class="step-title">Admin can print or view QR</div>
                            <div class="step-desc">Print patient details for records</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Comparison -->
        <div class="flowchart">
            <h2 style="color: #667eea; margin-bottom: 1.5rem;">📊 Before vs After Comparison</h2>
            
            <table>
                <tr>
                    <th>Aspect</th>
                    <th>❌ Before (Old System)</th>
                    <th>✅ After (New System)</th>
                </tr>
                <tr>
                    <td><strong>Registration Form Fields</strong></td>
                    <td>7 fields + NIC (8 total)</td>
                    <td>7 fields (NIC removed)</td>
                </tr>
                <tr>
                    <td><strong>Patient ID Assignment</strong></td>
                    <td>Patient enters manually</td>
                    <td>System assigns auto-increment</td>
                </tr>
                <tr>
                    <td><strong>Risk of Duplicate ID</strong></td>
                    <td>High (manual entry)</td>
                    <td>Zero (auto-increment)</td>
                </tr>
                <tr>
                    <td><strong>Registration Time</strong></td>
                    <td>Longer (more fields)</td>
                    <td>Faster (fewer fields)</td>
                </tr>
                <tr>
                    <td><strong>Database Query (INSERT)</strong></td>
                    <td>8 parameters</td>
                    <td>7 parameters</td>
                </tr>
                <tr>
                    <td><strong>Admin Finding Patient</strong></td>
                    <td>No lookup system</td>
                    <td>Patient lookup by ID</td>
                </tr>
                <tr>
                    <td><strong>ID Management</strong></td>
                    <td>Uncontrolled</td>
                    <td>System controlled</td>
                </tr>
                <tr>
                    <td><strong>Data Quality</strong></td>
                    <td>Variable (manual entry)</td>
                    <td>Consistent (system auto)</td>
                </tr>
            </table>
        </div>
        
        <!-- SQL Queries Reference -->
        <div class="flowchart">
            <h2 style="color: #667eea; margin-bottom: 1.5rem;">💾 SQL Queries Reference</h2>
            
            <div style="background: #1e1e1e; color: #d4d4d4; padding: 1.5rem; border-radius: 4px; font-family: 'Courier New'; font-size: 0.9rem; overflow-x: auto;">
                <div style="margin-bottom: 1rem;">
                    <div style="color: #4ec9b0; margin-bottom: 0.5rem;">-- 1. INSERT Patient Record</div>
                    <pre>INSERT INTO patient (pemail, pname, ppassword, ptel, pdob, paddress, pstatus)
VALUES ('john@edoc.com', 'John Doe', '$2y$10$hash...', '03001234567', 
        '1990-01-15', '123 Main St', 1);

-- Auto-increment PID: 1, 2, 3, ...
-- Get inserted ID: $pid = $connection->insert_id;</pre>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <div style="color: #4ec9b0; margin-bottom: 0.5rem;">-- 2. INSERT WebUser Entry</div>
                    <pre>INSERT INTO webuser (email, usertype)
VALUES ('john@edoc.com', 'p');</pre>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <div style="color: #4ec9b0; margin-bottom: 0.5rem;">-- 3. Login Verification</div>
                    <pre>-- Step 1: Check in webuser
SELECT * FROM webuser WHERE email='john@edoc.com' AND usertype='p';

-- Step 2: Get patient details
SELECT * FROM patient WHERE pemail='john@edoc.com';

-- Step 3: Verify password (PHP)
password_verify($input, $retrieved_hash);</pre>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <div style="color: #4ec9b0; margin-bottom: 0.5rem;">-- 4. Admin Lookup Patient</div>
                    <pre>SELECT * FROM patient WHERE pid=1;</pre>
                </div>
                
                <div>
                    <div style="color: #4ec9b0; margin-bottom: 0.5rem;">-- 5. Admin Can Update NIC Later</div>
                    <pre>UPDATE patient SET pnic='12345-1234567-1' WHERE pid=1;</pre>
                </div>
            </div>
        </div>
        
        <!-- Quick Reference -->
        <div class="flowchart">
            <h2 style="color: #667eea; margin-bottom: 1.5rem;">⚡ Quick Reference Cards</h2>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                <div style="background: #f0f7ff; border-left: 4px solid #667eea; padding: 1.5rem; border-radius: 4px;">
                    <div style="font-weight: 600; color: #667eea; margin-bottom: 0.75rem;">📝 Patient Registration</div>
                    <ul style="margin-left: 1rem; font-size: 0.9rem; line-height: 1.6;">
                        <li>URL: register.php or index.php</li>
                        <li>Fields: Name, Email, Phone, DOB, Address, Password</li>
                        <li>No NIC field ✓</li>
                        <li>Password: min 6 chars</li>
                        <li>Real-time validation</li>
                    </ul>
                </div>
                
                <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 1.5rem; border-radius: 4px;">
                    <div style="font-weight: 600; color: #f59e0b; margin-bottom: 0.75rem;">🔐 Patient Login</div>
                    <ul style="margin-left: 1rem; font-size: 0.9rem; line-height: 1.6;">
                        <li>URL: index.php</li>
                        <li>Email + Password</li>
                        <li>Checks webuser table</li>
                        <li>Verifies usertype='p'</li>
                        <li>Redirects to dashboard</li>
                    </ul>
                </div>
                
                <div style="background: #fce7f3; border-left: 4px solid #ec4899; padding: 1.5rem; border-radius: 4px;">
                    <div style="font-weight: 600; color: #ec4899; margin-bottom: 0.75rem;">🔍 Admin Lookup</div>
                    <ul style="margin-left: 1rem; font-size: 0.9rem; line-height: 1.6;">
                        <li>URL: admin/patient_lookup.php</li>
                        <li>Enter Patient ID</li>
                        <li>Shows all details</li>
                        <li>Print function</li>
                        <li>Status badge</li>
                    </ul>
                </div>
                
                <div style="background: #d1fae5; border-left: 4px solid #10b981; padding: 1.5rem; border-radius: 4px;">
                    <div style="font-weight: 600; color: #10b981; margin-bottom: 0.75rem;">📱 QR System</div>
                    <ul style="margin-left: 1rem; font-size: 0.9rem; line-height: 1.6;">
                        <li>Auto-generated on registration</li>
                        <li>Unique per patient</li>
                        <li>Format: HMS|PID:X|NAME:XX|EMAIL:XX</li>
                        <li>File: patient_X.png</li>
                        <li>Scannable</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
