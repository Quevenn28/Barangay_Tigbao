(function (window, document) {
  'use strict';

  function readCertificateOptions() {
    const source = document.getElementById('certificate-options');
    if (!source) return {};
    try {
      return JSON.parse(source.textContent);
    } catch (error) {
      window.BCLog?.error('certificate.options.invalid', { message: error.message });
      return {};
    }
  }

  function formatFee(fee) {
    const amount = Number.parseFloat(fee);
    return !Number.isFinite(amount) || amount <= 0 ? 'FREE' : `PHP ${amount.toFixed(2)}`;
  }

  document.addEventListener('DOMContentLoaded', () => {
    const options = readCertificateOptions();
    const form = document.querySelector('[data-certificate-request-form]');
    const requestFor = document.getElementById('request-for');
    const representativeFields = document.getElementById('representative-fields');
    function updateBeneficiaryFields() {
      if (!requestFor || !representativeFields) return;
      const another = requestFor.value === 'another';
      representativeFields.hidden = !another;
      representativeFields.querySelectorAll('input').forEach(input => { input.required = another; });
      const evidence = form?.querySelector('[name="supporting_docs"]');
      if (evidence) evidence.required = another;
    }
    requestFor?.addEventListener('change', updateBeneficiaryFields);
    updateBeneficiaryFields();
    const feeBox = document.getElementById('fee_info');
    const feeLabel = document.getElementById('fee_label');
    const feeDetail = document.getElementById('fee_detail');

    function updateFeeInfo(type, userInitiated = false) {
      const option = options[type];
      if (!option || !feeBox || !feeLabel || !feeDetail) return;

      feeBox.hidden = false;
      feeBox.style.display = 'flex';
      feeLabel.textContent = `${option.label} - Fee: ${formatFee(option.fee)}`;
      feeDetail.textContent = `Estimated processing time: ${option.days} business days. ${Number(option.fee) > 0 ? 'Treasurer confirmation is required before QR payments are cleared for certificate processing.' : 'No processing fee for this certificate.'}`;
      if (userInitiated) {
        window.BCLog?.info('certificate.type.selected', { certificateType: type, processingDays: option.days });
      }
    }

    document.querySelectorAll('[name="certificate_type"]').forEach((input) => {
      input.addEventListener('change', () => updateFeeInfo(input.value, true));
    });

    const selected = document.querySelector('[name="certificate_type"]:checked');
    if (selected) updateFeeInfo(selected.value);

    form?.querySelector('[name="supporting_docs"]')?.addEventListener('change', (event) => {
      const file = event.currentTarget.files?.[0];
      window.BCLog?.info('certificate.supporting_document.selected', {
        selected: Boolean(file),
        mimeType: file?.type || 'unknown',
        sizeBytes: file?.size || 0,
      });
    });

    form?.addEventListener('submit', () => {
      const certificateType = form.querySelector('[name="certificate_type"]:checked')?.value || 'none';
      window.BCLog?.info('certificate.request.submit_started', { certificateType, valid: form.checkValidity() });
    });
  });
})(window, document);
