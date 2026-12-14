<?php
require_once __DIR__ . '/includes/auth.php';
$user = requireLogin();
$pdo = getDB();

$isDemo = !empty($user['is_demo']);
$msg = '';
$err = '';

if (isset($_GET['export']) && $_GET['export'] === '1') {
    $sStmt = $pdo->prepare('SELECT topic, mode, pressure_mode, language, score, hesitations_count, panic_resets_used, duration_sec, transcript, created_at FROM sessions WHERE user_id = ? ORDER BY created_at DESC');
    $sStmt->execute([$user['id']]);
    $gStmt = $pdo->prepare('SELECT topic, concept_text, status, created_at FROM knowledge_gaps WHERE user_id = ? ORDER BY created_at DESC');
    $gStmt->execute([$user['id']]);

    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="expressyourmind-my-data.json"');
    echo json_encode([
        'name' => $user['name'],
        'email' => $user['email'],
        'xp' => (int)$user['xp'],
        'sessions' => $sStmt->fetchAll(),
        'knowledge_gaps' => $gStmt->fetchAll()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isDemo) {
        $err = 'Demo profile is read-only. Create your own free account to edit or delete it.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'update_name') {
            $newName = trim((string)($_POST['name'] ?? ''));
            if (mb_strlen($newName) < 2 || mb_strlen($newName) > 80) {
                $err = 'Name must be between 2 and 80 characters.';
            } else {
                $pdo->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$newName, $user['id']]);
                $user['name'] = $newName;
                $msg = 'Profile name updated successfully.';
            }
        } elseif ($action === 'change_password') {
            $curr = (string)($_POST['current_password'] ?? '');
            $newP = (string)($_POST['new_password'] ?? '');
            $conf = (string)($_POST['confirm_password'] ?? '');

            $row = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $row->execute([$user['id']]);
            $hash = (string)$row->fetchColumn();

            if (!password_verify($curr, $hash)) {
                $err = 'Current password is incorrect.';
            } elseif (strlen($newP) < 6) {
                $err = 'New password must be at least 6 characters.';
            } elseif ($newP !== $conf) {
                $err = 'New passwords do not match.';
            } else {
                $newHash = password_hash($newP, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$newHash, $user['id']]);
                $msg = 'Password updated successfully.';
            }
        } elseif ($action === 'delete_account') {
            $delPass = (string)($_POST['delete_password'] ?? '');
            $row = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $row->execute([$user['id']]);
            $hash = (string)$row->fetchColumn();

            if (!password_verify($delPass, $hash)) {
                $err = 'Incorrect password. Account was not deleted.';
            } else {
                $pdo->prepare('DELETE FROM users WHERE id = ? AND is_demo = 0')->execute([$user['id']]);
                $_SESSION = [];
                session_destroy();
                header('Location: index.php');
                exit;
            }
        }
    }
}

$sessStmt = $pdo->prepare('SELECT id, topic, mode, pressure_mode, language, score, hesitations_count, panic_resets_used, duration_sec, created_at FROM sessions WHERE user_id = ? ORDER BY created_at DESC LIMIT 30');
$sessStmt->execute([$user['id']]);
$allSessions = $sessStmt->fetchAll();

$mastStmt = $pdo->prepare("SELECT COUNT(*) FROM knowledge_gaps WHERE user_id = ? AND status = 'mastered'");
$mastStmt->execute([$user['id']]);
$masteredGaps = (int)$mastStmt->fetchColumn();

$xp = (int)$user['xp'];
if ($isDemo) {
    $xp += (int)($_SESSION['demo_xp_bonus'] ?? 0);
    if (!empty($_SESSION['demo_sessions'])) {
        foreach ($_SESSION['demo_sessions'] as $ds) {
            array_unshift($allSessions, $ds);
        }
    }
    $masteredGaps += count($_SESSION['demo_closed_gaps'] ?? []);
}

$totalSessions = count($allSessions);
$totalSec = 0; $bestScore = 0; $calmRuns = 0; $zeroFreezeRuns = 0;
$activeDays = [];
$langUsed = [];

foreach ($allSessions as $s) {
    $totalSec += (int)$s['duration_sec'];
    $sc = (int)$s['score'];
    if ($sc > $bestScore) $bestScore = $sc;
    if (($s['pressure_mode'] ?? '') === 'exam' || (int)($s['panic_resets_used'] ?? 0) > 0) $calmRuns++;
    if ((int)($s['hesitations_count'] ?? 1) === 0) $zeroFreezeRuns++;
    $activeDays[substr((string)$s['created_at'], 0, 10)] = true;
    $lCode = strtoupper((string)($s['language'] ?? 'EN'));
    $langUsed[$lCode] = ($langUsed[$lCode] ?? 0) + 1;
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
$practicedToday = isset($activeDays[date('Y-m-d')]);

$joinedStmt = $pdo->prepare('SELECT created_at FROM users WHERE id = ? LIMIT 1');
$joinedStmt->execute([$user['id']]);
$joinedAt = substr((string)$joinedStmt->fetchColumn(), 0, 10);

$level = max(1, (int)floor($xp / 100) + 1);
$xpInLevel = $xp % 100;
$initial = mb_strtoupper(mb_substr($user['name'], 0, 1));
$rankKey = 'rank_' . min(5, $level);
$rankDefaults = [1 => 'Quiet Starter', 2 => 'Steady Voice', 3 => 'Calm Speaker', 4 => 'Exam Tactician', 5 => 'Clarity Master'];

$badges = [
    [
        'id' => 'b1', 'key' => 'badge_1', 'icon' => 'mic',
        'title' => 'First Voice', 'desc' => 'Complete 1 session',
        'unlocked' => $totalSessions >= 1,
        'cardCls' => 'bg-amber-50/70 dark:bg-amber-950/25 border-amber-200 dark:border-amber-800/60',
        'iconCls' => 'bg-amber-500 text-white'
    ],
    [
        'id' => 'b2', 'key' => 'badge_2', 'icon' => 'wind',
        'title' => 'Calm Under Fire', 'desc' => 'Exam mode or Panic Reset',
        'unlocked' => $calmRuns >= 1,
        'cardCls' => 'bg-sky-50/70 dark:bg-sky-950/25 border-sky-200 dark:border-sky-800/60',
        'iconCls' => 'bg-sky-600 dark:bg-sky-500 text-white'
    ],
    [
        'id' => 'b3', 'key' => 'badge_3', 'icon' => 'check-circle-2',
        'title' => 'Gap Closer', 'desc' => 'Master 1 Gap Vault item',
        'unlocked' => $masteredGaps >= 1,
        'cardCls' => 'bg-emerald-50/70 dark:bg-emerald-950/25 border-emerald-200 dark:border-emerald-800/60',
        'iconCls' => 'bg-[#15803D] dark:bg-emerald-500 text-white dark:text-[#0D0F0E]'
    ],
    [
        'id' => 'b4', 'key' => 'badge_4', 'icon' => 'award',
        'title' => 'Clarity 85%+', 'desc' => 'Score 85%+ on a topic',
        'unlocked' => $bestScore >= 85,
        'cardCls' => 'bg-indigo-50/70 dark:bg-indigo-950/25 border-indigo-200 dark:border-indigo-800/60',
        'iconCls' => 'bg-indigo-600 dark:bg-indigo-500 text-white'
    ],
    [
        'id' => 'b5', 'key' => 'badge_5', 'icon' => 'zap',
        'title' => 'Zero Freeze', 'desc' => 'Finish a run with 0 freezes',
        'unlocked' => $zeroFreezeRuns >= 1,
        'cardCls' => 'bg-teal-50/70 dark:bg-teal-950/25 border-teal-200 dark:border-teal-800/60',
        'iconCls' => 'bg-teal-600 dark:bg-teal-500 text-white'
    ],
    [
        'id' => 'b6', 'key' => 'badge_6', 'icon' => 'layers',
        'title' => 'Dedicated Mind', 'desc' => 'Complete 5+ sessions',
        'unlocked' => $totalSessions >= 5,
        'cardCls' => 'bg-rose-50/70 dark:bg-rose-950/25 border-rose-200 dark:border-rose-800/60',
        'iconCls' => 'bg-rose-600 dark:bg-rose-500 text-white'
    ],
    [
        'id' => 'b7', 'key' => 'badge_7', 'icon' => 'flame',
        'title' => 'Streak Keeper', 'desc' => 'Reach a 3+ day streak',
        'unlocked' => (int)$user['streak'] >= 3,
        'cardCls' => 'bg-orange-50/70 dark:bg-orange-950/25 border-orange-200 dark:border-orange-800/60',
        'iconCls' => 'bg-orange-500 text-white'
    ],
    [
        'id' => 'b8', 'key' => 'badge_8', 'icon' => 'crown',
        'title' => 'Perfectionist 95%+', 'desc' => '95%+ score or 2+ languages',
        'unlocked' => ($bestScore >= 95 || count($langUsed) >= 2),
        'cardCls' => 'bg-violet-50/70 dark:bg-violet-950/25 border-violet-200 dark:border-violet-800/60',
        'iconCls' => 'bg-violet-600 dark:bg-violet-500 text-white'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profile & Progress — ExpressYourMind</title>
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
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="assets/js/theme.js?v=21" defer></script>
  <script src="assets/js/languages.js?v=21" defer></script>
</head>
<body class="bg-[#F6F4EF] dark:bg-[#0D0F0E] text-[#161816] dark:text-[#F3F4F2] font-sans min-h-screen flex flex-col antialiased overflow-x-hidden transition-colors duration-200">

  <!-- Mobile-Safe Responsive Navbar -->
  <header class="border-b border-[#E5E1D8] dark:border-[#232624] bg-[#F6F4EF]/95 dark:bg-[#0D0F0E]/95 backdrop-blur sticky top-0 z-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-2.5 min-h-14 flex items-center justify-between gap-2">
      <a href="dashboard.php" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#5C605C] dark:text-[#9CA39D] hover:text-[#161816] dark:hover:text-white transition shrink-0">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span data-languages="st_back">Back to Dashboard</span>
      </a>

      <div class="flex items-center gap-1.5 sm:gap-2">
        <button type="button" onclick="toggleTheme()" title="Toggle dark/light mode"
                class="w-8 h-8 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] flex items-center justify-center text-[#5C605C] dark:text-[#9CA39D] hover:text-[#161816] dark:hover:text-white transition">
          <i id="iconMoon" data-lucide="moon" class="w-3.5 h-3.5"></i>
          <i id="iconSun" data-lucide="sun" class="w-3.5 h-3.5 hidden"></i>
        </button>

        <!-- Compact select on mobile (<640px) -->
        <select data-lang-select onchange="setLanguage(this.value)"
                class="sm:hidden text-xs font-bold px-2 py-1.5 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] outline-none">
          <option value="en">EN</option>
          <option value="pl">PL</option>
          <option value="es">ES</option>
          <option value="de">DE</option>
        </select>

        <!-- Pills on desktop -->
        <div class="hidden sm:flex items-center gap-0.5 bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] rounded-lg p-0.5">
          <button type="button" data-lang-btn="en" onclick="setLanguage('en')">EN</button>
          <button type="button" data-lang-btn="pl" onclick="setLanguage('pl')">PL</button>
          <button type="button" data-lang-btn="es" onclick="setLanguage('es')">ES</button>
          <button type="button" data-lang-btn="de" onclick="setLanguage('de')">DE</button>
        </div>

        <a href="logout.php" data-languages="nav_logout"
           class="text-[11px] sm:text-xs font-bold text-rose-600 dark:text-rose-400 px-2 sm:px-2.5 py-1 rounded-lg bg-rose-50/70 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 hover:bg-rose-100 dark:hover:bg-rose-900/50 transition">
          Log out
        </a>
      </div>
    </div>
  </header>

  <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">

    <?php if ($isDemo): ?>
      <div class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 px-4 py-3 text-xs font-medium text-amber-900 dark:text-amber-200 flex items-center gap-2.5">
        <i data-lucide="lock" class="w-4 h-4 shrink-0 text-amber-600 dark:text-amber-400"></i>
        <span data-languages="prof_demo_lock">Demo profile is read-only. Create your own free account to change settings or delete data.</span>
      </div>
    <?php endif; ?>

    <?php if ($msg): ?>
      <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-xs font-semibold text-[#15803D] dark:text-emerald-300">
        <?= e($msg) ?>
      </div>
    <?php endif; ?>

    <?php if ($err): ?>
      <div class="rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 px-4 py-3 text-xs font-semibold text-rose-700 dark:text-rose-300">
        <?= e($err) ?>
      </div>
    <?php endif; ?>

    <!-- HERO PROFILE + STREAK SHOWCASE -->
    <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 sm:p-7 space-y-6">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div class="flex items-center gap-4 min-w-0">
          <div class="relative shrink-0">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-br from-[#1C201E] to-[#0D0F0E] dark:from-[#F6F4EF] dark:to-[#DCD7CD] text-[#F6F4EF] dark:text-[#0D0F0E] flex items-center justify-center font-extrabold text-2xl sm:text-3xl shadow-sm">
              <?= e($initial) ?>
            </div>
            <span class="absolute -bottom-2 -right-2 px-2 py-0.5 rounded-lg bg-indigo-600 dark:bg-indigo-500 text-white font-mono text-[11px] font-extrabold border-2 border-white dark:border-[#151816]">
              Lv.<?= $level ?>
            </span>
          </div>

          <div class="space-y-1.5 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-lg sm:text-2xl font-extrabold tracking-tight truncate"><?= e($user['name']) ?></h1>
              <span data-languages="<?= e($rankKey) ?>"
                    class="text-[11px] font-mono font-bold px-2.5 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                <?= e($rankDefaults[min(5, $level)]) ?>
              </span>
            </div>
            <p class="text-xs text-[#5C605C] dark:text-[#9CA39D] truncate">
              <?= e($user['email']) ?> • <span data-languages="prof_joined">Joined</span> <?= e($joinedAt ?: '—') ?>
            </p>
            <?php if (!empty($langUsed)): ?>
              <div class="flex flex-wrap gap-1.5 pt-0.5">
                <?php foreach ($langUsed as $lc => $cnt): ?>
                  <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B] text-[#5C605C] dark:text-[#A3AAA4]">
                    <?= e($lc) ?>: <?= (int)$cnt ?>
                  </span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="w-full md:w-auto shrink-0 px-4 py-3.5 rounded-2xl bg-gradient-to-br from-orange-50 to-amber-50 dark:from-orange-950/40 dark:to-amber-950/30 border border-orange-200 dark:border-orange-800/70 space-y-2.5">
          <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-2">
              <i data-lucide="flame" class="w-5 h-5 text-orange-500"></i>
              <span class="font-mono text-base font-extrabold text-orange-900 dark:text-orange-200">
                <?= (int)$user['streak'] ?> <span data-languages="stat_days">days</span>
              </span>
            </div>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full <?= $practicedToday ? 'bg-emerald-500/20 text-[#15803D] dark:text-emerald-300' : 'bg-amber-500/20 text-amber-800 dark:text-amber-300' ?>"
                  data-languages="<?= $practicedToday ? 'prof_streak_done' : 'prof_streak_todo' ?>">
              <?= $practicedToday ? 'Practiced today' : 'Practice today!' ?>
            </span>
          </div>
          <div class="flex items-center justify-between gap-1.5">
            <?php foreach ($weekDots as $dot): ?>
              <span data-day-num="<?= $dot['day_num'] ?>" title="<?= $dot['date_str'] ?>"
                    class="w-7 h-7 rounded-lg font-mono text-[10px] font-bold flex items-center justify-center <?= $dot['active'] ? 'bg-orange-500 text-white shadow-sm' : ($dot['today'] ? 'border border-orange-400 text-orange-600 dark:text-orange-300' : 'bg-white/70 dark:bg-[#151816]/70 text-[#8A8E8A]') ?>">
                <?= $dot['label_pl'] ?>
              </span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- XP Progress Bar + Stats -->
      <div class="pt-5 border-t border-[#EFECE4] dark:border-[#232624] grid sm:grid-cols-12 gap-5 items-center">
        <div class="sm:col-span-7 space-y-2">
          <div class="flex items-center justify-between text-xs font-mono">
            <span class="font-bold text-indigo-600 dark:text-indigo-400"><?= $xp ?> XP total</span>
            <span class="text-[#5C605C] dark:text-[#9CA39D]"><?= $xpInLevel ?> / 100 XP <span data-languages="prof_to_next">to Lv.</span><?= $level + 1 ?></span>
          </div>
          <div class="w-full h-2.5 bg-[#EFECE4] dark:bg-[#252926] rounded-full overflow-hidden">
            <div class="h-full bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-400 rounded-full transition-all duration-500" style="width: <?= $xpInLevel ?>%"></div>
          </div>
        </div>

        <div class="sm:col-span-5 grid grid-cols-3 gap-2 text-center">
          <div class="p-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
            <div class="font-mono text-sm sm:text-base font-extrabold"><?= $totalSessions ?> <span class="text-[10px] font-normal text-[#6B706B]">(<?= (int)round($totalSec / 60) ?>m)</span></div>
            <div class="text-[10px] text-[#5C605C] dark:text-[#9CA39D]" data-languages="prof_sessions">Sessions</div>
          </div>
          <div class="p-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
            <div class="font-mono text-sm sm:text-base font-extrabold text-amber-600 dark:text-amber-400"><?= $bestScore ?>%</div>
            <div class="text-[10px] text-[#5C605C] dark:text-[#9CA39D]" data-languages="prof_best">Best Score</div>
          </div>
          <div class="p-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
            <div class="font-mono text-sm sm:text-base font-extrabold text-[#15803D] dark:text-emerald-400"><?= $masteredGaps ?></div>
            <div class="text-[10px] text-[#5C605C] dark:text-[#9CA39D]" data-languages="mastered_word">Mastered</div>
          </div>
        </div>
      </div>
    </section>

    <!-- 8 COLORFUL MILESTONES -->
    <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 sm:p-6 space-y-4">
      <div class="flex items-center justify-between">
        <h2 class="text-sm font-bold uppercase tracking-wider text-[#5C605C] dark:text-[#9CA39D]" data-languages="prof_badges_title">Milestones & Achievements</h2>
        <span class="font-mono text-xs text-indigo-600 dark:text-indigo-400 font-bold">
          <?= count(array_filter($badges, fn($b) => $b['unlocked'])) ?> / <?= count($badges) ?>
        </span>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <?php foreach ($badges as $b): ?>
          <div class="p-3.5 rounded-xl border flex items-center gap-3 transition <?= $b['unlocked'] ? $b['cardCls'] : 'bg-[#FAF9F6] dark:bg-[#1B1F1C] border-[#E5E1D8] dark:border-[#2A2E2B] opacity-50 grayscale' ?>">
            <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 <?= $b['unlocked'] ? $b['iconCls'] : 'bg-[#EFECE4] dark:bg-[#252926] text-[#6B706B]' ?>">
              <i data-lucide="<?= e($b['icon']) ?>" class="w-4 h-4"></i>
            </span>
            <div class="min-w-0">
              <div class="text-xs font-bold truncate" data-languages="<?= e($b['key']) ?>"><?= e($b['title']) ?></div>
              <div class="text-[11px] text-[#5C605C] dark:text-[#9CA39D] truncate" data-languages="<?= e($b['key']) ?>_desc"><?= e($b['desc']) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- RECENT STUDY ACTIVITY -->
    <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 sm:p-6 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-bold uppercase tracking-wider text-[#5C605C] dark:text-[#9CA39D]" data-languages="prof_history_title">Recent Activity Log</h2>
        <a href="studio.php" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline" data-languages="btn_new_session">+ Start Practice Session</a>
      </div>
      <?php if (empty($allSessions)): ?>
        <p class="text-xs text-[#5C605C] dark:text-[#9CA39D]" data-languages="prof_history_empty">Complete your first session in Studio to see your history here.</p>
      <?php else: ?>
        <div class="divide-y divide-[#EFECE4] dark:divide-[#232624]">
          <?php foreach (array_slice($allSessions, 0, 5) as $s): ?>
            <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                  <span class="font-bold text-xs sm:text-sm truncate max-w-[180px] sm:max-w-none"><?= e($s['topic']) ?></span>
                  <span class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B] uppercase"><?= e($s['language'] ?? 'en') ?></span>
                  <span class="font-mono text-[10px] text-[#6B706B]"><?= e(substr((string)$s['created_at'], 0, 10)) ?></span>
                </div>
                <div class="text-[11px] text-[#5C605C] dark:text-[#9CA39D] mt-0.5 font-mono">
                  <?= e($s['mode']) ?> • <?= (int)$s['duration_sec'] ?>s • <?= (int)$s['hesitations_count'] ?> <span data-languages="freezes_word">freezes</span>
                </div>
              </div>
              <div class="flex items-center gap-3 shrink-0">
                <div class="w-20 h-1.5 bg-[#EFECE4] dark:bg-[#252926] rounded-full overflow-hidden hidden sm:block">
                  <div class="h-full <?= (int)$s['score'] >= 75 ? 'bg-[#15803D] dark:bg-emerald-400' : 'bg-amber-500' ?>" style="width: <?= (int)$s['score'] ?>%"></div>
                </div>
                <span class="font-mono text-xs font-extrabold <?= (int)$s['score'] >= 75 ? 'text-[#15803D] dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' ?>">
                  <?= (int)$s['score'] ?>%
                </span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- SETTINGS FORMS -->
    <div class="grid md:grid-cols-2 gap-6">
      <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 sm:p-6 flex flex-col justify-between space-y-4">
        <div class="space-y-4">
          <h2 class="text-base font-bold" data-languages="prof_info_title">Profile Details</h2>
          <form method="POST" autocomplete="off" class="space-y-4">
            <input type="hidden" name="action" value="update_name" />
            <div>
              <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1.5" data-languages="label_name">First name</label>
              <input type="text" name="name" value="<?= e($user['name']) ?>" required minlength="2" <?= $isDemo ? 'disabled' : '' ?>
                     class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm outline-none disabled:opacity-50" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1.5" data-languages="label_email">Email address</label>
              <input type="email" value="<?= e($user['email']) ?>" disabled
                     class="w-full px-3.5 py-2.5 rounded-xl bg-[#F0EDE5] dark:bg-[#111312] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm text-[#6B706B] outline-none" />
            </div>
            <button type="submit" <?= $isDemo ? 'disabled' : '' ?> data-languages="prof_save"
                    class="w-full py-2.5 rounded-xl bg-[#161816] dark:bg-[#F3F4F2] text-[#F6F4EF] dark:text-[#0D0F0E] font-bold text-xs transition disabled:opacity-40">
              Save Name
            </button>
          </form>
        </div>

        <a href="profile.php?export=1"
           class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#DCD7CD] dark:border-[#2F3531] hover:border-[#161816] dark:hover:border-white text-xs font-bold transition">
          <i data-lucide="download" class="w-4 h-4 text-sky-600 dark:text-sky-400"></i>
          <span data-languages="prof_export">Export My Data (.json)</span>
        </a>
      </section>

      <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 sm:p-6 space-y-4">
        <h2 class="text-base font-bold" data-languages="prof_pass_title">Change Password</h2>
        <form method="POST" autocomplete="off" class="space-y-3">
          <input type="hidden" name="action" value="change_password" />
          <div>
            <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1" data-languages="prof_curr_pass">Current password</label>
            <input type="password" name="current_password" required autocomplete="current-password" <?= $isDemo ? 'disabled' : '' ?> placeholder="••••••••"
                   class="w-full px-3.5 py-2 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm outline-none disabled:opacity-50" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1" data-languages="prof_new_pass">New password</label>
            <input type="password" name="new_password" required minlength="6" autocomplete="new-password" <?= $isDemo ? 'disabled' : '' ?> placeholder="Min. 6 characters"
                   class="w-full px-3.5 py-2 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm outline-none disabled:opacity-50" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1" data-languages="prof_conf_pass">Confirm new password</label>
            <input type="password" name="confirm_password" required minlength="6" autocomplete="new-password" <?= $isDemo ? 'disabled' : '' ?> placeholder="••••••••"
                   class="w-full px-3.5 py-2 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm outline-none disabled:opacity-50" />
          </div>
          <button type="submit" <?= $isDemo ? 'disabled' : '' ?> data-languages="prof_change_pass"
                  class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 text-white font-bold text-xs transition disabled:opacity-40">
            Update Password
          </button>
        </form>
      </section>
    </div>

    <details class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926]">
      <summary class="cursor-pointer px-5 sm:px-6 py-4 text-xs font-bold text-rose-600 dark:text-rose-400 flex items-center justify-between">
        <span class="inline-flex items-center gap-2">
          <i data-lucide="trash-2" class="w-4 h-4"></i>
          <span data-languages="prof_danger_title">Delete Account</span>
        </span>
        <i data-lucide="chevron-down" class="w-4 h-4"></i>
      </summary>
      <div class="px-5 sm:px-6 pb-6 pt-2 border-t border-[#EFECE4] dark:border-[#232624] space-y-3">
        <p class="text-xs text-[#5C605C] dark:text-[#A3AAA4]" data-languages="prof_danger_desc">
          Permanently delete your account, all saved sessions, and Gap Vault history. This cannot be undone.
        </p>
        <form method="POST" autocomplete="off" onsubmit="return confirm('Are you sure you want to permanently delete your account?');" class="flex flex-col sm:flex-row gap-3">
          <input type="hidden" name="action" value="delete_account" />
          <input type="password" name="delete_password" required autocomplete="new-password" <?= $isDemo ? 'disabled' : '' ?> data-languages-ph="prof_del_confirm"
                 placeholder="Enter current password to confirm..."
                 class="flex-1 px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-rose-200 dark:border-rose-900/60 text-xs outline-none disabled:opacity-50" />
          <button type="submit" <?= $isDemo ? 'disabled' : '' ?> data-languages="prof_del_btn"
                  class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition disabled:opacity-40">
            Delete My Account
          </button>
        </form>
      </div>
    </details>

  </main>

  <!-- Mobile-Safe Toast Container (max-w-[calc(100vw-2rem)] prevents any horizontal overflow!) -->
  <div id="toastStack" class="fixed bottom-4 right-4 z-50 space-y-2 max-w-[calc(100vw-2rem)] sm:max-w-xs w-full pointer-events-none"></div>

  <script>
    lucide.createIcons();

    const USER_KEY = 'eym_badges_user_<?= (int)$user['id'] ?>';
    const badgesState = <?= json_encode(array_map(fn($b) => ['id' => $b['id'], 'key' => $b['key'], 'title' => $b['title'], 'icon' => $b['icon'], 'iconCls' => $b['iconCls'], 'unlocked' => $b['unlocked']], $badges)) ?>;

    function checkAchievementToasts() {
      let seen = [];
      try { seen = JSON.parse(localStorage.getItem(USER_KEY) || '[]'); } catch (e) {}
      const newlyUnlocked = badgesState.filter(b => b.unlocked && !seen.includes(b.id));

      if (newlyUnlocked.length > 0) {
        const dict = (typeof TRANSLATIONS !== 'undefined' && TRANSLATIONS[getCurrentLang()]) || TRANSLATIONS.en;
        newlyUnlocked.forEach((b, idx) => {
          setTimeout(() => {
            const stack = document.getElementById('toastStack');
            const toast = document.createElement('div');
            toast.className = 'pointer-events-auto rounded-2xl bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2F3531] p-3 sm:p-3.5 shadow-xl flex items-center gap-2.5 sm:gap-3 transform transition-all duration-300 translate-y-4 opacity-0';
            toast.innerHTML = `
              <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center shrink-0 ${b.iconCls}">
                <i data-lucide="${b.icon}" class="w-4 h-4"></i>
              </span>
              <div class="min-w-0 flex-1">
                <div class="text-[10px] font-mono font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">${dict.toast_unlocked || 'Milestone Unlocked!'}</div>
                <div class="text-xs font-extrabold truncate">${dict[b.key] || b.title}</div>
              </div>
            `;
            stack.appendChild(toast);
            lucide.createIcons();
            requestAnimationFrame(() => toast.classList.remove('translate-y-4', 'opacity-0'));
            setTimeout(() => {
              toast.classList.add('opacity-0', 'translate-y-2');
              setTimeout(() => toast.remove(), 350);
            }, 4200);
          }, idx * 550);
          seen.push(b.id);
        });
        localStorage.setItem(USER_KEY, JSON.stringify(seen));
      }
    }

    document.addEventListener('DOMContentLoaded', checkAchievementToasts);
  </script>
</body>
</html>