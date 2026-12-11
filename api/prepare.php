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
$topic = trim((string)($input['topic'] ?? ''));
$notes = trim((string)($input['notes'] ?? ''));
$langCode = $input['language'] ?? 'en';
$depth = ($input['depth'] ?? 'overview') === 'detailed' ? 'detailed' : 'overview';

if ($topic === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Topic is required']);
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
if ($notes === '' && $langCode === 'en' && $depth === 'overview' && isset($presets[$key])) {
    echo json_encode(['ok' => true, 'concepts' => $presets[$key]]);
    exit;
}

$langNames = ['en' => 'English', 'pl' => 'Polish', 'es' => 'Spanish', 'de' => 'German'];
$targetLang = $langNames[$langCode] ?? 'English';
$depthDesc = $depth === 'detailed'
    ? 'Focus on specific technical terms, mechanisms, dates, or deep exam details.'
    : 'Focus on the 5 broad, big-picture core pillars of the topic.';

$prompt = "Generate exactly 5 key concepts for the school topic: \"{$topic}\". {$depthDesc}"
    . ($notes !== '' ? "\nReference notes:\n{$notes}" : '')
    . "\nRespond STRICTLY in {$targetLang}. Output ONLY valid raw JSON (no markdown fences) in this format:\n"
    . '{"concepts":[{"id":1,"label":"2-3 words in ' . $targetLang . '","keywords":["stem1","stem2","stem3"]}]}'
    . "\nPut 3-4 lowercase word stems (no inflection endings) in keywords for live speech matching.";

$ch = curl_init(ADAPTION_API_URL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 25,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . ADAPTION_API_KEY],
    CURLOPT_POSTFIELDS => json_encode([
        'model' => 'gemma-4-26b-a4b-it',
        'temperature' => 0.2,
        'max_tokens' => 2000,
        'messages' => [
            ['role' => 'system', 'content' => 'Return strictly raw JSON only. No extra text.'],
            ['role' => 'user', 'content' => $prompt]
        ]
    ])
]);

$res = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$data = json_decode((string)$res, true);
$txt = trim((string)($data['choices'][0]['message']['content'] ?? ''));
$txt = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $txt);
$parsed = json_decode($txt, true);

if ($httpCode >= 400 || !is_array($parsed) || empty($parsed['concepts'])) {
    $fallbacks = [
        'pl' => [
            ['id' => 1, 'label' => 'Główna definicja', 'keywords' => ['polega', 'oznacza', 'jest', 'definicj']],
            ['id' => 2, 'label' => 'Geneza / Przyczyny', 'keywords' => ['przyczyn', 'począt', 'źródł', 'powsta']],
            ['id' => 3, 'label' => 'Kluczowy proces', 'keywords' => ['proces', 'działa', 'etap', 'okres']],
            ['id' => 4, 'label' => 'Konkretny przykład', 'keywords' => ['przykład', 'np', 'między innymi']],
            ['id' => 5, 'label' => 'Skutki i znaczenie', 'keywords' => ['skutek', 'efekt', 'znaczen', 'wpływ']]
        ],
        'en' => [
            ['id' => 1, 'label' => 'Core Definition', 'keywords' => ['define', 'means', 'is a']],
            ['id' => 2, 'label' => 'Origins & Causes', 'keywords' => ['cause', 'origin', 'began']],
            ['id' => 3, 'label' => 'Key Mechanism', 'keywords' => ['process', 'step', 'stage']],
            ['id' => 4, 'label' => 'Key Example', 'keywords' => ['example', 'instance', 'like']],
            ['id' => 5, 'label' => 'Impact & Result', 'keywords' => ['result', 'effect', 'impact']]
        ]
    ];
    echo json_encode(['ok' => true, 'concepts' => $fallbacks[$langCode] ?? $fallbacks['en']]);
    exit;
}

echo json_encode(['ok' => true, 'concepts' => array_slice($parsed['concepts'], 0, 5)]);