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
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.6/css/dataTables.bootstrap5.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">

    <!-- Permission Page CSS -->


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

    <!-- SIDEBAR -->
    <?php include "../../includes/sidebar.php"; ?>


    <div class="main-content">

        <!-- HEADER -->
        <?php

        require_once __DIR__ . "/../../includes/header.php";
        ?>

        <div class="container-fluid">
            <div class="user-page">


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
                                    <h5 class="mb-1">Staff & Viewer Users</h5>
                                    <small>Select a user to manage individual permissions.</small>
                                </div>

                            </div>

                            <span class="permission-count-badge">
                                <i class="bi bi-person-check-fill me-1"></i>
                                <?php echo $totalUsers; ?> Users
                            </span>

                        </div>

                    </div>

                    <!-- TABLE FILTERS -->
                    <div class="student-table-filters">

                        <!-- SEARCH -->
                        <div class="filter-search">
                            <i class="bi bi-search"></i>
                            <input type="text" id="permissionSearch" class="form-control" placeholder="Search user...">
                        </div>

                        <!-- ROLE FILTER -->
                        <select id="permissionRoleFilter" class="form-select">
                            <option value="">All Roles</option>
                        </select>

                        <!-- RESET -->
                        <button type="button" id="resetPermissionFilters" class="btn btn-light">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>
                            Reset
                        </button>

                    </div>

                    <!-- TABLE BODY -->
                    <div class="card-body p-0">

                        <div class="table-responsive">

                            <table id="permissionUsersTable" class="table permission-table align-middle mb-0">

                                <thead>
                                    <tr>
                                        <th width="65">ID</th>
                                        <th>User Details</th>
                                        <th>Email Address</th>
                                        <th>Role</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>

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
                                            <?php echo htmlspecialchars($row["name"]); ?>
                                                            </div>

                                                        </div>

                                                    </div>

                                                </td>

                                                <!-- EMAIL -->
                                                <td>

                                                    <div class="permission-email">

                                                        <i class="bi bi-envelope me-1"></i>

                                            <?php echo htmlspecialchars($row["email"]); ?>

                                                    </div>

                                                </td>

                                                <!-- ROLE -->
                                                <td
                                                    data-search="<?php echo htmlspecialchars($row['role_name'], ENT_QUOTES, 'UTF-8'); ?>">

                                                    <span class="role-badge <?php echo $roleClass; ?>">

                                                        <i class="bi bi-shield-check me-1"></i>

                                            <?php echo htmlspecialchars($row["role_name"]); ?>

                                                    </span>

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

                                    endif;

                                    ?>

                                </tbody>

                            </table>

                        </div>

                    </div>

                </div>


            </div>
        </div>

    </div>


    <!-- Bootstrap JS -->

    <!-- 1. jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- 2. Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- 3. DataTables -->
    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.min.js"></script>

    <!-- 4. DataTables Bootstrap Integration -->
    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.bootstrap5.min.js"></script>

    <!-- 5. Custom JS -->
    <script src="<?php echo $baseUrl; ?>/assets/js/script.js"></script>

    <!-- 6. Permission Table JS -->
    <script>
        // तुझा पूर्ण DataTables JavaScript code इथे ठेव
    </script>



    <script>
        document.addEventListener("DOMContentLoaded", function () {

            const tableElement = document.querySelector("#permissionUsersTable");

            if (!tableElement) {
                console.error("Permission Table not found!");
                return;
            }

            if (typeof DataTable === "undefined") {
                console.error("DataTables library is not loaded!");
                return;
            }

            // INITIALIZE DATATABLE
            const permissionTable = new DataTable("#permissionUsersTable", {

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
                        targets: [4],
                        orderable: false,
                        searchable: false
                    }
                ],

                language: {
                    lengthMenu: "Show _MENU_ users",
                    info: "Showing _START_ to _END_ of _TOTAL_ users",
                    infoEmpty: "Showing 0 to 0 of 0 users",
                    zeroRecords: "No matching users found",
                    emptyTable: "No Staff or Viewer users available"
                }

            });


            // SEARCH FUNCTIONALITY
            const searchInput = document.getElementById("permissionSearch");

            searchInput.addEventListener("input", function () {

                permissionTable.search(this.value).draw();

            });


            // AUTOMATIC ROLE FILTER
            const roleFilter = document.getElementById("permissionRoleFilter");

            const roles = permissionTable
                .column(3)
                .nodes()
                .toArray()
                .map(cell => cell.textContent.replace(/\s+/g, " ").trim())
                .filter(Boolean);

            const uniqueRoles = [...new Set(roles)].sort();

            uniqueRoles.forEach(role => {
                roleFilter.add(new Option(role, role));
            });

            // ROLE FILTER
            roleFilter.addEventListener("change", function () {

                const value = this.value;

                permissionTable
                    .column(3)
                    .search(
                        value ? "^" + DataTable.util.escapeRegex(value) + "$" : "",
                        { regex: true }
                    )
                    .draw();

            });


            // RESET FILTERS
            document.getElementById("resetPermissionFilters")
                .addEventListener("click", function () {

                    searchInput.value = "";

                    roleFilter.value = "";

                    permissionTable.search("");

                    permissionTable.columns().search("");

                    permissionTable.draw();

                });

        });
    </script>


</body>

</html>


<?php

// 8. Close Resources

mysqli_free_result($result);

mysqli_close($conn);

?>
