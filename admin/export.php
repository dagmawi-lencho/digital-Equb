<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$type = $_GET['type'] ?? 'transactions';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="digitalequb-' . $type . '-' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');

if ($type === 'equb') {
    $id = resolve_equb_id($_GET['id'] ?? '');
    fputcsv($out, ['Transaction ID', 'Member ID', 'Type', 'Amount', 'Status', 'Date']);
    $stmt = db()->prepare('SELECT t.*, m.member_code FROM transactions t LEFT JOIN members m ON m.id = t.member_id WHERE t.equb_id = ? ORDER BY t.id');
    $stmt->execute([$id]);
    foreach ($stmt as $row) {
        fputcsv($out, [$row['txn_code'], $row['member_code'] ?: member_public_id((int) $row['member_id']), $row['type'], $row['amount'] / 100, $row['status'], $row['created_at']]);
    }
} else {
    fputcsv($out, ['Transaction ID', 'Member ID', 'Equb ID', 'Type', 'Amount', 'Method', 'Reference', 'Status', 'Date']);
    foreach (db()->query('SELECT t.*, m.member_code, e.equb_code FROM transactions t LEFT JOIN members m ON m.id = t.member_id LEFT JOIN equbs e ON e.id = t.equb_id ORDER BY t.id') as $row) {
        fputcsv($out, [$row['txn_code'], $row['member_code'] ?: '', $row['equb_code'] ?: '', $row['type'], $row['amount'] / 100, $row['payment_method'], $row['reference_no'], $row['status'], $row['created_at']]);
    }
}
audit_log('export', 'report', null, $type);
fclose($out);
exit;
