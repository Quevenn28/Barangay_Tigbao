(function (window, document) {
  'use strict';

  const root = document.documentElement;

  function themeButtons() {
    return document.querySelectorAll('[data-theme-toggle], #themeToggle');
  }

  function readCookieTheme() {
    const match = document.cookie.match(/(?:^|;\s*)theme=(light|dark)(?:;|$)/);
    return match ? match[1] : null;
  }

  function readStoredTheme() {
    try {
      return localStorage.getItem('theme');
    } catch (error) {
      return null;
    }
  }

  function preferredTheme() {
    return readStoredTheme() || readCookieTheme() || root.dataset.bsTheme || 'light';
  }

  function updateButtons(theme) {
    themeButtons().forEach((button) => {
      const switchesToLight = theme === 'dark';
      button.innerHTML = switchesToLight
        ? '<i class="bi bi-sun-fill" aria-hidden="true"></i>'
        : '<i class="bi bi-moon-fill" aria-hidden="true"></i>';
      button.setAttribute('aria-label', switchesToLight ? 'Switch to light mode' : 'Switch to dark mode');
      button.setAttribute('title', switchesToLight ? 'Switch to light mode' : 'Switch to dark mode');
    });
  }

  function applyTheme(theme, persist = false) {
    const nextTheme = theme === 'dark' ? 'dark' : 'light';
    root.dataset.bsTheme = nextTheme;
    updateButtons(nextTheme);

    if (persist) {
      try {
        localStorage.setItem('theme', nextTheme);
      } catch (error) {
        window.BCLog?.warn('ui.theme.storage_unavailable');
      }
      document.cookie = `theme=${nextTheme}; path=/; max-age=31536000; SameSite=Strict`;
    }

    return nextTheme;
  }

  applyTheme(preferredTheme());

  document.addEventListener('DOMContentLoaded', () => {
    updateButtons(root.dataset.bsTheme || 'light');
    themeButtons().forEach((button) => {
      button.addEventListener('click', () => {
        const nextTheme = applyTheme(root.dataset.bsTheme === 'dark' ? 'light' : 'dark', true);
        window.BCLog?.info('ui.theme.changed', { theme: nextTheme });
      });
    });
  });
})(window, document);
