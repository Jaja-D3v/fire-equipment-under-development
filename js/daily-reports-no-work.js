(() => {
  document.addEventListener("DOMContentLoaded", () => {
    const config = window.dailyReport;
    const template = document.getElementById("dailyReportsRemoveNwTemplate");
    if (!config || !config.canManage || !template) return;
    document.body.append(template.content.cloneNode(true));
    const modalElement = document.getElementById("dailyReportsRemoveNwModal");
    const removeButton = document.createElement("button");
    removeButton.type = "button";
    removeButton.id = "dailyReportsRemoveNw";
    removeButton.className = "btn btn-outline-danger mt-3 ms-1 d-none";
    removeButton.textContent = "Remove No Work";
    document
      .getElementById("setNoWork")
      ?.insertAdjacentElement("afterend", removeButton);
    let selectedDate = "",
      selectedNw = null,
      busy = false;
    const endpoint = (params) =>
      `backend/controller/DailyReportsController.php?${new URLSearchParams({ ...params, category_id: config.category, branch: config.branch })}`;
    const field = (id, value) => {
      document.getElementById(id).textContent = value || "—";
    };
    async function updateSelectedNw(date) {
      selectedDate = date;
      selectedNw = null;
      removeButton.classList.add("d-none");
      try {
        const response = await fetch(
          endpoint({ action: "month", month: config.month }),
        );
        const payload = await response.json();
        selectedNw = payload.statuses?.[date]?.no_work || null;
        if (selectedNw) removeButton.classList.remove("d-none");
      } catch (_) {}
    }
    document.addEventListener("click", (event) => {
      const dateButton = event.target.closest("[data-date]");
      if (dateButton)
        setTimeout(() => updateSelectedNw(dateButton.dataset.date), 0);
    });
    removeButton.addEventListener("click", () => {
      if (!selectedNw) return;
      const formLabel =
        document.querySelector('select[name="category_id"] option:checked')
          ?.textContent || "Daily Inspection";
      field("dailyReportsRemoveNwForm", formLabel);
      field(
        "dailyReportsRemoveNwScope",
        `${config.branch || "All branches"} / ${selectedNw.location || "Selected location"}`,
      );
      field("dailyReportsRemoveNwDate", selectedDate);
      field("dailyReportsRemoveNwReason", selectedNw.reason);
      document
        .getElementById("dailyReportsRemoveNwError")
        .classList.add("d-none");
      const modalManager = window.dailyReportsModalManager;
      if (modalManager) modalManager.show(modalElement);
      else bootstrap.Modal.getOrCreateInstance(modalElement).show();
    });
    document
      .getElementById("dailyReportsRemoveNwConfirm")
      .addEventListener("click", async () => {
        if (!selectedNw || busy) return;
        busy = true;
        const button = document.getElementById("dailyReportsRemoveNwConfirm");
        button.disabled = true;
        button.textContent = "Removing…";
        try {
          const body = new URLSearchParams({
            action: "remove_nw",
            category_id: config.category,
            branch: config.branch,
            date: selectedDate,
            id: selectedNw.id,
          });
          const response = await fetch(
            "backend/controller/DailyReportsController.php",
            { method: "POST", body },
          );
          const payload = await response.json();
          if (!response.ok || !payload.success)
            throw new Error(
              payload.message || "No Work schedule could not be removed.",
            );
          const message = document.getElementById("dailyReportsRemoveNwError");
          message.textContent = "No Work schedule removed successfully.";
          message.className = "alert alert-success";
          setTimeout(() => window.location.reload(), 800);
        } catch (error) {
          const message = document.getElementById("dailyReportsRemoveNwError");
          message.textContent = error.message;
          message.classList.remove("d-none");
        } finally {
          busy = false;
          button.disabled = false;
          button.textContent = "Confirm Removal";
        }
      });
  });
})();
