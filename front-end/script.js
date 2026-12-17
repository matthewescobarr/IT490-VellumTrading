<?php

session_start();

// User must have a pending MFA challenge
if (!isset($_SESSION['mfa_pending']) ||
    $_SESSION['mfa_pending'] !== true) {

    header("Location: login.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Vellum Trading | Verify Identity</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">

</head>

<body>

<main class="container min-vh-100 d-flex justify-content-start align-items-center">

    <div class="card login-card p-4 p-md-5 w-100">

        <!-- Branding -->
        <div class="mb-4">

            <h1 class="fw-bold">
                Vellum Trading
            </h1>

            <p class="text-muted">
                Protecting your account with multi-factor authentication.
            </p>

        </div>

        <!-- Verification Header -->
        <h2 class="h4 mb-3">
            Verify Your Identity
        </h2>

        <p class="text-muted">
            We've sent a six-digit verification code to your registered email address.
        </p>

        <!-- OTP Form -->
        <form id="otpForm">

            <div class="mb-3">

                <label for="otp" class="form-label">
                    Verification Code
                </label>

                <input
                    type="text"
                    class="form-control text-center"
                    id="otp"
                    name="otp"
                    placeholder="Enter 6-digit code"
                    maxlength="6"
                    minlength="6"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    pattern="[0-9]{6}"
                    required
                    autofocus
                >

            </div>

            <!-- Verify Button -->
            <button
                type="submit"
                class="btn btn-primary w-100"
                id="verifyButton">

                Verify Code

            </button>

        </form>

        <!-- OTP Response Message -->
        <div
            id="otpMessage"
            class="mt-3"
            role="alert"
            aria-live="polite">
        </div>

        <!-- Back to Login -->
        <div class="mt-3 text-center">

            <a href="login.php" id="backToLogin">
                Back to Login
            </a>

        </div>

    </div>

</main>

<!-- OTP JavaScript -->
<script src="otp.js"></script>

</body>

</html>