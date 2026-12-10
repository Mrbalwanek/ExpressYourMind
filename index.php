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
  <title>ExpressYourMind — Calm Oral & Exam Confidence</title>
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
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="assets/js/languages.js" defer></script>
</head>
<body class="bg-[#F6F4EF] text-[#161816] font-sans min-h-screen flex flex-col antialiased">

  <!-- Navbar -->
  <header class="border-b border-[#E5E1D8] bg-[#F6F4EF]/90 backdrop-blur sticky top-0 z-20">
    <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
      <a href="index.php" class="flex items-center gap-2.5 font-bold text-lg tracking-tight text-[#161816]">
        <span class="w-8 h-8 rounded-lg bg-[#161816] text-[#F6F4EF] flex items-center justify-center">
          <i data-lucide="mic" class="w-4 h-4"></i>
        </span>
        <span>ExpressYourMind<span class="text-[#15803D]">.</span></span>
      </a>

      <div class="flex items-center gap-1 bg-white border border-[#E5E1D8] rounded-lg p-1">
        <button type="button" data-lang-btn="en" onclick="setLanguage('en')">EN</button>
        <button type="button" data-lang-btn="pl" onclick="setLanguage('pl')">PL</button>
        <button type="button" data-lang-btn="es" onclick="setLanguage('es')">ES</button>
        <button type="button" data-lang-btn="de" onclick="setLanguage('de')">DE</button>
      </div>
    </div>
  </header>

  <!-- Main Layout -->
  <main class="flex-1 max-w-6xl w-full mx-auto px-6 py-12 lg:py-16 grid lg:grid-cols-12 gap-12 items-center">

    <!-- Left Editorial Column -->
    <section class="lg:col-span-7 space-y-7">
      <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-[#15803D] text-xs font-semibold">
        <span class="w-1.5 h-1.5 rounded-full bg-[#15803D]"></span>
        <span data-languages="badge_wellbeing">Student Wellbeing & Oral Confidence</span>
      </div>

      <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.12] text-[#161816]">
        <span data-languages="hero_title_1">Turn exam anxiety into</span><br />
        <span class="text-[#15803D]" data-languages="hero_title_2">calm, spoken clarity.</span>
      </h1>

      <p class="text-[#4B4F4B] text-base sm:text-lg leading-relaxed max-w-xl" data-languages="hero_sub">
        Explain any school topic out loud or in writing before your test. We track stress pauses in real time, guide a 15s breathing reset when you freeze, and save only what you missed.
      </p>

      <!-- Demo CTA -->
      <div class="pt-1 flex flex-col sm:flex-row sm:items-center gap-4">
        <form method="POST">
          <input type="hidden" name="action" value="demo" />
          <button type="submit"
                  class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-xl bg-[#161816] hover:bg-[#2A2D2A] text-[#F6F4EF] font-semibold text-sm transition shadow-sm">
            <i data-lucide="play" class="w-4 h-4 text-emerald-400"></i>
            <span data-languages="demo_btn">Try Instant Demo</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </button>
        </form>
        <p class="text-xs text-[#6B706B] max-w-xs" data-languages="demo_hint">
          No sign-up needed. Opens a pre-filled student profile.
        </p>
      </div>

      <!-- Clean Numbered Process Strip -->
      <div class="pt-6 border-t border-[#E5E1D8] grid sm:grid-cols-3 gap-6">
        <div class="space-y-1.5">
          <div class="font-mono text-xs font-bold text-[#15803D]">01 / INPUT</div>
          <h3 class="font-bold text-sm text-[#161816]" data-languages="step_1_title">Explain your way</h3>
          <p class="text-xs text-[#5C605C] leading-relaxed" data-languages="step_1_desc">Speak into your mic or type under realistic exam pacing.</p>
        </div>
        <div class="space-y-1.5">
          <div class="font-mono text-xs font-bold text-[#B45309]">02 / CALM</div>
          <h3 class="font-bold text-sm text-[#161816]" data-languages="step_2_title">Break the freeze</h3>
          <p class="text-xs text-[#5C605C] leading-relaxed" data-languages="step_2_desc">Long silence or nervous erasing triggers a 15s 4-4-4 breathing reset.</p>
        </div>
        <div class="space-y-1.5">
          <div class="font-mono text-xs font-bold text-[#161816]">03 / RETAIN</div>
          <h3 class="font-bold text-sm text-[#161816]" data-languages="step_3_title">Close the gaps</h3>
          <p class="text-xs text-[#5C605C] leading-relaxed" data-languages="step_3_desc">Get an instant breakdown of nailed points vs. missing exam concepts.</p>
        </div>
      </div>
    </section>

    <!-- Right Auth Card -->
    <section class="lg:col-span-5">
      <div class="rounded-2xl bg-white border border-[#E5E1D8] p-7 shadow-sm">
        <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-[#F6F4EF] border border-[#E5E1D8] mb-6">
          <button type="button" onclick="switchAuthTab('login')" id="tabBtnLogin"
                  class="py-2 rounded-lg text-xs font-bold transition <?= $activeTab === 'login' ? 'bg-white text-[#161816] shadow-sm' : 'text-[#5C605C]' ?>"
                  data-languages="tab_login">Sign In</button>
          <button type="button" onclick="switchAuthTab('register')" id="tabBtnRegister"
                  class="py-2 rounded-lg text-xs font-bold transition <?= $activeTab === 'register' ? 'bg-white text-[#161816] shadow-sm' : 'text-[#5C605C]' ?>"
                  data-languages="tab_register">Create Account</button>
        </div>

        <?php if ($error): ?>
          <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium">
            <?= e($error) ?>
          </div>
        <?php endif; ?>

        <form method="POST" id="formLogin" class="space-y-4 <?= $activeTab === 'login' ? '' : 'hidden' ?>">
          <input type="hidden" name="action" value="login" />
          <div>
            <label class="block text-xs font-semibold text-[#3F433F] mb-1.5" data-languages="label_email">Email address</label>
            <input type="email" name="email" required placeholder="student@school.edu"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] border border-[#DCD7CD] text-sm text-[#161816] focus:border-[#161816] focus:bg-white outline-none transition" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#3F433F] mb-1.5" data-languages="label_password">Password</label>
            <input type="password" name="password" required placeholder="••••••••"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] border border-[#DCD7CD] text-sm text-[#161816] focus:border-[#161816] focus:bg-white outline-none transition" />
          </div>
          <button type="submit" data-languages="btn_login"
                  class="w-full py-3 rounded-xl bg-[#15803D] hover:bg-[#166534] text-white font-semibold text-sm transition">
            Sign In
          </button>
        </form>

        <form method="POST" id="formRegister" class="space-y-4 <?= $activeTab === 'register' ? '' : 'hidden' ?>">
          <input type="hidden" name="action" value="register" />
          <div>
            <label class="block text-xs font-semibold text-[#3F433F] mb-1.5" data-languages="label_name">First name</label>
            <input type="text" name="name" required placeholder="Jakub"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] border border-[#DCD7CD] text-sm text-[#161816] focus:border-[#161816] focus:bg-white outline-none transition" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#3F433F] mb-1.5" data-languages="label_email">Email address</label>
            <input type="email" name="email" required placeholder="student@school.edu"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] border border-[#DCD7CD] text-sm text-[#161816] focus:border-[#161816] focus:bg-white outline-none transition" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#3F433F] mb-1.5" data-languages="label_password">Password</label>
            <input type="password" name="password" required minlength="6" placeholder="Min. 6 characters"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] border border-[#DCD7CD] text-sm text-[#161816] focus:border-[#161816] focus:bg-white outline-none transition" />
          </div>
          <button type="submit" data-languages="btn_register"
                  class="w-full py-3 rounded-xl bg-[#15803D] hover:bg-[#166534] text-white font-semibold text-sm transition">
            Create Free Account
          </button>
        </form>
      </div>
    </section>

  </main>

  <script>
    lucide.createIcons();
    function switchAuthTab(tab) {
      const isLogin = tab === 'login';
      document.getElementById('formLogin').classList.toggle('hidden', !isLogin);
      document.getElementById('formRegister').classList.toggle('hidden', isLogin);
      document.getElementById('tabBtnLogin').className = isLogin
        ? 'py-2 rounded-lg text-xs font-bold transition bg-white text-[#161816] shadow-sm'
        : 'py-2 rounded-lg text-xs font-bold transition text-[#5C605C]';
      document.getElementById('tabBtnRegister').className = !isLogin
        ? 'py-2 rounded-lg text-xs font-bold transition bg-white text-[#161816] shadow-sm'
        : 'py-2 rounded-lg text-xs font-bold transition text-[#5C605C]';
    }
  </script>
</body>
</html>