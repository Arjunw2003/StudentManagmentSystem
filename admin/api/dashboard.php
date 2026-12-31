
<?php

// 1. Required Files
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../functions/auth_functions.php";
require_once __DIR__ . "/../../functions/permission_functions.php";

// 2. Admin Authentication
$user = requireRole($conn, ["Admin"]);


// 3. Project Base URL
$baseUrl = "/InternshipTask/StudentManagementSystem";


// 4. Initialize Statistics
$totalStudents = 0;
$totalUsers = 0;
$activeStudents = 0;
$inactiveStudents = 0;


// 5. Fetch Dashboard Statistics
$statsQuery = "
    SELECT
        (SELECT COUNT(*) FROM students) AS total_students,

        (SELECT COUNT(*)
         FROM users u
         INNER JOIN roles r ON u.role_id = r.id
         WHERE r.role_name != 'Admin') AS total_users,

        (SELECT COUNT(*)
         FROM students
         WHERE status = 'Active') AS active_students,

        (SELECT COUNT(*)
         FROM students
         WHERE status = 'Inactive') AS inactive_students
";

$statsResult = mysqli_query($conn, $statsQuery);

if (!$statsResult) {
    http_response_code(500);
    exit("Unable to load dashboard statistics.");
}


// 6. Store Statistics
$stats = mysqli_fetch_assoc($statsResult);

$totalStudents = (int) $stats["total_students"];
$totalUsers = (int) $stats["total_users"];
$activeStudents = (int) $stats["active_students"];
$inactiveStudents = (int) $stats["inactive_students"];

mysqli_free_result($statsResult);


// 7. Permission Checks
$canViewStudents = hasPermission(
    $conn,
    $user,
    "student.view"
);

$canViewUsers = hasPermission(
    $conn,
    $user,
    "user.view"
);

// 9. Close Database Connection
mysqli_close($conn);

?>
