<?php

require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";
require_once "../../functions/validation.php";
require_once "../../core/CSRF.php";

$baseUrl = "/InternshipTask/StudentManagementSystem";

// Check Create or Edit Mode
$studentId = $_GET["id"] ?? "";
$isEdit = ($studentId !== "");
$isModal = (($_GET["modal"] ?? "") === "1");

if ($isEdit && !validatePositiveInteger($studentId)) {
    http_response_code(400);
    exit("Invalid Student ID.");
}

$studentId = $isEdit ? (int) $studentId : 0;

// Authentication
$user = requireRole($conn, ["Admin", "Staff"]);

// Permission Check
requirePermission(
    $conn,
    $user,
    $isEdit ? "student.update" : "student.create"
);

// Default Form Values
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

// Fetch Existing Student
$oldPhoto = "";
$oldStatus = "";

if ($isEdit) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM students WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $studentId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $student = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$student) {
        http_response_code(404);
        exit("Student not found.");
    }

    $firstName = $student["first_name"];
    $lastName = $student["last_name"];
    $email = $student["email"];
    $phone = $student["phone"] ?? "";
    $courseId = (string) $student["course_id"];
    $gender = $student["gender"] ?? "";
    $dob = $student["dob"] ?? "";
    $address = $student["address"] ?? "";
    $status = $student["status"];
    $oldStatus = $student["status"];
    $oldPhoto = $student["photo"] ?? "";
}

// Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        exit("Invalid CSRF Token.");
    }

    $firstName = trim($_POST["first_name"] ?? "");
    $lastName = trim($_POST["last_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $courseId = trim($_POST["course_id"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $dob = trim($_POST["dob"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $status = trim($_POST["status"] ?? "");

    // Validate First Name
    if (!validateRequired($firstName)) {
        $errors[] = "First name is required.";
    } elseif (!validateName($firstName)) {
        $errors[] = "Enter a valid first name.";
    }

    // Validate Last Name
    if (!validateRequired($lastName)) {
        $errors[] = "Last name is required.";
    } elseif (!validateName($lastName)) {
        $errors[] = "Enter a valid last name.";
    }

    // Validate Email
    if (!validateRequired($email)) {
        $errors[] = "Email is required.";
    } elseif (!validateEmail($email)) {
        $errors[] = "Enter a valid email address.";
    }

    // Validate Phone
    if ($phone !== "" && !validatePhone($phone)) {
        $errors[] = "Enter a valid 10-digit phone number.";
    }

    // Validate Course
    if (!validatePositiveInteger($courseId)) {
        $errors[] = "Please select a valid course.";
    }

    // Validate Gender
    if ($gender !== "" && !validateGender($gender)) {
        $errors[] = "Please select a valid gender.";
    }

    // Validate DOB
    if ($dob !== "" && !validateDate($dob)) {
        $errors[] = "Enter a valid date of birth.";
    }

    // Validate Status
    if (!validateStatus($status)) {
        $errors[] = "Please select a valid student status.";
    }

    // Check Course
    if (validatePositiveInteger($courseId)) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM courses WHERE id = ? AND status = 'Active'"
        );

        $courseIdValue = (int) $courseId;

        mysqli_stmt_bind_param($stmt, "i", $courseIdValue);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) === 0) {
            $errors[] = "Selected course does not exist or is inactive.";
        }

        mysqli_stmt_close($stmt);
    }

    // Check Duplicate Email
    if (validateEmail($email)) {

        if ($isEdit) {

            $stmt = mysqli_prepare(
                $conn,
                "SELECT id FROM students WHERE email = ? AND id != ?"
            );

            mysqli_stmt_bind_param($stmt, "si", $email, $studentId);

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "SELECT id FROM students WHERE email = ?"
            );

            mysqli_stmt_bind_param($stmt, "s", $email);
        }

        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $errors[] = "Email address already exists.";
        }

        mysqli_stmt_close($stmt);
    }

    // Photo Upload Validation
    $photoName = null;
    $newPhotoUploaded = false;

    if (
        isset($_FILES["photo"]) &&
        $_FILES["photo"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES["photo"]["error"] !== UPLOAD_ERR_OK) {

            $errors[] = "Photo upload failed.";

        } elseif ($_FILES["photo"]["size"] > 2 * 1024 * 1024) {

            $errors[] = "Photo size must not exceed 2 MB.";

        } else {

            $imageInfo = getimagesize($_FILES["photo"]["tmp_name"]);

            $allowedMimeTypes = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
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

    // Save Student
    if (empty($errors)) {

        $uploadDirectory = __DIR__ . "/../../uploads/student_photos/";

        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0755, true);
        }

        // Upload New Photo If Selected
        if (
            isset($_FILES["photo"]) &&
            $_FILES["photo"]["error"] === UPLOAD_ERR_OK
        ) {

            $extension = $allowedMimeTypes[$imageInfo["mime"]];

            $photoName = bin2hex(random_bytes(16)) . "." . $extension;

            $photoPath = $uploadDirectory . $photoName;

            if (
                move_uploaded_file(
                    $_FILES["photo"]["tmp_name"],
                    $photoPath
                )
            ) {
                $newPhotoUploaded = true;
            } else {
                $errors[] = "Unable to save uploaded photo.";
            }
        }

        if (empty($errors)) {

            $courseIdValue = (int) $courseId;
            $phoneValue = ($phone === "") ? null : $phone;
            $genderValue = ($gender === "") ? null : $gender;
            $dobValue = ($dob === "") ? null : $dob;

            if ($isEdit) {

                // Keep Old Photo If No New Photo Selected
                $finalPhoto = $newPhotoUploaded
                    ? $photoName
                    : $oldPhoto;

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE students SET
                        course_id = ?,
                        first_name = ?,
                        last_name = ?,
                        email = ?,
                        phone = ?,
                        gender = ?,
                        dob = ?,
                        address = ?,
                        photo = ?,
                        status = ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "isssssssssi",
                    $courseIdValue,
                    $firstName,
                    $lastName,
                    $email,
                    $phoneValue,
                    $genderValue,
                    $dobValue,
                    $address,
                    $finalPhoto,
                    $status,
                    $studentId
                );

            } else {

                $createdBy = (int) $user["id"];

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO students
                    (
                        course_id, created_by, first_name, last_name,
                        email, phone, gender, dob, address, photo, status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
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
                    $photoName,
                    $status
                );
            }

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                // Delete Old Photo Only After Successful Update
                if (
                    $isEdit &&
                    $newPhotoUploaded &&
                    !empty($oldPhoto)
                ) {

                    $oldPhotoPath = $uploadDirectory . basename($oldPhoto);

                    if (is_file($oldPhotoPath)) {
                        unlink($oldPhotoPath);
                    }
                }

                mysqli_close($conn);

                if ($isEdit) {

                    if ($oldStatus !== $status) {

                        $messageType = ($status === "Inactive")
                            ? "inactive"
                            : "active";

                        $messageText = ($status === "Inactive")
                            ? "Student status changed to Inactive successfully."
                            : "Student status changed to Active successfully.";

                    } else {

                        $messageType = "updated";
                        $messageText = "Student updated successfully.";
                    }

                } else {

                    $messageType = "created";
                    $messageText = "Student created successfully.";
                }

                if ($isModal) {

                    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>';

                    echo '<script>window.parent.postMessage(' . json_encode([
                        "type" => "student-saved",
                        "messageType" => $messageType,
                        "message" => $messageText
                    ]) . ', window.location.origin);</script>';

                    echo '</body></html>';

                    exit();
                }

                header(
                    "Location: " . $baseUrl .
                        "/admin/students/index.php?" . $messageType . "=1"
                );

                exit();

            } else {

                // Remove New Photo If Database Operation Fails
                if ($newPhotoUploaded) {

                    $newPhotoPath = $uploadDirectory . $photoName;

                    if (is_file($newPhotoPath)) {
                        unlink($newPhotoPath);
                    }
                }

                $errors[] = $isEdit
                    ? "Failed to update student."
                    : "Failed to create student.";

                mysqli_stmt_close($stmt);
            }
        }
    }
}

// Fetch Active Courses
$courseResult = mysqli_query(
    $conn,
    "SELECT id, course_name
     FROM courses
     WHERE status = 'Active'
     ORDER BY course_name ASC"
);

if (!$courseResult) {
    die("Failed to fetch courses.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo $isEdit ? "Edit Student" : "Create Student"; ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">

    <?php if ($isModal): ?>
        <style>
            body.student-modal-page {
                background: #fff;
                padding: 12px;
            }

            body.student-modal-page .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }

            body.student-modal-page .container {
                max-width: 100% !important;
            }

            body.student-modal-page {
                margin: 0;
                padding: 12px;
                overflow-x: hidden;
                overflow-y: auto;
            }

            body.student-modal-page .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
                width: 100%;
            }

            body.student-modal-page .container {
                max-width: 100% !important;
            }
        </style>
    <?php endif; ?>

</head>

<body class="<?php echo $isModal ? 'student-modal-page' : ''; ?>">

    <?php if (!$isModal): ?>
        <?php include "../../includes/sidebar.php"; ?>
    <?php endif; ?>

    <div class="main-content">

        <div class="container">

            <h2 class="mb-4">
                <?php echo $isEdit ? "Edit Student" : "Register New Student"; ?>
            </h2>

            <?php if (!empty($errors)): ?>

                <div class="alert alert-danger">

                    <strong>Please correct the following errors:</strong>

                    <ul class="mb-0 mt-2">

                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>

            <div class="card shadow-sm">

                <div class="card-body">

                    <form action="<?php echo $isModal
                        ? ('create.php?modal=1' . ($isEdit ? '&id=' . $studentId : ''))
                        : ('create.php' . ($isEdit ? '?id=' . $studentId : '')); ?>" method="POST"
                        enctype="multipart/form-data" novalidate class="validation-form">

                        <input type="hidden" name="csrf_token"
                            value="<?php echo htmlspecialchars(generateCSRFToken()); ?>">


                        <!-- Two Column Form Layout -->
                        <div class="row">

                            <!-- First Name -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    First Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="first_name" class="form-control"
                                    value="<?php echo htmlspecialchars($firstName); ?>" maxlength="100" required>
                            </div>

                            <!-- Last Name -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    Last Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="last_name" class="form-control"
                                    value="<?php echo htmlspecialchars($lastName); ?>" maxlength="100" required>
                            </div>

                            <!-- Email -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    Email Address <span class="text-danger">*</span>
                                </label>
                                <input type="email" name="email" class="form-control"
                                    value="<?php echo htmlspecialchars($email); ?>" maxlength="150" required>
                            </div>

                            <!-- Phone -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone" class="form-control"
                                    value="<?php echo htmlspecialchars($phone); ?>" maxlength="20"
                                    placeholder="Enter 10-digit phone number">
                            </div>

                            <!-- Course -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    Select Course <span class="text-danger">*</span>
                                </label>

                                <select name="course_id" class="form-select" required>
                                    <option value="">Select Course</option>

                                    <?php while ($course = mysqli_fetch_assoc($courseResult)): ?>
                                        <option value="<?php echo (int) $course["id"]; ?>"
                                        <?php echo ($courseId === (string) $course["id"]) ? "selected" : ""; ?>>
                                        <?php echo htmlspecialchars($course["course_name"]); ?>
                                        </option>
                                    <?php endwhile; ?>

                                </select>
                            </div>

                            <!-- Gender -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Gender</label>

                                <select name="gender" class="form-select">
                                    <option value="">Select Gender</option>

                                    <option value="Male"
                                        <?php echo ($gender === "Male") ? "selected" : ""; ?>>Male</option>

                                    <option value="Female"
                                        <?php echo ($gender === "Female") ? "selected" : ""; ?>>Female</option>

                                    <option value="Other"
                                        <?php echo ($gender === "Other") ? "selected" : ""; ?>>Other</option>
                                </select>
                            </div>

                            <!-- DOB -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date of Birth</label>
                                <input type="date" name="dob" class="form-control"
                                    value="<?php echo htmlspecialchars($dob); ?>" max="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <!-- Status -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    Status <span class="text-danger">*</span>
                                </label>

                                <select name="status" class="form-select" required>
                                    <option value="Active"
                                        <?php echo ($status === "Active") ? "selected" : ""; ?>>Active</option>

                                    <option value="Inactive"
                                        <?php echo ($status === "Inactive") ? "selected" : ""; ?>>Inactive</option>
                                </select>
                            </div>

                            <!-- Address - Full Width -->
                            <div class="col-12 mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control"
                                    rows="3"><?php echo htmlspecialchars($address); ?></textarea>
                            </div>

                            <!-- Current Photo -->
                            <?php if ($isEdit && !empty($oldPhoto)): ?>
                                <div class="col-12 mb-3">
                                    <label class="form-label">Current Student Photo</label>
                                    <br>
                                    <img
                                        src="<?php echo $baseUrl; ?>/uploads/student_photos/<?php echo rawurlencode(basename($oldPhoto)); ?>"
                                        alt="Student Photo" width="120" class="rounded border">
                                </div>
                            <?php endif; ?>

                            <!-- Photo Upload -->
                            <div class="col-12 mb-3">
                                <label class="form-label">
                                    <?php echo $isEdit
                                        ? "Upload New Photo (Optional)"
                                        : "Student Photo (Optional)"; ?>
                                </label>

                                <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.webp">

                                <small class="text-muted">
                                    Allowed: JPG, PNG, WEBP. Maximum size: 2 MB.
                                    <?php if ($isEdit): ?>
                                        Leave empty to keep the current photo.
                                    <?php endif; ?>
                                </small>
                            </div>

                        </div>

                        <!-- Buttons -->
                        <div class="mt-3">

                            <button type="submit" class="btn btn-primary">
                                <?php echo $isEdit ? "Update Student" : "Register Student"; ?>
                            </button>

                            <?php if ($isModal): ?>

                                <button type="button" class="btn btn-secondary"
                                    onclick="window.parent.closeStudentFormModal();">
                                    Cancel
                                </button>

                            <?php else: ?>

                                <a href="<?php echo $baseUrl; ?>/admin/students/index.php" class="btn btn-secondary">
                                    Cancel
                                </a>

                            <?php endif; ?>

                        </div>


                    </form>

                </div>

            </div>

        </div>

    </div>

    <script src="<?php echo $baseUrl; ?>/assets/js/validation.js"></script>

</body>
</html>

<?php

mysqli_free_result($courseResult);
mysqli_close($conn);

?>