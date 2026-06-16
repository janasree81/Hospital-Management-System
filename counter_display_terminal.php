<?php
/**
 * Counter Display Terminal - Patient View
 * Shows current queues and patient status on hospital displays
 * Can be accessed by patient on their phone or on large display screens
 */

include 'system/config/connection.php';
/** @var mysqli $database */

$patient_id = intval($_GET['patient_id'] ?? 0);
$current_allocation = null;
$counter_queues = [];

if ($patient_id > 0) {
    // Get this patient's allocation
    $stmt = $database->prepare("
        SELECT 
            ca.allocation_id,
            ca.patient_id,
            ca.counter_id,
            hc.counter_number,
            hc.counter_name,
            ca.queue_number,
            ca.status,
            ca.assigned_time,
            ca.called_time,
            ca.completed_time,
            p.pname,
            p.ptel
        FROM counter_allocations ca
        JOIN hospital_counters hc ON ca.counter_id = hc.counter_id
        JOIN patient p ON ca.patient_id = p.pid
        WHERE ca.patient_id = ?
        AND DATE(ca.assigned_time) = CURDATE()
        AND ca.status IN ('waiting', 'called', 'in_service', 'completed')
        LIMIT 1
    ");

    if ($stmt) {
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $current_allocation = $result->fetch_assoc();
    }
}

// Get queue information for all counters
$q_result = $database->query("
    SELECT 
        ca.allocation_id,
        ca.queue_number,
        hc.counter_number,
        hc.counter_name,
        ca.status,
        hc.counter_id,
        COUNT(*) OVER (PARTITION BY hc.counter_id ORDER BY ca.queue_number) as position_in_queue
    FROM counter_allocations ca
    JOIN hospital_counters hc ON ca.counter_id = hc.counter_id
    WHERE DATE(ca.assigned_time) = CURDATE()
    AND ca.status IN ('waiting', 'called', 'in_service')
    ORDER BY hc.counter_number, ca.queue_number ASC
");

$queues_by_counter = [];
if ($q_result) {
    while ($row = $q_result->fetch_assoc()) {
        $counter_num = $row['counter_number'];
        if (!isset($queues_by_counter[$counter_num])) {
            $queues_by_counter[$counter_num] = [];
        }
        $queues_by_counter[$counter_num][] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Counter Display - Queue Status</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: #1a1a1a;
            color: white;
            overflow: hidden;
            height: 100vh;
        }

        .container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            padding: 30px;
            height: 100vh;
        }

        /* Left: Patient Status */
        .patient-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .patient-section.no-data {
            background: linear-gradient(135deg, #999 0%, #666 100%);
        }

        .status-label {
            font-size: 24px;
            opacity: 0.8;
            margin-bottom: 20px;
            font-weight: 300;
        }

        .counter-display {
            font-size: 120px;
            font-weight: bold;
            margin: 30px 0;
            text-shadow: 0 5px 20px rgba(0,0,0,0.3);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }

        .queue-number-display {
            font-size: 80px;
            font-weight: bold;
            margin: 20px 0;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .patient-name {
            font-size: 36px;
            margin-top: 30px;
            opacity: 0.9;
        }

        .status-message {
            font-size: 28px;
            margin-top: 30px;
            padding: 20px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            font-weight: 500;
        }

        .status-waiting {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
        }

        .status-called {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
            animation: blink 1s infinite;
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .status-in-service {
            background: rgba(33, 150, 243, 0.2);
            color: #2196f3;
        }

        .status-completed {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
        }

        .status-no-allocation {
            background: rgba(244, 67, 54, 0.2);
            color: #f44336;
        }

        /* Right: Queue Overview */
        .queues-section {
            display: flex;
            flex-direction: column;
            gap: 20px;
            overflow-y: auto;
        }

        .queue-counter {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .counter-header {
            display: flex;
            align-items: center;
            gap: 15px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
            padding-bottom: 15px;
        }

        .counter-number-tag {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            width: 70px;
            height: 70px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: bold;
        }

        .counter-info h3 {
            font-size: 20px;
            margin-bottom: 5px;
        }

        .counter-info p {
            font-size: 14px;
            opacity: 0.7;
        }

        .queue-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-height: 300px;
            overflow-y: auto;
        }

        .queue-item {
            background: rgba(255, 255, 255, 0.08);
            padding: 12px 15px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 16px;
            transition: all 0.3s;
        }

        .queue-item:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .queue-item.called {
            background: rgba(76, 175, 80, 0.2);
            border-left: 4px solid #4caf50;
            animation: highlight 1s infinite;
        }

        @keyframes highlight {
            0%, 100% { background: rgba(76, 175, 80, 0.2); }
            50% { background: rgba(76, 175, 80, 0.4); }
        }

        .queue-item.in-service {
            background: rgba(33, 150, 243, 0.2);
            border-left: 4px solid #2196f3;
        }

        .queue-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 12px;
            border-radius: 6px;
            font-weight: bold;
            min-width: 50px;
            text-align: center;
        }

        .queue-status {
            background: rgba(255, 255, 255, 0.15);
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            margin-left: auto;
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.05);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.2);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.3);
        }

        /* Mobile View */
        @media (max-width: 1024px) {
            .container {
                grid-template-columns: 1fr;
            }

            .counter-display {
                font-size: 80px;
            }

            .patient-name {
                font-size: 24px;
            }

            .status-message {
                font-size: 20px;
            }
        }

        /* Full Screen Display (for public display screens) */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
                gap: 15px;
            }

            .patient-section {
                padding: 30px 20px;
            }

            .counter-display {
                font-size: 60px;
            }

            .queue-number-display {
                font-size: 50px;
            }

            .patient-name {
                font-size: 18px;
            }

            .status-label {
                font-size: 18px;
            }

            .counter-number-tag {
                width: 50px;
                height: 50px;
                font-size: 24px;
            }

            .counter-header {
                flex-wrap: wrap;
            }
        }

        .footer {
            position: fixed;
            bottom: 20px;
            right: 20px;
            font-size: 12px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Patient Status Display -->
        <div class="patient-section <?php echo $current_allocation ? '' : 'no-data'; ?>">
            <?php if ($current_allocation): ?>
                <div class="status-label">
                    <?php 
                    $status_text = [
                        'waiting' => 'Please Wait',
                        'called' => '⚠️ CALLED NOW',
                        'in_service' => 'Currently Served',
                        'completed' => 'Completed ✓'
                    ];
                    echo $status_text[$current_allocation['status']] ?? 'Status Unknown';
                    ?>
                </div>

                <div class="counter-display">
                    COUNTER <?php echo $current_allocation['counter_number']; ?>
                </div>

                <div class="queue-number-display">
                    Queue # <?php echo str_pad($current_allocation['queue_number'], 3, '0', STR_PAD_LEFT); ?>
                </div>

                <div class="patient-name">
                    <?php echo htmlspecialchars($current_allocation['pname']); ?>
                </div>

                <div class="status-message status-<?php echo $current_allocation['status']; ?>">
                    <?php
                    switch ($current_allocation['status']) {
                        case 'waiting':
                            echo 'Your number will be called soon.';
                            break;
                        case 'called':
                            echo 'Your turn! Please proceed to the counter.';
                            break;
                        case 'in_service':
                            echo 'You are being served at Counter ' . $current_allocation['counter_number'];
                            break;
                        case 'completed':
                            echo 'Thank you! Your service is complete.';
                            break;
                        default:
                            echo 'Status: ' . ucfirst($current_allocation['status']);
                    }
                    ?>
                </div>
            <?php else: ?>
                <div class="status-label">No Active Allocation</div>
                <div style="font-size: 28px; margin: 40px 0;">
                    Please visit the Admission Desk to get your queue number.
                </div>
                <?php if ($patient_id > 0): ?>
                    <div style="font-size: 18px; opacity: 0.7;">
                        Patient ID: <?php echo $patient_id; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Queue Overview -->
        <div class="queues-section">
            <h2 style="margin-bottom: 10px; font-size: 24px;">📊 All Counter Queues</h2>

            <?php foreach ($queues_by_counter as $counter_num => $queue_items): ?>
                <div class="queue-counter">
                    <div class="counter-header">
                        <div class="counter-number-tag"><?php echo $counter_num; ?></div>
                        <div class="counter-info">
                            <h3>Counter <?php echo $counter_num; ?></h3>
                            <p><?php echo count($queue_items); ?> patient(s) waiting</p>
                        </div>
                    </div>

                    <div class="queue-list">
                        <?php foreach ($queue_items as $q): ?>
                            <div class="queue-item <?php echo strtolower(str_replace('_', '-', $q['status'])); ?>">
                                <div class="queue-badge">Q<?php echo str_pad($q['queue_number'], 3, '0', STR_PAD_LEFT); ?></div>
                                <div class="queue-status">
                                    <?php echo ucfirst(str_replace('_', ' ', $q['status'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($queues_by_counter)): ?>
                <div style="text-align: center; opacity: 0.7; padding: 40px 20px;">
                    <p style="font-size: 18px;">No active queues at this time</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="footer">
        Last updated: <span id="timestamp"></span> | 
        <span id="refresh-indicator">🔄 Auto-refreshing...</span> | 
        Auto-refresh: <span id="refresh-interval">30s</span>
    </div>

    <script>
        // Configuration
        const AUTO_REFRESH_INTERVAL = 30000; // 30 seconds (configurable)
        const PATIENT_ID = <?php echo $patient_id; ?>;
        
        // Update timestamp
        function updateTimestamp() {
            const now = new Date();
            document.getElementById('timestamp').textContent = now.toLocaleTimeString();
        }

        updateTimestamp();
        setInterval(updateTimestamp, 1000);

        // Smoother AJAX-based auto-refresh
        async function refreshQueueData() {
            try {
                // Show refresh indicator
                const indicator = document.getElementById('refresh-indicator');
                indicator.textContent = '🔄 Refreshing...';
                
                // Fetch latest queue data
                const response = await fetch('counter_display_api.php?patient_id=' + PATIENT_ID + '&format=json');
                const data = await response.json();
                
                if (data.success) {
                    // Update patient section
                    if (data.current_allocation) {
                        updatePatientSection(data.current_allocation);
                    } else {
                        updatePatientSectionEmpty();
                    }
                    
                    // Update queues
                    if (data.queues) {
                        updateQueuesSection(data.queues);
                    }
                }
                
                // Update indicator
                indicator.textContent = '✅ Updated';
                setTimeout(() => {
                    indicator.textContent = '🔄 Auto-refreshing...';
                }, 2000);
                
            } catch (error) {
                console.error('Refresh error:', error);
                document.getElementById('refresh-indicator').textContent = '⚠️ Refresh failed';
            }
        }

        function updatePatientSection(allocation) {
            const section = document.querySelector('.patient-section');
            const statusText = {
                'waiting': 'Please Wait',
                'called': '⚠️ CALLED NOW',
                'in_service': 'Currently Served',
                'completed': 'Completed ✓'
            };
            
            const statusMessage = {
                'waiting': 'Your number will be called soon.',
                'called': 'Your turn! Please proceed to the counter.',
                'in_service': 'You are being served at Counter ' + allocation.counter_number,
                'completed': 'Thank you! Your service is complete.'
            };
            
            // Remove no-data class if present
            section.classList.remove('no-data');
            
            // Update content (preserve animation)
            section.innerHTML = `
                <div class="status-label">${statusText[allocation.status] || 'Status Unknown'}</div>
                <div class="counter-display">COUNTER ${allocation.counter_number}</div>
                <div class="queue-number-display">Queue # ${String(allocation.queue_number).padStart(3, '0')}</div>
                <div class="patient-name">${allocation.pname}</div>
                <div class="status-message status-${allocation.status}">
                    ${statusMessage[allocation.status] || 'Status: ' + allocation.status}
                </div>
            `;
        }

        function updatePatientSectionEmpty() {
            const section = document.querySelector('.patient-section');
            section.classList.add('no-data');
            section.innerHTML = `
                <div class="status-label">No Active Allocation</div>
                <div style="font-size: 28px; margin: 40px 0;">
                    Please visit the Admission Desk to get your queue number.
                </div>
            `;
        }

        function updateQueuesSection(queues) {
            const section = document.querySelector('.queues-section');
            
            if (Object.keys(queues).length === 0) {
                section.innerHTML = `
                    <h2 style="margin-bottom: 10px; font-size: 24px;">📊 All Counter Queues</h2>
                    <div style="text-align: center; opacity: 0.7; padding: 40px 20px;">
                        <p style="font-size: 18px;">No active queues at this time</p>
                    </div>
                `;
                return;
            }
            
            let html = '<h2 style="margin-bottom: 10px; font-size: 24px;">📊 All Counter Queues</h2>';
            
            for (const counterNum in queues) {
                const items = queues[counterNum];
                html += `
                    <div class="queue-counter">
                        <div class="counter-header">
                            <div class="counter-number-tag">${counterNum}</div>
                            <div class="counter-info">
                                <h3>Counter ${counterNum}</h3>
                                <p>${items.length} patient(s) waiting</p>
                            </div>
                        </div>
                        <div class="queue-list">
                            ${items.map(q => `
                                <div class="queue-item ${q.status.replace('_', '-')}">
                                    <div class="queue-badge">Q${String(q.queue_number).padStart(3, '0')}</div>
                                    <div class="queue-status">${q.status.replace('_', ' ')}</div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                `;
            }
            
            section.innerHTML = html;
        }

        // Set up auto-refresh
        setInterval(refreshQueueData, AUTO_REFRESH_INTERVAL);
        
        // Initial refresh after small delay
        setTimeout(refreshQueueData, 1000);
        
        // Allow manual refresh with keyboard shortcut
        document.addEventListener('keydown', (e) => {
            if (e.key === 'r' || e.key === 'R') {
                refreshQueueData();
            }
        });
    </script>
</body>
</html>
