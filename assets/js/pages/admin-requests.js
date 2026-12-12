(function (window, document) {
  'use strict';

  function readConfig() {
    try {
      return JSON.parse(document.getElementById('admin-request-config')?.textContent || '{}');
    } catch (error) {
      window.BCLog?.error('admin.request.config_invalid', { message: error.message });
      return {};
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    const config = readConfig();
    const modalElement = document.getElementById('manageModal');
    if (!modalElement || typeof window.bootstrap === 'undefined') return;

    const modal = new window.bootstrap.Modal(modalElement);
    const escapeHtml = window.BCHttp.escapeHtml;
    const statusOptions = ['verify', 'reject', 'cancel'];
    const statusLabels = config.statusLabels || {};
    const certificateLabels = config.certificateLabels || {};

    function openRequest(request) {
      const body = document.getElementById('modal_body');
      if (!body || !request) return;
      let beneficiary = {};
      try { beneficiary = JSON.parse(request.beneficiary_snapshot || '{}'); } catch (_) { /* Legacy requests have no snapshot. */ }

      body.innerHTML = `
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <div class="modal-summary-card">
              <div class="modal-summary-label">Resident Info</div>
              <div class="fw-700 mb-1">${escapeHtml(request.full_name)}</div>
              <div class="modal-summary-copy">${escapeHtml(request.purok)}</div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="modal-summary-card">
              <div class="modal-summary-label">Request Info</div>
              <div class="fw-700 mb-1">${escapeHtml(certificateLabels[request.certificate_type] || request.certificate_type)}</div>
              <div class="modal-summary-copy">Tracking: <code>${escapeHtml(request.tracking_number)}</code></div>
              <div class="modal-summary-copy">Payment: ${escapeHtml(request.payment_status)} / Verification: ${escapeHtml(request.verification_status)}</div><div class="modal-summary-copy mt-1">Purpose: ${escapeHtml(request.purpose)}</div>
            </div>
          </div>
        </div>
        <div class="mb-3 small">
          <strong>Beneficiary:</strong> ${escapeHtml(beneficiary.full_name || 'Historical identity review required')}
          (${escapeHtml(beneficiary.resident_code || '')})<br>
          <strong>Representative relationship:</strong> ${escapeHtml(request.representative_relationship || 'Personal application')}<br>
          <strong>Reason:</strong> ${escapeHtml(request.representative_reason || '')}<br>
          <strong>Authorized recipient:</strong> ${escapeHtml(request.authorized_recipient || '')}<br>
          <strong>Stored fee:</strong> ${escapeHtml(request.fee_due ?? 'Historical fee unresolved')}
        </div>
        <div class="mb-3">
          <label class="form-label fw-600 small" for="modal_status">Review decision</label>
          <select class="form-select" id="modal_status">
            ${statusOptions.map((status) => `<option value="${status}" ${status === request.status ? 'selected' : ''}>${escapeHtml(statusLabels[status] || status)}</option>`).join('')}
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-600 small" for="modal_remarks">${request.status === 'rejected' ? 'Rejection reason' : 'Review reason / authorization evidence reference'}</label>
          <textarea class="form-control" id="modal_remarks" rows="3" placeholder="${request.status === 'rejected' ? 'Enter the reason that will be sent to the resident...' : 'Required review reason and evidence reference...'}">${escapeHtml(request.remarks || '')}</textarea>
        </div>
        <div class="alert alert-info border-0 rounded-3 py-2 small">
          <i class="bi bi-info-circle me-1"></i>Verify only after checking beneficiary consent and certificate-specific requirements. Payment and processing are handled by the Treasurer and Secretary.
        </div>
        ${request.supporting_docs ? `<div class="mb-3"><a href="document.php?request_id=${Number(request.request_id)}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark-text me-1"></i>View Supporting Documents</a></div>` : ''}
        <div class="d-flex gap-2 mt-3">
          <button class="btn btn-primary flex-grow-1" type="button" data-request-save data-id="${Number(request.request_id)}"><i class="bi bi-check-circle me-2"></i>Save Changes</button>
          
        </div>`;
      if (!config.canReview) {
        body.querySelector('#modal_status')?.closest('.mb-3')?.remove();
        body.querySelector('#modal_remarks')?.closest('.mb-3')?.remove();
        body.querySelector('[data-request-save]')?.remove();
      } else {
        const decision = body.querySelector('#modal_status');
        const reasonLabel = body.querySelector('label[for="modal_remarks"]');
        const reasonInput = body.querySelector('#modal_remarks');
        decision?.addEventListener('change', () => {
          const rejecting = decision.value === 'reject';
          if (reasonLabel) reasonLabel.textContent = rejecting ? 'Rejection reason (sent to resident)' : 'Review reason / authorization evidence reference';
          if (reasonInput) reasonInput.placeholder = rejecting ? 'Enter the reason that will be sent to the resident...' : 'Required review reason and evidence reference...';
        });
      }
      modal.show();
      window.BCLog?.info('admin.request.modal_opened', { requestId: Number(request.request_id) });
    }

    async function saveRequest(button) {
      const requestId = Number(button.dataset.id);
      const status = document.getElementById('modal_status')?.value || '';
      const remarks = document.getElementById('modal_remarks')?.value || '';
      if (status === 'reject' && !remarks.trim()) {
        window.BcAlert?.error('Enter a rejection reason so the resident knows why the request was rejected.', 'Rejection reason required');
        return;
      }
      const payload = new URLSearchParams({
        action: 'update_status',
        request_id: String(requestId),
        status,
        remarks,
      });
      payload.set(config.csrfParam, config.csrfToken);

      window.BCHttp.setButtonBusy(button, true, 'Saving...');
      window.BCLog?.info('admin.request.update_started', { requestId, status });
      try {
        const data = await window.BCHttp.requestJson('requests.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: payload.toString(),
        });
        modal.hide();
        window.BCLog?.info('admin.request.update_succeeded', { requestId, status });
        await window.BcAlert?.success(data.message, 'Request updated');
        window.location.reload();
      } catch (error) {
        window.BCLog?.error('admin.request.update_failed', { requestId, status, message: error.message });
        window.BcAlert?.error(error.message, 'Unable to update request');
        window.BCHttp.setButtonBusy(button, false);
      }
    }

    document.addEventListener('click', (event) => {
      const openButton = event.target.closest('[data-request-open]');
      if (openButton) {
        try {
          openRequest(JSON.parse(openButton.dataset.request || '{}'));
        } catch (error) {
          window.BCLog?.error('admin.request.data_invalid', { message: error.message });
        }
        return;
      }

      const saveButton = event.target.closest('[data-request-save]');
      if (saveButton) {
        saveRequest(saveButton);
        return;
      }

      const printButton = event.target.closest('[data-request-print]');
      if (printButton) {
        const requestId = Number(printButton.dataset.id);
        window.BCLog?.info('admin.request.print_requested', { requestId });
        window.open(`print-certificate.php?id=${requestId}`, '_blank', 'width=900,height=700');
      }
    });

    if (Number(config.selectedRequestId) > 0) {
      const trigger = document.querySelector(`[data-request-id="${Number(config.selectedRequestId)}"]`);
      if (trigger) trigger.click();
      else if (config.selectedRequest) openRequest(config.selectedRequest);
    }
  });
})(window, document);
