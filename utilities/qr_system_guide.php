<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>QR Code System - HMS</title>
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
        h2 { color: #667eea; border-bottom: 2px solid #667eea; padding-bottom: 0.5rem; margin: 1.5rem 0 1rem 0; }
        h3 { color: #333; margin: 1rem 0 0.5rem 0; }
        
        .feature-box {
            background: #f0f7ff;
            border-left: 4px solid #667eea;
            padding: 1.5rem;
            margin: 1.5rem 0;
            border-radius: 4px;
        }
        
        .feature-number {
            display: inline-block;
            background: #667eea;
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            text-align: center;
            line-height: 35px;
            font-weight: bold;
            margin-right: 0.75rem;
        }
        
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }
        
        .step-card {
            background: #f9f9f9;
            padding: 1.5rem;
            border-radius: 6px;
            border-left: 4px solid #667eea;
        }
        
        .step-title {
            font-weight: 600;
            color: #667eea;
            font-size: 1.1rem;
            margin-bottom: 0.75rem;
        }
        
        .comparison {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin: 1.5rem 0;
        }
        
        .comparison-box {
            padding: 1rem;
            border-radius: 6px;
            border-left: 4px solid;
        }
        
        .comparison-before {
            background: #fef2f2;
            border-left-color: #ef4444;
        }
        
        .comparison-after {
            background: #f0fdf4;
            border-left-color: #22c55e;
        }
        
        button {
            background: #667eea;
            color: white;
            border: none;
            padding: 1rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            margin: 0.5rem;
        }
        
        button:hover { background: #764ba2; }
        
        .highlight { background: #fffacd; padding: 0.2rem 0.5rem; border-radius: 2px; }
        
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
        
        .emoji { font-size: 1.5rem; margin-right: 0.5rem; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📱 Patient QR Code System - Complete Guide</h1>
        
        <div class="card">
            <h2>🎯 What is the QR Code System?</h2>
            <p>Every patient receives a <span class="highlight">unique QR code</span> when they register in the system. Admins and staff can scan these QR codes to instantly access complete patient information.</p>
            
            <div class="feature-box">
                <strong>✨ Key Benefits:</strong>
                <ul style="margin-left: 2rem; margin-top: 0.5rem;">
                    <li>⚡ <strong>Instant Access:</strong> Get patient details in seconds</li>
                    <li>🔒 <strong>No Manual Entry:</strong> Scan to retrieve data</li>
                    <li>📊 <strong>Unique Identification:</strong> Each patient has their own QR</li>
                    <li>📱 <strong>Mobile Friendly:</strong> Works on any smartphone</li>
                    <li>🖨️ <strong>Printable:</strong> Print and display in patient files</li>
                </ul>
            </div>
        </div>
        
        <div class="card">
            <h2>📋 QR Code Information Embedded</h2>
            <p>Each QR code contains the following data:</p>
            
            <table>
                <tr>
                    <th>Information</th>
                    <th>Description</th>
                </tr>
                <tr>
                    <td><strong>Format</strong></td>
                    <td><code>HMS|PID:XX|NAME:XXXX|EMAIL:XXXX</code></td>
                </tr>
                <tr>
                    <td><strong>Patient ID (PID)</strong></td>
                    <td>Unique identifier for the patient</td>
                </tr>
                <tr>
                    <td><strong>Patient Name</strong></td>
                    <td>Full name of the patient</td>
                </tr>
                <tr>
                    <td><strong>Patient Email</strong></td>
                    <td>Email address for contact</td>
                </tr>
                <tr>
                    <td><strong>HMS Prefix</strong></td>
                    <td>Identifies it as HMS patient data</td>
                </tr>
            </table>
        </div>
        
        <div class="card">
            <h2>🚀 How It Works - Step by Step</h2>
            
            <div class="steps-grid">
                <div class="step-card">
                    <div class="feature-number">1</div>
                    <div class="step-title">Patient Registers</div>
                    <p>When a new patient registers in the system, their information is saved to the database.</p>
                </div>
                
                <div class="step-card">
                    <div class="feature-number">2</div>
                    <div class="step-title">Unique QR Generated</div>
                    <p>The system automatically generates a unique QR code containing the patient's details.</p>
                </div>
                
                <div class="step-card">
                    <div class="feature-number">3</div>
                    <div class="step-title">QR Code Saved</div>
                    <p>The QR code is saved as a PNG image file named <code>patient_[PID].png</code></p>
                </div>
                
                <div class="step-card">
                    <div class="feature-number">4</div>
                    <div class="step-title">Admin Scans QR</div>
                    <p>Admin uses the QR Scanner to scan the patient's QR code with a smartphone camera.</p>
                </div>
                
                <div class="step-card">
                    <div class="feature-number">5</div>
                    <div class="step-title">Data Extracted</div>
                    <p>The system reads the QR code data and extracts the patient ID.</p>
                </div>
                
                <div class="step-card">
                    <div class="feature-number">6</div>
                    <div class="step-title">Details Displayed</div>
                    <p>Complete patient information is displayed instantly on screen.</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>📱 Using the QR Scanner</h2>
            
            <h3>For Admins:</h3>
            <div class="feature-box">
                <p><strong>Scan Patient QR Codes:</strong></p>
                <ul style="margin-left: 2rem; margin-top: 0.5rem;">
                    <li>Go to: <strong>Admin Dashboard → QR Scanner</strong></li>
                    <li>Click <strong>"Start Camera"</strong></li>
                    <li>Point camera at patient QR code</li>
                    <li>System automatically scans and displays patient info</li>
                    <li>Click <strong>"Stop Camera"</strong> when done</li>
                </ul>
            </div>
            
            <h3>Manual Entry (No Camera):</h3>
            <div class="feature-box">
                <p><strong>If scanning doesn't work:</strong></p>
                <ul style="margin-left: 2rem; margin-top: 0.5rem;">
                    <li>Use the <strong>"Manual QR Data"</strong> tab</li>
                    <li>Enter the patient ID directly</li>
                    <li>Click <strong>"Search by Patient ID"</strong></li>
                    <li>Patient details will appear instantly</li>
                </ul>
            </div>
        </div>
        
        <div class="card">
            <h2>🖨️ Managing QR Codes</h2>
            
            <h3>Viewing Patient QR Codes:</h3>
            <p>Go to <strong>Patient QR Gallery</strong> to:</p>
            <ul style="margin-left: 2rem;">
                <li>📊 View all patient QR codes in one place</li>
                <li>🔍 Search for specific patients</li>
                <li>📥 Download individual QR codes as PNG files</li>
                <li>🖨️ Print QR codes for physical files</li>
            </ul>
            
            <h3>Printing QR Codes:</h3>
            <div class="feature-box">
                <ol style="margin-left: 2rem;">
                    <li>Open Patient QR Gallery</li>
                    <li>Find the patient's QR card</li>
                    <li>Click <strong>"Print"</strong> button</li>
                    <li>A print preview will open</li>
                    <li>Select your printer and print</li>
                </ol>
            </div>
        </div>
        
        <div class="card">
            <h2>📊 Example Workflow</h2>
            
            <h3>Patient Registration to QR Scan:</h3>
            <table>
                <tr>
                    <th>Step</th>
                    <th>What Happens</th>
                    <th>Result</th>
                </tr>
                <tr>
                    <td><strong>1. Patient Registers</strong></td>
                    <td>Fill Registration Form</td>
                    <td>✅ Account Created</td>
                </tr>
                <tr>
                    <td><strong>2. System Auto-generates</strong></td>
                    <td>QR Created Automatically</td>
                    <td>✅ QR File Saved</td>
                </tr>
                <tr>
                    <td><strong>3. Admin Views QR</strong></td>
                    <td>Visit QR Gallery</td>
                    <td>✅ QR Visible</td>
                </tr>
                <tr>
                    <td><strong>4. Admin Scans QR</strong></td>
                    <td>Use Camera Scanner</td>
                    <td>✅ QR Data Read</td>
                </tr>
                <tr>
                    <td><strong>5. Details Show</strong></td>
                    <td>System Fetches Patient Info</td>
                    <td>✅ Full Details Displayed</td>
                </tr>
            </table>
        </div>
        
        <div class="card">
            <h2>🔧 Technical Details</h2>
            
            <h3>QR Code Format:</h3>
            <table>
                <tr>
                    <th>Component</th>
                    <th>Example</th>
                    <th>Purpose</th>
                </tr>
                <tr>
                    <td>Format Prefix</td>
                    <td>HMS</td>
                    <td>Identifies as HMS system QR</td>
                </tr>
                <tr>
                    <td>Patient ID</td>
                    <td>PID:42</td>
                    <td>Unique patient identifier</td>
                </tr>
                <tr>
                    <td>Patient Name</td>
                    <td>NAME:John%20Doe</td>
                    <td>Patient's full name (URL encoded)</td>
                </tr>
                <tr>
                    <td>Email</td>
                    <td>EMAIL:john@example.com</td>
                    <td>Patient's email address</td>
                </tr>
            </table>
            
            <h3>File Organization:</h3>
            <div class="feature-box">
                <code>/hms/qr_codes/patient_1.png</code> ← Patient 1's QR<br>
                <code>/hms/qr_codes/patient_2.png</code> ← Patient 2's QR<br>
                <code>/hms/qr_codes/patient_N.png</code> ← Patient N's QR
            </div>
        </div>
        
        <div class="card">
            <h2>🚀 Quick Links</h2>
            <p style="margin-bottom: 1.5rem;">Access these pages directly:</p>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                <button onclick="window.location.href='patient_qr_gallery.php';" style="width: 100%;">
                    📊 Patient QR Gallery
                </button>
                <button onclick="window.location.href='admin/qr_scanner.php';" style="width: 100%;">
                    📱 QR Scanner (Admin)
                </button>
                <button onclick="window.location.href='register.php';" style="width: 100%;">
                    📝 Register New Patient
                </button>
                <button onclick="window.location.href='index.php';" style="width: 100%;">
                    🏥 Back to Login
                </button>
            </div>
        </div>
    </div>
</body>
</html>
