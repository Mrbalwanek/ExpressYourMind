<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

$user = currentUser();

if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$pdo = getDB();
$input = json_decode(file_get_contents('php://input'), true);
$gapId = (int)($input['gap_id'] ?? 0);

if ($gapId === 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid gap ID']);
    exit;
}

if (!empty($user['is_demo'])) {
    $already = !empty($_SESSION['demo_closed_gaps'][$gapId]);
    $validGap = false;

    if (!$already && $gapId < 0) {
        foreach (($_SESSION['demo_gaps'] ?? []) as $demoGap) {
            if ((int)($demoGap['id'] ?? 0) === $gapId) {
                $validGap = true;
                break;
            }
        }
    } elseif (!$already) {
        $check = $pdo->prepare(
            "SELECT id FROM knowledge_gaps
             WHERE id = ? AND user_id = ? AND status = 'open'
             LIMIT 1"
        );
        $check->execute([$gapId, $user['id']]);
        $validGap = (bool)$check->fetch();
    }

    if (!$already && !$validGap) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Gap not found or already mastered.']);
        exit;
    }

    $_SESSION['demo_closed_gaps'][$gapId] = true;

    if (!$already) {
        $_SESSION['demo_xp_bonus'] =
            (int)($_SESSION['demo_xp_bonus'] ?? 0) + 15;
    }

    echo json_encode([
        'ok' => true,
        'xp_added' => $already ? 0 : 15
    ]);
    exit;
}

$stmt = $pdo->prepare(
    "UPDATE knowledge_gaps
     SET status = 'mastered'
     WHERE id = ? AND user_id = ? AND status = 'open'"
);
$stmt->execute([$gapId, $user['id']]);

$xpAdded = $stmt->rowCount() > 0 ? 15 : 0;

if ($xpAdded > 0) {
    $pdo->prepare('UPDATE users SET xp = xp + 15 WHERE id = ?')
        ->execute([$user['id']]);
}

echo json_encode([
    'ok' => true,
    'xp_added' => $xpAdded
]);