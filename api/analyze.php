<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

$user = currentUser();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Session expired. Please log in again.']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload.']);
    exit;
}

$topic = trim((string)($input['topic'] ?? ''));
$notes = trim((string)($input['notes'] ?? ''));
$imageBase64 = trim((string)($input['image_base64'] ?? ''));
$mode = in_array($input['mode'] ?? '', ['voice', 'typed', 'sample'], true) ? $input['mode'] : 'voice';
$pressureMode = ($input['pressure_mode'] ?? 'chill') === 'exam' ? 'exam' : 'chill';
$langCode = $input['language'] ?? 'en';
$transcript = trim((string)($input['transcript'] ?? ''));
$durationSec = max(1, (int)($input['duration_sec'] ?? 30));
$hesitations = max(0, (int)($input['hesitations_count'] ?? 0));
$resets = max(0, (int)($input['panic_resets_used'] ?? 0));
$gapId = max(0, (int)($input['gap_id'] ?? 0));

if ($topic === '' || mb_strlen($transcript) < 10) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Topic and explanation are required.']);
    exit;
}

$langNames = ['en' => 'English', 'pl' => 'Polish', 'es' => 'Spanish', 'de' => 'German'];
$targetLang = $langNames[$langCode] ?? 'English';

$systemPrompt = "You are a supportive oral-exam & study coach for students. "
    . "Evaluate the student's explanation fairly and warmly. "
    . "Respond STRICTLY in {$targetLang}. "
    . "Output ONLY raw valid JSON (no markdown code fences, no extra commentary) with exact keys: "
    . "{\"score\": integer 0-100, \"summary\": string (1-2 short encouraging sentences), "
    . "\"nailed\": array of 2-4 concise strings, \"unclear\": array of 1-3 concise strings, "
    . "\"missing\": array of 1-4 concise strings of important exam concepts omitted, "
    . "\"followup_question\": string (1 helpful oral-exam follow-up question)}.";

$userText = "Topic: {$topic}\n"
    . "Mode: {$mode} ({$pressureMode} mode, {$durationSec}s, {$hesitations} stress freezes, {$resets} breathing resets)\n"
    . ($notes !== '' ? "Student Reference Notes:\n{$notes}\n\n" : '')
    . "Student's Spoken/Typed Explanation:\n\"{$transcript}\"";

$hasImage = str_starts_with($imageBase64, 'data:image/');

if ($hasImage) {
    $url = 'https://api.prod.adaptionlabs.ai/api/v1/responses';
    $payload = [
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
    ];
} else {
    $url = ADAPTION_API_URL;
    $payload = [
        'model' => ADAPTION_MODEL,
        'temperature' => 0.3,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userText]
        ]
    ];
}

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . ADAPTION_API_KEY
    ],
    CURLOPT_POSTFIELDS => json_encode($payload)
]);

$responseBody = curl_exec($ch);
$curlErr = curl_error($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($curlErr || $httpCode >= 400 || !$responseBody) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => "AI API error (HTTP {$httpCode}): " . ($curlErr ?: substr((string)$responseBody, 0, 180))]);
    exit;
}

$apiJson = json_decode($responseBody, true);
$aiText = '';

if (isset($apiJson['choices'][0]['message']['content'])) {
    $aiText = $apiJson['choices'][0]['message']['content'];
} elseif (isset($apiJson['output_text'])) {
    $aiText = $apiJson['output_text'];
} elseif (isset($apiJson['output'][0]['content'][0]['text'])) {
    $aiText = $apiJson['output'][0]['content'][0]['text'];
}

// Clean accidental markdown ```json wrappers
$aiText = trim($aiText);
$aiText = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $aiText);
$diagnosis = json_decode($aiText, true);

if (!is_array($diagnosis) || !isset($diagnosis['score'])) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Could not parse AI diagnosis JSON. Please try again.']);
    exit;
}

$score = max(0, min(100, (int)$diagnosis['score']));
$diagnosis['score'] = $score;
$diagnosis['nailed'] = array_values((array)($diagnosis['nailed'] ?? []));
$diagnosis['unclear'] = array_values((array)($diagnosis['unclear'] ?? []));
$diagnosis['missing'] = array_slice(array_values((array)($diagnosis['missing'] ?? [])), 0, 4);
$diagnosis['summary'] = (string)($diagnosis['summary'] ?? '');
$diagnosis['followup_question'] = (string)($diagnosis['followup_question'] ?? '');

$pdo = getDB();
$ins = $pdo->prepare('INSERT INTO sessions (user_id, topic, mode, pressure_mode, language, transcript, score, hesitations_count, panic_resets_used, duration_sec, ai_feedback_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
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

if ($gapId > 0 && $score >= 70) {
    $closeGap = $pdo->prepare("UPDATE knowledge_gaps SET status = 'mastered' WHERE id = ? AND user_id = ?");
    $closeGap->execute([$gapId, $user['id']]);
}

$gapIns = $pdo->prepare("INSERT INTO knowledge_gaps (user_id, session_id, topic, concept_text, status) VALUES (?, ?, ?, ?, 'open')");
foreach ($diagnosis['missing'] as $miss) {
    $miss = trim((string)$miss);
    if ($miss !== '') {
        $gapIns->execute([$user['id'], $sessionId, mb_substr($topic, 0, 190), $miss]);
    }
}

$xpEarned = 20 + (int)round($score / 4) + ($gapId > 0 && $score >= 70 ? 25 : 0);
$xpStmt = $pdo->prepare('UPDATE users SET xp = xp + ? WHERE id = ?');
$xpStmt->execute([$xpEarned, $user['id']]);

echo json_encode([
    'ok' => true,
    'session_id' => $sessionId,
    'xp_earned' => $xpEarned,
    'diagnosis' => $diagnosis
]);