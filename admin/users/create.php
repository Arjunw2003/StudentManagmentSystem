
<?php

// 1. Required Files
require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";
require_once "../../functions/validation.php";
require_once "../../core/CSRF.php";

// 2. Admin Authentication
$user = requireRole($conn, ["Admin"]);

// 3. Permission Check
requirePermission($conn, $user, "user.create");

// 4. Project Base URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// 5. Form Variables
$name = "";
$email = "";
$password = "";
$roleId = "";
$status = "Active";

$errors = [];

// 6. Fetch Roles (Admin Role Excluded)
$roleQuery = "
    SELECT id, role_name
    FROM roles
    WHERE role_name != 'Admin'
    ORDER BY id ASC
";

$roleResult = mysqli_query($conn, $roleQuery);

if (!$roleResult) {
    die("Failed to fetch roles.");
}

// 7. Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 8. CSRF Verification
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        exit("Invalid CSRF Token.");
    }

    // 9. Get Form Data
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $roleId = trim($_POST["role_id"] ?? "");
    $status = trim($_POST["status"] ?? "");

    // 10. Validate Name
    if (!validateRequired($name)) {
        $errors[] = "Name is required.";
    } elseif (!validateName($name)) {
        $errors[] = "Enter a valid name.";
    }

    // 11. Validate Email
    if (!validateRequired($email)) {
        $errors[] = "Email is required.";
    } elseif (!validateEmail($email)) {
        $errors[] = "Enter a valid email address.";
    }

    // 12. Validate Password
    if (!validateRequired($password)) {
        $errors[] = "Password is required.";
    } elseif (!validatePassword($password)) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    // 13. Validate Role ID
    if (!validatePositiveInteger($roleId)) {
        $errors[] = "Please select a valid role.";
    }

    // 14. Validate Status
    if (!validateStatus($status)) {
        $errors[] = "Please select a valid user status.";
    }

    // 15. Check Selected Role Exists and Is Not Admin
    if (validatePositiveInteger($roleId)) {

        $roleIdValue = (int)$roleId;

        $roleCheckStmt = mysqli_prepare(
            $conn,
            "SELECT id FROM roles
             WHERE id = ? AND role_name != 'Admin'"
        );

        mysqli_stmt_bind_param(
            $roleCheckStmt,
            "i",
            $roleIdValue
        );

        mysqli_stmt_execute($roleCheckStmt);

        $roleCheckResult = mysqli_stmt_get_result($roleCheckStmt);

        if (mysqli_num_rows($roleCheckResult) === 0) {
            $errors[] = "Selected role does not exist or is not allowed.";
        }

        mysqli_stmt_close($roleCheckStmt);
    }

    // 16. Check Duplicate Email
    if (validateEmail($email)) {

        $emailCheckStmt = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE email = ?"
        );

        mysqli_stmt_bind_param(
            $emailCheckStmt,
            "s",
            $email
        );

        mysqli_stmt_execute($emailCheckStmt);

        $emailResult = mysqli_stmt_get_result($emailCheckStmt);

        if (mysqli_num_rows($emailResult) > 0) {
            $errors[] = "Email address already exists.";
        }

        mysqli_stmt_close($emailCheckStmt);
    }

    // 17. Insert User If No Validation Errors
    if (empty($errors)) {

        // Hash Password Before Saving
        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $roleIdValue = (int)$roleId;

        // Prepared INSERT Query
        $insertStmt = mysqli_prepare(
            $conn,
            "INSERT INTO users
             (role_id, name, email, password, status)
             VALUES (?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $insertStmt,
            "issss",
            $roleIdValue,
            $name,
            $email,
            $hashedPassword,
            $status
        );

        if (mysqli_stmt_execute($insertStmt)) {

            mysqli_stmt_close($insertStmt);

            mysqli_free_result($roleResult);
            mysqli_close($conn);

            // Redirect After Successful User Creation
            header(
                "Location: " . $baseUrl .
                "/admin/users/index.php?created=1"
            );

            exit();

        } else {

            $errors[] = "Failed to create user.";

        }

        mysqli_stmt_close($insertStmt);
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create User</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Project CSS -->
    <link
        rel="stylesheet"
        href="<?php echo $baseUrl; ?>/assets/css/style.css"
    >

</head>

<body>

<?php include "../../includes/sidebar.php"; ?>

<div class="main-content">

    <div class="container">

        <!-- Page Heading -->
        <h2 class="mb-4">Create New User</h2>

        <!-- Display Validation Errors -->
        <?php if (!empty($errors)): ?>

            <div class="alert alert-danger">

                <strong>Please correct the following errors:</strong>

                <ul class="mb-0 mt-2">

                    <?php foreach ($errors as $error): ?>

                        <li>
                            <?php echo htmlspecialchars($error); ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <!-- User Registration Form -->
        <div class="card shadow-sm">

            <div class="card-body">

                <form method="POST" novalidate class="validation-form">

                    <!-- CSRF Token -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars(generateCSRFToken()); ?>"
                    >

                    <!-- Full Name -->
                    <div class="mb-3">

                        <label class="form-label">Full Name</label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            value="<?php echo htmlspecialchars($name); ?>"
                            maxlength="100"
                        >

                    </div>

                    <!-- Email -->
                    <div class="mb-3">

                        <label class="form-label">Email Address</label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            value="<?php echo htmlspecialchars($email); ?>"
                            maxlength="150"
                        >

                    </div>

                    <!-- Password -->
                    <div class="mb-3">

                        <label class="form-label">Password</label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            minlength="8"
                        >

                        <small class="text-muted">
                            Password must contain at least 8 characters.
                        </small>

                    </div>

                    <!-- Role -->
                    <div class="mb-3">

                        <label class="form-label">Select Role</label>

                        <select
                            name="role_id"
                            class="form-select"
                        >

                            <option value="">Select Role</option>

                            <?php while ($role = mysqli_fetch_assoc($roleResult)): ?>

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

                        <label class="form-label">Status</label>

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

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Create User
                    </button>

                    <!-- Cancel Button -->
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

// 18. Close Database Resources
mysqli_free_result($roleResult);
mysqli_close($conn);

?>
