(function (window, document) {
  'use strict';

  
  document.addEventListener('DOMContentLoaded', () => {
    const eventSource = document.getElementById('certificate-request-event-data');
    if (!eventSource) return;

    let requestData;
    try {
      requestData = JSON.parse(eventSource.textContent);
    } catch (error) {
      console.error('Unable to read certificate request event data.', error);
      return;
    }

    // HANDLER 1: Give a visible confirmation response using the event data.
    function showSubmissionConfirmation(event) {
      const { trackingNumber, status } = event.detail;
      const successAlert = document.querySelector('.alert-success');
      if (successAlert) {
        successAlert.dataset.eventHandled = 'true';
        successAlert.setAttribute('aria-label', `Certificate request ${trackingNumber} submitted with status ${status}`);
      }
      console.log(`Handler 1: Confirmation displayed for ${trackingNumber}.`);
    }

    // HANDLER 2: Store useful event data for the resident's current browser session.
    function rememberLatestTracking(event) {
      const { requestId, trackingNumber } = event.detail;
      sessionStorage.setItem('barangayconnect.latestRequestId', String(requestId));
      sessionStorage.setItem('barangayconnect.latestTrackingNumber', trackingNumber);
      console.log(`Handler 2: Tracking number ${trackingNumber} saved to session storage.`);
    }

    // HANDLER 3: Record an audit-style browser log from the same event.
    function logRequestAudit(event) {
      const { requestId, residentId, certificateType, requestDate } = event.detail;
      console.log('Handler 3: Request audit recorded.', {
        requestId,
        residentId,
        certificateType,
        requestDate,
      });
    }

    // Register the named handlers (similar to delegates/callbacks).
    document.addEventListener('barangay:certificate-request-submitted', showSubmissionConfirmation);
    document.addEventListener('barangay:certificate-request-submitted', rememberLatestTracking);
    document.addEventListener('barangay:certificate-request-submitted', logRequestAudit);

    // ANONYMOUS / LAMBDA HANDLER required by Activity 3.
    document.addEventListener('barangay:certificate-request-submitted', (event) => {
      console.log(`Lambda: New certificate request detected! Status: ${event.detail.status}`);
    });

    // ONE EVENT carrying multiple pieces of event data.
    const submittedEvent = new CustomEvent('barangay:certificate-request-submitted', {
      detail: requestData,
    });

    console.log('Event: Certificate request submitted', requestData);
    document.dispatchEvent(submittedEvent);
  });
})(window, document);
