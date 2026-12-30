<?php

require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";

// 1. Authentication
$user = requireRole($conn, ["Admin"]);

// 2. Permission
requirePermission($conn, $user, "user.view");

// 3. Validate User ID
$userId = filter_var(
    $_GET["id"] ?? "",
    FILTER_VALIDATE_INT
);

if (!$userId || $userId <= 0) {
    http_response_code(400);
    exit("Invalid User ID.");
}

// 4. Fetch User Details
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

<!-- User Profile Content -->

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
            👤 User Information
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

            <a href="<?php echo $baseUrl = '/InternshipTask/StudentManagementSystem'; ?>/admin/users/create.php?id=<?php echo (int) $userId; ?>"
                class="btn btn-warning">
                Edit User
            </a>

        <?php endif; ?>

    </div>

</div>

<?php
mysqli_close($conn);
?>