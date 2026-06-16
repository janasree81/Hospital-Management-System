<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Patient Registration Update - HMS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        .container { max-width: 1000px; margin: 0 auto; }
        .card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        h1 { color: white; margin-bottom: 2rem; text-align: center; }
        h2 { color: #667eea; border-bottom: 2px solid #667eea; padding-bottom: 0.5rem; }
        
        .comparison {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin: 2rem 0;
        }
        
        .col {
            padding: 1.5rem;
            border-radius: 6px;
        }
        
        .before {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
        }
        
        .after {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
        }
        
        .col h3 {
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }
        
        .item {
            margin: 0.75rem 0;
            padding: 0.75rem;
            background: white;
            border-radius: 4px;
            font-size: 0.95rem;
        }
        
        .feature-box {
            background: #f0f7ff;
            border-left: 4px solid #667eea;
            padding: 1.5rem;
            margin: 1.5rem 0;
            border-radius: 4px;
        }
        
        .workflow {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }
        
        .step {
            background: #f9f9f9;
            padding: 1.5rem;
            border-radius: 6px;
            border-left: 4px solid #667eea;
            text-align: center;
        }
        
        .step-number {
            display: inline-block;
            background: #667eea;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            line-height: 40px;
            text-align: center;
            font-weight: bold;
            margin-bottom: 0.75rem;
        }
        
        .step-title {
            font-weight: 600;
            color: #667eea;
            margin-bottom: 0.5rem;
        }
        
        button {
            background: #667eea;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            margin: 0.5rem;
        }
        
        button:hover { background: #764ba2; }
        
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
        
        tr:hover { background: #f9f9f9; }
        
        .highlight { background: #fffacd; padding: 0.2rem 0.5rem; border-radius: 2px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>✅ Patient Registration System Updated</h1>
        
        <div class="card">
            <h2>🎯 What Changed?</h2>
            <p>The patient registration system has been simplified and secured. Patients NO LONGER need to enter their NIC/ID - the system automatically assigns a unique Patient ID.</p>
            
            <div class="comparison">
                <div class="col before">
                    <h3>❌ Before</h3>
                    <div class="item">✓ Full Name</div>
                    <div class="item">✓ Email</div>
                    <div class="item">✓ Phone</div>
                    <div class="item">✓ <strong>NIC/ID</strong> (Manual entry)</div>
                    <div class="item">✓ Date of Birth</div>
                    <div class="item">✓ Address</div>
                    <div class="item">✓ Password</div>
                    <div class="item" style="color: #999;">⚠️ Risk: Duplicate IDs, manual errors</div>
                </div>
                
                <div class="col after">
                    <h3>✅ After</h3>
                    <div class="item">✓ Full Name</div>
                    <div class="item">✓ Email</div>
                    <div class="item">✓ Phone</div>
                    <div class="item">⭐ <strong>Patient ID Auto-Generated</strong></div>
                    <div class="item">✓ Date of Birth</div>
                    <div class="item">✓ Address</div>
                    <div class="item">✓ Password</div>
                    <div class="item" style="color: #22c55e;">✅ Benefit: Unique, secure, no errors</div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>📋 Patient Registration Workflow</h2>
            
            <div class="workflow">
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-title">Patient Registers</div>
                    <p>Fill registration form (no NIC/ID needed)</p>
                </div>
                
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-title">System Creates Account</div>
                    <p>Auto-generates unique Patient ID</p>
                </div>
                
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-title">QR Code Generated</div>
                    <p>Unique QR created automatically</p>
                </div>
                
                <div class="step">
                    <div class="step-number">4</div>
                    <div class="step-title">Admin Assigns NIC</div>
                    <p>Admin/Doctor can update NIC later in patient profile</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>🔍 How Admin/Doctor Finds Patients</h2>
            
            <p style="margin-bottom: 1rem;">Instead of asking patients for their ID, Admin/Doctor can use the <span class="highlight">Patient Lookup</span> feature:</p>
            
            <table>
                <tr>
                    <th>Who</th>
                    <th>URL</th>
                    <th>Action</th>
                </tr>
                <tr>
                    <td><strong>👔 Admin</strong></td>
                    <td>http://localhost/hms/admin/patient_lookup.php</td>
                    <td>Enter Patient ID → ✅ Details pop up</td>
                </tr>
                <tr>
                    <td><strong>👨‍⚕️ Doctor</strong></td>
                    <td>http://localhost/hms/doctor/patient_lookup.php</td>
                    <td>Enter Patient ID → ✅ Details pop up</td>
                </tr>
            </table>
        </div>
        
        <div class="card">
            <h2>📱 Patient ID System</h2>
            
            <div class="feature-box">
                <strong>How Patient IDs are Generated:</strong>
                <ul style="margin-left: 2rem; margin-top: 0.75rem;">
                    <li>✅ Automatic: Database auto-increment (1, 2, 3, ...)</li>
                    <li>✅ Unique: No two patients have the same ID</li>
                    <li>✅ Sequential: Easy to track</li>
                    <li>✅ Secure: Admin/Doctor manages NIC field separately</li>
                </ul>
            </div>
            
            <h3 style="margin-top: 1.5rem; color: #667eea;">Example Patient Data:</h3>
            <table>
                <tr>
                    <th>Patient ID</th>
                    <th>Patient Name</th>
                    <th>Email</th>
                    <th>NIC (Managed by Admin)</th>
                </tr>
                <tr>
                    <td>1</td>
                    <td>John Doe</td>
                    <td>john@edoc.com</td>
                    <td>12345-1234567-1</td>
                </tr>
                <tr>
                    <td>2</td>
                    <td>Jane Smith</td>
                    <td>jane@edoc.com</td>
                    <td>67890-9876543-2</td>
                </tr>
                <tr>
                    <td>3</td>
                    <td>Ali Khan</td>
                    <td>ali@edoc.com</td>
                    <td>(Not assigned yet)</td>
                </tr>
            </table>
        </div>
        
        <div class="card">
            <h2>🚀 Test the New System</h2>
            
            <div class="feature-box">
                <strong>1. Register a New Patient:</strong>
                <ul style="margin-left: 2rem; margin-top: 0.75rem;">
                    <li>Go to: http://localhost/hms/register.php</li>
                    <li>✅ Notice: NO NIC/ID field!</li>
                    <li>Fill in: Name, Email, Phone, DOB, Address, Password</li>
                    <li>Click Register → You get a unique Patient ID</li>
                </ul>
            </div>
            
            <div class="feature-box" style="margin-top: 1rem;">
                <strong>2. Lookup Patient Details:</strong>
                <ul style="margin-left: 2rem; margin-top: 0.75rem;">
                    <li>As Admin: http://localhost/hms/admin/patient_lookup.php</li>
                    <li>As Doctor: http://localhost/hms/doctor/patient_lookup.php</li>
                    <li>Enter the Patient ID (1, 2, 3, etc.)</li>
                    <li>✅ Full patient details pop up instantly!</li>
                </ul>
            </div>
        </div>
        
        <div class="card">
            <h2>📊 Benefits of New System</h2>
            <ul style="margin-left: 2rem; line-height: 1.8;">
                <li>✅ <strong>No Manual ID Entry:</strong> Patients don't enter IDs</li>
                <li>✅ <strong>No Duplicates:</strong> System ensures unique IDs</li>
                <li>✅ <strong>Better Security:</strong> Admin controls ID management</li>
                <li>✅ <strong>Faster Registration:</strong> Fewer fields to fill</li>
                <li>✅ <strong>Easy Lookup:</strong> Admin/Doctor search by ID</li>
                <li>✅ <strong>Automatic QR:</strong> Each patient gets unique QR code</li>
                <li>✅ <strong>Professional:</strong> Systematic ID assignment</li>
            </ul>
        </div>
        
        <div class="card" style="text-align: center;">
            <h2>🔗 Quick Links</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 1.5rem;">
                <button onclick="window.location.href='register.php';">📝 Register Patient</button>
                <button onclick="window.location.href='admin/patient_lookup.php';">🔍 Admin Lookup</button>
                <button onclick="window.location.href='doctor/patient_lookup.php';">👨‍⚕️ Doctor Lookup</button>
                <button onclick="window.location.href='patient_qr_gallery.php';">📱 QR Gallery</button>
            </div>
        </div>
    </div>
</body>
</html>
