(() => {
  const endpoint = "backend/controller/ScanQRCodeController.php",
    submitEndpoint = "backend/controller/DailyInspectionController.php";
  const checklist = document.getElementById("dailyInspectionChecklist"),
    form = document.getElementById("dailyInspectionForm");
  if (!checklist || !form) return;
  let current = null,
    submitting = false,
    dailySuccessTimer = null,
    dailySuccessHideTimer = null,
    dailySuccessShowTimer = null;
  const draftVersion = 1;
  const esc = (v) =>
    String(v ?? "").replace(
      /[&<>"']/g,
      (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c],
    );
  const alertBox = (message) => {
    const el = document.getElementById("dailyInspectionError");
    el.textContent = message;
    el.classList.remove("d-none");
  };
  const duplicateSubmissionMessage =
    "This Daily Inspection has already been submitted today.";
  function scrollToDuplicateSubmissionMessage() {
    const error = document.getElementById("dailyInspectionError");
    const scrollContainer = error?.closest(".daily-inspection-body");
    if (!scrollContainer) return;

    requestAnimationFrame(() => {
      const messageTop =
        scrollContainer.scrollTop +
        error.getBoundingClientRect().top -
        scrollContainer.getBoundingClientRect().top;
      scrollContainer.scrollTo({
        top: Math.max(0, messageTop - 12),
        behavior: "smooth",
      });
    });
  }
  const request = async (params) => {
    const r = await fetch(`${endpoint}?${new URLSearchParams(params)}`);
    const p = await r.json();
    if (!r.ok || !p.success)
      throw Error(p.message || "Unable to resolve Daily Inspection QR.");
    return p;
  };
  function setDraftStatus(text, problem = false) {
    const status = document.getElementById("dailyInspectionDraftStatus");
    status.textContent = text;
    status.classList.remove("d-none");
    status.classList.toggle("text-danger", problem);
  }
  function draftCategories(data = current) {
    return [
      ...new Set(
        (data?.items || [])
          .map((item) => String(item.category || "").trim())
          .filter(Boolean),
      ),
    ].sort();
  }
  function draftKey(data = current) {
    const user = String(window.dailyInspectionUser || "").trim();
    const date = String(window.dailyInspectionDate || "").trim();
    if (!user || !data || !date) return null;
    return [
      "kp-safehub",
      "daily-inspection-draft",
      draftVersion,
      user,
      data.branch,
      data.location,
      data.code,
      draftCategories(data).join("|"),
      date,
    ]
      .map(encodeURIComponent)
      .join(":");
  }
  function checklistKeys() {
    return [...checklist.querySelectorAll('input[type="radio"]')]
      .filter((input) => input.value === "Good")
      .map((input) => `${input.dataset.parameter}:${input.dataset.checklist}`)
      .sort();
  }
  function currentAnswers() {
    const answers = {};
    checklist
      .querySelectorAll('input[type="radio"]:checked')
      .forEach(
        (input) =>
          (answers[`${input.dataset.parameter}:${input.dataset.checklist}`] =
            input.value),
      );
    return answers;
  }
  function saveDraft() {
    const key = draftKey();
    if (!key) return;
    setDraftStatus("Saving...");
    try {
      const payload = {
        version: draftVersion,
        user: String(window.dailyInspectionUser),
        branch: current.branch,
        location: current.location,
        code: current.code,
        date: String(window.dailyInspectionDate),
        categories: draftCategories(),
        checklistKeys: checklistKeys(),
        answers: currentAnswers(),
      };
      localStorage.setItem(key, JSON.stringify(payload));
      setDraftStatus("Saved");
    } catch (error) {
      setDraftStatus("Unable to save locally", true);
    }
  }
  function restoreDraft() {
    const key = draftKey();
    if (!key) return;
    try {
      const raw = localStorage.getItem(key);
      if (!raw) return;
      const draft = JSON.parse(raw);
      const keys = checklistKeys(),
        categories = draftCategories();
      if (
        !draft ||
        draft.version !== draftVersion ||
        draft.user !== String(window.dailyInspectionUser) ||
        draft.branch !== current.branch ||
        draft.location !== current.location ||
        draft.code !== current.code ||
        draft.date !== String(window.dailyInspectionDate) ||
        !Array.isArray(draft.categories) ||
        JSON.stringify(draft.categories) !== JSON.stringify(categories) ||
        !Array.isArray(draft.checklistKeys) ||
        draft.checklistKeys.join("|") !== keys.join("|") ||
        typeof draft.answers !== "object"
      )
        throw Error("Incompatible draft");
      Object.entries(draft.answers).forEach(([key, status]) => {
        if (!["Good", "No Good", "N/A"].includes(status)) return;
        const [parameter, checklistId] = key.split(":");
        const input = [
          ...checklist.querySelectorAll('input[type="radio"]'),
        ].find(
          (item) =>
            item.dataset.parameter === parameter &&
            item.dataset.checklist === checklistId &&
            item.value === status,
        );
        if (input) input.checked = true;
      });
      setDraftStatus("Saved");
    } catch (error) {
      try {
        localStorage.removeItem(key);
      } catch (ignore) {}
      setDraftStatus("Unable to save locally", true);
    }
  }
  function clearDraft() {
    const key = draftKey();
    if (!key) return;
    try {
      localStorage.removeItem(key);
    } catch (error) {
      setDraftStatus("Unable to save locally", true);
    }
  }
  function showDailyInspectionSuccess() {
    const successAlert = document.getElementById("dailyInspectionSuccess"),
      successProgress = document.getElementById(
        "dailyInspectionSuccessProgress",
      );
    if (!successAlert || !successProgress) return;
    if (dailySuccessTimer) clearInterval(dailySuccessTimer);
    if (dailySuccessHideTimer) clearTimeout(dailySuccessHideTimer);
    if (dailySuccessShowTimer) clearTimeout(dailySuccessShowTimer);
    successAlert.setAttribute("aria-hidden", "false");
    successAlert.style.opacity = "0";
    successAlert.style.transform = "translate(-50%, -80px)";
    successProgress.style.width = "100%";
    dailySuccessShowTimer = setTimeout(() => {
      dailySuccessShowTimer = null;
      successAlert.style.opacity = "1";
      successAlert.style.transform = "translate(-50%, 0)";
    }, 50);
    let width = 100;
    dailySuccessTimer = setInterval(() => {
      width -= 100 / 60;
      successProgress.style.width = `${width}%`;
      if (width <= 0) {
        clearInterval(dailySuccessTimer);
        dailySuccessTimer = null;
        successAlert.style.opacity = "0";
        successAlert.style.transform = "translate(-50%, -60px)";
        dailySuccessHideTimer = setTimeout(() => {
          successAlert.setAttribute("aria-hidden", "true");
          dailySuccessHideTimer = null;
        }, 450);
      }
    }, 50);
  }
  function clearRowError(row) {
    row.classList.remove("is-unanswered");
  }
  function validateChecklistRows() {
    const missing = [];
    checklist.querySelectorAll(".daily-checklist-row").forEach((row) => {
      if (row.querySelector("input:checked")) {
        clearRowError(row);
        return;
      }
      row.classList.add("is-unanswered");
      missing.push(row);
    });
    return missing;
  }
  function showSelection(kind, data, code) {
    const body = document.getElementById("dailyInspectionSelectionBody");
    const values = kind === "branch" ? data.branches : data.locations;
    body.innerHTML = `<p class="text-body-secondary">Select the ${kind} for <b>${esc(code)}</b>.</p><div class="vstack gap-2">${values.map((v) => `<button type="button" class="btn btn-outline-primary text-start" data-value="${esc(kind === "branch" ? v.branch : v.location)}">${esc(kind === "branch" ? v.branch : v.location)}</button>`).join("")}</div>`;
    body.querySelectorAll("button[data-value]").forEach(
      (b) =>
        (b.onclick = async () => {
          bootstrap.Modal.getOrCreateInstance(
            document.getElementById("dailyInspectionSelectionModal"),
          ).hide();
          try {
            const next =
              kind === "branch"
                ? await request({
                    action: "getDailyInspectionInfo",
                    code,
                    branch: b.dataset.value,
                  })
                : await request({
                    action: "getDailyInspectionInfo",
                    code,
                    branch: data.branch,
                    location: b.dataset.value,
                  });
            handle(next, code);
          } catch (e) {
            alert(e.message);
          }
        }),
    );
    bootstrap.Modal.getOrCreateInstance(
      document.getElementById("dailyInspectionSelectionModal"),
    ).show();
  }
  function render(data) {
    const blockedCategories = new Set(data.no_work_categories || []);
    current = {
      ...data,
      items: data.items.filter((item) => !blockedCategories.has(item.category)),
    };
    document.getElementById("dailyInspectionInspector").textContent =
      window.dailyInspectionInspector || "";
    document.getElementById("dailyInspectionBranch").textContent = data.branch;
    document.getElementById("dailyInspectionLocation").textContent =
      data.location;
    document.getElementById("dailyInspectionCode").textContent = data.code;
    document.getElementById("dailyInspectionDate").textContent =
      window.dailyInspectionDate || "";
    const error = document.getElementById("dailyInspectionError");
    const submitButton = document.getElementById("dailyInspectionSubmit");
    const blockedHere = [
      ...new Set(
        data.items
          .filter((item) => blockedCategories.has(item.category))
          .map((item) => item.category),
      ),
    ];
    error.classList.toggle("d-none", blockedHere.length === 0);
    if (blockedHere.length)
      error.textContent = `No inspection can be submitted today for: ${blockedHere.join(", ")}. This category is marked as No Work.`;
    submitButton.disabled = current.items.length === 0;
    const categories = {};
    current.items.forEach((item) => {
      if (!item.checklist_id) return;
      const category =
        categories[item.category] ?? (categories[item.category] = {});
      const parameterKey = String(item.parameter_id);
      const parameter =
        category[parameterKey] ??
        (category[parameterKey] = { name: item.parameter, items: [] });
      parameter.items.push(item);
    });
    checklist.innerHTML = Object.entries(categories)
      .map(
        ([categoryName, parameters]) =>
          `<section class="daily-category-section border rounded-4 p-3 p-md-4 bg-light"><h6 class="text-primary mb-3">${esc(categoryName)}</h6>${Object.values(
            parameters,
          )
            .map(
              (parameter, parameterIndex) =>
                `<article class="daily-parameter-card bg-white border rounded-4 overflow-hidden mb-3"><div class="daily-parameter-card-header px-3 py-2 bg-primary bg-opacity-10 text-primary"><span class="badge bg-primary rounded-pill me-2">${parameterIndex + 1}</span><strong>${esc(parameter.name)}</strong></div><div class="p-3">${parameter.items.map((item, itemIndex) => `<div class="daily-checklist-row border-bottom pb-3 mb-3"><div class="fw-semibold mb-1">${itemIndex + 1}. ${esc(item.what_to_check)}</div>${item.how_to_check ? `<div class="small text-body-secondary mb-2">How to Check: ${esc(item.how_to_check)}</div>` : ""}<div class="btn-group btn-group-sm flex-wrap" role="group">${["Good", "No Good", "N/A"].map((s) => `<input class="btn-check" type="radio" name="daily-${item.parameter_id}-${item.checklist_id}" id="daily-${item.parameter_id}-${item.checklist_id}-${s.replace(" ", "")}" value="${s}" data-parameter="${item.parameter_id}" data-checklist="${item.checklist_id}"><label class="btn btn-outline-primary" for="daily-${item.parameter_id}-${item.checklist_id}-${s.replace(" ", "")}">${s}</label>`).join("")}</div></div>`).join("")}</div></article>`,
            )
            .join("")}</section>`,
      )
      .join("");
    if (current.items.length) restoreDraft();
    else
      checklist.innerHTML =
        '<p class="text-body-secondary mb-0">This Daily Inspection is marked as No Work today.</p>';
    bootstrap.Modal.getOrCreateInstance(
      document.getElementById("dailyInspectionChecklistModal"),
    ).show();
  }
  function handle(result, code) {
    if (result.selection_required) {
      showSelection(result.selection_required, result, code);
      return;
    }
    render(result.data);
  }
  window.dailyInspectionScanner = {
    resolve: async (code, branch = "") => {
      try {
        const params = { action: "getDailyInspectionInfo", code };
        if (branch) params.branch = branch;
        handle(await request(params), code);
        return true;
      } catch (error) {
        return false;
      }
    },
  };
  checklist.addEventListener("change", (event) => {
    if (event.target.matches('input[type="radio"]') && event.target.checked) {
      clearRowError(event.target.closest(".daily-checklist-row"));
      document.getElementById("dailyInspectionError").classList.add("d-none");
      saveDraft();
    }
  });
  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (submitting || !current) return;
    const missing = validateChecklistRows();
    if (missing.length) {
      alertBox(
        "Complete all checklist items by selecting Good, No Good, or Not Applicable where available before submitting.",
      );
      missing[0].scrollIntoView({ behavior: "smooth", block: "center" });
      missing[0].querySelector('input[type="radio"]').focus();
      return;
    }
    const answers = [...checklist.querySelectorAll("input:checked")].map(
      (i) => ({
        parameter_id: i.dataset.parameter,
        checklist_id: i.dataset.checklist,
        status: i.value,
      }),
    );
    submitting = true;
    const button = document.getElementById("dailyInspectionSubmit");
    button.disabled = true;
    button.textContent = "Saving…";
    try {
      const body = new URLSearchParams({
        branch: current.branch,
        location: current.location,
        code: current.code,
        answers_json: JSON.stringify(answers),
      });
      const r = await fetch(submitEndpoint, { method: "POST", body });
      const p = await r.json();
      if (!r.ok || !p.success)
        throw Error(p.message || "Daily Inspection could not be saved.");
      clearDraft();
      bootstrap.Modal.getInstance(
        document.getElementById("dailyInspectionChecklistModal"),
      ).hide();
      showDailyInspectionSuccess();
    } catch (error) {
      alertBox(error.message);
      if (error.message === duplicateSubmissionMessage)
        scrollToDuplicateSubmissionMessage();
    } finally {
      submitting = false;
      button.disabled = false;
      button.textContent = "Submit Inspection";
    }
  });
})();
