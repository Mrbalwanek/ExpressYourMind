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

$avgScore = 0;
if (count($sessions) > 0) {
    $avgScore = (int)round(array_sum(array_column($sessions, 'score')) / count($sessions));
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
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="assets/js/languages.js" defer></script>
</head>
<body class="bg-[#070b14] text-slate-100 min-h-screen flex flex-col">

  <header class="border-b border-slate-800/80 bg-[#0b1120]/90 backdrop-blur sticky top-0 z-20">
    <div class="max-w-6xl mx-auto px-5 h-16 flex items-center justify-between gap-3">
      <a href="dashboard.php" class="flex items-center gap-2.5 font-bold text-lg tracking-tight">
        <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-cyan-400 to-indigo-500 flex items-center justify-center text-slate-950">🎙</span>
        <span>Express<span class="text-cyan-400">YourMind</span></span>
      </a>

      <div class="flex items-center gap-3">
        <?php if ($user['is_demo']): ?>
          <span class="hidden sm:inline-block text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-300 border border-amber-500/30" data-languages="demo_badge">DEMO MODE</span>
        <?php endif; ?>

        <div class="text-xs px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-800 font-semibold">
          Lv. <?= $level ?> • <span class="text-cyan-400"><?= (int)$user['xp'] ?> XP</span>
        </div>

        <div class="flex items-center gap-1 bg-slate-900 border border-slate-800 rounded-lg p-1">
          <button type="button" data-lang-btn="en" onclick="setLanguage('en')">EN</button>
          <button type="button" data-lang-btn="pl" onclick="setLanguage('pl')">PL</button>
          <button type="button" data-lang-btn="es" onclick="setLanguage('es')">ES</button>
          <button type="button" data-lang-btn="de" onclick="setLanguage('de')">DE</button>
        </div>

        <a href="logout.php" data-languages="nav_logout" class="text-xs text-slate-400 hover:text-white px-2.5 py-1.5 rounded-lg border border-slate-800 hover:border-slate-700">Log out</a>
      </div>
    </div>
  </header>

  <main class="max-w-6xl w-full mx-auto px-5 py-8 space-y-8">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-3xl font-bold">
          <span data-languages="dash_welcome">Welcome back,</span> <span class="text-cyan-400"><?= e($user['name']) ?></span>
        </h1>
        <p class="text-sm text-slate-400 mt-1" data-languages="dash_sub">Ready to turn pre-exam stress into calm clarity?</p>
      </div>
      <a href="studio.php" data-languages="btn_new_session"
         class="inline-flex items-center justify-center px-5 py-3 rounded-xl bg-gradient-to-r from-cyan-400 to-indigo-500 hover:from-cyan-300 hover:to-indigo-400 text-slate-950 font-bold text-sm shadow-lg shadow-cyan-500/20 transition">
        + Start Practice Session
      </a>
    </div>


    <div class="grid sm:grid-cols-3 gap-4">
      <div class="rounded-2xl bg-[#0f172a] border border-slate-800 p-5">
        <div class="text-xs text-slate-400 font-medium" data-languages="stat_avg">Avg. Clarity Score</div>
        <div class="text-3xl font-extrabold text-emerald-400 mt-2"><?= $avgScore ?>%</div>
      </div>
      <div class="rounded-2xl bg-[#0f172a] border border-slate-800 p-5">
        <div class="text-xs text-slate-400 font-medium" data-languages="stat_gaps">Open Knowledge Gaps</div>
        <div class="text-3xl font-extrabold text-amber-400 mt-2"><?= count($openGaps) ?></div>
      </div>
      <div class="rounded-2xl bg-[#0f172a] border border-slate-800 p-5">
        <div class="text-xs text-slate-400 font-medium" data-languages="stat_streak">Confidence Streak</div>
        <div class="text-3xl font-extrabold text-cyan-400 mt-2"><?= (int)$user['streak'] ?> <span class="text-base font-medium text-slate-400" data-languages="stat_days">days</span></div>
      </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">

      <section class="lg:col-span-7 rounded-2xl bg-[#0f172a] border border-slate-800 p-6">
        <h2 class="text-base font-bold text-white" data-languages="chart_title">Confidence & Calm Curve</h2>
        <p class="text-xs text-slate-400 mb-4" data-languages="chart_sub">Clarity score (%) vs. stress freezes across sessions</p>
        <div class="h-64">
          <canvas id="confidenceChart"></canvas>
        </div>
      </section>

      <section class="lg:col-span-5 rounded-2xl bg-[#0f172a] border border-slate-800 p-6 flex flex-col">
        <h2 class="text-base font-bold text-white" data-languages="vault_title">The Gap Vault</h2>
        <p class="text-xs text-slate-400 mb-4" data-languages="vault_sub">Concepts you missed — focus only on what needs a quick retry</p>

        <?php if (empty($openGaps)): ?>
          <div class="flex-1 flex items-center justify-center text-sm text-emerald-400 bg-emerald-500/5 border border-emerald-500/20 rounded-xl p-6 text-center" data-languages="vault_empty">
            Zero open gaps! You are crushing it.
          </div>
        <?php else: ?>
          <div class="space-y-3 overflow-y-auto max-h-64 pr-1">
            <?php foreach ($openGaps as $gap): ?>
              <div class="p-3.5 rounded-xl bg-slate-900/90 border border-slate-800 flex items-start justify-between gap-3">
                <div>
                  <span class="text-[10px] font-bold uppercase tracking-wider text-amber-400"><?= e($gap['topic']) ?></span>
                  <p class="text-xs text-slate-200 mt-1 leading-relaxed"><?= e($gap['concept_text']) ?></p>
                </div>
                <a href="studio.php?topic=<?= urlencode($gap['topic']) ?>&gap_id=<?= (int)$gap['id'] ?>"
                   data-languages="btn_retest"
                   class="shrink-0 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-cyan-500/15 text-cyan-300 border border-cyan-500/30 hover:bg-cyan-500/25">
                  Re-test Gap
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

    </div>

    <section class="rounded-2xl bg-[#0f172a] border border-slate-800 p-6">
      <h2 class="text-base font-bold text-white mb-4" data-languages="recent_title">Recent Practice Sessions</h2>
      <?php if (empty($recentSessions)): ?>
        <p class="text-sm text-slate-400" data-languages="recent_empty">No sessions yet. Start your first 60-second explanation!</p>
      <?php else: ?>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
          <?php foreach (array_slice($recentSessions, 0, 4) as $s): ?>
            <div class="p-4 rounded-xl bg-slate-900/80 border border-slate-800 space-y-2">
              <div class="flex items-center justify-between text-[11px]">
                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 uppercase font-semibold"><?= e($s['mode']) ?> • <?= e($s['pressure_mode']) ?></span>
                <span class="font-bold <?= $s['score'] >= 75 ? 'text-emerald-400' : 'text-amber-400' ?>"><?= (int)$s['score'] ?>%</span>
              </div>
              <div class="font-semibold text-sm text-white truncate"><?= e($s['topic']) ?></div>
              <div class="text-[11px] text-slate-400">
                Freezes: <?= (int)$s['hesitations_count'] ?> • Resets: <?= (int)$s['panic_resets_used'] ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  </main>

  <script>
    const sessions = <?= json_encode($sessions, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const ctx = document.getElementById('confidenceChart');
    if (ctx && sessions.length > 0) {
      new Chart(ctx, {
        type: 'line',
        data: {
          labels: sessions.map(s => s.topic.length > 16 ? s.topic.slice(0, 15) + '…' : s.topic),
          datasets: [
            {
              label: 'Clarity Score (%)',
              data: sessions.map(s => Number(s.score)),
              borderColor: '#22d3ee',
              backgroundColor: 'rgba(34, 211, 238, 0.12)',
              fill: true,
              tension: 0.35,
              yAxisID: 'y'
            },
            {
              label: 'Stress Freezes',
              data: sessions.map(s => Number(s.hesitations_count)),
              borderColor: '#fb7185',
              backgroundColor: 'rgba(251, 113, 133, 0.1)',
              borderDash: [5, 5],
              tension: 0.35,
              yAxisID: 'y1'
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { labels: { color: '#cbd5e1', font: { size: 11 } } } },
          scales: {
            x: { ticks: { color: '#94a3b8', font: { size: 10 } }, grid: { color: 'rgba(148,163,184,0.08)' } },
            y: { min: 0, max: 100, ticks: { color: '#22d3ee' }, grid: { color: 'rgba(148,163,184,0.08)' } },
            y1: { position: 'right', min: 0, suggestedMax: 6, ticks: { stepSize: 1, color: '#fb7185' }, grid: { drawOnChartArea: false } }
          }
        }
      });
    }
  </script>
</body>
</html>