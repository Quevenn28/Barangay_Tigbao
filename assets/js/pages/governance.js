document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', async event => {
    if (form.dataset.confirmed === 'true') return;
    event.preventDefault();
    const confirmed = await window.BcAlert.confirm({
        title: form.dataset.confirmTitle || 'Please confirm',
        text: form.dataset.confirm,
        confirmButtonText: form.dataset.confirmButton || 'Continue',
        cancelButtonText: 'Cancel',
        action: form.querySelector('[name="action"]')?.value || 'form_submission',
    });
    if (!confirmed) return;
    form.dataset.confirmed = 'true';
    if (typeof form.requestSubmit === 'function') form.requestSubmit(event.submitter || undefined);
    else form.submit();
}));
