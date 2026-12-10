function toggleTheme() {
  const isDark = document.documentElement.classList.toggle('dark');
  localStorage.setItem('eym_theme', isDark ? 'dark' : 'light');
  updateThemeUI();
  if (typeof renderConfidenceChart === 'function') {
    renderConfidenceChart();
  }
}

function updateThemeUI() {
  const isDark = document.documentElement.classList.contains('dark');
  const sun = document.getElementById('iconSun');
  const moon = document.getElementById('iconMoon');
  if (sun && moon) {
    sun.classList.toggle('hidden', !isDark);
    moon.classList.toggle('hidden', isDark);
  }
}

document.addEventListener('DOMContentLoaded', updateThemeUI);