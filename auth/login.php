<?php

session_start();

require_once "../config/database.php";
require_once "../core/Auth.php";



// Check Already Logged In User

$token = Auth::getAccessToken();

if (!empty($token)) {

    $decoded = Auth::verifyAccessToken($token);

    if ($decoded) {

        $tokenHash = hash("sha256", $token);

        $sql = "SELECT id
                FROM revoked_access_tokens
                WHERE token_hash = ?
                LIMIT 1";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            http_response_code(500);
            exit("Authentication check failed.");
        }

        mysqli_stmt_bind_param($stmt, "s", $tokenHash);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        $isRevoked = mysqli_stmt_num_rows($stmt) > 0;

        mysqli_stmt_close($stmt);

        if (!$isRevoked) {

            $userId = (int) $decoded->sub;

            $sql = "SELECT u.status, r.role_name
                    FROM users u
                    INNER JOIN roles r ON u.role_id = r.id
                    WHERE u.id = ?
                    LIMIT 1";

            $stmt = mysqli_prepare($conn, $sql);

            if (!$stmt) {
                http_response_code(500);
                exit("User verification failed.");
            }

            mysqli_stmt_bind_param($stmt, "i", $userId);
            mysqli_stmt_execute($stmt);

            mysqli_stmt_bind_result($stmt, $status, $role);

            if (mysqli_stmt_fetch($stmt) && $status === "Active") {

                mysqli_stmt_close($stmt);

                if ($role === "Admin") {
                    header("Location: ../admin/dashboard.php");
                    exit;
                }

                if ($role === "Staff") {
                    header("Location: ../staff/dashboard.php");
                    exit;
                }

                if ($role === "Viewer") {
                    header("Location: ../viewer/dashboard.php");
                    exit;
                }

            } else {
                mysqli_stmt_close($stmt);
            }

        }
    }
    // Invalid or revoked token
    Auth::clearAccessTokenCookie();
}



// New Login Form

$message = $_SESSION["login_error"] ?? "";
unset($_SESSION["login_error"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 1. Get Form Data
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    // 2. Validate Input
    if (empty($email) || empty($password)) {

        $message = "Email and Password are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    } else {

        // 3. Find User in Database
        $sql = "SELECT
                    u.id,
                    u.name,
                    u.email,
                    u.password,
                    u.status,
                    r.role_name
                FROM users u
                INNER JOIN roles r ON u.role_id = r.id
                WHERE u.email = ?
                LIMIT 1";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param($stmt, "s", $email);

        mysqli_stmt_execute($stmt);

        mysqli_stmt_bind_result(
            $stmt,
            $userId,
            $userName,
            $userEmail,
            $hashedPassword,
            $userStatus,
            $roleName
        );

        // 4. Check User Exists
        if (mysqli_stmt_fetch($stmt)) {

            // 5. Verify Password
            if (password_verify($password, $hashedPassword)) {

                // 6. Check Account Status
                if ($userStatus !== "Active") {

                    $message = "Your account is inactive.";


                } else {

                    // 7. Generate JWT Access Token
                    $accessToken = Auth::generateAccessToken($userId);

                    // 8. Set HttpOnly Cookie
                    if (Auth::setAccessTokenCookie($accessToken)) {

                        // 9. Redirect According to Role
                        mysqli_stmt_close($stmt);
                        mysqli_close($conn);

                        if ($roleName === "Admin") {

                            header("Location: ../admin/dashboard.php");
                            exit;

                        } elseif ($roleName === "Staff") {

                            header("Location: ../staff/dashboard.php");
                            exit;

                        } elseif ($roleName === "Viewer") {

                            header("Location: ../viewer/dashboard.php");
                            exit;

                        } else {

                            Auth::clearAccessTokenCookie();
                            $message = "Invalid user role.";

                        }

                    } else {

                        $message = "Unable to create login cookie.";

                    }
                }

            } else {

                $message = "Invalid email or password.";

            }

        } else {

            $message = "Invalid email or password.";

        }

        if (!empty($message)) {

            $_SESSION["login_error"] = $message;

            header("Location: login.php");
            exit;
        }

        mysqli_stmt_close($stmt);
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Student Management System</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body>

    <div class="container">

        <div class="row justify-content-center align-items-center min-vh-100">

            <div class="col-md-5 col-lg-4">

                <div class="card login-card shadow-lg">

                    <div class="card-body p-4">

                        <div class="text-center mb-4">
                            <h3 class="fw-bold">Student Management </h3>
                            <p class="text-muted">Login to your account </p>
                        </div>

                        <?php if (!empty($message)): ?>

                            <div class="alert alert-danger">
                                <?php echo htmlspecialchars($message); ?>
                            </div>

                        <?php endif; ?>

                        <!-- Login Form -->

                        <form action="login.php" method="POST">

                            <!-- Email -->

                            <div class="mb-3">

                                <label class="form-label">
                                    Email Address
                                </label>

                                <input type="email" name="email" class="form-control" placeholder="Enter your email"
                                    required>

                            </div>


                            <!-- Password -->

                            <div class="mb-3">

                                <label class="form-label">
                                    Password
                                </label>

                                <div class="input-group">

                                    <input type="password" name="password" id="password" class="form-control"
                                        placeholder="Enter your password" required>

                                    <button type="button" class="btn btn-outline-secondary" id="togglePassword">
                                        <i class="bi bi-eye" id="eyeIcon"></i>
                                    </button>

                                </div>

                            </div>


                            <!-- Login Button -->

                            <div class="d-grid">

                                <button type="submit" name="login" class="btn btn-primary">
                                    Login
                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>
    <script>

        const passwordInput = document.getElementById("password");
        const togglePassword = document.getElementById("togglePassword");
        const eyeIcon = document.getElementById("eyeIcon");

        togglePassword.addEventListener("click", function () {

            if (passwordInput.type === "password") {

                passwordInput.type = "text";

                eyeIcon.classList.remove("bi-eye");
                eyeIcon.classList.add("bi-eye-slash");

            } else {

                passwordInput.type = "password";

                eyeIcon.classList.remove("bi-eye-slash");
                eyeIcon.classList.add("bi-eye");

            }

        });

    </script>
</body>

</html>