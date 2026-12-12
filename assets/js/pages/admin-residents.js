(function (window, document) {
  'use strict';

  document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-resident-toggle]');
    if (!button) return;

    const residentId = button.dataset.id;
    const action = button.dataset.action;
    let reason;
    if (typeof window.Swal !== 'undefined') {
      const result = await window.Swal.fire({
        title: 'Reason required',
        text: 'Enter a reason for changing this resident account’s access.',
        input: 'textarea',
        inputPlaceholder: 'Reason',
        inputAttributes: { 'aria-label': 'Reason for changing resident access' },
        showCancelButton: true,
        confirmButtonText: 'Continue',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#1f8a37',
        inputValidator: value => value?.trim() ? undefined : 'Please provide a reason.',
      });
      if (!result.isConfirmed) return;
      reason = result.value.trim();
    } else {
      window.BcAlert?.error('SweetAlert could not load. Refresh the page and try again.', 'Unable to continue');
      return;
    }
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const csrfParam = document.querySelector('meta[name="csrf-param"]')?.content || 'bc_csrf_token';
    const body = new URLSearchParams({ action, resident_id: residentId, reason });
    body.set(csrfParam, csrf);

    button.disabled = true;
    window.BCLog?.info('admin.resident.toggle_started', { residentId, action });
    try {
      const data = await window.BCHttp.requestJson('residents.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: body.toString(),
      });
      const enabled = action === 'toggle_status'
        ? Number(data.is_active) === 1
        : Number(data.is_verified) === 1;
      button.classList.toggle('on', enabled);
      button.classList.toggle('off', !enabled);
      button.setAttribute('aria-pressed', String(enabled));
      window.BCLog?.info('admin.resident.toggle_succeeded', { residentId, action, enabled });
    } catch (error) {
      window.BCLog?.error('admin.resident.toggle_failed', { residentId, action, message: error.message });
      window.BcAlert?.error(error.message || 'Unable to update resident.', 'Resident update failed');
    } finally {
      button.disabled = false;
    }
  });
})(window, document);
