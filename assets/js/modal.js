// ==========================================
// 1. OPEN ADD / EDIT STUDENT MODAL
// ==========================================

function openStudentFormModal(studentId = null) {
  const modalElement = document.getElementById("studentFormModal");
  const iframe = document.getElementById("studentFormFrame");
  const modalTitle = document.getElementById("studentFormModalTitle");

  if (!modalElement || !iframe || !modalTitle) {
    console.error("Student Form Modal not found!");
    return;
  }

  const baseUrl = modalElement.dataset.baseUrl;

  let url = baseUrl + "/admin/students/create.php?modal=1";

  // Edit Mode
  if (studentId !== null) {
    url += "&id=" + encodeURIComponent(studentId);

    modalTitle.textContent = "Edit Student";
  } else {
    // Add Mode
    modalTitle.textContent = "Add Student";
  }

  iframe.src = url;

  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

  modal.show();
}

// ==========================================
// 2. CLOSE STUDENT FORM MODAL
// ==========================================

function closeStudentFormModal() {
  const modalElement = document.getElementById("studentFormModal");

  if (!modalElement) {
    return;
  }

  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

  modal.hide();
}

// ==========================================
// 3. HANDLE STUDENT SAVE MESSAGE
// ==========================================

window.addEventListener("message", function (event) {
  // Verify Message Origin
  if (event.origin !== window.location.origin) {
    return;
  }

  if (!event.data || event.data.type !== "student-saved") {
    return;
  }

  const allowedMessages = ["created", "updated", "active", "inactive"];

  if (!allowedMessages.includes(event.data.messageType)) {
    return;
  }

  // Close Modal
  closeStudentFormModal();

  // Preserve Existing Search and Filters
  const url = new URL(window.location.href);

  // Remove Old Success Messages
  allowedMessages.forEach(function (key) {
    url.searchParams.delete(key);
  });

  // Add New Success Message
  url.searchParams.set(event.data.messageType, "1");

  // Reload Page
  window.location.href = url.toString();
});

// ==========================================
// 4. RESET IFRAME WHEN MODAL CLOSES
// ==========================================

document.addEventListener("DOMContentLoaded", function () {
  const modalElement = document.getElementById("studentFormModal");
  const iframe = document.getElementById("studentFormFrame");

  if (modalElement && iframe) {
    modalElement.addEventListener("hidden.bs.modal", function () {
      iframe.src = "about:blank";
    });
  }
});