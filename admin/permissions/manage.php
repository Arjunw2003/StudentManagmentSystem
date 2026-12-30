<?php

require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";
require_once "../../core/CSRF.php";

// Admin Authentication
$user = requireRole($conn, ["Admin"]);

// Permission Check
requirePermission($conn, $user, "permission.manage");

// Get Selected User ID
$selectedUserId = filter_input(INPUT_GET, "user_id", FILTER_VALIDATE_INT);

if (!$selectedUserId || $selectedUserId <= 0) {
    http_response_code(400);
    exit("Invalid User ID.");
}

// Fetch Selected User
$sql = "SELECT u.id, u.name, u.email, r.role_name
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        WHERE u.id = ?
        AND r.role_name IN ('Staff','viewer')
        LIMIT 1";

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


// Handle Permission Actions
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

    // Verify Permission Exists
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

    if ($action === "allow" || $action === "deny") {

        // Insert or Update User Permission
        $sql = "INSERT INTO user_permissions
                    (user_id, permission_id, effect)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    effect = VALUES(effect)";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "iis",
            $selectedUserId,
            $permissionId,
            $action
        );

    } else {

        // Reset User Permission
        $sql = "DELETE FROM user_permissions
                WHERE user_id = ?
                AND permission_id = ?";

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

    // Redirect after successful action
    header(
        "Location: manage.php?user_id=" . $selectedUserId .
        "&status=success"
    );

    exit();
}


// Fetch All Permissions and Overrides
$sql = "SELECT
            p.id,
            p.permission_name,
            p.description,
            up.effect
        FROM permissions p
        LEFT JOIN user_permissions up
            ON up.permission_id = p.id
            AND up.user_id = ?
        ORDER BY p.id ASC";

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

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage User Permissions</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

    <?php include "../../includes/sidebar.php"; ?>

    <div class="main-content">

        <h2>Manage User Permissions</h2>

        <hr>

        <?php if (isset($_GET["status"]) && $_GET["status"] === "success"): ?>

            <div class="alert alert-success">
                Permission updated successfully!
            </div>

        <?php endif; ?>


        <!-- User Details -->
        <div class="card mb-4">

            <div class="card-body">

                <h5>User Details</h5>

                <p>
                    <strong>Name:</strong>
                    <?php echo htmlspecialchars($targetName); ?>
                </p>

                <p>
                    <strong>Email:</strong>
                    <?php echo htmlspecialchars($targetEmail); ?>
                </p>

                <p>
                    <strong>Role:</strong>
                    <?php echo htmlspecialchars($targetRole); ?>
                </p>

            </div>

        </div>


        <h5>Available Permissions</h5>

        <div class="table-responsive">

            <table class="table table-bordered table-striped">

                <thead class="table-dark">

                    <tr>
                        <th>ID</th>
                        <th>Permission</th>
                        <th>Description</th>
                        <th>User Override</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($permissions as $permission): ?>

                        <tr>

                            <td>
                                <?php echo (int) $permission["id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($permission["name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(
                                    $permission["description"] ?? ""
                                ); ?>
                            </td>

                            <td>

                                <?php if ($permission["effect"] === "allow"): ?>

                                    <span class="badge bg-success">
                                        ALLOW
                                    </span>

                                <?php elseif ($permission["effect"] === "deny"): ?>

                                    <span class="badge bg-danger">
                                        DENY
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-secondary">
                                        ROLE DEFAULT
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <!-- Allow Button -->
                                <form method="POST" class="d-inline">

                                    <input type="hidden" name="csrf_token"
                                        value="<?php echo htmlspecialchars(generateCSRFToken()); ?>">

                                    <input type="hidden" name="permission_id"
                                        value="<?php echo (int) $permission["id"]; ?>">

                                    <button type="submit" name="action" value="allow" class="btn btn-success btn-sm">
                                        Allow
                                    </button>

                                </form>


                                <!-- Deny Button -->
                                <form method="POST" class="d-inline">

                                    <input type="hidden" name="csrf_token"
                                        value="<?php echo htmlspecialchars(generateCSRFToken()); ?>">

                                    <input type="hidden" name="permission_id"
                                        value="<?php echo (int) $permission["id"]; ?>">

                                    <button type="submit" name="action" value="deny" class="btn btn-danger btn-sm">
                                        Deny
                                    </button>

                                </form>


                                <!-- Reset Button -->
                                <form method="POST" class="d-inline">

                                    <input type="hidden" name="csrf_token"
                                        value="<?php echo htmlspecialchars(generateCSRFToken()); ?>">

                                    <input type="hidden" name="permission_id"
                                        value="<?php echo (int) $permission["id"]; ?>">

                                    <button type="submit" name="action" value="reset" class="btn btn-secondary btn-sm">
                                        Reset
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <a href="index.php" class="btn btn-secondary">
            Back to Users
        </a>

    </div>

</body>

</html>

<?php
mysqli_close($conn);
?>