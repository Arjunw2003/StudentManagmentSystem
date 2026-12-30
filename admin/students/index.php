
<?php

require_once "../../config/database.php";
require_once "../../functions/auth_functions.php";
require_once "../../functions/permission_functions.php";
require_once "../../core/CSRF.php";

$user = requireRole($conn, ["Admin", "Staff", "Viewer"]);


// Check whether the logged-in user has student.view permission.
requirePermission($conn, $user, "student.view");


$baseUrl = "/InternshipTask/StudentManagementSystem";



// Search keyword
$search = trim($_GET["search"] ?? "");

// Course filter
$courseFilter = trim($_GET["course"] ?? "");

// Gender filter
$genderFilter = trim($_GET["gender"] ?? "");

// Status filter
$statusFilter = trim($_GET["status"] ?? "");

// Sorting option
$sort = $_GET["sort"] ?? "newest";


$courseQuery = "SELECT id, course_name
                FROM courses
                ORDER BY course_name ASC";

$courseResult = mysqli_query($conn, $courseQuery);

if (!$courseResult) {
    die("Course Query Failed");
}


// Only these predefined SQL ORDER BY clauses are allowed.
// User input is never directly inserted into SQL.

$allowedSorts = [

    "newest" => "students.id DESC",

    "oldest" => "students.id ASC",

    "name_asc" => "students.first_name ASC, students.last_name ASC",

    "name_desc" => "students.first_name DESC, students.last_name DESC",

    "id_asc" => "students.id ASC",

    "id_desc" => "students.id DESC"

];


// Validate sorting option
if (!array_key_exists($sort, $allowedSorts)) {

    $sort = "newest";

}


// ======================================================
// 8. MAIN STUDENT SELECT QUERY
// ======================================================

// Fetch student information and course name.

$sql = "SELECT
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
            ON students.course_id = courses.id";


// ======================================================
// 9. CREATE DYNAMIC WHERE CONDITIONS
// ======================================================

// Store conditions, parameters and parameter types.

$conditions = [];

$params = [];

$types = "";


// ======================================================
// 10. STUDENT SEARCH FUNCTIONALITY
// ======================================================

// Search student by first name, last name or email.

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


// ======================================================
// 11. COURSE FILTER FUNCTIONALITY
// ======================================================

// Filter students according to selected course ID.

if (
    $courseFilter !== "" &&
    ctype_digit($courseFilter) &&
    (int)$courseFilter > 0
) {

    $conditions[] = "students.course_id = ?";

    $params[] = (int)$courseFilter;

    $types .= "i";

}


// ======================================================
// 12. GENDER FILTER FUNCTIONALITY
// ======================================================

// Filter students by Male, Female or Other.

if (in_array($genderFilter, ["Male", "Female", "Other"], true)) {

    $conditions[] = "students.gender = ?";

    $params[] = $genderFilter;

    $types .= "s";

}


// ======================================================
// 13. STATUS FILTER FUNCTIONALITY
// ======================================================

// Filter students by Active or Inactive status.

if (in_array($statusFilter, ["Active", "Inactive"], true)) {

    $conditions[] = "students.status = ?";

    $params[] = $statusFilter;

    $types .= "s";

}


// ======================================================
// 14. APPLY ALL SEARCH AND FILTER CONDITIONS
// ======================================================

// Combine multiple conditions using AND.

if (!empty($conditions)) {

    $sql .= " WHERE " . implode(" AND ", $conditions);

}


// ======================================================
// 15. STUDENT SORTING FUNCTIONALITY
// ======================================================

// Apply selected sorting option.

$sql .= " ORDER BY " . $allowedSorts[$sort];


// ======================================================
// 16. PREPARED STATEMENT EXECUTION
// ======================================================

// Prepare SQL query to prevent SQL injection.

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    die("Query Preparation Failed");

}


// Bind parameters when filters are applied.

if (!empty($params)) {

    mysqli_stmt_bind_param(
        $stmt,
        $types,
        ...$params
    );

}


// Execute query.

mysqli_stmt_execute($stmt);


// Fetch result.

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

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- Custom Project CSS -->

    <link
        rel="stylesheet"
        href="<?php echo $baseUrl; ?>/assets/css/style.css"
    >

</head>

<body>


<?php include "../../includes/sidebar.php"; ?>


<div class="main-content">

    <div class="container-fluid">


        <div class="d-flex justify-content-between align-items-center mb-4">

            <h2>Student Records</h2>



            <?php if (hasPermission($conn, $user, "student.create")): ?>

                <a
                    href="<?php echo $baseUrl; ?>/admin/students/create.php"
                    class="btn btn-primary"
                >

                    <i class="bi bi-plus-circle"></i>
                    Add Student

                </a>

            <?php endif; ?>

        </div>


        <!-- Student deleted message -->

        <?php if (isset($_GET["deleted"])): ?>

            <div class="alert alert-success alert-dismissible fade show">

                Student deleted successfully.

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>


        <!-- Student updated message -->

        <?php if (isset($_GET["updated"])): ?>

            <div class="alert alert-success alert-dismissible fade show">

                Student updated successfully.

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>


        <!-- ==================================================
             21. SEARCH, FILTER AND SORT FORM
        =================================================== -->

        <div class="card shadow-sm mb-4">

            <div class="card-header">

                <h5 class="mb-0">
                    Search, Filter and Sort Students
                </h5>

            </div>


            <div class="card-body">

                <form method="GET" action="">


                    <div class="row g-3">


                        <!-- ==================================
                             21.1 SEARCH BY NAME OR EMAIL
                        =================================== -->

                        <div class="col-md-3">

                            <label class="form-label">
                                Search Student
                            </label>

                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Enter name or email"
                                value="<?php echo htmlspecialchars($search); ?>"
                            >

                        </div>


                        <!-- ==================================
                             21.2 COURSE FILTER DROPDOWN
                        =================================== -->

                        <div class="col-md-2">

                            <label class="form-label">
                                Course
                            </label>

                            <select
                                name="course"
                                class="form-select"
                            >

                                <option value="">
                                    All Courses
                                </option>


                                <?php while ($course = mysqli_fetch_assoc($courseResult)): ?>

                                    <option
                                        value="<?php echo (int)$course["id"]; ?>"
                                        <?php
                                        echo (
                                            $courseFilter === (string)$course["id"]
                                        ) ? "selected" : "";
                                        ?>
                                    >

                                        <?php echo htmlspecialchars($course["course_name"]); ?>

                                    </option>

                                <?php endwhile; ?>

                            </select>

                        </div>


                        <!-- ==================================
                             21.3 GENDER FILTER DROPDOWN
                        =================================== -->

                        <div class="col-md-2">

                            <label class="form-label">
                                Gender
                            </label>

                            <select
                                name="gender"
                                class="form-select"
                            >

                                <option value="">
                                    All Genders
                                </option>


                                <option
                                    value="Male"
                                    <?php echo ($genderFilter === "Male") ? "selected" : ""; ?>
                                >
                                    Male
                                </option>


                                <option
                                    value="Female"
                                    <?php echo ($genderFilter === "Female") ? "selected" : ""; ?>
                                >
                                    Female
                                </option>


                                <option
                                    value="Other"
                                    <?php echo ($genderFilter === "Other") ? "selected" : ""; ?>
                                >
                                    Other
                                </option>

                            </select>

                        </div>


                        <!-- ==================================
                             21.4 STATUS FILTER DROPDOWN
                        =================================== -->

                        <div class="col-md-2">

                            <label class="form-label">
                                Status
                            </label>

                            <select
                                name="status"
                                class="form-select"
                            >

                                <option value="">
                                    All Status
                                </option>


                                <option
                                    value="Active"
                                    <?php echo ($statusFilter === "Active") ? "selected" : ""; ?>
                                >
                                    Active
                                </option>


                                <option
                                    value="Inactive"
                                    <?php echo ($statusFilter === "Inactive") ? "selected" : ""; ?>
                                >
                                    Inactive
                                </option>

                            </select>

                        </div>


                        <!-- ==================================
                             21.5 SORTING DROPDOWN
                        =================================== -->

                        <div class="col-md-3">

                            <label class="form-label">
                                Sort By
                            </label>

                            <select
                                name="sort"
                                class="form-select"
                            >

                                <option
                                    value="newest"
                                    <?php echo ($sort === "newest") ? "selected" : ""; ?>
                                >
                                    Newest First
                                </option>


                                <option
                                    value="oldest"
                                    <?php echo ($sort === "oldest") ? "selected" : ""; ?>
                                >
                                    Oldest First
                                </option>


                                <option
                                    value="name_asc"
                                    <?php echo ($sort === "name_asc") ? "selected" : ""; ?>
                                >
                                    Name A to Z
                                </option>


                                <option
                                    value="name_desc"
                                    <?php echo ($sort === "name_desc") ? "selected" : ""; ?>
                                >
                                    Name Z to A
                                </option>


                                <option
                                    value="id_asc"
                                    <?php echo ($sort === "id_asc") ? "selected" : ""; ?>
                                >
                                    ID Low to High
                                </option>


                                <option
                                    value="id_desc"
                                    <?php echo ($sort === "id_desc") ? "selected" : ""; ?>
                                >
                                    ID High to Low
                                </option>

                            </select>

                        </div>


                    </div>


                    <!-- ==================================
                         21.6 FILTER AND RESET BUTTONS
                    =================================== -->

                    <div class="mt-3">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            Apply

                        </button>


                        <a
                            href="<?php echo $baseUrl; ?>/admin/students/index.php"
                            class="btn btn-secondary"
                        >

                            Reset All

                        </a>

                    </div>


                </form>

            </div>

        </div>


        <!-- ==================================================
             22. STUDENT RECORDS TABLE
        =================================================== -->

        <div class="card shadow-sm">

            <div class="card-header">

                <h5 class="mb-0">
                    Student List
                </h5>

            </div>


            <div class="card-body">

                <div class="table-responsive">


                    <table class="table table-bordered table-hover align-middle">


                        <!-- TABLE HEADER -->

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


                        <!-- TABLE BODY -->

                        <tbody>


                        <?php

                        // Serial number starts from 1.
                        $srNo = 1;


                        // Check whether records are available.

                        if (mysqli_num_rows($result) > 0):


                            // Display student records one by one.

                            while ($student = mysqli_fetch_assoc($result)):

                        ?>


                            <tr>


                                <!-- ==================================
                                     22.1 SERIAL NUMBER
                                =================================== -->

                                <td>

                                    <?php echo $srNo++; ?>

                                </td>


                                <!-- ==================================
                                     22.2 STUDENT PHOTO
                                =================================== -->

                                <td>

                                    <?php if (!empty($student["photo"])): ?>

                                        <img
                                            src="<?php echo $baseUrl; ?>/uploads/student_photos/<?php echo htmlspecialchars(basename($student["photo"])); ?>"
                                            width="50"
                                            height="50"
                                            style="object-fit: cover; border-radius: 50%;"
                                            alt="Student Photo"
                                        >

                                    <?php else: ?>

                                        <span class="text-muted">
                                            No Photo
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- ==================================
                                     22.3 STUDENT FULL NAME
                                =================================== -->

                                <td>

                                    <?php

                                    echo htmlspecialchars(
                                        $student["first_name"] . " " . $student["last_name"]
                                    );

                                    ?>

                                </td>


                                <!-- ==================================
                                     22.4 STUDENT EMAIL
                                =================================== -->

                                <td>

                                    <?php echo htmlspecialchars($student["email"]); ?>

                                </td>


                                <!-- ==================================
                                     22.5 STUDENT PHONE
                                =================================== -->

                                <td>

                                    <?php echo htmlspecialchars($student["phone"] ?? ""); ?>

                                </td>


                                <!-- ==================================
                                     22.6 STUDENT COURSE
                                =================================== -->

                                <td>

                                    <?php echo htmlspecialchars($student["course_name"] ?? "N/A"); ?>

                                </td>


                                <!-- ==================================
                                     22.7 STUDENT GENDER
                                =================================== -->

                                <td>

                                    <?php echo htmlspecialchars($student["gender"] ?? "N/A"); ?>

                                </td>


                                <!-- ==================================
                                     22.8 STUDENT STATUS
                                =================================== -->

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


                                <!-- ==================================
                                     22.9 STUDENT ACTION BUTTONS
                                =================================== -->

                                <td>


                                    <!-- VIEW STUDENT BUTTON -->

                                    <button
                                        type="button"
                                        class="btn btn-info btn-sm"
                                        onclick="viewStudent(<?php echo (int)$student['id']; ?>)">
                                        View
                                    </button>


                                    <!-- EDIT STUDENT BUTTON -->

                                    <?php if (hasPermission($conn, $user, "student.update")): ?>

                                 <a href="create.php?id=<?php echo (int)$student['id']; ?>"
                                    class="btn btn-warning btn-sm">
                                    Edit
                                </a>

                                    <?php endif; ?>


                                    <!-- DELETE STUDENT BUTTON -->

                                    <?php if (hasPermission($conn, $user, "student.delete")): ?>


                                        <form
                                            action="<?php echo $baseUrl; ?>/admin/students/delete.php"
                                            method="POST"
                                            style="display: inline;"
                                            onsubmit="return confirm('Are you sure you want to delete this student?');"
                                        >


                                            <!-- Actual database student ID -->

                                            <input
                                                type="hidden"
                                                name="student_id"
                                                value="<?php echo (int)$student['id']; ?>"
                                            >


                                            <!-- CSRF Security Token -->

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo htmlspecialchars(generateCSRFToken()); ?>"
                                            >


                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-danger mb-1"
                                            >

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


                            <!-- NO RECORD FOUND MESSAGE -->

                            <tr>

                                <td
                                    colspan="9"
                                    class="text-center text-muted"
                                >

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


<!-- Student View Modal -->
<div class="modal fade" id="studentViewModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">Student Profile</h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close">
                </button>

            </div>

            <div class="modal-body" id="studentModalBody">

                <div class="text-center p-4">
                    Loading student details...
                </div>

            </div>

        </div>

    </div>

</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Student Modal Script -->
<script>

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

    fetch("view.php?id=" + encodeURIComponent(studentId), {
        method: "GET",
        credentials: "same-origin"
    })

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

        modalBody.innerHTML = `
            <div class="alert alert-danger">
                Failed to load student details.
            </div>
        `;

    });

}

</script>

<!-- ======================================================
     23. BOOTSTRAP JAVASCRIPT
======================================================= -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


</body>

</html>


<?php

// ======================================================
// 24. CLOSE DATABASE RESOURCES
// ======================================================

mysqli_free_result($result);

mysqli_stmt_close($stmt);

mysqli_free_result($courseResult);

mysqli_close($conn);

?>
