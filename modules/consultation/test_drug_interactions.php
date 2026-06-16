<?php
/**
 * Drug Interaction Verification & Testing Page
 * Tests the drug interaction checker system
 * Provides interface to verify interactions before prescription
 */

session_start();

if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . '/../../system/config/connection.php';
include __DIR__ . '/DrugInteractionChecker.php';

/** @var mysqli $database */

$test_results = [];
$error_message = '';
$checker = new DrugInteractionChecker($database);

// Handle Test Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['test_interaction'])) {
    $drug_ids = isset($_POST['drug_ids']) ? (array)$_POST['drug_ids'] : [];
    $drug_ids = array_map('intval', array_filter($drug_ids));
    
    if (count($drug_ids) >= 2) {
        // Get patient data if provided
        $patient_data = [];
        if (isset($_POST['patient_id']) && intval($_POST['patient_id']) > 0) {
            $pid = intval($_POST['patient_id']);
            $p_stmt = $database->prepare("SELECT * FROM patient WHERE pid = ?");
            $p_stmt->bind_param("i", $pid);
            $p_stmt->execute();
            $patient_result = $p_stmt->get_result();
            
            if ($patient_result->num_rows > 0) {
                $patient = $patient_result->fetch_assoc();
                $patient_data = [
                    'age' => isset($patient['pdob']) ? intval((date('Y') - date('Y', strtotime($patient['pdob'])))) : null,
                    'allergies' => !empty($patient['pallergies']) ? explode(',', $patient['pallergies']) : [],
                    'conditions' => !empty($patient['pmedicalhistory']) ? explode(',', $patient['pmedicalhistory']) : []
                ];
            }
        }
        
        // Run interaction check
        $test_results = $checker->checkMultiDrugInteractions($drug_ids, $patient_data);
    } else {
        $error_message = "Please select at least 2 drugs to check interactions";
    }
}

// Get list of drugs from database
$drugs_query = "SELECT drug_id, drug_name, generic_name FROM drugs_formulary ORDER BY drug_name ASC LIMIT 20";
$drugs_result = $database->query($drugs_query);
$drugs = $drugs_result ? $drugs_result->fetch_all(MYSQLI_ASSOC) : [];

// Get interaction statistics
$total_interactions_query = "SELECT COUNT(*) as count FROM drug_interactions";
$stats = $database->query($total_interactions_query)->fetch_assoc();

// Get sample interactions for display
$sample_interactions_query = "
    SELECT di.*, 
           d1.drug_name as drug_1_name,
           d2.drug_name as drug_2_name
    FROM drug_interactions di
    LEFT JOIN drugs_formulary d1 ON di.drug_id_1 = d1.drug_id
    LEFT JOIN drugs_formulary d2 ON di.drug_id_2 = d2.drug_id
    LIMIT 10
";
$sample_interactions = $database->query($sample_interactions_query)->fetch_all(MYSQLI_ASSOC) ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drug Interaction Checker - HMS</title>
    <link rel="stylesheet" href="../../css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f5f5;
            padding: 2rem;
        }
        
        .container { max-width: 1200px; margin: 0 auto; }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .card-header {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #667eea;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        input[type="number"],
        input[type="text"],
        select,
        textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
            font-size: 1rem;
        }
        
        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .alert-error {
            background: #f8d7da;
            border-left: 4px solid #f5c6cb;
            color: #721c24;
        }
        
        .alert-success {
            background: #d4edda;
            border-left: 4px solid #c3e6cb;
            color: #155724;
        }
        
        .alert-warning {
            background: #fff3cd;
            border-left: 4px solid #ffeaa7;
            color: #856404;
        }
        
        .alert-info {
            background: #d1ecf1;
            border-left: 4px solid #bee5eb;
            color: #0c5460;
        }
        
        .result-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .result-item {
            background: white;
            color: #333;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
            border-left: 4px solid #667eea;
        }
        
        .severity-critical {
            border-left-color: #e74c3c;
            background: #fadbd8;
        }
        
        .severity-high {
            border-left-color: #e67e22;
            background: #fdebd0;
        }
        
        .severity-moderate {
            border-left-color: #f39c12;
            background: #fef5e7;
        }
        
        .severity-low {
            border-left-color: #27ae60;
            background: #d5f4e6;
        }
        
        .severity-none {
            border-left-color: #27ae60;
            background: #d5f4e6;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .drug-selection {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .drug-checkbox {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .drug-checkbox:hover {
            background: #e9ecef;
            border-color: #667eea;
        }
        
        .drug-checkbox input[type="checkbox"] {
            width: auto;
            margin-right: 0.5rem;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>⚕️ Drug Interaction Verification System</h1>
            <p>Test and verify drug interactions before prescribing</p>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['count'] ?? 0; ?></div>
                <div class="stat-label">Known Interactions</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($drugs); ?></div>
                <div class="stat-label">Available Drugs</div>
            </div>
        </div>
        
        <!-- Test Form -->
        <div class="card">
            <div class="card-header">🔍 Test Drug Interactions</div>
            
            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <form method="POST" style="margin-bottom: 2rem;">
                <!-- Patient ID (Optional) -->
                <div class="form-group">
                    <label>Patient ID (Optional - for contraindication checks)</label>
                    <input type="number" name="patient_id" placeholder="Enter patient ID for allergies/conditions">
                </div>
                
                <!-- Drug Selection -->
                <div class="form-group">
                    <label>Select Drugs to Check (Choose 2+)</label>
                    <div class="drug-selection">
                        <?php foreach ($drugs as $drug): ?>
                            <label class="drug-checkbox">
                                <input type="checkbox" name="drug_ids[]" value="<?php echo $drug['drug_id']; ?>">
                                <span>
                                    <strong><?php echo htmlspecialchars($drug['drug_name']); ?></strong><br>
                                    <small style="opacity: 0.8;"><?php echo htmlspecialchars($drug['generic_name'] ?? ''); ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <button type="submit" name="test_interaction" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1rem; margin-top: 1rem;">
                    ? Check Drug Interactions
                </button>
            </form>
        </div>
        
        <!-- Test Results -->
        <?php if (!empty($test_results)): ?>
            <div class="card">
                <div class="card-header">📊 Interaction Analysis Results</div>
                
                <!-- Overall Risk Assessment -->
                <div class="result-box">
                    <h3 style="margin-bottom: 1rem;">Overall Risk Level</h3>
                    <div style="font-size: 1.5rem; margin-bottom: 1rem;">
                        <?php
                        $risk_level = $test_results['risk_level'] ?? 'none';
                        $risk_emoji = [
                            'critical' => '🔴',
                            'high' => '🟠',
                            'moderate' => '🟡',
                            'low' => '🟢',
                            'none' => '✅'
                        ];
                        echo ($risk_emoji[$risk_level] ?? '❓') . ' ' . strtoupper($risk_level);
                        ?>
                    </div>
                    <p><?php echo htmlspecialchars($test_results['summary'] ?? 'No summary available'); ?></p>
                </div>
                
                <!-- Drug Interactions -->
                <?php if (!empty($test_results['drug_interactions'])): ?>
                    <h4 style="margin: 1.5rem 0 1rem 0; color: #333;">⚠️ Drug-Drug Interactions Detected</h4>
                    <?php foreach ($test_results['drug_interactions'] as $interaction): ?>
                        <div class="result-item <?php echo 'severity-' . strtolower(str_replace(' ', '_', $interaction['type'] ?? 'low')); ?>">
                            <h5 style="margin: 0 0 0.5rem 0;">
                                <?php echo htmlspecialchars($interaction['drug_1_name'] ?? 'Drug') . ' + ' . htmlspecialchars($interaction['drug_2_name'] ?? 'Drug'); ?>
                            </h5>
                            <p style="margin: 0.3rem 0;"><strong>Type:</strong> <?php echo htmlspecialchars($interaction['type'] ?? 'Unknown'); ?></p>
                            <p style="margin: 0.3rem 0;"><strong>Severity:</strong> <?php echo intval($interaction['severity_score'] ?? 0); ?>/100</p>
                            <p style="margin: 0.3rem 0;"><strong>Description:</strong> <?php echo htmlspecialchars($interaction['description'] ?? 'No description'); ?></p>
                            <p style="margin: 0.3rem 0;"><strong>Management:</strong> <?php echo htmlspecialchars($interaction['management'] ?? 'Monitor closely'); ?></p>
                            <p style="margin: 0;"><strong>Evidence Level:</strong> <?php echo htmlspecialchars($interaction['evidence_level'] ?? 'Unknown'); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- Contraindications -->
                <?php if (!empty($test_results['contraindications'])): ?>
                    <h4 style="margin: 1.5rem 0 1rem 0; color: #333;">🚫 Contraindications Found</h4>
                    <?php foreach ($test_results['contraindications'] as $contra): ?>
                        <div class="result-item severity-critical">
                            <h5 style="margin: 0 0 0.5rem 0;">
                                <?php echo htmlspecialchars($contra['drug_name'] ?? 'Drug'); ?>
                            </h5>
                            <?php if (isset($contra['contraindicated_condition'])): ?>
                                <p style="margin: 0.3rem 0;"><strong>Contraindicated for:</strong> <?php echo htmlspecialchars($contra['contraindicated_condition']); ?></p>
                            <?php endif; ?>
                            <?php if (isset($contra['allergen'])): ?>
                                <p style="margin: 0.3rem 0;"><strong>Allergen:</strong> <?php echo htmlspecialchars($contra['allergen']); ?></p>
                            <?php endif; ?>
                            <p style="margin: 0.3rem 0;"><strong>Severity:</strong> <?php echo htmlspecialchars($contra['severity'] ?? 'Unknown'); ?></p>
                            <p style="margin: 0;"><strong>Notes:</strong> <?php echo htmlspecialchars($contra['notes'] ?? 'Consider alternative'); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- Warnings -->
                <?php if (!empty($test_results['warnings'])): ?>
                    <h4 style="margin: 1.5rem 0 1rem 0; color: #333;">⚡ Additional Warnings</h4>
                    <?php foreach ($test_results['warnings'] as $warning): ?>
                        <div class="result-item severity-moderate">
                            <p style="margin: 0;"><strong>Warning:</strong> <?php echo htmlspecialchars($warning['warning'] ?? 'Unknown warning'); ?></p>
                            <?php if (isset($warning['recommended_age'])): ?>
                                <p style="margin: 0.3rem 0;"><strong>Recommended Age:</strong> <?php echo htmlspecialchars($warning['recommended_age']); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- No Issues -->
                <?php if (empty($test_results['drug_interactions']) && empty($test_results['contraindications']) && empty($test_results['warnings'])): ?>
                    <div class="alert alert-success">
                        ✅ No interactions or contraindications detected. Safe to prescribe together.
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <!-- Sample Interactions Database -->
        <div class="card">
            <div class="card-header">📋 Sample Known Interactions</div>
            
            <?php if (!empty($sample_interactions)): ?>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8f9fa; border-bottom: 2px solid #ddd;">
                            <th style="padding: 1rem; text-align: left; border: 1px solid #ddd;">Drug 1</th>
                            <th style="padding: 1rem; text-align: left; border: 1px solid #ddd;">Drug 2</th>
                            <th style="padding: 1rem; text-align: left; border: 1px solid #ddd;">Type</th>
                            <th style="padding: 1rem; text-align: left; border: 1px solid #ddd;">Severity</th>
                            <th style="padding: 1rem; text-align: left; border: 1px solid #ddd;">Management</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sample_interactions as $inter): ?>
                            <tr style="border-bottom: 1px solid #ddd;">
                                <td style="padding: 1rem; border: 1px solid #ddd;">
                                    <strong><?php echo htmlspecialchars($inter['drug_1_name'] ?? 'Drug #' . $inter['drug_id_1']); ?></strong>
                                </td>
                                <td style="padding: 1rem; border: 1px solid #ddd;">
                                    <strong><?php echo htmlspecialchars($inter['drug_2_name'] ?? 'Drug #' . $inter['drug_id_2']); ?></strong>
                                </td>
                                <td style="padding: 1rem; border: 1px solid #ddd;">
                                    <?php echo htmlspecialchars($inter['interaction_type'] ?? 'Unknown'); ?>
                                </td>
                                <td style="padding: 1rem; border: 1px solid #ddd;">
                                    <span style="padding: 0.25rem 0.5rem; border-radius: 3px; background: <?php 
                                        $severity = intval($inter['severity_score'] ?? 0);
                                        echo $severity >= 80 ? '#e74c3c' : ($severity >= 50 ? '#e67e22' : '#f39c12');
                                    ?>; color: white; font-size: 0.9rem;">
                                        <?php echo $inter['severity_score'] ?? '0'; ?>/100
                                    </span>
                                </td>
                                <td style="padding: 1rem; border: 1px solid #ddd; font-size: 0.9rem;">
                                    <?php echo htmlspecialchars(substr($inter['management_notes'] ?? 'Monitor', 0, 50)) . '...'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info">
                    No sample interactions in database yet. Add drug interactions to see them here.
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Testing Guide -->
        <div class="card">
            <div class="card-header">📖 Testing Guide</div>
            <div style="line-height: 1.8; color: #555;">
                <h4 style="color: #333; margin: 1rem 0 0.5rem 0;">How to Test Drug Interactions:</h4>
                <ol style="margin-left: 1.5rem;">
                    <li><strong>Select Drugs:</strong> Check at least 2 drugs from the list to test their interactions</li>
                    <li><strong>Optional Patient:</strong> Enter a patient ID to also check for contraindications based on allergies/conditions</li>
                    <li><strong>Check Interactions:</strong> Click the button to analyze drug combinations</li>
                    <li><strong>Review Results:</strong> See any interactions, contraindications, and warnings</li>
                    <li><strong>Safe Prescribing:</strong> Use this information to make safe prescribing decisions</li>
                </ol>
                
                <h4 style="color: #333; margin: 1rem 0 0.5rem 0;">Risk Levels:</h4>
                <ul style="margin-left: 1.5rem; list-style: none;">
                    <li>🔴 <strong>Critical:</strong> Do not prescribe - contraindicated or dangerous interaction</li>
                    <li>🟠 <strong>High:</strong> Use with caution - requires monitoring and possible dose adjustment</li>
                    <li>🟡 <strong>Moderate:</strong> Monitor closely - potential for significant interaction</li>
                    <li>🟢 <strong>Low:</strong> Minor interaction - can prescribe with standard precautions</li>
                    <li>✅ <strong>None:</strong> Safe to prescribe together</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>
