
<?php

require_once dirname(__DIR__) . "/vendor/autoload.php";

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

define("JWT_SECRET", $_ENV["JWT_SECRET"] ?? "");
define("JWT_ISSUER", "StudentManagementSystem");
define("JWT_AUDIENCE", "StudentManagementSystemUsers");
define("ACCESS_TOKEN_EXPIRY", 3600);

?>
