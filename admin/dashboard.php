```php
<?php

require_once "../config/database.php";
require_once "../functions/auth_functions.php";
require_once "../functions/permission_functions.php";

// ========================================
// 1. Admin Authentication
// ========================================

$user = requireRole($conn, ["Admin"]);

// Project Base URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// ========================================
// 2. Initialize Statistics
// ========================================

$totalStudents = 0;
$totalUsers = 0;
$activeStudents = 0;
$inactiveStudents = 0;

// ========================================
// 3. Fetch Dashboard Statistics
// ========================================

$statsQuery = "
    SELECT
        (SELECT COUNT(*) FROM students) AS total_students,

        (SELECT COUNT(*)
         FROM users u
         INNER JOIN roles r ON u.role_id = r.id
         WHERE r.role_name != 'Admin') AS total_users,

        (SELECT COUNT(*)
         FROM students
         WHERE status = 'Active') AS active_students,

        (SELECT COUNT(*)
         FROM students
         WHERE status = 'Inactive') AS inactive_students
";

$statsResult = mysqli_query($conn, $statsQuery);

if (!$statsResult) {
    http_response_code(500);
    exit("Unable to load dashboard statistics.");
}

$stats = mysqli_fetch_assoc($statsResult);

$totalStudents = (int) $stats["total_students"];
$totalUsers = (int) $stats["total_users"];
$activeStudents = (int) $stats["active_students"];
$inactiveStudents = (int) $stats["inactive_students"];

mysqli_free_result($statsResult);

// ========================================
// 4. Permission Checks
// ========================================

$canViewStudents = hasPermission(
    $conn,
    $user,
    "student.view"
);

$canViewUsers = hasPermission(
    $conn,
    $user,
    "user.view"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Student Management System</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Main CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">

    <!-- Role Dashboard CSS -->
    <link rel="stylesheet" href="../assets/css/role-dashboard.css">

</head>

<body>

    <!-- Sidebar -->
    <?php include "../includes/sidebar.php"; ?>

    <div class="main-content">

        <div class="role-dashboard">

            <!-- ========================================
                 5. Welcome Section
            ======================================== -->

            <div class="role-welcome">

                <h2>
                    <i class="bi bi-speedometer2 me-2"></i>

                    Welcome,
                    <?php echo htmlspecialchars($user["name"]); ?>!
                </h2>

                <p>
                    Admin Dashboard - Manage students, users and monitor system activities.
                </p>

            </div>

            <!-- ========================================
                 6. Dashboard Heading
            ======================================== -->

            <h3 class="role-section-title">
                Dashboard Overview
            </h3>

            <p class="role-section-subtitle">
                Monitor your student and user records from one place.
            </p>

            <!-- ========================================
                 7. Statistics Cards
            ======================================== -->

            <div class="row g-4">

                <!-- Total Students -->

                <div class="col-xl-3 col-md-6">

                    <?php if ($canViewStudents): ?>

                        <a href="<?php echo $baseUrl; ?>/admin/students/index.php" class="role-stat-link">

                        <?php else: ?>

                            <div class="role-stat-link">

                            <?php endif; ?>

                            <div class="role-stat-card">

                                <div class="role-stat-icon role-icon-blue">
                                    <i class="bi bi-mortarboard-fill"></i>
                                </div>

                                <h6>Total Students</h6>

                                <h3>
                                    <?php echo number_format($totalStudents); ?>
                                </h3>

                                <small>
                                    View all students
                                    <i class="bi bi-arrow-up-right"></i>
                                </small>

                            </div>

                            <?php if ($canViewStudents): ?>

                        </a>

                    <?php else: ?>

                    </div>

                <?php endif; ?>

            </div>

            <!-- Total Users -->

            <div class="col-xl-3 col-md-6">

                <?php if ($canViewUsers): ?>

                    <a href="<?php echo $baseUrl; ?>/admin/users/index.php" class="role-stat-link">

                    <?php else: ?>

                        <div class="role-stat-link">

                        <?php endif; ?>

                        <div class="role-stat-card">

                            <div class="role-stat-icon role-icon-purple">
                                <i class="bi bi-people-fill"></i>
                            </div>

                            <h6>Total Users</h6>

                            <h3>
                                <?php echo number_format($totalUsers); ?>
                            </h3>

                            <small>
                                View all users
                                <i class="bi bi-arrow-up-right"></i>
                            </small>

                        </div>

                        <?php if ($canViewUsers): ?>

                    </a>

                <?php else: ?>

                </div>

            <?php endif; ?>

        </div>

        <!-- Active Students -->

        <div class="col-xl-3 col-md-6">

            <?php if ($canViewStudents): ?>

                <a href="<?php echo $baseUrl; ?>/admin/students/index.php?status=Active" class="role-stat-link">

                <?php else: ?>

                    <div class="role-stat-link">

                    <?php endif; ?>

                    <div class="role-stat-card">

                        <div class="role-stat-icon role-icon-green">
                            <i class="bi bi-person-check-fill"></i>
                        </div>

                        <h6>Active Students</h6>

                        <h3>
                            <?php echo number_format($activeStudents); ?>
                        </h3>

                        <small>
                            View active students
                            <i class="bi bi-arrow-up-right"></i>
                        </small>

                    </div>

                    <?php if ($canViewStudents): ?>

                </a>

            <?php else: ?>

            </div>

        <?php endif; ?>

    </div>

    <!-- Inactive Students -->

    <div class="col-xl-3 col-md-6">

        <?php if ($canViewStudents): ?>

            <a href="<?php echo $baseUrl; ?>/admin/students/index.php?status=Inactive" class="role-stat-link">

            <?php else: ?>

                <div class="role-stat-link">

                <?php endif; ?>

                <div class="role-stat-card">

                    <div class="role-stat-icon role-icon-red">
                        <i class="bi bi-person-x-fill"></i>
                    </div>

                    <h6>Inactive Students</h6>

                    <h3>
                        <?php echo number_format($inactiveStudents); ?>
                    </h3>

                    <small>
                        View inactive students
                        <i class="bi bi-arrow-up-right"></i>
                    </small>

                </div>

                <?php if ($canViewStudents): ?>

            </a>

        <?php else: ?>

        </div>

    <?php endif; ?>

    </div>

    </div>

    <!-- ========================================
                 8. Dashboard Information
            ======================================== -->

    <div class="role-action-card">

        <h5>
            <i class="bi bi-info-circle-fill text-primary me-2"></i>
            Admin Information
        </h5>

        <p>
            You are logged in as an Administrator.
            Manage and monitor your Student Management System.
        </p>

    </div>

    </div>

    </div>

</body>

</html>

<?php

// ========================================
// 9. Close Database Connection
// ========================================

mysqli_close($conn);

?>
```