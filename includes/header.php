
<?php

// User Details
$userName = $user["name"] ?? "User";
$userRole = $user["role_name"] ?? "User";
$userEmail = $user["email"] ?? "";

$baseUrl = "/InternshipTask/StudentManagementSystem";

$profileUrl = $baseUrl . "/auth/profile.php";

// User Initial
$initial = strtoupper(substr(trim($userName), 0, 1));

?>

<style>
    /* ==============================
   TOP NAVBAR ALIGNMENT
============================== */

    .top-navbar {
        width: calc(100% + 75px);
        height: 72px;
        margin: -40px -40px 20px;

        padding: 0 32px;

        background: #ffffff;

        display: flex;
        align-items: center;
        justify-content: space-between;

        border: 1px solid #edf0f4;
        border-radius: 0;

        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);

        position: sticky;
        top: 0;
        z-index: 1050;

        box-sizing: border-box;
    }

    /* Left Section */

    .navbar-left {
        display: flex;
        align-items: center;
        gap: 18px;
        min-width: 0;
    }

    .sidebar-toggle {
        width: 42px;
        height: 42px;

        display: flex;
        align-items: center;
        justify-content: center;

        border: none;
        border-radius: 10px;

        background: #f4f6f9;
        color: #343a40;

        font-size: 20px;
        cursor: pointer;

        transition: all 0.25s ease;
        flex-shrink: 0;
    }

    .sidebar-toggle:hover {
        background: #e8efff;
        color: #0d6efd;
    }

    .navbar-brand-text {
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .navbar-brand-text h6 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #212529;
    }

    .navbar-brand-text small {
        margin-top: 3px;
        font-size: 12px;
        color: #89919a;
    }

    /* Right Section */

    .navbar-right {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        margin-left: auto;
    }

    /* Profile Button */

    .user-profile-btn {
        display: flex;
        align-items: center;
        gap: 12px;

        padding: 7px 12px;

        background: transparent;
        border: 1px solid transparent;
        border-radius: 10px;

        cursor: pointer;
        transition: 0.25s ease;
    }

    .user-profile-btn:hover,
    .user-profile-btn.show {
        background: #f7f9fc;
        border-color: #e9ecef;
    }

    .user-profile-btn::after {
        display: none;
    }

    .navbar-user-avatar {
        width: 42px;
        height: 42px;

        display: flex;
        align-items: center;
        justify-content: center;

        flex-shrink: 0;

        border-radius: 50%;
        background: linear-gradient(135deg, #0d6efd, #6610f2);

        color: #ffffff;
        font-size: 17px;
        font-weight: 700;
    }

    .navbar-user-details {
        display: flex;
        flex-direction: column;
        text-align: left;
    }

    .navbar-user-details strong {
        font-size: 14px;
        font-weight: 600;
        color: #212529;
    }

    .navbar-user-details small {
        font-size: 12px;
        color: #89919a;
        margin-top: 2px;
    }

    .dropdown-arrow {
        font-size: 12px;
        color: #777;
        transition: transform 0.3s ease;
    }

    .user-profile-btn.show .dropdown-arrow {
        transform: rotate(180deg);
    }

    /* Dropdown */

    .user-dropdown {
        width: 270px;
        padding: 0;
        margin-top: 10px !important;

        border: 1px solid #e9ecef;
        border-radius: 12px;

        box-shadow: 0 8px 28px rgba(0, 0, 0, 0.12);
        overflow: hidden;
    }

    .dropdown-profile-header {
        padding: 16px;

        display: flex;
        align-items: center;
        gap: 12px;

        background: #f8faff;
    }

    .dropdown-profile-avatar {
        width: 44px;
        height: 44px;

        display: flex;
        align-items: center;
        justify-content: center;

        flex-shrink: 0;

        border-radius: 50%;
        background: linear-gradient(135deg, #0d6efd, #6610f2);

        color: #ffffff;
        font-size: 18px;
        font-weight: 700;
    }

    .dropdown-profile-details {
        min-width: 0;
    }

    .dropdown-profile-details strong {
        display: block;
        font-size: 13px;
        color: #212529;
        overflow-wrap: anywhere;
    }

    .dropdown-profile-details small {
        display: block;
        font-size: 11px;
        color: #89919a;
        overflow-wrap: anywhere;
    }

    .dropdown-role {
        display: inline-block;
        margin-top: 5px;
        padding: 3px 9px;

        border-radius: 20px;
        background: #e7f1ff;
        color: #0d6efd;

        font-size: 10px;
        font-weight: 600;
    }

    .dropdown-body {
        padding: 8px;
    }

    .user-dropdown .dropdown-item {
        display: flex;
        align-items: center;
        gap: 10px;

        padding: 10px 12px;

        border-radius: 7px;

        color: #343a40;
        font-size: 13px;

        transition: 0.2s;
    }

    .user-dropdown .dropdown-item i {
        font-size: 16px;
    }

    .user-dropdown .dropdown-item:hover {
        background: #f1f5ff;
        color: #0d6efd;
    }

    .logout-dropdown-item {
        width: 100%;
        border: none;
        background: transparent;

        color: #dc3545 !important;
        text-align: left;
    }

    .logout-dropdown-item:hover {
        background: #fff1f2 !important;
    }

    /* ==============================
   RESPONSIVE
============================== */

    @media (max-width: 768px) {
        .top-navbar {
            padding: 0 16px;
        }

        .navbar-left {
            gap: 10px;
        }
    }

    @media (max-width: 576px) {
        .top-navbar {
            height: 60px;
            padding: 0 12px;
        }

        .navbar-brand-text h6 {
            font-size: 13px;
        }

        .navbar-brand-text small {
            display: none;
        }

        .navbar-user-details {
            display: none;
        }

        .navbar-user-avatar {
            width: 35px;
            height: 35px;
            font-size: 14px;
        }

        .user-profile-btn {
            gap: 5px;
            padding: 4px;
        }

        .user-dropdown {
            width: 250px;
        }
    }

    /* ==============================
   PROFILE BUTTON
============================== */

    .navbar-right {
        display: flex;
        align-items: center;
    }

    .user-profile-btn {
        display: flex;
        align-items: center;
        gap: 10px;
        background: transparent;
        border: 1px solid transparent;
        padding: 6px 10px;
        border-radius: 10px;
        cursor: pointer;
        transition: 0.3s;
    }

    .user-profile-btn:hover,
    .user-profile-btn.show {
        background: #f7f9fc;
        border-color: #e9ecef;
    }

    .user-profile-btn::after {
        display: none;
    }

    .navbar-user-avatar {
        width: 39px;
        height: 39px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0d6efd, #6610f2);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        font-weight: 700;
        flex-shrink: 0;
    }

    .navbar-user-details {
        display: flex;
        flex-direction: column;
        text-align: left;
    }

    .navbar-user-details strong {
        font-size: 13px;
        color: #212529;
        font-weight: 600;
    }

    .navbar-user-details small {
        font-size: 11px;
        color: #89919a;
    }

    .dropdown-arrow {
        font-size: 12px;
        color: #777;
        transition: transform 0.3s ease;
    }

    .user-profile-btn.show .dropdown-arrow {
        transform: rotate(180deg);
    }

    /* ==============================
   PROFILE DROPDOWN
============================== */

    .user-dropdown {
        width: 270px;
        padding: 0;
        margin-top: 12px !important;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        box-shadow: 0 8px 28px rgba(0, 0, 0, 0.12);
        overflow: hidden;
    }

    /* Dropdown Header */

    .dropdown-profile-header {
        padding: 18px;
        display: flex;
        align-items: center;
        gap: 12px;
        background: #f8faff;
    }

    .dropdown-profile-avatar {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0d6efd, #6610f2);
        color: white;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 18px;
        font-weight: 700;
        flex-shrink: 0;
    }

    .dropdown-profile-details {
        min-width: 0;
    }

    .dropdown-profile-details strong {
        display: block;
        font-size: 13px;
        color: #212529;
        overflow-wrap: anywhere;
    }

    .dropdown-profile-details small {
        display: block;
        font-size: 11px;
        color: #89919a;
        overflow-wrap: anywhere;
    }

    .dropdown-role {
        display: inline-block;
        background: #e7f1ff;
        color: #0d6efd;
        padding: 3px 9px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 600;
        margin-top: 5px;
    }

    /* Dropdown Body */

    .dropdown-body {
        padding: 8px;
    }

    .user-dropdown .dropdown-item {
        padding: 10px 12px;
        border-radius: 7px;
        font-size: 13px;
        color: #343a40;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: 0.2s;
    }

    .user-dropdown .dropdown-item i {
        font-size: 16px;
    }

    .user-dropdown .dropdown-item:hover {
        background: #f1f5ff;
        color: #0d6efd;
    }

    .logout-dropdown-item {
        color: #dc3545 !important;
        width: 100%;
        border: none;
        background: transparent;
        text-align: left;
    }

    .logout-dropdown-item:hover {
        background: #fff1f2 !important;
        color: #dc3545 !important;
    }

    /* ==============================
   RESPONSIVE
============================== */

    @media (max-width: 576px) {
        .top-navbar {
            height: 60px;
            padding: 0 12px;
        }

        .navbar-brand-text h6 {
            font-size: 13px;
        }

        .navbar-brand-text small {
            display: none;
        }

        .navbar-user-details {
            display: none;
        }

        .user-profile-btn {
            gap: 5px;
            padding: 4px;
        }

        .navbar-user-avatar {
            width: 35px;
            height: 35px;
        }

        .user-dropdown {
            width: 250px;
        }
    }
</style>


<!-- ==============================
     HEADER NAVBAR
============================== -->

<nav class="top-navbar">

    <!-- LEFT SECTION -->

    <div class="navbar-left">

        <button type="button" class="sidebar-toggle" id="sidebarToggle" title="Toggle Sidebar">

            <i class="bi bi-list"></i>

        </button>

        <div class="navbar-brand-text">

            <h6>Student Management</h6>

            <small>Management Dashboard</small>

        </div>

    </div>


    <!-- RIGHT SECTION -->

    <div class="navbar-right">

        <div class="dropdown">

            <!-- PROFILE BUTTON -->

            <button type="button" class="user-profile-btn dropdown-toggle" id="userDropdown" data-bs-toggle="dropdown"
                data-bs-auto-close="true" aria-expanded="false">

                <div class="navbar-user-avatar">
                    <?php echo htmlspecialchars($initial); ?>
                </div>

                <div class="navbar-user-details">

                    <strong>
                        <?php echo htmlspecialchars($userName); ?>
                    </strong>

                    <small>
                        <?php echo htmlspecialchars($userRole); ?>
                    </small>

                </div>

                <i class="bi bi-chevron-down dropdown-arrow"></i>

            </button>


            <!-- PROFILE DROPDOWN -->

            <ul class="dropdown-menu dropdown-menu-end user-dropdown" aria-labelledby="userDropdown">

                <!-- USER INFORMATION -->

                <li class="dropdown-profile-header">

                    <div class="dropdown-profile-avatar">
                        <?php echo htmlspecialchars($initial); ?>
                    </div>

                    <div class="dropdown-profile-details">

                        <strong>
                            <?php echo htmlspecialchars($userName); ?>
                        </strong>

                        <small>
                            <?php echo htmlspecialchars($userEmail); ?>
                        </small>

                        <span class="dropdown-role">
                            <?php echo htmlspecialchars($userRole); ?>
                        </span>

                    </div>

                </li>


                <li>
                    <hr class="dropdown-divider my-0">
                </li>


                <!-- DROPDOWN MENU -->

                <li class="dropdown-body">

                    <!-- PROFILE -->

                    <a href="<?php echo htmlspecialchars($profileUrl); ?>" class="dropdown-item">

                        <i class="bi bi-person-circle"></i>

                        My Profile

                    </a>


                    <hr class="dropdown-divider">


                    <!-- LOGOUT -->

                    <form action="<?php echo $baseUrl; ?>/auth/logout.php" method="POST"
                        onsubmit="return confirmLogout();">

                        <input type="hidden" name="csrf_token"
                            value="<?php echo htmlspecialchars(generateCSRFToken()); ?>">

                        <button type="submit" class="dropdown-item logout-dropdown-item">

                            <i class="bi bi-box-arrow-right"></i>

                            Logout

                        </button>

                    </form>

                </li>

            </ul>

        </div>

    </div>

</nav>


<!-- ==============================
     HEADER JAVASCRIPT
============================== -->

<script>
    // Logout Confirmation
    function confirmLogout() {

        return confirm("Are you sure you want to logout?");

    }


    // Sidebar Toggle
    document.addEventListener("DOMContentLoaded", function () {

        const sidebarToggle = document.getElementById("sidebarToggle");

        if (sidebarToggle) {

            sidebarToggle.addEventListener("click", function () {

                document.querySelector(".sidebar")
                    ?.classList.toggle("sidebar-collapsed");

                document.querySelector(".main-content")
                    ?.classList.toggle("sidebar-expanded");

            });

        }

    });
</script>


