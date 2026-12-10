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
if ($notes === '' && $langCode === 'en' && isset($presets[$key])) {
    echo json_encode(['ok' => true, 'concepts' => $presets[$key]]);
    exit;
}

$langNames = ['en' => 'English', 'pl' => 'Polish', 'es' => 'Spanish', 'de' => 'German'];
$targetLang = $langNames[$langCode] ?? 'English';

$prompt = "Generate exactly 5 core concepts a student should mention when explaining the topic: \"{$topic}\"."
    . ($notes !== '' ? "\nReference notes:\n{$notes}" : '')
    . "\nRespond STRICTLY in {$targetLang}. Output ONLY valid raw JSON (no markdown fences) in this exact format:\n"
    . '{"concepts":[{"id":1,"label":"2-4 word concept","keywords":["root1","root2","synonym"],"nudge":"Short 1-sentence guiding question"}]}'
    . "\nIMPORTANT: In 'keywords', put 3-5 lowercase word roots/stems (without inflection endings, e.g. in Polish use 'wokulsk', 'teatr', 'chloroplast') so live speech recognition matches different word forms!";

$ch = curl_init(ADAPTION_API_URL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . ADAPTION_API_KEY
    ],
    CURLOPT_POSTFIELDS => json_encode([
        'model' => ADAPTION_MODEL,
        'temperature' => 0.3,
        'messages' => [
            ['role' => 'system', 'content' => 'You return strictly raw JSON only.'],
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
        ['id' => 1, 'label' => 'Core Definition', 'keywords' => ['define', 'means', 'is a', 'polega', 'oznacza', 'jest'], 'nudge' => 'Start with the simplest definition in one sentence.'],
        ['id' => 2, 'label' => 'Main Cause / Origin', 'keywords' => ['cause', 'origin', 'start', 'begin', 'przyczyn', 'począt', 'źródł'], 'nudge' => 'What causes or starts this?'],
        ['id' => 3, 'label' => 'Key Mechanism', 'keywords' => ['process', 'step', 'work', 'how', 'proces', 'działa', 'etap'], 'nudge' => 'How does it actually work step by step?'],
        ['id' => 4, 'label' => 'Real Example', 'keywords' => ['example', 'instance', 'like', 'przykład', 'np'], 'nudge' => 'Can you give one concrete example?'],
        ['id' => 5, 'label' => 'Impact / Result', 'keywords' => ['result', 'effect', 'impact', 'skutek', 'efekt', 'znaczen'], 'nudge' => 'Why does this matter or what is the result?']
    ];
    echo json_encode(['ok' => true, 'concepts' => $fallback]);
    exit;
}

echo json_encode(['ok' => true, 'concepts' => array_slice($parsed['concepts'], 0, 5)]);