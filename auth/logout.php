<?php

require_once "../config/database.php";
require_once "../core/Auth.php";
require_once "../core/CSRF.php";

// 1. Allow Only POST Request
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method Not Allowed");
}

// 2. Get CSRF Token
$csrfToken = $_POST["csrf_token"] ?? "";

// 3. Verify CSRF Token
if (!verifyCSRFToken($csrfToken)) {
    http_response_code(403);
    exit("Invalid CSRF Token.");
}

// 4. Get Current Access Token
$accessToken = Auth::getAccessToken();

// 5. Verify Token
$decoded = Auth::verifyAccessToken($accessToken);

// 6. Revoke Access Token
if ($decoded) {

    // Generate SHA-256 Hash
    $tokenHash = hash("sha256", $accessToken);

    // Get Token Expiry
    $tokenExpiry = date("Y-m-d H:i:s", $decoded->exp);

    // Insert Token Hash into Database
    $sql = "INSERT IGNORE INTO revoked_access_tokens
            (token_hash, expires_at)
            VALUES (?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        http_response_code(500);
        exit("Unable to prepare token revocation.");
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $tokenHash,
        $tokenExpiry
    );

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        http_response_code(500);
        exit("Unable to revoke access token.");
    }

    mysqli_stmt_close($stmt);
}

// 7. Clear Access Token Cookie
Auth::clearAccessTokenCookie();

// 8. Destroy PHP Session
$_SESSION = [];

if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        [
            "expires" => time() - 3600,
            "path" => $params["path"],
            "domain" => $params["domain"],
            "secure" => $params["secure"],
            "httponly" => $params["httponly"],
            "samesite" => $params["samesite"] ?? "Lax"
        ]
    );
}

session_destroy();

// 9. Close Database Connection
mysqli_close($conn);

// 10. Redirect to Login Page
header("Location: login.php");
exit;

?>