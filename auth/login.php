
<?php

session_start();

require_once "../config/database.php";
require_once "../core/Auth.php";

// ==========================================
// CHECK ALREADY LOGGED IN USER
// ==========================================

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

    Auth::clearAccessTokenCookie();
}

// ==========================================
// NEW LOGIN FORM
// ==========================================

$message = $_SESSION["login_error"] ?? "";
unset($_SESSION["login_error"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";

    // ======================================
    // EMAIL AND PASSWORD VALIDATION
    // ======================================

    if ($email !== trim($email)) {

        $message = "Email must not contain leading or trailing spaces.";

    } elseif ($email === "" || $password === "") {

        $message = "Email and Password are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    } else {

        // ==================================
        // FETCH USER DETAILS
        // ==================================

        $sql = "SELECT
                    u.id,
                    u.name,
                    u.email,
                    u.password,
                    u.status,
                    r.role_name
                FROM users u
                INNER JOIN roles r ON u.role_id = r.id
                WHERE BINARY u.email = BINARY ?
                LIMIT 1";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            http_response_code(500);
            exit("Login query failed.");
        }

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

        // ==================================
        // VERIFY USER CREDENTIALS
        // ==================================

        if (mysqli_stmt_fetch($stmt)) {

            if (password_verify($password, $hashedPassword)) {

                if ($userStatus !== "Active") {

                    $message = "Your account is inactive.";

                } else {

                    // Generate JWT Access Token
                    $accessToken = Auth::generateAccessToken($userId);

                    if (Auth::setAccessTokenCookie($accessToken)) {

                        mysqli_stmt_close($stmt);
                        mysqli_close($conn);

                        // Role Based Redirection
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

        mysqli_stmt_close($stmt);
    }

    // ======================================
    // REDIRECT WITH ERROR MESSAGE
    // ======================================

    if (!empty($message)) {

        $_SESSION["login_error"] = $message;

        header("Location: login.php");
        exit;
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

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #0f172a, #1e3a8a, #2563eb);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 430px;
        }

        .login-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            background: #ffffff;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
        }

        .login-header {
            text-align: center;
            padding: 35px 25px 20px;
        }

        .login-logo {
            width: 75px;
            height: 75px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            border-radius: 20px;
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            color: #ffffff;
            font-size: 35px;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
        }

        .login-header h3 {
            font-weight: 700;
            color: #172554;
            margin-bottom: 8px;
        }

        .login-header p {
            color: #64748b;
            font-size: 14px;
        }

        .login-body {
            padding: 10px 35px 35px;
        }

        .form-label {
            font-weight: 600;
            color: #334155;
            font-size: 14px;
        }

        .input-group {
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            overflow: hidden;
            transition: 0.2s;
        }

        .input-group:focus-within {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .input-group-text {
            background: #f8fafc;
            border: none;
            color: #64748b;
            padding-left: 14px;
        }

        .input-group .form-control {
            border: none;
            box-shadow: none;
            padding: 12px 10px;
        }

        .input-group .form-control:focus {
            box-shadow: none;
        }

        .password-toggle {
            background: #f8fafc;
            border: none;
            color: #64748b;
            padding: 0 15px;
        }

        .password-toggle:hover {
            color: #2563eb;
            background: #eff6ff;
        }

        .login-btn {
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            border: none;
            border-radius: 9px;
            padding: 12px;
            font-weight: 600;
            letter-spacing: 0.3px;
            transition: all 0.3s ease;
        }

        .login-btn:hover {
            background: linear-gradient(135deg, #1d4ed8, #4338ca);
            transform: translateY(-2px);
            box-shadow: 0 7px 18px rgba(37, 99, 235, 0.3);
        }

        .login-footer {
            text-align: center;
            padding: 15px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            color: #64748b;
            font-size: 12px;
        }

        .login-error {
            border-radius: 9px;
            font-size: 14px;
        }

        @media (max-width: 480px) {
            .login-body {
                padding: 10px 22px 25px;
            }

            .login-header {
                padding-top: 28px;
            }
        }
    </style>

</head>

<body>

    <div class="login-wrapper">

        <div class="card login-card">

            <!-- LOGIN HEADER -->

            <div class="login-header">

                <div class="login-logo">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>

                <h3>Student Management</h3>

                <p class="mb-0">
                    Welcome back! Please login to your account.
                </p>

            </div>

            <!-- LOGIN BODY -->

            <div class="login-body">

                <!-- ERROR MESSAGE -->

                <?php if (!empty($message)): ?>

                    <div class="alert alert-danger login-error">

                        <i class="bi bi-exclamation-triangle-fill me-2"></i>

                    <?php echo htmlspecialchars($message); ?>

                    </div>

                <?php endif; ?>

                <!-- LOGIN FORM -->

                <form action="login.php" method="POST">

                    <!-- EMAIL -->

                    <div class="mb-3">

                        <label class="form-label">
                            Email Address
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="bi bi-envelope-fill"></i>
                            </span>

                            <input type="email" name="email" class="form-control" placeholder="Enter your email"
                                autocomplete="username" required>

                        </div>

                    </div>

                    <!-- PASSWORD -->

                    <div class="mb-4">

                        <label class="form-label">
                            Password
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="bi bi-lock-fill"></i>
                            </span>

                            <input type="password" name="password" id="password" class="form-control"
                                placeholder="Enter your password" autocomplete="current-password" required>

                            <button type="button" class="password-toggle" id="togglePassword"
                                aria-label="Show password">

                                <i class="bi bi-eye-slash" id="eyeIcon"></i>

                            </button>

                        </div>

                    </div>

                    <!-- LOGIN BUTTON -->

                    <div class="d-grid">

                        <button type="submit" name="login" class="btn btn-primary login-btn">

                            <i class="bi bi-box-arrow-in-right me-2"></i>

                            Login to Dashboard

                        </button>

                    </div>

                </form>

            </div>

            <!-- FOOTER -->

            <div class="login-footer">

                <i class="bi bi-shield-lock-fill me-1"></i>

                Secure Student Management System

            </div>

        </div>

    </div>

    <!-- PASSWORD TOGGLE -->

    <script>
        const passwordInput = document.getElementById("password");
        const togglePassword = document.getElementById("togglePassword");
        const eyeIcon = document.getElementById("eyeIcon");

        togglePassword.addEventListener("click", function () {

            const isPasswordHidden = passwordInput.type === "password";

            if (isPasswordHidden) {

                // Show Password
                passwordInput.type = "text";

                eyeIcon.classList.remove("bi-eye-slash");
                eyeIcon.classList.add("bi-eye");

                togglePassword.setAttribute("aria-label", "Hide password");

            } else {

                // Hide Password
                passwordInput.type = "password";

                eyeIcon.classList.remove("bi-eye");
                eyeIcon.classList.add("bi-eye-slash");

                togglePassword.setAttribute("aria-label", "Show password");

            }

        });
    </script>

</body>

</html>
