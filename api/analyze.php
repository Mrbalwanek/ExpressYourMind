<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
@set_time_limit(75);

$user = currentUser();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Session expired. Please log in again.']);
    exit;
}

$rawInput = file_get_contents('php://input');
if (strlen((string)$rawInput) > 7_000_000) {
    http_response_code(413);
    echo json_encode(['ok' => false, 'error' => 'Request is too large.']);
    exit;
}

$input = json_decode((string)$rawInput, true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload.']);
    exit;
}

function callAdaptionWithRetry(string $url, array $payload): array {
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 48,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . ADAPTION_API_KEY
            ],
            CURLOPT_POSTFIELDS => json_encode($payload)
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!$err && $code > 0 && $code < 500 && $body) {
            return ['ok' => true, 'code' => $code, 'body' => $body];
        }
    }

    return [
        'ok' => false,
        'code' => $code ?? 0,
        'err' => $err ?? 'Timeout',
        'body' => $body ?? ''
    ];
}

$pdo = getDB();
$isDemo = !empty($user['is_demo']);
$action = $input['action'] ?? 'diagnose';
$langCode = $input['language'] ?? 'en';
$langNames = ['en' => 'English', 'pl' => 'Polish', 'es' => 'Spanish', 'de' => 'German'];
$targetLang = $langNames[$langCode] ?? 'English';

// ACTION 1: Save post-session stress level
if ($action === 'stress_after') {
    $sessionId = (int)($input['session_id'] ?? 0);
    $stressBefore = max(1, min(5, (int)($input['stress_before'] ?? 3)));
    $stressAfter = max(1, min(5, (int)($input['stress_after'] ?? 2)));

    if ($isDemo) {
        if (!empty($_SESSION['demo_sessions'])) {
            foreach ($_SESSION['demo_sessions'] as &$ds) {
                if ((int)$ds['id'] === $sessionId) {
                    $fb = json_decode((string)$ds['ai_feedback_json'], true) ?: [];
                    $fb['stress_before'] = $stressBefore;
                    $fb['stress_after'] = $stressAfter;
                    $ds['ai_feedback_json'] = json_encode($fb, JSON_UNESCAPED_UNICODE);
                }
            }
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT ai_feedback_json FROM sessions
         WHERE id = ? AND user_id = ?
         LIMIT 1'
    );
    $stmt->execute([$sessionId, $user['id']]);
    $row = $stmt->fetch();

    if ($row) {
        $json = json_decode($row['ai_feedback_json'], true) ?: [];
        $json['stress_before'] = $stressBefore;
        $json['stress_after'] = $stressAfter;

        $pdo->prepare(
            'UPDATE sessions SET ai_feedback_json = ?
             WHERE id = ? AND user_id = ?'
        )->execute([
            json_encode($json, JSON_UNESCAPED_UNICODE),
            $sessionId,
            $user['id']
        ]);
    }

    echo json_encode(['ok' => true]);
    exit;
}

// ACTION 2: Plain-English Jargon Check
if ($action === 'jargon') {
    $topic = trim((string)($input['topic'] ?? ''));
    $jargonPrompt = trim((string)($input['jargon_prompt'] ?? ''));
    $jargonAnswer = trim((string)($input['jargon_answer'] ?? ''));
    $sessionId = (int)($input['session_id'] ?? 0);

    if (
        $sessionId <= 0 ||
        mb_strlen($topic) > 200 ||
        mb_strlen($jargonPrompt) > 1000 ||
        mb_strlen($jargonAnswer) < 4 ||
        mb_strlen($jargonAnswer) > 5000
    ) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Please provide a valid session and a short explanation.'
        ]);
        exit;
    }

    if ($isDemo) {
        $demoSessionIndex = null;

        foreach (($_SESSION['demo_sessions'] ?? []) as $idx => $ds) {
            if ((int)$ds['id'] === $sessionId) {
                $demoSessionIndex = $idx;
                break;
            }
        }

        if (
            $demoSessionIndex === null ||
            !empty($_SESSION['demo_sessions'][$demoSessionIndex]['jargon_used'])
        ) {
            http_response_code(409);
            echo json_encode([
                'ok' => false,
                'error' => 'Jargon check already used or session not found.'
            ]);
            exit;
        }
    } else {
        $check = $pdo->prepare(
            'SELECT id FROM sessions
             WHERE id = ? AND user_id = ? AND jargon_used = 0
             LIMIT 1'
        );
        $check->execute([$sessionId, $user['id']]);

        if (!$check->fetch()) {
            http_response_code(409);
            echo json_encode([
                'ok' => false,
                'error' => 'Jargon check already used or session not found.'
            ]);
            exit;
        }
    }

    enforceAiRateLimit();

    $prompt = "Topic: {$topic}\nPrompt asked to student: {$jargonPrompt}\nStudent's plain-language explanation: \"{$jargonAnswer}\"\n"
        . "Respond STRICTLY in {$targetLang}. Output ONLY raw JSON:\n"
        . '{"clear": boolean, "feedback": "1-2 short encouraging sentences"}';

    $res = callAdaptionWithRetry(ADAPTION_API_URL, [
        'model' => 'gemma-4-26b-a4b-it',
        'temperature' => 0.3,
        'max_tokens' => 1200,
        'messages' => [
            ['role' => 'system', 'content' => 'Return strictly raw JSON only.'],
            ['role' => 'user', 'content' => $prompt]
        ]
    ]);

    $apiData = json_decode((string)($res['body'] ?? ''), true);
    $txt = trim((string)($apiData['choices'][0]['message']['content'] ?? ''));
    $txt = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $txt);
    $j = json_decode($txt, true);

    if (!is_array($j) || !isset($j['feedback'])) {
        echo json_encode(['ok' => false, 'error' => 'Could not evaluate explanation.']);
        exit;
    }

    $xpBonus = !empty($j['clear']) ? 10 : 5;

    if ($isDemo) {
        if (!empty($_SESSION['demo_sessions'][$demoSessionIndex]['jargon_used'])) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'Jargon check already used.']);
            exit;
        }

        $_SESSION['demo_sessions'][$demoSessionIndex]['jargon_used'] = true;
        $_SESSION['demo_xp_bonus'] =
            (int)($_SESSION['demo_xp_bonus'] ?? 0) + $xpBonus;
    } else {
        $pdo->beginTransaction();

        try {
            $claim = $pdo->prepare(
                'UPDATE sessions SET jargon_used = 1
                 WHERE id = ? AND user_id = ? AND jargon_used = 0'
            );
            $claim->execute([$sessionId, $user['id']]);

            if ($claim->rowCount() !== 1) {
                $pdo->rollBack();
                http_response_code(409);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Jargon check already used or session not found.'
                ]);
                exit;
            }

            $pdo->prepare('UPDATE users SET xp = xp + ? WHERE id = ?')
                ->execute([$xpBonus, $user['id']]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'Could not save reward.']);
            exit;
        }
    }

    echo json_encode([
        'ok' => true,
        'clear' => !empty($j['clear']),
        'xp_bonus' => $xpBonus,
        'feedback' => (string)$j['feedback']
    ]);
    exit;
}

// ACTION 3: Round 2 — 45s Live Defense
if ($action === 'defense') {
    $sessionId = (int)($input['session_id'] ?? 0);
    $topic = trim((string)($input['topic'] ?? ''));
    $question = trim((string)($input['followup_question'] ?? ''));
    $answer = trim((string)($input['defense_transcript'] ?? ''));

    if (
        $sessionId <= 0 ||
        mb_strlen($topic) > 200 ||
        mb_strlen($question) > 2000 ||
        mb_strlen($answer) < 5 ||
        mb_strlen($answer) > 8000
    ) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Please provide a valid session and short spoken or typed answer.'
        ]);
        exit;
    }

    if ($isDemo) {
        $defenseSessionIndex = null;

        foreach (($_SESSION['demo_sessions'] ?? []) as $idx => $ds) {
            if ((int)$ds['id'] === $sessionId) {
                $defenseSessionIndex = $idx;
                break;
            }
        }

        if (
            $defenseSessionIndex === null ||
            !empty($_SESSION['demo_sessions'][$defenseSessionIndex]['defense_used'])
        ) {
            http_response_code(409);
            echo json_encode([
                'ok' => false,
                'error' => 'Defense already used or session not found.'
            ]);
            exit;
        }
    } else {
        $check = $pdo->prepare(
            'SELECT id FROM sessions
             WHERE id = ? AND user_id = ? AND defense_used = 0
             LIMIT 1'
        );
        $check->execute([$sessionId, $user['id']]);

        if (!$check->fetch()) {
            http_response_code(409);
            echo json_encode([
                'ok' => false,
                'error' => 'Defense already used or session not found.'
            ]);
            exit;
        }
    }

    enforceAiRateLimit();

    $prompt = "Topic: {$topic}\nFollow-up question: {$question}\nStudent's 45-second defense: \"{$answer}\"\n"
        . "Respond STRICTLY in {$targetLang}. Output ONLY raw JSON:\n"
        . '{"bonus_points": integer 0-20, "feedback": "1-2 encouraging sentences", "resolved": boolean}';

    $res = callAdaptionWithRetry(ADAPTION_API_URL, [
        'model' => 'gemma-4-26b-a4b-it',
        'temperature' => 0.3,
        'max_tokens' => 1500,
        'messages' => [
            ['role' => 'system', 'content' => 'Return strictly raw JSON only.'],
            ['role' => 'user', 'content' => $prompt]
        ]
    ]);

    $apiData = json_decode((string)($res['body'] ?? ''), true);
    $txt = trim((string)($apiData['choices'][0]['message']['content'] ?? ''));
    $txt = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $txt);
    $def = json_decode($txt, true);

    if (!is_array($def) || !isset($def['bonus_points'])) {
        echo json_encode(['ok' => false, 'error' => 'Could not evaluate defense.']);
        exit;
    }

    $bonus = max(0, min(20, (int)$def['bonus_points']));
    $resolved = !empty($def['resolved']);
    $xpBonus = 15 + $bonus;
    $newScore = 0;

    if ($isDemo) {
        if (!empty($_SESSION['demo_sessions'][$defenseSessionIndex]['defense_used'])) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'Defense already used.']);
            exit;
        }

        $_SESSION['demo_sessions'][$defenseSessionIndex]['defense_used'] = true;
        $_SESSION['demo_sessions'][$defenseSessionIndex]['score'] = min(
            100,
            (int)$_SESSION['demo_sessions'][$defenseSessionIndex]['score'] + $bonus
        );
        $newScore = (int)$_SESSION['demo_sessions'][$defenseSessionIndex]['score'];
        $_SESSION['demo_xp_bonus'] =
            (int)($_SESSION['demo_xp_bonus'] ?? 0) + $xpBonus;
    } else {
        $pdo->beginTransaction();

        try {
            $claim = $pdo->prepare(
                'UPDATE sessions
                 SET defense_used = 1, score = LEAST(100, score + ?)
                 WHERE id = ? AND user_id = ? AND defense_used = 0'
            );
            $claim->execute([$bonus, $sessionId, $user['id']]);

            if ($claim->rowCount() !== 1) {
                $pdo->rollBack();
                http_response_code(409);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Defense already used or session not found.'
                ]);
                exit;
            }

            $newScoreStmt = $pdo->prepare(
                'SELECT score FROM sessions WHERE id = ? AND user_id = ?'
            );
            $newScoreStmt->execute([$sessionId, $user['id']]);
            $newScore = (int)$newScoreStmt->fetchColumn();

            if ($resolved) {
                $pdo->prepare(
                    "UPDATE knowledge_gaps
                     SET status = 'mastered'
                     WHERE session_id = ? AND user_id = ? AND status = 'open'"
                )->execute([$sessionId, $user['id']]);
            }

            $pdo->prepare('UPDATE users SET xp = xp + ? WHERE id = ?')
                ->execute([$xpBonus, $user['id']]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'Could not save defense reward.']);
            exit;
        }
    }

    echo json_encode([
        'ok' => true,
        'bonus_points' => $bonus,
        'new_score' => $newScore,
        'xp_bonus' => $xpBonus,
        'resolved' => $resolved,
        'feedback' => (string)($def['feedback'] ?? '')
    ]);
    exit;
}

// ACTION 4: Full Main Diagnosis
$topic = trim((string)($input['topic'] ?? ''));
$notes = trim((string)($input['notes'] ?? ''));
$imageBase64 = trim((string)($input['image_base64'] ?? ''));
$mode = in_array($input['mode'] ?? '', ['voice', 'typed', 'sample'], true)
    ? $input['mode']
    : 'voice';
$pressureMode = ($input['pressure_mode'] ?? 'chill') === 'exam'
    ? 'exam'
    : 'chill';
$transcript = trim((string)($input['transcript'] ?? ''));
$durationSec = max(1, (int)($input['duration_sec'] ?? 30));
$hesitations = max(0, (int)($input['hesitations_count'] ?? 0));
$resets = max(0, (int)($input['panic_resets_used'] ?? 0));
$stressBefore = max(1, min(5, (int)($input['stress_before'] ?? 3)));
$depth = ($input['depth'] ?? 'overview') === 'detailed'
    ? 'detailed'
    : 'overview';
$gapId = (int)($input['gap_id'] ?? 0);

if (
    $topic === '' ||
    mb_strlen($topic) > 200 ||
    mb_strlen($notes) > 15000 ||
    mb_strlen($transcript) < 10 ||
    mb_strlen($transcript) > 15000 ||
    !validateUploadedImageBase64($imageBase64)
) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Topic and explanation are required.']);
    exit;
}

$prevAttempt = null;

if ($isDemo && !empty($_SESSION['demo_sessions'])) {
    foreach (array_reverse($_SESSION['demo_sessions']) as $ds) {
        if (mb_strtolower($ds['topic']) === mb_strtolower($topic)) {
            $prevAttempt = $ds;
            break;
        }
    }
}

if (!$prevAttempt) {
    $prevStmt = $pdo->prepare(
        'SELECT score, hesitations_count, created_at
         FROM sessions
         WHERE user_id = ? AND LOWER(topic) = LOWER(?)
         ORDER BY created_at DESC
         LIMIT 1'
    );
    $prevStmt->execute([$user['id'], $topic]);
    $prevAttempt = $prevStmt->fetch() ?: null;
}

$depthInstruction = $depth === 'detailed'
    ? 'Evaluation depth: DETAILED EXAM. Expect specific terms, dates, steps, and precise mechanisms.'
    : 'Evaluation depth: OVERVIEW. Focus fairly on core big-picture understanding rather than tiny nitpicks.';

$systemPrompt = "You are a supportive oral-exam & study coach for students. "
    . "Evaluate the student's explanation fairly and warmly. {$depthInstruction} "
    . "Respond STRICTLY in {$targetLang}. "
    . "Output ONLY raw valid JSON (no markdown fences) with exact keys:\n"
    . "{"
    . "\"score\": integer 0-100,"
    . "\"summary\": string (1-2 short encouraging sentences),"
    . "\"nailed\": array of 2-4 concise strings,"
    . "\"unclear\": array of 1-3 concise strings,"
    . "\"missing\": array of 1-4 concise strings of important exam concepts omitted,"
    . "\"followup_question\": string (1 sharp oral-exam follow-up question targeting the biggest gap),"
    . "\"model_answer\": string (a rich, natural spoken-style 6-8 sentence model answer taking ~60 seconds to read aloud; it MUST explicitly include and explain EVERY item you listed in 'missing' and 'unclear' so the student sees a complete 100% example),"
    . "\"jargon_check\": string (if they used a complex term or sounded memorized, ask them to explain one term simply; otherwise \"\")"
    . "}";

$userText = "Topic: {$topic}\n"
    . "Mode: {$mode} ({$pressureMode} mode, {$depth} depth, {$durationSec}s, {$hesitations} freezes, {$resets} resets)\n"
    . ($notes !== '' ? "Reference Notes:\n{$notes}\n\n" : '')
    . "Student's Explanation:\n\"{$transcript}\"";

$hasImage = $imageBase64 !== '';

$gapIsOpen = false;

if ($gapId !== 0) {
    if ($isDemo && $gapId < 0) {
        foreach (($_SESSION['demo_gaps'] ?? []) as $demoGap) {
            if (
                (int)($demoGap['id'] ?? 0) === $gapId &&
                empty($_SESSION['demo_closed_gaps'][$gapId])
            ) {
                $gapIsOpen = true;
                break;
            }
        }
    } else {
        if ($isDemo && !empty($_SESSION['demo_closed_gaps'][$gapId])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Gap already mastered.']);
            exit;
        }

        $gapCheck = $pdo->prepare(
            "SELECT id FROM knowledge_gaps
             WHERE id = ? AND user_id = ? AND status = 'open'
             LIMIT 1"
        );
        $gapCheck->execute([$gapId, $user['id']]);
        $gapIsOpen = (bool)$gapCheck->fetch();
    }

    if (!$gapIsOpen) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Gap not found, already mastered, or not owned by this user.'
        ]);
        exit;
    }
}

enforceAiRateLimit();

if ($hasImage) {
    $res = callAdaptionWithRetry(
        'https://api.prod.adaptionlabs.ai/api/v1/responses',
        [
            'model' => 'qwen3.5-397b',
            'instructions' => $systemPrompt,
            'input' => [[
                'type' => 'message',
                'role' => 'user',
                'content' => [
                    ['type' => 'input_text', 'text' => $userText . "\n\nCompare against the attached class notes photo."],
                    ['type' => 'input_image', 'image_url' => $imageBase64]
                ]
            ]]
        ]
    );
} else {
    $res = callAdaptionWithRetry(ADAPTION_API_URL, [
        'model' => 'gemma-4-26b-a4b-it',
        'temperature' => 0.3,
        'max_tokens' => 2800,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userText]
        ]
    ]);
}

if (!$res['ok']) {
    http_response_code(502);
    echo json_encode([
        'ok' => false,
        'error' => "AI API error (HTTP {$res['code']}): "
            . ($res['err'] ?: substr((string)$res['body'], 0, 150))
    ]);
    exit;
}

$apiJson = json_decode($res['body'], true);
$aiText = '';

if (isset($apiJson['choices'][0]['message']['content'])) {
    $aiText = $apiJson['choices'][0]['message']['content'];
} elseif (isset($apiJson['output_text'])) {
    $aiText = $apiJson['output_text'];
} elseif (isset($apiJson['output'][0]['content'][0]['text'])) {
    $aiText = $apiJson['output'][0]['content'][0]['text'];
}

$aiText = trim($aiText);
$aiText = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $aiText);
$diagnosis = json_decode($aiText, true);

if (!is_array($diagnosis) || !isset($diagnosis['score'])) {
    http_response_code(502);
    echo json_encode([
        'ok' => false,
        'error' => 'Could not parse AI diagnosis JSON. Please try again.'
    ]);
    exit;
}

$score = max(0, min(100, (int)$diagnosis['score']));
$diagnosis['score'] = $score;
$diagnosis['nailed'] = array_values((array)($diagnosis['nailed'] ?? []));
$diagnosis['unclear'] = array_values((array)($diagnosis['unclear'] ?? []));
$diagnosis['missing'] = array_slice(
    array_values((array)($diagnosis['missing'] ?? [])),
    0,
    4
);
$diagnosis['summary'] = (string)($diagnosis['summary'] ?? '');
$diagnosis['followup_question'] = (string)($diagnosis['followup_question'] ?? '');
$diagnosis['model_answer'] = (string)($diagnosis['model_answer'] ?? '');
$diagnosis['jargon_check'] = (string)($diagnosis['jargon_check'] ?? '');
$diagnosis['stress_before'] = $stressBefore;

$xpEarned = 20 + (int)round($score / 4);

if ($isDemo) {
    $sessionId = time();
    $_SESSION['demo_sessions'][] = [
        'id' => $sessionId,
        'topic' => mb_substr($topic, 0, 190),
        'mode' => $mode,
        'pressure_mode' => $pressureMode,
        'language' => $langCode,
        'score' => $score,
        'hesitations_count' => $hesitations,
        'panic_resets_used' => $resets,
        'duration_sec' => $durationSec,
        'transcript' => $transcript,
        'ai_feedback_json' => json_encode($diagnosis, JSON_UNESCAPED_UNICODE),
        'defense_used' => false,
        'jargon_used' => false,
        'created_at' => date('Y-m-d H:i:s')
    ];

    if ($gapIsOpen && $score >= 70) {
        $_SESSION['demo_closed_gaps'][$gapId] = true;
        $xpEarned += 25;
    }

    foreach ($diagnosis['missing'] as $idx => $miss) {
        $miss = trim((string)$miss);

        if ($miss !== '') {
            $_SESSION['demo_gaps'][] = [
                'id' => -($sessionId + $idx + 1),
                'topic' => mb_substr($topic, 0, 190),
                'concept_text' => $miss,
                'created_at' => date('Y-m-d H:i:s')
            ];
        }
    }

    $_SESSION['demo_xp_bonus'] =
        (int)($_SESSION['demo_xp_bonus'] ?? 0) + $xpEarned;
} else {
    $pdo->beginTransaction();

    try {
        // Check last session date BEFORE inserting to accurately update daily streak.
        $dateCheck = $pdo->prepare(
            'SELECT DATE(created_at) AS last_day,
                    DATE_SUB(CURDATE(), INTERVAL 1 DAY) AS yest_day
             FROM sessions
             WHERE user_id = ?
             ORDER BY created_at DESC
             LIMIT 1'
        );
        $dateCheck->execute([$user['id']]);
        $dRow = $dateCheck->fetch();

        $streakSql = '';
        if (!$dRow || $dRow['last_day'] < $dRow['yest_day']) {
            $streakSql = ', streak = 1';
        } elseif ($dRow['last_day'] === $dRow['yest_day']) {
            $streakSql = ', streak = streak + 1';
        }

        $ins = $pdo->prepare(
            'INSERT INTO sessions
             (user_id, topic, mode, pressure_mode, language, transcript, score,
              hesitations_count, panic_resets_used, duration_sec, ai_feedback_json)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $user['id'],
            mb_substr($topic, 0, 190),
            $mode,
            $pressureMode,
            $langCode,
            $transcript,
            $score,
            $hesitations,
            $resets,
            $durationSec,
            json_encode($diagnosis, JSON_UNESCAPED_UNICODE)
        ]);
        $sessionId = (int)$pdo->lastInsertId();

        if ($gapIsOpen && $score >= 70) {
            $claimGap = $pdo->prepare(
                "UPDATE knowledge_gaps
                 SET status = 'mastered'
                 WHERE id = ? AND user_id = ? AND status = 'open'"
            );
            $claimGap->execute([$gapId, $user['id']]);

            if ($claimGap->rowCount() === 1) {
                $xpEarned += 25;
            }
        }

        $gapIns = $pdo->prepare(
            "INSERT INTO knowledge_gaps
             (user_id, session_id, topic, concept_text, status)
             VALUES (?, ?, ?, ?, 'open')"
        );

        foreach ($diagnosis['missing'] as $miss) {
            $miss = trim((string)$miss);

            if ($miss !== '') {
                $gapIns->execute([
                    $user['id'],
                    $sessionId,
                    mb_substr($topic, 0, 190),
                    $miss
                ]);
            }
        }

        $pdo->prepare("UPDATE users SET xp = xp + ?{$streakSql} WHERE id = ?")
            ->execute([$xpEarned, $user['id']]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Could not save session.']);
        exit;
    }
}

echo json_encode([
    'ok' => true,
    'session_id' => $sessionId,
    'xp_earned' => $xpEarned,
    'diagnosis' => $diagnosis,
    'previous_attempt' => $prevAttempt
]);