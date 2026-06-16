<?php
session_start();
include '../system/config/connection.php';
/** @var mysqli $database */

// Get all patients
$patients = $database->query("SELECT pid, pname, pemail, ptel, pstatus FROM patient ORDER BY pid DESC");

// Get recently registered (last 10)
$recent = $database->query("SELECT pid, pname, pemail, ptel, pstatus FROM patient ORDER BY pid DESC LIMIT 10");

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient QR Codes - HMS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { color: white; margin-bottom: 2rem; text-align: center; }
        
        .toolbar {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
        }
        
        .toolbar button {
            background: #667eea;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
        }
        
        .toolbar button:hover { background: #764ba2; }
        
        .search-box {
            flex: 1;
            min-width: 250px;
        }
        
        .search-box input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        .qr-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .qr-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .qr-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        
        .qr-image {
            width: 100%;
            max-width: 200px;
            height: 200px;
            margin: 1rem auto;
            border: 2px solid #667eea;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f9f9f9;
        }
        
        .qr-image img {
            max-width: 100%;
            max-height: 100%;
        }
        
        .qr-info {
            text-align: left;
            margin: 1rem 0;
        }
        
        .patient-name { 
            font-weight: 600;
            color: #667eea;
            margin-bottom: 0.25rem;
            font-size: 1.1rem;
        }
        
        .patient-id {
            font-size: 0.9rem;
            color: #999;
            margin-bottom: 0.5rem;
        }
        
        .patient-email {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 0.5rem;
            word-break: break-all;
        }
        
        .patient-phone {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 1rem;
        }
        
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        
        .card-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .btn-small {
            flex: 1;
            padding: 0.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .btn-download { background: #667eea; color: white; }
        .btn-download:hover { background: #764ba2; }
        
        .btn-print { background: #28a745; color: white; }
        .btn-print:hover { background: #218838; }
        
        .section-header {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .section-header h2 {
            color: #667eea;
            margin-bottom: 0.5rem;
        }
        
        .section-header p {
            color: #666;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        th {
            background: #667eea;
            color: white;
            padding: 1rem;
            text-align: left;
        }
        
        td {
            padding: 1rem;
            border-bottom: 1px solid #e0e0e0;
        }
        
        tr:hover { background: #f9f9f9; }
        
        .no-data {
            text-align: center;
            color: #999;
            padding: 2rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📱 Patient QR Code Management</h1>
        
        <div class="toolbar">
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Search by patient name or ID..." onkeyup="filterPatients()">
            </div>
            <button onclick="downloadAllQR()">📥 Download All QR Codes</button>
            <button onclick="goToScanner()">📱 Open Scanner</button>
        </div>
        
        <div class="section-header">
            <h2>📊 Total Patients: <?php echo $patients->num_rows; ?></h2>
            <p>All registered patients with their unique QR codes</p>
        </div>
        
        <div class="qr-grid" id="qrGrid">
            <?php
            $patients = $database->query("SELECT pid, pname, pemail, ptel, pstatus FROM patient ORDER BY pid DESC");
            
            if ($patients->num_rows > 0) {
                while ($patient = $patients->fetch_assoc()) {
                    $statusClass = $patient['pstatus'] == 1 ? 'status-active' : 'status-inactive';
                    $statusText = $patient['pstatus'] == 1 ? '✅ Active' : '❌ Inactive';
                    $qrFile = "qr_codes/patient_" . $patient['pid'] . ".png";
                    $qrExists = file_exists($qrFile);
                    ?>
                    <div class="qr-card" data-search="<?php echo strtolower($patient['pname'] . ' ' . $patient['pid']); ?>">
                        <div class="qr-image">
                            <?php if ($qrExists): ?>
                                <img src="<?php echo $qrFile; ?>" alt="QR Code">
                            <?php else: ?>
                                <span style="color: #999;">No QR Code</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="qr-info">
                            <div class="patient-name"><?php echo htmlspecialchars($patient['pname']); ?></div>
                            <div class="patient-id">PID: <?php echo $patient['pid']; ?></div>
                            <div class="patient-email"><?php echo htmlspecialchars($patient['pemail']); ?></div>
                            <div class="patient-phone"><?php echo htmlspecialchars($patient['ptel']); ?></div>
                            <div style="margin-top: 0.5rem;">
                                <span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                            </div>
                        </div>
                        
                        <div class="card-actions">
                            <?php if ($qrExists): ?>
                                <button class="btn-small btn-download" onclick="downloadQR(<?php echo $patient['pid']; ?>, '<?php echo htmlspecialchars($patient['pname']); ?>')">
                                    📥 Download
                                </button>
                                <button class="btn-small btn-print" onclick="printQR(<?php echo $patient['pid']; ?>, '<?php echo htmlspecialchars($patient['pname']); ?>')">
                                    🖨️ Print
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo '<div class="no-data">No patients registered yet</div>';
            }
            ?>
        </div>
    </div>
    
    <script>
        function filterPatients() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.qr-card');
            
            cards.forEach(card => {
                const searchData = card.getAttribute('data-search');
                if (searchData.includes(searchTerm)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }
        
        function downloadQR(pid, name) {
            const link = document.createElement('a');
            link.href = 'qr_codes/patient_' + pid + '.png';
            link.download = 'patient_qr_' + pid + '_' + name.replace(/\s+/g, '_') + '.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        function printQR(pid, name) {
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Patient QR Code - ${name}</title>
                    <style>
                        body { font-family: Arial, sans-serif; text-align: center; padding: 2rem; }
                        .container { max-width: 600px; margin: 0 auto; }
                        img { max-width: 400px; margin: 2rem 0; }
                        .info { margin: 2rem 0; }
                        .info h2 { color: #667eea; }
                        @media print { body { margin: 0; } }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <h1>Patient QR Code</h1>
                        <div class="info">
                            <h2>${name}</h2>
                            <p>Patient ID: ${pid}</p>
                        </div>
                        <img src="qr_codes/patient_${pid}.png" alt="QR Code">
                        <p>Scan this QR code to view patient details</p>
                    </div>
                </body>
                </html>
            `);
            printWindow.document.close();
            setTimeout(() => printWindow.print(), 250);
        }
        
        function downloadAllQR() {
            alert('Downloading all QR codes...\n\nPlease select a location to save the file.');
            // In production, create a ZIP file of all QR codes
        }
        
        function goToScanner() {
            window.location.href = 'admin/qr_scanner.php';
        }
    </script>
</body>
</html>
