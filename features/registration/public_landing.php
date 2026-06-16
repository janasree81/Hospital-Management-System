<?php
// Public landing page for registration system - no login required
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital - Book Your Appointment</title>
    <link rel="stylesheet" href="../css/main.css">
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
            padding: 2rem;
        }

        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            max-width: 900px;
            width: 100%;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 2rem;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .content {
            padding: 3rem 2rem;
        }

        .cards-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .card {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .card:hover {
            border-color: #667eea;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
            transform: translateY(-5px);
        }

        .card-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .card h3 {
            color: #333;
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
        }

        .card p {
            color: #666;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .btn {
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #e9ecef;
            color: #667eea;
            border: 2px solid #667eea;
        }

        .btn-secondary:hover {
            background: #667eea;
            color: white;
        }

        .info-section {
            background: #f0f7ff;
            border-left: 4px solid #667eea;
            padding: 2rem;
            border-radius: 8px;
            margin-top: 2rem;
        }

        .info-section h3 {
            color: #667eea;
            margin-bottom: 1rem;
        }

        .info-section ul {
            list-style: none;
            color: #555;
        }

        .info-section li {
            padding: 0.5rem 0;
            padding-left: 1.5rem;
            position: relative;
        }

        .info-section li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #667eea;
            font-weight: bold;
        }

        .footer {
            text-align: center;
            padding: 2rem;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
            color: #666;
        }

        @media (max-width: 768px) {
            .cards-grid {
                grid-template-columns: 1fr;
            }

            .header h1 {
                font-size: 1.8rem;
            }

            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>🏥 Welcome to Our Hospital</h1>
            <p>Book Your Appointment Today</p>
        </div>

        <!-- Main Content -->
        <div class="content">
            <!-- Option Cards -->
            <div class="cards-grid">
                <!-- Online Registration Card -->
                <div class="card" onclick="window.location.href='online_registration.php'">
                    <div class="card-icon">💻</div>
                    <h3>Online Registration</h3>
                    <p>Book an appointment online from the comfort of your home</p>
                    <a href="online_registration.php" class="btn btn-primary">Book Online</a>
                </div>

                <!-- Kiosk Registration Card -->
                <div class="card" onclick="window.location.href='kiosk_registration.php'">
                    <div class="card-icon">🖥️</div>
                    <h3>Walk-In / Kiosk</h3>
                    <p>Register at our public kiosk for immediate registration</p>
                    <a href="kiosk_registration.php" class="btn btn-primary">Register Now</a>
                </div>
            </div>

            <!-- Information Section -->
            <div class="info-section">
                <h3>📋 Why Book With Us?</h3>
                <ul>
                    <li>Get instant appointment confirmation with token number</li>
                    <li>No waiting in long queues</li>
                    <li>Real-time queue status tracking</li>
                    <li>Automated reminders via SMS/Email</li>
                    <li>Cancel or reschedule anytime</li>
                    <li>Secure and HIPAA compliant</li>
                </ul>
            </div>

            <!-- Call-to-Action -->
            <div style="text-align: center; margin-top: 2rem;">
                <h3 style="color: #333; margin-bottom: 1rem;">Want to View Your Queue Status?</h3>
                <a href="queue_display.php" class="btn btn-secondary">View Queue Board</a>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>&copy; 2026 Hospital Management System | Providing Quality Healthcare Services</p>
            <p style="font-size: 0.9rem; margin-top: 0.5rem;">Emergency? Call 911 or visit our Emergency Department</p>
        </div>
    </div>
</body>
</html>
