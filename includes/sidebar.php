<?php

require_once __DIR__ . "/../functions/permission_functions.php";
require_once __DIR__ . "/../core/CSRF.php";

// Project Base URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// Dashboard based on logged-in user's role
$dashboardLink = $baseUrl . "/auth/login.php";

if ($user["role_name"] === "Admin") {

    $dashboardLink = $baseUrl . "/admin/dashboard.php";

} elseif ($user["role_name"] === "Staff") {

    $dashboardLink = $baseUrl . "/staff/dashboard.php";

} elseif ($user["role_name"] === "Viewer") {

    $dashboardLink = $baseUrl . "/viewer/dashboard.php";

}

?>

<div class="sidebar">

    <h4>Student Management</h4>

    <hr>

    <ul class="nav flex-column">

        <!-- Dashboard -->
        <li class="nav-item">
            <a href="<?php echo $dashboardLink; ?>" class="nav-link">
                Dashboard
            </a>
        </li>


        <!-- Student Management -->

        <?php if (hasPermission($conn, $user, "student.view")): ?>

            <li class="nav-item">
                <a href="<?php echo $baseUrl; ?>/admin/students/index.php" class="nav-link">
                    View Students
                </a>
            </li>

        <?php endif; ?>


        <?php if (hasPermission($conn, $user, "student.create")): ?>

            <li class="nav-item">
                <a href="<?php echo $baseUrl; ?>/admin/students/create.php" class="nav-link">
                    Add Student
                </a>
            </li>

        <?php endif; ?>


        <!-- User Management -->

        <?php if (hasPermission($conn, $user, "user.view")): ?>

            <li class="nav-item">
                <a href="<?php echo $baseUrl; ?>/admin/users/index.php" class="nav-link">
                    Manage Users
                </a>
            </li>

        <?php endif; ?>

        <!-- Permission Management -->

        <?php if (hasPermission($conn, $user, "permission.manage")): ?>

            <li class="nav-item">
                <a href="<?php echo $baseUrl; ?>/admin/permissions/index.php" class="nav-link">
                    Manage Permissions
                </a>
            </li>

        <?php endif; ?>


        <!-- Logout -->

        <!-- Logout -->

        <li class="nav-item">

            <form action="<?php echo $baseUrl; ?>/auth/logout.php" method="POST" onsubmit="return confirmLogout();">

                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCSRFToken()); ?>">

                <button type="submit" class="nav-link border-0 bg-transparent">

                    Logout

                </button>

            </form>

        </li>

        <script>
            // Logout Confirmation
            function confirmLogout() {

                return confirm("Are you sure you want to logout?");

            }
        </script>

        <script src="/InternshipTask/StudentManagementSystem/assets/js/modal.js"></script>

        </li>

    </ul>

</div>