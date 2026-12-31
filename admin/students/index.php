
<?php

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../functions/auth_functions.php";
require_once __DIR__ . "/../../functions/permission_functions.php";
require_once __DIR__ . "/../../core/CSRF.php";

// Authentication and Role Check
$user = requireRole($conn, ["Admin", "Staff", "Viewer"]);

// Student View Permission
requirePermission($conn, $user, "student.view");

$baseUrl = "/InternshipTask/StudentManagementSystem";


// ==========================================
// SEARCH AND FILTERS
// ==========================================

$search = trim($_GET["search"] ?? "");
$courseFilter = trim($_GET["course"] ?? "");
$genderFilter = trim($_GET["gender"] ?? "");
$statusFilter = trim($_GET["status"] ?? "");
$sort = $_GET["sort"] ?? "newest";


// ==========================================
// FETCH COURSES
// ==========================================

$courseQuery = "
    SELECT id, course_name
    FROM courses
    ORDER BY course_name ASC
";

$courseResult = mysqli_query($conn, $courseQuery);

if (!$courseResult) {
    die("Course Query Failed");
}


// ==========================================
// ALLOWED SORTING OPTIONS
// ==========================================

$allowedSorts = [
    "newest" => "students.id DESC",
    "oldest" => "students.id ASC",
    "name_asc" => "students.first_name ASC, students.last_name ASC",
    "name_desc" => "students.first_name DESC, students.last_name DESC",
    "id_asc" => "students.id ASC",
    "id_desc" => "students.id DESC"
];


// Validate Sorting
if (!array_key_exists($sort, $allowedSorts)) {
    $sort = "newest";
}


// ==========================================
// MAIN STUDENT QUERY
// ==========================================

$sql = "
    SELECT
        students.id,
        students.first_name,
        students.last_name,
        students.email,
        students.phone,
        students.gender,
        students.status,
        students.photo,
        courses.course_name

    FROM students

    LEFT JOIN courses
    ON students.course_id = courses.id
";


// Dynamic Conditions
$conditions = [];
$params = [];
$types = "";


// ==========================================
// SEARCH STUDENT
// ==========================================

if ($search !== "") {

    $conditions[] = "(
        students.first_name LIKE ?
        OR students.last_name LIKE ?
        OR students.email LIKE ?
    )";

    $searchTerm = "%" . $search . "%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;

    $types .= "sss";
}


// ==========================================
// COURSE FILTER
// ==========================================

if (
    $courseFilter !== "" &&
    ctype_digit($courseFilter) &&
    (int) $courseFilter > 0
) {

    $conditions[] = "students.course_id = ?";

    $params[] = (int) $courseFilter;

    $types .= "i";
}


// ==========================================
// GENDER FILTER
// ==========================================

if (in_array($genderFilter, ["Male", "Female", "Other"], true)) {

    $conditions[] = "students.gender = ?";

    $params[] = $genderFilter;

    $types .= "s";
}


// ==========================================
// STATUS FILTER
// ==========================================

if (in_array($statusFilter, ["Active", "Inactive"], true)) {

    $conditions[] = "students.status = ?";

    $params[] = $statusFilter;

    $types .= "s";
}


// Apply Conditions
if (!empty($conditions)) {

    $sql .= " WHERE " . implode(" AND ", $conditions);

}


// Apply Sorting
$sql .= " ORDER BY " . $allowedSorts[$sort];


// ==========================================
// PREPARED STATEMENT
// ==========================================

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Query Preparation Failed");
}


// Bind Parameters
if (!empty($params)) {

    mysqli_stmt_bind_param(
        $stmt,
        $types,
        ...$params
    );

}


// Execute Query
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Student Query Failed");
}

?>



<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Management - Student Records</title>


    <!-- Bootstrap CSS -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">


    <!-- Bootstrap Icons -->

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">


    <!-- Custom CSS -->

    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">

</head>


<body>


    <!-- SIDEBAR -->

    <?php include __DIR__ . "/../../includes/sidebar.php"; ?>


    <div class="main-content">

        <div class="container-fluid">


            <!-- ======================================
             PAGE HEADER
        ======================================= -->

            <div class="d-flex justify-content-between align-items-center mb-4">

                <h2>Student Records</h2>


                <!-- ADD STUDENT BUTTON -->

                <?php if (hasPermission($conn, $user, "student.create")): ?>

                    <button type="button" class="btn btn-primary" onclick="openStudentFormModal(studentId)">

                        <i class="bi bi-plus-circle"></i>

                        Add Student

                    </button>

                <?php endif; ?>

            </div>



            <!-- ======================================
             SUCCESS MESSAGES
        ======================================= -->


            <?php if (isset($_GET["created"])): ?>

                <div class="alert alert-success alert-dismissible fade show">

                    Student created successfully.

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

                </div>

            <?php endif; ?>


            <?php if (isset($_GET["updated"])): ?>

                <div class="alert alert-success alert-dismissible fade show">

                    Student updated successfully.

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

                </div>

            <?php endif; ?>


            <?php if (isset($_GET["inactive"])): ?>

                <div class="alert alert-success alert-dismissible fade show">

                    Student status changed to Inactive successfully.

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

                </div>

            <?php endif; ?>


            <?php if (isset($_GET["active"])): ?>

                <div class="alert alert-success alert-dismissible fade show">

                    Student status changed to Active successfully.

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

                </div>

            <?php endif; ?>


            <?php if (isset($_GET["deleted"])): ?>

                <div class="alert alert-success alert-dismissible fade show">

                    Student deleted successfully.

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

                </div>

            <?php endif; ?>



            <!-- ======================================
             SEARCH AND FILTER CARD
        ======================================= -->

            <div class="card shadow-sm mb-4">

                <div class="card-header">

                    <h5 class="mb-0">
                        Search, Filter and Sort Students
                    </h5>

                </div>


                <div class="card-body">

                    <form method="GET" action="">


                        <div class="row g-3">


                            <!-- SEARCH -->

                            <div class="col-md-3">

                                <label class="form-label">
                                    Search Student
                                </label>

                                <input type="text" name="search" class="form-control" placeholder="Enter name or email"
                                    value="<?php echo htmlspecialchars($search); ?>">

                            </div>



                            <!-- COURSE FILTER -->

                            <div class="col-md-2">

                                <label class="form-label">
                                    Course
                                </label>

                                <select name="course" class="form-select">

                                    <option value="">
                                        All Courses
                                    </option>


                                    <?php while ($course = mysqli_fetch_assoc($courseResult)): ?>

                                        <option value="<?php echo (int) $course["id"]; ?>" <?php

                                        echo (
                                            $courseFilter === (string) $course["id"]
                                        ) ? "selected" : "";
                                        ?>
                                                            >

                                        <?php echo htmlspecialchars($course["course_name"]); ?>

                                        </option>

                                    <?php endwhile; ?>

                                </select>

                            </div>



                            <!-- GENDER FILTER -->

                            <div class="col-md-2">

                                <label class="form-label">
                                    Gender
                                </label>

                                <select name="gender" class="form-select">

                                    <option value="">
                                        All Genders
                                    </option>


                                    <option value="Male" <?php echo ($genderFilter === "Male") ? "selected" : ""; ?>
                                >
                                        Male
                                    </option>


                                    <option value="Female" <?php echo ($genderFilter === "Female") ? "selected" : ""; ?>
                                >
                                        Female
                                    </option>


                                    <option value="Other" <?php echo ($genderFilter === "Other") ? "selected" : ""; ?>
                                >
                                        Other
                                    </option>

                                </select>

                            </div>



                            <!-- STATUS FILTER -->

                            <div class="col-md-2">

                                <label class="form-label">
                                    Status
                                </label>

                                <select name="status" class="form-select">

                                    <option value="">
                                        All Status
                                    </option>


                                    <option value="Active" <?php echo ($statusFilter === "Active") ? "selected" : ""; ?>
                                >
                                        Active
                                    </option>


                                    <option value="Inactive"
                                        <?php echo ($statusFilter === "Inactive") ? "selected" : ""; ?>
                                >
                                        Inactive
                                    </option>

                                </select>

                            </div>



                            <!-- SORTING -->

                            <div class="col-md-3">

                                <label class="form-label">
                                    Sort By
                                </label>

                                <select name="sort" class="form-select">

                                    <option value="newest" <?php echo ($sort === "newest") ? "selected" : ""; ?>
                                >
                                        Newest First
                                    </option>


                                    <option value="oldest" <?php echo ($sort === "oldest") ? "selected" : ""; ?>
                                >
                                        Oldest First
                                    </option>


                                    <option value="name_asc" <?php echo ($sort === "name_asc") ? "selected" : ""; ?>
                                >
                                        Name A to Z
                                    </option>


                                    <option value="name_desc" <?php echo ($sort === "name_desc") ? "selected" : ""; ?>
                                >
                                        Name Z to A
                                    </option>


                                    <option value="id_asc" <?php echo ($sort === "id_asc") ? "selected" : ""; ?>
                                >
                                        ID Low to High
                                    </option>


                                    <option value="id_desc" <?php echo ($sort === "id_desc") ? "selected" : ""; ?>
                                >
                                        ID High to Low
                                    </option>

                                </select>

                            </div>


                        </div>



                        <!-- FILTER BUTTONS -->

                        <div class="mt-3">

                            <button type="submit" class="btn btn-primary">
                                Apply
                            </button>


                            <a href="<?php echo $baseUrl; ?>/admin/students/index.php" class="btn btn-secondary">
                                Reset All
                            </a>

                        </div>


                    </form>

                </div>

            </div>



            <!-- ======================================
             STUDENT RECORDS TABLE
        ======================================= -->

            <div class="card shadow-sm">

                <div class="card-header">

                    <h5 class="mb-0">
                        Student List
                    </h5>

                </div>


                <div class="card-body">

                    <div class="table-responsive">


                        <table class="table table-bordered table-hover align-middle">


                            <thead class="table-dark">

                                <tr>

                                    <th>ID</th>

                                    <th>Photo</th>

                                    <th>Student Name</th>

                                    <th>Email</th>

                                    <th>Phone</th>

                                    <th>Course</th>

                                    <th>Gender</th>

                                    <th>Status</th>

                                    <th>Action</th>

                                </tr>

                            </thead>



                            <tbody>


                                <?php

                                $srNo = 1;

                                if (mysqli_num_rows($result) > 0):

                                    while ($student = mysqli_fetch_assoc($result)):

                                        ?>


                                        <tr>


                                            <!-- SERIAL NUMBER -->

                                            <td>
                                        <?php echo $srNo++; ?>
                                            </td>



                                            <!-- STUDENT PHOTO -->

                                            <td>

                                        <?php if (!empty($student["photo"])): ?>

                                            <img
                                                src="<?php echo $baseUrl; ?>/uploads/student_photos/<?php echo rawurlencode(basename($student["photo"])); ?>"
                                                width="50" height="50" style="object-fit:cover;border-radius:50%;"
                                                alt="Student Photo">

                                        <?php else: ?>

                                            <span class="text-muted">
                                                No Photo
                                            </span>

                                        <?php endif; ?>

                                            </td>



                                            <!-- STUDENT NAME -->

                                            <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $student["first_name"] . " " . $student["last_name"]
                                        );

                                        ?>

                                            </td>



                                            <!-- EMAIL -->

                                            <td>

                                        <?php echo htmlspecialchars($student["email"]); ?>

                                            </td>



                                            <!-- PHONE -->

                                            <td>

                                        <?php echo htmlspecialchars($student["phone"] ?? ""); ?>

                                            </td>



                                            <!-- COURSE -->

                                            <td>

                                        <?php echo htmlspecialchars($student["course_name"] ?? "N/A"); ?>

                                            </td>



                                            <!-- GENDER -->

                                            <td>

                                        <?php echo htmlspecialchars($student["gender"] ?? "N/A"); ?>

                                            </td>



                                            <!-- STATUS -->

                                            <td>

                                        <?php if ($student["status"] === "Active"): ?>

                                            <span class="badge bg-success">
                                                Active
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-danger">
                                                Inactive
                                            </span>

                                        <?php endif; ?>

                                            </td>



                                            <!-- ACTION BUTTONS -->

                                            <td>


                                                <!-- VIEW BUTTON -->

                                                <button type="button" class="btn btn-info btn-sm mb-1"
                                                    onclick="viewStudent(<?php echo (int) $student['id']; ?>)">
                                                    View
                                                </button>



                                                <!-- EDIT BUTTON -->

                                        <?php if (hasPermission($conn, $user, "student.update")): ?>

                                            <button type="button" class="btn btn-warning btn-sm mb-1"
                                                onclick="openStudentFormModal(<?php echo (int) $student['id']; ?>)">
                                                Edit
                                            </button>

                                        <?php endif; ?>



                                                <!-- DELETE BUTTON -->

                                        <?php if (hasPermission($conn, $user, "student.delete")): ?>

                                            <form action="<?php echo $baseUrl; ?>/admin/students/delete.php" method="POST"
                                                style="display:inline;"
                                                onsubmit="return confirm('Are you sure you want to delete this student?');">


                                                <input type="hidden" name="student_id"
                                                    value="<?php echo (int) $student['id']; ?>">


                                                <input type="hidden" name="csrf_token"
                                                    value="<?php echo htmlspecialchars(generateCSRFToken()); ?>">


                                                <button type="submit" class="btn btn-danger btn-sm mb-1">
                                                    Delete
                                                </button>


                                            </form>

                                        <?php endif; ?>


                                            </td>


                                        </tr>


                                        <?php

                                    endwhile;

                                else:

                                    ?>


                                    <tr>

                                        <td colspan="9" class="text-center text-muted">


                                    <?php

                                    if (
                                        $search !== "" ||
                                        $courseFilter !== "" ||
                                        $genderFilter !== "" ||
                                        $statusFilter !== "" ||
                                        $sort !== "newest"
                                    ) {

                                        echo "No matching student records found.";

                                    } else {

                                        echo "No Student Records Found.";

                                    }

                                    ?>


                                        </td>

                                    </tr>


                                <?php endif; ?>


                            </tbody>

                        </table>


                    </div>

                </div>

            </div>


        </div>

    </div>



    <!-- ======================================
     ADD / EDIT STUDENT MODAL
     Reusable Separate File
======================================= -->

    <?php include __DIR__ . "/../../includes/student_form_modal.php"; ?>



    <!-- ======================================
     VIEW STUDENT MODAL
======================================= -->

    <div class="modal fade" id="studentViewModal" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">


                <div class="modal-header">

                    <h5 class="modal-title">
                        Student Profile
                    </h5>


                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

                </div>



                <div class="modal-body" id="studentModalBody">

                    <div class="text-center p-4">
                        Loading student details...
                    </div>

                </div>


            </div>

        </div>

    </div>



    <!-- ======================================
     JAVASCRIPT FILES
======================================= -->


    <!-- Bootstrap JavaScript -->



    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


    <!-- Reusable Add / Edit Student Modal -->

    <script src="<?php echo $baseUrl; ?>/assets/js/modal.js"></script>



    <script>
        // ==========================================
        // VIEW STUDENT DETAILS MODAL
        // ==========================================

        function viewStudent(studentId) {

            const modalElement = document.getElementById("studentViewModal");

            const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

            const modalBody = document.getElementById("studentModalBody");


            modalBody.innerHTML = `
        <div class="text-center p-4">
            Loading student details...
        </div>
    `;


            modal.show();


            fetch(
                "<?php echo $baseUrl; ?>/admin/students/view.php?id=" +
                    encodeURIComponent(studentId),
                {
                    method: "GET",
                    credentials: "same-origin"
                }
            )


                .then(response => {

                    if (!response.ok) {
                        throw new Error("Unable to load student details.");
                    }

                    return response.text();

                })


                .then(data => {

                    modalBody.innerHTML = data;

                })


                .catch(error => {

                    console.error(error);

                    modalBody.innerHTML = `
            <div class="alert alert-danger">
                Failed to load student details.
            </div>
        `;

                });

        }

        //   Suceess Msg


        document.addEventListener("DOMContentLoaded", function () {

            const url = new URL(window.location.href);

            const successParams = [
                "created",
                "updated",
                "inactive",
                "active",
                "deleted"
            ];

            let parameterFound = false;

            successParams.forEach(function (param) {
                if (url.searchParams.has(param)) {
                    url.searchParams.delete(param);
                    parameterFound = true;
                }
            });

            // Remove success parameters from URL
            if (parameterFound) {
                window.history.replaceState({}, document.title, url.toString());
            }

            // Hide success messages after 3 seconds
            const alerts = document.querySelectorAll(".alert-success");

            alerts.forEach(function (alert) {
                setTimeout(function () {
                    const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                    bsAlert.close();
                }, 3000);
            });

        });
    </script>



</body>

</html>


<?php

// ==========================================
// CLOSE DATABASE RESOURCES
// ==========================================

mysqli_free_result($result);

mysqli_stmt_close($stmt);

mysqli_free_result($courseResult);

mysqli_close($conn);

?>