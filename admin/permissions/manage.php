
<?php

// 1. Required Files
require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";
require_once "../../core/CSRF.php";

// 2. Admin Authentication
$user = requireRole($conn, ["Admin"]);

// 3. Permission Check
requirePermission($conn, $user, "permission.manage");

// 4. Get Selected User ID
$selectedUserId = filter_input(INPUT_GET, "user_id", FILTER_VALIDATE_INT);

if (!$selectedUserId || $selectedUserId <= 0) {
    http_response_code(400);
    exit("Invalid User ID.");
}

// 5. Fetch Selected User
$sql = "
    SELECT u.id, u.name, u.email, r.role_name
    FROM users u
    INNER JOIN roles r ON u.role_id = r.id
    WHERE u.id = ?
    AND r.role_name IN ('Staff', 'Viewer')
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $selectedUserId);
mysqli_stmt_execute($stmt);

mysqli_stmt_bind_result(
    $stmt,
    $targetUserId,
    $targetName,
    $targetEmail,
    $targetRole
);

$userFound = mysqli_stmt_fetch($stmt);

mysqli_stmt_close($stmt);

if (!$userFound) {
    http_response_code(404);
    exit("User not found.");
}


// =====================================
// 6. HANDLE PERMISSION ACTIONS
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF Token
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        exit("Invalid CSRF Token.");
    }

    $permissionId = filter_input(
        INPUT_POST,
        "permission_id",
        FILTER_VALIDATE_INT
    );

    $action = $_POST["action"] ?? "";

    if (!$permissionId || $permissionId <= 0) {
        exit("Invalid Permission ID.");
    }

    if (!in_array($action, ["allow", "deny", "reset"], true)) {
        exit("Invalid Action.");
    }

    // Check Permission Exists
    $checkSql = "SELECT id FROM permissions WHERE id = ?";

    $checkStmt = mysqli_prepare($conn, $checkSql);

    mysqli_stmt_bind_param($checkStmt, "i", $permissionId);
    mysqli_stmt_execute($checkStmt);
    mysqli_stmt_store_result($checkStmt);

    $permissionExists = mysqli_stmt_num_rows($checkStmt) > 0;

    mysqli_stmt_close($checkStmt);

    if (!$permissionExists) {
        exit("Permission not found.");
    }

    // Allow or Deny Permission
    if ($action === "allow" || $action === "deny") {

        $sql = "
            INSERT INTO user_permissions (user_id, permission_id, effect)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE effect = VALUES(effect)
        ";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "iis",
            $selectedUserId,
            $permissionId,
            $action
        );

    } else {

        // Reset Permission
        $sql = "
            DELETE FROM user_permissions
            WHERE user_id = ? AND permission_id = ?
        ";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $selectedUserId,
            $permissionId
        );
    }

    // Execute Action
    if (!mysqli_stmt_execute($stmt)) {

        mysqli_stmt_close($stmt);

        http_response_code(500);
        exit("Failed to update permission.");
    }

    mysqli_stmt_close($stmt);

    // Redirect After Update
    header(
        "Location: manage.php?user_id=" . $selectedUserId . "&status=success"
    );

    exit;
}


// =====================================
// 7. FETCH ALL PERMISSIONS
// =====================================

$sql = "
    SELECT
        p.id,
        p.permission_name,
        p.description,
        up.effect
    FROM permissions p
    LEFT JOIN user_permissions up
        ON up.permission_id = p.id
        AND up.user_id = ?
    ORDER BY p.id ASC
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $selectedUserId);
mysqli_stmt_execute($stmt);

mysqli_stmt_bind_result(
    $stmt,
    $permissionId,
    $permissionName,
    $description,
    $effect
);

$permissions = [];

while (mysqli_stmt_fetch($stmt)) {

    $permissions[] = [
        "id" => $permissionId,
        "name" => $permissionName,
        "description" => $description,
        "effect" => $effect
    ];
}

mysqli_stmt_close($stmt);


// =====================================
// 8. CSRF TOKEN
// =====================================

$csrfToken = generateCSRFToken();


// =====================================
// 9. PERMISSION STATISTICS
// =====================================

$totalPermissions = count($permissions);

$allowedCount = 0;
$deniedCount = 0;
$defaultCount = 0;

foreach ($permissions as $permission) {

    if ($permission["effect"] === "allow") {

        $allowedCount++;

    } elseif ($permission["effect"] === "deny") {

        $deniedCount++;

    } else {

        $defaultCount++;

    }
}

$baseUrl = "/InternshipTask/StudentManagementSystem";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage User Permissions | Admin Dashboard</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">

    <!-- Manage Permission CSS -->
    <style>
        /* =====================================
           PAGE HEADER
        ===================================== */

        .manage-page-header {
            margin-bottom: 18px;
        }

        .manage-page-header h2 {
            font-size: 22px;
            font-weight: 750;
            color: #263449;
        }

        .manage-page-header p {
            font-size: 12px;
            color: #8792a3;
        }

        .back-users-btn {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #475569;
            border-radius: 8px;
            padding: 8px 13px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: .2s ease;
            white-space: nowrap;
        }

        .back-users-btn:hover {
            background: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
        }


        /* =====================================
           USER PROFILE CARD
        ===================================== */

        .manage-profile-card {
            background: #ffffff;
            border: 1px solid #e9edf4;
            border-radius: 13px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0, 0, 0, .04);
        }

        .profile-top {
            padding: 18px;
            background: linear-gradient(120deg, #edf4ff, #f8faff);
            border-bottom: 1px solid #e8eef8;
        }

        .profile-avatar {
            width: 52px;
            height: 52px;
            min-width: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #2563eb;
            color: #ffffff;
            border-radius: 13px;
            font-size: 21px;
            font-weight: 750;
            box-shadow: 0 4px 10px rgba(37, 99, 235, .18);
        }

        .profile-user-name {
            font-size: 17px;
            font-weight: 750;
            color: #263449;
        }

        .profile-user-id {
            font-size: 11px;
            color: #718096;
        }

        .profile-body {
            padding: 16px 18px;
        }

        .profile-info-box {
            background: #f9fafc;
            border: 1px solid #edf0f5;
            border-radius: 9px;
            padding: 11px 12px;
            height: 100%;
        }

        .profile-label {
            color: #8994a5;
            font-size: 9px;
            font-weight: 750;
            letter-spacing: .5px;
            margin-bottom: 6px;
        }

        .profile-value {
            color: #344256;
            font-size: 12px;
            font-weight: 650;
            word-break: break-word;
        }

        .profile-value i {
            color: #2563eb;
        }

        .profile-role {
            display: inline-flex;
            align-items: center;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .profile-role-staff {
            background: #eaf2ff;
            color: #2563eb;
        }

        .profile-role-viewer {
            background: #e6f7ef;
            color: #15945b;
        }


        /* =====================================
           STATISTICS CARDS
        ===================================== */

        .manage-stats .stat-card {
            background: #ffffff;
            padding: 9px 12px;
            min-height: 60px;
            border: 1px solid #edf0f5;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .04);
            transition: all .25s ease;
        }

        .manage-stats .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, .08);
        }

        .manage-stats .stat-blue {
            border-left: 4px solid #3b82f6;
        }

        .manage-stats .stat-green {
            border-left: 4px solid #22a06b;
        }

        .manage-stats .stat-red {
            border-left: 4px solid #ef5350;
        }

        .manage-stats .stat-gray {
            border-left: 4px solid #94a3b8;
        }

        .manage-stats .stat-icon {
            width: 35px;
            height: 35px;
            min-width: 35px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .manage-stats .icon-blue {
            background: #eaf2ff;
            color: #2563eb;
        }

        .manage-stats .icon-green {
            background: #e6f7ef;
            color: #15945b;
        }

        .manage-stats .icon-red {
            background: #fff0f0;
            color: #e04444;
        }

        .manage-stats .icon-gray {
            background: #f1f3f6;
            color: #64748b;
        }

        .manage-stats .stat-label {
            font-size: 10px;
            font-weight: 650;
            color: #778397;
            margin-bottom: 3px;
        }

        .manage-stats .stat-number {
            font-size: 21px;
            font-weight: 750;
            line-height: 1;
            color: #263449;
        }

        .manage-stats .stat-badge {
            padding: 4px 7px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap;
        }

        .manage-stats .badge-blue {
            background: #eaf2ff;
            color: #2563eb;
        }

        .manage-stats .badge-green {
            background: #e6f7ef;
            color: #15945b;
        }

        .manage-stats .badge-red {
            background: #fff0f0;
            color: #e04444;
        }

        .manage-stats .badge-gray {
            background: #f1f3f6;
            color: #64748b;
        }


        /* =====================================
           PERMISSION TABLE CARD
        ===================================== */

        .manage-permission-card {
            background: #ffffff;
            border: 1px solid #edf0f5;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0, 0, 0, .04);
        }

        .manage-table-header {
            background: #ffffff;
            padding: 15px 18px;
            border-bottom: 1px solid #edf0f5;
        }

        .manage-table-header h5 {
            color: #263449;
            font-size: 15px;
            font-weight: 750;
        }

        .manage-table-header small {
            color: #8994a5;
            font-size: 11px;
        }

        .manage-table-icon {
            width: 38px;
            height: 38px;
            min-width: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eaf2ff;
            color: #2563eb;
            border-radius: 10px;
            font-size: 17px;
        }


        /* =====================================
           PERMISSION TABLE
        ===================================== */

        .manage-permission-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .manage-permission-table thead th {
            background: #f7f9fc;
            color: #65738a;
            font-size: 10px;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: .4px;
            padding: 12px 14px;
            border-bottom: 1px solid #e9edf3;
            white-space: nowrap;
        }

        .manage-permission-table tbody td {
            padding: 12px 14px;
            font-size: 12px;
            color: #46546a;
            border-bottom: 1px solid #f0f2f6;
            vertical-align: middle;
        }

        .manage-permission-table tbody tr:last-child td {
            border-bottom: none;
        }

        .manage-permission-table tbody tr:hover {
            background: #f8faff;
        }

        .permission-id {
            font-size: 12px;
            font-weight: 700;
            color: #718096;
        }

        .permission-name {
            font-size: 12px;
            font-weight: 750;
            color: #29384e;
        }

        .permission-description {
            font-size: 10px;
            color: #8994a5;
            line-height: 1.5;
        }


        /* =====================================
           PERMISSION STATUS
        ===================================== */

        .permission-status {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 750;
            white-space: nowrap;
        }

        .status-allow {
            background: #e6f7ef;
            color: #15945b;
        }

        .status-deny {
            background: #fff0f0;
            color: #e04444;
        }

        .status-default {
            background: #f1f3f6;
            color: #64748b;
        }


        /* =====================================
           ACTION BUTTONS
        ===================================== */

        .permission-action-form {
            display: inline-block;
            margin: 2px;
        }

        .permission-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            border: none;
            padding: 7px 10px;
            border-radius: 7px;
            font-size: 10px;
            font-weight: 700;
            transition: all .2s ease;
            white-space: nowrap;
        }

        .btn-allow {
            background: #e6f7ef;
            color: #15945b;
        }

        .btn-allow:hover {
            background: #15945b;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .btn-deny {
            background: #fff0f0;
            color: #e04444;
        }

        .btn-deny:hover {
            background: #e04444;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .btn-reset {
            background: #f1f3f6;
            color: #64748b;
        }

        .btn-reset:hover {
            background: #64748b;
            color: #ffffff;
            transform: translateY(-1px);
        }


        /* =====================================
           INFORMATION CARD
        ===================================== */

        .permission-info-card {
            background: #eff6ff;
            border: 1px solid #dbeafe;
            border-radius: 10px;
            padding: 14px 16px;
            color: #475569;
            font-size: 11px;
        }

        .permission-info-title {
            color: #2563eb;
            font-size: 12px;
            font-weight: 750;
            margin-bottom: 8px;
        }

        .permission-info-list {
            margin: 0;
            padding-left: 19px;
        }

        .permission-info-list li {
            margin-bottom: 5px;
        }

        .permission-info-list li:last-child {
            margin-bottom: 0;
        }


        /* =====================================
           EMPTY STATE
        ===================================== */

        .manage-empty-state {
            text-align: center;
            padding: 35px 15px;
        }

        .manage-empty-icon {
            width: 55px;
            height: 55px;
            margin: 0 auto 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #edf3ff;
            color: #2563eb;
            border-radius: 15px;
            font-size: 24px;
        }

        .manage-empty-state h5 {
            font-size: 15px;
            font-weight: 700;
            color: #344256;
        }

        .manage-empty-state p {
            color: #8994a5;
            font-size: 12px;
        }


        /* =====================================
           RESPONSIVE
        ===================================== */

        @media (max-width: 576px) {
            .manage-page-header h2 {
                font-size: 17px;
            }

            .manage-page-header p {
                font-size: 10px;
            }

            .back-users-btn {
                padding: 7px 9px;
                font-size: 10px;
            }

            .profile-top {
                padding: 13px;
            }

            .profile-body {
                padding: 12px;
            }

            .profile-avatar {
                width: 43px;
                height: 43px;
                min-width: 43px;
                font-size: 18px;
            }

            .profile-user-name {
                font-size: 14px;
            }

            .manage-stats .stat-card {
                padding: 8px;
            }

            .manage-stats .stat-icon {
                width: 29px;
                height: 29px;
                min-width: 29px;
                font-size: 13px;
            }

            .manage-stats .stat-label {
                font-size: 9px;
            }

            .manage-stats .stat-number {
                font-size: 18px;
            }

            .manage-stats .stat-badge {
                display: none;
            }

            .manage-table-header {
                padding: 12px;
            }

            .manage-permission-table thead th,
            .manage-permission-table tbody td {
                padding: 10px;
            }

            .permission-action-btn {
                padding: 6px 8px;
                font-size: 9px;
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

            <div class="manage-page-header d-flex justify-content-between align-items-center flex-wrap gap-2">

                <div>

                    <h2 class="mb-1">

                        <i class="bi bi-shield-lock-fill text-primary me-2"></i>

                        Manage User Permissions

                    </h2>

                    <p class="mb-0">

                        Control individual access permissions for this user.

                    </p>

                </div>


                <a href="<?php echo $baseUrl; ?>/admin/permissions/index.php" class="back-users-btn">

                    <i class="bi bi-arrow-left me-1"></i>

                    Back to Users

                </a>

            </div>


            <!-- =====================================
                 SUCCESS MESSAGE
            ====================================== -->

            <?php if (($_GET["status"] ?? "") === "success"): ?>

                <div class="alert alert-success alert-dismissible fade show py-2 mb-3">

                    <i class="bi bi-check-circle-fill me-2"></i>

                    <strong>Success!</strong>

                    Permission updated successfully.

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

                </div>

            <?php endif; ?>


            <!-- =====================================
                 USER PROFILE CARD
            ====================================== -->

            <div class="manage-profile-card mb-3">


                <!-- PROFILE HEADER -->

                <div class="profile-top">

                    <div class="d-flex align-items-center gap-3">

                        <div class="profile-avatar">

                            <?php

                            echo htmlspecialchars(
                                strtoupper(substr($targetName, 0, 1))
                            );

                            ?>

                        </div>


                        <div>

                            <h5 class="profile-user-name mb-1">

                                <?php echo htmlspecialchars($targetName); ?>

                            </h5>

                            <span class="profile-user-id">

                                <i class="bi bi-person-badge me-1"></i>

                                User ID: <?php echo (int) $targetUserId; ?>

                            </span>

                        </div>


                        <div class="ms-auto">

                            <?php if ($targetRole === "Staff"): ?>

                                <span class="profile-role profile-role-staff">

                                    <i class="bi bi-person-workspace me-1"></i>

                                    Staff User

                                </span>

                            <?php else: ?>

                                <span class="profile-role profile-role-viewer">

                                    <i class="bi bi-eye-fill me-1"></i>

                                    Viewer User

                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <!-- PROFILE INFORMATION -->

                <div class="profile-body">

                    <div class="row g-2">


                        <!-- USER NAME -->

                        <div class="col-md-4">

                            <div class="profile-info-box">

                                <div class="profile-label">

                                    <i class="bi bi-person me-1"></i>

                                    USER NAME

                                </div>

                                <div class="profile-value">

                                    <?php echo htmlspecialchars($targetName); ?>

                                </div>

                            </div>

                        </div>


                        <!-- EMAIL -->

                        <div class="col-md-4">

                            <div class="profile-info-box">

                                <div class="profile-label">

                                    <i class="bi bi-envelope me-1"></i>

                                    EMAIL ADDRESS

                                </div>

                                <div class="profile-value">

                                    <?php echo htmlspecialchars($targetEmail); ?>

                                </div>

                            </div>

                        </div>


                        <!-- ROLE -->

                        <div class="col-md-4">

                            <div class="profile-info-box">

                                <div class="profile-label">

                                    <i class="bi bi-shield-check me-1"></i>

                                    ASSIGNED ROLE

                                </div>

                                <div class="profile-value">

                                    <?php echo htmlspecialchars($targetRole); ?>

                                </div>

                            </div>

                        </div>


                    </div>

                </div>

            </div>


            <!-- =====================================
                 STATISTICS CARDS
            ====================================== -->

            <div class="row g-2 mb-3 manage-stats">


                <!-- TOTAL PERMISSIONS -->

                <div class="col-xl-3 col-md-3 col-6">

                    <div class="stat-card stat-blue">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">

                                <div class="stat-icon icon-blue">

                                    <i class="bi bi-shield-lock-fill"></i>

                                </div>

                                <div>

                                    <div class="stat-label">
                                        Total Permissions
                                    </div>

                                    <div class="stat-number">
                                        <?php echo $totalPermissions; ?>
                                    </div>

                                </div>

                            </div>

                            <span class="stat-badge badge-blue">
                                All
                            </span>

                        </div>

                    </div>

                </div>


                <!-- ALLOWED -->

                <div class="col-xl-3 col-md-3 col-6">

                    <div class="stat-card stat-green">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">

                                <div class="stat-icon icon-green">

                                    <i class="bi bi-check-circle-fill"></i>

                                </div>

                                <div>

                                    <div class="stat-label">
                                        Allowed
                                    </div>

                                    <div class="stat-number">
                                        <?php echo $allowedCount; ?>
                                    </div>

                                </div>

                            </div>

                            <span class="stat-badge badge-green">
                                Allow
                            </span>

                        </div>

                    </div>

                </div>


                <!-- DENIED -->

                <div class="col-xl-3 col-md-3 col-6">

                    <div class="stat-card stat-red">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">

                                <div class="stat-icon icon-red">

                                    <i class="bi bi-x-circle-fill"></i>

                                </div>

                                <div>

                                    <div class="stat-label">
                                        Denied
                                    </div>

                                    <div class="stat-number">
                                        <?php echo $deniedCount; ?>
                                    </div>

                                </div>

                            </div>

                            <span class="stat-badge badge-red">
                                Deny
                            </span>

                        </div>

                    </div>

                </div>


                <!-- DEFAULT -->

                <div class="col-xl-3 col-md-3 col-6">

                    <div class="stat-card stat-gray">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">

                                <div class="stat-icon icon-gray">

                                    <i class="bi bi-arrow-repeat"></i>

                                </div>

                                <div>

                                    <div class="stat-label">
                                        Role Default
                                    </div>

                                    <div class="stat-number">
                                        <?php echo $defaultCount; ?>
                                    </div>

                                </div>

                            </div>

                            <span class="stat-badge badge-gray">
                                Default
                            </span>

                        </div>

                    </div>

                </div>


            </div>


            <!-- =====================================
                 PERMISSIONS TABLE
            ====================================== -->

            <div class="manage-permission-card">


                <!-- TABLE HEADER -->

                <div class="manage-table-header">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                        <div class="d-flex align-items-center gap-3">

                            <div class="manage-table-icon">

                                <i class="bi bi-list-check"></i>

                            </div>

                            <div>

                                <h5 class="mb-1">

                                    Available Permissions

                                </h5>

                                <small>

                                    Manage individual permission overrides for this user.

                                </small>

                            </div>

                        </div>


                        <span class="permission-count-badge">

                            <i class="bi bi-key-fill me-1"></i>

                            <?php echo $totalPermissions; ?> Permissions

                        </span>

                    </div>

                </div>


                <!-- TABLE BODY -->

                <div class="card-body p-0">

                    <div class="table-responsive">

                        <table class="table manage-permission-table mb-0">


                            <!-- TABLE HEAD -->

                            <thead>

                                <tr>

                                    <th width="65">ID</th>

                                    <th>Permission Details</th>

                                    <th>User Override</th>

                                    <th class="text-center">Actions</th>

                                </tr>

                            </thead>


                            <!-- TABLE DATA -->

                            <tbody>

                                <?php if (!empty($permissions)): ?>

                                    <?php foreach ($permissions as $permission): ?>

                                        <tr>


                                            <!-- PERMISSION ID -->

                                            <td>

                                                <span class="permission-id">

                                        <?php echo (int) $permission["id"]; ?>

                                                </span>

                                            </td>


                                            <!-- PERMISSION DETAILS -->

                                            <td>

                                                <div class="permission-name">

                                                    <i class="bi bi-key-fill text-primary me-1"></i>

                                        <?php

                                        echo htmlspecialchars($permission["name"]);
                                        ?>

                                                </div>

                                                <div class="permission-description mt-1">

                                                    <i class="bi bi-info-circle me-1"></i>

                                        <?php

                                        echo htmlspecialchars($permission["description"] ?? "");
                                        ?>

                                                </div>

                                            </td>


                                            <!-- USER OVERRIDE -->

                                            <td>

                                        <?php if ($permission["effect"] === "allow"): ?>

                                            <span class="permission-status status-allow">

                                                <i class="bi bi-check-circle-fill"></i>

                                                ALLOW

                                            </span>

                                        <?php elseif ($permission["effect"] === "deny"): ?>

                                            <span class="permission-status status-deny">

                                                <i class="bi bi-x-circle-fill"></i>

                                                DENY

                                            </span>

                                        <?php else: ?>

                                            <span class="permission-status status-default">

                                                <i class="bi bi-arrow-repeat"></i>

                                                ROLE DEFAULT

                                            </span>

                                        <?php endif; ?>

                                            </td>


                                            <!-- ACTION BUTTONS -->

                                            <td class="text-center text-nowrap">

                                        <?php foreach (["allow", "deny", "reset"] as $action): ?>

                                            <form method="POST" class="permission-action-form">

                                                <input type="hidden" name="csrf_token"
                                                    value="<?php echo htmlspecialchars($csrfToken); ?>">

                                                <input type="hidden" name="permission_id"
                                                    value="<?php echo (int) $permission["id"]; ?>">


                                                <button type="submit" name="action" value="<?php echo $action; ?>"
                                                    class="permission-action-btn btn-<?php echo $action; ?>"
                                                    title="<?php echo ucfirst($action); ?> Permission">


                                            <?php if ($action === "allow"): ?>

                                                <i class="bi bi-check-lg"></i>

                                            <?php elseif ($action === "deny"): ?>

                                                <i class="bi bi-x-lg"></i>

                                            <?php else: ?>

                                                <i class="bi bi-arrow-counterclockwise"></i>

                                            <?php endif; ?>


                                            <?php echo ucfirst($action); ?>


                                                </button>

                                            </form>

                                        <?php endforeach; ?>

                                            </td>


                                        </tr>

                                    <?php endforeach; ?>


                                <?php else: ?>


                                    <!-- EMPTY STATE -->

                                    <tr>

                                        <td colspan="4">

                                            <div class="manage-empty-state">

                                                <div class="manage-empty-icon">

                                                    <i class="bi bi-shield-lock"></i>

                                                </div>

                                                <h5>
                                                    No Permissions Found
                                                </h5>

                                                <p class="mb-0">
                                                    No permissions are currently available.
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


            <!-- =====================================
                 INFORMATION SECTION
            ====================================== -->

            <div class="permission-info-card mt-3">

                <div class="permission-info-title">

                    <i class="bi bi-info-circle-fill me-1"></i>

                    How Permission Actions Work

                </div>

                <ul class="permission-info-list">

                    <li>
                        <strong>Allow:</strong>
                        Grants the selected user this permission.
                    </li>

                    <li>
                        <strong>Deny:</strong>
                        Blocks the selected user from using this permission.
                    </li>

                    <li>
                        <strong>Reset:</strong>
                        Removes the individual override and returns to role-based permission.
                    </li>

                </ul>

            </div>


        </div>

    </div>


    <!-- =====================================
         BOOTSTRAP JAVASCRIPT
    ====================================== -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


    <script>
        // SUCCESS MESSAGE AUTO HIDE

        document.addEventListener("DOMContentLoaded", function () {

            const url = new URL(window.location.href);

            if (url.searchParams.has("status")) {

                url.searchParams.delete("status");

                window.history.replaceState(
                    {},
                    document.title,
                    url.toString()
                );

            }

            const alerts = document.querySelectorAll(".alert-success");

            alerts.forEach(function (alert) {

                setTimeout(function () {

                    const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);

                    bsAlert.close();

                }, 3000);

            });

        });
    </script>


</body>

</html>


<?php

// 10. Close Database Connection

mysqli_close($conn);

?>
