(function (window, document) {
  'use strict';

  function setSubmitting(form, submitting) {
    window.BCHttp?.setButtonBusy(
      form.querySelector('[type="submit"]'),
      submitting,
      form.dataset.submitText || 'Please wait...'
    );
  }

  document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-auth-form]');
    if (!form) return;

    event.preventDefault();
    const formType = form.dataset.authForm || 'authentication';
    if (!form.checkValidity()) {
      window.BCLog?.warn('auth.form.invalid', { formType });
      form.reportValidity();
      return;
    }

    window.BCLog?.info('auth.submit.started', { formType });
    setSubmitting(form, true);
    window.BcAlert?.loading(
      form.dataset.loadingTitle || 'Please wait',
      form.dataset.loadingMessage || 'Checking your details...'
    );

    try {
      const data = await window.BCHttp.requestJson(form.action || window.location.href, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      window.BcAlert?.close();
      window.BCLog?.info('auth.submit.succeeded', { formType });
      await window.BcAlert?.success(
        data.message || form.dataset.successMessage || 'Done.',
        form.dataset.successTitle || 'Success'
      );
      const redirect = data.redirect || form.dataset.defaultRedirect || 'dashboard.php';
      window.BCLog?.info('auth.redirect.started', { formType, destination: 'configured' });
      window.location.href = redirect;
    } catch (error) {
      window.BcAlert?.close();
      window.BCLog?.error('auth.submit.failed', { formType, message: error.message });
      window.BcAlert?.error(
        error.message || form.dataset.errorMessage || 'Please try again.',
        form.dataset.errorTitle || 'Unable to continue'
      );
      setSubmitting(form, false);
    }
  });

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-auth-form] [data-match-field]').forEach((field) => {
      const form = field.closest('form');
      const source = form?.querySelector(`[name="${field.dataset.matchField}"]`);
      if (!source) return;

      let mismatchWasLogged = false;
      const validate = () => {
        const mismatch = Boolean(field.value && source.value !== field.value);
        field.setCustomValidity(mismatch ? 'Passwords do not match.' : '');
        if (mismatch && !mismatchWasLogged) window.BCLog?.warn('auth.password_confirmation.mismatch');
        mismatchWasLogged = mismatch;
      };
      field.addEventListener('input', validate);
      source.addEventListener('input', validate);
      validate();
    });
  });
})(window, document);
