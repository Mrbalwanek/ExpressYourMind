(function initPWA() {
  function makePngIcon(size) {
    const c = document.createElement('canvas');
    c.width = size;
    c.height = size;
    const ctx = c.getContext('2d');
    const r = Math.round(size * 0.22);

    ctx.fillStyle = '#161816';
    ctx.beginPath();
    ctx.roundRect(0, 0, size, size, r);
    ctx.fill();

    ctx.fillStyle = '#F6F4EF';
    ctx.font = `700 ${Math.round(size * 0.64)}px Georgia, serif`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('E', size * 0.43, size * 0.54);

    ctx.fillStyle = '#22C55E';
    ctx.beginPath();
    ctx.arc(size * 0.74, size * 0.67, size * 0.065, 0, Math.PI * 2);
    ctx.fill();

    return c.toDataURL('image/png');
  }

  const manifest = {
    id: window.location.origin + '/index.php',
    name: 'ExpressYourMind — Exam Confidence Coach',
    short_name: 'ExpressYourMind',
    start_url: window.location.origin + '/index.php',
    scope: window.location.origin + '/',
    display: 'standalone',
    background_color: '#0D0F0E',
    theme_color: '#15803D',
    icons: [
      { src: makePngIcon(192), sizes: '192x192', type: 'image/png', purpose: 'any' },
      { src: makePngIcon(512), sizes: '512x512', type: 'image/png', purpose: 'any' }
    ]
  };

  const blob = new Blob([JSON.stringify(manifest)], { type: 'application/manifest+json' });
  const link = document.createElement('link');
  link.rel = 'manifest';
  link.href = URL.createObjectURL(blob);
  document.head.appendChild(link);
})();

if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('sw.js').catch(() => {});
}

let deferredInstallPrompt = null;
window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault();
  deferredInstallPrompt = e;
  const btn = document.getElementById('btnInstallPwa');
  if (btn) {
    btn.classList.remove('hidden');
    btn.classList.add('inline-flex');
  }
});

window.installPwa = async function () {
  if (!deferredInstallPrompt) return;
  deferredInstallPrompt.prompt();
  await deferredInstallPrompt.userChoice;
  deferredInstallPrompt = null;
  const btn = document.getElementById('btnInstallPwa');
  if (btn) btn.classList.add('hidden');
};