<?php

require_once __DIR__ . "/../config/jwt_config.php";
require_once __DIR__ . "/../vendor/autoload.php";

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Auth
{
    // Generate Access Token
    public static function generateAccessToken($userId)
    {
        $issuedAt = time();

        $payload = [
            "iss" => JWT_ISSUER,
            "aud" => JWT_AUDIENCE,
            "iat" => $issuedAt,
            "nbf" => $issuedAt,
            "exp" => $issuedAt + ACCESS_TOKEN_EXPIRY,
            "sub" => (string) $userId
        ];

        return JWT::encode(
            $payload,
            JWT_SECRET,
            "HS256"
        );
    }


    // Verify Access Token
    public static function verifyAccessToken($token)
    {
        try {

            $decoded = JWT::decode(
                $token,
                new Key(JWT_SECRET, "HS256")
            );

            // Check Issuer
            if ($decoded->iss !== JWT_ISSUER) {
                return false;
            }

            // Check Audience
            if ($decoded->aud !== JWT_AUDIENCE) {
                return false;
            }

            // Check User ID
            if (!isset($decoded->sub) || !ctype_digit((string) $decoded->sub)) {
                return false;
            }

            return $decoded;

        } catch (Throwable $e) {

            return false;

        }
    }


    // Set Access Token Cookie
    public static function setAccessTokenCookie($token)
    {
        return setcookie("access_token", $token, [
            "expires" => time() + ACCESS_TOKEN_EXPIRY,
            "path" => "/",
            "secure" => false,
            "httponly" => true,
            "samesite" => "Lax"
        ]);
    }


    // Get Access Token from Cookie
    public static function getAccessToken()
    {
        return $_COOKIE["access_token"] ?? null;
    }


    // Clear Access Token Cookie
    public static function clearAccessTokenCookie()
    {
        return setcookie("access_token", "", [
            "expires" => time() - 3600,
            "path" => "/",
            "secure" => false,
            "httponly" => true,
            "samesite" => "Lax"
        ]);
    }
}

?>