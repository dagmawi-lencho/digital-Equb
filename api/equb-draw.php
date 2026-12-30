<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Use POST to spin the draw.'], 405);
}

$input = $_POST ?: json_input();
if (!csrf_check(isset($input['csrf']) ? (string) $input['csrf'] : null)) {
    json_response(['ok' => false, 'message' => 'Session expired. Refresh and try again.'], 403);
}

$id = (int) ($input['equb_id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM equbs WHERE id = ?');
$stmt->execute([$id]);
$equb = $stmt->fetch();
if (!$equb) {
    json_response(['ok' => false, 'message' => 'Equb not found.'], 404);
}

$isAdmin = !empty($_SESSION['admin_id']) && empty($_SESSION['member_id']);
$member = current_member();
if (!$isAdmin) {
    if (!$member) {
        json_response(['ok' => false, 'message' => 'Authentication required.'], 401);
    }
    $joined = (int) query_value('SELECT COUNT(*) FROM equb_members WHERE equb_id = ? AND member_id = ?', [$id, (int) $member['id']]);
    if (!$joined) {
        json_response(['ok' => false, 'message' => 'You can only open the draw for an Equb you joined.'], 403);
    }
}

try {
    $winner = equb_draw_winner($equb);
    json_response([
        'ok' => true,
        'winner' => [
            'id' => (int) $winner['id'],
            'full_name' => (string) $winner['full_name'],
        ],
        'drawn_at' => date('c'),
        'already_drawn' => !empty($winner['already_drawn']),
        'next_payout_date' => equb_next_payout_date($equb, count(equb_draws_for($id))),
    ]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'message' => $e->getMessage()], 422);
}
