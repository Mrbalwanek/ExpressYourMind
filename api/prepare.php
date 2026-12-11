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
        ['id' => 1, 'label' => 'Chloroplasts', 'keywords' => ['chloroplast', 'chlorophyll', 'leaf', 'leaves'], 'nudge' => 'Where inside the plant cell does this happen?'],
        ['id' => 2, 'label' => 'Sunlight Energy', 'keywords' => ['sun', 'light', 'solar', 'photon'], 'nudge' => 'What powers the whole reaction?'],
        ['id' => 3, 'label' => 'Water & CO2', 'keywords' => ['water', 'h2o', 'carbon', 'co2', 'dioxide'], 'nudge' => 'What two raw ingredients does the plant take in?'],
        ['id' => 4, 'label' => 'Glucose Sugar', 'keywords' => ['glucose', 'sugar', 'energy', 'carbohydrate'], 'nudge' => 'What food molecule does the plant produce for itself?'],
        ['id' => 5, 'label' => 'Oxygen Release', 'keywords' => ['oxygen', 'o2', 'air', 'breathe'], 'nudge' => 'What gas is released into the air as a byproduct?']
    ],
    'human blood system' => [
        ['id' => 1, 'label' => 'Bone Marrow', 'keywords' => ['marrow', 'bone', 'stem'], 'nudge' => 'Where are new blood cells created?'],
        ['id' => 2, 'label' => 'Red Blood Cells', 'keywords' => ['red', 'erythrocyte', 'hemoglobin', 'oxygen'], 'nudge' => 'Which cells carry oxygen to your organs?'],
        ['id' => 3, 'label' => 'White Blood Cells', 'keywords' => ['white', 'immune', 'infection', 'bacteria', 'virus'], 'nudge' => 'What protects the body against infections?'],
        ['id' => 4, 'label' => 'Platelets & Clotting', 'keywords' => ['platelet', 'clot', 'bleed', 'wound', 'heal'], 'nudge' => 'What stops bleeding when you get a cut?'],
        ['id' => 5, 'label' => 'Plasma Transport', 'keywords' => ['plasma', 'liquid', 'nutrient', 'hormone'], 'nudge' => 'What is the liquid part of blood called?']
    ],
    'causes of world war i' => [
        ['id' => 1, 'label' => 'Militarism', 'keywords' => ['militar', 'army', 'arms', 'navy', 'weapon'], 'nudge' => 'How did building huge armies raise tensions?'],
        ['id' => 2, 'label' => 'Alliance System', 'keywords' => ['alliance', 'allies', 'treaty', 'entente'], 'nudge' => 'Why did one local conflict pull in all major powers?'],
        ['id' => 3, 'label' => 'Imperialism', 'keywords' => ['imperial', 'coloni', 'empire', 'africa'], 'nudge' => 'What were European empires competing over abroad?'],
        ['id' => 4, 'label' => 'Nationalism', 'keywords' => ['national', 'balkan', 'serbia', 'pride'], 'nudge' => 'How did ethnic pride in the Balkans fuel the crisis?'],
        ['id' => 5, 'label' => 'Sarajevo Spark', 'keywords' => ['ferdinand', 'archduke', 'sarajevo', 'assassin'], 'nudge' => 'What specific event triggered the war in 1914?']
    ],
    'binary search algorithm' => [
        ['id' => 1, 'label' => 'Sorted Input', 'keywords' => ['sort', 'order', 'ascending'], 'nudge' => 'What MUST be true about the array before starting?'],
        ['id' => 2, 'label' => 'Middle Element', 'keywords' => ['mid', 'center', 'half'], 'nudge' => 'Which element do you inspect on each step?'],
        ['id' => 3, 'label' => 'Discard Half', 'keywords' => ['left', 'right', 'discard', 'eliminate', 'smaller', 'larger'], 'nudge' => 'How do you shrink the search space after comparing?'],
        ['id' => 4, 'label' => 'O(log n) Speed', 'keywords' => ['log', 'complexity', 'fast', 'time'], 'nudge' => 'What is the Big-O time complexity?'],
        ['id' => 5, 'label' => 'Loop Stop / Base Case', 'keywords' => ['stop', 'not found', 'empty', 'low', 'high', 'pointer'], 'nudge' => 'When does the algorithm stop if the target is missing?']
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

$prompt = "Generate 5 concepts for: \"{$topic}\". {$depthDesc}"
    . ($notes !== '' ? "\nNotes:\n{$notes}" : '')
    . "\nRespond STRICTLY in {$targetLang} as raw JSON only (no markdown): "
    . '{"concepts":[{"id":1,"label":"2-3 words","keywords":["stem1","stem2","stem3"]}]}'
    . "\nPut 3-4 lowercase word stems (no inflection endings) in keywords for speech matching.";

$ch = curl_init(ADAPTION_API_URL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 18,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . ADAPTION_API_KEY],
    CURLOPT_POSTFIELDS => json_encode([
        'model' => ADAPTION_MODEL,
        'temperature' => 0.2,
        'max_tokens' => 450,
        'messages' => [
            ['role' => 'system', 'content' => 'Return strictly compact raw JSON only.'],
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
    $fallback = [
        ['id' => 1, 'label' => 'Core Idea', 'keywords' => ['define', 'means', 'polega', 'oznacza', 'jest']],
        ['id' => 2, 'label' => 'Origins / Causes', 'keywords' => ['cause', 'origin', 'przyczyn', 'począt', 'źródł']],
        ['id' => 3, 'label' => 'Key Process', 'keywords' => ['process', 'step', 'proces', 'działa', 'etap']],
        ['id' => 4, 'label' => 'Key Example', 'keywords' => ['example', 'like', 'przykład', 'np']],
        ['id' => 5, 'label' => 'Result / Impact', 'keywords' => ['result', 'effect', 'skutek', 'efekt', 'znaczen']]
    ];
    echo json_encode(['ok' => true, 'concepts' => $fallback]);
    exit;
}

echo json_encode(['ok' => true, 'concepts' => array_slice($parsed['concepts'], 0, 5)]);