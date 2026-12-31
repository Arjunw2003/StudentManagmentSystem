
<?php

// 1. Required Files
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../functions/auth_functions.php";
require_once __DIR__ . "/../../functions/permission_functions.php";
require_once __DIR__ . "/../../functions/validation.php";
require_once __DIR__ . "/../../core/CSRF.php";

// 2. Admin Authentication
$user = requireRole($conn, ["Admin"]);

// 3. Project Base URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// 4. Modal Mode
$isModal = (($_GET["modal"] ?? "") === "1");

// 5. Detect Create / Edit Mode
$isEdit = isset($_GET["id"]);

$userId = 0;

if ($isEdit) {

    $userId = filter_var(
        $_GET["id"],
        FILTER_VALIDATE_INT
    );

    if (!$userId || $userId <= 0) {
        http_response_code(400);
        exit("Invalid User ID.");
    }

    requirePermission($conn, $user, "user.update");

} else {

    requirePermission($conn, $user, "user.create");

}


// 6. Form Variables
$name = "";
$email = "";
$password = "";
$roleId = "";
$status = "Active";

$errors = [];
$userData = null;


// 7. Fetch Existing User
if ($isEdit) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT u.id, u.role_id, u.name, u.email, u.status
         FROM users u
         INNER JOIN roles r ON u.role_id = r.id
         WHERE u.id = ? AND r.role_name != 'Admin'"
    );

    mysqli_stmt_bind_param($stmt, "i", $userId);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {

        http_response_code(404);

        exit("User Not Found or Admin User Cannot Be Edited.");

    }

    $userData = mysqli_fetch_assoc($result);

    mysqli_free_result($result);

    mysqli_stmt_close($stmt);

    $name = $userData["name"];
    $email = $userData["email"];
    $roleId = (string) $userData["role_id"];
    $status = $userData["status"];

}


// 8. Fetch Roles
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


// 9. Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // CSRF Verification
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {

        http_response_code(403);

        exit("Invalid CSRF Token.");

    }


    // Get Form Data
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $roleId = trim($_POST["role_id"] ?? "");
    $status = trim($_POST["status"] ?? "");


    // Validate Name
    if (!validateRequired($name)) {

        $errors[] = "Name is required.";

    } elseif (!validateName($name)) {

        $errors[] = "Enter a valid name.";

    }


    // Validate Email
    if (!validateRequired($email)) {

        $errors[] = "Email is required.";

    } elseif (!validateEmail($email)) {

        $errors[] = "Enter a valid email address.";

    }


    // Validate Password
    if (!$isEdit && !validateRequired($password)) {

        $errors[] = "Password is required.";

    } elseif (
        $password !== "" &&
        !validatePassword($password)
    ) {

        $errors[] = "Password must contain at least 8 characters.";

    }


    // Validate Role
    if (!validatePositiveInteger($roleId)) {

        $errors[] = "Please select a valid role.";

    }


    // Validate Status
    if (!validateStatus($status)) {

        $errors[] = "Please select a valid user status.";

    }


    // Check Selected Role
    if (validatePositiveInteger($roleId)) {

        $roleIdValue = (int) $roleId;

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

        mysqli_free_result($roleCheckResult);

        mysqli_stmt_close($roleCheckStmt);

    }


    // Check Duplicate Email
    if (validateEmail($email)) {

        if ($isEdit) {

            $emailCheckStmt = mysqli_prepare(
                $conn,
                "SELECT id FROM users
                 WHERE email = ? AND id != ?"
            );

            mysqli_stmt_bind_param(
                $emailCheckStmt,
                "si",
                $email,
                $userId
            );

        } else {

            $emailCheckStmt = mysqli_prepare(
                $conn,
                "SELECT id FROM users WHERE email = ?"
            );

            mysqli_stmt_bind_param(
                $emailCheckStmt,
                "s",
                $email
            );

        }

        mysqli_stmt_execute($emailCheckStmt);

        $emailResult = mysqli_stmt_get_result($emailCheckStmt);

        if (mysqli_num_rows($emailResult) > 0) {

            $errors[] = "Email address already exists.";

        }

        mysqli_free_result($emailResult);

        mysqli_stmt_close($emailCheckStmt);

    }


    // 10. Insert / Update User
    if (empty($errors)) {

        $roleIdValue = (int) $roleId;

        if ($isEdit) {

            // Check Changed Fields
            $statusChanged = ($userData["status"] !== $status);

            $otherDetailsChanged =
                ($userData["name"] !== $name) ||
                ($userData["email"] !== $email) ||
                ((string) $userData["role_id"] !== (string) $roleIdValue) ||
                ($password !== "");


            // Update With New Password
            if ($password !== "") {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = mysqli_prepare(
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
                    $stmt,
                    "issssi",
                    $roleIdValue,
                    $name,
                    $email,
                    $hashedPassword,
                    $status,
                    $userId
                );

            } else {

                // Update Without Changing Password
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET role_id = ?,
                         name = ?,
                         email = ?,
                         status = ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "isssi",
                    $roleIdValue,
                    $name,
                    $email,
                    $status,
                    $userId
                );

            }


            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                mysqli_free_result($roleResult);

                mysqli_close($conn);


                // Determine Success Message
                $messageType = "updated";

                if ($statusChanged && !$otherDetailsChanged) {

                    $messageType = ($status === "Active")
                        ? "active"
                        : "inactive";

                }


                // Modal Response
                if ($isModal) {

                    echo '<!DOCTYPE html>
                    <html>
                    <head>
                        <meta charset="UTF-8">
                    </head>
                    <body>';

                    echo '<script>
                        window.parent.postMessage(' . json_encode([
                            "type" => "user-saved",
                            "messageType" => $messageType
                        ]) . ', window.location.origin);
                    </script>';

                    echo '</body></html>';

                    exit();

                }


                // Normal Page Redirect
                header(
                    "Location: " . $baseUrl .
                    "/admin/users/index.php?" . $messageType . "=1"
                );

                exit();

            } else {

                $errors[] = "Failed to update user.";

                mysqli_stmt_close($stmt);

            }

        } else {

            // Create Mode
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users
                 (role_id, name, email, password, status)
                 VALUES (?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "issss",
                $roleIdValue,
                $name,
                $email,
                $hashedPassword,
                $status
            );


            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                mysqli_free_result($roleResult);

                mysqli_close($conn);


                // Modal Response
                if ($isModal) {

                    echo '<!DOCTYPE html>
                    <html>
                    <head>
                        <meta charset="UTF-8">
                    </head>
                    <body>';

                    echo '<script>
                        window.parent.postMessage({
                            type: "user-saved",
                            messageType: "created"
                        }, window.location.origin);
                    </script>';

                    echo '</body></html>';

                    exit();

                }


                // Normal Page Redirect
                header(
                    "Location: " . $baseUrl .
                    "/admin/users/index.php?created=1"
                );

                exit();

            } else {

                $errors[] = "Failed to create user.";

                mysqli_stmt_close($stmt);

            }

        }

    }

}

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo $isEdit ? "Edit User" : "Create User"; ?>
    </title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">

</head>


<body class="<?php echo $isModal ? 'user-modal-page' : ''; ?>">

    <?php if (!$isModal): ?>

        <?php include __DIR__ . "/../../includes/sidebar.php"; ?>

    <?php endif; ?>


    <div class="<?php echo $isModal ? 'container-fluid p-3' : 'main-content'; ?>">

        <div class="container">

            <!-- PAGE HEADING -->

            <h2 class="mb-4">

                <?php echo $isEdit ? "Edit User" : "Create New User"; ?>

            </h2>


            <!-- VALIDATION ERRORS -->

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


            <!-- USER FORM -->

            <div class="card shadow-sm">

                <div class="card-body">

                    <form method="POST"
                          action="<?php echo $baseUrl; ?>/admin/users/create.php<?php echo $isModal ? '?modal=1' : ''; ?><?php echo $isEdit ? ($isModal ? '&' : '?') . 'id=' . (int) $userId : ''; ?>"
                          novalidate
                          class="validation-form">


                        <!-- CSRF TOKEN -->

                        <input type="hidden"
                               name="csrf_token"
                               value="<?php echo htmlspecialchars(generateCSRFToken()); ?>">


                        <!-- FULL NAME -->

                        <div class="mb-3">

                            <label class="form-label">
                                Full Name <span class="text-danger">*</span>
                            </label>

                            <input type="text"
                                   name="name"
                                   class="form-control"
                                   value="<?php echo htmlspecialchars($name); ?>"
                                   maxlength="100"
                                   required>

                        </div>


                        <!-- EMAIL -->

                        <div class="mb-3">

                            <label class="form-label">
                                Email Address <span class="text-danger">*</span>
                            </label>

                            <input type="email"
                                   name="email"
                                   class="form-control"
                                   value="<?php echo htmlspecialchars($email); ?>"
                                   maxlength="150"
                                   required>

                        </div>


                        <!-- PASSWORD -->

                        <div class="mb-3">

                            <label class="form-label">

                                <?php if ($isEdit): ?>

                                    New Password (Optional)

                                <?php else: ?>

                                    Password <span class="text-danger">*</span>

                                <?php endif; ?>

                            </label>

                            <input type="password"
                                   name="password"
                                   class="form-control"
                                   minlength="8"
                                   <?php echo !$isEdit ? "required" : ""; ?>>

                            <small class="text-muted">

                                <?php if ($isEdit): ?>

                                    Leave blank to keep the current password.

                                <?php else: ?>

                                    Password must contain at least 8 characters.

                                <?php endif; ?>

                            </small>

                        </div>


                        <!-- ROLE -->

                        <div class="mb-3">

                            <label class="form-label">
                                Select Role <span class="text-danger">*</span>
                            </label>

                            <select name="role_id"
                                    class="form-select"
                                    required>

                                <option value="">Select Role</option>

                                <?php while ($role = mysqli_fetch_assoc($roleResult)): ?>

                                    <option value="<?php echo (int) $role["id"]; ?>"
                                        <?php echo ($roleId === (string) $role["id"]) ? "selected" : ""; ?>>

                                        <?php echo htmlspecialchars($role["role_name"]); ?>

                                    </option>

                                <?php endwhile; ?>

                            </select>

                        </div>


                        <!-- STATUS -->

                        <div class="mb-3">

                            <label class="form-label">
                                Status <span class="text-danger">*</span>
                            </label>

                            <select name="status"
                                    class="form-select"
                                    required>

                                <option value="Active"
                                    <?php echo ($status === "Active") ? "selected" : ""; ?>>
                                    Active
                                </option>

                                <option value="Inactive"
                                    <?php echo ($status === "Inactive") ? "selected" : ""; ?>>
                                    Inactive
                                </option>

                            </select>

                        </div>


                        <!-- BUTTONS -->

                        <button type="submit" class="btn btn-primary">

                            <?php echo $isEdit ? "Update User" : "Create User"; ?>

                        </button>


                        <?php if ($isModal): ?>

                            <button type="button"
                                    class="btn btn-secondary"
                                    onclick="window.parent.closeStudentFormModal()">

                                Cancel

                            </button>

                        <?php else: ?>

                            <a href="<?php echo $baseUrl; ?>/admin/users/index.php"
                               class="btn btn-secondary">

                                Cancel

                            </a>

                        <?php endif; ?>


                    </form>

                </div>

            </div>

        </div>

    </div>


    <?php if (!$isModal): ?>

        <script src="<?php echo $baseUrl; ?>/assets/js/validation.js"></script>

    <?php else: ?>

        <script src="<?php echo $baseUrl; ?>/assets/js/validation.js"></script>

    <?php endif; ?>


</body>

</html>


<?php

// Close Database Resources
mysqli_free_result($roleResult);

mysqli_close($conn);

?>
