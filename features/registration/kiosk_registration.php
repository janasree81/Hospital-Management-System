<?php
// Kiosk Registration Interface - No session required (public)
// Includes offline support with LocalStorage caching
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Kiosk Registration</title>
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
            padding: 10px;
        }
        .kiosk-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 1000px;
            overflow: hidden;
        }
        .kiosk-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            text-align: center;
        }
        .kiosk-header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        .kiosk-header p {
            font-size: 14px;
            opacity: 0.9;
        }
        .kiosk-content {
            padding: 30px;
            max-height: 70vh;
            overflow-y: auto;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-grid.full {
            grid-template-columns: 1fr;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 16px;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            font-family: Arial, sans-serif;
            transition: border-color 0.3s;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        .form-section {
            margin-bottom: 25px;
        }
        .form-section h3 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 18px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
        }
        .button-container {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
        }
        .btn {
            padding: 15px 40px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            flex: 1;
            max-width: 300px;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            text-align: center;
        }
        .message.success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 2px solid #4caf50;
        }
        .message.error {
            background: #ffebee;
            color: #c62828;
            border: 2px solid #f44336;
        }
        .token-display {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .token-display h3 {
            font-size: 14px;
            margin-bottom: 10px;
            opacity: 0.9;
        }
        .token-number {
            font-size: 48px;
            font-weight: bold;
            font-family: 'Courier New', monospace;
            margin: 15px 0;
        }
        .token-info {
            font-size: 12px;
            opacity: 0.8;
        }
        .offline-badge {
            display: inline-block;
            background: #ff9800;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
        }
        .sync-status {
            font-size: 12px;
            margin-top: 10px;
            padding: 10px;
            background: #f5f5f5;
            border-radius: 4px;
        }
        .required::after {
            content: " *";
            color: #f44336;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="kiosk-container">
        <div class="kiosk-header">
            <h1>🏥 Appointment Registration</h1>
            <p id="connection-status">Checking connection...</p>
        </div>

        <div class="kiosk-content">
            <div id="message-area"></div>

            <div id="registration-form">
                <form id="kioskForm">
                    <!-- Personal Information -->
                    <div class="form-section">
                        <h3>Personal Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="required">First Name</label>
                                <input type="text" name="first_name" required>
                            </div>
                            <div class="form-group">
                                <label class="required">Last Name</label>
                                <input type="text" name="last_name" required>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="required">Phone Number</label>
                                <input type="tel" name="phone_number" required pattern="[0-9\-\+\s]{10,}">
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email">
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Date of Birth</label>
                                <input type="date" name="date_of_birth">
                            </div>
                            <div class="form-group">
                                <label>Gender</label>
                                <select name="gender">
                                    <option value="">Select</option>
                                    <option value="M">Male</option>
                                    <option value="F">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Appointment Details -->
                    <div class="form-section">
                        <h3>Appointment Details</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="required">Department</label>
                                <select name="department" id="department" required>
                                    <option value="">Select Department</option>
                                    <option value="General">General</option>
                                    <option value="Cardiology">Cardiology</option>
                                    <option value="Orthopedics">Orthopedics</option>
                                    <option value="Pediatrics">Pediatrics</option>
                                    <option value="Dermatology">Dermatology</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="required">Appointment Date</label>
                                <input type="date" name="appointment_date" id="appointment_date" required>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="required">Preferred Time</label>
                                <select name="appointment_time" id="appointment_time" required>
                                    <option value="">Select Time</option>
                                    <option value="09:00">09:00 AM</option>
                                    <option value="09:30">09:30 AM</option>
                                    <option value="10:00">10:00 AM</option>
                                    <option value="10:30">10:30 AM</option>
                                    <option value="11:00">11:00 AM</option>
                                    <option value="14:00">02:00 PM</option>
                                    <option value="14:30">02:30 PM</option>
                                    <option value="15:00">03:00 PM</option>
                                    <option value="15:30">03:30 PM</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-grid full">
                            <div class="form-group">
                                <label class="required">Reason for Appointment</label>
                                <textarea name="appointment_reason" required placeholder="Describe your medical concern..." style="min-height: 80px;"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="button-container">
                        <button type="button" class="btn btn-secondary" onclick="resetForm()">Clear</button>
                        <button type="submit" class="btn btn-primary">Register & Get Queue Number</button>
                    </div>
                </form>
            </div>

            <div id="confirmation-area" style="display: none;">
                <div class="token-display">
                    <h3>Your Queue Token</h3>
                    <div class="token-number" id="tokenNumber">APT-20260215-0001</div>
                    <div class="token-info">
                        <p id="tokenInfo">Please proceed to the registration counter</p>
                        <div id="syncIndicator" class="sync-status"></div>
                    </div>
                </div>
                <div class="button-container">
                    <button type="button" class="btn btn-primary" onclick="newRegistration()">Register Another Patient</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const API_URL = './offline_sync_api.php';
        let isOnline = navigator.onLine;
        let deviceId = localStorage.getItem('deviceId') || 'device_' + Math.random().toString(36).substr(2, 9);
        localStorage.setItem('deviceId', deviceId);

        // Monitor connection status
        window.addEventListener('online', () => {
            isOnline = true;
            updateConnectionStatus();
            syncPendingRegistrations();
        });

        window.addEventListener('offline', () => {
            isOnline = false;
            updateConnectionStatus();
        });

        function updateConnectionStatus() {
            const status = document.getElementById('connection-status');
            if (isOnline) {
                status.textContent = '✓ Online';
                status.style.color = '#4caf50';
            } else {
                status.textContent = '⚠ Offline Mode - Data will sync when online';
                status.style.color = '#ff9800';
            }
        }

        // Set minimum date to today
        if (document.getElementById('appointment_date')) {
            document.getElementById('appointment_date').min = new Date().toISOString().split('T')[0];
        }

        // Form submission
        const kioskForm = document.getElementById('kioskForm');
        if (kioskForm) {
            kioskForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const formData = new FormData(e.target);
                const data = Object.fromEntries(formData);
                
                try {
                    if (isOnline) {
                        // Send directly to server
                        const response = await fetch(API_URL + '?action=save_offline', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({...data, device_id: deviceId})
                        });
                        const result = await response.json();
                        
                        if (result.success) {
                            // Add appointment details to response for display
                            result.appointment_date = data.appointment_date;
                            result.appointment_time = data.appointment_time;
                            showConfirmation(result, false);
                        } else {
                            showError(result.message || 'Registration failed: ' + JSON.stringify(result));
                        }
                    } else {
                        // Save to localStorage for offline
                        saveOfflineRegistration(data);
                    }
                } catch (error) {
                    console.error('Registration error:', error);
                    showError('Registration failed: ' + error.message);
                }
            });
        } else {
            console.error('Form not found: kioskForm');
        }

        function saveOfflineRegistration(data) {
            let registrations = JSON.parse(localStorage.getItem('pendingRegistrations') || '[]');
            const queue_num = registrations.length + 1;
            const dateStr = data.appointment_date.replace(/-/g, '');
            const token = 'APT-' + dateStr + '-' + String(queue_num).padStart(4, '0');
            
            const registration = {
                ...data, 
                token, 
                timestamp: new Date().toISOString(),
                appointment_date: data.appointment_date,
                appointment_time: data.appointment_time
            };
            
            registrations.push(registration);
            localStorage.setItem('pendingRegistrations', JSON.stringify(registrations));
            
            // Show confirmation with generated token
            showConfirmation(registration, true);
        }

        async function syncPendingRegistrations() {
            const registrations = JSON.parse(localStorage.getItem('pendingRegistrations') || '[]');
            if (registrations.length === 0) return;
            
            try {
                const response = await fetch(API_URL + '?action=sync_registrations', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({registrations, device_id: deviceId})
                });
                
                const result = await response.json();
                if (result.success) {
                    localStorage.removeItem('pendingRegistrations');
                }
            } catch (error) {
                console.log('Sync failed:', error);
            }
        }

        function showConfirmation(result, offline) {
            document.getElementById('registration-form').style.display = 'none';
            document.getElementById('confirmation-area').style.display = 'block';
            
            // Display the token
            const token = result.token || result.token_number || 'Error generating token';
            document.getElementById('tokenNumber').textContent = token;
            
            // Add appointment info
            const appointmentInfo = document.getElementById('appointmentInfo') || document.createElement('p');
            if (!appointmentInfo.id) {
                appointmentInfo.id = 'appointmentInfo';
                appointmentInfo.style.color = '#666';
                appointmentInfo.style.marginTop = '15px';
                document.getElementById('confirmation-area').insertBefore(appointmentInfo, document.getElementById('confirmation-area').lastElementChild);
            }
            appointmentInfo.innerHTML = `<strong>Appointment Date:</strong> ${result.appointment_date || 'N/A'}<br><strong>Time:</strong> ${result.appointment_time || 'N/A'}`;
            
            if (offline) {
                document.getElementById('syncIndicator').innerHTML = '<span class="offline-badge">OFFLINE - Will sync automatically</span>';
            }
        }

        function showError(message) {
            const msgArea = document.getElementById('message-area');
            msgArea.innerHTML = `<div class="message error">${message}</div>`;
            setTimeout(() => msgArea.innerHTML = '', 5000);
        }

        function newRegistration() {
            document.getElementById('kioskForm').reset();
            document.getElementById('registration-form').style.display = 'block';
            document.getElementById('confirmation-area').style.display = 'none';
            document.getElementById('message-area').innerHTML = '';
        }

        function resetForm() {
            const form = document.getElementById('kioskForm');
            if (form) form.reset();
        }

        // Initialize
        try {
            updateConnectionStatus();
            console.log('Kiosk registration initialized successfully');
            console.log('Online status:', isOnline);
            console.log('Device ID:', deviceId);
        } catch (error) {
            console.error('Initialization error:', error);
        }
    </script>
</body>
</html>
