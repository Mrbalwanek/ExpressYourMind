<?php
require_once __DIR__ . '/includes/auth.php';
$user = requireLogin();
$pdo = getDB();

$stmt = $pdo->prepare('SELECT id, topic, mode, pressure_mode, score, hesitations_count, panic_resets_used, duration_sec, created_at FROM sessions WHERE user_id = ? ORDER BY created_at ASC LIMIT 12');
$stmt->execute([$user['id']]);
$sessions = $stmt->fetchAll();

$gapStmt = $pdo->prepare("SELECT id, topic, concept_text, created_at FROM knowledge_gaps WHERE user_id = ? AND status = 'open' ORDER BY created_at DESC");
$gapStmt->execute([$user['id']]);
$openGaps = $gapStmt->fetchAll();

$masteredStmt = $pdo->prepare("SELECT COUNT(*) FROM knowledge_gaps WHERE user_id = ? AND status = 'mastered'");
$masteredStmt->execute([$user['id']]);
$masteredCount = (int)$masteredStmt->fetchColumn();

$sessionCount = count($sessions);
$avgScore = $sessionCount > 0 ? (int)round(array_sum(array_column($sessions, 'score')) / $sessionCount) : 0;
$firstScore = $sessionCount > 0 ? (int)$sessions[0]['score'] : 0;
$latestScore = $sessionCount > 0 ? (int)$sessions[$sessionCount - 1]['score'] : 0;
$scoreDelta = $sessionCount > 1 ? ($latestScore - $firstScore) : 0;

$firstFreezes = $sessionCount > 0 ? (int)$sessions[0]['hesitations_count'] : 0;
$latestFreezes = $sessionCount > 0 ? (int)$sessions[$sessionCount - 1]['hesitations_count'] : 0;
$totalResets = $sessionCount > 0 ? array_sum(array_column($sessions, 'panic_resets_used')) : 0;

$totalGaps = count($openGaps) + $masteredCount;
$gapMasteryPct = $totalGaps > 0 ? (int)round(($masteredCount / $totalGaps) * 100) : 100;

// Real 7-day habit dots from MySQL session dates
$activeDays = [];
foreach ($sessions as $s) {
    $activeDays[substr($s['created_at'], 0, 10)] = true;
}
$weekDots = [];
for ($i = 6; $i >= 0; $i--) {
    $ts = strtotime("-{$i} days");
    $d = date('Y-m-d', $ts);
    $weekDots[] = [
        'label' => strtoupper(substr(date('D', $ts), 0, 1)),
        'active' => isset($activeDays[$d]),
        'today' => $i === 0
    ];
}

$recentSessions = array_reverse($sessions);
$level = max(1, (int)floor($user['xp'] / 100) + 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard — ExpressYourMind</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['"Plus Jakarta Sans"', 'sans-serif'],
            mono: ['"JetBrains Mono"', 'monospace']
          }
        }
      }
    }
  </script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="assets/js/languages.js" defer></script>
</head>
<body class="bg-[#F6F4EF] text-[#161816] font-sans min-h-screen flex flex-col antialiased">

  <!-- Navbar -->
  <header class="border-b border-[#E5E1D8] bg-[#F6F4EF]/90 backdrop-blur sticky top-0 z-20">
    <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between gap-3">
      <a href="dashboard.php" class="flex items-center gap-2.5 font-bold text-lg tracking-tight">
        <span class="w-8 h-8 rounded-lg bg-[#161816] text-[#F6F4EF] flex items-center justify-center">
          <i data-lucide="mic" class="w-4 h-4"></i>
        </span>
        <span>ExpressYourMind<span class="text-[#15803D]">.</span></span>
      </a>

      <div class="flex items-center gap-2.5">
        <?php if ($user['is_demo']): ?>
          <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200" data-languages="demo_badge">
            Demo Profile
          </span>
        <?php endif; ?>

        <div class="font-mono text-xs px-3 py-1.5 rounded-lg bg-white border border-[#E5E1D8] font-semibold text-[#161816]">
          Lv.<?= $level ?> • <span class="text-[#15803D]"><?= (int)$user['xp'] ?> XP</span>
        </div>

        <div class="flex items-center gap-1 bg-white border border-[#E5E1D8] rounded-lg p-1">
          <button type="button" data-lang-btn="en" onclick="setLanguage('en')">EN</button>
          <button type="button" data-lang-btn="pl" onclick="setLanguage('pl')">PL</button>
          <button type="button" data-lang-btn="es" onclick="setLanguage('es')">ES</button>
          <button type="button" data-lang-btn="de" onclick="setLanguage('de')">DE</button>
        </div>

        <a href="logout.php" data-languages="nav_logout"
           class="text-xs font-semibold text-[#5C605C] hover:text-[#161816] px-3 py-1.5 rounded-lg bg-white border border-[#E5E1D8] transition">
          Log out
        </a>
      </div>
    </div>
  </header>

  <main class="max-w-6xl w-full mx-auto px-6 py-8 space-y-7">

    <!-- Header + Primary Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#161816]">
          <span data-languages="dash_welcome">Welcome back,</span> <?= e($user['name']) ?>
        </h1>
        <p class="text-sm text-[#5C605C] mt-1" data-languages="dash_sub">Track how your clarity rises and your stress freezes drop over time.</p>
      </div>
      <a href="studio.php"
         class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#161816] hover:bg-[#2A2D2A] text-[#F6F4EF] font-semibold text-sm shadow-sm transition">
        <i data-lucide="plus" class="w-4 h-4 text-emerald-400"></i>
        <span data-languages="btn_new_session">Start Practice Session</span>
      </a>
    </div>

    <!-- Rich Contextual Stats Row -->
    <div class="grid md:grid-cols-3 gap-4">

      <!-- Card 1: Clarity Progression -->
      <div class="rounded-2xl bg-white border border-[#E5E1D8] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-[#5C605C]" data-languages="stat_avg">Clarity Progression</span>
          <span class="w-7 h-7 rounded-lg bg-emerald-50 text-[#15803D] flex items-center justify-center">
            <i data-lucide="trending-up" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="flex items-baseline gap-2.5">
          <span class="font-mono text-3xl font-bold text-[#161816]"><?= $latestScore ?>%</span>
          <?php if ($sessionCount > 1): ?>
            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-md <?= $scoreDelta >= 0 ? 'bg-emerald-50 text-[#15803D]' : 'bg-amber-50 text-amber-700' ?>">
              <?= $scoreDelta >= 0 ? '+' . $scoreDelta : $scoreDelta ?>% vs 1st
            </span>
          <?php endif; ?>
        </div>
        <div class="space-y-1.5">
          <div class="w-full h-1.5 bg-[#EFECE4] rounded-full overflow-hidden">
            <div class="h-full bg-[#15803D] rounded-full" style="width: <?= $latestScore ?>%"></div>
          </div>
          <div class="text-[11px] text-[#6B706B]">
            Avg across <?= $sessionCount ?> session<?= $sessionCount === 1 ? '' : 's' ?>: <strong class="text-[#161816]"><?= $avgScore ?>%</strong>
          </div>
        </div>
      </div>

      <!-- Card 2: Stress & Habit Consistency -->
      <div class="rounded-2xl bg-white border border-[#E5E1D8] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-[#5C605C]" data-languages="stat_stress">Stress & Freeze Control</span>
          <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center">
            <i data-lucide="wind" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="flex items-baseline gap-2.5">
          <span class="font-mono text-3xl font-bold text-[#161816]"><?= $latestFreezes ?></span>
          <span class="text-xs text-[#5C605C]">
            freezes on latest
            <?php if ($sessionCount > 1 && $firstFreezes > $latestFreezes): ?>
              <span class="text-[#15803D] font-semibold">(down from <?= $firstFreezes ?>)</span>
            <?php endif; ?>
          </span>
        </div>
        <!-- Real 7-day habit dots -->
        <div class="flex items-center justify-between pt-1 border-t border-[#F0EDE5]">
          <span class="text-[11px] text-[#6B706B]">Last 7 days • <?= (int)$totalResets ?> resets</span>
          <div class="flex items-center gap-1">
            <?php foreach ($weekDots as $dot): ?>
              <span title="<?= $dot['label'] ?>"
                    class="w-5 h-5 rounded-md font-mono text-[10px] font-bold flex items-center justify-center <?= $dot['active'] ? 'bg-[#161816] text-white' : ($dot['today'] ? 'border border-[#161816] text-[#161816]' : 'bg-[#F0EDE5] text-[#8A8E8A]') ?>">
                <?= $dot['label'] ?>
              </span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Card 3: Gap Vault Mastery -->
      <div class="rounded-2xl bg-white border border-[#E5E1D8] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-[#5C605C]" data-languages="stat_gaps">Gap Vault Mastery</span>
          <span class="w-7 h-7 rounded-lg bg-slate-100 text-[#161816] flex items-center justify-center">
            <i data-lucide="target" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="flex items-baseline gap-2.5">
          <span class="font-mono text-3xl font-bold text-[#161816]"><?= count($openGaps) ?></span>
          <span class="text-xs text-[#5C605C]">open • <strong class="text-[#15803D]"><?= $masteredCount ?> mastered</strong></span>
        </div>
        <div class="space-y-1.5">
          <div class="w-full h-1.5 bg-[#EFECE4] rounded-full overflow-hidden">
            <div class="h-full bg-[#161816] rounded-full" style="width: <?= $gapMasteryPct ?>%"></div>
          </div>
          <div class="text-[11px] text-[#6B706B]">
            <?= $gapMasteryPct ?>% of detected blind spots resolved
          </div>
        </div>
      </div>

    </div>

    <!-- Chart + Gap Vault -->
    <div class="grid lg:grid-cols-12 gap-6">

      <!-- Confidence Curve Chart -->
      <section class="lg:col-span-7 rounded-2xl bg-white border border-[#E5E1D8] p-6">
        <div class="mb-4">
          <h2 class="text-base font-bold text-[#161816]" data-languages="chart_title">Confidence & Calm Curve</h2>
          <p class="text-xs text-[#5C605C]" data-languages="chart_sub">Clarity score (%) compared with hesitation freezes per session</p>
        </div>
        <div class="h-64">
          <canvas id="confidenceChart"></canvas>
        </div>
      </section>

      <!-- Gap Vault -->
      <section class="lg:col-span-5 rounded-2xl bg-white border border-[#E5E1D8] p-6 flex flex-col">
        <h2 class="text-base font-bold text-[#161816]" data-languages="vault_title">The Gap Vault</h2>
        <p class="text-xs text-[#5C605C] mb-4" data-languages="vault_sub">Missed concepts saved from past attempts — review only what matters</p>

        <?php if (empty($openGaps)): ?>
          <div class="flex-1 flex flex-col items-center justify-center gap-2 text-sm text-[#15803D] bg-emerald-50/70 border border-emerald-200 rounded-xl p-6 text-center font-medium">
            <i data-lucide="check-circle-2" class="w-6 h-6"></i>
            <span data-languages="vault_empty">All caught up. Zero open gaps left!</span>
          </div>
        <?php else: ?>
          <div class="divide-y divide-[#EFECE4] overflow-y-auto max-h-64 pr-1">
            <?php foreach ($openGaps as $gap): ?>
              <div class="py-3 first:pt-0 last:pb-0 flex items-start justify-between gap-3">
                <div>
                  <span class="inline-block text-[10px] font-bold uppercase tracking-wider text-amber-800 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded">
                    <?= e($gap['topic']) ?>
                  </span>
                  <p class="text-xs text-[#2E312E] mt-1.5 leading-relaxed"><?= e($gap['concept_text']) ?></p>
                </div>
                <a href="studio.php?topic=<?= urlencode($gap['topic']) ?>&gap_id=<?= (int)$gap['id'] ?>"
                   class="shrink-0 inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-[#F6F4EF] hover:bg-[#161816] text-[#161816] hover:text-white border border-[#DCD7CD] transition">
                  <span data-languages="btn_retest">Practice</span>
                  <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

    </div>

    <!-- Recent Sessions -->
    <section class="rounded-2xl bg-white border border-[#E5E1D8] p-6">
      <h2 class="text-base font-bold text-[#161816] mb-4" data-languages="recent_title">Recent Practice Sessions</h2>
      <?php if (empty($recentSessions)): ?>
        <p class="text-sm text-[#5C605C]" data-languages="recent_empty">No sessions yet. Start your first 60-second explanation!</p>
      <?php else: ?>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
          <?php foreach (array_slice($recentSessions, 0, 4) as $s): ?>
            <div class="p-4 rounded-xl bg-[#FAF9F6] border border-[#E5E1D8] space-y-2.5">
              <div class="flex items-center justify-between text-[11px]">
                <span class="px-2 py-0.5 rounded bg-white border border-[#E5E1D8] text-[#4B4F4B] uppercase font-semibold">
                  <?= e($s['mode']) ?> • <?= e($s['pressure_mode']) ?>
                </span>
                <span class="font-mono font-bold <?= $s['score'] >= 75 ? 'text-[#15803D]' : 'text-amber-700' ?>">
                  <?= (int)$s['score'] ?>%
                </span>
              </div>
              <div class="font-bold text-sm text-[#161816] truncate"><?= e($s['topic']) ?></div>
              <div class="font-mono text-[11px] text-[#6B706B]">
                <?= (int)$s['duration_sec'] ?>s • <?= (int)$s['hesitations_count'] ?> freezes • <?= (int)$s['panic_resets_used'] ?> resets
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  </main>

  <script>
    lucide.createIcons();
    const sessions = <?= json_encode($sessions, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const ctx = document.getElementById('confidenceChart');
    if (ctx && sessions.length > 0) {
      new Chart(ctx, {
        type: 'line',
        data: {
          labels: sessions.map(s => s.topic.length > 16 ? s.topic.slice(0, 15) + '…' : s.topic),
          datasets: [
            {
              label: 'Clarity Score (%)',
              data: sessions.map(s => Number(s.score)),
              borderColor: '#15803D',
              backgroundColor: 'rgba(21, 128, 61, 0.08)',
              borderWidth: 2.5,
              pointBackgroundColor: '#15803D',
              fill: true,
              tension: 0.35,
              yAxisID: 'y'
            },
            {
              label: 'Stress Freezes',
              data: sessions.map(s => Number(s.hesitations_count)),
              borderColor: '#E11D48',
              backgroundColor: 'rgba(225, 29, 72, 0.06)',
              borderWidth: 2,
              borderDash: [5, 4],
              pointBackgroundColor: '#E11D48',
              tension: 0.35,
              yAxisID: 'y1'
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { labels: { color: '#3F433F', font: { size: 11, family: 'Plus Jakarta Sans' } } }
          },
          scales: {
            x: { ticks: { color: '#5C605C', font: { size: 10 } }, grid: { color: '#F0EDE5' } },
            y: { min: 0, max: 100, ticks: { color: '#15803D', font: { family: 'JetBrains Mono', size: 10 } }, grid: { color: '#F0EDE5' } },
            y1: { position: 'right', min: 0, suggestedMax: 6, ticks: { stepSize: 1, color: '#E11D48', font: { family: 'JetBrains Mono', size: 10 } }, grid: { drawOnChartArea: false } }
          }
        }
      });
    }
  </script>
</body>
</html>