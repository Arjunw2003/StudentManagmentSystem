<?php

require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";

// Admin Authentication
$user = requireRole($conn, ["Admin"]);

// Permission Check
requirePermission($conn, $user, "permission.manage");

// Fetch Staff and Viewer Users
$sql = "SELECT
            u.id,
            u.name,
            u.email,
            r.role_name
        FROM users u
        INNER JOIN roles r
            ON u.role_id = r.id
        WHERE r.role_name IN ('Staff','viewer')
        ORDER BY u.id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    http_response_code(500);
    exit("Failed to fetch users.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Permission Management</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

    <!-- Sidebar -->
    <?php include "../../includes/sidebar.php"; ?>

    <!-- Main Content -->
    <div class="main-content">

        <h2>Permission Management</h2>

        <p>
            Welcome,
            <?php echo htmlspecialchars($user["name"]); ?>
        </p>

        <hr>

        <h5>Staff and Viewer Users</h5>

        <p class="text-muted">
            Select a user to manage individual permissions.
        </p>

        <div class="table-responsive">

            <table class="table table-bordered table-striped mt-3">

                <thead class="table-dark">

                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>

                                <td>
                                    <?php echo (int) $row["id"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row["name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row["email"]); ?>
                                </td>

                                <td>

                                    <?php if ($row["role_name"] === "Staff"): ?>

                                        <span class="badge bg-primary">
                                            Staff
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-info text-dark">
                                            Viewer
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <a href="manage.php?user_id=<?php echo (int) $row["id"]; ?>" class="btn btn-primary btn-sm">
                                        Manage Permissions
                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="5" class="text-center">
                                No Staff or Viewer users found.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</body>

</html>

<?php
mysqli_free_result($result);
mysqli_close($conn);
?>