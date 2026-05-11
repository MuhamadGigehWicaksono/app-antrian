// theme.js — include di semua halaman

(function () {
  const saved = localStorage.getItem('medqueue_theme') || 'dark';

  function applyTheme(theme) {
    if (theme === 'light') {
      document.documentElement.setAttribute('data-theme', 'light');
      document.body && document.body.setAttribute('data-theme', 'light');
    } else {
      document.documentElement.removeAttribute('data-theme');
      document.body && document.body.removeAttribute('data-theme');
    }
  }

  // Terapkan segera ke <html>
  applyTheme(saved);

  document.addEventListener('DOMContentLoaded', () => {
    // Terapkan ke body juga setelah DOM siap
    applyTheme(saved);

    const btn = document.createElement('button');
    btn.className = 'theme-toggle';
    btn.title = 'Ganti tema';
    btn.innerHTML = saved === 'light' ? '🌙' : '☀️';

    btn.addEventListener('click', () => {
      const current = localStorage.getItem('medqueue_theme') || 'dark';
      const next    = current === 'dark' ? 'light' : 'dark';
      localStorage.setItem('medqueue_theme', next);
      applyTheme(next);
      btn.innerHTML = next === 'light' ? '🌙' : '☀️';
    });

    document.body.appendChild(btn);
  });
})();