<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: text/plain');

$pkgId = $_GET['package'] ?? 'paket-test';

echo "=== DIAGNOSTIC for package: $pkgId ===\n\n";

echo "--- Payments with PAID status ---\n";
$stmt = $conn->prepare("SELECT id, user_id, package_id, reference, status, method_name, amount, created_at FROM payments WHERE package_id = ? AND status = 'PAID'");
$stmt->bind_param("s", $pkgId);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo "No PAID payments found for this package.\n";
} else {
    while ($row = $res->fetch_assoc()) {
        echo "Payment ID: {$row['id']}, user_id: {$row['user_id']}, ref: {$row['reference']}, method: {$row['method_name']}, amount: {$row['amount']}, created: {$row['created_at']}\n";
    }
}

echo "\n--- Active test_sessions ---\n";
$stmt2 = $conn->prepare("SELECT id, user_id, package_id, test_session, status, current_section, created_at FROM test_sessions WHERE package_id = ? AND status = 'active'");
$stmt2->bind_param("s", $pkgId);
$stmt2->execute();
$res2 = $stmt2->get_result();
if ($res2->num_rows === 0) {
    echo "No active test_sessions found for this package.\n";
} else {
    while ($row = $res2->fetch_assoc()) {
        echo "Session ID: {$row['id']}, user_id: {$row['user_id']}, test_session: {$row['test_session']}, section: {$row['current_section']}, created: {$row['created_at']}\n";
    }
}

echo "\n--- All payments for this package (any status) ---\n";
$stmt3 = $conn->prepare("SELECT id, user_id, package_id, reference, status, amount, created_at FROM payments WHERE package_id = ? ORDER BY created_at DESC");
$stmt3->bind_param("s", $pkgId);
$stmt3->execute();
$res3 = $stmt3->get_result();
if ($res3->num_rows === 0) {
    echo "No payments found at all.\n";
} else {
    while ($row = $res3->fetch_assoc()) {
        echo "Payment ID: {$row['id']}, user_id: {$row['user_id']}, ref: {$row['reference']}, status: {$row['status']}, amount: {$row['amount']}, created: {$row['created_at']}\n";
    }
}

echo "\n=== END ===\n";
