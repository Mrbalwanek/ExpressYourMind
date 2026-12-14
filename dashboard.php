<?php
require_once __DIR__ . '/includes/auth.php';
$user = requireLogin();
$pdo = getDB();

$stmt = $pdo->prepare('SELECT id, topic, mode, pressure_mode, score, hesitations_count, panic_resets_used, duration_sec, transcript, ai_feedback_json, created_at FROM sessions WHERE user_id = ? ORDER BY created_at ASC LIMIT 24');
$stmt->execute([$user['id']]);
$sessions = $stmt->fetchAll();

$gapStmt = $pdo->prepare("SELECT id, topic, concept_text, created_at FROM knowledge_gaps WHERE user_id = ? AND status = 'open' ORDER BY created_at DESC");
$gapStmt->execute([$user['id']]);
$openGaps = $gapStmt->fetchAll();

$masteredStmt = $pdo->prepare("SELECT COUNT(*) FROM knowledge_gaps WHERE user_id = ? AND status = 'mastered'");
$masteredStmt->execute([$user['id']]);
$masteredCount = (int)$masteredStmt->fetchColumn();

if (!empty($user['is_demo'])) {
    $user['xp'] += (int)($_SESSION['demo_xp_bonus'] ?? 0);
    if (!empty($_SESSION['demo_sessions'])) {
        foreach ($_SESSION['demo_sessions'] as $ds) {
            $sessions[] = $ds;
        }
    }
    if (!empty($_SESSION['demo_closed_gaps'])) {
        $openGaps = array_filter($openGaps, fn($g) => empty($_SESSION['demo_closed_gaps'][(int)$g['id']]));
        $masteredCount += count($_SESSION['demo_closed_gaps']);
    }
    if (!empty($_SESSION['demo_gaps'])) {
        foreach ($_SESSION['demo_gaps'] as $dg) {
            if (empty($_SESSION['demo_closed_gaps'][(int)$dg['id']])) {
                array_unshift($openGaps, $dg);
            }
        }
    }
}

$sessionCount = count($sessions);
$avgScore = $sessionCount > 0 ? (int)round(array_sum(array_column($sessions, 'score')) / $sessionCount) : 0;
$firstScore = $sessionCount > 0 ? (int)$sessions[0]['score'] : 0;
$latestScore = $sessionCount > 0 ? (int)$sessions[$sessionCount - 1]['score'] : 0;
$scoreDelta = $sessionCount > 1 ? ($latestScore - $firstScore) : 0;

$firstFreezes = $sessionCount > 0 ? (int)$sessions[0]['hesitations_count'] : 0;
$latestFreezes = $sessionCount > 0 ? (int)$sessions[$sessionCount - 1]['hesitations_count'] : 0;
$totalResets = $sessionCount > 0 ? array_sum(array_column($sessions, 'panic_resets_used')) : 0;

$stressBeforeSum = 0; $stressAfterSum = 0; $stressCount = 0;
foreach ($sessions as $s) {
    $fb = json_decode((string)$s['ai_feedback_json'], true);
    if (is_array($fb) && isset($fb['stress_before'], $fb['stress_after'])) {
        $stressBeforeSum += (int)$fb['stress_before'];
        $stressAfterSum += (int)$fb['stress_after'];
        $stressCount++;
    }
}
$avgStressBefore = $stressCount > 0 ? round($stressBeforeSum / $stressCount, 1) : null;
$avgStressAfter = $stressCount > 0 ? round($stressAfterSum / $stressCount, 1) : null;

$totalGaps = count($openGaps) + $masteredCount;
$gapMasteryPct = $totalGaps > 0 ? (int)round(($masteredCount / $totalGaps) * 100) : 100;

$activeDays = [];
foreach ($sessions as $s) {
    $activeDays[substr($s['created_at'], 0, 10)] = true;
}
$weekDots = [];
$plDays = ['P', 'W', 'Ś', 'C', 'P', 'S', 'N'];
$enDays = ['M', 'T', 'W', 'T', 'F', 'S', 'S'];

for ($i = 6; $i >= 0; $i--) {
    $ts = strtotime("-{$i} days");
    $d = date('Y-m-d', $ts);
    $dayNum = (int)date('N', $ts) - 1; // 0=Pn, 1=Wt, ..., 6=Nd
    $weekDots[] = [
        'day_num' => $dayNum,
        'label_pl' => $plDays[$dayNum],
        'date_str' => $d,
        'active' => isset($activeDays[$d]),
        'today' => ($i === 0)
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
  <link rel="icon" type="image/svg+xml" href="assets/icon.svg" />
  <script src="assets/js/pwa.js?v=4"></script>
  <meta name="theme-color" content="#15803D" />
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
  <script src="assets/js/theme.js?v=20" defer></script>
  <script src="assets/js/languages.js?v=20" defer></script>
</head>
<body class="bg-[#F6F4EF] dark:bg-[#0D0F0E] text-[#161816] dark:text-[#F3F4F2] font-sans min-h-screen flex flex-col antialiased overflow-x-hidden transition-colors duration-200">

  <header class="border-b border-[#E5E1D8] dark:border-[#232624] bg-[#F6F4EF]/95 dark:bg-[#0D0F0E]/95 backdrop-blur sticky top-0 z-20">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
      <!-- Mobile Row 1: Brand + Theme + Compact Language Select -->
      <div class="flex items-center justify-between gap-2">
        <a href="dashboard.php" class="flex items-center gap-2 font-bold text-base sm:text-lg tracking-tight shrink-0">
          <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-[#161816] dark:bg-[#F3F4F2] text-[#F6F4EF] dark:text-[#0D0F0E] flex items-center justify-center">
            <i data-lucide="mic" class="w-4 h-4"></i>
          </span>
          <span>ExpressYourMind<span class="text-[#15803D] dark:text-emerald-400">.</span></span>
        </a>

        <div class="flex items-center gap-1.5 sm:hidden">
          <button type="button" onclick="toggleTheme()" title="Toggle dark/light mode"
                  class="w-8 h-8 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] flex items-center justify-center text-[#5C605C] dark:text-[#9CA39D]">
            <i data-lucide="moon" class="w-3.5 h-3.5 dark:hidden"></i>
            <i data-lucide="sun" class="w-3.5 h-3.5 hidden dark:block"></i>
          </button>
          <select data-lang-select onchange="setLanguage(this.value)"
                  class="text-xs font-bold px-2 py-1.5 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] outline-none">
            <option value="en">EN</option>
            <option value="pl">PL</option>
            <option value="es">ES</option>
            <option value="de">DE</option>
          </select>
        </div>
      </div>

      <!-- Mobile Row 2 / Desktop Right -->
      <div class="flex flex-wrap items-center justify-between sm:justify-end gap-1.5 sm:gap-2 pt-1.5 sm:pt-0 border-t sm:border-t-0 border-[#EFECE4] dark:border-[#1E221F]">
        <div class="flex items-center gap-1.5">
          <?php if ($user['is_demo']): ?>
            <span class="text-[10px] sm:text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800" data-languages="demo_badge">
              Demo Profile
            </span>
          <?php endif; ?>
          <div class="font-mono text-[11px] sm:text-xs px-2.5 py-1 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] font-semibold">
            Lv.<?= $level ?> • <span class="text-[#15803D] dark:text-emerald-400"><?= (int)$user['xp'] ?> XP</span>
          </div>
        </div>

        <div class="flex items-center gap-1.5">
          <button type="button" id="btnInstallPwa" onclick="installPwa()"
                  class="hidden items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-[#15803D] dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
            <i data-lucide="download" class="w-3 h-3"></i>
            <span data-languages="btn_install">Install App</span>
          </button>

          <a href="profile.php" title="Profile & Settings"
             class="inline-flex items-center gap-1 text-[11px] sm:text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D] hover:text-[#161816] dark:hover:text-white px-2.5 py-1 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] transition">
            <i data-lucide="user" class="w-3.5 h-3.5"></i>
            <span data-languages="nav_profile">Profile</span>
          </a>

          <button type="button" onclick="toggleTheme()" title="Toggle dark/light mode"
                  class="hidden sm:flex w-8 h-8 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] items-center justify-center text-[#5C605C] dark:text-[#9CA39D] hover:text-[#161816] dark:hover:text-white transition">
            <i id="iconMoon" data-lucide="moon" class="w-3.5 h-3.5"></i>
            <i id="iconSun" data-lucide="sun" class="w-3.5 h-3.5 hidden"></i>
          </button>

          <div class="hidden sm:flex items-center gap-0.5 bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] rounded-lg p-0.5">
            <button type="button" data-lang-btn="en" onclick="setLanguage('en')">EN</button>
            <button type="button" data-lang-btn="pl" onclick="setLanguage('pl')">PL</button>
            <button type="button" data-lang-btn="es" onclick="setLanguage('es')">ES</button>
            <button type="button" data-lang-btn="de" onclick="setLanguage('de')">DE</button>
          </div>

          <a href="logout.php" data-languages="nav_logout"
             class="text-[11px] sm:text-xs font-bold text-rose-600 dark:text-rose-400 px-2.5 py-1 rounded-lg bg-rose-50/70 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 hover:bg-rose-100 dark:hover:bg-rose-900/50 transition">
            Log out
          </a>
        </div>
      </div>
    </div>
  </header>

  <main class="max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div class="min-w-0">
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight truncate">
          <span data-languages="dash_welcome">Welcome back,</span> <?= e($user['name']) ?>
        </h1>
        <p class="text-xs sm:text-sm text-[#5C605C] dark:text-[#9CA39D] mt-1" data-languages="dash_sub">Track how your clarity rises and your stress freezes drop over time.</p>
      </div>
      <a href="studio.php"
         class="w-full sm:w-auto whitespace-nowrap inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#161816] hover:bg-[#2A2D2A] dark:bg-[#F3F4F2] dark:hover:bg-white text-[#F6F4EF] dark:text-[#0D0F0E] font-bold text-sm shadow-sm transition">
        <i data-lucide="plus" class="w-4 h-4 text-emerald-400 dark:text-emerald-600"></i>
        <span data-languages="btn_new_session">Start Practice Session</span>
      </a>
    </div>

    <!-- Stats Row -->
    <div class="grid md:grid-cols-3 gap-4">
      <div class="min-w-0 rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 flex flex-col justify-between gap-3">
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

      <div class="min-w-0 rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D]" data-languages="stat_stress">Stress & Freeze Control</span>
          <span class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 flex items-center justify-center">
            <i data-lucide="wind" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="flex items-baseline gap-2.5 flex-wrap">
          <span class="font-mono text-3xl font-bold"><?= $latestFreezes ?></span>
          <span class="text-xs text-[#5C605C] dark:text-[#9CA39D]">
            <span data-languages="freezes_latest">freezes on latest</span>
            <?php if ($avgStressBefore !== null): ?>
              • <strong class="text-[#15803D] dark:text-emerald-400">Stress <?= $avgStressBefore ?>→<?= $avgStressAfter ?></strong>
            <?php elseif ($sessionCount > 1 && $firstFreezes > $latestFreezes): ?>
              <span class="text-[#15803D] dark:text-emerald-400 font-semibold">(<span data-languages="down_from">down from</span> <?= $firstFreezes ?>)</span>
            <?php endif; ?>
          </span>
        </div>
        <div class="flex items-center justify-between pt-1 border-t border-[#F0EDE5] dark:border-[#232624]">
          <span class="text-[11px] text-[#6B706B] dark:text-[#8E958F]"><span data-languages="last_7">Last 7 days</span> • <?= (int)$totalResets ?> <span data-languages="resets_word">resets</span></span>
          <div class="flex items-center gap-1">
            <?php foreach ($weekDots as $dot): ?>
              <span data-day-num="<?= $dot['day_num'] ?>" title="<?= $dot['date_str'] ?>"
                    class="w-5 h-5 rounded-md font-mono text-[10px] font-bold flex items-center justify-center <?= $dot['active'] ? 'bg-[#161816] dark:bg-emerald-500 text-white dark:text-[#0D0F0E]' : ($dot['today'] ? 'border border-[#161816] dark:border-emerald-400 text-[#161816] dark:text-emerald-400' : 'bg-[#F0EDE5] dark:bg-[#232624] text-[#8A8E8A] dark:text-[#686E69]') ?>">
                <?= $dot['label_pl'] ?>
              </span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="min-w-0 rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D]" data-languages="stat_gaps">Gap Vault Mastery</span>
          <span class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-[#232624] text-[#161816] dark:text-white flex items-center justify-center">
            <i data-lucide="target" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="flex items-baseline gap-2.5">
          <span id="openGapsCountEl" class="font-mono text-3xl font-bold"><?= count($openGaps) ?></span>
          <span class="text-xs text-[#5C605C] dark:text-[#9CA39D]">
            <span data-languages="open_word">open</span> • <strong class="text-[#15803D] dark:text-emerald-400"><span id="masteredCountEl"><?= $masteredCount ?></span> <span data-languages="mastered_word">mastered</span></strong>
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

    <!-- Chart + Gap Vault (min-w-0 fixes horizontal overflow!) -->
    <div class="grid lg:grid-cols-12 gap-6">

      <section class="lg:col-span-7 min-w-0 rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 sm:p-6">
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
        <div class="relative w-full h-56 sm:h-64">
          <canvas id="confidenceChart"></canvas>
        </div>
      </section>

      <section class="lg:col-span-5 min-w-0 rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 sm:p-6 flex flex-col">
        <div class="flex items-start justify-between gap-2 mb-4">
          <div class="min-w-0">
            <h2 class="text-base font-bold" data-languages="vault_title">The Gap Vault</h2>
            <p class="text-xs text-[#5C605C] dark:text-[#9CA39D]" data-languages="vault_sub">Missed concepts saved from past attempts — review only what matters</p>
          </div>
          <?php if (!empty($openGaps)): ?>
            <button type="button" onclick="exportAllGaps()"
                    class="shrink-0 inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#DCD7CD] dark:border-[#2F3531] hover:border-[#161816] transition">
              <i data-lucide="download" class="w-3 h-3 text-[#15803D] dark:text-emerald-400"></i>
              <span data-languages="export_vault">Export (.html)</span>
            </button>
          <?php endif; ?>
        </div>

        <?php if (empty($openGaps)): ?>
          <div class="flex-1 flex flex-col items-center justify-center gap-2 text-sm text-[#15803D] dark:text-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl p-6 text-center font-medium">
            <i data-lucide="check-circle-2" class="w-6 h-6"></i>
            <span data-languages="vault_empty">All caught up. Zero open gaps left!</span>
          </div>
        <?php else: ?>
          <div class="divide-y divide-[#EFECE4] dark:divide-[#232624] overflow-y-auto max-h-72 pr-1" id="gapVaultList">
            <?php foreach ($openGaps as $gap): ?>
              <div id="gapRow-<?= (int)$gap['id'] ?>" class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="min-w-0">
                  <span class="inline-block text-[10px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 px-2 py-0.5 rounded">
                    <?= e($gap['topic']) ?>
                  </span>
                  <p class="text-xs text-[#2E312E] dark:text-[#D5DAD6] mt-1.5 leading-relaxed break-words"><?= e($gap['concept_text']) ?></p>
                </div>
                <div class="shrink-0 flex items-center gap-1.5 self-end sm:self-center">
                  <button type="button" onclick="markGapDone(<?= (int)$gap['id'] ?>)" title="Mark mastered (+15 XP)"
                          class="w-7 h-7 rounded-lg bg-[#F6F4EF] dark:bg-[#1E221F] hover:bg-[#15803D] hover:text-white dark:hover:bg-emerald-500 dark:hover:text-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2F3531] flex items-center justify-center transition">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                  </button>
                  <a href="studio.php?topic=<?= urlencode($gap['topic']) ?>&gap_id=<?= (int)$gap['id'] ?>"
                     class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-[#F6F4EF] dark:bg-[#1E221F] hover:bg-[#161816] dark:hover:bg-white text-[#161816] dark:text-[#F3F4F2] hover:text-white dark:hover:text-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2F3531] transition">
                    <span data-languages="btn_retest">Practice</span>
                    <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

    </div>

    <!-- Recent Sessions -->
    <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 sm:p-6">
      <div class="mb-4">
        <h2 class="text-base font-bold" data-languages="recent_title">Recent Practice Sessions</h2>
        <p class="text-xs text-[#5C605C] dark:text-[#9CA39D]" data-languages="recent_sub">Click any session to inspect transcript & feedback</p>
      </div>
      <?php if (empty($recentSessions)): ?>
        <p class="text-sm text-[#5C605C] dark:text-[#9CA39D]" data-languages="recent_empty">No sessions yet. Start your first 60-second explanation!</p>
      <?php else: ?>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
          <?php foreach (array_slice($recentSessions, 0, 8) as $s): ?>
            <button type="button" onclick="openSessionModal(<?= (int)$s['id'] ?>)"
                    class="min-w-0 text-left p-4 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B] hover:border-[#15803D] dark:hover:border-emerald-400 space-y-2.5 transition">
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
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <footer class="pt-2 pb-4 text-center">
      <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/80 dark:bg-[#151816]/80 border border-[#E5E1D8] dark:border-[#252926] text-[11px] text-[#5C605C] dark:text-[#9CA39D]">
        <i data-lucide="smartphone" class="w-3.5 h-3.5 text-[#15803D] dark:text-emerald-400 shrink-0"></i>
        <span data-languages="mobile_tip">Phone shortcut: open your browser menu (⋮ or Share) → Add to Home Screen.</span>
      </div>
    </footer>

  </main>

  <div id="sessionModal" class="hidden fixed inset-0 z-50 bg-[#0D0F0E]/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="max-w-2xl w-full max-h-[85vh] overflow-y-auto rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#2A2E2B] p-5 sm:p-6 space-y-4 shadow-2xl">
      <div class="flex items-start justify-between gap-4 border-b border-[#EFECE4] dark:border-[#232624] pb-3">
        <div class="min-w-0">
          <span id="modalMeta" class="text-[11px] font-mono uppercase text-[#15803D] dark:text-emerald-400 font-bold"></span>
          <h3 id="modalTitle" class="text-xl font-extrabold mt-0.5 break-words"></h3>
        </div>
        <button type="button" onclick="closeSessionModal()" class="w-8 h-8 rounded-lg bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B] flex items-center justify-center shrink-0">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>
      <p id="modalSummary" class="text-xs text-[#5C605C] dark:text-[#A3AAA4] leading-relaxed"></p>
      <div class="space-y-1.5">
        <div class="text-[11px] font-bold uppercase text-[#5C605C] dark:text-[#9CA39D]" data-languages="modal_transcript">Your Explanation</div>
        <div id="modalTranscript" class="p-3 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#E5E1D8] dark:border-[#252926] text-xs leading-relaxed"></div>
      </div>
      <div id="modalModelWrap" class="hidden space-y-1.5">
        <div class="text-[11px] font-bold uppercase text-[#15803D] dark:text-emerald-400" data-languages="modal_model">Ideal Model Answer</div>
        <div id="modalModel" class="p-3 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 text-xs leading-relaxed"></div>
      </div>
    </div>
  </div>

  <script>
    lucide.createIcons();
    const sessions = <?= json_encode($sessions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?> || [];
    const openGapsData = <?= json_encode($openGaps, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?> || [];
    let chartInstance = null;

    function openSessionModal(id) {
      const s = sessions.find(x => Number(x.id) === Number(id));
      if (!s) return;
      let fb = {};
      try { fb = JSON.parse(s.ai_feedback_json || '{}'); } catch (e) {}

      document.getElementById('modalTitle').textContent = s.topic;
      document.getElementById('modalMeta').textContent = `${s.score}% • ${s.mode.toUpperCase()} • ${s.hesitations_count} freezes`;
      document.getElementById('modalSummary').textContent = fb.summary || '';
      document.getElementById('modalTranscript').textContent = s.transcript || '—';

      const wrap = document.getElementById('modalModelWrap');
      if (fb.model_answer) {
        document.getElementById('modalModel').textContent = fb.model_answer;
        wrap.classList.remove('hidden');
      } else {
        wrap.classList.add('hidden');
      }
      document.getElementById('sessionModal').classList.remove('hidden');
      lucide.createIcons();
    }

    function closeSessionModal() {
      document.getElementById('sessionModal').classList.add('hidden');
    }

    async function markGapDone(gapId) {
      const row = document.getElementById('gapRow-' + gapId);
      if (row) row.style.opacity = '0.4';
      try {
        const res = await fetch('api/gap_action.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ gap_id: gapId })
        });
        const data = await res.json();
        if (data.ok) {
          if (row) row.remove();
          const openEl = document.getElementById('openGapsCountEl');
          const mastEl = document.getElementById('masteredCountEl');
          if (openEl) openEl.textContent = Math.max(0, Number(openEl.textContent) - 1);
          if (mastEl) mastEl.textContent = Number(mastEl.textContent) + 1;
        }
      } catch (e) {}
    }

    // Export genuinely useful Study Cheat Sheet including follow-up questions & model answers!
    function exportAllGaps() {
      const esc = s => String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
      const byTopic = {};
      sessions.forEach(s => {
        try {
          const fb = JSON.parse(s.ai_feedback_json || '{}');
          byTopic[s.topic.toLowerCase()] = fb;
        } catch (e) {}
      });

      const grouped = {};
      openGapsData.forEach(g => {
        if (!grouped[g.topic]) grouped[g.topic] = [];
        grouped[g.topic].push(g.concept_text);
      });

      const cards = Object.entries(grouped).map(([topic, items]) => {
        const fb = byTopic[topic.toLowerCase()] || {};
        return `
          <div class="card">
            <h2>${esc(topic)}</h2>
            <p class="sub">Key Concepts You Missed:</p>
            <ul>${items.map(i => `<li>${esc(i)}</li>`).join('')}</ul>
            ${fb.followup_question ? `<div class="box"><strong>Practice Question:</strong> ${esc(fb.followup_question)}</div>` : ''}
            ${fb.model_answer ? `<div class="box green"><strong>Ideal Study Answer:</strong><br>${esc(fb.model_answer)}</div>` : ''}
          </div>`;
      }).join('');

      const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ExpressYourMind — Study Sheet</title><style>body{font-family:system-ui,sans-serif;max-width:680px;margin:24px auto;padding:16px;background:#f6f4ef;color:#161816;line-height:1.5}h1{font-size:22px}h2{font-size:17px;margin:0 0 6px;color:#15803d}.sub{font-size:12px;font-weight:700;color:#5c605c;margin:0}.card{background:#fff;border:1px solid #e5e1d8;border-radius:14px;padding:18px;margin-top:14px}.box{background:#faf9f6;border:1px solid #e5e1d8;border-radius:10px;padding:12px;margin-top:10px;font-size:13px}.green{background:#ecfdf5;border-color:#a7f3d0}</style></head><body><h1>Gap Vault — Offline Study Guide</h1>${cards}</body></html>`;
      const blob = new Blob([html], { type: 'text/html' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'expressyourmind-study-guide.html';
      a.click();
    }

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

      const isMobile = window.innerWidth < 500;
      chartInstance = new Chart(ctx, {
        data: {
          labels: sessions.map((s, idx) => isMobile ? `#${idx + 1}` : `#${idx + 1} ` + (s.topic.length > 13 ? s.topic.slice(0, 12) + '…' : s.topic)),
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
              barThickness: isMobile ? 14 : 22,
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
            x: { ticks: { color: tickCol, font: { size: 10 } }, grid: { display: false } },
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