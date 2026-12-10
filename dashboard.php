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
  <script>
    if (localStorage.getItem('eym_theme') === 'dark') {
      document.documentElement.classList.add('dark');
    }
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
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
  <script src="assets/js/theme.js?v=3" defer></script>
  <script src="assets/js/languages.js?v=3" defer></script>
</head>
<body class="bg-[#F6F4EF] dark:bg-[#0D0F0E] text-[#161816] dark:text-[#F3F4F2] font-sans min-h-screen flex flex-col antialiased transition-colors duration-200">

  <header class="border-b border-[#E5E1D8] dark:border-[#232624] bg-[#F6F4EF]/90 dark:bg-[#0D0F0E]/90 backdrop-blur sticky top-0 z-20">
    <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between gap-3">
      <a href="dashboard.php" class="flex items-center gap-2.5 font-bold text-lg tracking-tight">
        <span class="w-8 h-8 rounded-lg bg-[#161816] dark:bg-[#F3F4F2] text-[#F6F4EF] dark:text-[#0D0F0E] flex items-center justify-center">
          <i data-lucide="mic" class="w-4 h-4"></i>
        </span>
        <span>ExpressYourMind<span class="text-[#15803D] dark:text-emerald-400">.</span></span>
      </a>

      <div class="flex items-center gap-2.5">
        <?php if ($user['is_demo']): ?>
          <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800" data-languages="demo_badge">
            Demo Profile
          </span>
        <?php endif; ?>

        <div class="font-mono text-xs px-3 py-1.5 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] font-semibold">
          Lv.<?= $level ?> • <span class="text-[#15803D] dark:text-emerald-400"><?= (int)$user['xp'] ?> XP</span>
        </div>

        <button type="button" onclick="toggleTheme()" title="Toggle dark/light mode"
                class="w-8 h-8 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] flex items-center justify-center text-[#5C605C] dark:text-[#9CA39D] hover:text-[#161816] dark:hover:text-white transition">
          <i id="iconMoon" data-lucide="moon" class="w-4 h-4"></i>
          <i id="iconSun" data-lucide="sun" class="w-4 h-4 hidden"></i>
        </button>

        <div class="flex items-center gap-1 bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] rounded-lg p-1">
          <button type="button" data-lang-btn="en" onclick="setLanguage('en')">EN</button>
          <button type="button" data-lang-btn="pl" onclick="setLanguage('pl')">PL</button>
          <button type="button" data-lang-btn="es" onclick="setLanguage('es')">ES</button>
          <button type="button" data-lang-btn="de" onclick="setLanguage('de')">DE</button>
        </div>

        <a href="logout.php" data-languages="nav_logout"
           class="text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D] hover:text-[#161816] dark:hover:text-white px-3 py-1.5 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] transition">
          Log out
        </a>
      </div>
    </div>
  </header>

  <main class="max-w-6xl w-full mx-auto px-6 py-8 space-y-7">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
          <span data-languages="dash_welcome">Welcome back,</span> <?= e($user['name']) ?>
        </h1>
        <p class="text-sm text-[#5C605C] dark:text-[#9CA39D] mt-1" data-languages="dash_sub">Track how your clarity rises and your stress freezes drop over time.</p>
      </div>
      <a href="studio.php"
         class="whitespace-nowrap inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#161816] hover:bg-[#2A2D2A] dark:bg-[#F3F4F2] dark:hover:bg-white text-[#F6F4EF] dark:text-[#0D0F0E] font-bold text-sm shadow-sm transition">
        <i data-lucide="plus" class="w-4 h-4 text-emerald-400 dark:text-emerald-600"></i>
        <span data-languages="btn_new_session">Start Practice Session</span>
      </a>
    </div>

    <div class="grid md:grid-cols-3 gap-4">

      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D]" data-languages="stat_avg">Clarity Progression</span>
          <span class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-[#15803D] dark:text-emerald-400 flex items-center justify-center">
            <i data-lucide="trending-up" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="flex items-baseline gap-2.5">
          <span class="font-mono text-3xl font-bold"><?= $latestScore ?>%</span>
          <?php if ($sessionCount > 1): ?>
            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-md <?= $scoreDelta >= 0 ? 'bg-emerald-50 dark:bg-emerald-950/70 text-[#15803D] dark:text-emerald-400' : 'bg-amber-50 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300' ?>">
              <?= $scoreDelta >= 0 ? '+' . $scoreDelta : $scoreDelta ?>% <span data-languages="vs_first">vs 1st</span>
            </span>
          <?php endif; ?>
        </div>
        <div class="space-y-1.5">
          <div class="w-full h-1.5 bg-[#EFECE4] dark:bg-[#252926] rounded-full overflow-hidden">
            <div class="h-full bg-[#15803D] dark:bg-emerald-400 rounded-full" style="width: <?= $latestScore ?>%"></div>
          </div>
          <div class="text-[11px] text-[#6B706B] dark:text-[#8E958F]">
            <span data-languages="avg_across">Avg across</span> <?= $sessionCount ?> <span data-languages="sessions_word">sessions</span>: <strong class="text-[#161816] dark:text-white"><?= $avgScore ?>%</strong>
          </div>
        </div>
      </div>

      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D]" data-languages="stat_stress">Stress & Freeze Control</span>
          <span class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 flex items-center justify-center">
            <i data-lucide="wind" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="flex items-baseline gap-2.5">
          <span class="font-mono text-3xl font-bold"><?= $latestFreezes ?></span>
          <span class="text-xs text-[#5C605C] dark:text-[#9CA39D]">
            <span data-languages="freezes_latest">freezes on latest</span>
            <?php if ($sessionCount > 1 && $firstFreezes > $latestFreezes): ?>
              <span class="text-[#15803D] dark:text-emerald-400 font-semibold">(<span data-languages="down_from">down from</span> <?= $firstFreezes ?>)</span>
            <?php endif; ?>
          </span>
        </div>
        <div class="flex items-center justify-between pt-1 border-t border-[#F0EDE5] dark:border-[#232624]">
          <span class="text-[11px] text-[#6B706B] dark:text-[#8E958F]"><span data-languages="last_7">Last 7 days</span> • <?= (int)$totalResets ?> <span data-languages="resets_word">resets</span></span>
          <div class="flex items-center gap-1">
            <?php foreach ($weekDots as $dot): ?>
              <span title="<?= $dot['label'] ?>"
                    class="w-5 h-5 rounded-md font-mono text-[10px] font-bold flex items-center justify-center <?= $dot['active'] ? 'bg-[#161816] dark:bg-emerald-500 text-white dark:text-[#0D0F0E]' : ($dot['today'] ? 'border border-[#161816] dark:border-emerald-400 text-[#161816] dark:text-emerald-400' : 'bg-[#F0EDE5] dark:bg-[#232624] text-[#8A8E8A] dark:text-[#686E69]') ?>">
                <?= $dot['label'] ?>
              </span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D]" data-languages="stat_gaps">Gap Vault Mastery</span>
          <span class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-[#232624] text-[#161816] dark:text-white flex items-center justify-center">
            <i data-lucide="target" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="flex items-baseline gap-2.5">
          <span class="font-mono text-3xl font-bold"><?= count($openGaps) ?></span>
          <span class="text-xs text-[#5C605C] dark:text-[#9CA39D]">
            <span data-languages="open_word">open</span> • <strong class="text-[#15803D] dark:text-emerald-400"><?= $masteredCount ?> <span data-languages="mastered_word">mastered</span></strong>
          </span>
        </div>
        <div class="space-y-1.5">
          <div class="w-full h-1.5 bg-[#EFECE4] dark:bg-[#252926] rounded-full overflow-hidden">
            <div class="h-full bg-[#161816] dark:bg-[#F3F4F2] rounded-full" style="width: <?= $gapMasteryPct ?>%"></div>
          </div>
          <div class="text-[11px] text-[#6B706B] dark:text-[#8E958F]">
            <?= $gapMasteryPct ?>% <span data-languages="gaps_resolved">of detected blind spots resolved</span>
          </div>
        </div>
      </div>

    </div>

    <div class="grid lg:grid-cols-12 gap-6">

      <section class="lg:col-span-7 rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
          <div>
            <h2 class="text-base font-bold" data-languages="chart_title">Confidence & Calm Curve</h2>
            <p class="text-xs text-[#5C605C] dark:text-[#9CA39D]" data-languages="chart_sub">Clarity score (%) vs. hesitation freezes across attempts</p>
          </div>
          <div class="flex items-center gap-3 text-[11px] font-medium text-[#5C605C] dark:text-[#9CA39D]">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#15803D] dark:bg-emerald-400"></span> <span data-languages="legend_clarity">Clarity %</span></span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-400/70"></span> <span data-languages="legend_freezes">Freezes</span></span>
          </div>
        </div>
        <div class="h-64">
          <canvas id="confidenceChart"></canvas>
        </div>
      </section>

      <section class="lg:col-span-5 rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6 flex flex-col">
        <h2 class="text-base font-bold" data-languages="vault_title">The Gap Vault</h2>
        <p class="text-xs text-[#5C605C] dark:text-[#9CA39D] mb-4" data-languages="vault_sub">Missed concepts saved from past attempts — review only what matters</p>

        <?php if (empty($openGaps)): ?>
          <div class="flex-1 flex flex-col items-center justify-center gap-2 text-sm text-[#15803D] dark:text-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl p-6 text-center font-medium">
            <i data-lucide="check-circle-2" class="w-6 h-6"></i>
            <span data-languages="vault_empty">All caught up. Zero open gaps left!</span>
          </div>
        <?php else: ?>
          <div class="divide-y divide-[#EFECE4] dark:divide-[#232624] overflow-y-auto max-h-64 pr-1">
            <?php foreach ($openGaps as $gap): ?>
              <div class="py-3 first:pt-0 last:pb-0 flex items-start justify-between gap-3">
                <div>
                  <span class="inline-block text-[10px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 px-2 py-0.5 rounded">
                    <?= e($gap['topic']) ?>
                  </span>
                  <p class="text-xs text-[#2E312E] dark:text-[#D5DAD6] mt-1.5 leading-relaxed"><?= e($gap['concept_text']) ?></p>
                </div>
                <a href="studio.php?topic=<?= urlencode($gap['topic']) ?>&gap_id=<?= (int)$gap['id'] ?>"
                   class="shrink-0 inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-[#F6F4EF] dark:bg-[#1E221F] hover:bg-[#161816] dark:hover:bg-white text-[#161816] dark:text-[#F3F4F2] hover:text-white dark:hover:text-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2F3531] transition">
                  <span data-languages="btn_retest">Practice</span>
                  <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

    </div>

    <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6">
      <h2 class="text-base font-bold mb-4" data-languages="recent_title">Recent Practice Sessions</h2>
      <?php if (empty($recentSessions)): ?>
        <p class="text-sm text-[#5C605C] dark:text-[#9CA39D]" data-languages="recent_empty">No sessions yet. Start your first 60-second explanation!</p>
      <?php else: ?>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
          <?php foreach (array_slice($recentSessions, 0, 4) as $s): ?>
            <div class="p-4 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B] space-y-2.5">
              <div class="flex items-center justify-between text-[11px]">
                <span class="px-2 py-0.5 rounded bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#2A2E2B] text-[#4B4F4B] dark:text-[#A3AAA4] uppercase font-semibold">
                  <?= e($s['mode']) ?> • <?= e($s['pressure_mode']) ?>
                </span>
                <span class="font-mono font-bold <?= $s['score'] >= 75 ? 'text-[#15803D] dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400' ?>">
                  <?= (int)$s['score'] ?>%
                </span>
              </div>
              <div class="font-bold text-sm truncate"><?= e($s['topic']) ?></div>
              <div class="font-mono text-[11px] text-[#6B706B] dark:text-[#8E958F]">
                <?= (int)$s['duration_sec'] ?>s • <?= (int)$s['hesitations_count'] ?> <span data-languages="freezes_word">freezes</span> • <?= (int)$s['panic_resets_used'] ?> <span data-languages="resets_word">resets</span>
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
    let chartInstance = null;

    function renderConfidenceChart() {
      const canvas = document.getElementById('confidenceChart');
      if (!canvas || sessions.length === 0) return;

      const isDark = document.documentElement.classList.contains('dark');
      const dict = (typeof TRANSLATIONS !== 'undefined' && TRANSLATIONS[getCurrentLang()]) ? TRANSLATIONS[getCurrentLang()] : null;
      const lineCol = isDark ? '#34D399' : '#15803D';
      const gridCol = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.05)';
      const tickCol = isDark ? '#8E958F' : '#6B706B';

      const ctx = canvas.getContext('2d');
      const grad = ctx.createLinearGradient(0, 0, 0, 240);
      grad.addColorStop(0, isDark ? 'rgba(52, 211, 153, 0.28)' : 'rgba(21, 128, 61, 0.18)');
      grad.addColorStop(1, 'rgba(21, 128, 61, 0)');

      if (chartInstance) chartInstance.destroy();

      chartInstance = new Chart(ctx, {
        data: {
          labels: sessions.map((s, idx) => `#${idx + 1} ` + (s.topic.length > 13 ? s.topic.slice(0, 12) + '…' : s.topic)),
          datasets: [
            {
              type: 'line',
              label: dict ? dict.legend_clarity : 'Clarity %',
              data: sessions.map(s => Number(s.score)),
              borderColor: lineCol,
              backgroundColor: grad,
              borderWidth: 3,
              pointRadius: 4,
              pointHoverRadius: 6,
              pointBackgroundColor: lineCol,
              pointBorderColor: isDark ? '#151816' : '#FFFFFF',
              pointBorderWidth: 2,
              fill: true,
              tension: 0.38,
              yAxisID: 'y',
              order: 1
            },
            {
              type: 'bar',
              label: dict ? dict.legend_freezes : 'Freezes',
              data: sessions.map(s => Number(s.hesitations_count)),
              backgroundColor: isDark ? 'rgba(251, 113, 133, 0.35)' : 'rgba(225, 29, 72, 0.22)',
              borderColor: isDark ? '#FB7185' : '#E11D48',
              borderWidth: 1.5,
              borderRadius: 6,
              barThickness: 22,
              yAxisID: 'y1',
              order: 2
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: '#1C201E',
              titleColor: '#F3F4F2',
              bodyColor: '#D5DAD6',
              borderColor: '#2F3531',
              borderWidth: 1,
              titleFont: { family: 'Plus Jakarta Sans', size: 12 },
              bodyFont: { family: 'JetBrains Mono', size: 11 },
              padding: 10,
              cornerRadius: 8
            }
          },
          scales: {
            x: { ticks: { color: tickCol, font: { size: 11 } }, grid: { display: false } },
            y: { min: 0, max: 100, ticks: { color: tickCol, font: { family: 'JetBrains Mono', size: 10 }, callback: v => v + '%' }, grid: { color: gridCol } },
            y1: { position: 'right', min: 0, suggestedMax: 6, ticks: { stepSize: 1, color: '#FB7185', font: { family: 'JetBrains Mono', size: 10 } }, grid: { display: false } }
          }
        }
      });
    }

    document.addEventListener('DOMContentLoaded', renderConfidenceChart);
  </script>
</body>
</html>