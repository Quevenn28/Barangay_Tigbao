(function () {
  function swalAvailable() {
    return typeof window.Swal !== 'undefined';
  }

  function themeOptions() {
    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    return {
      background: isDark ? '#111827' : '#ffffff',
      color: isDark ? '#f8fafc' : '#111827',
      confirmButtonColor: '#1f8a37',
      cancelButtonColor: '#64748b',
      buttonsStyling: true,
    };
  }

  function fire(options) {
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
      if (!swalAvailable()) {
        console.error('SweetAlert2 is unavailable; confirmation cancelled:', options.title || options.text || '');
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
      return result.isConfirmed;
    },
  };

  window.BcAlert = BcAlert;

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-swal-flash]').forEach((el) => {
      const type = el.dataset.swalType || 'info';
      const title = el.dataset.swalTitle || undefined;
      const message = el.dataset.swalMessage || el.textContent.trim();
      if (el.classList.contains('alert')) {
        el.hidden = true;
      }
      if (typeof BcAlert[type] === 'function') {
        BcAlert[type](message, title);
      } else {
        BcAlert.info(message, title);
      }
    });

    document.addEventListener('click', async (event) => {
      const trigger = event.target.closest('[data-swal-confirm]');
      if (!trigger) return;
      event.preventDefault();
      const confirmed = await BcAlert.confirm({
        title: trigger.dataset.swalTitle || 'Are you sure?',
        text: trigger.dataset.swalText || 'This action cannot be undone.',
        confirmButtonText: trigger.dataset.swalConfirmText || 'Yes, continue',
        cancelButtonText: trigger.dataset.swalCancelText || 'Cancel',
        icon: trigger.dataset.swalIcon || 'warning',
      });
      if (confirmed && trigger.href) {
        window.location.href = trigger.href;
      }
    });
  });
})();
