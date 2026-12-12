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

$statsStmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(duration_sec), 0) AS total_sec, COALESCE(MAX(score), 0) AS best_score, SUM(CASE WHEN pressure_mode = 'exam' OR panic_resets_used > 0 THEN 1 ELSE 0 END) AS calm_runs FROM sessions WHERE user_id = ?");
$statsStmt->execute([$user['id']]);
$stats = $statsStmt->fetch();

$mastStmt = $pdo->prepare("SELECT COUNT(*) FROM knowledge_gaps WHERE user_id = ? AND status = 'mastered'");
$mastStmt->execute([$user['id']]);
$masteredGaps = (int)$mastStmt->fetchColumn();

$totalSessions = (int)$stats['cnt'];
$totalSec = (int)$stats['total_sec'];
$bestScore = (int)$stats['best_score'];
$calmRuns = (int)$stats['calm_runs'];
$xp = (int)$user['xp'];

if ($isDemo) {
    $xp += (int)($_SESSION['demo_xp_bonus'] ?? 0);
    if (!empty($_SESSION['demo_sessions'])) {
        foreach ($_SESSION['demo_sessions'] as $ds) {
            $totalSessions++;
            $totalSec += (int)$ds['duration_sec'];
            $bestScore = max($bestScore, (int)$ds['score']);
            if ($ds['pressure_mode'] === 'exam' || (int)$ds['panic_resets_used'] > 0) $calmRuns++;
        }
    }
    $masteredGaps += count($_SESSION['demo_closed_gaps'] ?? []);
}

$joinedStmt = $pdo->prepare('SELECT created_at FROM users WHERE id = ? LIMIT 1');
$joinedStmt->execute([$user['id']]);
$joinedAt = substr((string)$joinedStmt->fetchColumn(), 0, 10);

$level = max(1, (int)floor($xp / 100) + 1);
$xpInLevel = $xp % 100;
$xpToNext = 100 - $xpInLevel;
$initial = mb_strtoupper(mb_substr($user['name'], 0, 1));

$ranks = [
    1 => 'Quiet Starter',
    2 => 'Steady Voice',
    3 => 'Calm Speaker',
    4 => 'Exam Tactician',
    5 => 'Clarity Master'
];
$rankTitle = $ranks[min(5, $level)];

$badges = [
    ['icon' => 'mic', 'key' => 'badge_first', 'title' => 'First Voice', 'desc' => 'Complete 1 session', 'unlocked' => $totalSessions >= 1],
    ['icon' => 'wind', 'key' => 'badge_calm', 'title' => 'Calm Under Fire', 'desc' => 'Finish an Exam run or Reset', 'unlocked' => $calmRuns >= 1],
    ['icon' => 'check-circle-2', 'key' => 'badge_gap', 'title' => 'Gap Closer', 'desc' => 'Master 1 Gap Vault item', 'unlocked' => $masteredGaps >= 1],
    ['icon' => 'award', 'key' => 'badge_clarity', 'title' => 'Clarity 85%+', 'desc' => 'Score 85%+ on any topic', 'unlocked' => $bestScore >= 85],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profile & Progress — ExpressYourMind</title>
  <link rel="icon" type="image/svg+xml" href="assets/icon.svg" />
  <link rel="manifest" href="manifest.json" />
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
  <script src="assets/js/theme.js?v=15" defer></script>
  <script src="assets/js/languages.js?v=15" defer></script>
</head>
<body class="bg-[#F6F4EF] dark:bg-[#0D0F0E] text-[#161816] dark:text-[#F3F4F2] font-sans min-h-screen flex flex-col antialiased transition-colors duration-200">

  <header class="border-b border-[#E5E1D8] dark:border-[#232624] bg-[#F6F4EF]/95 dark:bg-[#0D0F0E]/95 backdrop-blur sticky top-0 z-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-2.5 min-h-16 flex flex-wrap items-center justify-between gap-2.5">
      <a href="dashboard.php" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#5C605C] dark:text-[#9CA39D] hover:text-[#161816] dark:hover:text-white transition">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span data-languages="st_back">Back to Dashboard</span>
      </a>

      <div class="flex items-center gap-2">
        <button type="button" onclick="toggleTheme()" title="Toggle dark/light mode"
                class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] flex items-center justify-center text-[#5C605C] dark:text-[#9CA39D] hover:text-[#161816] dark:hover:text-white transition">
          <i id="iconMoon" data-lucide="moon" class="w-3.5 h-3.5"></i>
          <i id="iconSun" data-lucide="sun" class="w-3.5 h-3.5 hidden"></i>
        </button>

        <div class="flex items-center gap-0.5 bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] rounded-lg p-0.5">
          <button type="button" data-lang-btn="en" onclick="setLanguage('en')">EN</button>
          <button type="button" data-lang-btn="pl" onclick="setLanguage('pl')">PL</button>
          <button type="button" data-lang-btn="es" onclick="setLanguage('es')">ES</button>
          <button type="button" data-lang-btn="de" onclick="setLanguage('de')">DE</button>
        </div>

        <a href="logout.php" data-languages="nav_logout"
           class="text-[11px] sm:text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D] hover:text-[#161816] dark:hover:text-white px-2.5 py-1 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] transition">
          Log out
        </a>
      </div>
    </div>
  </header>

  <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-8 space-y-6">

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

    <!-- HERO PROFILE SHOWCASE CARD (Avatar + Rank + XP Progress Bar + Streak) -->
    <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6 sm:p-7 space-y-6">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="flex items-center gap-4 sm:gap-5">
          <!-- Avatar with Level Badge -->
          <div class="relative shrink-0">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#161816] dark:bg-[#F3F4F2] text-[#F6F4EF] dark:text-[#0D0F0E] flex items-center justify-center font-extrabold text-2xl sm:text-3xl shadow-sm">
              <?= e($initial) ?>
            </div>
            <span class="absolute -bottom-2 -right-2 px-2 py-0.5 rounded-lg bg-[#15803D] dark:bg-emerald-500 text-white dark:text-[#0D0F0E] font-mono text-[11px] font-extrabold border-2 border-white dark:border-[#151816]">
              Lv.<?= $level ?>
            </span>
          </div>

          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight"><?= e($user['name']) ?></h1>
              <span class="text-[11px] font-mono font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-[#15803D] dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                <?= e($rankTitle) ?>
              </span>
            </div>
            <p class="text-xs text-[#5C605C] dark:text-[#9CA39D]">
              <?= e($user['email']) ?> • <span data-languages="prof_joined">Joined</span> <?= e($joinedAt ?: '—') ?>
            </p>
          </div>
        </div>

        <!-- Streak + Export -->
        <div class="flex flex-wrap items-center gap-3">
          <div class="flex items-center gap-2.5 px-4 py-2.5 rounded-xl bg-amber-50/80 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800">
            <i data-lucide="flame" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
            <div>
              <div class="font-mono text-sm font-extrabold text-amber-900 dark:text-amber-300">
                <?= (int)$user['streak'] ?> <span data-languages="stat_days">days</span>
              </div>
              <div class="text-[10px] font-semibold text-amber-700 dark:text-amber-400/80 uppercase tracking-wider">Streak</div>
            </div>
          </div>

          <a href="profile.php?export=1"
             class="inline-flex items-center gap-2 px-4 py-3 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#DCD7CD] dark:border-[#2F3531] hover:border-[#161816] dark:hover:border-white text-xs font-bold transition">
            <i data-lucide="download" class="w-4 h-4 text-[#15803D] dark:text-emerald-400"></i>
            <span data-languages="prof_export">Export My Data (.json)</span>
          </a>
        </div>
      </div>

      <!-- XP Progress Bar to Next Level + Quick Telemetry -->
      <div class="pt-5 border-t border-[#EFECE4] dark:border-[#232624] grid sm:grid-cols-12 gap-5 items-center">
        <div class="sm:col-span-7 space-y-2">
          <div class="flex items-center justify-between text-xs font-mono">
            <span class="font-bold text-[#15803D] dark:text-emerald-400"><?= $xp ?> XP total</span>
            <span class="text-[#5C605C] dark:text-[#9CA39D]"><?= $xpInLevel ?> / 100 XP <span data-languages="prof_to_next">to Lv.</span><?= $level + 1 ?></span>
          </div>
          <div class="w-full h-2.5 bg-[#EFECE4] dark:bg-[#252926] rounded-full overflow-hidden">
            <div class="h-full bg-gradient-to-r from-[#15803D] to-emerald-400 rounded-full transition-all duration-500" style="width: <?= $xpInLevel ?>%"></div>
          </div>
        </div>

        <div class="sm:col-span-5 grid grid-cols-3 gap-2 text-center">
          <div class="p-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
            <div class="font-mono text-base font-extrabold"><?= $totalSessions ?></div>
            <div class="text-[10px] text-[#5C605C] dark:text-[#9CA39D]" data-languages="prof_sessions">Sessions</div>
          </div>
          <div class="p-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
            <div class="font-mono text-base font-extrabold"><?= $bestScore ?>%</div>
            <div class="text-[10px] text-[#5C605C] dark:text-[#9CA39D]" data-languages="prof_best">Best Score</div>
          </div>
          <div class="p-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
            <div class="font-mono text-base font-extrabold text-[#15803D] dark:text-emerald-400"><?= $masteredGaps ?></div>
            <div class="text-[10px] text-[#5C605C] dark:text-[#9CA39D]" data-languages="mastered_word">Mastered</div>
          </div>
        </div>
      </div>
    </section>

    <!-- MILESTONES / BADGES STRIP -->
    <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6 space-y-4">
      <div class="flex items-center justify-between">
        <h2 class="text-sm font-bold uppercase tracking-wider text-[#5C605C] dark:text-[#9CA39D]" data-languages="prof_badges_title">Milestones</h2>
        <span class="font-mono text-xs text-[#15803D] dark:text-emerald-400 font-bold">
          <?= count(array_filter($badges, fn($b) => $b['unlocked'])) ?> / <?= count($badges) ?>
        </span>
      </div>
      <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <?php foreach ($badges as $b): ?>
          <div class="p-3.5 rounded-xl border flex items-center gap-3 <?= $b['unlocked'] ? 'bg-emerald-50/60 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800/70' : 'bg-[#FAF9F6] dark:bg-[#1B1F1C] border-[#E5E1D8] dark:border-[#2A2E2B] opacity-55' ?>">
            <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 <?= $b['unlocked'] ? 'bg-[#15803D] dark:bg-emerald-500 text-white dark:text-[#0D0F0E]' : 'bg-[#EFECE4] dark:bg-[#252926] text-[#6B706B]' ?>">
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

    <!-- SETTINGS FORMS (Aligned 2-Column Grid) -->
    <div class="grid md:grid-cols-2 gap-6">
      <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6 space-y-4">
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
      </section>

      <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6 space-y-4">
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
                  class="w-full py-2.5 rounded-xl bg-[#15803D] hover:bg-[#166534] dark:bg-emerald-500 text-white dark:text-[#0D0F0E] font-bold text-xs transition disabled:opacity-40">
            Update Password
          </button>
        </form>
      </section>
    </div>

    <!-- Clean Collapsible Danger Zone (calm & tucked away!) -->
    <details class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926]">
      <summary class="cursor-pointer px-6 py-4 text-xs font-bold text-rose-600 dark:text-rose-400 flex items-center justify-between">
        <span class="inline-flex items-center gap-2">
          <i data-lucide="trash-2" class="w-4 h-4"></i>
          <span data-languages="prof_danger_title">Delete Account</span>
        </span>
        <i data-lucide="chevron-down" class="w-4 h-4"></i>
      </summary>
      <div class="px-6 pb-6 pt-2 border-t border-[#EFECE4] dark:border-[#232624] space-y-3">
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

  <script>
    lucide.createIcons();
  </script>
</body>
</html>