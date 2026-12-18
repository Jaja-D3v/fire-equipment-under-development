(() => {
  const c = window.dailyReport,
    cal = document.getElementById("dailyCalendar"),
    records = document.getElementById("dailyDateRecords");
  cal.className = "daily-reports-calendar";
  let selected = "",
    nw = null,
    detailRequest = 0;
  const modalManager = {
    show(target) {
      const modalElement =
        typeof target === "string" ? document.getElementById(target) : target;
      if (!modalElement || modalElement.classList.contains("show")) return;
      const activeModals = [...document.querySelectorAll(".modal.show")].filter(
        (element) => element !== modalElement,
      );
      if (!activeModals.length) {
        bootstrap.Modal.getOrCreateInstance(modalElement).show();
        return;
      }
      let remaining = activeModals.length;
      const showWhenHidden = () => {
        remaining -= 1;
        if (remaining === 0) bootstrap.Modal.getOrCreateInstance(modalElement).show();
      };
      activeModals.forEach((element) => {
        element.addEventListener("hidden.bs.modal", showWhenHidden, { once: true });
        bootstrap.Modal.getOrCreateInstance(element).hide();
      });
    },
  };
  window.dailyReportsModalManager = modalManager;
  const esc = (v) =>
    String(v ?? "").replace(
      /[&<>"']/g,
      (x) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[x],
    );
  const url = (p) =>
    "backend/controller/DailyReportsController.php?" +
    new URLSearchParams({ ...p, category_id: c.category, branch: c.branch });
  const recordStatusClass = (status) => {
    const value = String(status ?? "").toLowerCase();
    if (value === "approved") return "is-approved";
    if (value === "rejected") return "is-rejected";
    return "is-pending";
  };
  async function load() {
    let p = await (
        await fetch(url({ action: "month", month: c.month }))
      ).json(),
      days = new Date(c.month + "-01").getDay(),
      n = new Date(c.month + "-01").getDate();
    n = new Date(
      new Date(c.month + "-01").getFullYear(),
      new Date(c.month + "-01").getMonth() + 1,
      0,
    ).getDate();
    cal.innerHTML =
      ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"]
        .map((x) => `<div class="daily-calendar-weekday">${x}</div>`)
        .join("") +
      Array(days)
        .fill('<div class="daily-calendar-blank" aria-hidden="true"></div>')
        .join("") +
      Array.from({ length: n }, (_, i) => {
        let d = `${c.month}-${String(i + 1).padStart(2, "0")}`,
          s = p.statuses[d] || {},
          inspections = s.inspection || [],
          x = s.no_work
            ? "NW"
            : inspections.some((r) => r.status === "pending")
              ? "Pending"
              : inspections.some((r) => r.status === "rejected")
                ? "Rejected"
                : inspections.some((r) => r.status === "approved")
                  ? "Approved"
                  : !inspections.length && d < c.today
                    ? "No Inspection Recorded"
                    : "";
        const statusClass = x === "NW"
          ? "bg-secondary"
          : x === "Pending"
            ? "bg-warning text-dark"
            : x === "Approved"
              ? "bg-success"
              : x === "Rejected"
                ? "bg-danger"
                : "daily-calendar-status-missing";
        const isToday = d === c.today;
        return `<button class="daily-calendar-day${isToday ? " is-today" : ""}" data-date="${d}"${isToday ? ' aria-current="date"' : ""}><b class="daily-calendar-day-number">${i + 1}</b>${x ? `<span class="badge daily-calendar-status ${statusClass}">${x}</span>` : ""}</button>`;
      }).join("") +
      Array((7 - ((days + n) % 7)) % 7)
        .fill('<div class="daily-calendar-blank" aria-hidden="true"></div>')
        .join("");
    cal.querySelectorAll("[data-date]").forEach(
      (b) =>
        (b.onclick = () => {
          cal
            .querySelectorAll(".is-selected")
            .forEach((x) => x.classList.remove("is-selected"));
          b.classList.add("is-selected");
          date(b.dataset.date, p.statuses[b.dataset.date]?.no_work);
        }),
    );
  }
  async function date(d, n) {
    const requestId = ++detailRequest;
    selected = d;
    nw = n || null;
    document.getElementById("selectedDateTitle").textContent = d;
    let p = await (await fetch(url({ action: "date", date: d }))).json();
    if (requestId !== detailRequest) return;
    records.innerHTML =
      (p.records || [])
        .map(
          (r) =>
            `<div class="border rounded p-2">${esc(r.category)} · ${esc(r.location)} · ${esc(r.inspector)} <span class="badge bg-warning text-dark">${esc(r.status)}</span> <button class="btn btn-sm btn-link" onclick="viewDailyInspectionReview(${r.transaction_id})">View Details</button></div>`,
        )
        .join("") ||
      '<span class="text-body-secondary">No inspection record.</span>';
    const dateRecords = p.records || [];
    const recordCount = document.getElementById("dailyDateRecordCount");
    recordCount.textContent = `${dateRecords.length} ${dateRecords.length === 1 ? "record" : "records"}`;
    recordCount.classList.toggle("d-none", !dateRecords.length);
    records.innerHTML =
      dateRecords
        .map(
          (r) =>
            `<article class="daily-record-card"><div class="daily-record-card-main"><h6 class="daily-record-category">${esc(r.category)}</h6><dl class="daily-record-meta"><div><dt>Location</dt><dd><i class="bi bi-geo-alt" aria-hidden="true"></i>${esc(r.location)}</dd></div><div><dt>Inspector</dt><dd><i class="bi bi-person" aria-hidden="true"></i>${esc(r.inspector)}</dd></div></dl></div><div class="daily-record-actions"><span class="daily-record-status ${recordStatusClass(r.status)}">${esc(r.status)}</span><button class="btn daily-record-view" onclick="viewDailyInspectionReview(${r.transaction_id})"><i class="bi bi-eye" aria-hidden="true"></i>View Details</button></div></article>`,
        )
        .join("") ||
      '<section class="daily-record-empty"><i class="bi bi-calendar-x" aria-hidden="true"></i><h6>No Inspection Records</h6><p>There are no inspection records for this date.</p></section>';
    let b = document.getElementById("setNoWork");
    b.classList.toggle("d-none", !c.canManage);
    b.textContent = nw ? "Edit No Work" : "Set No Work";
    modalManager.show("dailyDateDetailsModal");
  }
  document.getElementById("setNoWork").onclick = () => {
    document.getElementById("nwTitle").textContent = nw
      ? "Edit No Work"
      : "Set No Work";
    document.getElementById("nwContext").textContent = `Apply this schedule to ${selected}.`;
    document.getElementById("nwReason").value = nw?.reason || "";
    modalManager.show("nwModal");
  };
  document.getElementById("nwSave").onclick = async () => {
    let reason = document.getElementById("nwReason").value.trim();
    if (!reason) return;
    let body = new URLSearchParams({
      action: "save_nw",
      category_id: c.category,
      branch: c.branch,
      date: selected,
      reason,
      id: nw?.id || 0,
    });
    let r = await fetch("backend/controller/DailyReportsController.php", {
        method: "POST",
        body,
      }),
      p = await r.json();
    if (!p.success) {
      document.getElementById("nwError").textContent = p.message;
      document.getElementById("nwError").classList.remove("d-none");
      return;
    }
    location.reload();
  };
  load();
})();
