
<?php

require_once "../config/database.php";
require_once "../functions/auth_functions.php";
require_once "../functions/permission_functions.php";

// 1. Admin Authentication
$user = requireRole($conn, ["Admin"]);

// Project Base URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// 2. Initialize Statistics
$totalStudents = 0;
$totalUsers = 0;
$activeStudents = 0;
$inactiveStudents = 0;

// 3. Fetch Dashboard Statistics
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

// 4. Permission Checks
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
</head>

<body>


    <!-- SIDEBAR -->

    <?php include "../includes/sidebar.php"; ?>


    <!-- MAIN CONTENT -->
    <div class="main-content">

        <!-- HEADER -->
        <?php

        require_once __DIR__ . "/../includes/header.php";
        ?>

        <!-- DASHBOARD CONTENT -->
        <div class="container-fluid admin-dashboard">


            <!-- ========================================
                 5. WELCOME SECTION
            ======================================== -->


            <!-- WELCOME SECTION -->
            <div class="admin-welcome">

                <div class="welcome-content">

                    <span class="welcome-label">
                        <i class="bi bi-shield-check me-1"></i>
                        ADMINISTRATOR PANEL
                    </span>

                    <h2>
                        Welcome back,
                        <?php echo htmlspecialchars($user["name"]); ?>!
                        <span class="welcome-emoji">👋</span>
                    </h2>

                    <p>
                        Manage students, users and monitor your Student Management
                        System from one place.
                    </p>

                </div>

                <div class="welcome-icon">
                    <i class="bi bi-speedometer2"></i>
                </div>

            </div>


            <!-- DASHBOARD HEADING -->
            <div class="dashboard-heading">

                <div>
                    <h3 class="section-heading mb-1">
                        <i class="bi bi-grid-1x2-fill text-primary me-2"></i>
                        Dashboard Overview
                    </h3>

                    <p class="section-subtitle mb-0">
                        Monitor your student and user records from one place.
                    </p>
                </div>

                <span class="dashboard-date">
                    <i class="bi bi-calendar3 me-1"></i>
                    Admin Dashboard
                </span>

            </div>


            <!-- STATISTICS CARDS -->
            <div class="row g-3 mb-4 dashboard-stats">


                <!-- TOTAL STUDENTS -->
                <div class="col-xl-3 col-md-6 col-sm-6">

                    <?php if ($canViewStudents): ?>
                        <a href="<?php echo $baseUrl; ?>/admin/students/index.php"
                            class="dashboard-stat-card student-total">
                    <?php else: ?>
                        <div class="dashboard-stat-card student-total disabled-card">
                    <?php endif; ?>

                            <div class="dashboard-card-top">

                                <div class="dashboard-card-icon">
                                    <i class="bi bi-mortarboard-fill"></i>
                                </div>

                                <span class="dashboard-card-tag">Students</span>

                            </div>

                            <div class="dashboard-card-info">
                                <div class="dashboard-card-title">Total Students</div>

                                <h3 class="dashboard-card-number">
                                    <?php echo number_format($totalStudents); ?>
                                </h3>
                            </div>

                            <div class="dashboard-card-footer">
                                <span>View all students</span>
                                <i class="bi bi-arrow-up-right-circle-fill"></i>
                            </div>

                            <?php if ($canViewStudents): ?>
                                </a>
                            <?php else: ?>
                                </div>
                            <?php endif; ?>

            </div>


            <!-- TOTAL USERS -->
            <div class="col-xl-3 col-md-6 col-sm-6">

                <?php if ($canViewUsers): ?>
                    <a href="<?php echo $baseUrl; ?>/admin/users/index.php" class="dashboard-stat-card user-total">
                <?php else: ?>
                    <div class="dashboard-stat-card user-total disabled-card">
                <?php endif; ?>

                        <div class="dashboard-card-top">

                            <div class="dashboard-card-icon">
                                <i class="bi bi-people-fill"></i>
                            </div>

                            <span class="dashboard-card-tag">Accounts</span>

                        </div>

                        <div class="dashboard-card-info">
                            <div class="dashboard-card-title">Total Users</div>

                            <h3 class="dashboard-card-number">
                                <?php echo number_format($totalUsers); ?>
                            </h3>
                        </div>

                        <div class="dashboard-card-footer">
                            <span>View all users</span>
                            <i class="bi bi-arrow-up-right-circle-fill"></i>
                        </div>

                        <?php if ($canViewUsers): ?>
                            </a>
                        <?php else: ?>
                            </div>
                        <?php endif; ?>

        </div>


        <!-- ACTIVE STUDENTS -->
        <div class="col-xl-3 col-md-6 col-sm-6">

            <?php if ($canViewStudents): ?>
                <a href="<?php echo $baseUrl; ?>/admin/students/index.php" class="dashboard-stat-card student-active">
            <?php else: ?>
                <div class="dashboard-stat-card student-active disabled-card">
            <?php endif; ?>

                    <div class="dashboard-card-top">

                        <div class="dashboard-card-icon">
                            <i class="bi bi-person-check-fill"></i>
                        </div>

                        <span class="dashboard-card-tag">Active</span>

                    </div>

                    <div class="dashboard-card-info">
                        <div class="dashboard-card-title">Active Students</div>

                        <h3 class="dashboard-card-number">
                            <?php echo number_format($activeStudents); ?>
                        </h3>
                    </div>

                    <div class="dashboard-card-footer">
                        <span>View student records</span>
                        <i class="bi bi-arrow-up-right-circle-fill"></i>
                    </div>

                    <?php if ($canViewStudents): ?>
                        </a>
                    <?php else: ?>
                        </div>
                    <?php endif; ?>

    </div>


    <!-- INACTIVE STUDENTS -->
    <div class="col-xl-3 col-md-6 col-sm-6">

        <?php if ($canViewStudents): ?>
            <a href="<?php echo $baseUrl; ?>/admin/students/index.php" class="dashboard-stat-card student-inactive">
        <?php else: ?>
            <div class="dashboard-stat-card student-inactive disabled-card">
        <?php endif; ?>

                <div class="dashboard-card-top">

                    <div class="dashboard-card-icon">
                        <i class="bi bi-person-x-fill"></i>
                    </div>

                    <span class="dashboard-card-tag">Inactive</span>

                </div>

                <div class="dashboard-card-info">
                    <div class="dashboard-card-title">Inactive Students</div>

                    <h3 class="dashboard-card-number">
                        <?php echo number_format($inactiveStudents); ?>
                    </h3>
                </div>

                <div class="dashboard-card-footer">
                    <span>View student records</span>
                    <i class="bi bi-arrow-up-right-circle-fill"></i>
                </div>

                <?php if ($canViewStudents): ?>
                    </a>
                <?php else: ?>
                    </div>
                <?php endif; ?>

    </div>

    </div>


    <!-- ADMIN INFORMATION -->
    <div class="admin-info-card">

        <div class="admin-info-header">

            <div class="admin-info-icon">
                <i class="bi bi-info-circle-fill"></i>
            </div>

            <div>
                <h5>Admin Information</h5>
                <p>System administrator account details</p>
            </div>

            <span class="admin-role-badge ms-auto">
                <i class="bi bi-shield-fill-check me-1"></i>
                Administrator
            </span>

        </div>

        <div class="admin-info-body">

            <div class="admin-info-item">

                <div class="admin-info-item-icon">
                    <i class="bi bi-person-fill"></i>
                </div>

                <div>
                    <small>Logged in as</small>
                    <strong>
                        <?php echo htmlspecialchars($user["name"]); ?>
                    </strong>
                </div>

            </div>

            <div class="admin-info-item">

                <div class="admin-info-item-icon">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>

                <div>
                    <small>Account Role</small>
                    <strong>Administrator</strong>
                </div>

            </div>

            <div class="admin-info-item">

                <div class="admin-info-item-icon">
                    <i class="bi bi-check-circle-fill"></i>
                </div>

                <div>
                    <small>Account Access</small>
                    <strong>Full Admin Panel</strong>
                </div>

            </div>

        </div>

    </div>


    <!-- ========================================
                 8. ADMIN INFORMATION
            ======================================== -->

    <div class="admin-info-card">

        <div class="d-flex align-items-center gap-3">

            <div class="info-icon">

                <i class="bi bi-info-circle-fill"></i>

            </div>

            <div>

                <h5 class="mb-1">

                    Admin Information

                </h5>

                <p>

                    You are logged in as an Administrator. Manage and monitor your Student Management System.

                </p>

            </div>

        </div>


        <hr class="my-3">


        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

            <div class="text-muted small">

                <i class="bi bi-person-circle me-1"></i>

                Logged in as:

                <strong>

                    <?php echo htmlspecialchars($user["name"]); ?>

                </strong>

            </div>


            <span class="admin-role-badge">

                <i class="bi bi-shield-fill-check me-1"></i>

                Administrator

            </span>

        </div>

    </div>


    </div>

    </div>

</body>

</html>

<?php

// 9. Close Database Connection

mysqli_close($conn);

?>
