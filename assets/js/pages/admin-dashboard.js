(function (window, document) {
  'use strict';

  function readConfig() {
    try {
      return JSON.parse(document.getElementById('admin-dashboard-config')?.textContent || '{}');
    } catch (error) {
      window.BCLog?.error('admin.dashboard.config_invalid', { message: error.message });
      return {};
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.Chart === 'undefined') {
      window.BCLog?.error('admin.dashboard.charts_unavailable');
      return;
    }

    const config = readConfig();
    const monthly = config.monthly || [];
    const certificateData = config.certificateData || [];
    const issueData = config.issueData || [];
    const certificateLabels = config.certificateLabels || {};
    const issueLabels = config.issueLabels || {};

    const monthlyCanvas = document.getElementById('monthlyChart');
    if (monthlyCanvas) {
      new window.Chart(monthlyCanvas, {
        type: 'bar',
        data: {
          labels: monthly.map((item) => item.month),
          datasets: [
            { label: 'Approved', data: monthly.map((item) => Number(item.approved)), backgroundColor: '#059669', borderRadius: 6 },
            { label: 'Total', data: monthly.map((item) => Number(item.total)), backgroundColor: '#43bd4b', borderRadius: 6 },
            { label: 'Rejected', data: monthly.map((item) => Number(item.rejected)), backgroundColor: '#dc2626', borderRadius: 6 },
          ],
        },
        options: {
          responsive: true,
          plugins: { legend: { position: 'bottom' } },
          scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: '#f1f5f9' } } },
        },
      });
    }

    const certificateCanvas = document.getElementById('certChart');
    if (certificateCanvas) {
      new window.Chart(certificateCanvas, {
        type: 'doughnut',
        data: {
          labels: certificateData.map((item) => certificateLabels[item.certificate_type] || item.certificate_type),
          datasets: [{
            data: certificateData.map((item) => Number(item.cnt)),
            backgroundColor: ['#43bd4b', '#059669', '#d97706', '#ea580c', '#7c3aed'],
            borderWidth: 0,
            hoverOffset: 4,
          }],
        },
        options: { responsive: true, plugins: { legend: { position: 'right', labels: { font: { size: 11 } } } }, cutout: '65%' },
      });
    }

    const issueCanvas = document.getElementById('issueChart');
    if (issueCanvas) {
      new window.Chart(issueCanvas, {
        type: 'doughnut',
        data: {
          labels: issueData.map((item) => issueLabels[item.category] || item.category),
          datasets: [{
            data: issueData.map((item) => Number(item.cnt)),
            backgroundColor: ['#dc2626', '#ea580c', '#0891b2', '#d97706', '#7c3aed', '#059669', '#64748b'],
            borderWidth: 0,
            hoverOffset: 4,
          }],
        },
        options: { responsive: true, plugins: { legend: { position: 'right', labels: { font: { size: 11 } } } }, cutout: '65%' },
      });
    }

    window.BCLog?.info('admin.dashboard.charts_rendered', {
      monthlyPoints: monthly.length,
      certificateTypes: certificateData.length,
      issueCategories: issueData.length,
    });
  });
})(window, document);
