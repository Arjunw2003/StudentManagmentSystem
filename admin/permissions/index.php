<?php
require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";

$user = requireRole($conn, ["Admin"]);

requirePermission($conn, $user, "permission.manage");

// 4. Project URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

$sql = "
    SELECT
        u.id,
        u.name,
        u.email,
        r.role_name
    FROM users u
    INNER JOIN roles r ON u.role_id = r.id
    WHERE r.role_name IN ('Staff', 'Viewer')
    ORDER BY u.id DESC
";

$result = mysqli_query($conn, $sql);

// 6. Check Query
if (!$result) {
    exit("Failed to fetch users.");
}

// 7. Statistics
$totalUsers = mysqli_num_rows($result);
$totalStaff = 0;
$totalViewer = 0;

while ($countUser = mysqli_fetch_assoc($result)) {

    if ($countUser["role_name"] === "Staff") {
        $totalStaff++;
    } else {
        $totalViewer++;
    }
}

mysqli_data_seek($result, 0);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Permission Management | Admin Dashboard</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">

    <!-- Permission Page CSS -->
    <style>
        /* =====================================
           PAGE HEADER
        ===================================== */

        .permission-page-header {
            margin-bottom: 18px;
        }

        .permission-page-header h2 {
            font-size: 22px;
            font-weight: 750;
            color: #263449;
        }

        .permission-page-header p {
            font-size: 12px;
            color: #8792a3;
        }


        /* =====================================
           WELCOME SECTION
        ===================================== */

        .permission-welcome {
            background: linear-gradient(120deg, #eaf2ff, #f5f8ff);
            border: 1px solid #dce8ff;
            border-radius: 12px;
            padding: 17px 20px;
        }

        .welcome-icon {
            width: 44px;
            height: 44px;
            min-width: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
            color: #2563eb;
            border-radius: 11px;
            font-size: 21px;
            box-shadow: 0 2px 7px rgba(37, 99, 235, .10);
            padding-left: 17px;
        }

        .permission-welcome h4 {
            font-size: 17px;
            font-weight: 700;
            color: #24344d;
        }

        .permission-welcome p {
            font-size: 12px;
            color: #68778d;
        }


        /* =====================================
           STATISTICS CARDS
        ===================================== */

        .stats-row .stat-card {
            background: #ffffff;
            padding: 9px 12px;
            min-height: 60px;
            border: 1px solid #edf0f5;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .04);
            transition: all .25s ease;
        }

        .stats-row .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, .08);
        }

        .stats-row .stat-blue {
            border-left: 4px solid #3b82f6;
        }

        .stats-row .stat-green {
            border-left: 4px solid #22a06b;
        }

        .stats-row .stat-red {
            border-left: 4px solid #ef5350;
        }

        .stats-row .stat-icon {
            width: 35px;
            height: 35px;
            min-width: 35px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .stats-row .icon-blue {
            background: #eaf2ff;
            color: #2563eb;
        }

        .stats-row .icon-green {
            background: #e6f7ef;
            color: #15945b;
        }

        .stats-row .icon-red {
            background: #fff0f0;
            color: #e04444;
        }

        .stats-row .stat-label {
            font-size: 11px;
            font-weight: 600;
            color: #778397;
            margin-bottom: 2px;
        }

        .stats-row .stat-number {
            font-size: 21px;
            font-weight: 750;
            line-height: 1;
            color: #263449;
        }

        .stats-row .stat-badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap;
        }

        .stats-row .badge-blue {
            background: #eaf2ff;
            color: #2563eb;
        }

        .stats-row .badge-green {
            background: #e6f7ef;
            color: #15945b;
        }

        .stats-row .badge-red {
            background: #fff0f0;
            color: #e04444;
        }


        /* =====================================
           USERS TABLE CARD
        ===================================== */

        .permission-users-card {
            background: #ffffff;
            border: 1px solid #edf0f5;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0, 0, 0, .04);
        }

        .permission-table-header {
            background: #ffffff;
            padding: 15px 18px;
            border-bottom: 1px solid #edf0f5;
        }

        .permission-table-header h5 {
            font-size: 15px;
            font-weight: 700;
            color: #263449;
        }

        .permission-table-header small {
            color: #8994a5;
            font-size: 11px;
        }

        .permission-table-icon {
            width: 38px;
            height: 38px;
            min-width: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: #eaf2ff;
            color: #2563eb;
            font-size: 17px;
        }

        .permission-count-badge {
            background: #eaf2ff;
            color: #2563eb;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }


        /* =====================================
           TABLE DESIGN
        ===================================== */

        .permission-table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
        }

        .permission-table thead th {
            background: #f7f9fc;
            color: #65738a;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .35px;
            padding: 12px 15px;
            border-bottom: 1px solid #e9edf3;
            white-space: nowrap;
        }

        .permission-table tbody td {
            padding: 11px 15px;
            font-size: 12px;
            color: #46546a;
            border-bottom: 1px solid #f0f2f6;
            vertical-align: middle;
        }

        .permission-table tbody tr:last-child td {
            border-bottom: none;
        }

        .permission-table tbody tr {
            transition: background .2s ease;
        }

        .permission-table tbody tr:hover {
            background: #f8faff;
        }

        .permission-id {
            font-size: 12px;
            font-weight: 700;
            color: #718096;
        }

        .permission-user-name {
            color: #27364b;
            font-size: 12px;
            font-weight: 700;
        }

        .permission-email {
            font-size: 12px;
            color: #64748b;
            white-space: nowrap;
        }


        /* =====================================
           USER AVATAR
        ===================================== */

        .permission-table .user-avatar {
            width: 35px;
            height: 35px;
            min-width: 35px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eaf2ff;
            color: #2563eb;
            font-size: 14px;
            font-weight: 700;
        }


        /* =====================================
           ROLE BADGES
        ===================================== */

        .permission-role {
            display: inline-flex;
            align-items: center;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .permission-role.role-staff {
            background: #eaf2ff;
            color: #2563eb;
        }

        .permission-role.role-viewer {
            background: #e6f7ef;
            color: #15945b;
        }


        /* =====================================
           MANAGE BUTTON
        ===================================== */

        .manage-btn {
            background: #edf3ff;
            color: #2563eb;
            border: 1px solid #dce7ff;
            padding: 7px 11px;
            border-radius: 7px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
            transition: all .2s ease;
        }

        .manage-btn:hover {
            background: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
            transform: translateY(-1px);
        }


        /* =====================================
           EMPTY STATE
        ===================================== */

        .permission-empty-state {
            text-align: center;
            padding: 35px 15px;
        }

        .permission-empty-state .empty-icon {
            width: 55px;
            height: 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            border-radius: 15px;
            background: #edf3ff;
            color: #2563eb;
            font-size: 24px;
        }

        .permission-empty-state h5 {
            font-size: 15px;
            font-weight: 700;
            color: #344256;
        }

        .permission-empty-state p {
            color: #8994a5;
            font-size: 12px;
        }


        /* =====================================
           RESPONSIVE DESIGN
        ===================================== */

        @media (max-width: 576px) {
            .permission-page-header h2 {
                font-size: 18px;
            }

            .permission-welcome {
                padding: 13px;
            }

            .permission-welcome h4 {
                font-size: 15px;
            }

            .permission-welcome p {
                font-size: 10px;
            }

            .stats-row .stat-card {
                padding: 8px;
            }

            .stats-row .stat-icon {
                width: 30px;
                height: 30px;
                min-width: 30px;
                font-size: 14px;
            }

            .stats-row .stat-label {
                font-size: 10px;
            }

            .stats-row .stat-number {
                font-size: 18px;
            }

            .stats-row .stat-badge {
                display: none;
            }

            .permission-table-header {
                padding: 12px;
            }

            .permission-table thead th,
            .permission-table tbody td {
                padding: 10px;
            }
        }
    </style>

</head>


<body>

    <!-- SIDEBAR -->
    <?php include "../../includes/sidebar.php"; ?>


    <div class="main-content">

        <div class="container-fluid">


            <!-- =====================================
                 PAGE HEADER
            ====================================== -->

            <div class="permission-page-header d-flex justify-content-between align-items-center">

                <div>

                    <h2 class="mb-1">

                        <i class="bi bi-shield-lock-fill text-primary me-2"></i>

                        Permission Management

                    </h2>

                    <p class="mb-0">
                        Manage individual permissions for Staff and Viewer users.
                    </p>

                </div>

            </div>


            <!-- =====================================
                 WELCOME SECTION
            ====================================== -->

            <div class="permission-welcome mb-3">

                <div class="d-flex align-items-center gap-3">

                    <div class="welcome-icon">

                        <i class="bi bi-shield-lock-fill"></i>

                    </div>

                    <div>

                        <h4 class="mb-1">
                            Permission Management
                        </h4>

                        <p class="mb-0">

                            Welcome,
                            <strong>
                                <?php echo htmlspecialchars($user["name"]); ?>
                            </strong>.

                            Manage Staff and Viewer permissions.

                        </p>

                    </div>

                </div>

            </div>


            <!-- =====================================
                 STATISTICS CARDS
            ====================================== -->

            <div class="row g-2 mb-3 stats-row">


                <!-- TOTAL USERS -->

                <div class="col-xl-4 col-md-4 col-6">

                    <div class="stat-card stat-blue">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">

                                <div class="stat-icon icon-blue">

                                    <i class="bi bi-people-fill"></i>

                                </div>

                                <div>

                                    <div class="stat-label">
                                        Total Users
                                    </div>

                                    <div class="stat-number">
                                        <?php echo $totalUsers; ?>
                                    </div>

                                </div>

                            </div>

                            <span class="stat-badge badge-blue">
                                All Users
                            </span>

                        </div>

                    </div>

                </div>


                <!-- STAFF USERS -->

                <div class="col-xl-4 col-md-4 col-6">

                    <div class="stat-card stat-green">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">

                                <div class="stat-icon icon-green">

                                    <i class="bi bi-person-workspace"></i>

                                </div>

                                <div>

                                    <div class="stat-label">
                                        Staff Users
                                    </div>

                                    <div class="stat-number">
                                        <?php echo $totalStaff; ?>
                                    </div>

                                </div>

                            </div>

                            <span class="stat-badge badge-green">
                                Staff
                            </span>

                        </div>

                    </div>

                </div>


                <!-- VIEWER USERS -->

                <div class="col-xl-4 col-md-4 col-6">

                    <div class="stat-card stat-red">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">

                                <div class="stat-icon icon-red">

                                    <i class="bi bi-eye-fill"></i>

                                </div>

                                <div>

                                    <div class="stat-label">
                                        Viewer Users
                                    </div>

                                    <div class="stat-number">
                                        <?php echo $totalViewer; ?>
                                    </div>

                                </div>

                            </div>

                            <span class="stat-badge badge-red">
                                Viewer
                            </span>

                        </div>

                    </div>

                </div>


            </div>


            <!-- =====================================
                 USERS TABLE
            ====================================== -->

            <div class="card permission-users-card">


                <!-- TABLE HEADER -->

                <div class="card-header permission-table-header">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                        <div class="d-flex align-items-center gap-3">

                            <div class="permission-table-icon">

                                <i class="bi bi-people-fill"></i>

                            </div>

                            <div>

                                <h5 class="mb-1">
                                    Staff & Viewer Users
                                </h5>

                                <small>
                                    Select a user to manage individual permissions.
                                </small>

                            </div>

                        </div>


                        <span class="permission-count-badge">

                            <i class="bi bi-person-check-fill me-1"></i>

                            <?php echo $totalUsers; ?> Users

                        </span>

                    </div>

                </div>


                <!-- TABLE BODY -->

                <div class="card-body p-0">

                    <div class="table-responsive">

                        <table class="table permission-table align-middle mb-0">


                            <!-- TABLE HEAD -->

                            <thead>

                                <tr>

                                    <th width="65">ID</th>

                                    <th>User Details</th>

                                    <th>Email Address</th>

                                    <th>Role</th>

                                    <th class="text-center">Action</th>

                                </tr>

                            </thead>


                            <!-- TABLE BODY -->

                            <tbody>

                                <?php

                                $srNo = 1;

                                if ($totalUsers > 0):

                                    while ($row = mysqli_fetch_assoc($result)):

                                        ?>

                                        <tr>


                                            <!-- ID -->

                                            <td>

                                                <span class="permission-id">

                                        <?php echo $srNo++; ?>

                                                </span>

                                            </td>


                                            <!-- USER DETAILS -->

                                            <td>

                                                <div class="d-flex align-items-center gap-2">

                                                    <div class="user-avatar">

                                        <?php

                                        echo htmlspecialchars(
                                            strtoupper(substr($row["name"], 0, 1))
                                        );

                                        ?>

                                                    </div>


                                                    <div>

                                                        <div class="permission-user-name">

                                        <?php

                                        echo htmlspecialchars($row["name"]);
                                        ?>

                                                        </div>

                                                        <small class="text-muted">

                                                            ID:
                                        <?php echo (int) $row["id"]; ?>

                                                        </small>

                                                    </div>

                                                </div>

                                            </td>


                                            <!-- EMAIL -->

                                            <td>

                                                <div class="permission-email">

                                                    <i class="bi bi-envelope me-1"></i>

                                        <?php

                                        echo htmlspecialchars($row["email"]);
                                        ?>

                                                </div>

                                            </td>


                                            <!-- ROLE -->

                                            <td>

                                        <?php if ($row["role_name"] === "Staff"): ?>

                                            <span class="permission-role role-staff">

                                                <i class="bi bi-person-workspace me-1"></i>

                                                Staff

                                            </span>

                                        <?php else: ?>

                                            <span class="permission-role role-viewer">

                                                <i class="bi bi-eye-fill me-1"></i>

                                                Viewer

                                            </span>

                                        <?php endif; ?>

                                            </td>


                                            <!-- ACTION -->

                                            <td class="text-center">

                                                <a
                                                    href="<?php echo $baseUrl; ?>/admin/permissions/manage.php?user_id=<?php echo (int) $row["id"]; ?>"
                                                    class="btn manage-btn">

                                                    <i class="bi bi-shield-check me-1"></i>

                                                    Manage Permissions

                                                </a>

                                            </td>


                                        </tr>

                                        <?php

                                    endwhile;

                                else:

                                    ?>


                                    <!-- EMPTY STATE -->

                                    <tr>

                                        <td colspan="5">

                                            <div class="permission-empty-state">

                                                <div class="empty-icon">

                                                    <i class="bi bi-people"></i>

                                                </div>

                                                <h5>
                                                    No Users Found
                                                </h5>

                                                <p class="mb-0">

                                                    There are currently no Staff or Viewer users.

                                                </p>

                                            </div>

                                        </td>

                                    </tr>


                                <?php endif; ?>


                            </tbody>

                        </table>

                    </div>

                </div>

            </div>


        </div>

    </div>


    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>


<?php

// 8. Close Resources

mysqli_free_result($result);

mysqli_close($conn);

?>
