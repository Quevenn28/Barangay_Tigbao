(function (window, document) {
  'use strict';

  function sidebarType(sidebar) {
    return sidebar.classList.contains('admin-sidebar') ? 'admin' : 'resident';
  }

  function setOpen(sidebar, open) {
    const type = sidebarType(sidebar);
    sidebar.classList.toggle('open', open);
    sidebar.dataset.sidebarState = open ? 'open' : 'closed';
    document.body.classList.toggle(`${type}-nav-open`, open);

    document.querySelectorAll('[data-sidebar-toggle], #toggleSidebar').forEach((trigger) => {
      trigger.setAttribute('aria-expanded', String(open));
    });

    window.BCLog?.info(open ? 'ui.sidebar.opened' : 'ui.sidebar.closed', { sidebar: type });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('[data-sidebar]');
    if (!sidebar) return;

    document.querySelectorAll('[data-sidebar-toggle], #toggleSidebar').forEach((trigger) => {
      trigger.setAttribute('aria-controls', sidebar.id);
      trigger.setAttribute('aria-expanded', 'false');
      trigger.addEventListener('click', () => setOpen(sidebar, !sidebar.classList.contains('open')));
    });

    sidebar.querySelectorAll('[data-sidebar-close]').forEach((trigger) => {
      trigger.addEventListener('click', () => setOpen(sidebar, false));
    });

    sidebar.addEventListener('click', (event) => {
      if (window.innerWidth <= 768 && event.target.closest('a')) setOpen(sidebar, false);
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && sidebar.classList.contains('open')) setOpen(sidebar, false);
    });
  });
})(window, document);
