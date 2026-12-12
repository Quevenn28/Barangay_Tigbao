(function (window, document) {
  'use strict';

  function swalAvailable() {
    return typeof window.Swal !== 'undefined';
  }

  function themeOptions() {
    const isDark = document.documentElement.dataset.bsTheme === 'dark';
    return {
      background: isDark ? '#111827' : '#ffffff',
      color: isDark ? '#f8fafc' : '#111827',
      confirmButtonColor: '#1f8a37',
      cancelButtonColor: '#64748b',
      buttonsStyling: true,
    };
  }

  function fire(options) {
    window.BCLog?.info('ui.alert.shown', { type: options.icon || 'info' });
    if (!swalAvailable()) {
      console.error('SweetAlert2 is unavailable; notification not shown:', options.title || options.text || '');
      return Promise.resolve({ isConfirmed: false });
    }
    return window.Swal.fire(Object.assign(themeOptions(), options));
  }

  const BcAlert = {
    success(message, title = 'Success') {
      return fire({ icon: 'success', title, text: message });
    },
    error(message, title = 'Something went wrong') {
      return fire({ icon: 'error', title, text: message });
    },
    info(message, title = 'Notice') {
      return fire({ icon: 'info', title, text: message });
    },
    warning(message, title = 'Please check') {
      return fire({ icon: 'warning', title, text: message });
    },
    loading(title = 'Please wait', message = 'Processing your request...') {
      window.BCLog?.info('ui.alert.loading');
      if (!swalAvailable()) return;
      window.Swal.fire(Object.assign(themeOptions(), {
        title,
        text: message,
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => window.Swal.showLoading(),
      }));
    },
    close() {
      if (swalAvailable()) window.Swal.close();
    },
    async confirm(options) {
      window.BCLog?.info('ui.confirm.requested', { action: options.action || 'unspecified' });
      if (!swalAvailable()) {
        console.error('SweetAlert2 is unavailable; confirmation cancelled:', options.title || options.text || '');
        window.BCLog?.error('ui.confirm.cancelled', { action: options.action || 'unspecified', reason: 'sweetalert_unavailable' });
        return false;
      }

      const result = await window.Swal.fire(Object.assign(themeOptions(), {
        icon: options.icon || 'warning',
        title: options.title || 'Are you sure?',
        text: options.text || '',
        showCancelButton: true,
        confirmButtonText: options.confirmButtonText || 'Continue',
        cancelButtonText: options.cancelButtonText || 'Cancel',
        reverseButtons: true,
      }));
      window.BCLog?.info(result.isConfirmed ? 'ui.confirm.accepted' : 'ui.confirm.cancelled', { action: options.action || 'unspecified' });
      return result.isConfirmed;
    },
  };

  window.BcAlert = BcAlert;

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-swal-flash]').forEach((element) => {
      const type = element.dataset.swalType || 'info';
      const title = element.dataset.swalTitle || undefined;
      const message = element.dataset.swalMessage || element.textContent.trim();
      if (element.classList.contains('alert')) element.hidden = true;
      window.BCLog?.info('ui.flash.displayed', { type });
      (typeof BcAlert[type] === 'function' ? BcAlert[type] : BcAlert.info)(message, title);
    });

    document.addEventListener('click', async (event) => {
      const trigger = event.target.closest('[data-swal-confirm]');
      if (!trigger) return;

      event.preventDefault();
      const confirmed = await BcAlert.confirm({
        action: trigger.dataset.logAction || 'link_navigation',
        title: trigger.dataset.swalTitle || 'Are you sure?',
        text: trigger.dataset.swalText || 'This action cannot be undone.',
        confirmButtonText: trigger.dataset.swalConfirmText || 'Yes, continue',
        cancelButtonText: trigger.dataset.swalCancelText || 'Cancel',
        icon: trigger.dataset.swalIcon || 'warning',
      });
      if (confirmed && trigger.href) window.location.href = trigger.href;
    });
  });
})(window, document);
