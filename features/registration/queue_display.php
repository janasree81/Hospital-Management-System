<?php
/**
 * Real-time Queue Display Board
 * Shows current queue status for patients waiting
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Status Display</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Arial', sans-serif;
            background: #1a1a2e;
            color: #fff;
            overflow: hidden;
        }
        .display-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            padding: 30px;
            height: 100vh;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        }
        .board-section {
            background: rgba(255,255,255,0.05);
            border-radius: 15px;
            padding: 25px;
            border: 2px solid rgba(255,255,255,0.1);
            display: flex;
            flex-direction: column;
        }
        .board-header {
            text-align: center;
            margin-bottom: 20px;
        }
        .board-header h2 {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .board-header p {
            font-size: 14px;
            opacity: 0.8;
        }
        .current-queue {
            flex: 1;
            overflow-y: auto;
        }
        .queue-item {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            border-left: 5px solid #00bcd4;
            transition: all 0.3s;
        }
        .queue-item.calling {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.3), rgba(56, 142, 60, 0.3));
            border-left-color: #4caf50;
            transform: scale(1.02);
            box-shadow: 0 0 20px rgba(76, 175, 80, 0.3);
        }
        .queue-item.completed {
            background: rgba(255,255,255,0.05);
            opacity: 0.6;
            border-left-color: #9c27b0;
        }
        .queue-item.no-show {
            background: rgba(255,255,255,0.05);
            opacity: 0.5;
            border-left-color: #f44336;
        }
        .queue-number {
            font-size: 32px;
            font-weight: bold;
            color: #00bcd4;
            margin-bottom: 10px;
            font-family: 'Courier New', monospace;
        }
        .queue-number.calling {
            color: #4caf50;
            font-size: 40px;
            text-shadow: 0 0 10px rgba(76, 175, 80, 0.5);
        }
        .queue-details {
            font-size: 14px;
            line-height: 1.6;
        }
        .queue-details p {
            margin: 5px 0;
        }
        .label {
            color: #b0bec5;
            font-size: 12px;
            text-transform: uppercase;
        }
        .waiting-count {
            text-align: center;
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 8px;
            margin-top: auto;
        }
        .waiting-count .number {
            font-size: 48px;
            font-weight: bold;
            color: #ff9800;
            margin: 10px 0;
        }
        .waiting-count p {
            font-size: 14px;
            opacity: 0.8;
        }
        .estimated-time {
            background: rgba(33, 150, 243, 0.1);
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin-top: 15px;
            border: 1px solid rgba(33, 150, 243, 0.3);
        }
        .estimated-time .label {
            display: block;
            margin-bottom: 5px;
        }
        .estimated-time .time {
            font-size: 24px;
            font-weight: bold;
            color: #2196f3;
        }
        .statistics {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 20px;
        }
        .stat-box {
            background: rgba(255,255,255,0.05);
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: #4caf50;
            margin: 5px 0;
        }
        .stat-label {
            font-size: 12px;
            opacity: 0.7;
            text-transform: uppercase;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
        }
        .status-badge.waiting {
            background: rgba(255, 152, 0, 0.3);
            color: #ff9800;
        }
        .status-badge.calling {
            background: rgba(76, 175, 80, 0.3);
            color: #4caf50;
        }
        .status-badge.completed {
            background: rgba(156, 39, 176, 0.3);
            color: #9c27b0;
        }
        .timestamp {
            font-size: 12px;
            opacity: 0.6;
            margin-top: 5px;
        }
        .alert-animation {
            animation: pulse 1s infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        @media (max-width: 1200px) {
            .display-container {
                grid-template-columns: 1fr;
            }
        }
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.05);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.2);
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="display-container">
        <!-- Current Queue Section -->
        <div class="board-section">
            <div class="board-header">
                <h2>📋 Current Queue</h2>
                <p id="last-update">Last updated: --:--</p>
            </div>
            <div class="current-queue" id="queueList">
                <div class="queue-item">
                    <p style="text-align: center; opacity: 0.6;">Loading queue...</p>
                </div>
            </div>
        </div>

        <!-- Statistics Section -->
        <div class="board-section">
            <div class="board-header">
                <h2>📊 Queue Statistics</h2>
            </div>
            
            <div class="statistics">
                <div class="stat-box">
                    <div class="stat-label">Waiting</div>
                    <div class="stat-value" id="waiting-count">0</div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">Being Served</div>
                    <div class="stat-value" id="in-progress-count">0</div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">Completed</div>
                    <div class="stat-value" id="completed-count">0</div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">No-Show</div>
                    <div class="stat-value" id="no-show-count">0</div>
                </div>
            </div>

            <div class="estimated-time">
                <span class="label">Average Wait Time</span>
                <span class="time" id="average-wait">-- min</span>
            </div>

            <div class="waiting-count" style="margin-top: 30px;">
                <p style="text-transform: uppercase; font-size: 12px; opacity: 0.8;">Patients in Queue</p>
                <div class="number" id="total-queue">0</div>
            </div>
        </div>
    </div>

    <script>
        const API_URL = './queue_api.php';
        const REFRESH_INTERVAL = 3000; // 3 seconds
        let currentDepartment = 'General';

        async function loadQueue() {
            try {
                const response = await fetch(API_URL + '?action=get_queue&department=' + currentDepartment);
                const data = await response.json();

                if (data.success) {
                    displayQueue(data.data);
                    loadStatistics();
                }
            } catch (error) {
                console.error('Error loading queue:', error);
            }
        }

        function displayQueue(queue) {
            const queueList = document.getElementById('queueList');
            queueList.innerHTML = '';

            if (queue.length === 0) {
                queueList.innerHTML = '<div class="queue-item"><p style="text-align: center; opacity: 0.6;">No patients in queue</p></div>';
                return;
            }

            queue.forEach((patient, index) => {
                const item = document.createElement('div');
                item.className = 'queue-item ' + patient.status;
                if (index === 0 && patient.status === 'called') {
                    item.classList.add('alert-animation');
                }

                const badge = `<span class="status-badge ${patient.status}">${patient.status.toUpperCase()}</span>`;
                
                item.innerHTML = `
                    <div class="queue-number ${patient.status === 'called' ? 'calling' : ''}">
                        ${patient.token_number || 'APT-' + patient.queue_id}
                    </div>
                    <div class="queue-details">
                        <p><span class="label">Patient:</span> ${patient.pname || 'N/A'}</p>
                        <p><span class="label">Doctor:</span> ${patient.docname || 'Any'}</p>
                        <p><span class="label">Time:</span> ${patient.appointment_time || 'TBD'} ${badge}</p>
                        <div class="timestamp">
                            Registered: ${new Date(patient.created_at).toLocaleTimeString()}
                        </div>
                    </div>
                `;

                queueList.appendChild(item);
            });

            document.getElementById('last-update').textContent = 'Last updated: ' + new Date().toLocaleTimeString();
        }

        async function loadStatistics() {
            try {
                const response = await fetch(API_URL + '?action=get_statistics&department=' + currentDepartment);
                const data = await response.json();

                if (data.success && data.data) {
                    const stats = data.data;
                    document.getElementById('waiting-count').textContent = stats.waiting || 0;
                    document.getElementById('in-progress-count').textContent = stats.in_progress || 0;
                    document.getElementById('completed-count').textContent = stats.completed || 0;
                    document.getElementById('no-show-count').textContent = stats.no_show || 0;
                    document.getElementById('total-queue').textContent = stats.total_patients || 0;
                    document.getElementById('average-wait').textContent = (stats.avg_service_time || 0).toFixed(0) + ' min';
                }
            } catch (error) {
                console.error('Error loading statistics:', error);
            }
        }

        // Initial load and refresh
        loadQueue();
        setInterval(loadQueue, REFRESH_INTERVAL);
    </script>
</body>
</html>
