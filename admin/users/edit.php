
<?php

// 1. Required Files
require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";
require_once "../../core/CSRF.php";

// 2. Admin Authentication
$user = requireRole($conn, ["Admin"]);

// 3. Permission Check
requirePermission($conn, $user, "user.update");

// 4. Project URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// 5. Validate User ID
$userId = filter_var(
    $_GET["id"] ?? "",
    FILTER_VALIDATE_INT
);

if (!$userId || $userId <= 0) {
    http_response_code(400);
    exit("Invalid User ID");
}

// 6. Fetch Existing User
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, role_id, name, email, status
     FROM users
     WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $userId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {

    http_response_code(404);
    exit("User Not Found");

}

$userData = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// 7. Fetch Roles
$roleQuery = mysqli_query(
    $conn,
    "SELECT id, role_name FROM roles ORDER BY id ASC"
);

if (!$roleQuery) {
    die("Role Query Failed");
}

// 8. Initialize Form Values
$name = $userData["name"];
$email = $userData["email"];
$roleId = (string)$userData["role_id"];
$status = $userData["status"];
$error = "";

// 9. Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 10. CSRF Verification
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {

        http_response_code(403);
        exit("Invalid CSRF Token");

    }

    // 11. Get Updated Form Values
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $roleId = $_POST["role_id"] ?? "";
    $status = $_POST["status"] ?? "";

    // 12. Validate Input
    if ($name === "" || $email === "" || $roleId === "") {

        $error = "Please fill all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Invalid email address.";

    } elseif (
        $password !== "" &&
        strlen($password) < 8
    ) {

        $error = "New password must contain at least 8 characters.";

    } elseif (!ctype_digit((string)$roleId) || (int)$roleId <= 0) {

        $error = "Please select a valid role.";

    } elseif (!in_array($status, ["Active", "Inactive"], true)) {

        $error = "Invalid status.";

    } else {

        // 13. Check Role Exists
        $roleStmt = mysqli_prepare(
            $conn,
            "SELECT id FROM roles WHERE id = ?"
        );

        mysqli_stmt_bind_param($roleStmt, "i", $roleId);
        mysqli_stmt_execute($roleStmt);

        $roleCheck = mysqli_stmt_get_result($roleStmt);

        if (mysqli_num_rows($roleCheck) === 0) {
            $error = "Selected role does not exist.";
        }

        mysqli_stmt_close($roleStmt);

        // 14. Check Duplicate Email
        if ($error === "") {

            $checkStmt = mysqli_prepare(
                $conn,
                "SELECT id
                 FROM users
                 WHERE email = ? AND id != ?"
            );

            mysqli_stmt_bind_param(
                $checkStmt,
                "si",
                $email,
                $userId
            );

            mysqli_stmt_execute($checkStmt);

            $checkResult = mysqli_stmt_get_result($checkStmt);

            if (mysqli_num_rows($checkResult) > 0) {
                $error = "Email address already exists.";
            }

            mysqli_stmt_close($checkStmt);

        }

        // 15. Update User
        if ($error === "") {

            if ($password !== "") {

                // Update with new password
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $updateStmt = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET role_id = ?,
                         name = ?,
                         email = ?,
                         password = ?,
                         status = ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $updateStmt,
                    "issssi",
                    $roleId,
                    $name,
                    $email,
                    $hashedPassword,
                    $status,
                    $userId
                );

            } else {

                // Update without changing password
                $updateStmt = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET role_id = ?,
                         name = ?,
                         email = ?,
                         status = ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $updateStmt,
                    "isssi",
                    $roleId,
                    $name,
                    $email,
                    $status,
                    $userId
                );

            }

            if (mysqli_stmt_execute($updateStmt)) {

                mysqli_stmt_close($updateStmt);

                mysqli_free_result($roleQuery);
                mysqli_close($conn);

                header(
                    "Location: " . $baseUrl . "/admin/users/index.php?updated=1"
                );

                exit();

            } else {

                $error = "Failed to update user.";

            }

            mysqli_stmt_close($updateStmt);

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit User</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?php echo $baseUrl; ?>/assets/css/style.css"
    >

</head>

<body>

<?php include "../../includes/sidebar.php"; ?>

<div class="main-content">

    <div class="container">

        <!-- 16. Page Heading -->
        <h2 class="mb-4">Edit User</h2>

        <!-- 17. Error Message -->
        <?php if ($error !== ""): ?>

            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>

        <!-- 18. Edit User Form -->
        <div class="card shadow-sm">

            <div class="card-body">

                <form method="POST" class="validation-form">

                    <!-- CSRF Token -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars(generateCSRFToken()); ?>"
                    >

                    <!-- Name -->
                    <div class="mb-3">

                        <label class="form-label">
                            Full Name
                        </label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            value="<?php echo htmlspecialchars($name); ?>"
                            required
                        >

                    </div>

                    <!-- Email -->
                    <div class="mb-3">

                        <label class="form-label">
                            Email Address
                        </label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            value="<?php echo htmlspecialchars($email); ?>"
                            required
                        >

                    </div>

                    <!-- New Password -->
                    <div class="mb-3">

                        <label class="form-label">
                            New Password (Optional)
                        </label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            minlength="8"
                        >

                        <small class="text-muted">
                            Leave blank to keep the current password.
                        </small>

                    </div>

                    <!-- Role -->
                    <div class="mb-3">

                        <label class="form-label">
                            Role
                        </label>

                        <select
                            name="role_id"
                            class="form-select"
                            required
                        >

                            <?php while ($role = mysqli_fetch_assoc($roleQuery)): ?>

                                <option
                                    value="<?php echo (int)$role["id"]; ?>"
                                    <?php echo ($roleId === (string)$role["id"]) ? "selected" : ""; ?>
                                >

                                    <?php echo htmlspecialchars($role["role_name"]); ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>

                    <!-- Status -->
                    <div class="mb-3">

                        <label class="form-label">
                            Status
                        </label>

                        <select
                            name="status"
                            class="form-select"
                        >

                            <option
                                value="Active"
                                <?php echo ($status === "Active") ? "selected" : ""; ?>
                            >
                                Active
                            </option>

                            <option
                                value="Inactive"
                                <?php echo ($status === "Inactive") ? "selected" : ""; ?>
                            >
                                Inactive
                            </option>

                        </select>

                    </div>

                    <!-- Buttons -->
                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Update User
                    </button>

                    <a
                        href="<?php echo $baseUrl; ?>/admin/users/index.php"
                        class="btn btn-secondary"
                    >
                        Cancel
                    </a>

                </form>

            </div>

        </div>

    </div>

</div>

<script src="/InternshipTask/StudentManagementSystem/assets/js/validation.js"></script>
</body>
</html>

<?php

mysqli_free_result($roleQuery);
mysqli_close($conn);

?>
