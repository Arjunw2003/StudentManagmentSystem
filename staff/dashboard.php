<?php


require_once "../config/database.php";
require_once "../functions/auth_functions.php";
require_once "../functions/permission_functions.php";


$user = requireRole($conn, ["Staff"]);

requirePermission($conn, $user, "student.view");

// Project Base URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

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

// ========================================
// 5. Check Add Student Permission
// ========================================

$canCreateStudent = hasPermission(
    $conn,
    $user,
    "student.create"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Staff Dashboard | Student Management System</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Main CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <!-- 6. Sidebar -->
    <?php include "../includes/sidebar.php"; ?>

    <div class="main-content">

        <div class="role-dashboard">

            <!-- 7. Welcome Section -->
            <div class="role-welcome">

                <h2>
                    <i class="bi bi-person-workspace me-2"></i>
                    Welcome, <?php echo htmlspecialchars($user["name"]); ?>!
                </h2>

                <p>
                    Staff Dashboard - Manage and monitor student records.
                </p>

            </div>

            <!-- 8. Dashboard Heading -->
            <h3 class="role-section-title">
                Dashboard Overview
            </h3>

            <p class="role-section-subtitle">
                Here is the current summary of student records.
            </p>

            <!-- 9. Statistics Cards -->
            <div class="row g-4">

                <!-- Total Students -->
                <div class="col-xl-4 col-md-6">

                    <a href="<?php echo $baseUrl; ?>/admin/students/index.php" class="role-stat-link">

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

                    <a href="<?php echo $baseUrl; ?>/admin/students/index.php?status=Active" class="role-stat-link">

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

                    <a href="<?php echo $baseUrl; ?>/admin/students/index.php?status=Inactive" class="role-stat-link">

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

            <!-- 10. Quick Action -->
            <?php if ($canCreateStudent): ?>

                <div class="role-action-card">

                    <h5>
                        <i class="bi bi-lightning-charge-fill text-primary me-2"></i>
                        Quick Action
                    </h5>

                    <p>
                        Register a new student in the Student Management System.
                    </p>

                    <a href="<?php echo $baseUrl; ?>/admin/students/create.php" class="role-action-btn">
                        <i class="bi bi-person-plus-fill"></i>
                        Add New Student
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>

<?php

// 11. Close Database Connection
mysqli_close($conn);

?>