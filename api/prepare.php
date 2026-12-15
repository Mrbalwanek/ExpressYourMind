<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
@set_time_limit(60);

$user = currentUser();

if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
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

$topic = trim((string)($input['topic'] ?? ''));
$notes = trim((string)($input['notes'] ?? ''));
$imageBase64 = trim((string)($input['image_base64'] ?? ''));
$langCode = $input['language'] ?? 'en';
$depth = ($input['depth'] ?? 'overview') === 'detailed' ? 'detailed' : 'overview';

$hasImage = $imageBase64 !== '';

if (
    mb_strlen($topic) > 200 ||
    mb_strlen($notes) > 15000 ||
    !validateUploadedImageBase64($imageBase64)
) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Topic, notes, or image is invalid or too large.']);
    exit;
}

if ($topic === '' && $notes === '' && !$hasImage) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Topic, notes, or photo is required']);
    exit;
}

$presets = [
    'photosynthesis' => [
        ['id' => 1, 'label' => 'Chloroplasts', 'keywords' => ['chloroplast', 'chlorophyll', 'leaf', 'leaves']],
        ['id' => 2, 'label' => 'Sunlight Energy', 'keywords' => ['sun', 'light', 'solar', 'photon']],
        ['id' => 3, 'label' => 'Water & CO2', 'keywords' => ['water', 'h2o', 'carbon', 'co2', 'dioxide']],
        ['id' => 4, 'label' => 'Glucose Sugar', 'keywords' => ['glucose', 'sugar', 'energy', 'carbohydrate']],
        ['id' => 5, 'label' => 'Oxygen Release', 'keywords' => ['oxygen', 'o2', 'air', 'breathe']]
    ],
    'human blood system' => [
        ['id' => 1, 'label' => 'Bone Marrow', 'keywords' => ['marrow', 'bone', 'stem']],
        ['id' => 2, 'label' => 'Red Blood Cells', 'keywords' => ['red', 'erythrocyte', 'hemoglobin', 'oxygen']],
        ['id' => 3, 'label' => 'White Blood Cells', 'keywords' => ['white', 'immune', 'infection', 'bacteria', 'virus']],
        ['id' => 4, 'label' => 'Platelets & Clotting', 'keywords' => ['platelet', 'clot', 'bleed', 'wound', 'heal']],
        ['id' => 5, 'label' => 'Plasma Transport', 'keywords' => ['plasma', 'liquid', 'nutrient', 'hormone']]
    ],
    'causes of world war i' => [
        ['id' => 1, 'label' => 'Militarism', 'keywords' => ['militar', 'army', 'arms', 'navy', 'weapon']],
        ['id' => 2, 'label' => 'Alliance System', 'keywords' => ['alliance', 'allies', 'treaty', 'entente']],
        ['id' => 3, 'label' => 'Imperialism', 'keywords' => ['imperial', 'coloni', 'empire', 'africa']],
        ['id' => 4, 'label' => 'Nationalism', 'keywords' => ['national', 'balkan', 'serbia', 'pride']],
        ['id' => 5, 'label' => 'Sarajevo Spark', 'keywords' => ['ferdinand', 'archduke', 'sarajevo', 'assassin']]
    ],
    'binary search algorithm' => [
        ['id' => 1, 'label' => 'Sorted Input', 'keywords' => ['sort', 'order', 'ascending']],
        ['id' => 2, 'label' => 'Middle Element', 'keywords' => ['mid', 'center', 'half']],
        ['id' => 3, 'label' => 'Discard Half', 'keywords' => ['left', 'right', 'discard', 'eliminate', 'smaller', 'larger']],
        ['id' => 4, 'label' => 'O(log n) Speed', 'keywords' => ['log', 'complexity', 'fast', 'time']],
        ['id' => 5, 'label' => 'Loop Stop / Base Case', 'keywords' => ['stop', 'not found', 'empty', 'low', 'high', 'pointer']]
    ]
];

$key = strtolower($topic);

if (
    !$hasImage &&
    $notes === '' &&
    $langCode === 'en' &&
    $depth === 'overview' &&
    isset($presets[$key])
) {
    echo json_encode([
        'ok' => true,
        'source' => 'preset',
        'detected_topic' => $topic,
        'context_summary' => '',
        'concepts' => $presets[$key]
    ]);
    exit;
}

// Limit only requests that are about to call the AI provider.
enforceAiRateLimit();

$langNames = [
    'en' => 'English',
    'pl' => 'Polish',
    'es' => 'Spanish',
    'de' => 'German'
];
$targetLang = $langNames[$langCode] ?? 'English';

$depthDesc = $depth === 'detailed'
    ? 'Focus on specific technical terms, vocabulary, mechanisms, or exam details.'
    : 'Focus on the 5 broad core pillars of the material.';

$topicHint = $topic !== ''
    ? "Topic: \"{$topic}\"."
    : 'No topic title provided—infer the exact topic from the attached photo or notes.';

$prompt = "{$topicHint} {$depthDesc}"
    . ($notes !== '' ? "\nReference notes:\n{$notes}" : '')
    . "\nRespond STRICTLY in {$targetLang}. Output ONLY valid JSON in this exact structure:\n"
    . '{"detected_topic":"2-4 word topic","context_summary":"2 sentence summary","concepts":[{"id":1,"label":"2-3 words in ' . $targetLang . '","keywords":["stem1","stem2","stem3","stem4"]}]}'
    . "\nCRITICAL: Generate exactly 5 concepts. Every keyword in 'keywords' MUST be a single lowercase word or stem (3-8 chars, NO spaces, e.g. \"nile\", \"pharaoh\", \"pyramid\", \"flood\", \"hieroglyph\") likely spoken when a student explains this!";

if ($hasImage) {
    $url = 'https://api.prod.adaptionlabs.ai/api/v1/responses';
    $payload = [
        'model' => 'qwen3.5-397b',
        'instructions' => 'Return valid JSON only. Extract exact material from the attached study/test image.',
        'input' => [[
            'type' => 'message',
            'role' => 'user',
            'content' => [
                ['type' => 'input_text', 'text' => $prompt],
                ['type' => 'input_image', 'image_url' => $imageBase64]
            ]
        ]]
    ];
} else {
    $url = ADAPTION_API_URL;
    $payload = [
        'model' => 'gemma-4-26b-a4b-it',
        'temperature' => 0.2,
        'max_tokens' => 2200,
        'messages' => [
            ['role' => 'system', 'content' => 'Return valid JSON only. No commentary.'],
            ['role' => 'user', 'content' => $prompt]
        ]
    ];
}

$parsed = null;

for ($attempt = 0; $attempt < 2; $attempt++) {
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 35,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . ADAPTION_API_KEY
        ],
        CURLOPT_POSTFIELDS => json_encode($payload)
    ]);

    $res = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode((string)$res, true);
    $txt = '';

    if (isset($data['choices'][0]['message']['content'])) {
        $txt = $data['choices'][0]['message']['content'];
    } elseif (isset($data['output_text'])) {
        $txt = $data['output_text'];
    } elseif (isset($data['output'][0]['content'][0]['text'])) {
        $txt = $data['output'][0]['content'][0]['text'];
    }

    if (preg_match('/\{.*\}/s', trim($txt), $m)) {
        $try = json_decode($m[0], true);

        if (is_array($try) && !empty($try['concepts'])) {
            $parsed = $try;
            break;
        }
    }
}

if (!$parsed) {
    $fallbacks = [
        'pl' => [
            ['id' => 1, 'label' => 'Główna definicja', 'keywords' => ['polega', 'oznacza', 'jest', 'definicj']],
            ['id' => 2, 'label' => 'Geneza / Przyczyny', 'keywords' => ['przyczyn', 'począt', 'źródł', 'powsta']],
            ['id' => 3, 'label' => 'Kluczowy proces', 'keywords' => ['proces', 'działa', 'etap', 'okres']],
            ['id' => 4, 'label' => 'Konkretny przykład', 'keywords' => ['przykład', 'np', 'między']],
            ['id' => 5, 'label' => 'Skutki i znaczenie', 'keywords' => ['skutek', 'efekt', 'znaczen', 'wpływ']]
        ],
        'en' => [
            ['id' => 1, 'label' => 'Core Idea', 'keywords' => ['define', 'means', 'is', 'was', 'grew']],
            ['id' => 2, 'label' => 'Origins & Causes', 'keywords' => ['cause', 'origin', 'began', 'river', 'built']],
            ['id' => 3, 'label' => 'Key Mechanism', 'keywords' => ['process', 'step', 'stage', 'how', 'ruled']],
            ['id' => 4, 'label' => 'Key Example', 'keywords' => ['example', 'instance', 'like', 'such']],
            ['id' => 5, 'label' => 'Impact & Result', 'keywords' => ['result', 'effect', 'impact', 'became']]
        ]
    ];

    echo json_encode([
        'ok' => true,
        'source' => 'fallback',
        'detected_topic' => $topic !== '' ? $topic : 'Study Notes',
        'context_summary' => $notes,
        'concepts' => $fallbacks[$langCode] ?? $fallbacks['en']
    ]);
    exit;
}

echo json_encode([
    'ok' => true,
    'source' => 'ai',
    'detected_topic' => trim((string)($parsed['detected_topic'] ?? ($topic ?: 'Study Notes'))),
    'context_summary' => trim((string)($parsed['context_summary'] ?? '')),
    'concepts' => array_slice($parsed['concepts'], 0, 5)
]);