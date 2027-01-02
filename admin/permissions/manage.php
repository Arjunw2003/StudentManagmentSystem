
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

// 4. Project URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// 5. Get Selected User ID
$selectedUserId = filter_input(INPUT_GET, "user_id", FILTER_VALIDATE_INT);

if (!$selectedUserId || $selectedUserId <= 0) {
    http_response_code(400);
    exit("Invalid User ID.");
}

// 6. Fetch Selected User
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
// 7. HANDLE PERMISSION ACTIONS
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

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

    // Allow / Deny
    if ($action === "allow" || $action === "deny") {

        $sql = "
            INSERT INTO user_permissions
                (user_id, permission_id, effect)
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
            WHERE user_id = ?
            AND permission_id = ?
        ";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $selectedUserId,
            $permissionId
        );
    }

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        http_response_code(500);
        exit("Failed to update permission.");
    }

    mysqli_stmt_close($stmt);

    header(
        "Location: manage.php?user_id=" .
            $selectedUserId .
            "&status=success"
    );

    exit;
}


// =====================================
// 8. FETCH ALL PERMISSIONS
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
// 9. CSRF TOKEN
// =====================================

$csrfToken = generateCSRFToken();


// =====================================
// 10. PERMISSION STATISTICS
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

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.6/css/dataTables.bootstrap5.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">

    <style>
        .stat-card {
            position: relative;
        }

        .stat-card .stat-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            left: auto;
            z-index: 2;
        }
    </style>
</head>

<body>

    <?php include "../../includes/sidebar.php"; ?>

    <div class="main-content">

        <!-- HEADER -->
        <?php

        require_once __DIR__ . "/../../includes/header.php";
        ?>

        <div class="container-fluid">

            <!-- PAGE HEADER -->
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


            <!-- SUCCESS MESSAGE -->
            <?php if (($_GET["status"] ?? "") === "success"): ?>

                <div class="alert alert-success alert-dismissible fade show py-2 mb-3">

                    <i class="bi bi-check-circle-fill me-2"></i>
                    <strong>Success!</strong>
                    Permission updated successfully.

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

                </div>

            <?php endif; ?>


            <!-- USER PROFILE CARD -->
            <div class="manage-profile-card mb-3">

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


                <div class="profile-body">

                    <div class="row g-2">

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


            <!-- STATISTICS -->
            <div class="row g-2 mb-3 manage-stats">

                <div class="col-xl-3 col-md-3 col-6">

                    <div class="stat-card stat-blue">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-2">

                                <div class="stat-icon icon-blue">
                                    <i class="bi bi-shield-lock-fill"></i>
                                </div>

                                <div>
                                    <div class="stat-label">Total Permissions</div>
                                    <div class="stat-number">
                                        <?php echo $totalPermissions; ?>
                                    </div>
                                </div>

                            </div>

                            <span class="stat-badge badge-blue">All</span>

                        </div>

                    </div>

                </div>


                <div class="col-xl-3 col-md-3 col-6">

                    <div class="stat-card stat-green">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-2">

                                <div class="stat-icon icon-green">
                                    <i class="bi bi-check-circle-fill"></i>
                                </div>

                                <div>
                                    <div class="stat-label">Allowed</div>
                                    <div class="stat-number">
                                        <?php echo $allowedCount; ?>
                                    </div>
                                </div>

                            </div>

                            <span class="stat-badge badge-green">Allow</span>

                        </div>

                    </div>

                </div>


                <div class="col-xl-3 col-md-3 col-6">

                    <div class="stat-card stat-red">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-2">

                                <div class="stat-icon icon-red">
                                    <i class="bi bi-x-circle-fill"></i>
                                </div>

                                <div>
                                    <div class="stat-label">Denied</div>
                                    <div class="stat-number">
                                        <?php echo $deniedCount; ?>
                                    </div>
                                </div>

                            </div>

                            <span class="stat-badge badge-red">Deny</span>

                        </div>

                    </div>

                </div>


                <div class="col-xl-3 col-md-3 col-6">

                    <div class="stat-card stat-gray">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-2">

                                <div class="stat-icon icon-gray">
                                    <i class="bi bi-arrow-repeat"></i>
                                </div>

                                <div>
                                    <div class="stat-label">Role Default</div>
                                    <div class="stat-number">
                                        <?php echo $defaultCount; ?>
                                    </div>
                                </div>

                            </div>

                            <span class="stat-badge badge-gray">Default</span>

                        </div>

                    </div>

                </div>

            </div>


            <!-- PERMISSION TABLE CARD -->
            <div class="manage-permission-card">

                <!-- TABLE HEADER -->
                <div class="manage-table-header">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                        <div class="d-flex align-items-center gap-2">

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


                <!-- SEARCH AND FILTER -->
                <div class="manage-table-filters">

                    <div class="manage-search-box">

                        <i class="bi bi-search"></i>

                        <input type="text" id="permissionSearch" class="form-control"
                            placeholder="Search permissions...">

                    </div>


                    <select id="permissionStatusFilter" class="form-select">

                        <option value="">All Status</option>
                        <option value="ALLOW">Allow</option>
                        <option value="DENY">Deny</option>
                        <option value="ROLE DEFAULT">Role Default</option>

                    </select>


                    <button type="button" id="resetPermissionFilters" class="btn btn-light">

                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset

                    </button>

                </div>


                <!-- TABLE -->
                <div class="card-body p-0">

                    <div class="table-responsive">

                        <table id="managePermissionTable" class="table manage-permission-table mb-0">

                            <thead>

                                <tr>

                                    <th width="65">ID</th>

                                    <th>Permission Details</th>

                                    <th>User Override</th>

                                    <th class="text-center">Actions</th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php if (!empty($permissions)): ?>

                                    <?php foreach ($permissions as $permission): ?>

                                        <tr>

                                            <!-- ID -->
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
                                        echo htmlspecialchars(
                                            $permission["description"] ?? ""
                                        );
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

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>


            <!-- INFORMATION SECTION -->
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
     JAVASCRIPT LIBRARIES
===================================== -->

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.min.js"></script>

    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.bootstrap5.min.js"></script>

    <script src="<?php echo $baseUrl; ?>/assets/js/script.js"></script>


    <!-- =====================================
     DATATABLE INITIALIZATION
===================================== -->

    <script>
        document.addEventListener("DOMContentLoaded", function () {

            const tableElement = document.querySelector("#managePermissionTable");

            if (!tableElement) {
                console.error("Permission table not found!");
                return;
            }

            if (typeof DataTable === "undefined") {
                console.error("DataTables library is not loaded!");
                return;
            }

            // =====================================
            // CUSTOM STATUS FILTER
            // =====================================

            let selectedStatus = "";

            DataTable.ext.search.push(function (settings, data, dataIndex) {

                // Apply filter only to this table
                if (settings.nTable.id !== "managePermissionTable") {
                    return true;
                }

                // Show all records
                if (selectedStatus === "") {
                    return true;
                }

                const row = settings.aoData[dataIndex].nTr;

                if (!row || !row.cells[2]) {
                    return false;
                }

                const statusText = row.cells[2].textContent
                    .trim()
                    .replace(/\s+/g, " ")
                    .toUpperCase();

                return statusText === selectedStatus;

            });


            // =====================================
            // DATATABLE INITIALIZATION
            // =====================================

            const permissionTable = new DataTable("#managePermissionTable", {

                pageLength: 5,

                lengthMenu: [5, 10, 25, 50],

                searching: true,

                ordering: true,

                paging: true,

                info: true,

                autoWidth: false,

                order: [],

                layout: {
                    topStart: "pageLength",
                    topEnd: null,
                    bottomStart: "info",
                    bottomEnd: "paging"
                },

                columnDefs: [
                    {
                        targets: [3],
                        orderable: false,
                        searchable: false
                    }
                ],

                language: {
                    lengthMenu: "Show _MENU_ permissions",
                    info: "Showing _START_ to _END_ of _TOTAL_ permissions",
                    infoEmpty: "Showing 0 to 0 of 0 permissions",
                    zeroRecords: "No matching permissions found",
                    emptyTable: "No permissions available",

                    paginate: {
                        first: "«",
                        previous: "‹",
                        next: "›",
                        last: "»"
                    }
                }

            });


            // =====================================
            // SEARCH FUNCTIONALITY
            // =====================================

            const searchInput = document.getElementById("permissionSearch");

            searchInput.addEventListener("input", function () {

                permissionTable.search(this.value).draw();

            });


            // =====================================
            // STATUS FILTER
            // =====================================

            const statusFilter = document.getElementById("permissionStatusFilter");

            statusFilter.addEventListener("change", function () {

                selectedStatus = this.value.toUpperCase();

                permissionTable.draw();

            });


            // =====================================
            // RESET FILTERS
            // =====================================

            document.getElementById("resetPermissionFilters")
                .addEventListener("click", function () {

                    searchInput.value = "";

                    statusFilter.value = "";

                    selectedStatus = "";

                    permissionTable.search("");

                    permissionTable.columns().search("");

                    permissionTable.draw();

                });


            // =====================================
            // SUCCESS MESSAGE AUTO HIDE
            // =====================================

            const alerts = document.querySelectorAll(".alert-success");

            alerts.forEach(function (alert) {

                setTimeout(function () {

                    const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);

                    bsAlert.close();

                }, 3000);

            });


            // =====================================
            // REMOVE SUCCESS PARAMETER FROM URL
            // =====================================

            const url = new URL(window.location.href);

            if (url.searchParams.has("status")) {

                url.searchParams.delete("status");

                window.history.replaceState(
                    {},
                    document.title,
                    url.toString()
                );

            }

        });
    </script>

</body>
</html>

<?php

// Close Database Connection
mysqli_close($conn);

?>
