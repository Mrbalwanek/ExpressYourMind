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
        $err = 'Demo profile is read-only. Create your own account to edit or delete it.';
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

$statsStmt = $pdo->prepare('SELECT COUNT(*) AS cnt, COALESCE(SUM(duration_sec), 0) AS total_sec FROM sessions WHERE user_id = ?');
$statsStmt->execute([$user['id']]);
$stats = $statsStmt->fetch();

$joinedStmt = $pdo->prepare('SELECT created_at FROM users WHERE id = ? LIMIT 1');
$joinedStmt->execute([$user['id']]);
$joinedAt = substr((string)$joinedStmt->fetchColumn(), 0, 10);
$level = max(1, (int)floor($user['xp'] / 100) + 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profile & Settings — ExpressYourMind</title>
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
  <script src="assets/js/theme.js?v=14" defer></script>
  <script src="assets/js/languages.js?v=14" defer></script>
</head>
<body class="bg-[#F6F4EF] dark:bg-[#0D0F0E] text-[#161816] dark:text-[#F3F4F2] font-sans min-h-screen flex flex-col antialiased transition-colors duration-200">

  <header class="border-b border-[#E5E1D8] dark:border-[#232624] bg-[#F6F4EF]/95 dark:bg-[#0D0F0E]/95 backdrop-blur sticky top-0 z-20">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-2.5 min-h-16 flex flex-wrap items-center justify-between gap-2.5">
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

  <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-8 space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" data-languages="prof_title">Account & Profile</h1>
        <p class="text-sm text-[#5C605C] dark:text-[#9CA39D] mt-1" data-languages="prof_sub">Manage your display name, security, and exported study data.</p>
      </div>
      <a href="profile.php?export=1"
         class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-[#151816] border border-[#DCD7CD] dark:border-[#2A2E2B] hover:border-[#161816] dark:hover:border-white text-xs font-bold transition">
        <i data-lucide="download" class="w-4 h-4 text-[#15803D] dark:text-emerald-400"></i>
        <span data-languages="prof_export">Export My Data (.json)</span>
      </a>
    </div>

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

    <!-- Account Summary Strip -->
    <div class="grid grid-cols-3 gap-3 sm:gap-4">
      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-4">
        <div class="text-[11px] font-semibold text-[#5C605C] dark:text-[#9CA39D]" data-languages="prof_joined">Joined</div>
        <div class="font-mono text-sm sm:text-base font-bold mt-1"><?= e($joinedAt ?: '—') ?></div>
      </div>
      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-4">
        <div class="text-[11px] font-semibold text-[#5C605C] dark:text-[#9CA39D]" data-languages="prof_sessions">Total Sessions</div>
        <div class="font-mono text-sm sm:text-base font-bold mt-1"><?= (int)$stats['cnt'] ?> (<?= (int)round($stats['total_sec'] / 60) ?>m)</div>
      </div>
      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-4">
        <div class="text-[11px] font-semibold text-[#5C605C] dark:text-[#9CA39D]">Level & XP</div>
        <div class="font-mono text-sm sm:text-base font-bold text-[#15803D] dark:text-emerald-400 mt-1">Lv.<?= $level ?> • <?= (int)$user['xp'] ?> XP</div>
      </div>
    </div>

    <div class="grid md:grid-cols-2 gap-6">

      <!-- Update Name -->
      <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6 space-y-4">
        <h2 class="text-base font-bold" data-languages="prof_info_title">Profile Details</h2>
        <form method="POST" class="space-y-4">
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

      <!-- Change Password -->
      <section class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6 space-y-4">
        <h2 class="text-base font-bold" data-languages="prof_pass_title">Change Password</h2>
        <form method="POST" class="space-y-3">
          <input type="hidden" name="action" value="change_password" />
          <div>
            <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1" data-languages="prof_curr_pass">Current password</label>
            <input type="password" name="current_password" required <?= $isDemo ? 'disabled' : '' ?> placeholder="••••••••"
                   class="w-full px-3.5 py-2 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm outline-none disabled:opacity-50" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1" data-languages="prof_new_pass">New password</label>
            <input type="password" name="new_password" required minlength="6" <?= $isDemo ? 'disabled' : '' ?> placeholder="Min. 6 characters"
                   class="w-full px-3.5 py-2 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm outline-none disabled:opacity-50" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1" data-languages="prof_conf_pass">Confirm new password</label>
            <input type="password" name="confirm_password" required minlength="6" <?= $isDemo ? 'disabled' : '' ?> placeholder="••••••••"
                   class="w-full px-3.5 py-2 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm outline-none disabled:opacity-50" />
          </div>
          <button type="submit" <?= $isDemo ? 'disabled' : '' ?> data-languages="prof_change_pass"
                  class="w-full py-2.5 rounded-xl bg-[#15803D] hover:bg-[#166534] dark:bg-emerald-500 text-white dark:text-[#0D0F0E] font-bold text-xs transition disabled:opacity-40">
            Update Password
          </button>
        </form>
      </section>

    </div>

    <!-- Danger Zone: Delete Account -->
    <section class="rounded-2xl bg-rose-50/50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900/60 p-6 space-y-3">
      <h2 class="text-base font-bold text-rose-700 dark:text-rose-400" data-languages="prof_danger_title">Delete Account</h2>
      <p class="text-xs text-[#5C605C] dark:text-[#A3AAA4]" data-languages="prof_danger_desc">
        Permanently delete your account, all saved sessions, and Gap Vault history. This cannot be undone.
      </p>
      <form method="POST" onsubmit="return confirm('Are you sure you want to permanently delete your account?');" class="flex flex-col sm:flex-row gap-3 pt-1">
        <input type="hidden" name="action" value="delete_account" />
        <input type="password" name="delete_password" required <?= $isDemo ? 'disabled' : '' ?> data-languages-ph="prof_del_confirm"
               placeholder="Enter current password to confirm..."
               class="flex-1 px-3.5 py-2.5 rounded-xl bg-white dark:bg-[#0D0F0E] border border-rose-200 dark:border-rose-800 text-xs outline-none disabled:opacity-50" />
        <button type="submit" <?= $isDemo ? 'disabled' : '' ?> data-languages="prof_del_btn"
                class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition disabled:opacity-40">
          Delete My Account
        </button>
      </form>
    </section>

  </main>

  <script>
    lucide.createIcons();
  </script>
</body>
</html>