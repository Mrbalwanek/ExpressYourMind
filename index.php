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
  <script src="assets/js/theme.js?v=20" defer></script>
  <script src="assets/js/languages.js?v=20" defer></script>
  <style>
    @keyframes wavePulse {
      0%, 100% { transform: scaleY(0.35); }
      50% { transform: scaleY(1); }
    }
    .wave-bar { animation: wavePulse 1.1s ease-in-out infinite; transform-origin: center; }
    @keyframes breatheRing {
      0%, 100% { transform: scale(0.92); opacity: 0.7; }
      50% { transform: scale(1.12); opacity: 1; }
    }
    .breathe-active { animation: breatheRing 4s ease-in-out infinite; }
  </style>
</head>
<body class="bg-[#F6F4EF] dark:bg-[#0D0F0E] text-[#161816] dark:text-[#F3F4F2] font-sans min-h-screen flex flex-col antialiased overflow-x-hidden transition-colors duration-200">

  <header class="border-b border-[#E5E1D8] dark:border-[#232624] bg-[#F6F4EF]/90 dark:bg-[#0D0F0E]/90 backdrop-blur sticky top-0 z-20">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-2">
      <a href="index.php" class="flex items-center gap-2 font-bold text-base sm:text-lg tracking-tight shrink-0">
        <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-[#161816] dark:bg-[#F3F4F2] text-[#F6F4EF] dark:text-[#0D0F0E] flex items-center justify-center">
          <i data-lucide="mic" class="w-4 h-4"></i>
        </span>
        <span>ExpressYourMind<span class="text-[#15803D] dark:text-emerald-400">.</span></span>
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
        <div class="hidden sm:flex items-center gap-0.5 bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] rounded-lg p-1">
          <button type="button" data-lang-btn="en" onclick="setLanguage('en')">EN</button>
          <button type="button" data-lang-btn="pl" onclick="setLanguage('pl')">PL</button>
          <button type="button" data-lang-btn="es" onclick="setLanguage('es')">ES</button>
          <button type="button" data-lang-btn="de" onclick="setLanguage('de')">DE</button>
        </div>
      </div>
    </div>
  </header>

  <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-7 lg:py-14 space-y-10">
    <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-center">

      <section class="lg:col-span-7 min-w-0 space-y-5 sm:space-y-6">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-[#15803D] dark:text-emerald-400 text-[11px] sm:text-xs font-semibold">
          <span class="w-1.5 h-1.5 rounded-full bg-[#15803D] dark:bg-emerald-400"></span>
          <span data-languages="badge_wellbeing">Student Wellbeing & Oral Confidence</span>
        </div>

        <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.12]">
          <span data-languages="hero_title_1">Turn exam anxiety into</span><br />
          <span class="text-[#15803D] dark:text-emerald-400" data-languages="hero_title_2">calm, spoken clarity.</span>
        </h1>

        <p class="text-[#4B4F4B] dark:text-[#A3AAA4] text-sm sm:text-lg leading-relaxed max-w-xl" data-languages="hero_sub">
          Explain any school topic out loud or in writing before your test. We detect stress freezes in real time, guide a 15s breathing reset when you go blank, and save only what you missed.
        </p>

        <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4">
          <form method="POST" class="w-full sm:w-auto">
            <input type="hidden" name="action" value="demo" />
            <button type="submit"
                    class="w-full sm:w-auto whitespace-nowrap inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-xl bg-[#161816] hover:bg-[#2A2D2A] dark:bg-[#F3F4F2] dark:hover:bg-white text-[#F6F4EF] dark:text-[#0D0F0E] font-bold text-sm transition shadow-sm">
              <i data-lucide="play" class="w-4 h-4 text-emerald-400 dark:text-emerald-600"></i>
              <span data-languages="demo_btn">Try Instant Demo</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
          </form>
          <span class="text-xs text-[#6B706B] dark:text-[#8E958F]" data-languages="demo_hint">
            Opens a pre-filled student profile in 1 click.
          </span>
        </div>

        <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-4 sm:p-5 shadow-sm space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFECE4] dark:border-[#232624] pb-3">
            <div class="flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
              <span class="font-mono text-[10px] sm:text-[11px] font-bold tracking-wider text-[#5C605C] dark:text-[#9CA39D]" data-languages="preview_label">LIVE SESSION PREVIEW</span>
            </div>
            <span class="font-mono text-[10px] sm:text-[11px] text-[#15803D] dark:text-emerald-400 font-semibold" data-languages="preview_topic">Topic: Cellular Respiration</span>
          </div>

          <div class="grid sm:grid-cols-12 gap-4 items-center">
            <div class="sm:col-span-7 min-w-0 space-y-3">
              <div class="flex items-center justify-between bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B] rounded-xl px-3 py-2.5 gap-2">
                <div class="flex items-center gap-1 h-6 min-w-0 overflow-hidden">
                  <span class="w-1 h-4 bg-[#15803D] dark:bg-emerald-400 rounded-full wave-bar shrink-0" style="animation-delay:0s"></span>
                  <span class="w-1 h-6 bg-[#15803D] dark:bg-emerald-400 rounded-full wave-bar shrink-0" style="animation-delay:0.15s"></span>
                  <span class="w-1 h-3 bg-[#15803D] dark:bg-emerald-400 rounded-full wave-bar shrink-0" style="animation-delay:0.3s"></span>
                  <span class="w-1 h-5 bg-[#15803D] dark:bg-emerald-400 rounded-full wave-bar shrink-0" style="animation-delay:0.45s"></span>
                  <span class="ml-2 text-xs text-[#5C605C] dark:text-[#9CA39D] italic truncate" data-languages="preview_quote">"Glycolysis splits glucose..."</span>
                </div>
                <span class="font-mono text-[11px] font-bold shrink-0">00:42</span>
              </div>

              <div class="flex flex-wrap gap-1.5 text-[11px] font-medium">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-[#15803D] dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/80">
                  <i data-lucide="check" class="w-3 h-3 shrink-0"></i>
                  <span data-languages="preview_ok">Mitochondria & Inputs</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/80">
                  <i data-lucide="alert-triangle" class="w-3 h-3 shrink-0"></i>
                  <span data-languages="preview_warn">Krebs Cycle unclear</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/80">
                  <i data-lucide="x" class="w-3 h-3 shrink-0"></i>
                  <span data-languages="preview_miss">ATP Yield saved to Vault</span>
                </span>
              </div>
            </div>

            <div class="sm:col-span-5 min-w-0 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B] p-3.5 text-center space-y-2">
              <div class="text-[10px] font-mono font-bold text-amber-700 dark:text-amber-400" data-languages="preview_status">Freeze detected (8s) -> Calm Reset</div>
              <div id="previewBreathCircle" class="w-12 h-12 mx-auto rounded-full bg-emerald-500/15 border-2 border-[#15803D] dark:border-emerald-400 flex items-center justify-center font-mono text-[10px] font-bold text-[#15803D] dark:text-emerald-300 transition-all">
                4-4-4
              </div>
              <button type="button" onclick="toggleHeroBreath()" id="previewBreathBtn" data-languages="preview_btn"
                      class="w-full py-1.5 px-2.5 rounded-lg bg-white dark:bg-[#151816] border border-[#DCD7CD] dark:border-[#2F3531] text-[11px] font-bold hover:border-[#161816] dark:hover:border-white transition">
                Preview 4-4-4 Breath
              </button>
            </div>
          </div>
        </div>
      </section>

      <section class="lg:col-span-5 min-w-0">
        <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-5 sm:p-7 shadow-sm">
          <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-[#F6F4EF] dark:bg-[#0D0F0E] border border-[#E5E1D8] dark:border-[#232624] mb-6">
            <button type="button" onclick="switchAuthTab('login')" id="tabBtnLogin"
                    class="py-2 rounded-lg text-xs font-bold transition <?= $activeTab === 'login' ? 'bg-white dark:bg-[#1F2421] text-[#161816] dark:text-white shadow-sm' : 'text-[#5C605C] dark:text-[#9CA39D]' ?>"
                    data-languages="tab_login">Sign In</button>
            <button type="button" onclick="switchAuthTab('register')" id="tabBtnRegister"
                    class="py-2 rounded-lg text-xs font-bold transition <?= $activeTab === 'register' ? 'bg-white dark:bg-[#1F2421] text-[#161816] dark:text-white shadow-sm' : 'text-[#5C605C] dark:text-[#9CA39D]' ?>"
                    data-languages="tab_register">Create Account</button>
          </div>

          <?php if ($error): ?>
            <div class="mb-4 p-3 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-medium">
              <?= e($error) ?>
            </div>
          <?php endif; ?>

          <form method="POST" id="formLogin" class="space-y-4 <?= $activeTab === 'login' ? '' : 'hidden' ?>">
            <input type="hidden" name="action" value="login" />
            <div>
              <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1.5" data-languages="label_email">Email address</label>
              <input type="email" name="email" required placeholder="student@school.edu"
                     class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm text-[#161816] dark:text-white focus:border-[#161816] dark:focus:border-emerald-400 outline-none transition" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1.5" data-languages="label_password">Password</label>
              <input type="password" name="password" required placeholder="••••••••"
                     class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm text-[#161816] dark:text-white focus:border-[#161816] dark:focus:border-emerald-400 outline-none transition" />
            </div>
            <button type="submit" data-languages="btn_login"
                    class="w-full py-3 rounded-xl bg-[#15803D] hover:bg-[#166534] dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-[#0D0F0E] font-bold text-sm transition">
              Sign In
            </button>
          </form>

          <form method="POST" id="formRegister" class="space-y-4 <?= $activeTab === 'register' ? '' : 'hidden' ?>">
            <input type="hidden" name="action" value="register" />
            <div>
              <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1.5" data-languages="label_name">First name</label>
              <input type="text" name="name" required placeholder="Jakub"
                     class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm text-[#161816] dark:text-white focus:border-[#161816] dark:focus:border-emerald-400 outline-none transition" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1.5" data-languages="label_email">Email address</label>
              <input type="email" name="email" required placeholder="student@school.edu"
                     class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm text-[#161816] dark:text-white focus:border-[#161816] dark:focus:border-emerald-400 outline-none transition" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] mb-1.5" data-languages="label_password">Password</label>
              <input type="password" name="password" required minlength="6" placeholder="Min. 6 characters"
                     class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm text-[#161816] dark:text-white focus:border-[#161816] dark:focus:border-emerald-400 outline-none transition" />
            </div>
            <button type="submit" data-languages="btn_register"
                    class="w-full py-3 rounded-xl bg-[#15803D] hover:bg-[#166534] dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-[#0D0F0E] font-bold text-sm transition">
              Create Free Account
            </button>
          </form>
        </div>
      </section>

    </div>
  </main>

  <script>
    lucide.createIcons();

    function switchAuthTab(tab) {
      const isLogin = tab === 'login';
      document.getElementById('formLogin').classList.toggle('hidden', !isLogin);
      document.getElementById('formRegister').classList.toggle('hidden', isLogin);
      document.getElementById('tabBtnLogin').className = isLogin
        ? 'py-2 rounded-lg text-xs font-bold transition bg-white dark:bg-[#1F2421] text-[#161816] dark:text-white shadow-sm'
        : 'py-2 rounded-lg text-xs font-bold transition text-[#5C605C] dark:text-[#9CA39D]';
      document.getElementById('tabBtnRegister').className = !isLogin
        ? 'py-2 rounded-lg text-xs font-bold transition bg-white dark:bg-[#1F2421] text-[#161816] dark:text-white shadow-sm'
        : 'py-2 rounded-lg text-xs font-bold transition text-[#5C605C] dark:text-[#9CA39D]';
    }

    let breathTimer = null;
    function toggleHeroBreath() {
      const circle = document.getElementById('previewBreathCircle');
      if (breathTimer) {
        clearInterval(breathTimer);
        breathTimer = null;
        circle.classList.remove('breathe-active');
        circle.textContent = '4-4-4';
        return;
      }
      circle.classList.add('breathe-active');
      const phases = (TRANSLATIONS[getCurrentLang()] && TRANSLATIONS[getCurrentLang()].breath_phases) || ['Inhale', 'Hold', 'Exhale'];
      let i = 0;
      circle.textContent = phases[0];
      breathTimer = setInterval(() => {
        i = (i + 1) % phases.length;
        circle.textContent = phases[i];
      }, 2000);
    }
  </script>
</body>
</html>