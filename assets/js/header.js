// Logout Confirmation
function confirmLogout() {
  return confirm("Are you sure you want to logout?");
}

// Sidebar Toggle
document.addEventListener("DOMContentLoaded", function () {
  const sidebarToggle = document.getElementById("sidebarToggle");

  if (sidebarToggle) {
    sidebarToggle.addEventListener("click", function () {
      document.querySelector(".sidebar")?.classList.toggle("sidebar-collapsed");

      document
        .querySelector(".main-content")
        ?.classList.toggle("sidebar-expanded");
    });
  }
});
