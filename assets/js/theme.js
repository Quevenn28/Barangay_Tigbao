(function () {
  const html = document.documentElement;
  const buttons = () => document.querySelectorAll('[data-theme-toggle], #themeToggle');

  function readCookieTheme() {
    const match = document.cookie.match(/(?:^|;\s*)theme=(light|dark)(?:;|$)/);
    return match ? match[1] : null;
  }

  function savedTheme() {
    let storedTheme = null;
    try {
      storedTheme = localStorage.getItem('theme');
    } catch (error) {
      storedTheme = null;
    }

    return storedTheme || readCookieTheme() || html.getAttribute('data-bs-theme') || 'light';
  }

  function setTheme(theme) {
    const next = theme === 'dark' ? 'dark' : 'light';
    html.setAttribute('data-bs-theme', next);
    try {
      localStorage.setItem('theme', next);
    } catch (error) {
      // Cookie sync below still keeps server-rendered pages aligned.
    }
    document.cookie = `theme=${next}; path=/; max-age=31536000; SameSite=Strict`;

    buttons().forEach((button) => {
      button.innerHTML = next === 'dark' ? '<i class="bi bi-sun-fill"></i>' : '<i class="bi bi-moon-fill"></i>';
      button.setAttribute('aria-label', next === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
      button.setAttribute('title', next === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
    });
  }

  setTheme(savedTheme());

  document.addEventListener('DOMContentLoaded', () => {
    setTheme(savedTheme());
    buttons().forEach((button) => {
      button.addEventListener('click', () => {
        setTheme(html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark');
      });
    });
  });
})();
