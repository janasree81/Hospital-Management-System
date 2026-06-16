<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] !== 'a') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
/** @var mysqli $database */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Issues & Queries - HMS Admin</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        
        .navbar { background: #667eea; color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .navbar-brand { font-size: 1.5rem; font-weight: bold; }
        .navbar-user { display: flex; gap: 1rem; align-items: center; }
        .navbar-user a { background: #f5576c; padding: 0.5rem 1rem; border-radius: 4px; color: white; text-decoration: none; }

        .main-container { max-width: 1400px; margin: 0 auto; padding: 2rem; }
        
        h1 { color: #667eea; margin-bottom: 1.5rem; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); text-align: center; }
        .stat-card h3 { color: #667eea; font-size: 2rem; margin-bottom: 0.5rem; }
        .stat-card p { color: #999; }

        .filters { background: white; padding: 1.5rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        select, input { padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
        button { padding: 0.75rem 1.5rem; background: #667eea; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        button:hover { background: #5568d3; }

        .queries-table { background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; }
        th { background: #667eea; color: white; padding: 1rem; text-align: left; font-weight: bold; }
        td { padding: 1rem; border-bottom: 1px solid #eee; }
        tr:hover { background: #f9f9f9; }

        .role-badge { display: inline-block; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .role-doctor { background: #e3f2fd; color: #1976d2; }
        .role-nurse { background: #f3e5f5; color: #7b1fa2; }
        .role-patient { background: #e8f5e9; color: #388e3c; }
        .role-admin { background: #fff3e0; color: #f57c00; }

        .status-badge { display: inline-block; padding: 0.3rem 0.8rem; border-radius: 4px; font-size: 0.8rem; font-weight: bold; }
        .status-pending { background: #fff3e0; color: #f57c00; }
        .status-in_progress { background: #e3f2fd; color: #1976d2; }
        .status-resolved { background: #e8f5e9; color: #388e3c; }
        .status-closed { background: #f0f0f0; color: #666; }

        .action-buttons { display: flex; gap: 0.5rem; }
        .action-buttons a, .action-buttons button { padding: 0.4rem 0.8rem; font-size: 0.9rem; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; }
        .btn-view { background: #4facfe; color: white; }
        .btn-resolve { background: #00d084; color: white; }
        .btn-close { background: #f5576c; color: white; }

        .no-data { text-align: center; padding: 2rem; color: #999; }

        .modal { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 2rem; border-radius: 8px; max-width: 500px; width: 90%; }
        .modal-content h2 { margin-bottom: 1rem; color: #667eea; }
        .modal-content p { margin-bottom: 1rem; color: #666; }
        .modal-buttons { display: flex; gap: 1rem; justify-content: flex-end; }
        .modal-buttons button { padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .modal-buttons .btn-primary { background: #667eea; color: white; }
        .modal-buttons .btn-secondary { background: #f0f0f0; color: #333; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">???? HMS Admin</div>
        <div class="navbar-user">
            <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-container">
        <h1>???? User Issues & Queries</h1>
        <p style="color: #666; margin-bottom: 1.5rem;">Manage all doctor, nurse, and patient issues/queries submitted through the system</p>

        <!-- Statistics -->
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card">
                <h3>-</h3>
                <p>Total Issues</p>
            </div>
            <div class="stat-card">
                <h3>-</h3>
                <p>Pending</p>
            </div>
            <div class="stat-card">
                <h3>-</h3>
                <p>In Progress</p>
            </div>
            <div class="stat-card">
                <h3>-</h3>
                <p>Resolved</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters">
            <select id="filterRole" onchange="loadSubmissions()">
                <option value="all">All Users</option>
                <option value="doctor">Doctors Only</option>
                <option value="nurse">Nurses Only</option>
                <option value="patient">Patients Only</option>
            </select>
            <select id="filterStatus" onchange="loadSubmissions()">
                <option value="all">All Status</option>
                <option value="pending">Pending</option>
                <option value="in_progress">In Progress</option>
                <option value="resolved">Resolved</option>
                <option value="closed">Closed</option>
            </select>
            <button onclick="loadSubmissions()">???? Refresh</button>
            <input type="text" id="searchBox" placeholder="Search issues..." onkeyup="loadSubmissions()">
        </div>

        <!-- Queries Table -->
        <div class="queries-table">
            <table>
                <thead>
                    <tr>
                        <th>From</th>
                        <th>User Name</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="queriesBody">
                    <tr><td colspan="8" class="no-data">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <h2>Update Issue Status</h2>
            <p id="modalTitle" style="font-weight: bold;"></p>
            <div style="margin: 1.5rem 0;">
                <label>Status:</label>
                <select id="newStatus" style="width: 100%; margin-top: 0.5rem;">
                    <option value="pending">Pending</option>
                    <option value="in_progress">In Progress</option>
                    <option value="resolved">Resolved</option>
                    <option value="closed">Closed</option>
                </select>
                <label style="margin-top: 1rem; display: block;">Admin Notes:</label>
                <textarea id="adminNotes" style="width: 100%; margin-top: 0.5rem; min-height: 100px; resize: vertical;"></textarea>
            </div>
            <div class="modal-buttons">
                <button class="btn-secondary" onclick="closeModal()">Cancel</button>
                <button class="btn-primary" onclick="updateSubmission()">Save</button>
            </div>
        </div>
    </div>

    <script>
        let currentSubmissionId = null;

        async function loadSubmissions() {
            const role = document.getElementById('filterRole').value;
            const status = document.getElementById('filterStatus').value;
            const search = document.getElementById('searchBox').value.toLowerCase();

            try {
                const response = await fetch(`user_queries_api.php?action=get_all&filter_role=${role}&filter_status=${status}`);
                const data = await response.json();

                if (data.success) {
                    let html = '';
                    let submissions = data.submissions || [];

                    // Filter by search
                    if (search) {
                        submissions = submissions.filter(s => 
                            s.query_title.toLowerCase().includes(search) ||
                            s.query_description.toLowerCase().includes(search) ||
                            (s.user_name && s.user_name.toLowerCase().includes(search))
                        );
                    }

                    if (submissions.length === 0) {
                        html = '<tr><td colspan="8" class="no-data">No issues found</td></tr>';
                    } else {
                        submissions.forEach(sub => {
                            const date = new Date(sub.submission_date).toLocaleDateString();
                            const roleClass = `role-${sub.user_role}`;
                            const statusClass = `status-${sub.status.replace(/ /g, '_')}`;
                            
                            html += `
                                <tr>
                                    <td><span class="role-badge ${roleClass}">${sub.user_role.toUpperCase()}</span></td>
                                    <td><strong>${sub.user_name || 'Unknown'}</strong></td>
                                    <td>${sub.query_title}</td>
                                    <td>${sub.category}</td>
                                    <td><strong>${sub.priority.toUpperCase()}</strong></td>
                                    <td><span class="status-badge ${statusClass}">${sub.status.toUpperCase()}</span></td>
                                    <td>${date}</td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-view" onclick="viewDetails(${sub.submission_id})">View</button>
                                            <button class="btn-resolve" onclick="openEditModal(${sub.submission_id}, '${sub.query_title}')">Status</button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    }

                    document.getElementById('queriesBody').innerHTML = html;
                    loadStats();
                }
            } catch (error) {
                console.error('Error:', error);
                document.getElementById('queriesBody').innerHTML = '<tr><td colspan="8" class="no-data">Error loading issues</td></tr>';
            }
        }

        async function loadStats() {
            try {
                const response = await fetch('user_queries_api.php?action=stats');
                const data = await response.json();

                if (data.success) {
                    const stats = data.stats;
                    const statsHtml = `
                        <div class="stat-card">
                            <h3>${stats.total || 0}</h3>
                            <p>Total Issues</p>
                        </div>
                        <div class="stat-card">
                            <h3>${stats.pending || 0}</h3>
                            <p>Pending</p>
                        </div>
                        <div class="stat-card">
                            <h3>${stats.in_progress || 0}</h3>
                            <p>In Progress</p>
                        </div>
                        <div class="stat-card">
                            <h3>${stats.resolved || 0}</h3>
                            <p>Resolved</p>
                        </div>
                    `;
                    document.getElementById('statsGrid').innerHTML = statsHtml;
                }
            } catch (error) {
                console.error('Error loading stats:', error);
            }
        }

        function openEditModal(submissionId, title) {
            currentSubmissionId = submissionId;
            document.getElementById('modalTitle').textContent = title;
            document.getElementById('newStatus').value = 'in_progress';
            document.getElementById('adminNotes').value = '';
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
            currentSubmissionId = null;
        }

        async function updateSubmission() {
            const status = document.getElementById('newStatus').value;
            const notes = document.getElementById('adminNotes').value;

            try {
                const response = await fetch('user_queries_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=update_status&submission_id=${currentSubmissionId}&status=${status}&admin_notes=${encodeURIComponent(notes)}`
                });

                const data = await response.json();
                
                if (data.success) {
                    alert('??? ' + data.message);
                    closeModal();
                    loadSubmissions();
                } else {
                    alert('??? ' + data.message);
                }
            } catch (error) {
                alert('??? Error updating submission');
                console.error(error);
            }
        }

        function viewDetails(submissionId) {
            alert(`View details for submission ${submissionId} (feature coming soon)`);
        }

        // Load on page load
        window.addEventListener('load', loadSubmissions);
    </script>
</body>
</html>


