<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit;
}

include '../../system/config/connection.php';
/** @var mysqli $database */

include 'complaint_helpers.php';

// Get date range parameters
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Overall Statistics
$stats = $database->query("
    SELECT 
        COUNT(*) as total_complaints,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_count,
        SUM(CASE WHEN status = 'escalated' THEN 1 ELSE 0 END) as escalated_count,
        SUM(CASE WHEN priority = 'critical' THEN 1 ELSE 0 END) as critical_count,
        AVG(CAST(urgency_score as DECIMAL(5,2))) as avg_urgency,
        AVG(CAST(patient_satisfaction_rating as DECIMAL(3,2))) as avg_satisfaction
    FROM complaints
    WHERE DATE(complaint_date) BETWEEN '$start_date' AND '$end_date'
")->fetch_assoc();

// SLA Compliance
$sla_stats = $database->query("
    SELECT 
        COUNT(*) as total_tracked,
        SUM(CASE WHEN response_sla_met = 1 THEN 1 ELSE 0 END) as response_met,
        SUM(CASE WHEN resolution_sla_met = 1 THEN 1 ELSE 0 END) as resolution_met,
        AVG(TIMESTAMPDIFF(HOUR, complaint_date, actual_response_time)) as avg_response_hours,
        AVG(TIMESTAMPDIFF(HOUR, complaint_date, actual_resolution_time)) as avg_resolution_hours
    FROM complaint_sla_monitoring csm
    JOIN complaints c ON csm.complaint_id = c.complaint_id
    WHERE DATE(c.complaint_date) BETWEEN '$start_date' AND '$end_date'
")->fetch_assoc();

// Complaints by Category
$category_data = $database->query("
    SELECT 
        cc.category_name,
        COUNT(*) as count,
        ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM complaints WHERE DATE(complaint_date) BETWEEN '$start_date' AND '$end_date'), 1) as percentage
    FROM complaints c
    LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
    WHERE DATE(c.complaint_date) BETWEEN '$start_date' AND '$end_date'
    GROUP BY cc.category_id
    ORDER BY count DESC
")->fetch_all(MYSQLI_ASSOC);

// Complaints by Priority
$priority_data = $database->query("
    SELECT 
        priority,
        COUNT(*) as count,
        ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM complaints WHERE DATE(complaint_date) BETWEEN '$start_date' AND '$end_date'), 1) as percentage
    FROM complaints
    WHERE DATE(complaint_date) BETWEEN '$start_date' AND '$end_date'
    GROUP BY priority
    ORDER BY FIELD(priority, 'critical', 'high', 'medium', 'low')
")->fetch_all(MYSQLI_ASSOC);

// Daily Trend Data
$daily_trend = $database->query("
    SELECT 
        DATE(complaint_date) as complaint_date,
        COUNT(*) as complaints_filed,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN status = 'escalated' THEN 1 ELSE 0 END) as escalated
    FROM complaints
    WHERE DATE(complaint_date) BETWEEN '$start_date' AND '$end_date'
    GROUP BY DATE(complaint_date)
    ORDER BY complaint_date
")->fetch_all(MYSQLI_ASSOC);

// Top Performing Staff
$staff_performance = $database->query("
    SELECT 
        n.nid,
        n.nname,
        COUNT(DISTINCT ca.complaint_id) as assigned,
        SUM(CASE WHEN ca.status = 'completed' THEN 1 ELSE 0 END) as completed,
        AVG(CAST(c.urgency_score as DECIMAL(5,2))) as avg_urgency
    FROM complaint_assignments ca
    JOIN nurse n ON ca.assigned_to = n.nid
    JOIN complaints c ON ca.complaint_id = c.complaint_id
    WHERE DATE(c.complaint_date) BETWEEN '$start_date' AND '$end_date'
    GROUP BY ca.assigned_to
    ORDER BY completed DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Average Response Time by Category
$response_time = $database->query("
    SELECT 
        cc.category_name,
        COUNT(*) as count,
        AVG(TIMESTAMPDIFF(HOUR, c.complaint_date, COALESCE(csm.actual_response_time, NOW()))) as avg_hours
    FROM complaints c
    LEFT JOIN complaint_categories cc ON c.category_id = cc.category_id
    LEFT JOIN complaint_sla_monitoring csm ON c.complaint_id = csm.complaint_id
    WHERE DATE(c.complaint_date) BETWEEN '$start_date' AND '$end_date'
    GROUP BY c.category_id
    ORDER BY avg_hours DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics & Reports - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            color: white;
            margin-bottom: 2rem;
        }

        .header h1 {
            margin: 0;
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        .filter-section {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .filter-group {
            display: grid;
            grid-template-columns: 2fr 2fr 1fr;
            gap: 1rem;
            align-items: flex-end;
        }

        .filter-group input {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
        }

        .filter-group button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .stat-label {
            color: #999;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
        }

        .stat-detail {
            font-size: 0.85rem;
            color: #666;
        }

        .chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .chart-card h3 {
            color: #667eea;
            margin: 0 0 1rem 0;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .table-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .table-card h3 {
            color: #667eea;
            margin: 0 0 1rem 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f5f5f5;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e0e0e0;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e0e0e0;
        }

        tr:hover {
            background: #f9f9f9;
        }

        .badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-positive { background: #c8e6c9; color: #2e7d32; }
        .badge-warning { background: #fff3e0; color: #f57c00; }
        .badge-danger { background: #ffcdd2; color: #c62828; }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        }

        @media (max-width: 1024px) {
            .chart-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .filter-group {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Analytics & Reports</h1>
            <p>Complaint Management System Performance Dashboard</p>
        </div>

        <!-- Date Filter -->
        <div class="filter-section">
            <form method="GET" class="filter-group">
                <div>
                    <label style="display: block; margin-bottom: 0.3rem; font-weight: 600;">Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 0.3rem; font-weight: 600;">End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <button type="submit">📅 Apply Filter</button>
            </form>
        </div>

        <!-- Key Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Complaints</div>
                <div class="stat-value"><?php echo $stats['total_complaints'] ?? 0; ?></div>
                <div class="stat-detail">Period: <?php echo $start_date; ?> to <?php echo $end_date; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Resolved</div>
                <div class="stat-value" style="color: #2e7d32;"><?php echo $stats['resolved_count'] ?? 0; ?></div>
                <div class="stat-detail">
                    <?php 
                    $resolution_rate = $stats['total_complaints'] > 0 ? round(($stats['resolved_count'] / $stats['total_complaints']) * 100) : 0;
                    echo $resolution_rate . '% Resolution Rate';
                    ?>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Escalated</div>
                <div class="stat-value" style="color: #d32f2f;"><?php echo $stats['escalated_count'] ?? 0; ?></div>
                <div class="stat-detail">
                    <?php 
                    $escalation_rate = $stats['total_complaints'] > 0 ? round(($stats['escalated_count'] / $stats['total_complaints']) * 100) : 0;
                    echo $escalation_rate . '% Escalation Rate';
                    ?>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Avg Satisfaction</div>
                <div class="stat-value" style="color: #f57c00;"><?php echo number_format($stats['avg_satisfaction'] ?? 0, 1); ?>/5.0</div>
                <div class="stat-detail">Patient Ratings</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">SLA Response Met</div>
                <div class="stat-value" style="color: #667eea;">
                    <?php 
                    $response_rate = $sla_stats['total_tracked'] > 0 ? round(($sla_stats['response_met'] / $sla_stats['total_tracked']) * 100) : 0;
                    echo $response_rate . '%';
                    ?>
                </div>
                <div class="stat-detail"><?php echo $sla_stats['response_met'] ?? 0; ?> of <?php echo $sla_stats['total_tracked'] ?? 0; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">SLA Resolution Met</div>
                <div class="stat-value" style="color: #667eea;">
                    <?php 
                    $resolution_sla_rate = $sla_stats['total_tracked'] > 0 ? round(($sla_stats['resolution_met'] / $sla_stats['total_tracked']) * 100) : 0;
                    echo $resolution_sla_rate . '%';
                    ?>
                </div>
                <div class="stat-detail"><?php echo $sla_stats['resolution_met'] ?? 0; ?> of <?php echo $sla_stats['total_tracked'] ?? 0; ?></div>
            </div>
        </div>

        <!-- Charts -->
        <div class="chart-grid">
            <!-- Category Distribution -->
            <div class="chart-card">
                <h3>📂 Complaints by Category</h3>
                <div class="chart-container">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>

            <!-- Priority Distribution -->
            <div class="chart-card">
                <h3>🎯 Complaints by Priority</h3>
                <div class="chart-container">
                    <canvas id="priorityChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Daily Trend -->
        <?php if (!empty($daily_trend)): ?>
            <div class="chart-card">
                <h3>📈 Daily Trend (<?php echo count($daily_trend); ?> days)</h3>
                <div style="position: relative; height: 350px;">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        <?php endif; ?>

        <!-- Response Time by Category -->
        <div class="table-card">
            <h3>⏱️ Average Response Time by Category</h3>
            <table>
                <tr>
                    <th>Category</th>
                    <th>Complaints</th>
                    <th>Avg Response Time</th>
                    <th>Status</th>
                </tr>
                <?php foreach ($response_time as $rt): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($rt['category_name']); ?></strong></td>
                        <td><?php echo $rt['count']; ?></td>
                        <td><?php echo number_format($rt['avg_hours'] ?? 0, 1); ?> hours</td>
                        <td>
                            <?php 
                            $hours = $rt['avg_hours'] ?? 0;
                            if ($hours < 2) {
                                echo '<span class="badge badge-positive">✓ Excellent</span>';
                            } elseif ($hours < 6) {
                                echo '<span class="badge badge-warning">⚠ Good</span>';
                            } else {
                                echo '<span class="badge badge-danger">✗ Needs Improvement</span>';
                            }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- Staff Performance -->
        <?php if (!empty($staff_performance)): ?>
            <div class="table-card">
                <h3>👥 Top Staff Performance</h3>
                <table>
                    <tr>
                        <th>Staff Member</th>
                        <th>Assigned</th>
                        <th>Completed</th>
                        <th>Completion Rate</th>
                        <th>Avg Urgency</th>
                    </tr>
                    <?php foreach ($staff_performance as $staff): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($staff['nname']); ?></strong></td>
                            <td><?php echo $staff['assigned']; ?></td>
                            <td><?php echo $staff['completed']; ?></td>
                            <td>
                                <?php 
                                $completion_rate = $staff['assigned'] > 0 ? round(($staff['completed'] / $staff['assigned']) * 100) : 0;
                                echo $completion_rate . '%';
                                ?>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $completion_rate; ?>%"></div>
                                </div>
                            </td>
                            <td><?php echo number_format($staff['avg_urgency'], 1); ?>/100</td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>

        <!-- Category Stats Detailed -->
        <div class="table-card">
            <h3>📊 Detailed Category Statistics</h3>
            <table>
                <tr>
                    <th>Category</th>
                    <th>Count</th>
                    <th>Percentage</th>
                    <th>Visual</th>
                </tr>
                <?php foreach ($category_data as $cat): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($cat['category_name']); ?></strong></td>
                        <td><?php echo $cat['count']; ?></td>
                        <td><?php echo $cat['percentage']; ?>%</td>
                        <td>
                            <div class="progress-bar" style="width: 200px;">
                                <div class="progress-fill" style="width: <?php echo $cat['percentage']; ?>%"></div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <script>
        // Category Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryChart = new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($category_data, 'category_name')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($category_data, 'count')); ?>,
                    backgroundColor: [
                        '#667eea', '#764ba2', '#f093fb', '#4facfe', '#00f2fe',
                        '#43e97b', '#38f9d7', '#fa709a', '#fee140', '#30cfd0'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });

        // Priority Chart
        const priorityCtx = document.getElementById('priorityChart').getContext('2d');
        const priorityChart = new Chart(priorityCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_column($priority_data, 'priority')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($priority_data, 'count')); ?>,
                    backgroundColor: ['#d32f2f', '#f57c00', '#fbc02d', '#2e7d32']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });

        <?php if (!empty($daily_trend)): ?>
            // Trend Chart
            const trendCtx = document.getElementById('trendChart').getContext('2d');
            const trendChart = new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_column($daily_trend, 'complaint_date')); ?>,
                    datasets: [
                        {
                            label: 'Filed',
                            data: <?php echo json_encode(array_column($daily_trend, 'complaints_filed')); ?>,
                            borderColor: '#667eea',
                            backgroundColor: 'rgba(102, 126, 234, 0.1)',
                            tension: 0.3
                        },
                        {
                            label: 'Resolved',
                            data: <?php echo json_encode(array_column($daily_trend, 'resolved')); ?>,
                            borderColor: '#2e7d32',
                            backgroundColor: 'rgba(46, 125, 50, 0.1)',
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top' }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        <?php endif; ?>
    </script>
</body>
</html>
