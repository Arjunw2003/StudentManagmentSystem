
<?php

// 1. Required Files
require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";
require_once "../../functions/validation.php";
require_once "../../core/CSRF.php";

// 2. Authentication
$user = requireRole($conn, ["Admin", "Staff"]);

// 3. Permission Check
requirePermission($conn, $user, "student.update");

// 4. Project URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// 5. Get Student ID
$studentId = $_GET["id"] ?? "";

if (!validatePositiveInteger($studentId)) {
    http_response_code(400);
    exit("Invalid Student ID.");
}

$studentId = (int)$studentId;

// 6. Fetch Existing Student
$studentStmt = mysqli_prepare(
    $conn,
    "SELECT * FROM students WHERE id = ?"
);

mysqli_stmt_bind_param($studentStmt, "i", $studentId);
mysqli_stmt_execute($studentStmt);

$studentResult = mysqli_stmt_get_result($studentStmt);
$student = mysqli_fetch_assoc($studentResult);

mysqli_stmt_close($studentStmt);

if (!$student) {
    http_response_code(404);
    exit("Student not found.");
}

// 7. Initialize Form Variables
$firstName = $student["first_name"];
$lastName = $student["last_name"];
$email = $student["email"];
$phone = $student["phone"] ?? "";
$courseId = (string)$student["course_id"];
$gender = $student["gender"] ?? "";
$dob = $student["dob"] ?? "";
$address = $student["address"] ?? "";
$status = $student["status"];

$errors = [];

// 8. Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 9. CSRF Verification
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        exit("Invalid CSRF Token.");
    }

    // 10. Get Submitted Data
    $firstName = trim($_POST["first_name"] ?? "");
    $lastName = trim($_POST["last_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $courseId = trim($_POST["course_id"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $dob = trim($_POST["dob"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $status = trim($_POST["status"] ?? "");

    // 11. Validate First Name
    if (!validateRequired($firstName)) {
        $errors[] = "First name is required.";
    } elseif (!validateName($firstName)) {
        $errors[] = "Enter a valid first name.";
    }

    // 12. Validate Last Name
    if (!validateRequired($lastName)) {
        $errors[] = "Last name is required.";
    } elseif (!validateName($lastName)) {
        $errors[] = "Enter a valid last name.";
    }

    // 13. Validate Email
    if (!validateRequired($email)) {
        $errors[] = "Email is required.";
    } elseif (!validateEmail($email)) {
        $errors[] = "Enter a valid email address.";
    }

    // 14. Validate Phone (Optional)
    if ($phone !== "" && !validatePhone($phone)) {
        $errors[] = "Enter a valid 10-digit phone number.";
    }

    // 15. Validate Course ID
    if (!validatePositiveInteger($courseId)) {
        $errors[] = "Please select a valid course.";
    }

    // 16. Validate Gender (Optional)
    if ($gender !== "" && !validateGender($gender)) {
        $errors[] = "Please select a valid gender.";
    }

    // 17. Validate Date of Birth (Optional)
    if ($dob !== "" && !validateDate($dob)) {
        $errors[] = "Enter a valid date of birth. Future dates are not allowed.";
    }

    // 18. Validate Status
    if (!validateStatus($status)) {
        $errors[] = "Please select a valid student status.";
    }

    // 19. Check Course Exists and Is Active
    if (validatePositiveInteger($courseId)) {

        $courseCheckStmt = mysqli_prepare(
            $conn,
            "SELECT id FROM courses WHERE id = ? AND status = 'Active'"
        );

        mysqli_stmt_bind_param(
            $courseCheckStmt,
            "i",
            $courseId
        );

        mysqli_stmt_execute($courseCheckStmt);

        $courseCheckResult = mysqli_stmt_get_result($courseCheckStmt);

        if (mysqli_num_rows($courseCheckResult) === 0) {
            $errors[] = "Selected course does not exist or is inactive.";
        }

        mysqli_stmt_close($courseCheckStmt);
    }

    // 20. Check Duplicate Email (Exclude Current Student)
    if (validateEmail($email)) {

        $emailCheckStmt = mysqli_prepare(
            $conn,
            "SELECT id FROM students WHERE email = ? AND id != ?"
        );

        mysqli_stmt_bind_param(
            $emailCheckStmt,
            "si",
            $email,
            $studentId
        );

        mysqli_stmt_execute($emailCheckStmt);

        $emailResult = mysqli_stmt_get_result($emailCheckStmt);

        if (mysqli_num_rows($emailResult) > 0) {
            $errors[] = "Email address already exists.";
        }

        mysqli_stmt_close($emailCheckStmt);
    }

    // 21. Update Student If No Errors
    if (empty($errors)) {

        // Empty Optional Fields Become NULL
        $phoneValue = ($phone === "") ? null : $phone;
        $genderValue = ($gender === "") ? null : $gender;
        $dobValue = ($dob === "") ? null : $dob;

        // Prepared UPDATE Query
        $updateStmt = mysqli_prepare(
            $conn,
            "UPDATE students
             SET
                course_id = ?,
                first_name = ?,
                last_name = ?,
                email = ?,
                phone = ?,
                gender = ?,
                dob = ?,
                address = ?,
                status = ?
             WHERE id = ?"
        );

        $courseIdValue = (int)$courseId;

        mysqli_stmt_bind_param(
            $updateStmt,
            "issssssssi",
            $courseIdValue,
            $firstName,
            $lastName,
            $email,
            $phoneValue,
            $genderValue,
            $dobValue,
            $address,
            $status,
            $studentId
        );

        if (mysqli_stmt_execute($updateStmt)) {

            mysqli_stmt_close($updateStmt);
            mysqli_close($conn);

            // Redirect After Successful Update
            header(
                "Location: " . $baseUrl .
                "/admin/students/view.php?id=" . $studentId . "&updated=1"
            );

            exit();

        } else {

            $errors[] = "Failed to update student.";

        }

        mysqli_stmt_close($updateStmt);
    }
}

// 22. Fetch Active Courses For Dropdown
$courseQuery = "
    SELECT id, course_name
    FROM courses
    WHERE status = 'Active'
    ORDER BY course_name ASC
";

$courseResult = mysqli_query($conn, $courseQuery);

if (!$courseResult) {
    die("Failed to fetch courses.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Student</title>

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
        <h2 class="mb-4">Edit Student</h2>

        <!-- Validation Error Messages -->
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

        <!-- Edit Student Form -->
        <div class="card shadow-sm">

            <div class="card-body">

                <form method="POST" novalidate class="validation-form">

                    <!-- CSRF Token -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars(generateCSRFToken()); ?>"
                    >

                    <!-- First Name -->
                    <div class="mb-3">

                        <label class="form-label">First Name</label>

                        <input
                            type="text"
                            name="first_name"
                            class="form-control"
                            value="<?php echo htmlspecialchars($firstName); ?>"
                            maxlength="100"
                        >

                    </div>

                    <!-- Last Name -->
                    <div class="mb-3">

                        <label class="form-label">Last Name</label>

                        <input
                            type="text"
                            name="last_name"
                            class="form-control"
                            value="<?php echo htmlspecialchars($lastName); ?>"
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

                    <!-- Phone -->
                    <div class="mb-3">

                        <label class="form-label">Phone Number</label>

                        <input
                            type="text"
                            name="phone"
                            class="form-control"
                            value="<?php echo htmlspecialchars($phone); ?>"
                        >

                    </div>

                    <!-- Course -->
                    <div class="mb-3">

                        <label class="form-label">Course</label>

                        <select name="course_id" class="form-select">

                            <option value="">Select Course</option>

                            <?php while ($course = mysqli_fetch_assoc($courseResult)): ?>

                                <option
                                    value="<?php echo (int)$course["id"]; ?>"
                                    <?php echo ($courseId === (string)$course["id"]) ? "selected" : ""; ?>
                                >

                                    <?php echo htmlspecialchars($course["course_name"]); ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>

                    <!-- Gender -->
                    <div class="mb-3">

                        <label class="form-label">Gender</label>

                        <select name="gender" class="form-select">

                            <option value="">Select Gender</option>

                            <option
                                value="Male"
                                <?php echo ($gender === "Male") ? "selected" : ""; ?>
                            >
                                Male
                            </option>

                            <option
                                value="Female"
                                <?php echo ($gender === "Female") ? "selected" : ""; ?>
                            >
                                Female
                            </option>

                            <option
                                value="Other"
                                <?php echo ($gender === "Other") ? "selected" : ""; ?>
                            >
                                Other
                            </option>

                        </select>

                    </div>

                    <!-- Date of Birth -->
                    <div class="mb-3">

                        <label class="form-label">Date of Birth</label>

                        <input
                            type="date"
                            name="dob"
                            class="form-control"
                            value="<?php echo htmlspecialchars($dob); ?>"
                            max="<?php echo date('Y-m-d'); ?>"
                        >

                    </div>

                    <!-- Address -->
                    <div class="mb-3">

                        <label class="form-label">Address</label>

                        <textarea
                            name="address"
                            class="form-control"
                            rows="3"
                        ><?php echo htmlspecialchars($address); ?></textarea>

                    </div>

                    <!-- Existing Photo -->
                    <?php if (!empty($student["photo"])): ?>

                        <div class="mb-3">

                            <label class="form-label">Current Student Photo</label>

                            <br>

                            <img
                                src="<?php echo $baseUrl; ?>/uploads/student_photos/<?php echo rawurlencode(basename($student["photo"])); ?>"
                                alt="Student Photo"
                                width="120"
                                class="rounded border"
                            >

                        </div>

                    <?php endif; ?>

                    <!-- Status -->
                    <div class="mb-3">

                        <label class="form-label">Status</label>

                        <select name="status" class="form-select">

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
                        Update Student
                    </button>

                    <!-- Cancel Button -->
                    <a
                        href="<?php echo $baseUrl; ?>/admin/students/index.php"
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

// 23. Close Database Resources
mysqli_free_result($courseResult);
mysqli_close($conn);

?>
