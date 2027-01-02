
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
// 3. Permission Check
// ========================================

requirePermission($conn, $user, "student.view");

$canViewStudents = hasPermission(
    $conn,
    $user,
    "student.view"
);

// ========================================
// 4. Project Base URL
// ========================================

$baseUrl = "/InternshipTask/StudentManagementSystem";

// ========================================
// 5. Fetch Dashboard Statistics
// ========================================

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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Main CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        /* ========================================
           VIEWER DASHBOARD
        ======================================== */

        .viewer-dashboard {
            width: 100%;
            padding: 24px 28px 35px;
        }


        /* ========================================
           WELCOME SECTION
        ======================================== */

        .viewer-welcome {
            position: relative;
            overflow: hidden;

            padding: 30px;
            margin-bottom: 28px;

            border-radius: 17px;

            background: linear-gradient(
                120deg,
                #5142a8,
                #7959d9
                );

            color: #ffffff;

            box-shadow: 0 7px 22px rgba(91, 68, 173, 0.16);
        }

        .viewer-welcome::before {
            content: "";

            position: absolute;

            width: 220px;
            height: 220px;

            right: -65px;
            top: -100px;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.08);
        }

        .viewer-welcome::after {
            content: "";

            position: absolute;

            width: 150px;
            height: 150px;

            right: 100px;
            bottom: -105px;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.07);
        }

        .viewer-welcome-content {
            position: relative;
            z-index: 1;
        }

        .viewer-welcome-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;

            padding: 6px 13px;

            border-radius: 20px;

            background: rgba(255, 255, 255, 0.16);

            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .viewer-welcome h2 {
            margin: 17px 0 10px;

            color: #ffffff;

            font-size: 27px;
            font-weight: 700;
        }

        .viewer-welcome p {
            margin: 0;

            color: rgba(255, 255, 255, 0.88);

            font-size: 13px;
            line-height: 1.7;
        }

        .viewer-welcome-icon {
            position: absolute;
            z-index: 1;

            right: 30px;
            top: 50%;

            transform: translateY(-50%);

            width: 65px;
            height: 65px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 15px;

            background: #ffffff;
            color: #6652bd;

            font-size: 29px;
        }


        /* ========================================
           DASHBOARD HEADING
        ======================================== */

        .viewer-dashboard-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 15px;
            margin-bottom: 20px;
        }

        .viewer-section-heading {
            margin: 0;

            color: #202938;

            font-size: 19px;
            font-weight: 700;
        }

        .viewer-section-subtitle {
            margin-top: 6px;

            color: #89919d;
            font-size: 12px;
        }

        .viewer-dashboard-label {
            padding: 7px 13px;

            border-radius: 7px;

            background: #f0edff;
            color: #6652bd;

            font-size: 11px;
            font-weight: 600;

            white-space: nowrap;
        }


        /* ========================================
           VIEWER ACCESS INFORMATION
        ======================================== */

        .viewer-access-card {
            margin-top: 28px;

            background: #ffffff;

            border: 1px solid #edf0f4;
            border-radius: 15px;

            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.035);

            overflow: hidden;
        }

        .viewer-access-header {
            display: flex;
            align-items: center;
            gap: 12px;

            padding: 18px 22px;

            border-bottom: 1px solid #edf0f4;
        }

        .viewer-access-icon {
            width: 42px;
            height: 42px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 10px;

            background: #f0edff;
            color: #7258d3;

            font-size: 19px;
        }

        .viewer-access-header h5 {
            margin: 0 0 4px;

            color: #202938;
            font-size: 14px;
            font-weight: 700;
        }

        .viewer-access-header p {
            margin: 0;

            color: #89919d;
            font-size: 11px;
        }

        .viewer-role-badge {
            margin-left: auto;

            padding: 6px 12px;

            border-radius: 20px;

            background: #f0edff;
            color: #6652bd;

            font-size: 11px;
            font-weight: 600;
        }

        .viewer-access-body {
            padding: 20px;
        }

        .viewer-access-message {
            display: flex;
            align-items: flex-start;
            gap: 13px;

            padding: 16px;

            border: 1px solid #e7e2ff;
            border-radius: 11px;

            background: #faf9ff;
        }

        .viewer-access-message-icon {
            width: 38px;
            height: 38px;

            display: flex;
            align-items: center;
            justify-content: center;

            flex-shrink: 0;

            border-radius: 9px;

            background: #eeeaff;
            color: #7258d3;

            font-size: 17px;
        }

        .viewer-access-message h6 {
            margin: 1px 0 6px;

            color: #303047;
            font-size: 13px;
            font-weight: 700;
        }

        .viewer-access-message p {
            margin: 0;

            color: #77768b;
            font-size: 12px;
            line-height: 1.7;
        }


        /* ========================================
           VIEWER INFORMATION
        ======================================== */

        .viewer-info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);

            gap: 15px;
            margin-top: 17px;
        }

        .viewer-info-item {
            display: flex;
            align-items: center;
            gap: 12px;

            padding: 13px;

            border: 1px solid #f0f1f4;
            border-radius: 10px;

            background: #ffffff;
        }

        .viewer-info-item-icon {
            width: 38px;
            height: 38px;

            display: flex;
            align-items: center;
            justify-content: center;

            flex-shrink: 0;

            border-radius: 9px;

            background: #f0edff;
            color: #7258d3;

            font-size: 16px;
        }

        .viewer-info-item small {
            display: block;

            margin-bottom: 4px;

            color: #89919d;
            font-size: 10px;
        }

        .viewer-info-item strong {
            display: block;

            color: #303946;
            font-size: 12px;
            font-weight: 600;

            overflow-wrap: anywhere;
        }


        /* ========================================
           VIEW RECORD BUTTON
        ======================================== */

        .viewer-action-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;

            margin-top: 17px;
            padding: 11px 17px;

            background: #6652bd;
            color: #ffffff;

            border-radius: 8px;

            font-size: 12px;
            font-weight: 600;

            text-decoration: none;

            transition: 0.25s;
        }

        .viewer-action-button:hover {
            background: #51409d;
            color: #ffffff;

            transform: translateY(-2px);
        }


        /* ========================================
           RESPONSIVE DESIGN
        ======================================== */

        @media (max-width: 992px) {
            .viewer-info-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .viewer-dashboard {
                padding: 18px 15px 25px;
            }

            .viewer-welcome {
                padding: 25px 22px;
            }

            .viewer-welcome h2 {
                font-size: 22px;
            }

            .viewer-welcome-icon {
                display: none;
            }

            .viewer-dashboard-heading {
                align-items: flex-start;
            }
        }

        @media (max-width: 576px) {
            .viewer-welcome p {
                font-size: 12px;
            }

            .viewer-section-heading {
                font-size: 17px;
            }

            .viewer-dashboard-label {
                display: none;
            }

            .viewer-info-grid {
                grid-template-columns: 1fr;
            }

            .viewer-access-header {
                padding: 15px;
                flex-wrap: wrap;
            }

            .viewer-role-badge {
                margin-left: 0;
            }

            .viewer-access-body {
                padding: 15px;
            }
        }
    </style>

</head>

<body>

    <!-- ========================================
         SIDEBAR
    ======================================== -->

    <?php include "../includes/sidebar.php"; ?>


    <!-- ========================================
         MAIN CONTENT
    ======================================== -->

    <div class="main-content">

        <!-- HEADER -->
        <?php include "../includes/header.php"; ?>


        <div class="viewer-dashboard">

            <!-- ========================================
                 WELCOME SECTION
            ======================================== -->

            <div class="viewer-welcome">

                <div class="viewer-welcome-content">

                    <span class="viewer-welcome-label">

                        <i class="bi bi-eye-fill"></i>

                        VIEWER PANEL

                    </span>

                    <h2>

                        Welcome back,
                        <?php echo htmlspecialchars($user["name"]); ?>!

                        <span>👋</span>

                    </h2>

                    <p>
                        View and monitor student records from your
                        Student Management Dashboard.
                    </p>

                </div>

                <div class="viewer-welcome-icon">

                    <i class="bi bi-eye-fill"></i>

                </div>

            </div>


            <!-- ========================================
                 DASHBOARD HEADING
            ======================================== -->

            <div class="viewer-dashboard-heading">

                <div>

                    <h3 class="viewer-section-heading">

                        <i class="bi bi-grid-1x2-fill me-2" style="color: #7258d3;"></i>

                        Dashboard Overview

                    </h3>

                    <p class="viewer-section-subtitle mb-0">

                        View the current summary of student records.

                    </p>

                </div>

                <span class="viewer-dashboard-label">

                    <i class="bi bi-eye me-1"></i>

                    Read Only Access

                </span>

            </div>


            <!-- ========================================
                 STATISTICS CARDS
                 Same Design as Admin Dashboard
            ======================================== -->

            <div class="row g-3 mb-4 dashboard-stats">


                <!-- TOTAL STUDENTS -->

                <div class="col-xl-4 col-md-6 col-sm-6">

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

                                <span class="dashboard-card-tag">
                                    Students
                                </span>

                            </div>


                            <div class="dashboard-card-info">

                                <div class="dashboard-card-title">
                                    Total Students
                                </div>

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


            <!-- ACTIVE STUDENTS -->

            <div class="col-xl-4 col-md-6 col-sm-6">

                <?php if ($canViewStudents): ?>

                    <a href="<?php echo $baseUrl; ?>/admin/students/index.php?status=Active"
                        class="dashboard-stat-card student-active">

                <?php else: ?>

                    <div class="dashboard-stat-card student-active disabled-card">

                <?php endif; ?>


                        <div class="dashboard-card-top">

                            <div class="dashboard-card-icon">

                                <i class="bi bi-person-check-fill"></i>

                            </div>

                            <span class="dashboard-card-tag">
                                Active
                            </span>

                        </div>


                        <div class="dashboard-card-info">

                            <div class="dashboard-card-title">
                                Active Students
                            </div>

                            <h3 class="dashboard-card-number">

                                <?php echo number_format($activeStudents); ?>

                            </h3>

                        </div>


                        <div class="dashboard-card-footer">

                            <span>View active students</span>

                            <i class="bi bi-arrow-up-right-circle-fill"></i>

                        </div>


                        <?php if ($canViewStudents): ?>

                            </a>

                        <?php else: ?>

                            </div>

                        <?php endif; ?>

        </div>


        <!-- INACTIVE STUDENTS -->

        <div class="col-xl-4 col-md-6 col-sm-6">

            <?php if ($canViewStudents): ?>

                <a href="<?php echo $baseUrl; ?>/admin/students/index.php?status=Inactive"
                    class="dashboard-stat-card student-inactive">

            <?php else: ?>

                <div class="dashboard-stat-card student-inactive disabled-card">

            <?php endif; ?>


                    <div class="dashboard-card-top">

                        <div class="dashboard-card-icon">

                            <i class="bi bi-person-x-fill"></i>

                        </div>

                        <span class="dashboard-card-tag">
                            Inactive
                        </span>

                    </div>


                    <div class="dashboard-card-info">

                        <div class="dashboard-card-title">
                            Inactive Students
                        </div>

                        <h3 class="dashboard-card-number">

                            <?php echo number_format($inactiveStudents); ?>

                        </h3>

                    </div>


                    <div class="dashboard-card-footer">

                        <span>View inactive students</span>

                        <i class="bi bi-arrow-up-right-circle-fill"></i>

                    </div>


                    <?php if ($canViewStudents): ?>

                        </a>

                    <?php else: ?>

                        </div>

                    <?php endif; ?>

    </div>

    </div>


    <!-- ========================================
                 VIEWER ACCESS INFORMATION
            ======================================== -->

    <div class="viewer-access-card">

        <div class="viewer-access-header">

            <div class="viewer-access-icon">

                <i class="bi bi-info-circle-fill"></i>

            </div>

            <div>

                <h5>Viewer Information</h5>

                <p>
                    Account details and permission information
                </p>

            </div>

            <span class="viewer-role-badge">

                <i class="bi bi-eye-fill me-1"></i>

                Viewer

            </span>

        </div>


        <div class="viewer-access-body">


            <!-- READ ONLY INFORMATION -->

            <div class="viewer-access-message">

                <div class="viewer-access-message-icon">

                    <i class="bi bi-shield-lock-fill"></i>

                </div>

                <div>

                    <h6>Read-Only Access</h6>

                    <p>
                        You have permission to view student records.
                        You can access student information, but you
                        cannot create, update or delete records.
                    </p>

                </div>

            </div>


            <!-- ACCOUNT DETAILS -->

            <div class="viewer-info-grid">


                <!-- LOGGED IN USER -->

                <div class="viewer-info-item">

                    <div class="viewer-info-item-icon">

                        <i class="bi bi-person-fill"></i>

                    </div>

                    <div>

                        <small>Logged in as</small>

                        <strong>

                            <?php echo htmlspecialchars($user["name"]); ?>

                        </strong>

                    </div>

                </div>


                <!-- ACCOUNT ROLE -->

                <div class="viewer-info-item">

                    <div class="viewer-info-item-icon">

                        <i class="bi bi-shield-lock-fill"></i>

                    </div>

                    <div>

                        <small>Account Role</small>

                        <strong>Viewer</strong>

                    </div>

                </div>


                <!-- ACCOUNT ACCESS -->

                <div class="viewer-info-item">

                    <div class="viewer-info-item-icon">

                        <i class="bi bi-check-circle-fill"></i>

                    </div>

                    <div>

                        <small>Account Access</small>

                        <strong>Read-Only Access</strong>

                    </div>

                </div>

            </div>


            <!-- VIEW STUDENT RECORDS -->

            <?php if ($canViewStudents): ?>

                <a href="<?php echo $baseUrl; ?>/admin/students/index.php" class="viewer-action-button">

                    <i class="bi bi-eye-fill"></i>

                    View Student Records

                    <i class="bi bi-arrow-right"></i>

                </a>

            <?php endif; ?>

        </div>

    </div>

    </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>

<?php

// ========================================
// 6. Close Database Connection
// ========================================

mysqli_close($conn);

?>
