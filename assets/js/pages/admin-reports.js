(function (window, document) {
  'use strict';

  function readConfig() {
    try {
      return JSON.parse(document.getElementById('admin-report-config')?.textContent || '{}');
    } catch (error) {
      window.BCLog?.error('admin.report.config_invalid', { message: error.message });
      return {};
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    const config = readConfig();
    const modalElement = document.getElementById('reportModal');
    if (!modalElement || typeof window.bootstrap === 'undefined') return;

    const modal = new window.bootstrap.Modal(modalElement);
    const escapeHtml = window.BCHttp.escapeHtml;
    const statuses = ['pending', 'acknowledged', 'in_progress', 'resolved', 'closed'];
    const priorities = ['low', 'medium', 'high', 'critical'];
    const categoryLabels = config.categoryLabels || {};

    function titleCase(value) {
      return String(value).replace(/_/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
    }

    function openReport(report) {
      const body = document.getElementById('report_modal_body');
      if (!body || !report) return;

      body.innerHTML = `
        <div class="row g-3 mb-3">
          <div class="col-md-6"><div class="modal-summary-card">
            <div class="modal-summary-label">Resident</div>
            <div class="fw-700">${escapeHtml(report.full_name)}</div>
            <div class="modal-summary-copy">${escapeHtml(report.purok)} &middot; ${escapeHtml(report.phone)}</div>
          </div></div>
          <div class="col-md-6"><div class="modal-summary-card">
            <div class="modal-summary-label">Report Info</div>
            <div class="fw-700">${escapeHtml(categoryLabels[report.category] || report.category)}</div>
            <div class="modal-summary-copy">Tracking: <code>${escapeHtml(report.tracking_number)}</code></div>
          </div></div>
        </div>
        <div class="modal-summary-card mb-3">
          <div class="fw-600 mb-1">Description</div><p class="modal-summary-copy mb-0">${escapeHtml(report.description)}</p>
          <div class="fw-600 mt-2 mb-1">Location</div><p class="modal-summary-copy mb-0">${escapeHtml(report.location)}</p>
        </div>
        ${report.image ? `<div class="mb-3"><img src="../uploads/issues/${encodeURIComponent(report.image)}" class="img-fluid rounded-3 report-modal-image" alt="Submitted issue"></div>` : ''}
        <div class="row g-2 mb-3">
          <div class="col-md-6"><label class="form-label fw-600 small" for="rpt_status">Update Status</label>
            <select class="form-select" id="rpt_status">${statuses.map((status) => `<option value="${status}" ${status === report.status ? 'selected' : ''}>${titleCase(status)}</option>`).join('')}</select>
          </div>
          <div class="col-md-6"><label class="form-label fw-600 small" for="rpt_priority">Priority</label>
            <select class="form-select" id="rpt_priority">${priorities.map((priority) => `<option value="${priority}" ${priority === report.priority ? 'selected' : ''}>${titleCase(priority)}</option>`).join('')}</select>
          </div>
        </div>
        <div class="mb-3"><label class="form-label fw-600 small" for="rpt_remarks">Remarks / Update for Resident</label>
          <textarea class="form-control" id="rpt_remarks" rows="3">${escapeHtml(report.remarks || '')}</textarea>
        </div>
        <div class="mb-3"><label class="form-label fw-600 small" for="rpt_img">Resolution Image (Optional)</label>
          <input type="file" class="form-control" id="rpt_img" accept="image/jpeg,image/png,image/webp">
        </div>
        <button class="btn btn-danger w-100" type="button" data-report-save data-id="${Number(report.report_id)}"><i class="bi bi-check-circle me-2"></i>Save Changes</button>`;
      modal.show();
      window.BCLog?.info('admin.report.modal_opened', { reportId: Number(report.report_id) });
    }

    async function saveReport(button) {
      const reportId = Number(button.dataset.id);
      const status = document.getElementById('rpt_status')?.value || '';
      const priority = document.getElementById('rpt_priority')?.value || '';
      const formData = new FormData();
      formData.append('action', 'update_status');
      formData.append('report_id', String(reportId));
      formData.append('status', status);
      formData.append('priority', priority);
      formData.append('remarks', document.getElementById('rpt_remarks')?.value || '');
      formData.append(config.csrfParam, config.csrfToken);
      const image = document.getElementById('rpt_img')?.files?.[0];
      if (image) formData.append('resolution_image', image);

      window.BCHttp.setButtonBusy(button, true, 'Saving...');
      window.BCLog?.info('admin.report.update_started', { reportId, status, priority, hasImage: Boolean(image) });
      try {
        const data = await window.BCHttp.requestJson('reports.php', {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: formData,
        });
        modal.hide();
        window.BCLog?.info('admin.report.update_succeeded', { reportId, status, priority });
        await window.BcAlert?.success(data.message, 'Report updated');
        window.location.reload();
      } catch (error) {
        window.BCLog?.error('admin.report.update_failed', { reportId, status, priority, message: error.message });
        window.BcAlert?.error(error.message, 'Unable to update report');
        window.BCHttp.setButtonBusy(button, false);
      }
    }

    document.addEventListener('click', (event) => {
      const openButton = event.target.closest('[data-report-open]');
      if (openButton) {
        try {
          openReport(JSON.parse(openButton.dataset.report || '{}'));
        } catch (error) {
          window.BCLog?.error('admin.report.data_invalid', { message: error.message });
        }
        return;
      }

      const saveButton = event.target.closest('[data-report-save]');
      if (saveButton) saveReport(saveButton);
    });

    if (Number(config.selectedReportId) > 0) {
      const trigger = document.querySelector(`[data-report-id="${Number(config.selectedReportId)}"]`);
      if (trigger) trigger.click();
      else if (config.selectedReport) openReport(config.selectedReport);
    }
  });
})(window, document);
