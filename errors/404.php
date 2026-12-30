<?php
http_response_code(404);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;
        }

        .error-box {
            background: white;
            padding: 45px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
        }

        .error-code {
            font-size: 90px;
            font-weight: bold;
            color: #dc3545;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="error-box">
            <div class="error-code">404</div>

            <h2>Page Not Found!</h2>

            <p class="text-muted">
                Sorry, the page you are looking for does not exist.
            </p>

            <a href="/InternshipTask/StudentManagementSystem/" class="btn btn-primary mt-3">
                Back to Home
            </a>
        </div>
    </div>

</body>

</html>