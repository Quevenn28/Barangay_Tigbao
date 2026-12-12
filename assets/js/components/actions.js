(function (window, document) {
  'use strict';

  document.addEventListener('click', (event) => {
    const scrollTrigger = event.target.closest('[data-scroll-target]');
    if (scrollTrigger) {
      const target = document.querySelector(scrollTrigger.dataset.scrollTarget);
      if (target) {
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        window.BCLog?.info('ui.section_navigation.started', { target: scrollTrigger.dataset.scrollTarget });
      }
      return;
    }

    const windowTrigger = event.target.closest('[data-window-action]');
    if (!windowTrigger) return;

    const action = windowTrigger.dataset.windowAction;
    window.BCLog?.info(`ui.window.${action}_requested`);
    if (action === 'print') window.print();
    if (action === 'close') window.close();
  });
})(window, document);
