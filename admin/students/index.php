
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
    LEFT JOIN courses ON students.course_id = courses.id
";

$conditions = [];
$params = [];
$types = "";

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

if (
    $courseFilter !== "" &&
    ctype_digit($courseFilter) &&
    (int) $courseFilter > 0
) {
    $conditions[] = "students.course_id = ?";
    $params[] = (int) $courseFilter;
    $types .= "i";
}

if (in_array($genderFilter, ["Male", "Female", "Other"], true)) {
    $conditions[] = "students.gender = ?";
    $params[] = $genderFilter;
    $types .= "s";
}

if (in_array($statusFilter, ["Active", "Inactive"], true)) {
    $conditions[] = "students.status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY " . $allowedSorts[$sort];

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Query Preparation Failed");
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Student Query Failed");
}

// ==========================================
// STATISTICS
// ==========================================

$statsQuery = "
    SELECT
        COUNT(*) AS total_students,
        SUM(status = 'Active') AS active_students,
        SUM(status = 'Inactive') AS inactive_students
    FROM students
";

$statsResult = mysqli_query($conn, $statsQuery);

if (!$statsResult) {
    die("Statistics Query Failed");
}

$stats = mysqli_fetch_assoc($statsResult);

$totalStudents = (int) ($stats["total_students"] ?? 0);
$activeStudents = (int) ($stats["active_students"] ?? 0);
$inactiveStudents = (int) ($stats["inactive_students"] ?? 0);

mysqli_free_result($statsResult);

// Generate CSRF token once
$csrfToken = generateCSRFToken();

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
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.6/css/dataTables.bootstrap5.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">

    <style>
        /* Student Form Modal */
        #studentFormModal .student-form-modal-content {
            height: 90vh;
            overflow: hidden;
        }

        /* Header Fixed */
        #studentFormModal .modal-header {
            flex-shrink: 0;
        }

        /* Parent Body - No Scroll */
        #studentFormModal .student-form-modal-body {
            flex: 1;
            min-height: 0;
            overflow: hidden !important;
        }

        /* Iframe */
        #studentFormModal #studentFormFrame {
            display: block;
            width: 100%;
            height: 100%;
            border: none;
            overflow: auto;
        }


        /* Student Filter - Fixed Compact Layout */

        .student-filter-card {
            padding: 12px 14px;
            width: 100%;
            overflow: hidden;
        }

        .student-filter-row {
            display: grid;
            grid-template-columns: 1.5fr repeat(4, minmax(100px, 1fr)) auto;
            gap: 8px;
            align-items: center;
            width: 100%;
        }

        .filter-search,
        .filter-field {
            min-width: 0;
            width: 100%;
        }

        .student-filter-row .form-control,
        .student-filter-row .form-select {
            width: 100%;
            height: 36px;
            min-height: 36px;
            padding: 5px 9px;
            font-size: 12px;
        }

        .filter-actions {
            display: flex;
            gap: 6px;
            white-space: nowrap;
        }

        .filter-actions .btn {
            height: 36px;
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 7px;
        }

        /* Tablet */
        @media (max-width: 1100px) {
            .student-filter-row {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .filter-search {
                grid-column: span 2;
            }
        }

        /* Mobile */
        @media (max-width: 576px) {
            .student-filter-row {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .filter-search {
                grid-column: span 2;
            }

            .filter-actions {
                grid-column: span 2;
            }

            .filter-actions .btn {
                flex: 1;
            }
        }

        /* DataTables Dropdown Fix */
        .student-page .dt-length select,
        .student-page .dt-container .dt-input {
            width: auto;
            min-width: 65px;
            height: 36px;
            padding: 5px 28px 5px 10px;
            margin: 0 6px;
            font-size: 13px;
            border: 1px solid #dce2eb;
            border-radius: 8px;
            cursor: pointer;
            vertical-align: middle;
        }

        /* Dropdown Arrow Position */
        .student-page .dt-length select {
            background-position: right 9px center;
            background-size: 12px;
        }
    </style>

</head>

<body>

    <!-- SIDEBAR -->
    <?php include __DIR__ . "/../../includes/sidebar.php"; ?>

    <div class="main-content">

        <div class="container-fluid student-page">

            <!-- ======================================
                 PAGE HEADER
            ====================================== -->

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

                <div>

                    <h2 class="page-heading">
                        <i class="bi bi-mortarboard-fill me-2 text-primary"></i>
                        Student Records
                    </h2>

                    <p class="page-subtitle mb-0">
                        Manage, search and monitor all student information.
                    </p>

                </div>

                <?php if (hasPermission($conn, $user, "student.create")): ?>

                    <button type="button" class="btn btn-primary px-4 py-2" onclick="openStudentFormModal()">

                        <i class="bi bi-plus-circle me-1"></i>
                        Add Student

                    </button>

                <?php endif; ?>

            </div>

            <!-- ======================================
                 SUCCESS MESSAGES
            ====================================== -->

            <?php if (isset($_GET["created"])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Student created successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET["updated"])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Student updated successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET["inactive"])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Student status changed to Inactive successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET["active"])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Student status changed to Active successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET["deleted"])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Student deleted successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- ======================================
                 STATISTICS CARDS
            ====================================== -->


            <div class="row g-2 mb-3">

                <!-- Total Students -->
                <div class="col-xl-4 col-md-4 col-6">
                    <div class="stat-card stat-blue">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon icon-blue">
                                    <i class="bi bi-people-fill"></i>
                                </div>

                                <div>
                                    <div class="stat-label">Total Students</div>
                                    <div class="stat-number">
                                        <?php echo $totalStudents; ?>
                                    </div>
                                </div>
                            </div>

                            <span class="stat-badge badge-blue">All Records</span>

                        </div>
                    </div>
                </div>

                <!-- Active Students -->
                <div class="col-xl-4 col-md-4 col-6">
                    <div class="stat-card stat-green">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon icon-green">
                                    <i class="bi bi-person-check-fill"></i>
                                </div>

                                <div>
                                    <div class="stat-label">Active Students</div>
                                    <div class="stat-number">
                                        <?php echo $activeStudents; ?>
                                    </div>
                                </div>
                            </div>

                            <span class="stat-badge badge-green">Active</span>

                        </div>
                    </div>
                </div>

                <!-- Inactive Students -->
                <div class="col-xl-4 col-md-4 col-6">
                    <div class="stat-card stat-red">

                        <div class="d-flex align-items-center justify-content-between">

                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon icon-red">
                                    <i class="bi bi-person-x-fill"></i>
                                </div>

                                <div>
                                    <div class="stat-label">Inactive Students</div>
                                    <div class="stat-number">
                                        <?php echo $inactiveStudents; ?>
                                    </div>
                                </div>
                            </div>

                            <span class="stat-badge badge-red">Inactive</span>

                        </div>
                    </div>
                </div>

            </div>



            <!-- ======================================
                 STUDENT RECORDS TABLE
            ====================================== -->


            <div class="custom-card">

                <!-- CARD HEADER -->
                <div class="custom-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">

                    <h5>
                        <i class="bi bi-table text-primary me-2"></i>
                        Student List
                    </h5>

                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="bi bi-people me-1"></i>
                        <?php echo mysqli_num_rows($result); ?> Records Found
                    </span>

                </div>

                <!-- TABLE FILTERS -->
                <div class="student-table-filters">

                    <!-- SEARCH -->
                    <div class="filter-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="studentSearch" class="form-control" placeholder="Search student...">
                    </div>

                    <!-- COURSE FILTER -->
                    <select id="courseFilter" class="form-select">
                        <option value="">All Courses</option>
                    </select>

                    <!-- GENDER FILTER -->
                    <select id="genderFilter" class="form-select">
                        <option value="">All Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>

                    <!-- STATUS FILTER -->
                    <select id="statusFilter" class="form-select">
                        <option value="">All Status</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>

                    <!-- RESET -->
                    <button type="button" id="resetStudentFilters" class="btn btn-light">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </button>

                </div>

                <!-- STUDENT TABLE -->
                <div class="table-responsive">

                    <table id="studentTable" class="table student-table align-middle">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Photo</th>
                                <th>Student Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Course</th>
                                <th>Gender</th>
                                <th>Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php

                            $srNo = 1;

                            while ($student = mysqli_fetch_assoc($result)):
                                ?>

                                <tr>

                                    <!-- ID -->
                                    <td class="fw-semibold">
                                <?php echo $srNo++; ?>
                                    </td>

                                    <!-- PHOTO -->
                                    <td>
                                <?php if (!empty($student["photo"])): ?>

                                    <img
                                        src="<?php echo $baseUrl; ?>/uploads/student_photos/<?php echo rawurlencode(basename($student["photo"])); ?>"
                                        class="student-photo" alt="Student Photo">

                                <?php else: ?>

                                    <div
                                        class="student-photo d-flex align-items-center justify-content-center bg-light">
                                        <i class="bi bi-person text-secondary fs-5"></i>
                                    </div>

                                <?php endif; ?>
                                    </td>

                                    <!-- NAME -->
                                    <td>
                                        <div class="student-name">
                                <?php

                                echo htmlspecialchars(
                                    $student["first_name"] . " " . $student["last_name"]
                                );
                                ?>
                                        </div>

                                        <small class="text-muted">
                                            ID: <?php echo (int) $student["id"]; ?>
                                        </small>
                                    </td>

                                    <!-- EMAIL -->
                                    <td>
                                <?php echo htmlspecialchars($student["email"]); ?>
                                    </td>

                                    <!-- PHONE -->
                                    <td>
                                <?php echo htmlspecialchars($student["phone"] ?? "N/A"); ?>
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

                                    <span class="status-badge status-active">
                                        <i class="bi bi-check-circle-fill me-1"></i>
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="status-badge status-inactive">
                                        <i class="bi bi-x-circle-fill me-1"></i>
                                        Inactive
                                    </span>

                                <?php endif; ?>
                                    </td>

                                    <!-- ACTIONS -->
                                    <td class="text-center">

                                        <!-- VIEW -->
                                        <button type="button" class="action-btn action-view" title="View Student"
                                            onclick="viewStudent(<?php echo (int) $student['id']; ?>)">
                                            <i class="bi bi-eye-fill"></i>
                                        </button>

                                        <!-- EDIT -->
                                <?php if (hasPermission($conn, $user, "student.update")): ?>

                                    <button type="button" class="action-btn action-edit" title="Edit Student"
                                        onclick="openStudentFormModal(<?php echo (int) $student['id']; ?>)">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>

                                <?php endif; ?>

                                        <!-- DELETE -->
                                <?php if (hasPermission($conn, $user, "student.delete")): ?>

                                    <form action="<?php echo $baseUrl; ?>/admin/students/delete.php" method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Are you sure you want to delete this student?');">

                                        <input type="hidden" name="student_id"
                                            value="<?php echo (int) $student['id']; ?>">

                                        <input type="hidden" name="csrf_token"
                                            value="<?php echo htmlspecialchars($csrfToken); ?>">

                                        <button type="submit" class="action-btn action-delete" title="Delete Student">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>

                                    </form>

                                <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            </div>


        </div>

    </div>

    <!-- ======================================
         ADD / EDIT STUDENT MODAL
    ====================================== -->

    <?php include __DIR__ . "/../../includes/student_form_modal.php"; ?>

    <!-- ======================================
         VIEW STUDENT MODAL
    ====================================== -->

    <div class="modal fade" id="studentViewModal" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">
                        <i class="bi bi-person-vcard me-2 text-primary"></i>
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
         JAVASCRIPT
    ====================================== -->

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.min.js"></script>

    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.bootstrap5.min.js"></script>

    <script src="<?php echo $baseUrl; ?>/assets/js/modal.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="<?php echo $baseUrl; ?>/assets/js/modal.js"></script>

    <script>
        // ==========================================
        // STUDENT DATATABLE
        // ==========================================

        document.addEventListener("DOMContentLoaded", function () {


            const studentTable = new DataTable("#studentTable", {

                pageLength: 5,
                lengthMenu: [5, 10, 25, 50],

                searching: true,
                ordering: true,
                paging: true,
                info: true,
                autoWidth: false,

                order: [],

                layout: {
                    topStart: "pageLength",
                    topEnd: null,
                    bottomStart: "info",
                    bottomEnd: "paging"
                },

                columnDefs: [
                    {
                        orderable: false,
                        targets: [1, 8]
                    }
                ],

                language: {
                    lengthMenu: "Show _MENU_ students",
                    info: "Showing _START_ to _END_ of _TOTAL_ students",
                    infoEmpty: "No students available",
                    zeroRecords: "No matching students found",
                    emptyTable: "No student records available"
                }
            });


            // SEARCH FILTER
            document.getElementById("studentSearch").addEventListener("input", function () {
                studentTable.search(this.value).draw();
            });


            // AUTOMATIC COURSE DROPDOWN
            const courseFilter = document.getElementById("courseFilter");

            const courses = studentTable
                .column(5)
                .nodes()
                .toArray()
                .map(cell => cell.textContent.trim())
                .filter(course => course !== "" && course !== "N/A");

            const uniqueCourses = [...new Set(courses)].sort();

            uniqueCourses.forEach(course => {
                courseFilter.add(new Option(course, course));
            });


            // COURSE FILTER
            courseFilter.addEventListener("change", function () {
                studentTable.column(5).search(this.value, {
                    exact: true
                }).draw();
            });


            // GENDER FILTER
            document.getElementById("genderFilter").addEventListener("change", function () {
                studentTable.column(6).search(this.value, {
                    exact: true
                }).draw();
            });


            // STATUS FILTER
            document.getElementById("statusFilter").addEventListener("change", function () {
                studentTable.column(7).search(this.value, {
                    exact: true
                }).draw();
            });


            // RESET FILTERS
            document.getElementById("resetStudentFilters").addEventListener("click", function () {

                document.getElementById("studentSearch").value = "";
                document.getElementById("courseFilter").value = "";
                document.getElementById("genderFilter").value = "";
                document.getElementById("statusFilter").value = "";

                studentTable.search("");
                studentTable.columns().search("");

                studentTable.draw();
            });


        });
        // ==========================================
        // VIEW STUDENT DETAILS MODAL
        // ==========================================

        function viewStudent(studentId) {

            const modalElement = document.getElementById("studentViewModal");

            const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

            const modalBody = document.getElementById("studentModalBody");

            modalBody.innerHTML = `
                <div class="text-center p-4">
                    <div class="spinner-border text-primary mb-3"></div>
                    <p class="text-muted mb-0">Loading student details...</p>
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
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Failed to load student details.
                    </div>
                `;

                });

        }

        // ==========================================
        // SUCCESS MESSAGE HANDLING
        // ==========================================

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

            if (parameterFound) {

                window.history.replaceState(
                    {},
                    document.title,
                    url.toString()
                );

            }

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
