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
  <style>
    @keyframes calmPulse {
      0%, 100% { transform: scale(0.9); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.35); }
      50% { transform: scale(1.14); box-shadow: 0 0 0 28px rgba(16, 185, 129, 0); }
    }
    .calm-circle { animation: calmPulse 6s ease-in-out infinite; }
    @keyframes popUnlock {
      0% { transform: translate(-50%, -50%) scale(0.85); }
      55% { transform: translate(-50%, -50%) scale(1.1); }
      100% { transform: translate(-50%, -50%) scale(1); }
    }
    .node-unlocked { animation: popUnlock 0.45s ease-out forwards; }
    @keyframes lineFlow {
      to { stroke-dashoffset: -24; }
    }
    .svg-flow { stroke-dasharray: 6 6; animation: lineFlow 1.2s linear infinite; }
  </style>
</head>
<body class="bg-[#F6F4EF] dark:bg-[#0D0F0E] text-[#161816] dark:text-[#F3F4F2] font-sans min-h-screen flex flex-col antialiased overflow-x-hidden transition-colors duration-200">

  <header class="border-b border-[#E5E1D8] dark:border-[#232624] bg-[#F6F4EF]/95 dark:bg-[#0D0F0E]/95 backdrop-blur sticky top-0 z-30">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-2">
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

        <select data-lang-select onchange="setLanguage(this.value)"
                class="sm:hidden text-xs font-bold px-2 py-1.5 rounded-lg bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] outline-none">
          <option value="en">EN</option>
          <option value="pl">PL</option>
          <option value="es">ES</option>
          <option value="de">DE</option>
        </select>

        <div class="hidden sm:flex items-center gap-0.5 bg-white dark:bg-[#171A18] border border-[#E5E1D8] dark:border-[#2A2E2B] rounded-lg p-1">
          <button type="button" data-lang-btn="en" onclick="setLanguage('en')">EN</button>
          <button type="button" data-lang-btn="pl" onclick="setLanguage('pl')">PL</button>
          <button type="button" data-lang-btn="es" onclick="setLanguage('es')">ES</button>
          <button type="button" data-lang-btn="de" onclick="setLanguage('de')">DE</button>
        </div>
      </div>
    </div>
  </header>

  <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-7 space-y-6">

    <!-- Step 1: Pre-Session Setup -->
    <section id="setupCard" class="space-y-4 sm:space-y-5">
      <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" data-languages="st_title">Practice Studio</h1>
        <p class="text-xs sm:text-sm text-[#5C605C] dark:text-[#9CA39D] mt-1" data-languages="st_sub">
          Explain freely or practice Q&A with your AI Partner. Watch concepts light up live.
        </p>
      </div>

      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-4 sm:p-6 space-y-5">
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-[#5C605C] dark:text-[#9CA39D] mb-2" data-languages="st_topic_label">
            What topic are you practicing?
          </label>
          <input type="text" id="topicInput" value="<?= e($preTopic) ?>"
                 data-languages-ph="st_topic_ph"
                 placeholder="e.g., Photosynthesis, World War I, Binary Search (or attach photo below)..."
                 class="w-full px-3.5 sm:px-4 py-3 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-sm sm:text-base font-semibold focus:border-[#161816] dark:focus:border-emerald-400 outline-none transition" />

          <div class="flex flex-wrap gap-1.5 sm:gap-2 mt-2.5">
            <button type="button" onclick="pickTopic('Photosynthesis')" class="text-[11px] font-medium px-2.5 py-1 rounded-lg bg-[#F6F4EF] dark:bg-[#1E221F] border border-[#E5E1D8] dark:border-[#2A2E2B] hover:border-[#161816] dark:hover:border-white transition">Photosynthesis</button>
            <button type="button" onclick="pickTopic('Human Blood System')" class="text-[11px] font-medium px-2.5 py-1 rounded-lg bg-[#F6F4EF] dark:bg-[#1E221F] border border-[#E5E1D8] dark:border-[#2A2E2B] hover:border-[#161816] dark:hover:border-white transition">Human Blood System</button>
            <button type="button" onclick="pickTopic('Causes of World War I')" class="text-[11px] font-medium px-2.5 py-1 rounded-lg bg-[#F6F4EF] dark:bg-[#1E221F] border border-[#E5E1D8] dark:border-[#2A2E2B] hover:border-[#161816] dark:hover:border-white transition">Causes of WWI</button>
            <button type="button" onclick="pickTopic('Binary Search Algorithm')" class="text-[11px] font-medium px-2.5 py-1 rounded-lg bg-[#F6F4EF] dark:bg-[#1E221F] border border-[#E5E1D8] dark:border-[#2A2E2B] hover:border-[#161816] dark:hover:border-white transition">Binary Search</button>
          </div>
        </div>

        <details class="group border border-[#E5E1D8] dark:border-[#252926] rounded-xl bg-[#FAF9F6] dark:bg-[#111312]">
          <summary class="cursor-pointer px-4 py-3 text-xs font-semibold text-[#3F433F] dark:text-[#C5CBC6] flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-2">
              <i data-lucide="image-plus" class="w-4 h-4 text-[#15803D] dark:text-emerald-400 shrink-0"></i>
              <span data-languages="st_notes_toggle">Add class notes or textbook photo (optional)</span>
            </span>
            <i data-lucide="chevron-down" class="w-4 h-4 shrink-0 transition group-open:rotate-180"></i>
          </summary>
          <div class="px-4 pb-4 pt-2 space-y-3 border-t border-[#E5E1D8] dark:border-[#252926]">
            <textarea id="notesInput" rows="3" data-languages-ph="st_notes_ph"
                      placeholder="Paste key notes here so AI checks you against your exact class material..."
                      class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-xs outline-none"></textarea>
            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
              <label class="text-xs font-medium text-[#5C605C] dark:text-[#9CA39D]" data-languages="st_photo_label">Or upload a notebook / textbook photo:</label>
              <input type="file" id="notesImageInput" accept="image/*" onchange="handleImageUpload(event)"
                     class="text-xs w-full sm:w-auto file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#161816] file:text-white dark:file:bg-[#F3F4F2] dark:file:text-[#0D0F0E] cursor-pointer" />
              <span id="imageStatus" class="text-[11px] font-mono text-[#15803D] dark:text-emerald-400"></span>
            </div>
          </div>
        </details>

        <!-- 4 Selectors -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
          <div class="flex w-full rounded-xl bg-[#F6F4EF] dark:bg-[#0D0F0E] border border-[#E5E1D8] dark:border-[#232624] p-1 gap-1">
            <button type="button" onclick="setStyleMode('feynman')" id="styleBtnFeynman"
                    class="flex-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition text-center" data-languages="st_style_feynman">
              Monologue
            </button>
            <button type="button" onclick="setStyleMode('qa')" id="styleBtnQa"
                    class="flex-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition text-center" data-languages="st_style_qa">
              AI Interview
            </button>
          </div>

          <div class="flex w-full rounded-xl bg-[#F6F4EF] dark:bg-[#0D0F0E] border border-[#E5E1D8] dark:border-[#232624] p-1 gap-1">
            <button type="button" onclick="setInputMode('voice')" id="modeBtnVoice"
                    class="flex-1 inline-flex items-center justify-center gap-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition">
              <i data-lucide="mic" class="w-3.5 h-3.5 text-[#15803D] dark:text-emerald-400 shrink-0"></i>
              <span data-languages="st_mode_voice">Voice Mic</span>
            </button>
            <button type="button" onclick="setInputMode('typed')" id="modeBtnTyped"
                    class="flex-1 inline-flex items-center justify-center gap-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition">
              <i data-lucide="keyboard" class="w-3.5 h-3.5 shrink-0"></i>
              <span data-languages="st_mode_typed">Typed Mode</span>
            </button>
          </div>

          <div class="flex w-full rounded-xl bg-[#F6F4EF] dark:bg-[#0D0F0E] border border-[#E5E1D8] dark:border-[#232624] p-1 gap-1">
            <button type="button" onclick="setPressureMode('chill')" id="pressBtnChill"
                    class="flex-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition text-center" data-languages="st_pressure_chill">
              Chill Study
            </button>
            <button type="button" onclick="setPressureMode('exam')" id="pressBtnExam"
                    class="flex-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition text-center" data-languages="st_pressure_exam">
              Exam (90s)
            </button>
          </div>

          <div class="flex w-full rounded-xl bg-[#F6F4EF] dark:bg-[#0D0F0E] border border-[#E5E1D8] dark:border-[#232624] p-1 gap-1">
            <button type="button" onclick="setDepthMode('overview')" id="depthBtnOverview"
                    class="flex-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition text-center" data-languages="st_depth_overview">
              Overview
            </button>
            <button type="button" onclick="setDepthMode('detailed')" id="depthBtnDetailed"
                    class="flex-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition text-center" data-languages="st_depth_detailed">
              Detailed
            </button>
          </div>
        </div>

        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pt-3 border-t border-[#EFECE4] dark:border-[#232624]">
          <div class="flex flex-wrap items-center gap-4">
            <div class="flex items-center gap-2">
              <span class="text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D]" data-languages="st_stress_before">Stress right now:</span>
              <div class="flex items-center gap-1" id="stressBeforeGroup">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                  <button type="button" onclick="setStressBefore(<?= $i ?>)" data-sb="<?= $i ?>"
                          class="w-7 h-7 rounded-lg text-xs font-mono font-bold border transition <?= $i === 3 ? 'bg-[#161816] text-white dark:bg-emerald-500 dark:text-[#0D0F0E] border-transparent' : 'bg-[#FAF9F6] dark:bg-[#0D0F0E] border-[#DCD7CD] dark:border-[#2A2E2B] text-[#5C605C]' ?>">
                    <?= $i ?>
                  </button>
                <?php endfor; ?>
              </div>
            </div>

            <div class="flex items-center gap-2">
              <span class="text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D]" data-languages="st_amb_label">Ambience:</span>
              <select id="ambienceSelect" onchange="updateAmbience()"
                      class="text-xs font-semibold px-2.5 py-1.5 rounded-lg bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] outline-none">
                <option value="none" data-languages="st_amb_none">Silence</option>
                <option value="rain" data-languages="st_amb_rain">Soft Rain</option>
                <option value="clock" data-languages="st_amb_clock">Mechanical Clock</option>
              </select>
            </div>
          </div>

          <div class="flex items-center gap-2.5 w-full lg:w-auto">
            <button type="button" onclick="quickSampleLaunch()"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 py-3 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-xs font-bold transition shrink-0">
              <i data-lucide="sparkles" class="w-4 h-4"></i>
              <span data-languages="st_mode_sample">Sample Demo</span>
            </button>
            <button type="button" onclick="enterZenStudio()" id="btnEnterStudio"
                    class="flex-1 lg:flex-initial inline-flex items-center justify-center gap-2 px-5 sm:px-6 py-3 rounded-xl bg-[#161816] hover:bg-[#2A2D2A] dark:bg-[#F3F4F2] dark:hover:bg-white text-[#F6F4EF] dark:text-[#0D0F0E] font-bold text-sm transition shadow-sm">
              <span data-languages="st_start_session">Enter Zen Studio</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
          </div>
        </div>
        <div id="setupError" class="text-xs text-rose-600 dark:text-rose-400 font-medium"></div>
      </div>
    </section>

    <!-- Step 2: ZEN FOCUS STUDIO -->
    <section id="zenWorkspace" class="hidden space-y-4 sm:space-y-5">

      <!-- Slim Mobile-Safe Zen Top Bar (Panic Reset moved right above Finish!) -->
      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] px-4 sm:px-5 py-3 flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex items-center gap-2 min-w-0">
          <button type="button" onclick="exitZenStudio()" class="text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D] hover:text-[#161816] dark:hover:text-white inline-flex items-center gap-1 shrink-0">
            <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
            <span data-languages="st_edit_setup">Change Topic</span>
          </button>
          <span class="text-[#DCD7CD] dark:text-[#2A2E2B]">|</span>
          <span id="zenTopicTitle" class="font-bold text-xs sm:text-sm truncate max-w-[140px] sm:max-w-[260px]"></span>
          <span id="zenStyleBadge" class="hidden md:inline-block text-[10px] font-mono px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-[#15803D] dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 shrink-0"></span>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <div class="font-mono text-lg sm:text-xl font-bold" id="timerDisplay">00:00</div>
          <span class="text-[11px] sm:text-xs font-mono px-2 py-0.5 rounded-lg bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
            <span data-languages="st_unlocked_lbl">Unlocked:</span> <strong id="unlockedCountEl" class="text-[#15803D] dark:text-emerald-400">0/5</strong>
          </span>
          <span class="text-[11px] sm:text-xs font-mono px-2 py-0.5 rounded-lg bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
            <span data-languages="st_freezes_lbl">Freezes:</span> <strong id="freezeCountEl" class="text-rose-600 dark:text-rose-400">0</strong>
          </span>
        </div>
      </div>

      <div id="freezeAlertBanner" class="hidden rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="flex items-center gap-2 text-xs font-medium text-amber-900 dark:text-amber-200">
          <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 text-amber-600 dark:text-amber-400"></i>
          <span id="freezeAlertText" data-languages="st_freeze_alert">Freeze detected — take a calm breath or ask your Partner for a nudge.</span>
        </div>
        <div class="flex items-center gap-2 self-end sm:self-center">
          <button type="button" onclick="askPartnerQuestion()" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-white dark:bg-[#151816] border border-amber-300 dark:border-amber-700" data-languages="st_ask_partner_btn">Ask Partner</button>
          <button type="button" onclick="openPanicReset()" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-amber-600 text-white" data-languages="st_reset_short">15s Reset</button>
        </div>
      </div>

      <div class="grid lg:grid-cols-12 gap-5">

        <!-- LEFT: Living Constellation -->
        <div class="lg:col-span-7 min-w-0 rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-3.5 sm:p-5 flex flex-col justify-between space-y-4">

          <div id="constellationBox" class="relative w-full h-[350px] sm:h-[340px] rounded-2xl bg-[#FAF9F6] dark:bg-[#0A0C0B] border border-[#E5E1D8] dark:border-[#232624] overflow-hidden transition-all">
            <div class="absolute top-3 left-3 z-20 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/90 dark:bg-[#151816]/90 border border-[#E5E1D8] dark:border-[#2A2E2B] text-[10px] sm:text-[11px] font-mono font-semibold">
              <span id="flowDot" class="w-2 h-2 rounded-full bg-[#8A8E8A]"></span>
              <span id="flowStatusText">Ready</span>
            </div>

            <div id="constellationLoader" class="hidden absolute inset-0 z-30 bg-[#FAF9F6]/85 dark:bg-[#0A0C0B]/85 backdrop-blur-sm flex flex-col items-center justify-center gap-3">
              <div class="w-9 h-9 rounded-full border-4 border-[#DCD7CD] dark:border-[#2A2E2B] border-t-[#15803D] dark:border-t-emerald-400 animate-spin"></div>
              <span class="text-xs font-mono font-semibold text-[#5C605C] dark:text-[#9CA39D]" data-languages="st_preparing">Mapping key concepts...</span>
            </div>

            <canvas id="waveCanvas" class="absolute bottom-0 left-0 w-full h-12 sm:h-14 pointer-events-none opacity-80"></canvas>
            <svg id="constellationSvg" viewBox="0 0 600 340" class="absolute inset-0 w-full h-full pointer-events-none" preserveAspectRatio="none"></svg>

            <div id="centerHub" style="left: 50%; top: 46%; transform: translate(-50%, -50%);"
                 class="absolute z-20 px-3.5 sm:px-5 py-2 sm:py-3 rounded-2xl bg-[#161816] dark:bg-[#F3F4F2] text-[#F6F4EF] dark:text-[#0D0F0E] font-extrabold text-xs sm:text-sm shadow-lg text-center max-w-[140px] sm:max-w-[200px] truncate transition-transform duration-75">
              Topic
            </div>

            <div id="constellationNodes" class="absolute inset-0 z-20 pointer-events-none"></div>
          </div>

          <div id="voiceBrowserNotice" class="hidden rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 px-3.5 py-2 text-[11px] text-amber-800 dark:text-amber-200 text-center">
            Live speech-to-text is blocked by this browser (e.g. Brave/Firefox). Your audio is still recording — type short bullet notes or use Chrome for live captions!
          </div>

          <div id="voicePanel" class="flex flex-wrap items-center justify-center gap-3">
            <button type="button" id="btnRecordToggle" onclick="toggleVoiceRecording()"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-[#15803D] hover:bg-[#166534] dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-[#0D0F0E] font-bold text-sm transition shadow-sm">
              <i data-lucide="mic" class="w-4 h-4"></i>
              <span id="btnRecordLabel" data-languages="st_start_voice">Start Speaking</span>
            </button>
          </div>

          <div id="typedControls" class="hidden flex flex-col items-center gap-1.5">
            <button type="button" onclick="startTypedSession()" id="btnTypedStart"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-[#161816] dark:bg-[#F3F4F2] text-[#F6F4EF] dark:text-[#0D0F0E] font-bold text-sm transition">
              <i data-lucide="play" class="w-4 h-4"></i>
              <span data-languages="st_start_typed">Start Typing Session</span>
            </button>
            <span class="text-[11px] text-[#6B706B] dark:text-[#8E958F]">Or simply start typing below — timer starts automatically!</span>
          </div>
        </div>

        <!-- RIGHT: AI Study Partner + Panic Reset right above Finish -->
        <div class="lg:col-span-5 min-w-0 rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-4 sm:p-5 flex flex-col justify-between space-y-4">
          <div class="space-y-3 flex-1 flex flex-col">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFECE4] dark:border-[#232624] pb-3">
              <div class="flex items-center gap-2 font-bold text-sm">
                <span class="w-6 h-6 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-[#15803D] dark:text-emerald-400 flex items-center justify-center">
                  <i data-lucide="message-square" class="w-3.5 h-3.5"></i>
                </span>
                <span data-languages="st_partner_title">AI Study Partner</span>
              </div>
              <div class="flex items-center gap-1.5">
                <button type="button" onclick="togglePartnerMute()" id="btnVoiceToggle" title="Mute/Unmute AI voice"
                        class="w-8 h-8 rounded-lg bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#DCD7CD] dark:border-[#2F3531] flex items-center justify-center text-[#15803D] dark:text-emerald-400 transition">
                  <i id="iconVoiceOn" data-lucide="volume-2" class="w-4 h-4"></i>
                  <i id="iconVoiceOff" data-lucide="volume-x" class="w-4 h-4 hidden text-[#8A8E8A]"></i>
                </button>
                <button type="button" onclick="askPartnerQuestion()" id="btnAskPartner"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#DCD7CD] dark:border-[#2F3531] text-xs font-bold hover:border-[#161816] dark:hover:border-white transition">
                  <i data-lucide="sparkles" class="w-3.5 h-3.5 text-[#15803D] dark:text-emerald-400"></i>
                  <span data-languages="st_ask_partner">Ask Next / Guide Me</span>
                </button>
              </div>
            </div>

            <!-- Optional Q&A Pacing Indicator -->
            <div id="qaPaceWrap" class="hidden space-y-1">
              <div class="flex items-center justify-between text-[10px] font-mono text-[#5C605C] dark:text-[#9CA39D]">
                <span id="qaRoundLabel">Question #1</span>
                <span id="qaPaceTimer">30s turn</span>
              </div>
              <div class="w-full h-1 bg-[#EFECE4] dark:bg-[#232624] rounded-full overflow-hidden">
                <div id="qaPaceBar" class="h-full bg-[#15803D] dark:bg-emerald-400 transition-all duration-1000" style="width: 100%"></div>
              </div>
            </div>

            <div id="partnerFeed" class="space-y-2.5 max-h-40 overflow-y-auto pr-1 text-xs">
              <div class="p-3 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/70 text-[#1E241E] dark:text-[#D5DAD6]" data-languages="st_partner_welcome">
                Press Start Speaking (or Ask Next) and explain in your own words — watch the hidden nodes unlock!
              </div>
            </div>

            <div class="flex-1 flex flex-col pt-1">
              <label class="block text-[11px] font-semibold text-[#5C605C] dark:text-[#9CA39D] mb-1.5" data-languages="st_transcript_label">
                Live explanation (editable before diagnosis):
              </label>
              <textarea id="explanationInput" rows="5" data-languages-ph="st_transcript_ph"
                        placeholder="Speak into your mic or type here..."
                        class="flex-1 min-h-[115px] w-full px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-xs leading-relaxed focus:border-[#161816] dark:focus:border-emerald-400 outline-none transition"></textarea>
            </div>
          </div>

          <div id="timeUpNotice" class="hidden text-xs font-bold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-xl px-3 py-2 text-center">
            90s Exam Time Complete! Click Finish & Diagnose below.
          </div>

          <!-- Panic Reset conveniently placed right above/beside Finish & Diagnose! -->
          <div class="pt-1 space-y-2">
            <span id="studioError" class="block text-[11px] text-rose-600 dark:text-rose-400 font-medium"></span>
            <div class="grid grid-cols-2 gap-2.5">
              <button type="button" onclick="openPanicReset()"
                      class="inline-flex items-center justify-center gap-1.5 px-3 py-3 rounded-xl bg-amber-50 dark:bg-amber-950/60 hover:bg-amber-100 dark:hover:bg-amber-900/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-xs font-bold transition">
                <i data-lucide="wind" class="w-4 h-4 shrink-0"></i>
                <span data-languages="st_panic_btn">Panic Reset (15s)</span>
              </button>

              <button type="button" onclick="submitForDiagnosis()"
                      class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-[#161816] hover:bg-[#2A2D2A] dark:bg-[#F3F4F2] dark:hover:bg-white text-[#F6F4EF] dark:text-[#0D0F0E] font-bold text-xs transition shadow-sm">
                <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400 dark:text-emerald-600 shrink-0"></i>
                <span data-languages="st_finish_btn">Finish & Diagnose</span>
              </button>
            </div>
          </div>
        </div>

      </div>
    </section>

    <!-- Loading Overlay -->
    <section id="loadingSection" class="hidden rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-12 text-center space-y-4">
      <div class="w-10 h-10 mx-auto rounded-full border-4 border-[#E5E1D8] dark:border-[#2A2E2B] border-t-[#15803D] dark:border-t-emerald-400 animate-spin"></div>
      <p class="text-sm font-semibold" data-languages="st_analyzing">Analyzing clarity, pauses & blind spots...</p>
    </section>

    <!-- Step 3: DIAGNOSIS REPORT -->
    <section id="diagnosisSection" class="hidden space-y-5">
      <div class="rounded-2xl bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#252926] p-4 sm:p-7 space-y-6">

        <div class="flex flex-row items-center justify-between gap-4 border-b border-[#EFECE4] dark:border-[#232624] pb-5">
          <div class="space-y-1.5 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-[10px] sm:text-[11px] font-mono uppercase tracking-wider text-[#15803D] dark:text-emerald-400 font-bold" data-languages="st_diag_title">Session Diagnosis</span>
              <span id="diagXp" class="font-mono text-[10px] sm:text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-[#15803D] dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">+0 XP</span>
            </div>
            <h2 id="diagTopic" class="text-xl sm:text-3xl font-extrabold tracking-tight truncate"></h2>
            <p id="diagSummary" class="text-xs sm:text-sm text-[#5C605C] dark:text-[#A3AAA4] leading-relaxed"></p>
          </div>

          <div class="relative w-20 h-20 sm:w-24 sm:h-24 shrink-0 flex items-center justify-center">
            <svg class="w-20 h-20 sm:w-24 sm:h-24 -rotate-90" viewBox="0 0 100 100">
              <circle cx="50" cy="50" r="42" fill="none" stroke="currentColor" stroke-width="8" class="text-[#EFECE4] dark:text-[#232624]" />
              <circle id="scoreRingCircle" cx="50" cy="50" r="42" fill="none" stroke="currentColor" stroke-width="8" stroke-linecap="round"
                      stroke-dasharray="264" stroke-dashoffset="264" class="text-[#15803D] dark:text-emerald-400 transition-all duration-700" />
            </svg>
            <div class="absolute text-center">
              <div id="diagScore" class="font-mono text-lg sm:text-xl font-extrabold">0%</div>
            </div>
          </div>
        </div>

        <div id="compareCard" class="hidden rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
          <span class="font-bold text-[#15803D] dark:text-emerald-400" data-languages="st_compare_title">Progress vs. Last Attempt</span>
          <span id="compareText" class="font-mono font-semibold"></span>
        </div>

        <div id="replayCard" class="hidden rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B] p-4 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-bold flex items-center gap-2">
              <i data-lucide="headphones" class="w-4 h-4 text-[#15803D] dark:text-emerald-400"></i>
              <span data-languages="st_replay_title">Voice Replay & Silence Timeline</span>
              <span id="replayDurationBadge" class="font-mono text-[11px] px-2 py-0.5 rounded bg-white dark:bg-[#151816] border border-[#E5E1D8] dark:border-[#2A2E2B]"></span>
            </span>
            <div id="freezeMarkersList" class="flex flex-wrap gap-1.5"></div>
          </div>
          <audio id="replayAudio" controls class="w-full h-9"></audio>
        </div>

        <div class="grid md:grid-cols-3 gap-4">
          <div class="p-4 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/25 border border-emerald-200 dark:border-emerald-800/60 space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-[#15803D] dark:text-emerald-400 flex items-center gap-1.5">
              <i data-lucide="check-circle-2" class="w-4 h-4"></i> <span data-languages="st_nailed">Nailed It</span>
            </h3>
            <ul id="diagNailed" class="text-xs space-y-1.5 text-[#1E241E] dark:text-[#D5DAD6] list-disc list-inside"></ul>
          </div>

          <div class="p-4 rounded-xl bg-amber-50/50 dark:bg-amber-950/25 border border-amber-200 dark:border-amber-800/60 space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300 flex items-center gap-1.5">
              <i data-lucide="alert-triangle" class="w-4 h-4"></i> <span data-languages="st_unclear">Needs Clarity</span>
            </h3>
            <ul id="diagUnclear" class="text-xs space-y-1.5 text-[#2E271E] dark:text-[#D5DAD6] list-disc list-inside"></ul>
          </div>

          <div class="p-4 rounded-xl bg-rose-50/50 dark:bg-rose-950/25 border border-rose-200 dark:border-rose-800/60 space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300 flex items-center gap-1.5">
              <i data-lucide="x-circle" class="w-4 h-4"></i> <span data-languages="st_missing">Missing (Saved to Vault)</span>
            </h3>
            <ul id="diagMissing" class="text-xs space-y-1.5 text-[#2E1E22] dark:text-[#D5DAD6] list-disc list-inside"></ul>
          </div>
        </div>

        <div id="jargonCard" class="hidden rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 p-4 space-y-2.5">
          <div class="text-[11px] font-mono font-bold uppercase text-amber-800 dark:text-amber-300" data-languages="st_jargon_title">Plain-English Check</div>
          <p id="jargonText" class="text-xs leading-relaxed font-medium"></p>
          <div class="flex flex-col sm:flex-row gap-2">
            <input type="text" id="jargonInput" placeholder="Explain it simply in 1 sentence..."
                   class="flex-1 px-3 py-2 rounded-lg bg-white dark:bg-[#0D0F0E] border border-amber-200 dark:border-amber-800 text-xs outline-none" />
            <button type="button" onclick="submitJargon()" id="btnSubmitJargon"
                    class="px-4 py-2 rounded-lg bg-amber-700 hover:bg-amber-800 text-white text-xs font-bold transition">
              Check (+10 XP)
            </button>
          </div>
          <p id="jargonFeedback" class="text-xs font-semibold text-[#15803D] dark:text-emerald-400"></p>
        </div>

        <div class="rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B] p-4 space-y-3">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <div class="text-[11px] font-mono font-bold uppercase text-[#15803D] dark:text-emerald-400" data-languages="st_followup">Follow-Up Question & 45s Defense</div>
              <p id="diagFollowup" class="text-sm font-semibold mt-1"></p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <button type="button" onclick="readFollowupAloud()"
                      class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white dark:bg-[#151816] border border-[#DCD7CD] dark:border-[#2F3531] text-xs font-bold">
                <i data-lucide="volume-2" class="w-3.5 h-3.5 text-[#15803D] dark:text-emerald-400"></i>
                <span data-languages="st_read_aloud">Listen</span>
              </button>
              <button type="button" onclick="openDefenseBox()" id="btnOpenDefense"
                      class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#15803D] dark:bg-emerald-500 text-white dark:text-[#0D0F0E] text-xs font-bold">
                <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                <span data-languages="st_defend_btn">45s Defense</span>
              </button>
            </div>
          </div>

          <div id="defenseBox" class="hidden pt-2 border-t border-[#E5E1D8] dark:border-[#2A2E2B] space-y-2.5">
            <div class="flex items-center justify-between text-xs font-mono">
              <button type="button" onclick="toggleDefenseMic()" id="btnDefMic"
                      class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-white dark:bg-[#151816] border border-[#DCD7CD] dark:border-[#2F3531] font-bold transition">
                <i data-lucide="mic" class="w-3.5 h-3.5 text-[#15803D]"></i>
                <span id="defMicLabel" data-languages="st_speak_def">Speak Defense</span>
              </button>
              <span id="defenseTimerEl" class="font-bold text-amber-600 dark:text-amber-400">45s</span>
            </div>
            <textarea id="defenseInput" rows="3" data-languages-ph="st_def_ph" placeholder="Speak with the mic above or type your answer in 1-2 sentences..."
                      class="w-full px-3 py-2 rounded-lg bg-white dark:bg-[#0D0F0E] border border-[#DCD7CD] dark:border-[#2A2E2B] text-xs outline-none transition"></textarea>
            <div class="flex items-center justify-between gap-2">
              <span id="defenseResultText" class="text-xs font-medium text-[#15803D] dark:text-emerald-400"></span>
              <button type="button" onclick="submitDefense()" id="btnSubmitDefense"
                      class="px-4 py-2 rounded-lg bg-[#161816] dark:bg-[#F3F4F2] text-[#F6F4EF] dark:text-[#0D0F0E] text-xs font-bold" data-languages="st_defend_submit">
                Check Defense
              </button>
            </div>
          </div>
        </div>

        <details class="rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B]">
          <summary class="cursor-pointer px-4 py-3 text-xs font-bold flex items-center justify-between">
            <span class="inline-flex items-center gap-2">
              <i data-lucide="award" class="w-4 h-4 text-[#15803D] dark:text-emerald-400"></i>
              <span data-languages="st_model_toggle">Show Ideal 60s Model Answer</span>
            </span>
            <i data-lucide="chevron-down" class="w-4 h-4"></i>
          </summary>
          <div class="px-4 pb-4 pt-2 border-t border-[#E5E1D8] dark:border-[#2A2E2B] space-y-2">
            <p id="diagModelAnswer" class="text-xs leading-relaxed text-[#2E312E] dark:text-[#D5DAD6]"></p>
          </div>
        </details>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-[#EFECE4] dark:border-[#232624]">
          <div class="flex items-center gap-2.5">
            <span class="text-xs font-semibold text-[#5C605C] dark:text-[#9CA39D]" data-languages="st_stress_after">How stressed do you feel now?</span>
            <div class="flex items-center gap-1" id="stressAfterGroup">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <button type="button" onclick="saveStressAfter(<?= $i ?>)" data-sa="<?= $i ?>"
                        class="w-7 h-7 rounded-lg text-xs font-mono font-bold border bg-[#FAF9F6] dark:bg-[#0D0F0E] border-[#DCD7CD] dark:border-[#2A2E2B] hover:border-[#15803D] transition">
                  <?= $i ?>
                </button>
              <?php endfor; ?>
            </div>
            <span id="stressSavedMsg" class="text-[11px] font-mono text-[#15803D] dark:text-emerald-400"></span>
          </div>

          <div class="grid grid-cols-1 sm:flex items-center gap-2">
            <button type="button" onclick="downloadOfflineCheatSheet()"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#DCD7CD] dark:border-[#2F3531] text-xs font-bold">
              <i data-lucide="download" class="w-3.5 h-3.5 text-[#15803D] dark:text-emerald-400"></i>
              <span data-languages="st_download_sheet">Offline Cheat Sheet (.html)</span>
            </button>
            <button type="button" onclick="resetForNewRun()"
                    class="px-4 py-2.5 rounded-xl bg-[#161816] dark:bg-[#F3F4F2] text-[#F6F4EF] dark:text-[#0D0F0E] text-xs font-bold text-center" data-languages="st_new_run">
              Practice Again
            </button>
            <a href="dashboard.php" class="px-4 py-2.5 rounded-xl border border-[#DCD7CD] dark:border-[#2F3531] text-xs font-bold text-center" data-languages="st_back">
              Back to Dashboard
            </a>
          </div>
        </div>

      </div>
    </section>

  </main>

  <div id="panicModal" class="hidden fixed inset-0 z-50 bg-[#0D0F0E]/90 backdrop-blur-md flex items-center justify-center p-5">
    <div class="max-w-md w-full rounded-3xl bg-[#151816] border border-[#2A2E2B] p-7 text-center text-[#F3F4F2] space-y-6 shadow-2xl">
      <div class="text-xs font-mono uppercase tracking-widest text-emerald-400" data-languages="st_panic_title">Panic Reset • 4-4-4 Breathing</div>
      <div class="w-32 h-32 sm:w-36 sm:h-36 mx-auto rounded-full bg-emerald-500/10 border-2 border-emerald-400 flex flex-col items-center justify-center calm-circle">
        <span id="panicPhaseText" class="text-lg font-bold text-white">Inhale</span>
        <span id="panicTimerText" class="font-mono text-xs text-emerald-300 mt-1">15s</span>
      </div>
      <p class="text-xs text-[#A3AAA4] leading-relaxed" data-languages="st_panic_desc">
        You do not need to remember everything at once. Breathe gently and continue with one simple idea.
      </p>
      <button type="button" onclick="closePanicReset()" data-languages="st_panic_ready"
              class="w-full py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-[#0D0F0E] font-bold text-sm transition">
        I'm Ready — Continue
      </button>
    </div>
  </div>

  <script>
    lucide.createIcons();

    const GAP_ID = <?= $gapId ?>;
    const EXAM_DURATION_SEC = 90;
    const LOCALE_MAP = { en: 'en-US', pl: 'pl-PL', es: 'es-ES', de: 'de-DE' };

    function getNodePositions() {
      if (window.innerWidth < 640) {
        return [
          { xPct: 26, yPct: 17, svgX: 156, svgY: 58 },
          { xPct: 74, yPct: 17, svgX: 444, svgY: 58 },
          { xPct: 26, yPct: 72, svgX: 156, svgY: 245 },
          { xPct: 50, yPct: 89, svgX: 300, svgY: 302 },
          { xPct: 74, yPct: 72, svgX: 444, svgY: 245 }
        ];
      }
      return [
        { xPct: 20, yPct: 19, svgX: 120, svgY: 65 },
        { xPct: 80, yPct: 19, svgX: 480, svgY: 65 },
        { xPct: 18, yPct: 70, svgX: 108, svgY: 238 },
        { xPct: 50, yPct: 85, svgX: 300, svgY: 289 },
        { xPct: 82, yPct: 70, svgX: 492, svgY: 238 }
      ];
    }

    let styleMode = 'feynman';
    let inputMode = 'voice';
    let pressureMode = 'chill';
    let depthMode = 'overview';
    let stressBefore = 3;
    let imageBase64 = '';
    let preparedContextSummary = '';
    let concepts = [];
    let unlockedIds = new Set();
    let askedQuestions = [];
    let partnerVoiceEnabled = true;

    let hasStartedRun = false;
    let isSessionActive = false;
    let isPaused = false;
    let manualPausedAt = 0;
    let gracePeriodUntil = 0;
    let elapsedSec = 0;
    let hesitationsCount = 0;
    let panicResetsUsed = 0;
    let freezeTimestamps = [];
    let timerInterval = null;
    let monitorInterval = null;
    let lastActivityAt = Date.now();
    let freezeTriggeredForPause = false;
    let backspaceBurst = 0;
    let lastBackspaceAt = 0;

    let qaTurnInterval = null;
    let qaTurnSec = 30;
    let defenseStarted = false;
    let defenseLocked = false;
    let currentSessionId = 0;
    let lastDiagnosis = null;
    let mediaStream = null;
    let mediaRecorder = null;
    let audioChunks = [];
    let recordedAudioUrl = '';
    let audioCtx = null;
    let analyser = null;
    let animFrame = null;
    let recognition = null;
    let committedTranscript = '';
    let smoothVol = 0;

    let ambientCtx = null;
    let ambientNode = null;
    let clockInterval = null;
    let tickStep = 0;

    let availableVoices = [];
    if (window.speechSynthesis) {
      availableVoices = window.speechSynthesis.getVoices();
      window.speechSynthesis.onvoiceschanged = () => {
        availableVoices = window.speechSynthesis.getVoices();
      };
    }

    const expBox = document.getElementById('explanationInput');

    function dict() {
      return (typeof TRANSLATIONS !== 'undefined' && TRANSLATIONS[getCurrentLang()]) || TRANSLATIONS.en;
    }

    function pickTopic(t) { document.getElementById('topicInput').value = t; }

    function setStressBefore(val) {
      stressBefore = val;
      document.querySelectorAll('[data-sb]').forEach(b => {
        const active = Number(b.getAttribute('data-sb')) === val;
        b.className = active
          ? 'w-7 h-7 rounded-lg text-xs font-mono font-bold border transition bg-[#161816] text-white dark:bg-emerald-500 dark:text-[#0D0F0E] border-transparent'
          : 'w-7 h-7 rounded-lg text-xs font-mono font-bold border transition bg-[#FAF9F6] dark:bg-[#0D0F0E] border-[#DCD7CD] dark:border-[#2A2E2B] text-[#5C605C]';
      });
    }

    function setStyleMode(m) {
      styleMode = m;
      const isF = m === 'feynman';
      document.getElementById('styleBtnFeynman').className = isF ? 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition text-center' : 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition text-center';
      document.getElementById('styleBtnQa').className = !isF ? 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition text-center' : 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition text-center';
    }

    function setInputMode(m) {
      inputMode = m;
      const isV = m === 'voice';
      document.getElementById('voicePanel').classList.toggle('hidden', !isV);
      document.getElementById('typedControls').classList.toggle('hidden', isV);
      document.getElementById('modeBtnVoice').className = isV ? 'flex-1 inline-flex items-center justify-center gap-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition' : 'flex-1 inline-flex items-center justify-center gap-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition';
      document.getElementById('modeBtnTyped').className = !isV ? 'flex-1 inline-flex items-center justify-center gap-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition' : 'flex-1 inline-flex items-center justify-center gap-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition';
    }

    function setPressureMode(m) {
      pressureMode = m;
      const isC = m === 'chill';
      document.getElementById('pressBtnChill').className = isC ? 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition text-center' : 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition text-center';
      document.getElementById('pressBtnExam').className = !isC ? 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition text-center' : 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition text-center';
      updateTimerDisplay();
    }

    function setDepthMode(d) {
      depthMode = d;
      const isO = d === 'overview';
      document.getElementById('depthBtnOverview').className = isO ? 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition text-center' : 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition text-center';
      document.getElementById('depthBtnDetailed').className = !isO ? 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold bg-white dark:bg-[#1F2421] shadow-sm transition text-center' : 'flex-1 py-2 px-2 rounded-lg text-[11px] font-bold text-[#5C605C] dark:text-[#9CA39D] transition text-center';
    }

    function togglePartnerMute() {
      partnerVoiceEnabled = !partnerVoiceEnabled;
      document.getElementById('iconVoiceOn').classList.toggle('hidden', !partnerVoiceEnabled);
      document.getElementById('iconVoiceOff').classList.toggle('hidden', partnerVoiceEnabled);
      if (!partnerVoiceEnabled && window.speechSynthesis) window.speechSynthesis.cancel();
    }

    function stopAmbience() {
      clearInterval(clockInterval);
      clockInterval = null;
      if (ambientNode) { try { ambientNode.stop(); } catch (e) {} ambientNode = null; }
      if (ambientCtx) { try { ambientCtx.close(); } catch (e) {} ambientCtx = null; }
    }

    function playMechanicalTick() {
      if (!ambientCtx) return;
      tickStep++;
      const dur = Math.floor(ambientCtx.sampleRate * 0.012);
      const buf = ambientCtx.createBuffer(1, dur, ambientCtx.sampleRate);
      const ch = buf.getChannelData(0);
      for (let i = 0; i < dur; i++) {
        ch[i] = (Math.random() * 2 - 1) * Math.exp(-i / (dur * 0.22));
      }
      const src = ambientCtx.createBufferSource();
      src.buffer = buf;
      const filter = ambientCtx.createBiquadFilter();
      filter.type = 'bandpass';
      filter.frequency.value = (tickStep % 2 === 0) ? 2400 : 1850;
      filter.Q.value = 3.2;
      const gain = ambientCtx.createGain();
      gain.gain.value = 0.25;
      src.connect(filter);
      filter.connect(gain);
      gain.connect(ambientCtx.destination);
      src.start();
    }

    function updateAmbience() {
      stopAmbience();
      const mode = document.getElementById('ambienceSelect').value;
      if (mode === 'none') return;
      ambientCtx = new (window.AudioContext || window.webkitAudioContext)();
      if (mode === 'rain') {
        const bufSize = ambientCtx.sampleRate * 3;
        const buf = ambientCtx.createBuffer(1, bufSize, ambientCtx.sampleRate);
        const data = buf.getChannelData(0);
        let lastOut = 0;
        for (let i = 0; i < bufSize; i++) {
          const white = Math.random() * 2 - 1;
          data[i] = (lastOut + 0.02 * white) / 1.02;
          lastOut = data[i];
        }
        const src = ambientCtx.createBufferSource();
        src.buffer = buf;
        src.loop = true;
        const filter = ambientCtx.createBiquadFilter();
        filter.type = 'lowpass';
        filter.frequency.value = 420;
        const gain = ambientCtx.createGain();
        gain.gain.value = 0.018;
        src.connect(filter);
        filter.connect(gain);
        gain.connect(ambientCtx.destination);
        src.start();
        ambientNode = src;
      } else if (mode === 'clock') {
        playMechanicalTick();
        clockInterval = setInterval(playMechanicalTick, 1000);
      }
    }

    function playSoftChime() {
      try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(660, ctx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.14);
        gain.gain.setValueAtTime(0.05, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.35);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.36);
      } catch (e) {}
    }

    async function enterZenStudio(isSample = false) {
      let topic = document.getElementById('topicInput').value.trim();
      const notes = document.getElementById('notesInput').value.trim();
      const errEl = document.getElementById('setupError');
      errEl.textContent = '';

      if (!topic && !notes && !imageBase64) {
        errEl.textContent = 'Please enter a topic, paste notes, or attach a photo.';
        return;
      }

      hasStartedRun = false;
      isSessionActive = false;
      isPaused = false;
      manualPausedAt = 0;
      elapsedSec = 0;
      hesitationsCount = 0;
      panicResetsUsed = 0;
      freezeTimestamps = [];
      recordedAudioUrl = '';
      audioChunks = [];
      askedQuestions = [];
      preparedContextSummary = '';
      defenseStarted = false;
      defenseLocked = false;
      expBox.readOnly = false;
      clearInterval(qaTurnInterval);
      document.getElementById('qaPaceWrap').classList.add('hidden');
      document.getElementById('timeUpNotice').classList.add('hidden');
      document.getElementById('freezeAlertBanner').classList.add('hidden');
      document.getElementById('voiceBrowserNotice').classList.add('hidden');
      document.getElementById('freezeCountEl').textContent = '0';
      updateTimerDisplay();

      const displayTopic = topic || (imageBase64 ? 'Photo Notes' : 'Class Notes');
      concepts = [];
      unlockedIds = new Set();
      document.getElementById('zenTopicTitle').textContent = displayTopic;
      document.getElementById('centerHub').textContent = displayTopic;
      document.getElementById('zenStyleBadge').textContent =
        (styleMode === 'qa' ? 'Q&A' : 'FEYNMAN') + ' • ' + (depthMode === 'detailed' ? 'DETAILED' : 'OVERVIEW');

      document.getElementById('setupCard').classList.add('hidden');
      document.getElementById('zenWorkspace').classList.remove('hidden');
      document.getElementById('constellationLoader').classList.remove('hidden');
      if (typeof applyTranslations === 'function') applyTranslations();

      renderConstellation();
      resizeWaveCanvas();
      renderWaveLoop();

      try {
        const res = await fetch('api/prepare.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            topic,
            notes,
            image_base64: imageBase64,
            language: getCurrentLang(),
            depth: depthMode
          })
        });
        const data = await res.json();
        if (data.ok) {
          concepts = Array.isArray(data.concepts) ? data.concepts : [];
          preparedContextSummary = data.context_summary || '';
          if (data.detected_topic && (!topic || imageBase64)) {
            topic = data.detected_topic;
            document.getElementById('topicInput').value = topic;
            document.getElementById('zenTopicTitle').textContent = topic;
            document.getElementById('centerHub').textContent = topic;
          }
        }
      } catch (e) {
        concepts = [];
      }

      document.getElementById('constellationLoader').classList.add('hidden');
      renderConstellation();

      if (styleMode === 'qa' && !isSample) {
        askPartnerQuestion(true);
      }
    }

    function exitZenStudio() {
      stopVoiceRecording();
      stopTimers();
      clearInterval(qaTurnInterval);
      if (window.speechSynthesis) window.speechSynthesis.cancel();
      document.getElementById('zenWorkspace').classList.add('hidden');
      document.getElementById('setupCard').classList.remove('hidden');
    }

    function renderConstellation() {
      const svg = document.getElementById('constellationSvg');
      const container = document.getElementById('constellationNodes');
      if (!svg || !container) return;
      svg.innerHTML = '';
      container.innerHTML = '';

      const isDark = document.documentElement.classList.contains('dark');
      const conceptWord = dict().st_concept_lbl || 'Concept';
      const positions = getNodePositions();

      concepts.slice(0, 5).forEach((c, idx) => {
        const pos = positions[idx];
        const unlocked = unlockedIds.has(c.id);

        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        const midX = (300 + pos.svgX) / 2;
        const midY = (156 + pos.svgY) / 2 - 16;
        path.setAttribute('d', `M 300 156 Q ${midX} ${midY} ${pos.svgX} ${pos.svgY}`);
        path.setAttribute('fill', 'none');
        path.setAttribute('stroke', unlocked ? (isDark ? '#34D399' : '#15803D') : (isDark ? '#2A2E2B' : '#DCD7CD'));
        path.setAttribute('stroke-width', unlocked ? '2.5' : '1.5');
        if (unlocked) path.setAttribute('class', 'svg-flow');
        svg.appendChild(path);

        const card = document.createElement('div');
        card.style.left = pos.xPct + '%';
        card.style.top = pos.yPct + '%';
        card.style.transform = 'translate(-50%, -50%)';
        card.className = unlocked
          ? 'absolute pointer-events-auto px-2.5 sm:px-3.5 py-1.5 sm:py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/90 border-2 border-[#15803D] dark:border-emerald-400 text-[#15803D] dark:text-emerald-300 text-[10px] sm:text-xs font-bold shadow-md text-center leading-tight max-w-[126px] sm:max-w-[185px] node-unlocked'
          : 'absolute pointer-events-auto px-2.5 sm:px-3.5 py-1.5 sm:py-2 rounded-xl bg-white/95 dark:bg-[#151816]/95 border border-[#DCD7CD] dark:border-[#2F3531] text-[#6B706B] dark:text-[#8E958F] text-[10px] sm:text-xs font-mono font-bold text-center whitespace-nowrap shadow-sm';
        card.textContent = unlocked ? '✓ ' + c.label : `🔒 ${conceptWord} #${idx + 1}`;
        container.appendChild(card);
      });

      document.getElementById('unlockedCountEl').textContent = `${unlockedIds.size}/${Math.max(1, concepts.length)}`;
    }

    function checkKeywordUnlocks(text) {
      if (!text || concepts.length === 0) return;
      const lower = text.toLowerCase();
      let changed = false;

      concepts.forEach(c => {
        if (unlockedIds.has(c.id)) return;
        const kws = Array.isArray(c.keywords) ? c.keywords : [];
        if (kws.some(k => k && lower.includes(String(k).toLowerCase()))) {
          unlockedIds.add(c.id);
          changed = true;
          playSoftChime();
        }
      });

      if (changed) renderConstellation();
    }

    function startQaTurnPace() {
      const wrap = document.getElementById('qaPaceWrap');
      wrap.classList.remove('hidden');
      document.getElementById('qaRoundLabel').textContent = `Question #${askedQuestions.length}`;
      qaTurnSec = 30;
      document.getElementById('qaPaceTimer').textContent = '30s turn';
      document.getElementById('qaPaceBar').style.width = '100%';
      clearInterval(qaTurnInterval);
      qaTurnInterval = setInterval(() => {
        if (isPaused) return;
        qaTurnSec = Math.max(0, qaTurnSec - 1);
        document.getElementById('qaPaceTimer').textContent = `${qaTurnSec}s turn`;
        document.getElementById('qaPaceBar').style.width = `${Math.round((qaTurnSec / 30) * 100)}%`;
        if (qaTurnSec === 0) clearInterval(qaTurnInterval);
      }, 1000);
    }

    async function askPartnerQuestion(speakAloud = true) {
      const btn = document.getElementById('btnAskPartner');
      btn.disabled = true;
      const feed = document.getElementById('partnerFeed');
      const loadingBubble = document.createElement('div');
      loadingBubble.className = 'p-2.5 rounded-xl bg-[#FAF9F6] dark:bg-[#1B1F1C] border border-[#E5E1D8] dark:border-[#2A2E2B] text-[#6B706B] italic flex items-center gap-2';
      loadingBubble.innerHTML = '<span class="w-3 h-3 rounded-full border-2 border-emerald-400 border-t-transparent animate-spin"></span> ...';
      feed.appendChild(loadingBubble);
      feed.scrollTop = feed.scrollHeight;

      const topic = document.getElementById('topicInput').value.trim();
      const lockedLabels = concepts.filter(c => !unlockedIds.has(c.id)).map(c => c.label);

      try {
        const res = await fetch('api/partner.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            topic,
            context_summary: preparedContextSummary || document.getElementById('notesInput').value.trim(),
            transcript: expBox.value.trim(),
            locked_labels: lockedLabels,
            asked_questions: askedQuestions,
            language: getCurrentLang(),
            depth: depthMode
          })
        });
        const data = await res.json();
        loadingBubble.remove();
        if (data.ok && data.reply) {
          askedQuestions.push(data.reply);
          const bubble = document.createElement('div');
          bubble.className = 'p-3 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/70 text-[#1E241E] dark:text-[#D5DAD6]';
          bubble.innerHTML = `<span class="font-mono text-[10px] font-bold text-[#15803D] dark:text-emerald-400 mr-1.5">Q${askedQuestions.length}:</span>` +
                             bubbleEscape(data.reply);
          feed.appendChild(bubble);
          feed.scrollTop = feed.scrollHeight;
          startQaTurnPace();
          if (speakAloud && partnerVoiceEnabled) speakText(data.reply);
        }
      } catch (e) {
        loadingBubble.remove();
      }
      btn.disabled = false;
    }

    function bubbleEscape(str) {
      const div = document.createElement('div');
      div.textContent = str;
      return div.innerHTML;
    }

    function getBestVoice(langCode) {
      const voices = (window.speechSynthesis && window.speechSynthesis.getVoices().length)
        ? window.speechSynthesis.getVoices()
        : availableVoices;
      if (!voices || !voices.length) return null;

      const prefix = langCode.toLowerCase().slice(0, 2);
      const matching = voices.filter(v => v.lang && v.lang.toLowerCase().replace('_', '-').startsWith(prefix));
      if (!matching.length) return null;

      matching.sort((a, b) => {
        const score = v => {
          let s = 0;
          const n = (v.name + ' ' + (v.voiceURI || '')).toLowerCase();
          if (n.includes('desktop') || n.includes('sapi')) s -= 600;
          if (n.includes('natural') || n.includes('online') || n.includes('neural')) s += 500;
          if (n.includes('google')) s += 400;
          if (n.includes('zofia') || n.includes('agnieszka') || n.includes('paulina') || n.includes('jenny') || n.includes('aria') || n.includes('female')) s += 60;
          if (n.includes('marek') || n.includes('adam') || n.includes('david') || (n.includes('male') && !n.includes('female'))) s -= 80;
          return s;
        };
        return score(b) - score(a);
      });
      return matching[0];
    }

    function speakText(text) {
      if (!text || !window.speechSynthesis || !partnerVoiceEnabled) return;
      window.speechSynthesis.cancel();
      const voices = window.speechSynthesis.getVoices();
      if (!voices || voices.length === 0) {
        setTimeout(() => speakText(text), 180);
        return;
      }
      const u = new SpeechSynthesisUtterance(text);
      const langCode = getCurrentLang();
      u.lang = LOCALE_MAP[langCode] || 'en-US';
      const best = getBestVoice(langCode);
      if (best) u.voice = best;
      u.rate = 1.0;
      u.pitch = 1.0;
      window.speechSynthesis.speak(u);
    }

    function updateTimerDisplay() {
      const displaySec = pressureMode === 'exam' ? Math.max(0, EXAM_DURATION_SEC - elapsedSec) : elapsedSec;
      const m = String(Math.floor(displaySec / 60)).padStart(2, '0');
      const s = String(displaySec % 60).padStart(2, '0');
      const el = document.getElementById('timerDisplay');
      el.textContent = `${m}:${s}`;
      el.classList.toggle('text-rose-500', pressureMode === 'exam' && displaySec <= 12);
    }

    function handleExamTimeExpired() {
      stopVoiceRecording();
      stopTimers();
      expBox.readOnly = true;
      document.getElementById('timeUpNotice').classList.remove('hidden');
      document.getElementById('btnTypedStart').classList.add('hidden');
    }

    function startTimers() {
      stopTimers();
      isSessionActive = true;
      lastActivityAt = Date.now();
      gracePeriodUntil = Date.now() + 5000; // 5s grace window so freeze NEVER triggers at start!
      freezeTriggeredForPause = false;
      document.getElementById('freezeAlertBanner').classList.add('hidden');

      timerInterval = setInterval(() => {
        if (isPaused) return;
        elapsedSec++;
        updateTimerDisplay();
        if (pressureMode === 'exam' && elapsedSec >= EXAM_DURATION_SEC) {
          handleExamTimeExpired();
        }
      }, 1000);

      monitorInterval = setInterval(() => {
        if (!isSessionActive || isPaused || Date.now() < gracePeriodUntil) return;
        const idleMs = Date.now() - lastActivityAt;
        const limitMs = inputMode === 'voice' ? 7000 : 8000;
        if (idleMs > limitMs && !freezeTriggeredForPause) {
          freezeTriggeredForPause = true;
          registerFreeze();
        }
      }, 500);
    }

    function stopTimers() {
      isSessionActive = false;
      clearInterval(timerInterval);
      clearInterval(monitorInterval);
    }

    function registerFreeze(customMsg = null) {
      hesitationsCount++;
      freezeTimestamps.push(elapsedSec);
      document.getElementById('freezeCountEl').textContent = hesitationsCount;
      if (customMsg) document.getElementById('freezeAlertText').textContent = customMsg;
      document.getElementById('freezeAlertBanner').classList.remove('hidden');
    }

    // Auto-start typed timer if student simply starts typing in Typed Mode!
    expBox.addEventListener('input', () => {
      if (expBox.readOnly) return;
      if (inputMode === 'typed' && !isSessionActive && !hasStartedRun) {
        startTypedSession();
      }
      checkKeywordUnlocks(expBox.value);
      lastActivityAt = Date.now();
      freezeTriggeredForPause = false;
      document.getElementById('freezeAlertBanner').classList.add('hidden');
    });

    expBox.addEventListener('keydown', (e) => {
      if (!isSessionActive || inputMode !== 'typed' || expBox.readOnly) return;
      if (e.key === 'Backspace') {
        const now = Date.now();
        backspaceBurst = (now - lastBackspaceAt < 4000) ? backspaceBurst + 1 : 1;
        lastBackspaceAt = now;
        if (backspaceBurst >= 8 && !freezeTriggeredForPause && Date.now() > gracePeriodUntil) {
          freezeTriggeredForPause = true;
          registerFreeze(dict().st_freeze_alert);
        }
      }
    });

    function startTypedSession() {
      if (expBox.readOnly) return;
      if (!hasStartedRun) {
        elapsedSec = 0;
        hesitationsCount = 0;
        freezeTimestamps = [];
        hasStartedRun = true;
      }
      document.getElementById('btnTypedStart').classList.add('hidden');
      startTimers();
      expBox.focus();
    }

    async function toggleVoiceRecording() {
      if (isSessionActive && mediaStream) stopVoiceRecording();
      else await startVoiceRecording();
    }

    async function startVoiceRecording() {
      if (expBox.readOnly) return;
      document.getElementById('studioError').textContent = '';
      try {
        mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
      } catch (err) {
        document.getElementById('studioError').textContent = 'Microphone blocked. Switch to Typed Mode!';
        return;
      }

      if (!hasStartedRun) {
        elapsedSec = 0;
        hesitationsCount = 0;
        freezeTimestamps = [];
        audioChunks = [];
        recordedAudioUrl = '';
        hasStartedRun = true;
        document.getElementById('freezeCountEl').textContent = '0';
      } else if (manualPausedAt && (Date.now() - manualPausedAt > 5000)) {
        registerFreeze();
      }
      manualPausedAt = 0;
      committedTranscript = expBox.value.trim();

      if (window.MediaRecorder) {
        try {
          mediaRecorder = new MediaRecorder(mediaStream);
          mediaRecorder.ondataavailable = e => { if (e.data.size > 0) audioChunks.push(e.data); };
          mediaRecorder.onstop = () => {
            if (audioChunks.length > 0) {
              recordedAudioUrl = URL.createObjectURL(new Blob(audioChunks, { type: 'audio/webm' }));
            }
          };
          mediaRecorder.start();
        } catch (e) {}
      }

      audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      const source = audioCtx.createMediaStreamSource(mediaStream);
      analyser = audioCtx.createAnalyser();
      analyser.fftSize = 128;
      source.connect(analyser);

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
          const combined = committedTranscript + (interim ? ' ' + interim : '');
          expBox.value = combined;
          checkKeywordUnlocks(combined);
          lastActivityAt = Date.now();
          freezeTriggeredForPause = false;
          document.getElementById('freezeAlertBanner').classList.add('hidden');
        };
        recognition.onerror = (ev) => {
          if (ev.error === 'network' || ev.error === 'not-allowed' || ev.error === 'service-not-allowed') {
            document.getElementById('voiceBrowserNotice').classList.remove('hidden');
          }
        };
        recognition.onend = () => { if (isSessionActive && !isPaused) { try { recognition.start(); } catch (e) {} } };
        try { recognition.start(); } catch (e) { document.getElementById('voiceBrowserNotice').classList.remove('hidden'); }
      } else {
        document.getElementById('voiceBrowserNotice').classList.remove('hidden');
      }

      document.getElementById('constellationBox').classList.add('ring-2', 'ring-rose-500/60', 'border-rose-500');
      const btn = document.getElementById('btnRecordToggle');
      btn.className = 'w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm transition shadow-sm animate-pulse';
      document.getElementById('btnRecordLabel').textContent = '● ' + dict().st_stop_voice;
      startTimers();
    }

    function stopVoiceRecording() {
      if (isSessionActive) manualPausedAt = Date.now();
      stopTimers();
      if (recognition) { try { recognition.onend = null; recognition.stop(); } catch (e) {} recognition = null; }
      if (mediaRecorder && mediaRecorder.state !== 'inactive') { try { mediaRecorder.stop(); } catch (e) {} }
      if (mediaStream) { mediaStream.getTracks().forEach(t => t.stop()); mediaStream = null; }
      if (audioCtx) { try { audioCtx.close(); } catch (e) {} audioCtx = null; }
      analyser = null;
      smoothVol = 0;
      document.getElementById('centerHub').style.transform = 'translate(-50%, -50%) scale(1)';
      document.getElementById('constellationBox').classList.remove('ring-2', 'ring-rose-500/60', 'border-rose-500');

      const btn = document.getElementById('btnRecordToggle');
      btn.className = 'w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-[#15803D] hover:bg-[#166534] dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-[#0D0F0E] font-bold text-sm transition shadow-sm';
      document.getElementById('btnRecordLabel').textContent = dict().st_start_voice;
    }

    function resizeWaveCanvas() {
      const canvas = document.getElementById('waveCanvas');
      if (!canvas) return;
      const rect = canvas.getBoundingClientRect();
      const dpr = window.devicePixelRatio || 1;
      canvas.width = Math.max(260, Math.floor(rect.width * dpr));
      canvas.height = Math.max(44, Math.floor(rect.height * dpr));
      canvas.getContext('2d').setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function renderWaveLoop() {
      const canvas = document.getElementById('waveCanvas');
      if (!canvas || document.getElementById('zenWorkspace').classList.contains('hidden')) return;

      const rect = canvas.getBoundingClientRect();
      const w = rect.width;
      const h = rect.height;
      const ctx = canvas.getContext('2d');
      const isDark = document.documentElement.classList.contains('dark');
      ctx.clearRect(0, 0, w, h);

      let rawVol = 0;
      const bars = window.innerWidth < 500 ? 28 : 48;
      const bins = new Uint8Array(64);
      if (analyser && isSessionActive && !isPaused) {
        analyser.getByteFrequencyData(bins);
        let sum = 0;
        for (let i = 0; i < 36; i++) sum += bins[i];
        rawVol = sum / 36;
        if (rawVol > 14) {
          lastActivityAt = Date.now();
          freezeTriggeredForPause = false;
          document.getElementById('freezeAlertBanner').classList.add('hidden');
        }
      }
      smoothVol += (rawVol - smoothVol) * 0.2;

      const hubScale = 1 + Math.min(0.14, smoothVol * 0.0018);
      document.getElementById('centerHub').style.transform = `translate(-50%, -50%) scale(${hubScale.toFixed(3)})`;

      const dot = document.getElementById('flowDot');
      const statusTxt = document.getElementById('flowStatusText');
      const d = dict();
      if (!isSessionActive) {
        dot.className = 'w-2 h-2 rounded-full bg-[#8A8E8A]';
        statusTxt.textContent = d.st_ready || 'Ready';
      } else if (isPaused) {
        dot.className = 'w-2 h-2 rounded-full bg-amber-400';
        statusTxt.textContent = d.st_paused || 'Paused';
      } else if (Date.now() > gracePeriodUntil && Date.now() - lastActivityAt > 7000) {
        dot.className = 'w-2 h-2 rounded-full bg-rose-500 animate-ping';
        statusTxt.textContent = d.st_freeze_dot || 'Freeze detected';
      } else {
        dot.className = 'w-2 h-2 rounded-full bg-rose-500 animate-pulse';
        statusTxt.textContent = d.st_listening || 'Listening live';
      }

      const barW = w / bars;
      for (let i = 0; i < bars; i++) {
        const val = isSessionActive ? bins[i % 36] : 10;
        const barH = Math.max(4, (val / 255) * (h - 8));
        ctx.fillStyle = isDark ? 'rgba(52, 211, 153, 0.5)' : 'rgba(21, 128, 61, 0.35)';
        ctx.fillRect(i * barW + 2, h - barH, Math.max(2, barW - 4), barH);
      }

      animFrame = requestAnimationFrame(renderWaveLoop);
    }

    let panicTimer = null;
    function openPanicReset() {
      isPaused = true;
      panicResetsUsed++;
      document.getElementById('panicModal').classList.remove('hidden');
      let left = 15;
      const phases = dict().breath_phases || ['Inhale', 'Hold', 'Exhale'];
      document.getElementById('panicTimerText').textContent = `${left}s`;
      document.getElementById('panicPhaseText').textContent = phases[0];

      clearInterval(panicTimer);
      panicTimer = setInterval(() => {
        left--;
        document.getElementById('panicTimerText').textContent = `${Math.max(0, left)}s`;
        document.getElementById('panicPhaseText').textContent = phases[Math.floor((15 - left) / 4) % phases.length];
        if (left <= 0) closePanicReset();
      }, 1000);
    }

    function closePanicReset() {
      clearInterval(panicTimer);
      document.getElementById('panicModal').classList.add('hidden');
      isPaused = false;
      lastActivityAt = Date.now();
      gracePeriodUntil = Date.now() + 4000;
      freezeTriggeredForPause = false;
      document.getElementById('freezeAlertBanner').classList.add('hidden');
    }

    function handleImageUpload(e) {
      const file = e.target.files[0];
      if (!file) { imageBase64 = ''; return; }
      const reader = new FileReader();
      reader.onload = ev => {
        const img = new Image();
        img.onload = () => {
          const maxW = 1024;
          const scale = img.width > maxW ? maxW / img.width : 1;
          const c = document.createElement('canvas');
          c.width = img.width * scale;
          c.height = img.height * scale;
          c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
          imageBase64 = c.toDataURL('image/jpeg', 0.75);
          document.getElementById('imageStatus').textContent = `Ready (${Math.round(imageBase64.length / 1024)} KB)`;
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    }

    async function quickSampleLaunch() {
      const lang = getCurrentLang();
      if (lang === 'pl') {
        document.getElementById('topicInput').value = 'Fotosynteza';
        expBox.value = 'Fotosynteza zachodzi w chloroplastach roślin. Roślina pobiera wodę i dwutlenek węgla przy świetle słonecznym i wytwarza glukozę oraz tlen.';
      } else {
        document.getElementById('topicInput').value = 'Photosynthesis';
        expBox.value = 'Photosynthesis happens inside plant chloroplasts. Using sunlight, plants absorb water and carbon dioxide to produce glucose sugar and release oxygen.';
      }
      await enterZenStudio(true);
      elapsedSec = 38;
      hesitationsCount = 1;
      freezeTimestamps = [19];
      hasStartedRun = true;
      checkKeywordUnlocks(expBox.value);
      updateTimerDisplay();
      document.getElementById('freezeCountEl').textContent = '1';
    }

    async function submitForDiagnosis() {
      if (isSessionActive && mediaStream) stopVoiceRecording();
      stopTimers();
      clearInterval(qaTurnInterval);
      stopAmbience();
      if (window.speechSynthesis) window.speechSynthesis.cancel();

      const topic = document.getElementById('topicInput').value.trim() || 'Uploaded Notes';
      const transcript = expBox.value.trim();
      const notes = document.getElementById('notesInput').value.trim();
      const errEl = document.getElementById('studioError');
      errEl.textContent = '';

      if (transcript.length < 15) {
        errEl.textContent = 'Please add a bit more explanation before diagnosing.';
        return;
      }

      document.getElementById('zenWorkspace').classList.add('hidden');
      document.getElementById('loadingSection').classList.remove('hidden');

      try {
        const res = await fetch('api/analyze.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'diagnose',
            topic,
            notes,
            image_base64: imageBase64,
            mode: inputMode,
            pressure_mode: pressureMode,
            depth: depthMode,
            language: getCurrentLang(),
            transcript,
            duration_sec: Math.max(10, elapsedSec),
            hesitations_count: hesitationsCount,
            panic_resets_used: panicResetsUsed,
            stress_before: stressBefore,
            gap_id: GAP_ID
          })
        });

        const data = await res.json();
        if (!data.ok) throw new Error(data.error || 'Analysis failed.');

        currentSessionId = data.session_id;
        lastDiagnosis = { topic, ...data.diagnosis };
        renderDiagnosis(topic, data.diagnosis, data.xp_earned || 0, data.previous_attempt);
      } catch (err) {
        document.getElementById('loadingSection').classList.add('hidden');
        document.getElementById('zenWorkspace').classList.remove('hidden');
        errEl.textContent = err.message;
      }
    }

    function renderDiagnosis(topic, d, xpEarned, prev) {
      document.getElementById('loadingSection').classList.add('hidden');
      document.getElementById('diagnosisSection').classList.remove('hidden');

      document.getElementById('diagTopic').textContent = topic;
      document.getElementById('diagSummary').textContent = d.summary || '';
      document.getElementById('diagScore').textContent = `${d.score}%`;
      document.getElementById('diagXp').textContent = `+${xpEarned} XP`;
      document.getElementById('diagFollowup').textContent = d.followup_question || '';
      document.getElementById('diagModelAnswer').textContent = d.model_answer || '';

      const offset = 264 - (264 * (d.score / 100));
      setTimeout(() => {
        document.getElementById('scoreRingCircle').style.strokeDashoffset = offset;
      }, 80);

      const compCard = document.getElementById('compareCard');
      if (prev && typeof prev.score !== 'undefined') {
        const diff = d.score - Number(prev.score);
        const fDiff = hesitationsCount - Number(prev.hesitations_count);
        document.getElementById('compareText').textContent =
          `${prev.score}% → ${d.score}% (${diff >= 0 ? '+' + diff : diff}%) • ${dict().freezes_word || 'Freezes'}: ${prev.hesitations_count} → ${hesitationsCount} (${fDiff <= 0 ? fDiff : '+' + fDiff})`;
        compCard.classList.remove('hidden');
      } else {
        compCard.classList.add('hidden');
      }

      const replayCard = document.getElementById('replayCard');
      if (recordedAudioUrl) {
        const audioEl = document.getElementById('replayAudio');
        audioEl.src = recordedAudioUrl;
        const m = String(Math.floor(elapsedSec / 60)).padStart(2, '0');
        const s = String(elapsedSec % 60).padStart(2, '0');
        document.getElementById('replayDurationBadge').textContent = `${m}:${s}`;
        const mList = document.getElementById('freezeMarkersList');
        mList.innerHTML = '';
        freezeTimestamps.forEach((sec, idx) => {
          const b = document.createElement('button');
          b.type = 'button';
          b.className = 'text-[11px] font-mono px-2 py-0.5 rounded bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800';
          b.textContent = `#${idx + 1} (${sec}s)`;
          b.onclick = () => { audioEl.currentTime = Math.max(0, sec - 2); audioEl.play(); };
          mList.appendChild(b);
        });
        replayCard.classList.remove('hidden');
      } else {
        replayCard.classList.add('hidden');
      }

      const jargonCard = document.getElementById('jargonCard');
      if (d.jargon_check && d.jargon_check.trim() !== '') {
        document.getElementById('jargonText').textContent = d.jargon_check;
        document.getElementById('jargonInput').value = '';
        document.getElementById('jargonInput').readOnly = false;
        document.getElementById('jargonFeedback').textContent = '';
        document.getElementById('btnSubmitJargon').classList.remove('hidden');
        jargonCard.classList.remove('hidden');
      } else {
        jargonCard.classList.add('hidden');
      }

      fillList('diagNailed', d.nailed);
      fillList('diagUnclear', d.unclear);
      fillList('diagMissing', d.missing);
      lucide.createIcons();
    }

    function fillList(id, items) {
      const ul = document.getElementById(id);
      ul.innerHTML = '';
      (items || []).forEach(x => {
        const li = document.createElement('li');
        li.textContent = x;
        ul.appendChild(li);
      });
    }

    function readFollowupAloud() {
      speakText(document.getElementById('diagFollowup').textContent);
    }

    async function submitJargon() {
      const ans = document.getElementById('jargonInput').value.trim();
      if (ans.length < 4 || !lastDiagnosis) return;
      const btn = document.getElementById('btnSubmitJargon');
      btn.disabled = true;
      try {
        const res = await fetch('api/analyze.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'jargon',
            topic: lastDiagnosis.topic,
            jargon_prompt: lastDiagnosis.jargon_check,
            jargon_answer: ans,
            language: getCurrentLang()
          })
        });
        const data = await res.json();
        if (data.ok) {
          document.getElementById('jargonFeedback').textContent = `+${data.xp_bonus} XP • ${data.feedback}`;
          document.getElementById('jargonInput').readOnly = true;
          btn.classList.add('hidden');
        }
      } catch (e) {}
      btn.disabled = false;
    }

    let defTimer = null;
    let defRec = null;
    let defActiveMic = false;
    function openDefenseBox() {
      const box = document.getElementById('defenseBox');
      box.classList.remove('hidden');
      if (defenseStarted) return;

      defenseStarted = true;
      defenseLocked = false;
      const input = document.getElementById('defenseInput');
      input.readOnly = false;
      input.value = '';
      let left = 45;
      document.getElementById('defenseTimerEl').textContent = '45s';
      clearInterval(defTimer);
      defTimer = setInterval(() => {
        left--;
        if (left <= 0) {
          clearInterval(defTimer);
          stopDefenseMic();
          defenseLocked = true;
          input.readOnly = true;
          document.getElementById('defenseTimerEl').textContent = '0s (Locked)';
        } else {
          document.getElementById('defenseTimerEl').textContent = `${left}s`;
        }
      }, 1000);
    }

    function stopDefenseMic() {
      defActiveMic = false;
      if (defRec) { try { defRec.onend = null; defRec.stop(); } catch (e) {} defRec = null; }
      const btn = document.getElementById('btnDefMic');
      btn.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-white dark:bg-[#151816] border border-[#DCD7CD] dark:border-[#2F3531] font-bold transition';
      document.getElementById('defMicLabel').textContent = dict().st_speak_def || 'Speak Defense';
      document.getElementById('defenseInput').classList.remove('ring-2', 'ring-rose-500/60', 'border-rose-500');
    }

    function toggleDefenseMic() {
      const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
      if (!SpeechRec || defenseLocked) return;
      if (defActiveMic) {
        stopDefenseMic();
        return;
      }
      const input = document.getElementById('defenseInput');
      if (input.readOnly) return;

      defRec = new SpeechRec();
      defRec.lang = LOCALE_MAP[getCurrentLang()] || 'en-US';
      defRec.continuous = true;
      defRec.interimResults = true;
      let baseText = input.value.trim();
      defRec.onresult = e => {
        let interim = '';
        for (let i = e.resultIndex; i < e.results.length; i++) {
          if (e.results[i].isFinal) baseText += (baseText ? ' ' : '') + e.results[i][0].transcript.trim();
          else interim += e.results[i][0].transcript;
        }
        input.value = baseText + (interim ? ' ' + interim : '');
      };
      defRec.onend = () => { if (defActiveMic && !defenseLocked) { try { defRec.start(); } catch (e) {} } };
      defActiveMic = true;
      const btn = document.getElementById('btnDefMic');
      btn.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-rose-600 text-white border border-rose-600 font-bold animate-pulse transition';
      document.getElementById('defMicLabel').textContent = '● Listening...';
      input.classList.add('ring-2', 'ring-rose-500/60', 'border-rose-500');
      defRec.start();
    }

    async function submitDefense() {
      clearInterval(defTimer);
      stopDefenseMic();
      defenseLocked = true;
      const input = document.getElementById('defenseInput');
      const answer = input.value.trim();
      if (!answer) return;

      const btn = document.getElementById('btnSubmitDefense');
      btn.disabled = true;
      try {
        const res = await fetch('api/analyze.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'defense',
            session_id: currentSessionId,
            topic: lastDiagnosis.topic,
            followup_question: lastDiagnosis.followup_question,
            defense_transcript: answer,
            language: getCurrentLang()
          })
        });
        const data = await res.json();
        if (data.ok) {
          document.getElementById('diagScore').textContent = `${data.new_score}%`;
          document.getElementById('scoreRingCircle').style.strokeDashoffset = 264 - (264 * (data.new_score / 100));
          document.getElementById('defenseResultText').textContent = `+${data.bonus_points}% • ${data.feedback}`;
          input.readOnly = true;
          btn.classList.add('hidden');
        }
      } catch (e) {}
      btn.disabled = false;
    }

    async function saveStressAfter(val) {
      document.querySelectorAll('[data-sa]').forEach(b => {
        const active = Number(b.getAttribute('data-sa')) === val;
        b.className = active
          ? 'w-7 h-7 rounded-lg text-xs font-mono font-bold border bg-[#15803D] text-white dark:bg-emerald-500 dark:text-[#0D0F0E] border-transparent'
          : 'w-7 h-7 rounded-lg text-xs font-mono font-bold border bg-[#FAF9F6] dark:bg-[#0D0F0E] border-[#DCD7CD] dark:border-[#2A2E2B]';
      });
      await fetch('api/analyze.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'stress_after', session_id: currentSessionId, stress_before: stressBefore, stress_after: val })
      });
      document.getElementById('stressSavedMsg').textContent = '✓';
    }

    function downloadOfflineCheatSheet() {
      if (!lastDiagnosis) return;
      const d = lastDiagnosis;
      const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${d.topic} — Cheat Sheet</title><style>body{font-family:system-ui,sans-serif;max-width:640px;margin:24px auto;padding:16px;background:#f6f4ef;color:#161816}.card{background:#fff;border:1px solid #e5e1d8;border-radius:12px;padding:16px;margin-top:12px}li{margin:6px 0}</style></head><body><h1>${d.topic} — ${d.score}%</h1><p>${d.summary}</p><div class="card"><h3>Missing Concepts</h3><ul>${(d.missing||[]).map(x=>`<li>${x}</li>`).join('')}</ul></div><div class="card"><h3>Model 60s Answer</h3><p>${d.model_answer || ''}</p></div></body></html>`;
      const blob = new Blob([html], { type: 'text/html' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = `cheatsheet-${d.topic.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.html`;
      a.click();
    }

    function resetForNewRun() {
      document.getElementById('diagnosisSection').classList.add('hidden');
      document.getElementById('setupCard').classList.remove('hidden');
      document.getElementById('defenseBox').classList.add('hidden');
      document.getElementById('defenseInput').readOnly = false;
      document.getElementById('btnSubmitDefense').classList.remove('hidden');
      document.getElementById('defenseResultText').textContent = '';
      document.getElementById('stressSavedMsg').textContent = '';
      document.getElementById('btnTypedStart').classList.remove('hidden');
      expBox.readOnly = false;
      expBox.value = '';
      hasStartedRun = false;
      defenseStarted = false;
      defenseLocked = false;
      askedQuestions = [];
      elapsedSec = 0;
      hesitationsCount = 0;
      panicResetsUsed = 0;
      freezeTimestamps = [];
      updateTimerDisplay();
    }

    window.addEventListener('resize', () => {
      resizeWaveCanvas();
      if (!document.getElementById('zenWorkspace').classList.contains('hidden')) {
        renderConstellation();
      }
    });
  </script>
</body>
</html>