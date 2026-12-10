<?php
session_start();

// Only users with a pending MFA challenge can access this page
if (empty($_SESSION['mfa_challenge_id'])) {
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

    <title>Verify Login - Vellum Trading</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="container mt-5">

    <div class="row justify-content-center">

        <div class="col-md-5">

            <div class="card shadow p-4">

                <h2 class="text-center">
                    Verify Your Identity
                </h2>

                <p class="text-center text-muted">
                    We sent a six-digit verification code
                    to your registered email address.
                </p>

                <form id="otpForm">

                    <label for="otp" class="form-label">
                        Verification Code
                    </label>

                    <input
                        type="text"
                        id="otp"
                        name="otp"
                        class="form-control text-center"
                        placeholder="000000"
                        maxlength="6"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        autocomplete="one-time-code"
                        required
                    >

                    <button
                        type="submit"
                        class="btn btn-primary w-100 mt-3">
                        Verify Code
                    </button>

                </form>

                <div id="otpMessage"
                     class="mt-3 text-center"
                     role="status">
                </div>

                <p class="text-center mt-3">
                    Didn't receive a code?
                </p>

                <button
                    type="button"
                    id="resendOTP"
                    class="btn btn-outline-secondary w-100">
                    Resend Code
                </button>

            </div>

        </div>

    </div>

</div>

<script src="otp.js"></script>

</body>
</html>
