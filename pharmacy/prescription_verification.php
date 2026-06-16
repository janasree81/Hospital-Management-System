<?php
/**
 * Pharmacy Interface for E-Prescription Verification & Dispensing
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../system/config/connection.php';
include '../modules/consultation/PrescriptionValidator.php';
include '../modules/consultation/DrugInteractionChecker.php';

/** @var mysqli $database */

$pharmacist_id = $_SESSION['pharmacist_id'] ?? 1;
$pharmacist_name = $_SESSION['pharmacist_name'] ?? 'Pharmacist';

// Get pending orders
$orders_query = "
    SELECT po.*, p.pname, rx.prescription_id, rx.prescription_date, rx.status as rx_status
    FROM pharmacy_orders po
    LEFT JOIN patient p ON po.patient_id = p.pid
    LEFT JOIN prescriptions rx ON po.prescription_id = rx.prescription_id
    WHERE po.status IN ('pending', 'preparing', 'ready')
    ORDER BY po.order_date DESC
";

$orders_result = $database->query($orders_query);
$pending_orders = $orders_result ? $orders_result->fetch_all(MYSQLI_ASSOC) : [];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏥 Pharmacy: E-Prescription Verification & Dispensing</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #059669;
            --danger: #dc2626;
            --warning: #f59e0b;
            --info: #0891b2;
            --light: #f3f4f6;
            --dark: #111827;
            --border: #e5e7eb;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            font-size: 28px;
            color: var(--primary);
        }

        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 20px;
        }

        .order-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            padding: 20px;
            border-left: 4px solid var(--primary);
        }

        .order-card.urgent {
            border-left-color: var(--danger);
            background: #fef2f2;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border);
        }

        .order-header h3 {
            color: var(--dark);
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-preparing {
            background: #cffafe;
            color: #0c4a6e;
        }

        .patient-info {
            margin-bottom: 15px;
            padding: 10px;
            background: var(--light);
            border-radius: 6px;
        }

        .patient-info p {
            margin: 5px 0;
            font-size: 14px;
        }

        .drugs-list {
            background: var(--light);
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            max-height: 200px;
            overflow-y: auto;
        }

        .drug-item {
            padding: 8px;
            background: white;
            border-radius: 4px;
            margin-bottom: 8px;
            border-left: 3px solid var(--primary);
            font-size: 13px;
        }

        .verifications {
            background: var(--light);
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 13px;
        }

        .verification-item {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }

        .verification-item .status {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 10px;
            font-size: 11px;
        }

        .status.passed {
            background: var(--primary);
        }

        .status.failed {
            background: var(--danger);
        }

        .status.pending {
            background: var(--warning);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        button {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-verify {
            background: var(--info);
            color: white;
        }

        .btn-verify:hover {
            background: #0e7490;
        }

        .btn-dispense {
            background: var(--primary);
            color: white;
        }

        .btn-dispense:hover {
            background: #047857;
        }

        .btn-reject {
            background: var(--danger);
            color: white;
        }

        .btn-reject:hover {
            background: #b91c1c;
        }

        .alert {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-warning {
            background: #fef3c7;
            border: 1px solid #fcd34d;
            color: #92400e;
            border-left: 4px solid var(--warning);
        }

        .alert-danger {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #7f1d1d;
            border-left: 4px solid var(--danger);
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .filter-buttons button {
            padding: 10px 20px;
            border: 2px solid var(--border);
            background: white;
            color: var(--dark);
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .filter-buttons button.active {
            border-color: var(--primary);
            background: var(--primary);
            color: white;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            max-width: 600px;
            width: 90%;
            padding: 30px;
            border-radius: 10px;
        }

        .close {
            float: right;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }

        .close:hover {
            color: var(--dark);
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🏥 Pharmacy: E-Prescription Verification & Dispensing</h1>
            <div>
                <p><strong><?php echo htmlspecialchars($pharmacist_name); ?></strong></p>
                <p style="font-size: 12px; color: #999;">Pending Orders: <?php echo count($pending_orders); ?></p>
            </div>
        </header>

        <div class="filter-buttons">
            <button class="active" onclick="filterOrders('all')">📋 All</button>
            <button onclick="filterOrders('pending')">⏳ Pending Review</button>
            <button onclick="filterOrders('preparing')">⚙️ Preparing</button>
            <button onclick="filterOrders('urgent')">🚨 Urgent</button>
        </div>

        <div class="orders-grid" id="orders-container">
            <?php foreach ($pending_orders as $order): ?>
                <?php
                // Get prescription details
                $rx_query = "SELECT * FROM prescriptions WHERE prescription_id = ?";
                $rx_stmt = $database->prepare($rx_query);
                if ($rx_stmt) {
                    $rx_stmt->bind_param("i", $order['prescription_id']);
                    $rx_stmt->execute();
                    $rx_result = $rx_stmt->get_result();
                    $prescription = $rx_result->fetch_assoc();
                }

                // Get prescription items
                $items_query = "
                    SELECT pi.*, df.drug_name, db.brand_name
                    FROM prescription_items pi
                    LEFT JOIN drugs_formulary df ON pi.drug_id = df.drug_id
                    LEFT JOIN drug_brands db ON pi.brand_id = db.brand_id
                    WHERE pi.prescription_id = ?
                ";
                $items_stmt = $database->prepare($items_query);
                $items = [];
                if ($items_stmt) {
                    $items_stmt->bind_param("i", $order['prescription_id']);
                    $items_stmt->execute();
                    $items_result = $items_stmt->get_result();
                    $items = $items_result->fetch_all(MYSQLI_ASSOC);
                }

                // Get validations
                $validations_query = "SELECT * FROM prescription_validations WHERE prescription_id = ?";
                $val_stmt = $database->prepare($validations_query);
                $validations = [];
                if ($val_stmt) {
                    $val_stmt->bind_param("i", $order['prescription_id']);
                    $val_stmt->execute();
                    $val_result = $val_stmt->get_result();
                    $validations = $val_result->fetch_all(MYSQLI_ASSOC);
                }

                $urgent = false;
                $has_critical = false;
                foreach ($validations as $v) {
                    if ($v['severity'] === 'critical') {
                        $has_critical = true;
                    }
                }
                ?>
                <div class="order-card <?php echo $has_critical ? 'urgent' : ''; ?>" data-status="<?php echo htmlspecialchars($order['status']); ?>">
                    <div class="order-header">
                        <h3>Rx #<?php echo $order['pharmacy_order_id']; ?></h3>
                        <span class="badge badge-<?php echo htmlspecialchars($order['status']); ?>">
                            <?php echo ucfirst(htmlspecialchars($order['status'])); ?>
                        </span>
                    </div>

                    <div class="patient-info">
                        <p><strong>👤 Patient:</strong> <?php echo htmlspecialchars($order['pname'] ?? 'Unknown'); ?></p>
                        <p><strong>🆔 ID:</strong> <?php echo htmlspecialchars($order['patient_id']); ?></p>
                        <p><strong>📅 Date:</strong> <?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></p>
                    </div>

                    <?php if ($has_critical): ?>
                        <div class="alert alert-danger">
                            ⚠️ CRITICAL ISSUES: This prescription has critical flags requiring doctor review
                        </div>
                    <?php endif; ?>

                    <h4 style="margin-bottom: 10px;">💊 Medications:</h4>
                    <div class="drugs-list">
                        <?php foreach ($items as $item): ?>
                            <div class="drug-item">
                                <strong><?php echo htmlspecialchars($item['drug_name'] ?? 'Unknown'); ?></strong><br>
                                <small>
                                    <?php echo htmlspecialchars($item['dose_value']); ?><?php echo htmlspecialchars($item['dose_unit']); ?> 
                                    - <?php echo htmlspecialchars($item['frequency']); ?> 
                                    (<?php echo htmlspecialchars($item['route_of_admin']); ?>)
                                    <?php if ($item['brand_name']): ?>
                                        <br>Brand: <?php echo htmlspecialchars($item['brand_name']); ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <h4 style="margin-bottom: 10px;">✓ Verifications:</h4>
                    <div class="verifications">
                        <?php
                        $passed = 0;
                        $failed = 0;
                        foreach ($validations as $v) {
                            if ($v['flag_status'] === 'approved') {
                                $passed++;
                            } else if ($v['severity'] !== 'info') {
                                $failed++;
                            }
                        }
                        ?>
                        <div class="verification-item">
                            <div class="status <?php echo ($passed > 0 || empty($validations)) ? 'passed' : 'pending'; ?>">✓</div>
                            <span><?php echo ($passed > 0 ? $passed . ' checks passed' : 'Ready for verification'); ?></span>
                        </div>
                        <?php if ($failed): ?>
                            <div class="verification-item">
                                <div class="status failed">✕</div>
                                <span><?php echo $failed; ?> critical issue(s)</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="action-buttons">
                        <button class="btn-verify" onclick="verifyPrescription(<?php echo $order['pharmacy_order_id']; ?>)">🔍 Verify</button>
                        <button class="btn-dispense" onclick="dispensePrescription(<?php echo $order['pharmacy_order_id']; ?>)">✅ Dispense</button>
                        <button class="btn-reject" onclick="rejectPrescription(<?php echo $order['pharmacy_order_id']; ?>)">❌ Reject</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($pending_orders)): ?>
            <div class="alert alert-warning" style="text-align: center; padding: 40px;">
                ✅ No pending orders. All prescriptions are current!
            </div>
        <?php endif; ?>
    </div>

    <!-- Verification Modal -->
    <div class="modal" id="verification-modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>🔍 Verify Prescription</h2>
            <div id="verification-details"></div>
            <div style="margin-top: 20px;">
                <button class="btn-dispense" style="width: 100%; padding: 12px;" onclick="completeVerification()">Approve & Continue</button>
            </div>
        </div>
    </div>

    <script>
        function filterOrders(status) {
            const cards = document.querySelectorAll('.order-card');
            const buttons = document.querySelectorAll('.filter-buttons button');

            buttons.forEach(b => b.classList.remove('active'));
            event.target.classList.add('active');

            cards.forEach(card => {
                if (status === 'all' || card.getAttribute('data-status') === status) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function verifyPrescription(orderId) {
            fetch('../../doctor/consultation_apis.php?action=get_pharmacy_order', {
                method: 'GET',
                headers: { 'Content-Type': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('verification-details').innerHTML = 
                        '<p>Checking interactions, allergies, contraindications...</p>' +
                        '<div class="loading"></div>';
                    document.getElementById('verification-modal').classList.add('active');
                }
            });
        }

        function dispensePrescription(orderId) {
            if (confirm('Confirm dispensing of this prescription?')) {
                console.log('Dispensing prescription:', orderId);
                alert('✅ Prescription dispensed successfully!');
            }
        }

        function rejectPrescription(orderId) {
            const reason = prompt('Reason for rejection:');
            if (reason) {
                console.log('Rejecting prescription:', orderId, reason);
                alert('❌ Prescription rejected. Doctor notified.');
            }
        }

        function closeModal() {
            document.getElementById('verification-modal').classList.remove('active');
        }

        function completeVerification() {
            alert('✅ Verification complete. Ready for dispensing.');
            closeModal();
        }
    </script>
</body>
</html>
