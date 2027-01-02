
<?php

// ========================================
// 1. Required Files
// ========================================

require_once "../config/database.php";
require_once "../functions/auth_functions.php";
require_once "../functions/permission_functions.php";

// ========================================
// 2. Staff Authentication
// ========================================

$user = requireRole($conn, ["Staff"]);

// ========================================
// 3. Permission Check
// ========================================

requirePermission($conn, $user, "student.view");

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

// ========================================
// 6. Permission Checks
// ========================================

$canViewStudents = hasPermission(
    $conn,
    $user,
    "student.view"
);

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

    <style>
        /* ========================================
           STAFF DASHBOARD
        ======================================== */

        .staff-dashboard {
            width: 100%;
            padding: 24px 28px 35px;
        }


        /* ========================================
           WELCOME SECTION
        ======================================== */

        .staff-welcome {
            position: relative;
            overflow: hidden;

            padding: 30px;
            margin-bottom: 28px;

            border-radius: 17px;

            background: linear-gradient(
                120deg,
                #2455a4,
                #477fe0
                );

            color: #ffffff;

            box-shadow: 0 7px 22px rgba(37, 91, 174, 0.15);
        }

        .staff-welcome::before {
            content: "";

            position: absolute;

            width: 220px;
            height: 220px;

            right: -65px;
            top: -100px;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.08);
        }

        .staff-welcome::after {
            content: "";

            position: absolute;

            width: 150px;
            height: 150px;

            right: 100px;
            bottom: -105px;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.07);
        }

        .staff-welcome-content {
            position: relative;
            z-index: 1;
        }

        .staff-welcome-label {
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

        .staff-welcome h2 {
            margin: 17px 0 10px;

            color: #ffffff;

            font-size: 27px;
            font-weight: 700;
        }

        .staff-welcome p {
            margin: 0;

            color: rgba(255, 255, 255, 0.88);

            font-size: 13px;
            line-height: 1.7;
        }

        .staff-welcome-icon {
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
            color: #326ac2;

            font-size: 29px;
        }


        /* ========================================
           DASHBOARD HEADING
        ======================================== */

        .staff-dashboard-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 15px;
            margin-bottom: 20px;
        }

        .staff-section-heading {
            margin: 0;

            color: #202938;

            font-size: 19px;
            font-weight: 700;
        }

        .staff-section-subtitle {
            margin-top: 6px;

            color: #89919d;
            font-size: 12px;
        }

        .staff-dashboard-label {
            padding: 7px 13px;

            border-radius: 7px;

            background: #eef4ff;
            color: #2563eb;

            font-size: 11px;
            font-weight: 600;

            white-space: nowrap;
        }


        /* ========================================
           QUICK ACTION
        ======================================== */

        .staff-action-card {
            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 20px;

            margin-top: 28px;
            padding: 22px 25px;

            background: #ffffff;

            border: 1px solid #edf0f4;
            border-radius: 15px;

            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.035);
        }

        .staff-action-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .staff-action-icon {
            width: 48px;
            height: 48px;

            display: flex;
            align-items: center;
            justify-content: center;

            flex-shrink: 0;

            border-radius: 12px;

            background: #eaf2ff;
            color: #2563eb;

            font-size: 21px;
        }

        .staff-action-card h5 {
            margin: 0 0 5px;

            color: #202938;
            font-size: 15px;
            font-weight: 700;
        }

        .staff-action-card p {
            margin: 0;

            color: #89919d;
            font-size: 12px;
        }

        .staff-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;

            padding: 11px 17px;

            flex-shrink: 0;

            background: #2563eb;
            color: #ffffff;

            border-radius: 8px;

            font-size: 12px;
            font-weight: 600;

            text-decoration: none;

            transition: 0.25s;
        }

        .staff-action-btn:hover {
            background: #174dbb;
            color: #ffffff;

            transform: translateY(-2px);
        }


        /* ========================================
           STAFF INFORMATION
        ======================================== */

        .staff-info-card {
            margin-top: 28px;

            background: #ffffff;

            border: 1px solid #edf0f4;
            border-radius: 15px;

            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.035);

            overflow: hidden;
        }

        .staff-info-header {
            display: flex;
            align-items: center;
            gap: 12px;

            padding: 18px 22px;

            border-bottom: 1px solid #edf0f4;
        }

        .staff-info-icon {
            width: 42px;
            height: 42px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 10px;

            background: #eaf2ff;
            color: #2563eb;

            font-size: 19px;
        }

        .staff-info-header h5 {
            margin: 0 0 4px;

            color: #202938;
            font-size: 14px;
            font-weight: 700;
        }

        .staff-info-header p {
            margin: 0;

            color: #89919d;
            font-size: 11px;
        }

        .staff-role-badge {
            margin-left: auto;

            padding: 6px 12px;

            border-radius: 20px;

            background: #eaf2ff;
            color: #2563eb;

            font-size: 11px;
            font-weight: 600;
        }

        .staff-info-body {
            display: grid;
            grid-template-columns: repeat(3, 1fr);

            padding: 20px;
            gap: 15px;
        }

        .staff-info-item {
            display: flex;
            align-items: center;
            gap: 12px;

            padding: 13px;

            border: 1px solid #f0f1f4;
            border-radius: 10px;

            background: #ffffff;
        }

        .staff-info-item-icon {
            width: 38px;
            height: 38px;

            display: flex;
            align-items: center;
            justify-content: center;

            flex-shrink: 0;

            border-radius: 9px;

            background: #f1f5ff;
            color: #2563eb;

            font-size: 16px;
        }

        .staff-info-item small {
            display: block;

            margin-bottom: 4px;

            color: #89919d;
            font-size: 10px;
        }

        .staff-info-item strong {
            display: block;

            color: #303946;
            font-size: 12px;
            font-weight: 600;

            overflow-wrap: anywhere;
        }


        /* ========================================
           RESPONSIVE DESIGN
        ======================================== */

        @media (max-width: 992px) {
            .staff-info-body {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .staff-dashboard {
                padding: 18px 15px 25px;
            }

            .staff-welcome {
                padding: 25px 22px;
            }

            .staff-welcome h2 {
                font-size: 22px;
            }

            .staff-welcome-icon {
                display: none;
            }

            .staff-action-card {
                align-items: flex-start;
                flex-direction: column;
            }

            .staff-action-btn {
                width: 100%;
            }

            .staff-dashboard-heading {
                align-items: flex-start;
            }
        }

        @media (max-width: 576px) {
            .staff-welcome p {
                font-size: 12px;
            }

            .staff-section-heading {
                font-size: 17px;
            }

            .staff-dashboard-label {
                display: none;
            }

            .staff-info-body {
                grid-template-columns: 1fr;
                padding: 15px;
            }

            .staff-info-header {
                padding: 15px;
                flex-wrap: wrap;
            }

            .staff-role-badge {
                margin-left: 0;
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


        <div class="staff-dashboard">


            <!-- ========================================
                 WELCOME SECTION
            ======================================== -->

            <div class="staff-welcome">

                <div class="staff-welcome-content">

                    <span class="staff-welcome-label">

                        <i class="bi bi-shield-check"></i>

                        STAFF PANEL

                    </span>

                    <h2>

                        Welcome back,
                        <?php echo htmlspecialchars($user["name"]); ?>!

                        <span>👋</span>

                    </h2>

                    <p>
                        Manage student records and monitor student activities
                        from your dashboard.
                    </p>

                </div>

                <div class="staff-welcome-icon">

                    <i class="bi bi-person-workspace"></i>

                </div>

            </div>


            <!-- ========================================
                 DASHBOARD HEADING
            ======================================== -->

            <div class="staff-dashboard-heading">

                <div>

                    <h3 class="staff-section-heading">

                        <i class="bi bi-grid-1x2-fill text-primary me-2"></i>

                        Dashboard Overview

                    </h3>

                    <p class="staff-section-subtitle mb-0">

                        Monitor student records from one place.

                    </p>

                </div>

                <span class="staff-dashboard-label">

                    <i class="bi bi-speedometer2 me-1"></i>

                    Staff Dashboard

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
                 QUICK ACTION
            ======================================== -->

    <?php if ($canCreateStudent): ?>

        <div class="staff-action-card">

            <div class="staff-action-info">

                <div class="staff-action-icon">

                    <i class="bi bi-lightning-charge-fill"></i>

                </div>

                <div>

                    <h5>Quick Action</h5>

                    <p>
                        Register a new student in the
                        Student Management System.
                    </p>

                </div>

            </div>

            <a href="<?php echo $baseUrl; ?>/admin/students/create.php" class="staff-action-btn">

                <i class="bi bi-person-plus-fill"></i>

                Add New Student

            </a>

        </div>

    <?php endif; ?>


    <!-- ========================================
                 STAFF INFORMATION
            ======================================== -->

    <div class="staff-info-card">

        <div class="staff-info-header">

            <div class="staff-info-icon">

                <i class="bi bi-info-circle-fill"></i>

            </div>

            <div>

                <h5>Staff Information</h5>

                <p>
                    Staff account details and access information
                </p>

            </div>

            <span class="staff-role-badge">

                <i class="bi bi-person-badge me-1"></i>

                Staff Member

            </span>

        </div>


        <div class="staff-info-body">


            <!-- LOGGED IN USER -->

            <div class="staff-info-item">

                <div class="staff-info-item-icon">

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

            <div class="staff-info-item">

                <div class="staff-info-item-icon">

                    <i class="bi bi-shield-lock-fill"></i>

                </div>

                <div>

                    <small>Account Role</small>

                    <strong>Staff</strong>

                </div>

            </div>


            <!-- ACCOUNT ACCESS -->

            <div class="staff-info-item">

                <div class="staff-info-item-icon">

                    <i class="bi bi-check-circle-fill"></i>

                </div>

                <div>

                    <small>Account Access</small>

                    <strong>Student Management</strong>

                </div>

            </div>

        </div>

    </div>


    </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>

<?php

// ========================================
// 7. Close Database Connection
// ========================================

mysqli_close($conn);

?>
