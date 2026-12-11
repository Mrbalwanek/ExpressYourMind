<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

$user = currentUser();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$gapId = (int)($input['gap_id'] ?? 0);

if ($gapId === 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid gap ID']);
    exit;
}

if (!empty($user['is_demo'])) {
    $already = !empty($_SESSION['demo_closed_gaps'][$gapId]);
    $_SESSION['demo_closed_gaps'][$gapId] = true;
    if (!$already) {
        $_SESSION['demo_xp_bonus'] = (int)($_SESSION['demo_xp_bonus'] ?? 0) + 15;
    }
    echo json_encode(['ok' => true, 'xp_added' => $already ? 0 : 15]);
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare("UPDATE knowledge_gaps SET status = 'mastered' WHERE id = ? AND user_id = ? AND status = 'open'");
$stmt->execute([$gapId, $user['id']]);

if ($stmt->rowCount() > 0) {
    $pdo->prepare('UPDATE users SET xp = xp + 15 WHERE id = ?')->execute([$user['id']]);
}

echo json_encode(['ok' => true, 'xp_added' => $stmt->rowCount() > 0 ? 15 : 0]);