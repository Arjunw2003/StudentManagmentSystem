
<?php

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../functions/auth_functions.php";
require_once __DIR__ . "/../../functions/permission_functions.php";
require_once __DIR__ . "/../../core/CSRF.php";

// Admin Authentication
$user = requireRole($conn, ["Admin"]);

// Permission Check
requirePermission($conn, $user, "user.view");

$baseUrl = "/InternshipTask/StudentManagementSystem";

// Fetch Users
$sql = "SELECT
            users.id,
            users.name,
            users.email,
            users.status,
            users.created_at,
            roles.role_name
        FROM users
        INNER JOIN roles ON users.role_id = roles.id
        WHERE roles.role_name != 'Admin'
        ORDER BY users.id ASC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("User Query Failed");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Management</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">

</head>

<body>

    <?php include __DIR__ . "/../../includes/sidebar.php"; ?>

    <div class="main-content">

        <div class="container-fluid">

            <!-- PAGE HEADER -->

            <div class="d-flex justify-content-between align-items-center mb-4">

                <h2>User Management</h2>

                <?php if (hasPermission($conn, $user, "user.create")): ?>

                    <button type="button"
                            class="btn btn-primary"
                            onclick="openStudentFormModal('user',userId)">

                        <i class="bi bi-person-plus"></i>
                        Add User

                    </button>

                <?php endif; ?>

            </div>


            <!-- SUCCESS MESSAGES -->

            <?php if (isset($_GET["created"])): ?>

                <div class="alert alert-success alert-dismissible fade show">
                    User created successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

            <?php endif; ?>


            <?php if (isset($_GET["updated"])): ?>

                <div class="alert alert-success alert-dismissible fade show">
                    User updated successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

            <?php endif; ?>


            <?php if (isset($_GET["inactive"])): ?>

                <div class="alert alert-success alert-dismissible fade show">
                    User status changed to Inactive successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

            <?php endif; ?>


            <?php if (isset($_GET["active"])): ?>

                <div class="alert alert-success alert-dismissible fade show">
                    User status changed to Active successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

            <?php endif; ?>


            <?php if (isset($_GET["deleted"])): ?>

                <div class="alert alert-success alert-dismissible fade show">
                    User deleted successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

            <?php endif; ?>


            <!-- USER TABLE -->

            <div class="card shadow-sm">

                <div class="card-header">

                    <h5 class="mb-0">All Users</h5>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover align-middle">

                            <thead class="table-dark">

                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Created At</th>
                                    <th>Action</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php

                                $srNo = 1;

                                if (mysqli_num_rows($result) > 0):

                                    while ($row = mysqli_fetch_assoc($result)):

                                ?>

                                        <tr>

                                            <td>
                                                <?php echo $srNo++; ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row["name"]); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row["email"]); ?>
                                            </td>

                                            <td>
                                                <span class="badge bg-primary">
                                                    <?php echo htmlspecialchars($row["role_name"]); ?>
                                                </span>
                                            </td>

                                            <td>

                                                <?php if ($row["status"] === "Active"): ?>

                                                    <span class="badge bg-success">Active</span>

                                                <?php else: ?>

                                                    <span class="badge bg-danger">Inactive</span>

                                                <?php endif; ?>

                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row["created_at"]); ?>
                                            </td>

                                            <td>

                                                <!-- VIEW -->

                                                <button type="button"
                                                        class="btn btn-info btn-sm mb-1"
                                                        onclick="viewUser(<?php echo (int) $row['id']; ?>)">

                                                    <i class="bi bi-eye"></i>
                                                    View

                                                </button>


                                                <!-- EDIT -->

                                                <?php if (hasPermission($conn, $user, "user.update")): ?>

                                                    <button type="button"
                                                            class="btn btn-warning btn-sm mb-1"
                                                            onclick="openStudentFormModal('user', <?php echo (int) $row['id']; ?>)">

                                                        <i class="bi bi-pencil-square"></i>
                                                        Edit

                                                    </button>

                                                <?php endif; ?>


                                                <!-- DELETE -->

                                                <?php if (hasPermission($conn, $user, "user.delete")): ?>

                                                    <?php if ((int) $row["id"] !== (int) $user["id"]): ?>

                                                        <form action="<?php echo $baseUrl; ?>/admin/users/delete.php"
                                                              method="POST"
                                                              style="display:inline;"
                                                              onsubmit="return confirm('Are you sure you want to delete this user?');">

                                                            <input type="hidden"
                                                                   name="user_id"
                                                                   value="<?php echo (int) $row['id']; ?>">

                                                            <input type="hidden"
                                                                   name="csrf_token"
                                                                   value="<?php echo htmlspecialchars(generateCSRFToken()); ?>">

                                                            <button type="submit"
                                                                    class="btn btn-danger btn-sm mb-1">

                                                                <i class="bi bi-trash"></i>
                                                                Delete

                                                            </button>

                                                        </form>

                                                    <?php else: ?>

                                                        <span class="text-muted small">
                                                            Your Account
                                                        </span>

                                                    <?php endif; ?>

                                                <?php endif; ?>

                                            </td>

                                        </tr>

                                    <?php

                                    endwhile;

                                else:

                                    ?>

                                    <tr>

                                        <td colspan="7" class="text-center text-muted">
                                            No Users Found.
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


    <!-- REUSABLE STUDENT FORM MODAL -->

    <?php include __DIR__ . "/../../includes/student_form_modal.php"; ?>


    <!-- USER VIEW MODAL -->

    <div class="modal fade" id="userViewModal" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">User Profile</h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body" id="userModalBody">

                    <div class="text-center p-4">
                        Loading user details...
                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- JAVASCRIPT -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Student Modal JS -->
    <script src="<?php echo $baseUrl; ?>/assets/js/modal.js"></script>


    <script>

        // VIEW USER

        function viewUser(userId) {

            const modalElement = document.getElementById("userViewModal");

            const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

            const modalBody = document.getElementById("userModalBody");

            modalBody.innerHTML = `
                <div class="text-center p-4">
                    Loading user details...
                </div>
            `;

            modal.show();

            fetch("view.php?id=" + encodeURIComponent(userId), {
                method: "GET",
                credentials: "same-origin"
            })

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
                        Failed to load user details.
                    </div>
                `;

            });

        }


        // SUCCESS MESSAGE AUTO HIDE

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

            const alerts = document.querySelectorAll(".alert-success");

            alerts.forEach(function (alert) {

                setTimeout(function () {

                    bootstrap.Alert.getOrCreateInstance(alert).close();

                }, 3000);

            });

        });

    </script>

</body>

</html>

<?php

mysqli_free_result($result);

mysqli_close($conn);

?>
