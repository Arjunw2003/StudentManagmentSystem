
<?php

require_once dirname(__DIR__) . "/vendor/autoload.php";

// Load .env file from project root
$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

// Database configuration
$host = $_ENV["DB_HOST"] ?? "localhost";
$username = $_ENV["DB_USERNAME"] ?? "";
$password = $_ENV["DB_PASSWORD"] ?? "";
$database = $_ENV["DB_NAME"] ?? "";
$port = (int) ($_ENV["DB_PORT"] ?? 3307);

// Validate configuration
if (empty($username) || empty($database)) {
    die("Database configuration missing. Please check your .env file.");
}

// Create database connection
$conn = new mysqli(
    $host,
    $username,
    $password,
    $database,
    $port
);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed.");
}

// Set character encoding
$conn->set_charset("utf8mb4");

?>
