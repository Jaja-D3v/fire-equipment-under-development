(() => {
  const modalElement = document.getElementById("dailyInspectionReviewModal");
  const decisionModalElement = document.getElementById(
    "dailyInspectionDecisionModal",
  );
  if (!modalElement || !decisionModalElement) return;
  let currentInspection = null;
  let currentDecision = "";
  let decisionSubmitting = false;
  let correctionSaving = false;

  const text = (id, value) => {
    const element = document.getElementById(id);
    if (element) element.textContent = value || "—";
  };
  const escapeHtml = (value) =>
    String(value ?? "").replace(
      /[&<>"']/g,
      (character) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#039;",
        })[character],
    );
  const showError = (id, message) => {
    const element = document.getElementById(id);
    if (!element) return;
    element.textContent = message;
    element.classList.remove("d-none");
  };
  const clearError = (id) =>
    document.getElementById(id)?.classList.add("d-none");
  const showReviewModal = () => {
    const modalManager = window.dailyReportsModalManager;
    if (modalManager) modalManager.show(modalElement);
    else bootstrap.Modal.getOrCreateInstance(modalElement).show();
  };

  function showEvaluationSuccess(decision) {
    const notification = document.getElementById(
      "dailyInspectionEvaluationSuccess",
    );
    if (!notification) return;
    text(
      "dailyEvaluationSuccessTitle",
      decision === "approved"
        ? "Daily Inspection Approved"
        : "Daily Inspection Rejected",
    );
    text(
      "dailyEvaluationSuccessText",
      decision === "approved"
        ? "The Daily Inspection was approved successfully."
        : "The Daily Inspection was rejected successfully.",
    );
    notification.classList.remove("d-none");
    setTimeout(() => notification.classList.add("d-none"), 3000);
  }

  function renderReview(inspection, group, canEvaluate, correction = null) {
    currentInspection = {
      ...inspection,
      group,
      can_evaluate: !!canEvaluate,
      correction,
    };
    text(
      "dailyReviewInspector",
      group ? "Multiple inspectors" : inspection.submitted_by,
    );
    text("dailyReviewBranch", inspection.branch);
    text(
      "dailyReviewLocation",
      group
        ? `${inspection.location_count || 0} location${Number(inspection.location_count) === 1 ? "" : "s"}`
        : inspection.location,
    );
    text("dailyReviewCategory", inspection.category);
    text(
      "dailyReviewCode",
      group ? "Multiple equipment codes" : inspection.qr_code,
    );
    text("dailyReviewDate", inspection.submitted_at);
    text("dailyReviewStatus", inspection.status || "Pending");

    const locations = {};
    (inspection.items || []).forEach((item) => {
      const key = group
        ? `${item.transaction_id}:${item.parameter_id}`
        : String(item.parameter_id);
      const location = item.location || "Unspecified location";
      if (!locations[location]) locations[location] = {};
      if (!locations[location][key])
        locations[location][key] = {
          name: item.parameter_name,
          qrCode: item.qr_code,
          inspector: item.submitted_by,
          submittedAt: item.submitted_at,
          items: [],
        };
      locations[location][key].items.push(item);
    });
    const checklist = document.getElementById("dailyReviewChecklist");
    let parameterNumber = 0;
    checklist.innerHTML =
      Object.entries(locations)
        .map(
          ([location, parameters]) => `
      <section class="border rounded-3 mb-3 overflow-hidden">
        <div class="bg-light px-3 py-2 fw-semibold"><i class="bi bi-geo-alt me-1"></i>${escapeHtml(location)}</div>
        ${Object.values(parameters)
          .map((parameter) => {
            parameterNumber += 1;
            return `<div class="border-top">
            <div class="px-3 py-2"><strong>${parameterNumber}. ${escapeHtml(parameter.name)}</strong>${parameter.qrCode ? `<span class="small text-body-secondary ms-2">Code: ${escapeHtml(parameter.qrCode)}</span>` : ""}${group ? `<div class="small text-body-secondary mt-1">${escapeHtml(parameter.inspector || "Unknown inspector")} &middot; ${escapeHtml(parameter.submittedAt || "")}</div>` : ""}</div>
            <div class="list-group list-group-flush">${parameter.items
              .map((item) => {
                const corrected =
                  Number(item.correction_id || 0) > 0 && item.status === "Good";
                const canCorrectItem =
                  !!correction?.can_correct &&
                  (item.status === "No Good" || corrected);
                const correctionControl = canCorrectItem
                  ? `<div class="form-check mt-2">
                <input class="form-check-input daily-correction-checkbox" type="checkbox" id="daily-correction-${item.transaction_id}-${item.checklist_id}" data-transaction-id="${Number(item.transaction_id)}" data-parameter-id="${Number(item.parameter_id)}" data-checklist-id="${Number(item.checklist_id)}" ${corrected ? "checked" : ""}>
                <label class="form-check-label" for="daily-correction-${item.transaction_id}-${item.checklist_id}">Corrected by Safety Officer</label>
                <small class="d-block text-body-secondary daily-correction-feedback" role="status"></small>
              </div>`
                  : corrected
                    ? '<div class="small text-info-emphasis mt-2">Corrected by Safety Officer</div>'
                    : "";
                return `
              <div class="list-group-item">
                <div class="fw-semibold">${escapeHtml(item.what_to_check)}</div>
                ${item.how_to_check ? `<div class="small text-body-secondary">How to Check: ${escapeHtml(item.how_to_check)}</div>` : ""}
                <div class="small mt-1"><span class="badge ${item.status === "Good" ? "bg-success" : item.status === "No Good" ? "bg-danger" : item.status === "N/A" ? "bg-secondary" : "bg-warning text-dark"}">${escapeHtml(item.status || "Not recorded")}</span></div>
                ${correctionControl}
              </div>`;
              })
              .join("")}</div>
          </div>`;
          })
          .join("")}
      </section>`,
        )
        .join("") ||
      '<p class="text-body-secondary mb-0">No checklist answers were found for this inspection.</p>';

    const errors = correction?.validation_errors || [];
    if (errors.length)
      showError(
        "dailyReviewError",
        `Correction integrity warning: ${errors.join(" ")}`,
      );
    else clearError("dailyReviewError");
    const canAct =
      currentInspection.can_evaluate &&
      String(inspection.status || "pending").toLowerCase() === "pending" &&
      !!correction?.can_approve;
    document
      .getElementById("dailyReviewActions")
      .classList.toggle("d-none", !canAct);
    document.getElementById("dailyReviewApprove").innerHTML =
      `<i class="bi bi-check-lg me-1"></i>${group ? "Approve All" : "Approve"}`;
    document.getElementById("dailyReviewReject").innerHTML =
      `<i class="bi bi-x-lg me-1"></i>${group ? "Reject All" : "Reject"}`;
    checklist
      .querySelectorAll(".daily-correction-checkbox")
      .forEach((checkbox) => {
        checkbox.addEventListener("change", () =>
          saveDailyCorrection(checkbox),
        );
      });
    showReviewModal();
  }

  async function saveDailyCorrection(checkbox) {
    if (!currentInspection || correctionSaving) return;
    const previous = !checkbox.checked;
    const feedback = checkbox
      .closest(".form-check")
      ?.querySelector(".daily-correction-feedback");
    correctionSaving = true;
    checkbox.disabled = true;
    if (feedback) feedback.textContent = "Saving...";
    try {
      const body = new URLSearchParams({
        action: "correctChecklistItem",
        transaction_id: checkbox.dataset.transactionId,
        parameter_id: checkbox.dataset.parameterId,
        checklist_id: checkbox.dataset.checklistId,
        checked: checkbox.checked ? "1" : "0",
        csrf_token: currentInspection.correction?.csrf_token || "",
      });
      const response = await fetch(
        "backend/controller/DailyInspectionController.php",
        { method: "POST", body },
      );
      const payload = await response.json();
      if (!response.ok || !payload.success)
        throw new Error(
          payload.message || "Unable to save Daily Inspection correction.",
        );
      if (currentInspection.group) {
        await window.viewDailyInspectionGroup(
          currentInspection.category,
          currentInspection.branch,
          currentInspection.inspection_date,
          "pending",
        );
      } else {
        await window.viewDailyInspectionReview(
          currentInspection.transaction_id,
        );
      }
    } catch (error) {
      checkbox.checked = previous;
      if (feedback) {
        feedback.textContent = error.message || "Unable to save correction.";
        feedback.className = "d-block text-danger daily-correction-feedback";
      }
    } finally {
      correctionSaving = false;
      checkbox.disabled = false;
    }
  }

  function openDecision(decision) {
    if (!currentInspection || decisionSubmitting) return;
    currentDecision = decision;
    clearError("dailyDecisionError");
    text("dailyDecisionCategory", currentInspection.category);
    text("dailyDecisionLocation", currentInspection.location);
    text(
      "dailyDecisionInspector",
      currentInspection.group
        ? "Multiple inspectors"
        : currentInspection.submitted_by,
    );
    text(
      "dailyInspectionDecisionTitle",
      decision === "approved"
        ? "Confirm Daily Inspection Approval"
        : "Confirm Daily Inspection Rejection",
    );
    text(
      "dailyDecisionMessage",
      decision === "approved"
        ? `Are you sure you want to ${currentInspection.group ? "approve all pending submissions for" : "approve"} this Daily Inspection${currentInspection.group ? " category" : ""}?`
        : `Are you sure you want to ${currentInspection.group ? "reject all pending submissions for" : "reject"} this Daily Inspection${currentInspection.group ? " category" : ""}?`,
    );
    const reasonGroup = document.getElementById("dailyDecisionReasonGroup");
    const reason = document.getElementById("dailyDecisionReason");
    reasonGroup.classList.toggle("d-none", decision !== "rejected");
    if (decision === "approved") reason.value = "";
    const confirmButton = document.getElementById("dailyDecisionConfirm");
    confirmButton.className = `btn ${decision === "approved" ? "btn-success" : "btn-danger"}`;
    confirmButton.textContent =
      decision === "approved"
        ? currentInspection.group
          ? "Confirm Approve All"
          : "Confirm Approval"
        : currentInspection.group
          ? "Confirm Reject All"
          : "Confirm Rejection";
    bootstrap.Modal.getOrCreateInstance(decisionModalElement).show();
    if (decision === "rejected") setTimeout(() => reason.focus(), 200);
  }

  async function submitDecision() {
    if (!currentInspection || !currentDecision || decisionSubmitting) return;
    const reason = document.getElementById("dailyDecisionReason");
    if (currentDecision === "rejected" && !reason.value.trim()) {
      showError("dailyDecisionError", "A rejection reason is required.");
      reason.focus();
      return;
    }
    decisionSubmitting = true;
    clearError("dailyDecisionError");
    const confirmButton = document.getElementById("dailyDecisionConfirm");
    const cancelButton = document.getElementById("dailyDecisionCancel");
    const closeButton = document.getElementById("dailyDecisionClose");
    confirmButton.disabled = true;
    cancelButton.disabled = true;
    closeButton.disabled = true;
    confirmButton.textContent = "Processing…";
    try {
      const body = new URLSearchParams(
        currentInspection.group
          ? {
              action: "evaluateGroup",
              category: currentInspection.category,
              branch: currentInspection.branch,
              inspection_date: currentInspection.inspection_date,
              decision: currentDecision,
              rejection_reason: reason.value.trim(),
            }
          : {
              action: "evaluate",
              transaction_id: currentInspection.transaction_id,
              decision: currentDecision,
              rejection_reason: reason.value.trim(),
            },
      );
      const response = await fetch(
        "backend/controller/DailyInspectionController.php",
        { method: "POST", body },
      );
      const payload = await response.json();
      if (!response.ok || !payload.success)
        throw new Error(
          payload.message || "Daily Inspection could not be evaluated.",
        );
      bootstrap.Modal.getInstance(decisionModalElement)?.hide();
      bootstrap.Modal.getInstance(modalElement)?.hide();
      showEvaluationSuccess(currentDecision);
      setTimeout(() => window.location.reload(), 3200);
    } catch (error) {
      showError("dailyDecisionError", error.message);
    } finally {
      decisionSubmitting = false;
      confirmButton.disabled = false;
      cancelButton.disabled = false;
      closeButton.disabled = false;
      confirmButton.textContent =
        currentDecision === "approved"
          ? currentInspection.group
            ? "Confirm Approve All"
            : "Confirm Approval"
          : currentInspection.group
            ? "Confirm Reject All"
            : "Confirm Rejection";
    }
  }

  window.viewDailyInspectionReview = async (transactionId) => {
    clearError("dailyReviewError");
    try {
      const response = await fetch(
        `backend/controller/DailyInspectionController.php?action=getReview&transaction_id=${encodeURIComponent(transactionId)}`,
      );
      const payload = await response.json();
      if (!response.ok || !payload.success || !payload.inspection)
        throw new Error(
          payload.message || "Unable to load Daily Inspection details.",
        );

      renderReview(
        { ...payload.inspection, transaction_id: Number(transactionId) },
        false,
        payload.can_evaluate,
        payload.correction,
      );
    } catch (error) {
      showError("dailyReviewError", error.message);
      showReviewModal();
    }
  };

  window.viewDailyInspectionGroup = async (
    category,
    branch,
    inspectionDate,
    status = "pending",
  ) => {
    clearError("dailyReviewError");
    try {
      const query = new URLSearchParams({
        action: "getGroupReview",
        category,
        branch,
        inspection_date: inspectionDate,
        status,
      });
      const response = await fetch(
        `backend/controller/DailyInspectionController.php?${query}`,
      );
      const payload = await response.json();
      if (!response.ok || !payload.success || !payload.inspection)
        throw new Error(
          payload.message || "Unable to load Daily Inspection submissions.",
        );
      renderReview(
        payload.inspection,
        true,
        payload.can_evaluate,
        payload.correction,
      );
    } catch (error) {
      showError("dailyReviewError", error.message);
      showReviewModal();
    }
  };

  document
    .getElementById("dailyReviewApprove")
    .addEventListener("click", () => openDecision("approved"));
  document
    .getElementById("dailyReviewReject")
    .addEventListener("click", () => openDecision("rejected"));
  document
    .getElementById("dailyDecisionConfirm")
    .addEventListener("click", submitDecision);
})();
