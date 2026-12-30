
<?php

// ========================================
// 1. Required Files
// ========================================

require_once "../config/database.php";
require_once "../functions/auth_functions.php";
require_once "../functions/permission_functions.php";

// ========================================
// 2. Viewer Authentication
// ========================================

$user = requireRole($conn, ["Viewer"]);

// ========================================
// 3. Student View Permission
// ========================================

requirePermission($conn, $user, "student.view");

// Project Base URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// ========================================
// 4. Fetch Dashboard Statistics
// ========================================

$totalStudents = 0;
$activeStudents = 0;
$inactiveStudents = 0;

$statsQuery = "
    SELECT
        COUNT(*) AS total_students,
        COALESCE(SUM(status = 'Active'), 0) AS active_students,
        COALESCE(SUM(status = 'Inactive'), 0) AS inactive_students
    FROM students
";

$statsResult = mysqli_query($conn, $statsQuery);

if (!$statsResult) {
    http_response_code(500);
    exit("Unable to load dashboard statistics.");
}

$stats = mysqli_fetch_assoc($statsResult);

$totalStudents = (int) $stats["total_students"];
$activeStudents = (int) $stats["active_students"];
$inactiveStudents = (int) $stats["inactive_students"];

mysqli_free_result($statsResult);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Viewer Dashboard | Student Management System</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- Main CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <!-- 5. Sidebar -->
    <?php include "../includes/sidebar.php"; ?>

    <div class="main-content">

        <div class="role-dashboard">

            <!-- 6. Welcome Section -->
            <div class="role-welcome viewer-theme">

                <h2>
                    <i class="bi bi-eye-fill me-2"></i>
                    Welcome, <?php echo htmlspecialchars($user["name"]); ?>!
                </h2>

                <p>
                    Viewer Dashboard - View and monitor student records.
                </p>

            </div>

            <!-- 7. Dashboard Heading -->
            <h3 class="role-section-title">
                Dashboard Overview
            </h3>

            <p class="role-section-subtitle">
                View the current student statistics.
            </p>

            <!-- 8. Statistics Cards -->
            <div class="row g-4">

                <!-- Total Students -->
                <div class="col-xl-4 col-md-6">

                    <a
                        href="<?php echo $baseUrl; ?>/admin/students/index.php"
                        class="role-stat-link"
                    >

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

                    </a>

                </div>

                <!-- Active Students -->
                <div class="col-xl-4 col-md-6">

                    <a
                        href="<?php echo $baseUrl; ?>/admin/students/index.php?status=Active"
                        class="role-stat-link"
                    >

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

                    </a>

                </div>

                <!-- Inactive Students -->
                <div class="col-xl-4 col-md-6">

                    <a
                        href="<?php echo $baseUrl; ?>/admin/students/index.php?status=Inactive"
                        class="role-stat-link"
                    >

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

                    </a>

                </div>

            </div>

            <!-- 9. Viewer Information -->
            <div class="role-action-card">

                <h5>
                    <i class="bi bi-info-circle-fill text-primary me-2"></i>
                    Viewer Access
                </h5>

                <p>
                    You have read-only access to student records.
                    You can view student information but cannot create,
                    update or delete records.
                </p>

                <a
                    href="<?php echo $baseUrl; ?>/admin/students/index.php"
                    class="role-action-btn"
                >
                    <i class="bi bi-eye-fill"></i>
                    View Student Records
                </a>

            </div>

        </div>

    </div>

</body>
</html>

<?php

// 10. Close Database Connection
mysqli_close($conn);

?>
