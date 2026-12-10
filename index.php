<?php
require_once __DIR__ . '/includes/auth.php';

if (currentUser()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$activeTab = 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'demo') {
        if (loginDemoUser()) {
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Demo account not found. Please import sql/schema.sql first.';
    } elseif ($action === 'login') {
        $activeTab = 'login';
        $res = loginUser($_POST['email'] ?? '', $_POST['password'] ?? '');
        if ($res['ok']) {
            header('Location: dashboard.php');
            exit;
        }
        $error = $res['error'];
    } elseif ($action === 'register') {
        $activeTab = 'register';
        $res = registerUser($_POST['name'] ?? '', $_POST['email'] ?? '', $_POST['password'] ?? '');
        if ($res['ok']) {
            header('Location: dashboard.php');
            exit;
        }
        $error = $res['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ExpressYourMind — Beat Exam Anxiety & Speak With Confidence</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="assets/js/languages.js" defer></script>
</head>
<body class="bg-[#070b14] text-slate-100 min-h-screen flex flex-col selection:bg-cyan-500 selection:text-slate-950">

  <div class="fixed inset-0 pointer-events-none overflow-hidden">
    <div class="absolute -top-40 -left-20 w-96 h-96 bg-cyan-500/10 rounded-full blur-3xl"></div>
    <div class="absolute top-1/3 -right-20 w-96 h-96 bg-indigo-500/10 rounded-full blur-3xl"></div>
  </div>

  <header class="relative z-10 border-b border-slate-800/80 bg-[#0b1120]/80 backdrop-blur">
    <div class="max-w-6xl mx-auto px-5 h-16 flex items-center justify-between">
      <a href="index.php" class="flex items-center gap-2.5 font-bold text-lg tracking-tight">
        <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-cyan-400 to-indigo-500 flex items-center justify-center text-slate-950 shadow-lg shadow-cyan-500/20">🎙</span>
        <span>Express<span class="text-cyan-400">YourMind</span></span>
      </a>

      <div class="flex items-center gap-1 bg-slate-900/90 border border-slate-800 rounded-lg p-1">
        <button type="button" data-lang-btn="en" onclick="setLanguage('en')">EN</button>
        <button type="button" data-lang-btn="pl" onclick="setLanguage('pl')">PL</button>
        <button type="button" data-lang-btn="es" onclick="setLanguage('es')">ES</button>
        <button type="button" data-lang-btn="de" onclick="setLanguage('de')">DE</button>
      </div>
    </div>
  </header>

  <main class="relative z-10 flex-1 max-w-6xl w-full mx-auto px-5 py-12 lg:py-16 grid lg:grid-cols-12 gap-10 items-center">

    <section class="lg:col-span-7 space-y-6">
      <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-cyan-500/10 border border-cyan-500/30 text-cyan-300 text-xs font-semibold">
        <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
        <span data-languages="badge_wellbeing">Student Wellbeing & Oral Confidence Trainer</span>
      </div>

      <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight leading-tight">
        <span data-languages="hero_title_1">Turn Exam Anxiety Into</span><br />
        <span class="bg-gradient-to-r from-cyan-400 via-sky-300 to-indigo-400 bg-clip-text text-transparent" data-languages="hero_title_2">Spoken Confidence.</span>
      </h1>

      <p class="text-slate-300 text-base sm:text-lg leading-relaxed max-w-xl" data-languages="hero_sub">
        Practice explaining any topic out loud or by typing before oral exams and tests. Detect stress freezes in real time, calm down with a 15s Panic Reset, and turn weak spots into mastery.
      </p>

      <div class="pt-2">
        <form method="POST" class="inline-block w-full sm:w-auto">
          <input type="hidden" name="action" value="demo" />
          <button type="submit" data-languages="demo_btn"
                  class="w-full sm:w-auto px-6 py-3.5 rounded-xl bg-gradient-to-r from-cyan-400 to-indigo-500 hover:from-cyan-300 hover:to-indigo-400 text-slate-950 font-bold text-sm shadow-xl shadow-cyan-500/20 transition transform hover:-translate-y-0.5">
            ⚡ Try Instant Demo (No Sign-Up)
          </button>
        </form>
        <p class="text-xs text-slate-400 mt-2.5" data-languages="demo_hint">
          Instant access with sample progress, Confidence Curve & Gap Vault.
        </p>
      </div>

      <!-- 3 Feature Cards -->
      <div class="grid sm:grid-cols-3 gap-3.5 pt-4">
        <div class="p-4 rounded-xl bg-[#0f172a]/80 border border-slate-800">
          <div class="text-xl mb-1.5">🧠</div>
          <h3 class="font-semibold text-sm text-white mb-1" data-languages="feat_1_title">Freeze & Stress Detector</h3>
          <p class="text-xs text-slate-400 leading-relaxed" data-languages="feat_1_desc">Detects long silences or nervous erasing while you answer under pressure.</p>
        </div>
        <div class="p-4 rounded-xl bg-[#0f172a]/80 border border-slate-800">
          <div class="text-xl mb-1.5">🌬️</div>
          <h3 class="font-semibold text-sm text-white mb-1" data-languages="feat_2_title">15s Panic Breathing Reset</h3>
          <p class="text-xs text-slate-400 leading-relaxed" data-languages="feat_2_desc">When your mind goes blank, pause with 4-4-4 breathing and a keyword nudge.</p>
        </div>
        <div class="p-4 rounded-xl bg-[#0f172a]/80 border border-slate-800">
          <div class="text-xl mb-1.5">🎯</div>
          <h3 class="font-semibold text-sm text-white mb-1" data-languages="feat_3_title">AI Diagnosis & Gap Vault</h3>
          <p class="text-xs text-slate-400 leading-relaxed" data-languages="feat_3_desc">See what you nailed, what was unclear, and save missing concepts to review.</p>
        </div>
      </div>
    </section>

    <section class="lg:col-span-5">
      <div class="rounded-2xl bg-[#0f172a]/90 border border-slate-800 p-6 sm:p-7 shadow-2xl">
        <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-900 border border-slate-800 mb-6">
          <button type="button" onclick="switchAuthTab('login')" id="tabBtnLogin"
                  class="py-2 rounded-lg text-xs font-bold transition <?= $activeTab === 'login' ? 'bg-slate-800 text-white' : 'text-slate-400' ?>"
                  data-languages="tab_login">Sign In</button>
          <button type="button" onclick="switchAuthTab('register')" id="tabBtnRegister"
                  class="py-2 rounded-lg text-xs font-bold transition <?= $activeTab === 'register' ? 'bg-slate-800 text-white' : 'text-slate-400' ?>"
                  data-languages="tab_register">Create Account</button>
        </div>

        <?php if ($error): ?>
          <div class="mb-4 p-3 rounded-lg bg-red-500/15 border border-red-500/40 text-red-200 text-xs">
            <?= e($error) ?>
          </div>
        <?php endif; ?>

        <form method="POST" id="formLogin" class="space-y-4 <?= $activeTab === 'login' ? '' : 'hidden' ?>">
          <input type="hidden" name="action" value="login" />
          <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5" data-languages="label_email">Email</label>
            <input type="email" name="email" required placeholder="student@school.edu"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white focus:border-cyan-400 outline-none" />
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5" data-languages="label_password">Password</label>
            <input type="password" name="password" required placeholder="••••••••"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white focus:border-cyan-400 outline-none" />
          </div>
          <button type="submit" data-languages="btn_login"
                  class="w-full py-3 rounded-xl bg-slate-100 hover:bg-white text-slate-950 font-bold text-sm transition">
            Sign In
          </button>
        </form>

        <form method="POST" id="formRegister" class="space-y-4 <?= $activeTab === 'register' ? '' : 'hidden' ?>">
          <input type="hidden" name="action" value="register" />
          <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5" data-languages="label_name">Your Name</label>
            <input type="text" name="name" required placeholder="Jakub"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white focus:border-cyan-400 outline-none" />
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5" data-languages="label_email">Email</label>
            <input type="email" name="email" required placeholder="student@school.edu"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white focus:border-cyan-400 outline-none" />
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5" data-languages="label_password">Password</label>
            <input type="password" name="password" required minlength="6" placeholder="Min. 6 characters"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white focus:border-cyan-400 outline-none" />
          </div>
          <button type="submit" data-languages="btn_register"
                  class="w-full py-3 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-bold text-sm transition">
            Create Free Account
          </button>
        </form>
      </div>
    </section>

  </main>

  <script>
    function switchAuthTab(tab) {
      const isLogin = tab === 'login';
      document.getElementById('formLogin').classList.toggle('hidden', !isLogin);
      document.getElementById('formRegister').classList.toggle('hidden', isLogin);
      document.getElementById('tabBtnLogin').className = isLogin
        ? 'py-2 rounded-lg text-xs font-bold transition bg-slate-800 text-white'
        : 'py-2 rounded-lg text-xs font-bold transition text-slate-400';
      document.getElementById('tabBtnRegister').className = !isLogin
        ? 'py-2 rounded-lg text-xs font-bold transition bg-slate-800 text-white'
        : 'py-2 rounded-lg text-xs font-bold transition text-slate-400';
    }
  </script>
</body>
</html>