<?php
require_once __DIR__ . '/includes/auth.php';
$user = requireLogin();

$preTopic = trim($_GET['topic'] ?? '');
$gapId = (int)($_GET['gap_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Practice Studio — ExpressYourMind</title>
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
  <script src="assets/js/theme.js?v=4" defer></script>
  <script src="assets/js/languages.js?v=4" defer></script>
  <style>
    @keyframes calmPulse {
      0%, 100% { transform: scale(0.88); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.35); }
      50% { transform: scale(1.16); box-shadow: 0 0 0 28px rgba(16, 185, 129, 0); }
    }
    .calm-circle { animation: calmPulse 6s ease-in-out infinite; }
  </style>
</head>
<body class="bg-[#F6F4EF] dark:bg-[#0D0F0E] text-[#161816] dark:text-[#F3F4F2] font-sans min-h-screen flex flex-col antialiased transition-colors duration-200">

  <!-- Navbar -->
  <header class="border-b border-[#E5E1D8] dark:border-[#232624] bg-[#F6F4EF]/90 dark:bg-[#0D0F0E]/90 backdrop-blur sticky top-0 z-20">
    <div class="max-w-5xl mx-auto px-6 h-16 flex items-center justify-between gap-3">
      <a href="dashboard.php" class="inline-flex items-center gap-2 text-xs font-bold text-[#5C605C] dark:text-[#9CA39D] hover:text-[#161816] dark:hover:text-white transition">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span data-languages="st_back">Back to Dashboard</span>
      </a>

      <div class="flex items-center gap-2.5">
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
      </div>
    </div>
  </header>

  <main class="flex-1 max-w-5xl w-full mx-auto px-6 py-8 space-y-6">

    <!-- Header -->
    <div>
      <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" data-languages="st_title">Practice Studio</h1>
      <p class="text-sm text-[#5C605C] dark:text-[#9CA39D] mt-1" data-languages="st_sub">
        Explain the topic in your own words. We monitor pace & pauses, then diagnose blind spots.
      </p>
    </div>

    <section id="studioWorkspace" class="space-y-5">

      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6 space-y-5">
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-[#5C605C] dark:text-[#9CA39D] mb-2" data-languages="st_topic_label">
            What topic are you explaining?
          </label>
          <input type="text" id="topicInput" value="<?= e($preTopic) ?>"
                 data-languages-ph="st_topic_ph"
                 placeholder="e.g., Photosynthesis, World War I, Binary Search..."
                 class="w-full px-4 py-3 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-base font-semibold focus:border-[#161816] dark:focus:border-emerald-400 outline-none transition" />

          <div class="flex flex-wrap gap-2 mt-2.5">
            <button type="button" onclick="pickTopic('Photosynthesis')" class="text-[11px] font-medium px-2.5 py-1 rounded-lg bg-[#F6F4EF] dark:bg-[#1E221F] border border-[#E5E1D8] dark:border-[#2A2E2B] hover:border-[#161816] dark:hover:border-white transition">Photosynthesis</button>
            <button type="button" onclick="pickTopic('Human Blood System')" class="text-[11px] font-medium px-2.5 py-1 rounded-lg bg-[#F6F4EF] dark:bg-[#1E221F] border border-[#E5E1D8] dark:border-[#2A2E2B] hover:border-[#161816] dark:hover:border-white transition">Human Blood System</button>
            <button type="button" onclick="pickTopic('Causes of World War I')" class="text-[11px] font-medium px-2.5 py-1 rounded-lg bg-[#F6F4EF] dark:bg-[#1E221F] border border-[#E5E1D8] dark:border-[#2A2E2B] hover:border-[#161816] dark:hover:border-white transition">Causes of WWI</button>
            <button type="button" onclick="pickTopic('Binary Search Algorithm')" class="text-[11px] font-medium px-2.5 py-1 rounded-lg bg-[#F6F4EF] dark:bg-[#1E221F] border border-[#E5E1D8] dark:border-[#2A2E2B] hover:border-[#161816] dark:hover:border-white transition">Binary Search</button>
          </div>
        </div>

        <details class="group border border-[#E5E1D8] dark:border-[#252926] rounded-xl bg-[#FAF9F6] dark:bg-[#111312]">
          <summary class="cursor-pointer px-4 py-3 text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] flex items-center justify-between">
            <span class="inline-flex items-center gap-2">
              <i data-lucide="image-plus" class="w-4 h-4 text-[#15803D] dark:text-emerald-400"></i>
              <span data-languages="st_notes_toggle">Add class notes or textbook photo (optional)</span>
            </span>
            <i data-lucide="chevron-down" class="w-4 h-4 transition group-open:rotate-180"></i>
          </summary>
          <div class="px-4 pb-4 pt-2 space-y-3 border-t border-[#E5E1D8] dark:border-[#252926]">
            <textarea id="notesInput" rows="3" data-languages-ph="st_notes_ph"
                      placeholder="Paste key notes here so AI checks you against your exact class material..."
                      class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-xs outline-none"></textarea>
            <div class="flex flex-wrap items-center gap-3">
              <label class="text-xs font-medium text-[#5C605C] dark:text-[#9CA39D]" data-languages="st_photo_label">Or upload a notebook / textbook photo:</label>
              <input type="file" id="notesImageInput" accept="image/*" onchange="handleImageUpload(event)"
                     class="text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#161816] file:text-white dark:file:bg-[#F3F4F2] dark:file:text-[#0D0F0E] cursor-pointer" />
              <span id="imageStatus" class="text-[11px] font-mono text-[#15803D] dark:text-emerald-400"></span>
            </div>
          </div>
        </details>

        <div class="flex flex-wrap items-center justify-between gap-4 pt-1">
          <div class="inline-flex rounded-xl bg-[#F6F4EF] dark:bg-[#0D0F0E] border border-[#E5E1D8] dark:border-[#232624] p-1 gap-1">
            <button type="button" onclick="setInputMode('voice')" id="modeBtnVoice"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold bg-white dark:bg-[#1F2421] shadow-sm transition">
              <i data-lucide="mic" class="w-3.5 h-3.5 text-[#15803D] dark:text-emerald-400"></i>
              <span data-languages="st_mode_voice">Voice Mic</span>
            </button>
            <button type="button" onclick="setInputMode('typed')" id="modeBtnTyped"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold text-[#5C605C] dark:text-[#9CA39D] transition">
              <i data-lucide="keyboard" class="w-3.5 h-3.5"></i>
              <span data-languages="st_mode_typed">Typed Mode</span>
            </button>
            <button type="button" onclick="fillSampleDemo()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold text-amber-700 dark:text-amber-400 hover:bg-white/60 dark:hover:bg-[#1F2421] transition">
              <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
              <span data-languages="st_mode_sample">Sample Demo</span>
            </button>
          </div>

          <div class="inline-flex rounded-xl bg-[#F6F4EF] dark:bg-[#0D0F0E] border border-[#E5E1D8] dark:border-[#232624] p-1 gap-1">
            <button type="button" onclick="setPressureMode('chill')" id="pressBtnChill"
                    class="px-3.5 py-2 rounded-lg text-xs font-bold bg-white dark:bg-[#1F2421] shadow-sm transition" data-languages="st_pressure_chill">
              Chill Study
            </button>
            <button type="button" onclick="setPressureMode('exam')" id="pressBtnExam"
                    class="px-3.5 py-2 rounded-lg text-xs font-bold text-[#5C605C] dark:text-[#9CA39D] transition" data-languages="st_pressure_exam">
              Exam Pressure (60s)
            </button>
          </div>
        </div>
      </div>

      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6 space-y-5">

        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#EFECE4] dark:border-[#232624]">
          <div class="flex items-center gap-4">
            <div class="font-mono text-2xl font-bold tracking-tight" id="timerDisplay">00:00</div>
            <div class="flex items-center gap-2 text-xs font-mono">
              <span class="px-2.5 py-1 rounded-lg bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
                Freezes: <strong id="freezeCountEl" class="text-rose-600 dark:text-rose-400">0</strong>
              </span>
              <span class="px-2.5 py-1 rounded-lg bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
                Resets: <strong id="resetCountEl" class="text-[#15803D] dark:text-emerald-400">0</strong>
              </span>
              <span id="wpmBadge" class="hidden px-2.5 py-1 rounded-lg bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
                Words: <strong id="wordCountEl">0</strong>
              </span>
            </div>
          </div>

          <div class="flex items-center gap-2.5">
            <button type="button" onclick="openPanicReset()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-50 dark:bg-amber-950/60 hover:bg-amber-100 dark:hover:bg-amber-900/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-xs font-bold transition">
              <i data-lucide="wind" class="w-4 h-4"></i>
              <span data-languages="st_panic_btn">Panic Reset (15s)</span>
            </button>
          </div>
        </div>

        <div id="freezeAlertBanner" class="hidden rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 px-4 py-3 flex items-center justify-between gap-3">
          <div class="flex items-center gap-2.5 text-xs font-medium text-amber-900 dark:text-amber-200">
            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 text-amber-600 dark:text-amber-400"></i>
            <span id="freezeAlertText" data-languages="st_freeze_alert">Freeze detected — take a breath or keep going with the main idea.</span>
          </div>
          <button type="button" onclick="openPanicReset()" class="shrink-0 text-xs font-bold px-3 py-1.5 rounded-lg bg-amber-600 text-white hover:bg-amber-700 transition">
            15s Reset
          </button>
        </div>

        <div id="voicePanel" class="space-y-4">
          <div class="relative rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#E5E1D8] dark:border-[#2A2E2B] p-4 flex flex-col items-center justify-center">
            <canvas id="waveCanvas" width="700" height="96" class="w-full h-24"></canvas>
            <div id="voiceBrowserNotice" class="hidden text-[11px] text-amber-700 dark:text-amber-400 mt-2">
              Live speech-to-text works best in Chrome/Edge. You can still record audio visuals & edit text below!
            </div>
          </div>

          <div class="flex flex-wrap items-center justify-center gap-3">
            <button type="button" id="btnRecordToggle" onclick="toggleVoiceRecording()"
                    class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#15803D] hover:bg-[#166534] dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-[#0D0F0E] font-bold text-sm transition shadow-sm">
              <i data-lucide="mic" class="w-4 h-4"></i>
              <span id="btnRecordLabel" data-languages="st_start_voice">Start Speaking</span>
            </button>
          </div>
        </div>

        <div id="typedControls" class="hidden flex justify-center">
          <button type="button" id="btnTypedStart" onclick="startTypedSession()"
                  class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#161816] hover:bg-[#2A2D2A] dark:bg-[#F3F4F2] dark:hover:bg-white text-[#F6F4EF] dark:text-[#0D0F0E] font-bold text-sm transition">
            <i data-lucide="play" class="w-4 h-4"></i>
            <span data-languages="st_start_typed">Start 60s Typed Run</span>
          </button>
        </div>

        <div>
          <label class="block text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D] mb-2" data-languages="st_transcript_label">
            Your live explanation (editable before diagnosis):
          </label>
          <textarea id="explanationInput" rows="5" data-languages-ph="st_transcript_ph"
                    placeholder="Start speaking or type your explanation here..."
                    class="w-full px-4 py-3 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm leading-relaxed focus:border-[#161816] dark:focus:border-emerald-400 outline-none transition"></textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
          <span id="studioError" class="text-xs text-rose-600 dark:text-rose-400 font-medium"></span>
          <button type="button" id="btnAnalyze" onclick="submitForDiagnosis()"
                  class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#161816] hover:bg-[#2A2D2A] dark:bg-[#F3F4F2] dark:hover:bg-white text-[#F6F4EF] dark:text-[#0D0F0E] font-bold text-sm transition shadow-sm">
            <i data-lucide="sparkles" class="w-4 h-4 text-emerald-400 dark:text-emerald-600"></i>
            <span data-languages="st_finish_btn">Finish & Diagnose</span>
          </button>
        </div>
      </div>

    </section>

    <section id="loadingSection" class="hidden rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-12 text-center space-y-4">
      <div class="w-10 h-10 mx-auto rounded-full border-4 border-[#E5E1D8] dark:border-[#2A2E2B] border-t-[#15803D] dark:border-t-emerald-400 animate-spin"></div>
      <p class="text-sm font-semibold" data-languages="st_analyzing">Analyzing clarity & blind spots with AI...</p>
    </section>

    <section id="diagnosisSection" class="hidden space-y-6">
      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-6 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#EFECE4] dark:border-[#232624] pb-5">
          <div>
            <div class="text-xs font-mono uppercase tracking-wider text-[#15803D] dark:text-emerald-400 font-bold" data-languages="st_diag_title">Session Diagnosis</div>
            <h2 id="diagTopic" class="text-2xl font-extrabold mt-1"></h2>
            <p id="diagSummary" class="text-sm text-[#5C605C] dark:text-[#9CA39D] mt-1"></p>
          </div>
          <div class="text-center px-5 py-3 rounded-2xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
            <div class="text-[11px] font-semibold text-[#5C605C] dark:text-[#9CA39D]">SCORE</div>
            <div id="diagScore" class="font-mono text-3xl font-extrabold text-[#15803D] dark:text-emerald-400">0%</div>
          </div>
        </div>

        <div class="grid md:grid-cols-3 gap-4">
          <div class="p-4 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/70 space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-[#15803D] dark:text-emerald-400 flex items-center gap-1.5">
              <i data-lucide="check-circle-2" class="w-4 h-4"></i> <span data-languages="st_nailed">Nailed It</span>
            </h3>
            <ul id="diagNailed" class="text-xs space-y-1.5 text-[#1E241E] dark:text-[#D5DAD6] list-disc list-inside"></ul>
          </div>

          <div class="p-4 rounded-xl bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/70 space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300 flex items-center gap-1.5">
              <i data-lucide="alert-triangle" class="w-4 h-4"></i> <span data-languages="st_unclear">Needs Clarity</span>
            </h3>
            <ul id="diagUnclear" class="text-xs space-y-1.5 text-[#2E271E] dark:text-[#D5DAD6] list-disc list-inside"></ul>
          </div>

          <div class="p-4 rounded-xl bg-rose-50/60 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/70 space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300 flex items-center gap-1.5">
              <i data-lucide="x-circle" class="w-4 h-4"></i> <span data-languages="st_missing">Missing (Saved to Gap Vault)</span>
            </h3>
            <ul id="diagMissing" class="text-xs space-y-1.5 text-[#2E1E22] dark:text-[#D5DAD6] list-disc list-inside"></ul>
          </div>
        </div>

        <div class="rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div class="text-[11px] font-mono font-bold uppercase text-[#15803D] dark:text-emerald-400" data-languages="st_followup">Examiner Follow-Up Question</div>
            <p id="diagFollowup" class="text-sm font-semibold mt-1"></p>
          </div>
          <button type="button" onclick="readFollowupAloud()"
                  class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-[#151816] border border-[#DCD7CD] dark:border-[#2F3531] text-xs font-bold hover:border-[#161816] transition">
            <i data-lucide="volume-2" class="w-4 h-4 text-[#15803D] dark:text-emerald-400"></i>
            <span data-languages="st_read_aloud">Listen</span>
          </button>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
          <button type="button" onclick="downloadOfflineCheatSheet()"
                  class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-[#1B1F1C] border border-[#DCD7CD] dark:border-[#2F3531] text-xs font-bold hover:border-[#161816] transition">
            <i data-lucide="download" class="w-4 h-4 text-[#15803D] dark:text-emerald-400"></i>
            <span data-languages="st_download_sheet">Download Offline Cheat Sheet (.html)</span>
          </button>

          <div class="flex items-center gap-2.5">
            <button type="button" onclick="resetForNewRun()"
                    class="px-4 py-2.5 rounded-xl bg-[#161816] dark:bg-[#F3F4F2] text-[#F6F4EF] dark:text-[#0D0F0E] text-xs font-bold" data-languages="st_new_run">
              Practice Again
            </button>
            <a href="dashboard.php" class="px-4 py-2.5 rounded-xl border border-[#DCD7CD] dark:border-[#2F3531] text-xs font-bold" data-languages="st_back">
              Back to Dashboard
            </a>
          </div>
        </div>
      </div>
    </section>

  </main>

  <div id="panicModal" class="hidden fixed inset-0 z-50 bg-[#0D0F0E]/90 backdrop-blur-md flex items-center justify-center p-6">
    <div class="max-w-md w-full rounded-3xl bg-[#151816] border border-[#2A2E2B] p-8 text-center text-[#F3F4F2] space-y-6 shadow-2xl">
      <div class="text-xs font-mono uppercase tracking-widest text-emerald-400">Panic Reset • 4-4-4 Breathing</div>
      <div class="w-36 h-36 mx-auto rounded-full bg-emerald-500/10 border-2 border-emerald-400 flex flex-col items-center justify-center calm-circle">
        <span id="panicPhaseText" class="text-lg font-bold text-white">Inhale</span>
        <span id="panicTimerText" class="font-mono text-xs text-emerald-300 mt-1">15s</span>
      </div>
      <p class="text-xs text-[#A3AAA4] leading-relaxed">
        You do not need to remember every detail at once. Start with one simple anchor word and build from there.
      </p>
      <button type="button" onclick="closePanicReset()"
              class="w-full py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-[#0D0F0E] font-bold text-sm transition">
        I'm Ready — Continue
      </button>
    </div>
  </div>

  <script>
    lucide.createIcons();

    const GAP_ID = <?= $gapId ?>;
    let inputMode = 'voice';
    let pressureMode = 'chill';
    let imageBase64 = '';
    let isSessionActive = false;
    let isPaused = false;
    let elapsedSec = 0;
    let hesitationsCount = 0;
    let panicResetsUsed = 0;
    let timerInterval = null;
    let monitorInterval = null;
    let lastActivityAt = Date.now();
    let freezeTriggeredForPause = false;
    let backspaceBurst = 0;
    let lastBackspaceAt = 0;
    let lastDiagnosis = null;

    let mediaStream = null;
    let audioCtx = null;
    let analyser = null;
    let animFrame = null;
    let recognition = null;
    let committedTranscript = '';

    const LOCALE_MAP = { en: 'en-US', pl: 'pl-PL', es: 'es-ES', de: 'de-DE' };

    function pickTopic(t) {
      document.getElementById('topicInput').value = t;
    }

    function setInputMode(mode) {
      inputMode = mode;
      const isVoice = mode === 'voice';
      document.getElementById('voicePanel').classList.toggle('hidden', !isVoice);
      document.getElementById('typedControls').classList.toggle('hidden', isVoice);
      document.getElementById('wpmBadge').classList.toggle('hidden', isVoice);

      document.getElementById('modeBtnVoice').className = isVoice
        ? 'inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold bg-white dark:bg-[#1F2421] shadow-sm transition'
        : 'inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold text-[#5C605C] dark:text-[#9CA39D] transition';
      document.getElementById('modeBtnTyped').className = !isVoice
        ? 'inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold bg-white dark:bg-[#1F2421] shadow-sm transition'
        : 'inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold text-[#5C605C] dark:text-[#9CA39D] transition';
    }

    function setPressureMode(mode) {
      pressureMode = mode;
      const isChill = mode === 'chill';
      document.getElementById('pressBtnChill').className = isChill
        ? 'px-3.5 py-2 rounded-lg text-xs font-bold bg-white dark:bg-[#1F2421] shadow-sm transition'
        : 'px-3.5 py-2 rounded-lg text-xs font-bold text-[#5C605C] dark:text-[#9CA39D] transition';
      document.getElementById('pressBtnExam').className = !isChill
        ? 'px-3.5 py-2 rounded-lg text-xs font-bold bg-white dark:bg-[#1F2421] shadow-sm transition'
        : 'px-3.5 py-2 rounded-lg text-xs font-bold text-[#5C605C] dark:text-[#9CA39D] transition';
      updateTimerDisplay();
    }

    function updateTimerDisplay() {
      const displaySec = pressureMode === 'exam' ? Math.max(0, 60 - elapsedSec) : elapsedSec;
      const m = String(Math.floor(displaySec / 60)).padStart(2, '0');
      const s = String(displaySec % 60).padStart(2, '0');
      const el = document.getElementById('timerDisplay');
      el.textContent = `${m}:${s}`;
      el.classList.toggle('text-rose-500', pressureMode === 'exam' && displaySec <= 10);
    }

    function startTimers() {
      stopTimers();
      isSessionActive = true;
      lastActivityAt = Date.now();
      freezeTriggeredForPause = false;

      timerInterval = setInterval(() => {
        if (isPaused) return;
        elapsedSec++;
        updateTimerDisplay();
        if (pressureMode === 'exam' && elapsedSec >= 60) {
          stopVoiceRecording();
        }
      }, 1000);

      monitorInterval = setInterval(() => {
        if (!isSessionActive || isPaused) return;
        const idleMs = Date.now() - lastActivityAt;
        const limitMs = inputMode === 'voice' ? 7000 : 8000;
        if (idleMs > limitMs && !freezeTriggeredForPause) {
          freezeTriggeredForPause = true;
          registerFreeze();
        }
      }, 1000);
    }

    function stopTimers() {
      isSessionActive = false;
      clearInterval(timerInterval);
      clearInterval(monitorInterval);
    }

    function registerFreeze(customMsg = null) {
      hesitationsCount++;
      document.getElementById('freezeCountEl').textContent = hesitationsCount;
      const banner = document.getElementById('freezeAlertBanner');
      if (customMsg) {
        document.getElementById('freezeAlertText').textContent = customMsg;
      }
      banner.classList.remove('hidden');
    }

    const expBox = document.getElementById('explanationInput');
    expBox.addEventListener('input', () => {
      const words = expBox.value.trim() ? expBox.value.trim().split(/\s+/).length : 0;
      document.getElementById('wordCountEl').textContent = words;
      lastActivityAt = Date.now();
      freezeTriggeredForPause = false;
      document.getElementById('freezeAlertBanner').classList.add('hidden');
    });

    expBox.addEventListener('keydown', (e) => {
      if (!isSessionActive || inputMode !== 'typed') return;
      if (e.key === 'Backspace') {
        const now = Date.now();
        if (now - lastBackspaceAt < 4000) {
          backspaceBurst++;
        } else {
          backspaceBurst = 1;
        }
        lastBackspaceAt = now;
        if (backspaceBurst >= 8 && !freezeTriggeredForPause) {
          freezeTriggeredForPause = true;
          registerFreeze("Lots of erasing detected — don't aim for perfection, just get the core points out!");
        }
      }
    });

    function startTypedSession() {
      elapsedSec = 0;
      hesitationsCount = 0;
      document.getElementById('freezeCountEl').textContent = '0';
      startTimers();
      expBox.focus();
    }

    async function toggleVoiceRecording() {
      if (isSessionActive && mediaStream) {
        stopVoiceRecording();
      } else {
        await startVoiceRecording();
      }
    }

    async function startVoiceRecording() {
      document.getElementById('studioError').textContent = '';
      try {
        mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
      } catch (err) {
        document.getElementById('studioError').textContent = 'Microphone access denied. Switch to Typed Mode or Sample Demo!';
        return;
      }

      elapsedSec = 0;
      hesitationsCount = 0;
      document.getElementById('freezeCountEl').textContent = '0';
      committedTranscript = expBox.value.trim();

      audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      const source = audioCtx.createMediaStreamSource(mediaStream);
      analyser = audioCtx.createAnalyser();
      analyser.fftSize = 128;
      source.connect(analyser);
      drawWaveform();

      const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
      if (SpeechRec) {
        recognition = new SpeechRec();
        recognition.lang = LOCALE_MAP[getCurrentLang()] || 'en-US';
        recognition.continuous = true;
        recognition.interimResults = true;

        recognition.onresult = (event) => {
          let interim = '';
          for (let i = event.resultIndex; i < event.results.length; i++) {
            const text = event.results[i][0].transcript;
            if (event.results[i].isFinal) {
              committedTranscript += (committedTranscript ? ' ' : '') + text.trim();
            } else {
              interim += text;
            }
          }
          expBox.value = committedTranscript + (interim ? ' ' + interim : '');
          lastActivityAt = Date.now();
          freezeTriggeredForPause = false;
          document.getElementById('freezeAlertBanner').classList.add('hidden');
        };

        recognition.onend = () => {
          if (isSessionActive && !isPaused) {
            try { recognition.start(); } catch (e) {}
          }
        };
        try { recognition.start(); } catch (e) {}
      } else {
        document.getElementById('voiceBrowserNotice').classList.remove('hidden');
      }

      const btn = document.getElementById('btnRecordToggle');
      btn.className = 'inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm transition shadow-sm';
      const dict = TRANSLATIONS[getCurrentLang()] || TRANSLATIONS.en;
      document.getElementById('btnRecordLabel').textContent = dict.st_stop_voice;

      startTimers();
    }

    function stopVoiceRecording() {
      stopTimers();
      if (recognition) {
        try { recognition.onend = null; recognition.stop(); } catch (e) {}
        recognition = null;
      }
      if (mediaStream) {
        mediaStream.getTracks().forEach(t => t.stop());
        mediaStream = null;
      }
      if (audioCtx) {
        try { audioCtx.close(); } catch (e) {}
        audioCtx = null;
      }
      cancelAnimationFrame(animFrame);
      clearWaveCanvas();

      const btn = document.getElementById('btnRecordToggle');
      btn.className = 'inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#15803D] hover:bg-[#166534] dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-[#0D0F0E] font-bold text-sm transition shadow-sm';
      const dict = TRANSLATIONS[getCurrentLang()] || TRANSLATIONS.en;
      document.getElementById('btnRecordLabel').textContent = dict.st_start_voice;
    }

    function drawWaveform() {
      const canvas = document.getElementById('waveCanvas');
      const ctx = canvas.getContext('2d');
      const data = new Uint8Array(analyser.frequencyBinCount);

      function frame() {
        if (!analyser) return;
        analyser.getByteFrequencyData(data);
        const isDark = document.documentElement.classList.contains('dark');
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        const bars = 42;
        const step = Math.floor(data.length / bars);
        const barW = canvas.width / bars;
        let sum = 0;

        for (let i = 0; i < bars; i++) {
          const val = data[i * step];
          sum += val;
          const h = Math.max(6, (val / 255) * (canvas.height - 14));
          const x = i * barW + 4;
          const y = (canvas.height - h) / 2;
          ctx.fillStyle = isDark ? '#34D399' : '#15803D';
          ctx.beginPath();
          ctx.roundRect(x, y, Math.max(4, barW - 8), h, 4);
          ctx.fill();
        }

        const avgVol = sum / bars;
        if (avgVol > 14) {
          lastActivityAt = Date.now();
          freezeTriggeredForPause = false;
          document.getElementById('freezeAlertBanner').classList.add('hidden');
        }
        animFrame = requestAnimationFrame(frame);
      }
      frame();
    }

    function clearWaveCanvas() {
      const canvas = document.getElementById('waveCanvas');
      const ctx = canvas.getContext('2d');
      ctx.clearRect(0, 0, canvas.width, canvas.height);
    }

    let panicTimer = null;
    function openPanicReset() {
      isPaused = true;
      panicResetsUsed++;
      document.getElementById('resetCountEl').textContent = panicResetsUsed;
      document.getElementById('panicModal').classList.remove('hidden');

      let left = 15;
      const phases = (TRANSLATIONS[getCurrentLang()] && TRANSLATIONS[getCurrentLang()].breath_phases) || ['Inhale', 'Hold', 'Exhale'];
      document.getElementById('panicTimerText').textContent = `${left}s`;
      document.getElementById('panicPhaseText').textContent = phases[0];

      clearInterval(panicTimer);
      panicTimer = setInterval(() => {
        left--;
        document.getElementById('panicTimerText').textContent = `${Math.max(0, left)}s`;
        const phaseIdx = Math.floor((15 - left) / 4) % phases.length;
        document.getElementById('panicPhaseText').textContent = phases[phaseIdx];
        if (left <= 0) {
          closePanicReset();
        }
      }, 1000);
    }

    function closePanicReset() {
      clearInterval(panicTimer);
      document.getElementById('panicModal').classList.add('hidden');
      isPaused = false;
      lastActivityAt = Date.now();
      freezeTriggeredForPause = false;
      document.getElementById('freezeAlertBanner').classList.add('hidden');
    }

    function handleImageUpload(e) {
      const file = e.target.files[0];
      if (!file) { imageBase64 = ''; return; }
      const reader = new FileReader();
      reader.onload = (ev) => {
        const img = new Image();
        img.onload = () => {
          const maxW = 1024;
          const scale = img.width > maxW ? maxW / img.width : 1;
          const canvas = document.createElement('canvas');
          canvas.width = img.width * scale;
          canvas.height = img.height * scale;
          canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
          imageBase64 = canvas.toDataURL('image/jpeg', 0.75);
          document.getElementById('imageStatus').textContent = `Ready (${Math.round(imageBase64.length / 1024)} KB)`;
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    }

    function fillSampleDemo() {
      const lang = getCurrentLang();
      if (lang === 'pl') {
        document.getElementById('topicInput').value = 'Fotosynteza';
        expBox.value = 'Fotosynteza zachodzi w chloroplastach roślin. Roślina pobiera wodę i dwutlenek węgla i przy pomocy światła słonecznego zamienia je w glukozę oraz tlen. Zapomniałem dokładnie, jak nazywają się te dwie fazy...';
      } else {
        document.getElementById('topicInput').value = 'Photosynthesis';
        expBox.value = 'Photosynthesis happens inside plant chloroplasts. Using sunlight, plants take in water and carbon dioxide to produce glucose and release oxygen. I forgot the exact names of the light-dependent and dark stages though.';
      }
      elapsedSec = 38;
      hesitationsCount = 1;
      document.getElementById('freezeCountEl').textContent = '1';
      updateTimerDisplay();
    }

    async function submitForDiagnosis() {
      if (isSessionActive && mediaStream) stopVoiceRecording();
      stopTimers();

      const topic = document.getElementById('topicInput').value.trim();
      const transcript = expBox.value.trim();
      const notes = document.getElementById('notesInput').value.trim();
      const errEl = document.getElementById('studioError');
      errEl.textContent = '';

      if (!topic) {
        errEl.textContent = 'Please enter a topic first.';
        return;
      }
      if (transcript.length < 15) {
        errEl.textContent = 'Please share a bit more explanation (at least a few sentences).';
        return;
      }

      document.getElementById('studioWorkspace').classList.add('hidden');
      document.getElementById('loadingSection').classList.remove('hidden');

      try {
        const res = await fetch('api/analyze.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            topic,
            notes,
            image_base64: imageBase64,
            mode: inputMode,
            pressure_mode: pressureMode,
            language: getCurrentLang(),
            transcript,
            duration_sec: Math.max(10, elapsedSec),
            hesitations_count: hesitationsCount,
            panic_resets_used: panicResetsUsed,
            gap_id: GAP_ID
          })
        });

        const data = await res.json();
        if (!data.ok) throw new Error(data.error || 'Analysis failed.');

        lastDiagnosis = { topic, ...data.diagnosis };
        renderDiagnosis(topic, data.diagnosis);
      } catch (err) {
        document.getElementById('loadingSection').classList.add('hidden');
        document.getElementById('studioWorkspace').classList.remove('hidden');
        errEl.textContent = err.message;
      }
    }

    function renderDiagnosis(topic, d) {
      document.getElementById('loadingSection').classList.add('hidden');
      document.getElementById('diagnosisSection').classList.remove('hidden');

      document.getElementById('diagTopic').textContent = topic;
      document.getElementById('diagSummary').textContent = d.summary || '';
      document.getElementById('diagScore').textContent = `${d.score}%`;
      document.getElementById('diagFollowup').textContent = d.followup_question || '';

      fillList('diagNailed', d.nailed);
      fillList('diagUnclear', d.unclear);
      fillList('diagMissing', d.missing);
      lucide.createIcons();
    }

    function fillList(elId, items) {
      const ul = document.getElementById(elId);
      ul.innerHTML = '';
      (items || []).forEach(item => {
        const li = document.createElement('li');
        li.textContent = item;
        ul.appendChild(li);
      });
    }

    function readFollowupAloud() {
      const text = document.getElementById('diagFollowup').textContent;
      if (!text || !window.speechSynthesis) return;
      window.speechSynthesis.cancel();
      const utter = new SpeechSynthesisUtterance(text);
      utter.lang = LOCALE_MAP[getCurrentLang()] || 'en-US';
      window.speechSynthesis.speak(utter);
    }

    function downloadOfflineCheatSheet() {
      if (!lastDiagnosis) return;
      const d = lastDiagnosis;
      const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${d.topic} — Cheat Sheet</title><style>body{font-family:system-ui,sans-serif;max-width:640px;margin:24px auto;padding:16px;background:#f6f4ef;color:#161816}h1{font-size:22px}.card{background:#fff;border:1px solid #e5e1d8;border-radius:12px;padding:16px;margin-top:12px}li{margin:6px 0}</style></head><body><h1>${d.topic} — Score: ${d.score}%</h1><p>${d.summary}</p><div class="card"><h3>Missing Concepts to Review</h3><ul>${(d.missing||[]).map(x=>`<li>${x}</li>`).join('')}</ul></div><div class="card"><h3>Follow-up Question</h3><p>${d.followup_question}</p></div></body></html>`;
      const blob = new Blob([html], { type: 'text/html' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = `cheatsheet-${d.topic.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.html`;
      a.click();
    }

    function resetForNewRun() {
      document.getElementById('diagnosisSection').classList.add('hidden');
      document.getElementById('studioWorkspace').classList.remove('hidden');
      expBox.value = '';
      elapsedSec = 0;
      hesitationsCount = 0;
      panicResetsUsed = 0;
      document.getElementById('freezeCountEl').textContent = '0';
      document.getElementById('resetCountEl').textContent = '0';
      updateTimerDisplay();
    }
  </script>
</body>
</html>