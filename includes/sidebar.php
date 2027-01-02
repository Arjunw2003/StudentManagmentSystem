
<?php

require_once __DIR__ . "/../functions/permission_functions.php";
require_once __DIR__ . "/../core/CSRF.php";

// Project Base URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// Current Page
$currentPage = basename($_SERVER["PHP_SELF"]);

// Dashboard Link
$dashboardLink = $baseUrl . "/auth/login.php";

if ($user["role_name"] === "Admin") {

    $dashboardLink = $baseUrl . "/admin/dashboard.php";

} elseif ($user["role_name"] === "Staff") {

    $dashboardLink = $baseUrl . "/staff/dashboard.php";

} elseif ($user["role_name"] === "Viewer") {

    $dashboardLink = $baseUrl . "/viewer/dashboard.php";

}

$dashboardPage = basename($dashboardLink);

?>

<style>
    /* =================================
   SIDEBAR MAIN
================================= */

    .sidebar {
        background: linear-gradient(180deg, #151e30 0%, #111827 100%);
        width: 265px;
        height: 100vh;
        padding: 25px 18px;
        color: #ffffff;
        position: fixed;
        top: 0;
        left: 0;
        z-index: 1055;
        overflow-y: auto;
        overflow-x: hidden;
        transition: all 0.3s ease;
        box-shadow: 5px 0 20px rgba(0, 0, 0, 0.12);
    }

    /* Scrollbar */

    .sidebar::-webkit-scrollbar {
        width: 5px;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: #344158;
        border-radius: 10px;
    }

    /* =================================
   SIDEBAR BRAND
================================= */

    .sidebar-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 5px 8px 22px;
    }

    .sidebar-brand-icon {
        width: 43px;
        height: 43px;
        background: linear-gradient(135deg, #0d6efd, #6610f2);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        color: #ffffff;
        flex-shrink: 0;
        box-shadow: 0 5px 15px rgba(13, 110, 253, 0.25);
    }

    .sidebar-brand h4 {
        font-size: 19px;
        font-weight: 700;
        line-height: 1.35;
        margin: 0;
        color: #ffffff;
    }

    .sidebar-divider {
        border-color: rgba(255, 255, 255, 0.10);
        margin: 0 0 22px;
    }

    /* =================================
   MENU LABEL
================================= */

    .sidebar-menu-label {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1.3px;
        color: #8490a5;
        padding: 0 12px;
        margin-bottom: 12px;
    }

    /* =================================
   NAVIGATION
================================= */

    .sidebar .nav {
        gap: 7px;
    }

    .sidebar .nav-item {
        width: 100%;
    }

    .sidebar .nav-link {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 12px 14px;
        border-radius: 9px;
        color: #b9c3d3;
        font-size: 14px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.25s ease;
        border: 1px solid transparent;
    }

    .sidebar .nav-link i {
        width: 21px;
        font-size: 17px;
        text-align: center;
        color: #91a0b7;
        transition: all 0.25s ease;
    }

    .sidebar .nav-link:hover {
        color: #ffffff;
        background: rgba(255, 255, 255, 0.07);
        transform: translateX(3px);
    }

    .sidebar .nav-link:hover i {
        color: #60a5fa;
    }

    /* =================================
   ACTIVE MENU
================================= */

    .sidebar .nav-link.active {
        background: linear-gradient(
            90deg,
            rgba(13, 110, 253, 0.25),
            rgba(102, 16, 242, 0.13)
            );
        color: #ffffff;
        border-color: rgba(96, 165, 250, 0.20);
        box-shadow: inset 3px 0 0 #3b82f6;
    }

    .sidebar .nav-link.active i {
        color: #60a5fa;
    }

    /* =================================
   LOGOUT BUTTON
================================= */

    .sidebar-logout {
        margin-top: 25px;
        padding-top: 18px;
        border-top: 1px solid rgba(255, 255, 255, 0.10);
    }

    .sidebar .logout-link {
        width: 100%;
        background: rgba(220, 38, 38, 0.10);
        color: #fca5a5;
        border: 1px solid rgba(248, 113, 113, 0.12);
        cursor: pointer;
        text-align: left;
        font-family: inherit;
    }

    .sidebar .logout-link i {
        color: #f87171;
    }

    .sidebar .logout-link:hover {
        background: #dc2626;
        color: #ffffff;
        transform: translateX(3px);
    }

    .sidebar .logout-link:hover i {
        color: #ffffff;
    }

    /* =================================
   RESPONSIVE
================================= */

    @media (max-width: 768px) {
        .sidebar {
            width: 260px;
        }
    }
</style>


<!-- =================================
     SIDEBAR
================================= -->

<div class="sidebar">

    <!-- BRAND -->

    <div class="sidebar-brand">

        <div class="sidebar-brand-icon">
            <i class="bi bi-mortarboard-fill"></i>
        </div>

        <h4>
            Student<br>
            Management
        </h4>

    </div>

    <hr class="sidebar-divider">


    <!-- MENU LABEL -->

    <div class="sidebar-menu-label">
        MAIN MENU
    </div>


    <!-- NAVIGATION -->

    <ul class="nav flex-column">

        <!-- DASHBOARD -->

        <li class="nav-item">

            <a href="<?php echo htmlspecialchars($dashboardLink); ?>"
                class="nav-link <?php echo ($currentPage === $dashboardPage) ? 'active' : ''; ?>">

                <i class="bi bi-grid-1x2-fill"></i>

                <span>Dashboard</span>

            </a>

        </li>


        <!-- VIEW STUDENTS -->

        <?php if (hasPermission($conn, $user, "student.view")): ?>

            <li class="nav-item">

                <a href="<?php echo $baseUrl; ?>/admin/students/index.php"
                    class="nav-link <?php echo ($currentPage === 'index.php' && strpos($_SERVER['PHP_SELF'], '/students/') !== false) ? 'active' : ''; ?>">

                    <i class="bi bi-mortarboard-fill"></i>

                    <span>View Students</span>

                </a>

            </li>

        <?php endif; ?>


        <!-- ADD STUDENT -->

        <?php if (hasPermission($conn, $user, "student.create")): ?>

            <li class="nav-item">

                <a href="<?php echo $baseUrl; ?>/admin/students/create.php"
                    class="nav-link <?php echo ($currentPage === 'create.php' && strpos($_SERVER['PHP_SELF'], '/students/') !== false) ? 'active' : ''; ?>">

                    <i class="bi bi-person-plus-fill"></i>

                    <span>Add Student</span>

                </a>

            </li>

        <?php endif; ?>


        <!-- MANAGE USERS -->

        <?php if (hasPermission($conn, $user, "user.view")): ?>

            <li class="nav-item">

                <a href="<?php echo $baseUrl; ?>/admin/users/index.php"
                    class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], '/users/') !== false) ? 'active' : ''; ?>">

                    <i class="bi bi-people-fill"></i>

                    <span>Manage Users</span>

                </a>

            </li>

        <?php endif; ?>


        <!-- MANAGE PERMISSIONS -->

        <?php if (hasPermission($conn, $user, "permission.manage")): ?>

            <li class="nav-item">

                <a href="<?php echo $baseUrl; ?>/admin/permissions/index.php"
                    class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], '/permissions/') !== false) ? 'active' : ''; ?>">

                    <i class="bi bi-shield-lock-fill"></i>

                    <span>Manage Permissions</span>

                </a>

            </li>

        <?php endif; ?>

    </ul>

</div>


<!-- LOGOUT CONFIRMATION -->

<script>
    function confirmLogout() {

        return confirm("Are you sure you want to logout?");

    }
</script>
