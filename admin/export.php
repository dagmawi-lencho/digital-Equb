<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$type = $_GET['type'] ?? 'transactions';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="digitalequb-' . $type . '-' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');

if ($type === 'equb') {
    $id = (int) ($_GET['id'] ?? 0);
    fputcsv($out, ['Transaction ID', 'Member ID', 'Type', 'Amount', 'Status', 'Date']);
    $stmt = db()->prepare('SELECT * FROM transactions WHERE equb_id = ? ORDER BY id');
    $stmt->execute([$id]);
    foreach ($stmt as $row) {
        fputcsv($out, [$row['txn_code'], $row['member_id'], $row['type'], $row['amount'] / 100, $row['status'], $row['created_at']]);
    }
} else {
    fputcsv($out, ['Transaction ID', 'Member ID', 'Equb ID', 'Type', 'Amount', 'Method', 'Reference', 'Status', 'Date']);
    foreach (db()->query('SELECT * FROM transactions ORDER BY id') as $row) {
        fputcsv($out, [$row['txn_code'], $row['member_id'], $row['equb_id'], $row['type'], $row['amount'] / 100, $row['payment_method'], $row['reference_no'], $row['status'], $row['created_at']]);
    }
}
audit_log('export', 'report', null, $type);
fclose($out);
exit;
