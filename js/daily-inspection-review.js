(() => {
  const modalElement = document.getElementById('dailyInspectionReviewModal');
  const decisionModalElement = document.getElementById('dailyInspectionDecisionModal');
  if (!modalElement || !decisionModalElement) return;
  let currentInspection = null;
  let currentDecision = '';
  let decisionSubmitting = false;

  const text = (id, value) => {
    const element = document.getElementById(id);
    if (element) element.textContent = value || '—';
  };
  const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[character]));
  const showError = (id, message) => {
    const element = document.getElementById(id);
    if (!element) return;
    element.textContent = message;
    element.classList.remove('d-none');
  };
  const clearError = (id) => document.getElementById(id)?.classList.add('d-none');

  function showEvaluationSuccess(decision) {
    const notification = document.getElementById('dailyInspectionEvaluationSuccess');
    if (!notification) return;
    text('dailyEvaluationSuccessTitle', decision === 'approved' ? 'Daily Inspection Approved' : 'Daily Inspection Rejected');
    text('dailyEvaluationSuccessText', decision === 'approved' ? 'The Daily Inspection was approved successfully.' : 'The Daily Inspection was rejected successfully.');
    notification.classList.remove('d-none');
    setTimeout(() => notification.classList.add('d-none'), 3000);
  }

  function openDecision(decision) {
    if (!currentInspection || decisionSubmitting) return;
    currentDecision = decision;
    clearError('dailyDecisionError');
    text('dailyDecisionCategory', currentInspection.category);
    text('dailyDecisionLocation', currentInspection.location);
    text('dailyDecisionInspector', currentInspection.submitted_by);
    text('dailyInspectionDecisionTitle', decision === 'approved' ? 'Confirm Daily Inspection Approval' : 'Confirm Daily Inspection Rejection');
    text('dailyDecisionMessage', decision === 'approved' ? 'Are you sure you want to approve this Daily Inspection?' : 'Are you sure you want to reject this Daily Inspection?');
    const reasonGroup = document.getElementById('dailyDecisionReasonGroup');
    const reason = document.getElementById('dailyDecisionReason');
    reasonGroup.classList.toggle('d-none', decision !== 'rejected');
    if (decision === 'approved') reason.value = '';
    const confirmButton = document.getElementById('dailyDecisionConfirm');
    confirmButton.className = `btn ${decision === 'approved' ? 'btn-success' : 'btn-danger'}`;
    confirmButton.textContent = decision === 'approved' ? 'Confirm Approval' : 'Confirm Rejection';
    bootstrap.Modal.getOrCreateInstance(decisionModalElement).show();
    if (decision === 'rejected') setTimeout(() => reason.focus(), 200);
  }

  async function submitDecision() {
    if (!currentInspection || !currentDecision || decisionSubmitting) return;
    const reason = document.getElementById('dailyDecisionReason');
    if (currentDecision === 'rejected' && !reason.value.trim()) {
      showError('dailyDecisionError', 'A rejection reason is required.');
      reason.focus();
      return;
    }
    decisionSubmitting = true;
    clearError('dailyDecisionError');
    const confirmButton = document.getElementById('dailyDecisionConfirm');
    const cancelButton = document.getElementById('dailyDecisionCancel');
    const closeButton = document.getElementById('dailyDecisionClose');
    confirmButton.disabled = true;
    cancelButton.disabled = true;
    closeButton.disabled = true;
    confirmButton.textContent = 'Processing…';
    try {
      const body = new URLSearchParams({ action: 'evaluate', transaction_id: currentInspection.transaction_id, decision: currentDecision, rejection_reason: reason.value.trim() });
      const response = await fetch('backend/controller/DailyInspectionController.php', { method: 'POST', body });
      const payload = await response.json();
      if (!response.ok || !payload.success) throw new Error(payload.message || 'Daily Inspection could not be evaluated.');
      bootstrap.Modal.getInstance(decisionModalElement)?.hide();
      bootstrap.Modal.getInstance(modalElement)?.hide();
      showEvaluationSuccess(currentDecision);
      setTimeout(() => window.location.reload(), 3200);
    } catch (error) {
      showError('dailyDecisionError', error.message);
    } finally {
      decisionSubmitting = false;
      confirmButton.disabled = false;
      cancelButton.disabled = false;
      closeButton.disabled = false;
      confirmButton.textContent = currentDecision === 'approved' ? 'Confirm Approval' : 'Confirm Rejection';
    }
  }

  window.viewDailyInspectionReview = async (transactionId) => {
    clearError('dailyReviewError');
    try {
      const response = await fetch(`backend/controller/DailyInspectionController.php?action=getReview&transaction_id=${encodeURIComponent(transactionId)}`);
      const payload = await response.json();
      if (!response.ok || !payload.success || !payload.inspection) throw new Error(payload.message || 'Unable to load Daily Inspection details.');

      const inspection = payload.inspection;
      currentInspection = { ...inspection, transaction_id: Number(transactionId), can_evaluate: !!payload.can_evaluate };
      text('dailyReviewInspector', inspection.submitted_by);
      text('dailyReviewBranch', inspection.branch);
      text('dailyReviewLocation', inspection.location);
      text('dailyReviewCategory', inspection.category);
      text('dailyReviewCode', inspection.qr_code);
      text('dailyReviewDate', inspection.submitted_at);
      text('dailyReviewStatus', inspection.status);

      const parameters = {};
      (inspection.items || []).forEach((item) => {
        const key = String(item.parameter_id);
        if (!parameters[key]) parameters[key] = { name: item.parameter_name, location: item.location, items: [] };
        parameters[key].items.push(item);
      });
      const checklist = document.getElementById('dailyReviewChecklist');
      checklist.innerHTML = Object.values(parameters).map((parameter, index) => `
        <section class="border rounded-3 mb-3 overflow-hidden">
          <div class="bg-light px-3 py-2"><strong>${index + 1}. ${escapeHtml(parameter.name)}</strong>${parameter.location ? `<span class="small text-body-secondary ms-2">${escapeHtml(parameter.location)}</span>` : ''}</div>
          <div class="list-group list-group-flush">${parameter.items.map((item) => `
            <div class="list-group-item">
              <div class="fw-semibold">${escapeHtml(item.what_to_check)}</div>
              ${item.how_to_check ? `<div class="small text-body-secondary">How to Check: ${escapeHtml(item.how_to_check)}</div>` : ''}
              <div class="small mt-1"><span class="badge ${item.status === 'Good' ? 'bg-success' : item.status === 'No Good' ? 'bg-danger' : item.status === 'N/A' ? 'bg-secondary' : 'bg-warning text-dark'}">${escapeHtml(item.status || 'Not recorded')}</span></div>
            </div>`).join('')}</div>
        </section>`).join('') || '<p class="text-body-secondary mb-0">No checklist answers were found for this inspection.</p>';

      document.getElementById('dailyReviewActions').classList.toggle('d-none', !currentInspection.can_evaluate || String(currentInspection.status).toLowerCase() !== 'pending');
      bootstrap.Modal.getOrCreateInstance(modalElement).show();
    } catch (error) {
      showError('dailyReviewError', error.message);
      bootstrap.Modal.getOrCreateInstance(modalElement).show();
    }
  };

  document.getElementById('dailyReviewApprove').addEventListener('click', () => openDecision('approved'));
  document.getElementById('dailyReviewReject').addEventListener('click', () => openDecision('rejected'));
  document.getElementById('dailyDecisionConfirm').addEventListener('click', submitDecision);
})();
