
<?php

// 1. Database and Security Files
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../functions/auth_functions.php";
require_once __DIR__ . "/../../functions/permission_functions.php";
require_once __DIR__ . "/../../core/CSRF.php";

// 2. Authentication and Permission
$user = requireRole($conn, ["Admin"]);
requirePermission($conn, $user, "user.view");

// 3. Project URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// 4. Fetch Users
$sql = "
    SELECT
        users.id,
        users.name,
        users.email,
        users.status,
        users.created_at,
        roles.role_name
    FROM users
    INNER JOIN roles ON users.role_id = roles.id
    ORDER BY users.id ASC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("User Query Failed");
}

// 5. User Statistics
$statsQuery = "
    SELECT
        COUNT(*) AS total_users,
        SUM(status = 'Active') AS active_users,
        SUM(status = 'Inactive') AS inactive_users
    FROM users
";

$statsResult = mysqli_query($conn, $statsQuery);

if (!$statsResult) {
    die("User Statistics Query Failed");
}

$stats = mysqli_fetch_assoc($statsResult);

$totalUsers = (int) ($stats["total_users"] ?? 0);
$activeUsers = (int) ($stats["active_users"] ?? 0);
$inactiveUsers = (int) ($stats["inactive_users"] ?? 0);

mysqli_free_result($statsResult);

// 6. CSRF Token
$csrfToken = generateCSRFToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Management</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.6/css/dataTables.bootstrap5.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">


    <style>
        /* ==========================================
       USER FORM MODAL
    ========================================== */

        #userFormModal .user-form-modal-content {
            height: 90vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        #userFormModal .modal-header {
            flex-shrink: 0;
        }

        #userFormModal .user-form-modal-body {
            flex: 1;
            min-height: 0;
            overflow: hidden !important;
        }

        #userFormModal #userFormFrame {
            display: block;
            width: 100%;
            height: 100%;
            border: none;
            overflow: auto;
        }


        /* ==========================================
       USER PAGE LAYOUT
    ========================================== */

        .user-page .stats-row {
            margin-bottom: 20px;
        }

        .user-page .custom-card {
            background: #ffffff;
            border: none;
            border-radius: 12px;
            overflow: hidden;
            margin-top: 20px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
        }

        .user-page .custom-card-header {
            min-height: 55px;
            padding: 12px 16px;
            margin-bottom: 0;
            border-bottom: 1px solid #eeeeee;
        }

        .user-page .custom-card-header h5 {
            font-size: 15px;
            font-weight: 700;
            color: #263445;
            margin: 0;
        }


        /* ==========================================
       USER TABLE
    ========================================== */

        .user-page .table-responsive {
            padding: 0 14px 10px;
            width: 100%;
        }

        .user-page .user-table {
            width: 100%;
            margin-bottom: 0;
            border-collapse: collapse;
            font-size: 13px;
        }

        .user-page .user-table thead th {
            background: #f5f6fa;
            color: #536174;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 13px 12px;
            border-bottom: 1px solid #e9edf2;
            white-space: nowrap;
        }

        .user-page .user-table tbody td {
            padding: 13px 12px;
            height: 58px;
            vertical-align: middle;
            border-bottom: 1px solid #eeeeee;
            color: #536174;
            white-space: nowrap;
        }

        .user-page .user-table tbody tr:last-child td {
            border-bottom: none;
        }

        .user-page .user-table tbody tr:hover {
            background-color: #fafbfe;
        }


        /* ==========================================
       USER DETAILS
    ========================================== */

        .user-page .user-avatar {
            width: 36px;
            height: 36px;
            min-width: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eaf1ff;
            color: #2563eb;
            font-size: 14px;
            font-weight: 700;
        }

        .user-page .user-name,
        .user-page .student-name {
            font-size: 13px;
            font-weight: 700;
            color: #263445;
            margin-bottom: 3px;
        }


        /* ==========================================
       ROLE AND STATUS BADGES
    ========================================== */

        .user-page .role-badge,
        .user-page .status-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 20px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }


        /* ==========================================
       ACTION BUTTONS
    ========================================== */

        .user-page .action-btn {
            width: 31px;
            height: 31px;
            border: none;
            border-radius: 7px;
            margin: 2px;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
        }


        /* ==========================================
       DATATABLES
    ========================================== */

        .user-page .dt-container {
            padding: 10px 14px;
        }

        .user-page .dt-layout-row {
            align-items: center;
            margin: 8px 0;
        }

        .user-page .dt-length,
        .user-page .dt-info {
            font-size: 13px;
            color: #687386;
        }

        .user-page .dt-length select,
        .user-page .dt-container .dt-input {
            width: auto;
            min-width: 65px;
            height: 36px;
            padding: 5px 28px 5px 10px;
            margin: 0 6px;
            font-size: 13px;
            border: 1px solid #dce2eb;
            border-radius: 8px;
            cursor: pointer;
            vertical-align: middle;
        }

        .user-page .dt-length select {
            background-position: right 9px center;
            background-size: 12px;
        }

        .user-page .dt-paging .pagination {
            gap: 0;
            margin-bottom: 0;
        }

        .user-page .dt-paging .page-link {
            padding: 7px 12px;
            font-size: 12px;
            border-radius: 0;
        }

        .user-page .dt-paging .page-item:first-child .page-link {
            border-radius: 7px 0 0 7px;
        }

        .user-page .dt-paging .page-item:last-child .page-link {
            border-radius: 0 7px 7px 0;
        }


        /* ==========================================
       RESPONSIVE DESIGN
    ========================================== */

        @media (max-width: 1100px) {
            .user-page .custom-card-header {
                padding: 12px;
            }

            .user-page .table-responsive {
                padding: 0 10px 8px;
            }
        }

        @media (max-width: 768px) {
            .user-page .stats-row {
                margin-bottom: 15px;
            }

            .user-page .custom-card {
                margin-top: 15px;
            }

            .user-page .dt-container {
                padding: 10px;
            }

            .user-page .user-table thead th,
            .user-page .user-table tbody td {
                padding: 11px 10px;
            }
        }

        @media (max-width: 576px) {
            .user-page .custom-card-header {
                align-items: flex-start !important;
            }

            .user-page .custom-card-header h5 {
                font-size: 14px;
            }

            .user-page .dt-layout-row {
                gap: 8px;
            }

            .user-page .dt-info {
                font-size: 11px;
            }
        }
    </style>


</head>

<body>

    <!-- SIDEBAR -->
    <?php include __DIR__ . "/../../includes/sidebar.php"; ?>

    <div class="main-content">

        <div class="container-fluid student-page user-page">
            <!-- ======================================
                 PAGE HEADER
            ====================================== -->

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 user-header">

                <div>

                    <h2 class="page-heading">
                        <i class="bi bi-people-fill me-2 text-primary"></i>
                        User Management
                    </h2>

                    <p class="page-subtitle mb-0">
                        Manage system users, roles and account status.
                    </p>

                </div>

                <?php if (hasPermission($conn, $user, "user.create")): ?>

                    <button type="button" class="btn btn-primary" onclick="openAddUserModal()">

                        <i class="bi bi-person-plus-fill me-1"></i>
                        Add User

                    </button>

                <?php endif; ?>

            </div>


            <!-- ======================================
                 SUCCESS MESSAGES
            ====================================== -->

            <?php

            $messages = [
                "created" => "User created successfully.",
                "updated" => "User updated successfully.",
                "inactive" => "User status changed to Inactive successfully.",
                "active" => "User status changed to Active successfully.",
                "deleted" => "User deleted successfully."
            ];

            foreach ($messages as $key => $message):

                if (isset($_GET[$key])):

                    ?>

                    <div class="alert alert-success alert-dismissible fade show py-2 mb-3">

                        <i class="bi bi-check-circle-fill me-2"></i>

                    <?php echo htmlspecialchars($message); ?>

                        <button type="button" class="btn-close" data-bs-dismiss="alert">
                        </button>

                    </div>

                    <?php

                endif;

            endforeach;

            ?>


            <!-- ======================================
                 STATISTICS CARDS
            ====================================== -->


            <div class="row g-2 mb-3 stats-row">

                <!-- TOTAL USERS -->
                <div class="col-xl-4 col-md-4 col-12">
                    <div class="stat-card stat-blue">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon icon-blue">
                                    <i class="bi bi-people-fill"></i>
                                </div>

                                <div>
                                    <div class="stat-label">Total Users</div>
                                    <div class="stat-number">
                                        <?php echo $totalUsers; ?>
                                    </div>
                                </div>
                            </div>

                            <span class="stat-badge badge-blue">All Accounts</span>

                        </div>
                    </div>
                </div>

                <!-- ACTIVE USERS -->
                <div class="col-xl-4 col-md-4 col-12">
                    <div class="stat-card stat-green">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon icon-green">
                                    <i class="bi bi-person-check-fill"></i>
                                </div>

                                <div>
                                    <div class="stat-label">Active Users</div>
                                    <div class="stat-number">
                                        <?php echo $activeUsers; ?>
                                    </div>
                                </div>
                            </div>

                            <span class="stat-badge badge-green">Active</span>

                        </div>
                    </div>
                </div>

                <!-- INACTIVE USERS -->
                <div class="col-xl-4 col-md-4 col-12">
                    <div class="stat-card stat-red">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon icon-red">
                                    <i class="bi bi-person-x-fill"></i>
                                </div>

                                <div>
                                    <div class="stat-label">Inactive Users</div>
                                    <div class="stat-number">
                                        <?php echo $inactiveUsers; ?>
                                    </div>
                                </div>
                            </div>

                            <span class="stat-badge badge-red">Inactive</span>

                        </div>
                    </div>
                </div>

            </div>



            <!-- ======================================
                 USER RECORDS TABLE
            ====================================== -->


            <!-- ======================================
                    USER RECORDS TABLE
             ====================================== -->


            <div class="custom-card">

                <!-- CARD HEADER -->
                <div class="custom-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">

                    <h5>
                        <i class="bi bi-table text-primary me-2"></i>
                        User List
                    </h5>

                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="bi bi-people me-1"></i>
                        <?php echo mysqli_num_rows($result); ?> Records Found
                    </span>

                </div>

                <!-- TABLE FILTERS -->
                <div class="user-table-filters">

                    <!-- SEARCH -->
                    <div class="filter-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="userSearch" class="form-control" placeholder="Search user...">
                    </div>

                    <!-- ROLE FILTER -->
                    <select id="roleFilter" class="form-select">
                        <option value="">All Roles</option>
                    </select>

                    <!-- STATUS FILTER -->
                    <select id="userStatusFilter" class="form-select">
                        <option value="">All Status</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>

                    <!-- RESET -->
                    <button type="button" id="resetUserFilters" class="btn btn-light">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </button>

                </div>

                <!-- USER TABLE -->
                <div class="table-responsive">

                    <table id="userTable" class="table student-table align-middle">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User Details</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created At</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php

                            $srNo = 1;

                            while ($row = mysqli_fetch_assoc($result)):

                                $roleClass = "role-default";

                                if ($row["role_name"] === "Admin") {
                                    $roleClass = "role-admin";
                                } elseif ($row["role_name"] === "Staff") {
                                    $roleClass = "role-staff";
                                } elseif ($row["role_name"] === "Viewer") {
                                    $roleClass = "role-viewer";
                                }
                                ?>

                                <tr>

                                    <!-- ID -->
                                    <td class="fw-semibold">
                                <?php echo $srNo++; ?>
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

                                                <div class="student-name">
                                <?php echo htmlspecialchars($row["name"]); ?>
                                                </div>

                                                <small class="text-muted">
                                                    ID: <?php echo (int) $row["id"]; ?>
                                                </small>

                                            </div>

                                        </div>

                                    </td>

                                    <!-- EMAIL -->
                                    <td>
                                <?php echo htmlspecialchars($row["email"]); ?>
                                    </td>

                                    <!-- ROLE -->
                                    <td>

                                        <span class="role-badge <?php echo $roleClass; ?>">

                                            <i class="bi bi-shield-check me-1"></i>

                                <?php echo htmlspecialchars($row["role_name"]); ?>

                                        </span>

                                    </td>

                                    <!-- STATUS -->
                                    <td>

                                <?php if ($row["status"] === "Active"): ?>

                                    <span class="status-badge status-active">
                                        <i class="bi bi-check-circle-fill me-1"></i>
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="status-badge status-inactive">
                                        <i class="bi bi-x-circle-fill me-1"></i>
                                        Inactive
                                    </span>

                                <?php endif; ?>

                                    </td>

                                    <!-- CREATED DATE -->
                                    <td>
                                        <i class="bi bi-calendar3 text-muted me-1"></i>

                                <?php echo htmlspecialchars($row["created_at"]); ?>
                                    </td>

                                    <!-- ACTIONS -->
                                    <td class="text-center">

                                        <!-- VIEW -->
                                        <button type="button" class="action-btn action-view" title="View User"
                                            onclick="viewUser(<?php echo (int) $row['id']; ?>)">
                                            <i class="bi bi-eye-fill"></i>
                                        </button>

                                        <!-- EDIT -->
                                <?php if (hasPermission($conn, $user, "user.update")): ?>

                                    <button type="button" class="action-btn action-edit" title="Edit User"
                                        onclick="openEditUserModal(<?php echo (int) $row['id']; ?>)">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>

                                <?php endif; ?>

                                        <!-- DELETE -->
                                <?php if (hasPermission($conn, $user, "user.delete")): ?>

                                    <?php if ((int) $row["id"] !== (int) $user["id"]): ?>

                                        <form action="<?php echo $baseUrl; ?>/admin/users/delete.php" method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Are you sure you want to delete this user?');">

                                            <input type="hidden" name="user_id" value="<?php echo (int) $row['id']; ?>">

                                            <input type="hidden" name="csrf_token"
                                                value="<?php echo htmlspecialchars($csrfToken); ?>">

                                            <button type="submit" class="action-btn action-delete" title="Delete User">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="text-muted small" title="You cannot delete your own account">
                                            <i class="bi bi-person-lock"></i>
                                            Your Account
                                        </span>

                                    <?php endif; ?>

                                <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            </div>



        </div>

    </div>


    <!-- ======================================
         USER VIEW MODAL
    ====================================== -->

    <div class="modal fade" id="userViewModal" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">

                        <i class="bi bi-person-vcard me-2 text-primary"></i>
                        User Profile

                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body" id="userModalBody">

                    <div class="text-center p-4">
                        Loading user details...
                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- ======================================
         USER ADD / EDIT MODAL
    ====================================== -->

    <?php include_once __DIR__ . "/../../includes/user_modal.php"; ?>


    <!-- ======================================
         JAVASCRIPT LIBRARIES
    ====================================== -->

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.min.js"></script>

    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.bootstrap5.min.js"></script>


    <script>
        // ==========================================
        // USER DATATABLE
        // ==========================================

        document.addEventListener("DOMContentLoaded", function () {


            const userTable = new DataTable("#userTable", {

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
                        orderable: false,
                        targets: [6]
                    }
                ],

                language: {
                    lengthMenu: "Show _MENU_ users",
                    info: "Showing _START_ to _END_ of _TOTAL_ users",
                    infoEmpty: "No users available",
                    zeroRecords: "No matching users found",
                    emptyTable: "No user records available"
                }

            });


            // SEARCH
            document.getElementById("userSearch").addEventListener("input", function () {

                userTable.search(this.value).draw();

            });


            // AUTOMATIC ROLE DROPDOWN
            const roleFilter = document.getElementById("roleFilter");

            const roles = userTable
                .column(3)
                .nodes()
                .toArray()
                .map(cell => cell.textContent.trim())
                .filter(role => role !== "");

            const uniqueRoles = [...new Set(roles)].sort();

            uniqueRoles.forEach(role => {

                roleFilter.add(new Option(role, role));

            });


            // ROLE FILTER
            roleFilter.addEventListener("change", function () {

                userTable.column(3).search(this.value, {
                    exact: true
                }).draw();

            });


            // STATUS FILTER
            document.getElementById("userStatusFilter").addEventListener("change", function () {

                userTable.column(4).search(this.value, {
                    exact: true
                }).draw();

            });


            // RESET FILTERS
            document.getElementById("resetUserFilters").addEventListener("click", function () {

                document.getElementById("userSearch").value = "";
                document.getElementById("roleFilter").value = "";
                document.getElementById("userStatusFilter").value = "";

                userTable.search("");
                userTable.columns().search("");

                userTable.draw();

            });


        });


        // ==========================================
        // USER ADD / EDIT MODAL
        // ==========================================

        const userModalElement = document.getElementById("userFormModal");

        const userFrame = document.getElementById("userFormFrame");

        const userModalTitle = document.getElementById("userFormModalTitle");

        const userModal = bootstrap.Modal.getOrCreateInstance(userModalElement);


        function openAddUserModal() {

            userModalTitle.textContent = "Add User";

            userFrame.src =
                "<?php echo $baseUrl; ?>/admin/users/create.php?modal=1";

            userModal.show();

        }


        function openEditUserModal(userId) {

            userModalTitle.textContent = "Edit User";

            userFrame.src =
                "<?php echo $baseUrl; ?>/admin/users/create.php?modal=1&id=" +
                encodeURIComponent(userId);

            userModal.show();

        }


        function closeUserFormModal() {

            userModal.hide();

        }


        // Reset iframe on modal close

        userModalElement.addEventListener("hidden.bs.modal", function () {

            userFrame.src = "about:blank";

        });


        // ==========================================
        // VIEW USER MODAL
        // ==========================================

        function viewUser(userId) {

            const modalElement = document.getElementById("userViewModal");

            const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

            const modalBody = document.getElementById("userModalBody");

            modalBody.innerHTML = `
                <div class="text-center p-4">
                    <div class="spinner-border text-primary mb-3"></div>
                    <p class="text-muted mb-0">Loading user details...</p>
                </div>
            `;

            modal.show();

            fetch(
                "<?php echo $baseUrl; ?>/admin/users/view.php?id=" +
                    encodeURIComponent(userId),
                {
                    method: "GET",
                    credentials: "same-origin"
                }
            )

                .then(response => {

                    if (!response.ok) {
                        throw new Error("Failed to load user.");
                    }

                    return response.text();

                })

                .then(data => {

                    modalBody.innerHTML = data;

                })

                .catch(error => {

                    console.error(error);

                    modalBody.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Failed to load user details.
                    </div>
                `;

                });

        }


        // ==========================================
        // RECEIVE MESSAGE FROM CREATE.PHP
        // ==========================================

        window.addEventListener("message", function (event) {

            if (event.origin !== window.location.origin) {
                return;
            }

            if (!event.data || event.data.type !== "user-saved") {
                return;
            }

            const action = event.data.action;

            const allowedActions = [
                "created",
                "updated",
                "active",
                "inactive"
            ];

            if (!allowedActions.includes(action)) {
                return;
            }

            userModal.hide();

            userFrame.src = "about:blank";

            const url = new URL(window.location.href);

            const successParams = [
                "created",
                "updated",
                "active",
                "inactive",
                "deleted"
            ];

            successParams.forEach(function (param) {
                url.searchParams.delete(param);
            });

            url.searchParams.set(action, "1");

            window.location.href = url.toString();

        });


        // ==========================================
        // SUCCESS MESSAGE HANDLING
        // ==========================================

        document.addEventListener("DOMContentLoaded", function () {

            const url = new URL(window.location.href);

            const successParams = [
                "created",
                "updated",
                "inactive",
                "active",
                "deleted"
            ];

            let parameterFound = false;

            successParams.forEach(function (param) {

                if (url.searchParams.has(param)) {

                    url.searchParams.delete(param);

                    parameterFound = true;

                }

            });

            if (parameterFound) {

                window.history.replaceState(
                    {},
                    document.title,
                    url.toString()
                );

            }


            // Auto hide success messages

            document.querySelectorAll(".alert-success").forEach(function (alert) {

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

// ==========================================
// CLOSE DATABASE RESOURCES
// ==========================================

mysqli_free_result($result);

mysqli_close($conn);

?>
