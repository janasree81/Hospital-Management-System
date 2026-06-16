<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Check-In Kiosk - HMS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
        }

        .kiosk-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
            padding: 2rem;
            text-align: center;
        }

        .kiosk-container h1 {
            color: #667eea;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
        }

        .kiosk-container p {
            color: #666;
            margin-bottom: 2rem;
        }

        .welcome {
            display: none;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .input-group {
            margin-bottom: 1.5rem;
        }

        .input-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: bold;
            font-size: 1.1rem;
        }

        .input-group input {
            width: 100%;
            padding: 1.2rem;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 1.1rem;
            transition: border-color 0.3s;
        }

        .input-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .button-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        button {
            padding: 1.2rem;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #667eea;
            color: white;
            grid-column: 1 / -1;
        }

        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-qr {
            background: #4facfe;
            color: white;
        }

        .btn-qr:hover {
            background: #357abd;
        }

        .btn-reset {
            background: #f5576c;
            color: white;
        }

        .btn-reset:hover {
            background: #e34355;
        }

        .success-message {
            background: #e8f5e9;
            border-left: 5px solid #00d084;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: none;
            text-align: left;
        }

        .success-message h2 {
            color: #00d084;
            margin-bottom: 1rem;
        }

        .success-message p {
            color: #333;
            margin-bottom: 0.5rem;
        }

        .error-message {
            background: #ffebee;
            border-left: 5px solid #f5576c;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: none;
            text-align: left;
        }

        .error-message h2 {
            color: #f5576c;
            margin-bottom: 0.5rem;
        }

        .error-message p {
            color: #333;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 2rem;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .queue-info {
            background: #f0f0f0;
            padding: 1.5rem;
            border-radius: 10px;
            display: none;
            text-align: left;
        }

        .queue-info h3 {
            color: #667eea;
            margin-bottom: 1rem;
        }

        .queue-info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #ddd;
        }

        .queue-info-item:last-child {
            border-bottom: none;
        }

        .token-display {
            background: #667eea;
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin: 1.5rem 0;
            font-size: 2rem;
            font-weight: bold;
            letter-spacing: 2px;
        }

        .video-container {
            display: none;
            margin: 1.5rem 0;
        }

        video {
            width: 100%;
            border-radius: 10px;
        }

        .instructions {
            background: #e3f2fd;
            padding: 1rem;
            border-radius: 8px;
            color: #1976d2;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        @media (max-width: 600px) {
            .kiosk-container {
                padding: 1.5rem;
            }
            
            .kiosk-container h1 {
                font-size: 1.8rem;
            }

            .button-group {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="kiosk-container">
        <!-- Welcome Screen -->
        <div id="welcomeScreen">
            <h1>🏥 Patient Check-In</h1>
            <p>Hospital Management System</p>
            
            <div class="instructions">
                <strong>Welcome!</strong> Please check in using one of the following methods:
            </div>

            <div class="input-group">
                <label for="phoneInput">Or Enter Your Phone Number:</label>
                <input type="tel" id="phoneInput" placeholder="e.g., 0312-3456789" minlength="10">
            </div>

            <div class="button-group">
                <button class="btn-qr" onclick="startQRScan()">📱 Scan QR Code</button>
                <button class="btn-primary" onclick="checkInByPhone()">📞 Check In</button>
            </div>

            <p style="margin-top: 1rem; color: #999; font-size: 0.9rem;">
                Your check-in status will be displayed automatically
            </p>
        </div>

        <!-- QR Video -->
        <div id="qrScreen" style="display: none;">
            <h2>📱 Scan Your QR Code</h2>
            <p>Please hold your appointment card or patient ID in front of the camera</p>
            <div class="video-container" id="videoContainer">
                <video id="video" playsinline></video>
            </div>
            <button class="btn-reset" onclick="stopQRScan()">❌ Cancel</button>
        </div>

        <!-- Error Message -->
        <div class="error-message" id="errorMessage">
            <h2>⚠️ Error</h2>
            <p id="errorText"></p>
            <button class="btn-reset" onclick="resetKiosk()">← Go Back</button>
        </div>

        <!-- Success Message -->
        <div class="success-message" id="successMessage">
            <h2>✅ Check-In Successful!</h2>
            <div class="token-display" id="tokenDisplay"></div>
            <div class="queue-info" id="queueInfo">
                <h3>Your Queue Information:</h3>
                <div class="queue-info-item">
                    <strong>Name:</strong>
                    <span id="patientName"></span>
                </div>
                <div class="queue-info-item">
                    <strong>Queue Number:</strong>
                    <span id="queueNumber"></span>
                </div>
                <div class="queue-info-item">
                    <strong>Status:</strong>
                    <span id="queueStatus"></span>
                </div>
                <div class="queue-info-item">
                    <strong>Check-In Time:</strong>
                    <span id="checkInTime"></span>
                </div>
            </div>
            <p style="margin-top: 1.5rem; color: #666; font-size: 0.9rem;">
                Please show your token to the receptionist. Your queue position will be updated automatically.
            </p>
            <button class="btn-primary" onclick="setTimeout(() => resetKiosk(), 5000)">← New Check-In (in 5s)</button>
        </div>

        <!-- Loading -->
        <div class="loading" id="loadingScreen">
            <div class="spinner"></div>
            <p>Processing your check-in...</p>
        </div>
    </div>

    <script>
        let qrScanner = null;
        let scanning = false;

        async function startQRScan() {
            document.getElementById('qrScreen').style.display = 'block';
            document.getElementById('welcomeScreen').style.display = 'none';
            scanning = true;

            try {
                const stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { facingMode: 'environment' } 
                });
                const video = document.getElementById('video');
                video.srcObject = stream;
                document.getElementById('videoContainer').style.display = 'block';
                
                // Simple QR detection via canvas scanning
                scanQRCode();
            } catch (err) {
                showError('Camera access denied. Please use phone number instead.');
                stopQRScan();
            }
        }

        function stopQRScan() {
            scanning = false;
            const video = document.getElementById('video');
            if (video.srcObject) {
                video.srcObject.getTracks().forEach(track => track.stop());
            }
            document.getElementById('qrScreen').style.display = 'none';
            document.getElementById('welcomeScreen').style.display = 'block';
        }

        function scanQRCode() {
            const video = document.getElementById('video');
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');

            const scan = () => {
                if (video.readyState === video.HAVE_ENOUGH_DATA) {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    context.drawImage(video, 0, 0, canvas.width, canvas.height);

                    // Note: You would need a QR code library like jsQR for actual decoding
                    // For demo, we'll prompt for manual entry after scan attempt
                }
                if (scanning) {
                    requestAnimationFrame(scan);
                }
            };
            scan();

            // Fallback: show input after 3 seconds
            setTimeout(() => {
                if (scanning) {
                    stopQRScan();
                    alert('QR scanning not fully supported. Please enter your phone number.');
                }
            }, 3000);
        }

        async function checkInByPhone() {
            const phone = document.getElementById('phoneInput').value.trim();
            
            if (!phone) {
                showError('Please enter your phone number');
                return;
            }

            showLoading(true);
            
            try {
                // Find patient
                const findResponse = await fetch('kiosk_checkin_api.php?action=find_patient', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'phone=' + encodeURIComponent(phone)
                });

                const findData = await findResponse.json();
                
                if (!findData.success) {
                    showError(findData.message || 'Patient not found');
                    showLoading(false);
                    return;
                }

                // Check in patient
                const checkInResponse = await fetch('kiosk_checkin_api.php?action=check_in', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'patient_id=' + findData.data.pid
                });

                const checkInData = await checkInResponse.json();
                
                if (!checkInData.success) {
                    showError(checkInData.message || 'Check-in failed');
                    showLoading(false);
                    return;
                }

                // Show success
                showSuccess(checkInData.data);
                showLoading(false);

            } catch (err) {
                showError('Error: ' + err.message);
                showLoading(false);
            }
        }

        function showLoading(show) {
            document.getElementById('loadingScreen').style.display = show ? 'flex' : 'none';
        }

        function showError(message) {
            document.getElementById('errorText').textContent = message;
            document.getElementById('errorMessage').style.display = 'block';
            document.getElementById('welcomeScreen').style.display = 'none';
        }

        function showSuccess(data) {
            document.getElementById('tokenDisplay').textContent = data.token;
            document.getElementById('patientName').textContent = data.patient_name;
            document.getElementById('queueStatus').textContent = data.queue_status ? 
                data.queue_status.replace('_', ' ').toUpperCase() : 'CHECKED IN';
            document.getElementById('checkInTime').textContent = new Date().toLocaleTimeString();
            document.getElementById('queueInfo').style.display = 'block';
            
            if (data.queue_number) {
                document.getElementById('queueNumber').textContent = data.queue_number;
            } else {
                document.getElementById('queueNumber').textContent = 'In Queue';
            }

            document.getElementById('successMessage').style.display = 'block';
            document.getElementById('welcomeScreen').style.display = 'none';
            document.getElementById('errorMessage').style.display = 'none';
        }

        function resetKiosk() {
            document.getElementById('welcomeScreen').style.display = 'block';
            document.getElementById('successMessage').style.display = 'none';
            document.getElementById('errorMessage').style.display = 'none';
            document.getElementById('loadingScreen').style.display = 'none';
            document.getElementById('phoneInput').value = '';
            stopQRScan();
        }

        // Auto-reset after showing success for 10 seconds
        setInterval(() => {
            if (document.getElementById('successMessage').style.display === 'block') {
                const timeLeft = 10;
                // Could add countdown here
            }
        }, 1000);
    </script>
</body>
</html>
