<?php

// 1. Required Files
require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";
require_once "../../core/CSRF.php";

// 2. Admin Authentication
$user = requireRole($conn, ["Admin"]);

// 3. Permission Check
requirePermission($conn, $user, "user.delete");

// 4. Project URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// 5. Only POST Request Allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);
    exit("Method Not Allowed");

}

// 6. CSRF Verification
if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {

    http_response_code(403);
    exit("Invalid CSRF Token");

}

// 7. Validate User ID
$userId = filter_var(
    $_POST["user_id"] ?? "",
    FILTER_VALIDATE_INT
);

if (!$userId || $userId <= 0) {

    http_response_code(400);
    exit("Invalid User ID");

}

// 8. Prevent Deleting Own Account
if ((int) $userId === (int) $user["id"]) {

    http_response_code(403);
    exit("You cannot delete your own account.");

}

// 9. Check Whether User Exists
$checkStmt = mysqli_prepare(
    $conn,
    "SELECT id FROM users WHERE id = ?"
);

mysqli_stmt_bind_param($checkStmt, "i", $userId);

mysqli_stmt_execute($checkStmt);

$checkResult = mysqli_stmt_get_result($checkStmt);

if (mysqli_num_rows($checkResult) === 0) {

    mysqli_stmt_close($checkStmt);

    http_response_code(404);
    exit("User Not Found");

}

mysqli_stmt_close($checkStmt);

// 10. Delete User
$deleteStmt = mysqli_prepare(
    $conn,
    "DELETE FROM users WHERE id = ?"
);

mysqli_stmt_bind_param(
    $deleteStmt,
    "i",
    $userId
);

if (mysqli_stmt_execute($deleteStmt)) {

    mysqli_stmt_close($deleteStmt);
    mysqli_close($conn);

    // 11. Redirect After Successful Deletion
    header(
        "Location: " . $baseUrl . "/admin/users/index.php?deleted=1"
    );

    exit();

} else {

    mysqli_stmt_close($deleteStmt);
    mysqli_close($conn);

    http_response_code(500);

    exit(
        "Unable to delete user. Check whether this user is referenced by other database records."
    );

}

?>