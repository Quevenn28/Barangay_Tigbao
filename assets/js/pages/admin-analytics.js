(function (window, document) {
  'use strict';

  function readConfig() {
    try {
      return JSON.parse(document.getElementById('admin-analytics-config')?.textContent || '{}');
    } catch (error) {
      window.BCLog?.error('admin.analytics.config_invalid', { message: error.message });
      return {};
    }
  }

  function csvCell(value) {
    const text = String(value ?? '');
    return /[",\n]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
  }

  document.addEventListener('DOMContentLoaded', () => {
    const config = readConfig();
    const certificates = config.monthlyCertificates || [];
    const reports = config.monthlyReports || [];

    if (typeof window.Chart !== 'undefined') {
      const certificateCanvas = document.getElementById('certTrend');
      if (certificateCanvas) {
        new window.Chart(certificateCanvas, {
          type: 'line',
          data: {
            labels: certificates.map((item) => item.label),
            datasets: [
              { label: 'Total', data: certificates.map((item) => Number(item.total)), borderColor: '#43bd4b', backgroundColor: 'rgba(67,189,75,.1)', fill: true, tension: 0.4, pointRadius: 4 },
              { label: 'Approved', data: certificates.map((item) => Number(item.approved)), borderColor: '#059669', backgroundColor: 'transparent', tension: 0.4, pointRadius: 4 },
              { label: 'Rejected', data: certificates.map((item) => Number(item.rejected)), borderColor: '#dc2626', backgroundColor: 'transparent', tension: 0.4, pointRadius: 4 },
            ],
          },
          options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: '#f1f5f9' } } } },
        });
      }

      const reportCanvas = document.getElementById('reportTrend');
      if (reportCanvas) {
        new window.Chart(reportCanvas, {
          type: 'bar',
          data: {
            labels: reports.map((item) => item.label),
            datasets: [
              { label: 'Total', data: reports.map((item) => Number(item.total)), backgroundColor: '#7c3aed', borderRadius: 5 },
              { label: 'Resolved', data: reports.map((item) => Number(item.resolved)), backgroundColor: '#059669', borderRadius: 5 },
            ],
          },
          options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true } } },
        });
      }
      window.BCLog?.info('admin.analytics.charts_rendered', { months: certificates.length });
    }

    document.querySelector('[data-export-csv]')?.addEventListener('click', () => {
      window.BCLog?.info('admin.analytics.export_started', { rowCount: certificates.length });
      const rows = [['Month', 'Total Requests', 'Approved', 'Rejected', 'Released']];
      certificates.forEach((item) => rows.push([
        item.label,
        Number(item.total),
        Number(item.approved),
        Number(item.rejected),
        Number(item.released || 0),
      ]));
      const csv = rows.map((row) => row.map(csvCell).join(',')).join('\n');
      const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
      const link = document.createElement('a');
      link.href = url;
      link.download = `barangay_tigbao_report_${config.exportDate || 'export'}.csv`;
      link.click();
      URL.revokeObjectURL(url);
      window.BCLog?.info('admin.analytics.export_succeeded', { rowCount: certificates.length });
    });
  });
})(window, document);
