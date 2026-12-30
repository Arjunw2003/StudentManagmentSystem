<?php

require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";
require_once "../../core/CSRF.php";

// Authentication
$user = requireRole($conn, ["Admin", "Staff"]);

// Permission
requirePermission($conn, $user, "student.delete");

// Only POST request allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method Not Allowed");
}

// Verify CSRF Token
if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
    http_response_code(403);
    exit("Invalid CSRF Token");
}

// Get Student ID
$studentId = filter_var(
    $_POST["student_id"] ?? "",
    FILTER_VALIDATE_INT
);

if (!$studentId || $studentId <= 0) {
    http_response_code(400);
    exit("Invalid Student ID");
}

// Fetch Student Photo
$photoStmt = mysqli_prepare(
    $conn,
    "SELECT photo FROM students WHERE id = ? LIMIT 1"
);

if (!$photoStmt) {
    http_response_code(500);
    exit("Database error.");
}

mysqli_stmt_bind_param($photoStmt, "i", $studentId);
mysqli_stmt_execute($photoStmt);

$photoResult = mysqli_stmt_get_result($photoStmt);
$student = mysqli_fetch_assoc($photoResult);

mysqli_stmt_close($photoStmt);

if (!$student) {
    http_response_code(404);
    exit("Student not found.");
}

// Delete Student Record
$deleteStmt = mysqli_prepare(
    $conn,
    "DELETE FROM students WHERE id = ?"
);

if (!$deleteStmt) {
    http_response_code(500);
    exit("Database error.");
}

mysqli_stmt_bind_param($deleteStmt, "i", $studentId);

if (mysqli_stmt_execute($deleteStmt)) {

    mysqli_stmt_close($deleteStmt);

    // Delete Photo After Successful Database Delete
    if (!empty($student["photo"])) {

        $photoPath = __DIR__ . "/../../uploads/student_photos/" .
            basename($student["photo"]);

        if (is_file($photoPath)) {
            unlink($photoPath);
        }
    }

    mysqli_close($conn);

    header(
        "Location: /InternshipTask/StudentManagementSystem/admin/students/index.php?deleted=1"
    );

    exit();

} else {

    mysqli_stmt_close($deleteStmt);

    mysqli_close($conn);

    http_response_code(500);
    exit("Unable to delete student.");

}

?>