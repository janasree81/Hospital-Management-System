<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['usertype'] != 'p') {
    header("Location: ../patient_login.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
$patient_name = htmlspecialchars($_SESSION['name'] ?? 'Patient');
$patient_id = $_SESSION['pid'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raise Query/Complaint - HMS</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { max-width: 700px; margin: 0 auto; background: white; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); overflow: hidden; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
        .header h1 { font-size: 28px; margin-bottom: 5px; }
        .header p { opacity: 0.9; }
        .content { padding: 40px; }
        .form-group { margin-bottom: 25px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; font-size: 15px; }
        input[type="text"], textarea, select { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 6px; font-family: inherit; font-size: 14px; transition: border-color 0.3s; }
        input[type="text"]:focus, textarea:focus, select:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); }
        textarea { resize: vertical; min-height: 120px; }
        .button-group { display: flex; gap: 12px; }
        button { padding: 12px 30px; border: none; border-radius: 6px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-submit { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; flex: 1; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3); }
        .btn-submit:active { transform: translateY(0); }
        .btn-back { background: #f0f0f0; color: #333; flex: 1; }
        .btn-back:hover { background: #e0e0e0; }
        .message { padding: 15px; border-radius: 6px; margin-bottom: 20px; display: none; }
        .message.success { background: #c8e6c9; color: #2e7d32; border: 1px solid #66bb6a; }
        .message.error { background: #ffcdd2; color: #c62828; border: 1px solid #ef5350; }
        .priority-options, .type-options { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px; margin-top: 10px; }
        .radio-option { display: flex; align-items: center; }
        .radio-option input { margin-right: 8px; }
        .submissions { margin-top: 40px; padding-top: 40px; border-top: 2px solid #f0f0f0; }
        .submissions h2 { font-size: 20px; margin-bottom: 20px; color: #333; }
        .submission-item { background: #f9f9f9; padding: 15px; border-radius: 6px; margin-bottom: 12px; border-left: 4px solid #667eea; }
        .submission-item h3 { font-size: 16px; color: #333; margin-bottom: 5px; }
        .submission-meta { font-size: 13px; color: #999; }
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; margin-right: 8px; }
        .status-submitted { background: #e3f2fd; color: #1976d2; }
        .status-acknowledged { background: #f3e5f5; color: #7b1fa2; }
        .status-in_progress { background: #fff3e0; color: #f57c00; }
        .status-resolved { background: #c8e6c9; color: #2e7d32; }
        .status-closed { background: #f5f5f5; color: #616161; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 12px; }
        .priority-low { background: #e0f2f1; color: #00695c; }
        .priority-medium { background: #fff3e0; color: #f57c00; }
        .priority-high { background: #ffebee; color: #c62828; }
        .priority-critical { background: #ffe0b2; color: #e65100; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Raise a Query/Complaint</h1>
            <p>Tell us about your concern or feedback</p>
        </div>

        <div class="content">
            <div class="message" id="message"></div>

            <form id="queryForm">
                <div class="form-group">
                    <label>Your Name</label>
                    <input type="text" value="<?php echo $patient_name; ?>" disabled style="background: #f5f5f5; color: #999;">
                </div>

                <div class="form-group">
                    <label for="title">Query Title *</label>
                    <input type="text" id="title" name="title" placeholder="e.g., Billing discrepancy, Poor service, Request for information" required>
                </div>

                <div class="form-group">
                    <label for="description">Detailed Description *</label>
                    <textarea id="description" name="description" placeholder="Please provide detailed information about your query or complaint..." required></textarea>
                </div>

                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="Billing & Payment">Billing & Payment</option>
                        <option value="Medical Quality">Medical Quality</option>
                        <option value="Staff Behavior">Staff Behavior</option>
                        <option value="Facility & Cleanliness">Facility & Cleanliness</option>
                        <option value="Wait Times">Wait Times</option>
                        <option value="Communication">Communication</option>
                        <option value="Equipment & Supplies">Equipment & Supplies</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Query Type</label>
                    <div class="type-options">
                        <label class="radio-option">
                            <input type="radio" name="query_type" value="complaint" checked>
                            Complaint
                        </label>
                        <label class="radio-option">
                            <input type="radio" name="query_type" value="suggestion">
                            Suggestion
                        </label>
                        <label class="radio-option">
                            <input type="radio" name="query_type" value="feedback">
                            Feedback
                        </label>
                        <label class="radio-option">
                            <input type="radio" name="query_type" value="issue">
                            Issue
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Priority Level</label>
                    <div class="priority-options">
                        <label class="radio-option">
                            <input type="radio" name="priority" value="low" checked>
                            Low
                        </label>
                        <label class="radio-option">
                            <input type="radio" name="priority" value="medium">
                            Medium
                        </label>
                        <label class="radio-option">
                            <input type="radio" name="priority" value="high">
                            High
                        </label>
                        <label class="radio-option">
                            <input type="radio" name="priority" value="critical">
                            Critical
                        </label>
                    </div>
                </div>

                <div class="button-group">
                    <button type="submit" class="btn-submit">Submit Query</button>
                    <button type="button" class="btn-back" onclick="window.history.back()">Go Back</button>
                </div>
            </form>

            <!-- My Submissions -->
            <div class="submissions">
                <h2>Your Submissions</h2>
                <div id="submissions-list">
                    <p style="color: #999;">Loading your submissions...</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Submit form
        document.getElementById('queryForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(document.getElementById('queryForm'));
            formData.append('action', 'submit');

            try {
                const response = await fetch('../complaints/user_query_api.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                const msgEl = document.getElementById('message');

                if (data.success) {
                    msgEl.textContent = 'Query submitted successfully! We will review it soon.';
                    msgEl.className = 'message success';
                    msgEl.style.display = 'block';
                    document.getElementById('queryForm').reset();
                    loadSubmissions();
                    setTimeout(() => msgEl.style.display = 'none', 5000);
                } else {
                    msgEl.textContent = 'Error: ' + data.message;
                    msgEl.className = 'message error';
                    msgEl.style.display = 'block';
                }
            } catch (error) {
                console.error('Error:', error);
                const msgEl = document.getElementById('message');
                msgEl.textContent = 'Network error. Please try again.';
                msgEl.className = 'message error';
                msgEl.style.display = 'block';
            }
        });

        // Load submissions
        async function loadSubmissions() {
            try {
                const response = await fetch('../complaints/user_query_api.php?action=get_my_submissions');
                const data = await response.json();

                if (data.success && data.submissions.length > 0) {
                    let html = '';
                    data.submissions.forEach(sub => {
                        const date = new Date(sub.submission_date).toLocaleDateString();
                        const badge = `<span class="status-badge status-${sub.status.replace(/[_]/g, '_')}">${sub.status.toUpperCase()}</span>`;
                        const priority = `<span class="badge priority-${sub.priority}">${sub.priority.toUpperCase()}</span>`;
                        
                        html += `
                            <div class="submission-item">
                                <h3>${sub.query_title}</h3>
                                <div class="submission-meta">
                                    ${badge} ${priority} | ${date}
                                </div>
                                <p style="margin-top: 8px; color: #555; font-size: 14px;">${sub.query_description.substring(0, 100)}...</p>
                            </div>
                        `;
                    });
                    document.getElementById('submissions-list').innerHTML = html;
                } else {
                    document.getElementById('submissions-list').innerHTML = '<p style="color: #999;">No submissions yet. Start by submitting your first query above!</p>';
                }
            } catch (error) {
                console.error('Error loading submissions:', error);
            }
        }

        // Load on page load
        window.addEventListener('load', loadSubmissions);
    </script>
</body>
</html>


