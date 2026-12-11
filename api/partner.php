<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

if (!currentUser()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$topic = trim((string)($input['topic'] ?? ''));
$transcript = trim((string)($input['transcript'] ?? ''));
$lockedLabels = $input['locked_labels'] ?? [];
$langCode = $input['language'] ?? 'en';
$depth = ($input['depth'] ?? 'overview') === 'detailed' ? 'detailed' : 'overview';

$langNames = ['en' => 'English', 'pl' => 'Polish', 'es' => 'Spanish', 'de' => 'German'];
$targetLang = $langNames[$langCode] ?? 'English';
$lockedStr = !empty($lockedLabels) ? implode(', ', array_map('strval', $lockedLabels)) : 'none';
$depthRule = $depth === 'detailed'
    ? 'Ask sharp, specific exam questions about concrete terms, mechanisms, or chronology.'
    : 'Ask clear big-picture questions about the main ideas and why they matter.';

$sys = "You are a supportive oral-exam partner helping a student practice '{$topic}'. {$depthRule} "
    . "Respond strictly in {$targetLang} with 1 COMPLETE, clear, direct question ending with a question mark '?'. "
    . "NEVER leave a sentence unfinished or trailing off! Do not start a sentence for them to complete. "
    . "Focus on one uncovered area ({$lockedStr}) without giving away the answer.";

$usr = $transcript !== ''
    ? "Student has explained so far:\n\"{$transcript}\"\n\nAsk 1 complete next question ending with '?':"
    : "The student is just starting '{$topic}'. Ask 1 clear, welcoming opening exam question ending with '?':";

$ch = curl_init(ADAPTION_API_URL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . ADAPTION_API_KEY],
    CURLOPT_POSTFIELDS => json_encode([
        'model' => 'gemma-4-26b-a4b-it',
        'temperature' => 0.45,
        'max_tokens' => 1800,
        'messages' => [
            ['role' => 'system', 'content' => $sys],
            ['role' => 'user', 'content' => $usr]
        ]
    ])
]);

$res = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$data = json_decode((string)$res, true);
$reply = trim((string)($data['choices'][0]['message']['content'] ?? ''));

if ($httpCode >= 400 || $reply === '') {
    echo json_encode(['ok' => false, 'error' => 'Partner unavailable']);
    exit;
}

echo json_encode(['ok' => true, 'reply' => $reply]);