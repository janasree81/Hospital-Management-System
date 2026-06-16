<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] !== 'a') {
    header("Location: ../index.php");
    exit;
}

// Use the connection from config folder
include __DIR__ . '/../../config/connection.php';
/** @var mysqli $database */

// Get saved queries
$admin_id = $_SESSION['admin_id'] ?? intval($_SESSION['nid'] ?? 1);
$saved_queries = $database->query("
    SELECT query_id, query_name, query_description, 
           status_filter, priority_filter, category_filter,
           is_favorite, execution_count, last_executed
    FROM complaint_queries
    WHERE created_by = $admin_id
    ORDER BY is_favorite DESC, last_executed DESC
")->fetch_all(MYSQLI_ASSOC);

// Get templates
$templates = $database->query("
    SELECT template_id, template_name, template_description, 
           template_category, icon, color_tag
    FROM query_templates
    WHERE is_active = 1
    ORDER BY template_category, template_name
")->fetch_all(MYSQLI_ASSOC);

// Get categories for filter
$categories = $database->query("
    SELECT category_name FROM complaint_categories ORDER BY category_name
")->fetch_all(MYSQLI_ASSOC);

// Get recent execution history
$recent_history = $database->query("
    SELECT eh.execution_id, cq.query_name, eh.results_count, 
           eh.execution_time_ms, eh.executed_at
    FROM query_execution_history eh
    LEFT JOIN complaint_queries cq ON eh.query_id = cq.query_id
    WHERE eh.admin_id = $admin_id
    ORDER BY eh.executed_at DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Query Management - HMS Admin</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 2rem;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .header h1 {
            color: #667eea;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .header p {
            color: #666;
            font-size: 0.95rem;
        }

        .breadcrumb-nav {
            color: #999;
            font-size: 0.9rem;
            margin-top: 1rem;
        }

        .breadcrumb-nav a {
            color: #667eea;
            text-decoration: none;
        }

        .breadcrumb-nav a:hover {
            text-decoration: underline;
        }

        .main-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
        }

        .sidebar {
            height: fit-content;
            position: sticky;
            top: 2rem;
        }

        .sidebar-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .sidebar-card h3 {
            color: #667eea;
            font-size: 1.1rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .sidebar-button {
            display: block;
            width: 100%;
            padding: 0.8rem;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-align: left;
        }

        .sidebar-button:hover {
            transform: translateX(4px);
            box-shadow: 0 3px 10px rgba(102, 126, 234, 0.3);
        }

        .sidebar-button.secondary {
            background: #f0f0f0;
            color: #333;
        }

        .sidebar-button.secondary:hover {
            background: #e0e0e0;
        }

        .query-item {
            padding: 0.8rem;
            background: #f9f9f9;
            border-radius: 6px;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .query-item:hover {
            background: #efefef;
            border-left-color: #667eea;
        }

        .query-item small {
            display: block;
            color: #999;
            font-size: 0.8rem;
            margin-top: 0.3rem;
        }

        .query-item-name {
            font-weight: 600;
            color: #333;
        }

        .favorite-star {
            float: right;
            cursor: pointer;
            font-size: 1.2rem;
        }

        .content {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .tabs {
            display: flex;
            gap: 0;
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 2rem;
        }

        .tab {
            padding: 1rem 1.5rem;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            color: #999;
            font-weight: 600;
            transition: all 0.3s ease;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
        }

        .tab:hover {
            color: #667eea;
        }

        .tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .query-builder {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            color: #333;
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        input, select, textarea {
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }

        .btn-secondary:hover {
            background: #e0e0e0;
        }

        .templates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .template-card {
            background: #f9f9f9;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .template-card:hover {
            border-color: #667eea;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.2);
            transform: translateY(-4px);
        }

        .template-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .template-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.3rem;
        }

        .template-desc {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .template-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: #e0e0e0;
            border-radius: 20px;
            font-size: 0.8rem;
            color: #666;
        }

        .results-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
        }

        .results-table th {
            background: #f5f5f5;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e0e0e0;
        }

        .results-table td {
            padding: 1rem;
            border-bottom: 1px solid #e0e0e0;
        }

        .results-table tr:hover {
            background: #f9f9f9;
        }

        .status-badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-new { background: #e3f2fd; color: #1976d2; }
        .status-in_progress { background: #fff3e0; color: #f57c00; }
        .status-resolved { background: #c8e6c9; color: #2e7d32; }
        .status-closed { background: #f3e5f5; color: #7b1fa2; }
        .status-escalated { background: #ffcdd2; color: #c62828; }

        .priority-low { color: #2e7d32; }
        .priority-medium { color: #f57c00; }
        .priority-high { color: #d32f2f; }
        .priority-critical { color: #b71c1c; font-weight: bold; }

        .history-item {
            padding: 0.8rem;
            background: #f9f9f9;
            border-radius: 6px;
            margin-bottom: 0.5rem;
            border-left: 3px solid #667eea;
        }

        .history-time {
            color: #999;
            font-size: 0.85rem;
        }

        .history-stats {
            display: flex;
            gap: 1rem;
            margin-top: 0.3rem;
            font-size: 0.9rem;
        }

        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            border-left: 4px solid;
        }

        .alert-success {
            background: #c8e6c9;
            color: #2e7d32;
            border-left-color: #2e7d32;
        }

        .alert-error {
            background: #ffcdd2;
            color: #b71c1c;
            border-left-color: #b71c1c;
        }

        @media (max-width: 768px) {
            .main-grid {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: relative;
                top: auto;
            }

            .query-builder {
                grid-template-columns: 1fr;
            }

            .tabs {
                flex-wrap: wrap;
            }

            .tab {
                padding: 0.8rem 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>🔍 Query Management System</h1>
            <p>Advanced search, saved queries, and query templates for complaint management</p>
            <div class="breadcrumb-nav">
                <a href="admin_complaints_dashboard.php">Dashboard</a> / Query Manager
            </div>
        </div>

        <div class="main-grid">
            <!-- Sidebar -->
            <div class="sidebar">
                <!-- Quick Actions -->
                <div class="sidebar-card">
                    <h3>⚡ Quick Actions</h3>
                    <button class="sidebar-button" onclick="switchTab('builder')">
                        ➕ New Query
                    </button>
                    <button class="sidebar-button secondary" onclick="switchTab('templates')">
                        📋 Templates
                    </button>
                    <button class="sidebar-button secondary" onclick="switchTab('history')">
                        ⏱️ History
                    </button>
                </div>

                <!-- Recent Queries -->
                <?php if (!empty($saved_queries)): ?>
                <div class="sidebar-card">
                    <h3>⭐ My Queries</h3>
                    <?php foreach (array_slice($saved_queries, 0, 10) as $query): ?>
                        <div class="query-item" onclick="loadQuery(<?php echo $query['query_id']; ?>)">
                            <span class="favorite-star" onclick="event.stopPropagation(); toggleFavorite(<?php echo $query['query_id']; ?>)">
                                <?php echo $query['is_favorite'] ? '⭐' : '☆'; ?>
                            </span>
                            <div class="query-item-name"><?php echo htmlspecialchars($query['query_name']); ?></div>
                            <small><?php echo $query['execution_count']; ?> executions</small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Main Content -->
            <div class="content">
                <!-- Tabs -->
                <div class="tabs">
                    <button class="tab active" onclick="switchTab('builder')">Query Builder</button>
                    <button class="tab" onclick="switchTab('templates')">Templates</button>
                    <button class="tab" onclick="switchTab('history')">Execution History</button>
                </div>

                <!-- Query Builder Tab -->
                <div id="tab-builder" class="tab-content active">
                    <h2 style="margin-bottom: 1.5rem; color: #333;">Build Custom Query</h2>
                    
                    <form id="queryForm">
                        <div class="form-group" style="grid-column: 1/-1;">
                            <label>Query Name *</label>
                            <input type="text" id="queryName" name="query_name" placeholder="e.g., Unresolved High Priority" required>
                        </div>

                        <div class="form-group" style="grid-column: 1/-1;">
                            <label>Description</label>
                            <textarea id="queryDesc" name="query_description" placeholder="Describe what this query finds..." style="min-height: 80px;"></textarea>
                        </div>

                        <div class="query-builder">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status_filter" id="statusFilter">
                                    <option value="">All Status</option>
                                    <option value="new">New</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="resolved">Resolved</option>
                                    <option value="escalated">Escalated</option>
                                    <option value="closed">Closed</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Priority</label>
                                <select name="priority_filter" id="priorityFilter">
                                    <option value="">All Priorities</option>
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Category</label>
                                <select name="category_filter" id="categoryFilter">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat['category_name']); ?>">
                                            <?php echo htmlspecialchars($cat['category_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>From Date</label>
                                <input type="date" name="date_from" id="dateFrom">
                            </div>

                            <div class="form-group">
                                <label>To Date</label>
                                <input type="date" name="date_to" id="dateTo">
                            </div>

                            <div class="form-group">
                                <label>Min Urgency Score</label>
                                <input type="number" name="urgency_min" id="urgencyMin" min="0" max="100" value="0">
                            </div>

                            <div class="form-group">
                                <label>Max Urgency Score</label>
                                <input type="number" name="urgency_max" id="urgencyMax" min="0" max="100" value="100">
                            </div>

                            <div class="form-group">
                                <label>Sort By</label>
                                <select name="sorting_field" id="sortingField">
                                    <option value="complaint_date">Date Filed</option>
                                    <option value="urgency_score">Urgency Score</option>
                                    <option value="priority">Priority</option>
                                    <option value="complaint_id">ID</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Sort Order</label>
                                <select name="sorting_order" id="sortingOrder">
                                    <option value="DESC">Descending</option>
                                    <option value="ASC">Ascending</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="is_public" id="isPublic" value="1" style="width: auto; margin-right: 0.5rem;">
                                Share with other admins
                            </label>
                        </div>

                        <div class="actions">
                            <button type="button" class="btn btn-primary" onclick="executeQuery()">
                                🔎 Execute Query
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="saveQuery()">
                                💾 Save Query
                            </button>
                            <button type="reset" class="btn btn-secondary">
                                🔄 Reset
                            </button>
                        </div>
                    </form>

                    <!-- Results -->
                    <div id="resultsContainer" style="display:none; margin-top: 2rem;">
                        <h3 style="color: #333; margin-bottom: 1rem;">Results</h3>
                        <div id="resultsInfo" style="padding: 0.8rem; background: #f0f7ff; border-left: 4px solid #667eea; border-radius: 6px; margin-bottom: 1rem;"></div>
                        <table class="results-table" id="resultsTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Status</th>
                                    <th>Priority</th>
                                    <th>Urgency</th>
                                    <th>Filed</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <!-- Templates Tab -->
                <div id="tab-templates" class="tab-content">
                    <h2 style="margin-bottom: 1.5rem; color: #333;">Query Templates</h2>
                    
                    <div class="templates-grid">
                        <?php foreach ($templates as $template): ?>
                            <?php
                            $icon = trim((string)($template['icon'] ?? ''));
                            if ($icon === '' || strpos($icon, '?') !== false) {
                                $category = (string)($template['template_category'] ?? 'template');
                                $icon = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $category), 0, 2));
                                if ($icon === '') {
                                    $icon = 'T';
                                }
                            }
                            ?>
                            <div class="template-card" onclick="useTemplate(<?php echo (int)$template['template_id']; ?>, <?php echo json_encode($template['template_name']); ?>)">
                                <div class="template-icon"><?php echo $icon; ?></div>
                                <div class="template-name"><?php echo htmlspecialchars($template['template_name']); ?></div>
                                <div class="template-desc"><?php echo htmlspecialchars($template['template_description']); ?></div>
                                <span class="template-badge"><?php echo ucfirst(str_replace('_', ' ', $template['template_category'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- History Tab -->
                <div id="tab-history" class="tab-content">
                    <h2 style="margin-bottom: 1.5rem; color: #333;">Execution History</h2>
                    
                    <?php if (!empty($recent_history)): ?>
                        <?php foreach ($recent_history as $item): ?>
                            <div class="history-item">
                                <strong><?php echo htmlspecialchars($item['query_name'] ?? 'Unnamed Query'); ?></strong>
                                <div class="history-time"><?php echo date('M d, Y H:i', strtotime($item['executed_at'])); ?></div>
                                <div class="history-stats">
                                    <span>📊 <?php echo $item['results_count']; ?> results</span>
                                    <span>⏱️ <?php echo round($item['execution_time_ms'], 2); ?>ms</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #999;">No query history yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });

            // Show selected tab
            document.getElementById('tab-' + tabName).classList.add('active');
            event.target.classList.add('active');
        }

        function executeQuery() {
            const formData = new FormData(document.getElementById('queryForm'));
            const params = new URLSearchParams(formData);

            fetch('query_management_api.php?action=save_query', {
                method: 'POST',
                body: params
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const queryId = data.query_id;
                    
                    // Execute the query
                    fetch(`query_management_api.php?action=execute_query&query_id=${queryId}`)
                        .then(response => response.json())
                        .then(result => {
                            if (result.success) {
                                displayResults(result);
                            } else {
                                alert('Error: ' + result.message);
                            }
                        });
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }

        function displayResults(data) {
            const container = document.getElementById('resultsContainer');
            const tbody = document.querySelector('#resultsTable tbody');
            
            tbody.innerHTML = '';
            
            data.results.forEach(row => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>#${row.complaint_id}</td>
                    <td>${row.complaint_title.substring(0, 30)}...</td>
                    <td><span class="status-badge status-${row.status}">${row.status.replace('_', ' ').toUpperCase()}</span></td>
                    <td><span class="priority-${row.priority}">● ${row.priority.toUpperCase()}</span></td>
                    <td>${row.urgency_score}/100</td>
                    <td>${new Date(row.complaint_date).toLocaleDateString()}</td>
                    <td><a href="complaint_details.php?id=${row.complaint_id}" style="color: #667eea;">View</a></td>
                `;
                tbody.appendChild(tr);
            });

            document.getElementById('resultsInfo').innerHTML = `
                <strong>Results:</strong> ${data.total} complaints found | 
                <strong>Time:</strong> ${data.execution_time_ms}ms | 
                <strong>Page:</strong> ${data.page} of ${data.total_pages}
            `;
            
            container.style.display = 'block';
        }

        function saveQuery() {
            const queryName = document.getElementById('queryName').value;
            if (!queryName) {
                alert('Please enter a query name');
                return;
            }

            const formData = new FormData(document.getElementById('queryForm'));
            const params = new URLSearchParams(formData);

            fetch('query_management_api.php?action=save_query', {
                method: 'POST',
                body: params
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Query saved successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }

        function useTemplate(templateId, templateName) {
            const queryName = prompt('Enter a name for this query:', templateName);
            if (!queryName) return;

            const params = new URLSearchParams({
                template_id: templateId,
                query_name: queryName
            });

            fetch('query_management_api.php?action=create_from_template', {
                method: 'POST',
                body: params
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Query created! Redirecting...');
                    window.location.href = `query_management_ui.php`;
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }

        function toggleFavorite(queryId) {
            const params = new URLSearchParams({
                query_id: queryId
            });

            fetch('query_management_api.php?action=toggle_favorite', {
                method: 'POST',
                body: params
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }

        function loadQuery(queryId) {
            // Load query and populate form
            fetch(`query_management_api.php?action=execute_query&query_id=${queryId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const config = data.query_config;
                        if (config.status_filter) document.getElementById('statusFilter').value = config.status_filter;
                        if (config.priority_filter) document.getElementById('priorityFilter').value = config.priority_filter;
                        if (config.category_filter) document.getElementById('categoryFilter').value = config.category_filter;
                        if (config.date_from) document.getElementById('dateFrom').value = config.date_from;
                        if (config.date_to) document.getElementById('dateTo').value = config.date_to;
                        document.getElementById('urgencyMin').value = config.urgency_min || 0;
                        document.getElementById('urgencyMax').value = config.urgency_max || 100;
                        
                        switchTab('builder');
                        displayResults(data);
                    }
                });
        }
    </script>
</body>
</html>
