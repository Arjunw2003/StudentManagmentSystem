<?php

require_once __DIR__ . "/../core/Auth.php";

/*
    Base URL
*/
define(
    "LOGIN_URL",
    "/InternshipTask/StudentManagementSystem/auth/login.php"
);

/*
    Clear Authentication Cookies
*/
function clearAuthCookies()
{
    Auth::clearAccessTokenCookie();
}

/*
    Redirect to Login Page
*/
function redirectToLogin()
{
    header("Location: " . LOGIN_URL);
    exit;
}

/*
    Show Unauthorized Access Page
*/
function showForbiddenPage()
{
    http_response_code(403);

    require __DIR__ . "/../errors/403.php";

    exit;
}

/*
    Check Authentication and Role
*/
function requireRole($conn, array $allowedRoles)
{
    // 1. Get Access Token
    $token = Auth::getAccessToken();

    // 2. Check Token Exists
    if (empty($token)) {
        redirectToLogin();
    }

    // 3. Verify JWT Token
    $decoded = Auth::verifyAccessToken($token);

    if (!$decoded) {
        clearAuthCookies();
        redirectToLogin();
    }

    // 4. Check Revoked Token
    $tokenHash = hash("sha256", $token);

    $revokeSql = "SELECT id
                  FROM revoked_access_tokens
                  WHERE token_hash = ?
                  LIMIT 1";

    $revokeStmt = mysqli_prepare($conn, $revokeSql);

    if (!$revokeStmt) {
        http_response_code(500);
        exit("Token verification failed.");
    }

    mysqli_stmt_bind_param($revokeStmt, "s", $tokenHash);

    if (!mysqli_stmt_execute($revokeStmt)) {
        mysqli_stmt_close($revokeStmt);
        http_response_code(500);
        exit("Token verification failed.");
    }

    mysqli_stmt_store_result($revokeStmt);

    $isRevoked = mysqli_stmt_num_rows($revokeStmt) > 0;

    mysqli_stmt_close($revokeStmt);

    if ($isRevoked) {
        clearAuthCookies();
        redirectToLogin();
    }

    // 5. Get User ID
    $userId = (int) $decoded->sub;

    // 6. Fetch Current User
    $sql = "SELECT
                u.id,
                u.name,
                u.email,
                u.status,
                r.role_name
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            WHERE u.id = ?
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        http_response_code(500);
        exit("Database query failed.");
    }

    mysqli_stmt_bind_param($stmt, "i", $userId);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        http_response_code(500);
        exit("Database query failed.");
    }

    mysqli_stmt_bind_result(
        $stmt,
        $dbUserId,
        $dbUserName,
        $dbUserEmail,
        $dbUserStatus,
        $dbRoleName
    );

    $user = null;

    if (mysqli_stmt_fetch($stmt)) {
        $user = [
            "id" => $dbUserId,
            "name" => $dbUserName,
            "email" => $dbUserEmail,
            "status" => $dbUserStatus,
            "role_name" => $dbRoleName
        ];
    }

    mysqli_stmt_close($stmt);

    // 7. Check User Exists and Active
    if (!$user || $user["status"] !== "Active") {
        clearAuthCookies();
        redirectToLogin();
    }

    // 8. Check Allowed Role
    if (!in_array($user["role_name"], $allowedRoles, true)) {
        showForbiddenPage();
    }

    // 9. Return Authenticated User
    return $user;
}

?>