<?php

require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";

// 1. Authentication
$user = requireRole($conn, ["Admin", "Staff", "Viewer"]);

// 2. Permission
requirePermission($conn, $user, "student.view");

// 3. Get Student ID
$studentId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$studentId || $studentId <= 0) {
    http_response_code(400);
    exit("Invalid Student ID.");
}

// 4. Fetch Student Details
$sql = "SELECT
            s.first_name,
            s.last_name,
            s.email,
            s.phone,
            s.gender,
            s.dob,
            s.address,
            s.photo,
            s.status,
            c.course_name,
            c.course_code
        FROM students s
        INNER JOIN courses c ON s.course_id = c.id
        WHERE s.id = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    http_response_code(500);
    exit("Database error.");
}

mysqli_stmt_bind_param($stmt, "i", $studentId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$student) {
    http_response_code(404);
    exit("Student not found.");
}

$baseUrl = "/InternshipTask/StudentManagementSystem";

$fullName = $student["first_name"] . " " . $student["last_name"];

$photoUrl = "";

if (!empty($student["photo"])) {
    $photoUrl = $baseUrl . "/uploads/student_photos/" .
        rawurlencode(basename($student["photo"]));
}

?>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">



<div class="profile-wrapper">

    <div class="profile-card">

        <!-- Profile Header -->

        <div class="profile-header">

            <?php if (!empty($photoUrl)): ?>

                <img src="<?php echo htmlspecialchars($photoUrl); ?>" alt="Student Photo" class="profile-image">

            <?php else: ?>

                <div class="profile-placeholder">
                <?php echo strtoupper(substr($student["first_name"], 0, 1)); ?>
                </div>

            <?php endif; ?>

            <h3>
                <?php echo htmlspecialchars($fullName); ?>
            </h3>

            <p class="profile-email">
                <i class="fa-solid fa-envelope"></i>
                <?php echo htmlspecialchars($student["email"]); ?>
            </p>

            <span class="course-badge">
                <i class="fa-solid fa-graduation-cap"></i>
                <?php echo htmlspecialchars($student["course_name"]); ?>
            </span>

        </div>


        <!-- Personal Information -->

        <div class="details-section">

            <h5 class="section-title">
                <i class="fa-solid fa-user"></i>
                Personal Information
            </h5>

            <div class="details-grid">

                <div class="detail-item">
                    <label>First Name</label>
                    <p><?php echo htmlspecialchars($student["first_name"]); ?></p>
                </div>

                <div class="detail-item">
                    <label>Last Name</label>
                    <p><?php echo htmlspecialchars($student["last_name"]); ?></p>
                </div>

                <div class="detail-item">
                    <label>Email Address</label>
                    <p><?php echo htmlspecialchars($student["email"]); ?></p>
                </div>

                <div class="detail-item">
                    <label>Phone Number</label>
                    <p>
                        <?php echo htmlspecialchars($student["phone"] ?: "Not Provided"); ?>
                    </p>
                </div>

                <div class="detail-item">
                    <label>Gender</label>
                    <p>
                        <?php echo htmlspecialchars($student["gender"] ?: "Not Provided"); ?>
                    </p>
                </div>

                <div class="detail-item">
                    <label>Date of Birth</label>
                    <p>
                        <?php echo htmlspecialchars($student["dob"] ?: "Not Provided"); ?>
                    </p>
                </div>

            </div>

        </div>


        <!-- Academic Information -->

        <div class="details-section">

            <h5 class="section-title">
                <i class="fa-solid fa-book-open"></i>
                Academic Information
            </h5>

            <div class="details-grid">

                <div class="detail-item">
                    <label>Course Name</label>
                    <p><?php echo htmlspecialchars($student["course_name"]); ?></p>
                </div>

                <div class="detail-item">
                    <label>Course Code</label>
                    <p><?php echo htmlspecialchars($student["course_code"]); ?></p>
                </div>

                <div class="detail-item">
                    <label>Student Status</label>

                    <?php if ($student["status"] === "Active"): ?>

                        <span class="status-badge active">
                            <i class="fa-solid fa-circle-check"></i>
                            Active
                        </span>

                    <?php else: ?>

                        <span class="status-badge inactive">
                            <i class="fa-solid fa-circle-xmark"></i>
                            Inactive
                        </span>

                    <?php endif; ?>

                </div>

            </div>

        </div>


        <!-- Address Information -->

        <div class="details-section">

            <h5 class="section-title">
                <i class="fa-solid fa-location-dot"></i>
                Address Information
            </h5>

            <div class="detail-item address-item">

                <label>Residential Address</label>

                <p>
                    <?php echo nl2br(htmlspecialchars($student["address"] ?: "Not Provided")); ?>
                </p>

            </div>

        </div>

    </div>

</div>

<?php

mysqli_close($conn);
?>