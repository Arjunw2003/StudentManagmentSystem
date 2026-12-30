<?php

/*
    Check Whether User Has Permission
*/
function hasPermission($conn, array $user, string $permissionName): bool
{
    // 1. Validate User ID
    if (empty($user["id"]) || empty($permissionName)) {
        return false;
    }

    $userId = (int) $user["id"];

    // 2. Admin Has All Permissions
    if ($user["role_name"] === "Admin") {
        return true;
    }

    // 3. Check User-Specific Permission
    $sql = "SELECT up.effect
            FROM user_permissions up
            INNER JOIN permissions p
                ON up.permission_id = p.id
            WHERE up.user_id = ?
            AND p.permission_name = ?
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param(
        $stmt,
        "is",
        $userId,
        $permissionName
    );

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return false;
    }

    mysqli_stmt_bind_result($stmt, $effect);

    $overrideFound = mysqli_stmt_fetch($stmt);

    mysqli_stmt_close($stmt);

    // 4. User Override Has Priority
    if ($overrideFound) {

        if ($effect === "allow") {
            return true;
        }

        if ($effect === "deny") {
            return false;
        }
    }

    // 5. Check Role Default Permission
    $sql = "SELECT rp.permission_id
            FROM role_permissions rp
            INNER JOIN users u
                ON rp.role_id = u.role_id
            INNER JOIN permissions p
                ON rp.permission_id = p.id
            WHERE u.id = ?
            AND p.permission_name = ?
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param(
        $stmt,
        "is",
        $userId,
        $permissionName
    );

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return false;
    }

    mysqli_stmt_store_result($stmt);

    $hasRolePermission = mysqli_stmt_num_rows($stmt) > 0;

    mysqli_stmt_close($stmt);

    return $hasRolePermission;
}


/*
    Require Permission to Access Page
*/
function requirePermission($conn, array $user, string $permissionName)
{
    if (!hasPermission($conn, $user, $permissionName)) {

        http_response_code(403);

        require_once __DIR__ . "/../errors/403.php";

        exit;
    }
}

?>