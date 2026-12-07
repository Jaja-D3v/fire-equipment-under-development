(() => {
  const modalElement = document.getElementById('dailyInspectionReviewModal');
  if (!modalElement) return;

  const text = (id, value) => {
    const element = document.getElementById(id);
    if (element) element.textContent = value || '—';
  };
  const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[character]));

  window.viewDailyInspectionReview = async (transactionId) => {
    try {
      const response = await fetch(`backend/controller/DailyInspectionController.php?action=getReview&transaction_id=${encodeURIComponent(transactionId)}`);
      const payload = await response.json();
      if (!response.ok || !payload.success || !payload.inspection) throw new Error(payload.message || 'Unable to load Daily Inspection details.');

      const inspection = payload.inspection;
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

      bootstrap.Modal.getOrCreateInstance(modalElement).show();
    } catch (error) {
      alert(error.message);
    }
  };
})();
