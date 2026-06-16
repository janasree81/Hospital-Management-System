<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */

// Get all patients from patient table with their queue status
$patients_query = "
    SELECT 
        'patient_table' as source,
        p.pid,
        p.pname as name,
        p.pemail as email,
        p.ptel as phone,
        p.pnic as nic,
        p.pdob as dob,
        q.token_number as token,
        q.status as queue_status,
        q.appointment_date as appointment_date,
        q.appointment_time as appointment_time,
        q.queue_number as queue_number,
        'online' as registration_mode,
        p.pstatus as status,
        CONCAT('PID: ', p.pid) as identifier,
        p.paddress as address
    FROM patient p
    LEFT JOIN queue_management q ON p.pid = q.patient_id
    
    UNION ALL
    
    -- Get kiosk registrations (from appointment_registrations)
    SELECT 
        'appointment_registrations' as source,
        COALESCE(ar.patient_id, 0) as pid,
        CONCAT(ar.first_name, ' ', ar.last_name) as name,
        ar.email,
        ar.phone_number as phone,
        ar.medical_record_number as nic,
        ar.date_of_birth as dob,
        q.token_number as token,
        q.status as queue_status,
        ar.appointment_date,
        ar.appointment_time,
        q.queue_number,
        ar.registration_mode,
        ar.registration_status as status,
        CONCAT('REG: ', ar.reg_id) as identifier,
        ar.address
    FROM appointment_registrations ar
    LEFT JOIN queue_management q ON ar.patient_id = q.patient_id OR ar.reg_id = q.patient_id
    WHERE ar.registration_mode IN ('kiosk', 'offline')
    
    ORDER BY appointment_date DESC, queue_number ASC
";

$patients_result = $database->query($patients_query);

// Statistics
$stats = [
    'total_patients' => 0,
    'total_registered' => 0,
    'total_waiting' => 0,
    'total_completed' => 0,
    'total_no_show' => 0
];

$patients = [];
if ($patients_result) {
    while ($row = $patients_result->fetch_assoc()) {
        $patients[] = $row;
        $stats['total_patients']++;
        if ($row['queue_status'] == 'waiting') $stats['total_waiting']++;
        if ($row['queue_status'] == 'completed') $stats['total_completed']++;
        if ($row['queue_status'] == 'no_show') $stats['total_no_show']++;
    }
}

// Filter by status if requested
$filter_status = $_GET['filter'] ?? 'all';
$filtered_patients = $patients;
if ($filter_status != 'all') {
    $filtered_patients = array_filter($patients, function($p) use ($filter_status) {
        return $p['queue_status'] == $filter_status || ($filter_status == 'registered' && $p['queue_status'] != 'completed');
    });
}

// Search functionality
$search = $_GET['search'] ?? '';
if (!empty($search)) {
    $search_lower = strtolower($search);
    $filtered_patients = array_filter($filtered_patients, function($p) use ($search_lower) {
        return stripos($p['name'], $search_lower) !== false || 
               stripos($p['email'], $search_lower) !== false ||
               stripos($p['phone'], $search_lower) !== false ||
               stripos($p['token'], $search_lower) !== false;
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unified Patient Dashboard - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .stat-card h3 { margin: 0; font-size: 2rem; }
        .stat-card p { margin: 0.5rem 0 0; opacity: 0.9; }
        .stat-card.waiting { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stat-card.completed { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .stat-card.no-show { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }

        .filter-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            align-items: center;
        }
        .filter-bar input {
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            flex: 1;
            min-width: 200px;
        }
        .filter-bar button {
            padding: 0.75rem 1.5rem;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        .filter-bar button:hover { background: #5568d3; }

        .patient-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .patient-table th {
            background: #667eea;
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: bold;
        }
        .patient-table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }
        .patient-table tr:hover { background: #f9f9f9; }

        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: bold;
        }
        .status-waiting { background: #f5576c; color: white; }
        .status-called { background: #ffa500; color: white; }
        .status-in_progress { background: #4facfe; color: white; }
        .status-completed { background: #00d084; color: white; }
        .status-no_show { background: #999; color: white; }
        .status-cancelled { background: #ccc; color: #666; }

        .source-badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            margin-right: 0.5rem;
        }
        .source-online { background: #e3f2fd; color: #1976d2; }
        .source-kiosk { background: #f3e5f5; color: #7b1fa2; }
        .source-manual { background: #e8f5e9; color: #388e3c; }

        .no-data {
            text-align: center;
            padding: 2rem;
            color: #999;
        }

        .navigation {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .nav-btn {
            padding: 0.5rem 1rem;
            background: #f0f0f0;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            color: #333;
        }
        .nav-btn.active {
            background: #667eea;
            color: white;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">???? HMS Admin</div>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="unified_patients.php" class="active">All Patients</a></li>
            <li><a href="appointments.php">Appointments</a></li>
            <li><a href="queue_management.php">Queue</a></li>
        </ul>
        <div class="navbar-user">
            <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php">???? Dashboard</a></li>
            <li><a href="unified_patients.php" class="active">???? All Patients</a></li>
            <li><a href="appointments.php">???? Appointments</a></li>
            <li><a href="schedules.php">??? Schedules</a></li>
            <li><a href="../registration/queue_management.php">???? Queue Status</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>???? Unified Patient Management</h1>
        <p style="color: #666;">All patients from Online Registration, Kiosk, and Manual Entry</p>

        <!-- Statistics -->
        <div class="stats-container">
            <div class="stat-card">
                <h3><?php echo $stats['total_patients']; ?></h3>
                <p>Total Patients</p>
            </div>
            <div class="stat-card waiting">
                <h3><?php echo $stats['total_waiting']; ?></h3>
                <p>Waiting</p>
            </div>
            <div class="stat-card completed">
                <h3><?php echo $stats['total_completed']; ?></h3>
                <p>Completed</p>
            </div>
            <div class="stat-card no-show">
                <h3><?php echo $stats['total_no_show']; ?></h3>
                <p>No Show</p>
            </div>
        </div>

        <!-- Filter and Search -->
        <div class="filter-bar">
            <input type="text" id="searchInput" placeholder="???? Search by name, email, phone, or token..." value="<?php echo htmlspecialchars($search); ?>">
            <button onclick="applyFilter()">Search</button>
        </div>

        <div class="navigation">
            <a href="?filter=all" class="nav-btn <?php echo $filter_status == 'all' ? 'active' : ''; ?>">All</a>
            <a href="?filter=waiting" class="nav-btn <?php echo $filter_status == 'waiting' ? 'active' : ''; ?>">Waiting</a>
            <a href="?filter=called" class="nav-btn <?php echo $filter_status == 'called' ? 'active' : ''; ?>">Called</a>
            <a href="?filter=completed" class="nav-btn <?php echo $filter_status == 'completed' ? 'active' : ''; ?>">Completed</a>
            <a href="?filter=no_show" class="nav-btn <?php echo $filter_status == 'no_show' ? 'active' : ''; ?>">No Show</a>
        </div>

        <!-- Patients Table -->
        <table class="patient-table">
            <thead>
                <tr>
                    <th>Token</th>
                    <th>Patient Name</th>
                    <th>Contact</th>
                    <th>Appointment</th>
                    <th>Source</th>
                    <th>Queue Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($filtered_patients) > 0): ?>
                    <?php foreach ($filtered_patients as $patient): ?>
                        <tr>
                            <td>
                                <strong><?php echo $patient['token'] ? htmlspecialchars($patient['token']) : '???'; ?></strong>
                                <br><small style="color: #999;"><?php echo htmlspecialchars($patient['identifier']); ?></small>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($patient['name']); ?></strong>
                                <br><small style="color: #999;"><?php echo htmlspecialchars($patient['email']); ?></small>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($patient['phone']); ?>
                                <br><small style="color: #999;"><?php echo htmlspecialchars($patient['dob']); ?></small>
                            </td>
                            <td>
                                <?php if ($patient['appointment_date']): ?>
                                    <strong><?php echo date('M d, Y', strtotime($patient['appointment_date'])); ?></strong>
                                    <br><small><?php echo $patient['appointment_time']; ?></small>
                                <?php else: ?>
                                    <span style="color: #999;">???</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="source-badge source-<?php echo $patient['registration_mode']; ?>">
                                    <?php echo strtoupper($patient['registration_mode']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $patient['queue_status'] ?? 'waiting'; ?>">
                                    <?php echo $patient['queue_status'] ? str_replace('_', ' ', strtoupper($patient['queue_status'])) : 'NO QUEUE'; ?>
                                </span>
                            </td>
                            <td>
                                <a href="patient_lookup.php?q=<?php echo urlencode($patient['email']); ?>" class="btn btn-sm btn-info">View</a>
                                <?php if ($patient['pid'] > 0): ?>
                                    <a href="edit_patient.php?id=<?php echo $patient['pid']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="no-data">
                            <p>No patients found matching your filters</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div style="margin-top: 2rem; padding: 1rem; background: #f0f0f0; border-radius: 8px;">
            <h3>?????? Workflow Information</h3>
            <p><strong>Online Registration:</strong> Patients who register via /register.php are automatically added with a token</p>
            <p><strong>Kiosk Registration:</strong> Patients who register via kiosk get a patient ID created and added to queue</p>
            <p><strong>Manual Entry:</strong> Admin-created patients are shown here if they have appointments</p>
            <p><strong>Queue Status:</strong> Shows real-time queue status - Waiting ??? Called ??? In Progress ??? Completed</p>
        </div>
    </div>

    <script>
        function applyFilter() {
            const search = document.getElementById('searchInput').value;
            window.location.href = '?filter=all&search=' + encodeURIComponent(search);
        }
        
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') applyFilter();
        });
    </script>
</body>
</html>


