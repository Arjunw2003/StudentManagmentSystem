<?php

// Start PHP Session
function startCSRFSession()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Generate CSRF Token
function generateCSRFToken()
{
    startCSRFSession();

    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

// Verify CSRF Token
function verifyCSRFToken($token)
{
    startCSRFSession();

    if (
        empty($_SESSION["csrf_token"]) ||
        empty($token)
    ) {
        return false;
    }

    return hash_equals($_SESSION["csrf_token"], $token);
}

?>