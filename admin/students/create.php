
<?php

require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";
require_once "../../functions/validation.php";
require_once "../../core/CSRF.php";

// 2. Authentication: Admin and Staff can access
$user = requireRole($conn, ["Admin", "Staff"]);

// 3. Permission Check
requirePermission($conn, $user, "student.create");

// 4. Project Base URL
$baseUrl = "/InternshipTask/StudentManagementSystem";

// 5. Form Variables
$firstName = "";
$lastName = "";
$email = "";
$phone = "";
$courseId = "";
$gender = "";
$dob = "";
$address = "";
$status = "Active";

$errors = [];

// 6. Fetch Active Courses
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

// 7. Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 8. Verify CSRF Token
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        exit("Invalid CSRF Token");
    }

    // 9. Get Form Data
    $firstName = trim($_POST["first_name"] ?? "");
    $lastName = trim($_POST["last_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $courseId = trim($_POST["course_id"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $dob = trim($_POST["dob"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $status = trim($_POST["status"] ?? "");

    // 10. Validate First Name
    if (!validateRequired($firstName)) {
        $errors[] = "First name is required.";
    } elseif (!validateName($firstName)) {
        $errors[] = "Enter a valid first name.";
    }

    // 11. Validate Last Name
    if (!validateRequired($lastName)) {
        $errors[] = "Last name is required.";
    } elseif (!validateName($lastName)) {
        $errors[] = "Enter a valid last name.";
    }

    // 12. Validate Email
    if (!validateRequired($email)) {
        $errors[] = "Email is required.";
    } elseif (!validateEmail($email)) {
        $errors[] = "Enter a valid email address.";
    }

    // 13. Validate Phone (Optional)
    if ($phone !== "" && !validatePhone($phone)) {
        $errors[] = "Enter a valid 10-digit phone number.";
    }

    // 14. Validate Course
    if (!validatePositiveInteger($courseId)) {
        $errors[] = "Please select a valid course.";
    }

    // 15. Validate Gender (Optional)
    if ($gender !== "" && !validateGender($gender)) {
        $errors[] = "Please select a valid gender.";
    }

    // 16. Validate Date of Birth (Optional)
    if ($dob !== "" && !validateDate($dob)) {
        $errors[] = "Enter a valid date of birth. Future dates are not allowed.";
    }

    // 17. Validate Status
    if (!validateStatus($status)) {
        $errors[] = "Please select a valid student status.";
    }

    // 18. Check Whether Course Exists and Is Active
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

    // 19. Check Duplicate Email
    if (validateEmail($email)) {

        $emailCheckStmt = mysqli_prepare(
            $conn,
            "SELECT id FROM students WHERE email = ?"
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

    // 20. Validate Photo Upload (Optional)
    $photoName = null;

    if (isset($_FILES["photo"]) && $_FILES["photo"]["error"] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES["photo"]["error"] !== UPLOAD_ERR_OK) {

            $errors[] = "Photo upload failed.";

        } elseif ($_FILES["photo"]["size"] > 2 * 1024 * 1024) {

            $errors[] = "Photo size must not exceed 2 MB.";

        } else {

            // Check Actual Image Type
            $imageInfo = getimagesize($_FILES["photo"]["tmp_name"]);

            $allowedMimeTypes = [
                "image/jpeg" => "jpg",
                "image/png"  => "png",
                "image/webp" => "webp"
            ];

            if (
                $imageInfo === false ||
                !isset($allowedMimeTypes[$imageInfo["mime"]])
            ) {
                $errors[] = "Only JPG, PNG and WEBP images are allowed.";
            }
        }
    }

    // 21. Insert Student If No Validation Errors
    if (empty($errors)) {

        // Upload Directory
        $uploadDirectory = __DIR__ . "/../../uploads/student_photos/";

        // Create Directory If It Does Not Exist
        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0755, true);
        }

        // Upload Photo If Selected
        if (
            isset($_FILES["photo"]) &&
            $_FILES["photo"]["error"] === UPLOAD_ERR_OK
        ) {

            $extension = $allowedMimeTypes[$imageInfo["mime"]];

            $photoName = bin2hex(random_bytes(16)) . "." . $extension;

            $photoPath = $uploadDirectory . $photoName;

            if (!move_uploaded_file(
                $_FILES["photo"]["tmp_name"],
                $photoPath
            )) {
                $errors[] = "Unable to save uploaded photo.";
                $photoName = null;
            }
        }

        // Continue Only If Photo Upload Was Successful
        if (empty($errors)) {

            // Convert Empty Optional Fields to NULL
            $phoneValue = ($phone === "") ? null : $phone;
            $genderValue = ($gender === "") ? null : $gender;
            $dobValue = ($dob === "") ? null : $dob;
            $photoValue = $photoName;

            // Insert Student Using Prepared Statement
            $insertStmt = mysqli_prepare(
                $conn,
                "INSERT INTO students
                (
                    course_id,
                    created_by,
                    first_name,
                    last_name,
                    email,
                    phone,
                    gender,
                    dob,
                    address,
                    photo,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $courseIdValue = (int)$courseId;
            $createdBy = (int)$user["id"];

            mysqli_stmt_bind_param(
                $insertStmt,
                "iisssssssss",
                $courseIdValue,
                $createdBy,
                $firstName,
                $lastName,
                $email,
                $phoneValue,
                $genderValue,
                $dobValue,
                $address,
                $photoValue,
                $status
            );

            if (mysqli_stmt_execute($insertStmt)) {

                mysqli_stmt_close($insertStmt);
                mysqli_free_result($courseResult);
                mysqli_close($conn);

                // Redirect After Successful Insert
                header(
                    "Location: " . $baseUrl .
                    "/admin/students/index.php?created=1"
                );

                exit();

            } else {

                // Remove Uploaded Photo If Database Insert Fails
                if ($photoName !== null) {
                    $uploadedPath = $uploadDirectory . $photoName;

                    if (file_exists($uploadedPath)) {
                        unlink($uploadedPath);
                    }
                }

                $errors[] = "Failed to create student.";
            }

            mysqli_stmt_close($insertStmt);
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Student</title>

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
        <h2 class="mb-4">Register New Student</h2>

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

        <!-- Student Registration Form -->
        <div class="card shadow-sm">

            <div class="card-body">

                <form method="POST" enctype="multipart/form-data" novalidate class="validation-form">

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
                            required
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
                            required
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
                            required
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
                            maxlength="20"
                            placeholder="Enter 10-digit phone number"
                        >

                    </div>

                    <!-- Course -->
                    <div class="mb-3">

                        <label class="form-label">Select Course</label>

                        <select
                            name="course_id"
                            class="form-select"
                            required
                        >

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

                    <!-- Student Photo -->
                    <div class="mb-3">

                        <label class="form-label">Student Photo</label>

                        <input
                            type="file"
                            name="photo"
                            class="form-control"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <small class="text-muted">
                            Allowed: JPG, PNG, WEBP. Maximum size: 2 MB.
                        </small>

                    </div>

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
                        Register Student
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

<script src="/InternshipTask/StudentManagementSystem/assets/js/validation.js"></script></html>

<?php

// 22. Close Database Resources
mysqli_free_result($courseResult);
mysqli_close($conn);

?>
