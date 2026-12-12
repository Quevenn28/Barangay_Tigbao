(function () {
  function setSubmitting(form, submitting) {
    const button = form.querySelector('[type="submit"]');
    if (!button) return;
    if (submitting) {
      button.dataset.originalHtml = button.innerHTML;
      button.disabled = true;
      button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + (form.dataset.submitText || 'Please wait...');
      return;
    }
    button.disabled = false;
    if (button.dataset.originalHtml) {
      button.innerHTML = button.dataset.originalHtml;
      delete button.dataset.originalHtml;
    }
  }

  async function parseResponse(response) {
    const data = await response.json().catch(() => ({
      success: false,
      message: 'Unexpected server response.',
    }));
    if (!response.ok || !data.success) {
      throw new Error(data.message || 'Unable to complete request.');
    }
    return data;
  }

  document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-auth-form]');
    if (!form) return;

    if (!form.checkValidity()) {
      event.preventDefault();
      form.reportValidity();
      return;
    }

    event.preventDefault();
    setSubmitting(form, true);
    window.BcAlert?.loading(form.dataset.loadingTitle || 'Please wait', form.dataset.loadingMessage || 'Checking your details...');

    try {
      const response = await fetch(form.action || window.location.href, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      const data = await parseResponse(response);
      window.BcAlert?.close();
      await window.BcAlert?.success(data.message || form.dataset.successMessage || 'Done.', form.dataset.successTitle || 'Success');
      window.location.href = data.redirect || form.dataset.defaultRedirect || 'dashboard.php';
    } catch (error) {
      window.BcAlert?.close();
      window.BcAlert?.error(error.message || form.dataset.errorMessage || 'Please try again.', form.dataset.errorTitle || 'Unable to continue');
      setSubmitting(form, false);
    }
  });

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-auth-form] [data-match-field]').forEach((field) => {
      const form = field.closest('form');
      const source = form?.querySelector(`[name="${field.dataset.matchField}"]`);
      if (!source) return;
      const validate = () => {
        field.setCustomValidity(field.value && source.value !== field.value ? 'Passwords do not match.' : '');
      };
      field.addEventListener('input', validate);
      source.addEventListener('input', validate);
      validate();
    });
  });
})();
