(function (window) {
  'use strict';

  const PREFIX = '[Barangay Tigbao]';
  const SENSITIVE_KEY = /password|passcode|secret|csrf|token|purpose|description|remarks|email|phone|name|file|latitude|longitude|tracking/i;

  function sanitize(details) {
    if (!details || typeof details !== 'object') return details;

    return Object.entries(details).reduce((safe, [key, value]) => {
      if (SENSITIVE_KEY.test(key)) {
        safe[key] = '[redacted]';
      } else if (value instanceof Error) {
        safe[key] = value.message;
      } else if (value && typeof value === 'object' && !Array.isArray(value)) {
        safe[key] = sanitize(value);
      } else {
        safe[key] = value;
      }
      return safe;
    }, {});
  }

  function write(level, eventName, details) {
    const output = typeof console[level] === 'function' ? console[level] : console.log;
    if (details === undefined) {
      output.call(console, PREFIX, eventName);
      return;
    }
    output.call(console, PREFIX, eventName, sanitize(details));
  }

  window.BCLog = Object.freeze({
    info(eventName, details) {
      write('info', eventName, details);
    },
    warn(eventName, details) {
      write('warn', eventName, details);
    },
    error(eventName, details) {
      write('error', eventName, details);
    },
  });

  // Describe the control without exposing its contents or entered values.
  function describe(target) {
    if (!(target instanceof window.Element)) return {};
    return {
      tag: target.tagName.toLowerCase(),
      id: target.id || undefined,
      type: target.getAttribute('type') || undefined,
    };
  }

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof window.Element)) return;
    const control = event.target.closest('a, button, input, select, textarea, label, [role="button"]') || event.target;
    window.BCLog.info('ui.clicked', describe(control));
  }, true);

  document.addEventListener('change', (event) => {
    window.BCLog.info('ui.field_changed', describe(event.target));
  }, true);

  document.addEventListener('submit', (event) => {
    window.BCLog.info('ui.form_submit_requested', describe(event.target));
  }, true);

  document.addEventListener('invalid', (event) => {
    window.BCLog.warn('ui.field_validation_failed', describe(event.target));
  }, true);

  function logPageReady() {
    window.BCLog.info('page.ready', { path: window.location.pathname });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', logPageReady, { once: true });
  } else {
    logPageReady();
  }
})(window);
