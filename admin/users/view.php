<?php

// 1. Required Files
require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";

// 2. Authentication
$user = requireRole($conn, ["Admin"]);

// 3. Permission
requirePermission($conn, $user, "user.view");

// 4. Project URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// 5. Validate User ID
$userId = filter_var(
    $_GET["id"] ?? "",
    FILTER_VALIDATE_INT
);

if (!$userId || $userId <= 0) {
    http_response_code(400);
    exit("Invalid User ID.");
}

// 6. Fetch User Details
$sql = "SELECT
            users.name,
            users.email,
            users.status,
            roles.role_name
        FROM users
        INNER JOIN roles ON users.role_id = roles.id
        WHERE users.id = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    http_response_code(500);
    exit("Database error.");
}

mysqli_stmt_bind_param($stmt, "i", $userId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$userData = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$userData) {

    http_response_code(404);
    exit("User Not Found.");

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Profile</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">

</head>

<body>

    <?php include "../../includes/sidebar.php"; ?>

    <div class="main-content">

        <div class="details-container">

            <!-- Page Heading -->
            <div class="details-heading">

                <div>
                    <h2>User Profile</h2>
                    <p>View complete user information</p>
                </div>

                <a href="<?php echo $baseUrl; ?>/admin/users/index.php" class="btn btn-outline-secondary">
                    ← Back to Users
                </a>

            </div>


            <!-- User Profile Card -->
            <div class="profile-card user-profile-card">

                <!-- Profile Header -->
                <div class="profile-header">

                    <div class="user-profile-placeholder">

                        <?php echo strtoupper(substr($userData["name"], 0, 1)); ?>

                    </div>

                    <h3>
                        <?php echo htmlspecialchars($userData["name"]); ?>
                    </h3>

                    <p class="profile-email">
                        <?php echo htmlspecialchars($userData["email"]); ?>
                    </p>

                    <span class="role-badge">
                        <?php echo htmlspecialchars($userData["role_name"]); ?>
                    </span>

                </div>


                <!-- User Information -->
                <div class="details-section">

                    <h5 class="section-title">
                        <span>👤</span> User Information
                    </h5>

                    <div class="details-grid">

                        <div class="detail-item">

                            <label>Full Name</label>

                            <p>
                                <?php echo htmlspecialchars($userData["name"]); ?>
                            </p>

                        </div>

                        <div class="detail-item">

                            <label>Email Address</label>

                            <p>
                                <?php echo htmlspecialchars($userData["email"]); ?>
                            </p>

                        </div>

                        <div class="detail-item">

                            <label>User Role</label>

                            <p>
                                <?php echo htmlspecialchars($userData["role_name"]); ?>
                            </p>

                        </div>

                        <div class="detail-item">

                            <label>Account Status</label>

                            <?php if ($userData["status"] === "Active"): ?>

                                <span class="status-badge active">
                                    Active
                                </span>

                            <?php else: ?>

                                <span class="status-badge inactive">
                                    Inactive
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <!-- Action Buttons -->
                <div class="profile-actions">

                    <?php if (hasPermission($conn, $user, "user.update")): ?>

                        <a href="<?php echo $baseUrl; ?>/admin/users/edit.php?id=<?php echo (int) $userId; ?>"
                            class="btn btn-warning">
                            Edit User
                        </a>

                    <?php endif; ?>

                    <a href="<?php echo $baseUrl; ?>/admin/users/index.php" class="btn btn-secondary">
                        Back to Users
                    </a>

                </div>

            </div>

        </div>

    </div>

</body>

</html>

<?php

mysqli_free_result($result);
mysqli_close($conn);

?>