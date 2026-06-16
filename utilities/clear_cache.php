<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Clear Cache & Refresh - HMS</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 2rem; max-width: 800px; margin: 0 auto; }
        .container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        h1 { color: #667eea; }
        .steps { background: #f0f7ff; padding: 1.5rem; border-radius: 6px; border-left: 4px solid #667eea; }
        .step { margin: 1rem 0; }
        .step strong { color: #667eea; }
        button { 
            background: #667eea; 
            color: white; 
            border: none; 
            padding: 1rem 2rem; 
            border-radius: 4px; 
            font-size: 1.1rem; 
            cursor: pointer;
            margin: 1rem 0;
            display: block;
            width: 100%;
        }
        button:hover { background: #764ba2; }
        .success { color: #22c55e; }
        code { background: #f3f3f3; padding: 0.2rem 0.5rem; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔄 Clear Browser Cache</h1>
        <p>If the index.php page isn't showing updates, your browser might have cached the old version.</p>
        
        <div class="steps">
            <h2>Option 1: Hard Refresh (Quickest)</h2>
            <div class="step">
                <strong>For Windows/Linux:</strong> Press <code>Ctrl + Shift + R</code>
            </div>
            <div class="step">
                <strong>For Mac:</strong> Press <code>Cmd + Shift + R</code>
            </div>
            
            <h2>Option 2: Clear All Cache</h2>
            <div class="step">
                1. Press <code>Ctrl + Shift + Delete</code> (Windows) or <code>Cmd + Shift + Delete</code> (Mac)
            </div>
            <div class="step">
                2. Make sure <strong>"Cached images and files"</strong> is checked
            </div>
            <div class="step">
                3. Click <strong>"Clear data"</strong>
            </div>
            <div class="step">
                4. Go to <a href="http://localhost/hms/index.php">http://localhost/hms/index.php</a>
            </div>
        </div>
        
        <h2>✅ After Clearing Cache:</h2>
        <p>The page should now show the latest version with updated registration and login forms.</p>
        
        <button onclick="window.location.href='http://localhost/hms/index.php';">
            ✓ Go to Updated Login Page
        </button>
        
        <h2>🆘 Alternative Pages to Test</h2>
        <ul>
            <li><a href="http://localhost/hms/patient_login.php">Patient Login Only (Simplified)</a></li>
            <li><a href="http://localhost/hms/register.php">Patient Registration Only</a></li>
            <li><a href="http://localhost/hms/login_diagnostic.php">Login Diagnostic Tool</a></li>
        </ul>
    </div>
</body>
</html>
