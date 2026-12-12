(function (window) {
  'use strict';

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (character) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;',
    })[character]);
  }

  function requestPath(url) {
    try {
      return new URL(url, window.location.href).pathname;
    } catch (error) {
      return 'same-page';
    }
  }

  async function requestJson(url, options = {}) {
    const method = String(options.method || 'GET').toUpperCase();
    const path = requestPath(url);
    window.BCLog?.info('http.request.started', { method, path });

    try {
      const response = await fetch(url, options);
      const data = await response.json().catch(() => null);
      if (!response.ok || !data || data.success !== true) {
        throw new Error(data?.message || 'Unexpected server response.');
      }
      window.BCLog?.info('http.request.succeeded', { method, path, status: response.status });
      return data;
    } catch (error) {
      window.BCLog?.error('http.request.failed', { method, path, message: error.message });
      throw error;
    }
  }

  function setButtonBusy(button, busy, busyText = 'Please wait...') {
    if (!button) return;

    if (busy) {
      if (!button.dataset.originalHtml) button.dataset.originalHtml = button.innerHTML;
      button.disabled = true;
      button.innerHTML = `<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>${escapeHtml(busyText)}`;
      return;
    }

    button.disabled = false;
    if (button.dataset.originalHtml) {
      button.innerHTML = button.dataset.originalHtml;
      delete button.dataset.originalHtml;
    }
  }

  window.BCHttp = Object.freeze({ escapeHtml, requestJson, setButtonBusy });
})(window);
