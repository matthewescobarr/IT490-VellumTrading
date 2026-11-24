<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Vellum Trading | Login</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <!-- Login Page -->
    <main class="container min-vh-100 d-flex justify-content-start align-items-center">

        <div class="card login-card p-4 p-md-5 w-100">

            <!-- Branding -->
            <div class="mb-4">

                <h1 class="fw-bold">
                    Vellum Trading
                </h1>

                <p class="text-muted">
                    Welcome back! Sign in to your account.
                </p>

            </div>

            <!-- Login Heading -->
            <h2 class="h4 mb-4">
                Login
            </h2>

            <!-- Login Form -->
            <form id="loginForm">

                <!-- Email -->
                <div class="mb-3">

                    <label for="email" class="form-label">
                        Email
                    </label>

                    <input
                        type="email"
                        class="form-control"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        required
                    >

                </div>

                <!-- Password -->
                <div class="mb-4">

                    <label for="password" class="form-label">
                        Password
                    </label>

                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                    >

                </div>

                <!-- Login Button -->
                <button
                    type="submit"
                    class="btn btn-primary w-100"
                >
                    Login
                </button>

            </form>

            <!-- Login Success/Error Message -->
            <p
                id="loginMessage"
                class="mt-3 text-start"
                role="status"
                aria-live="polite"
            ></p>

            <!-- Registration Link -->
            <div class="mt-3">

                <p class="mb-0">
                    Don't have an account yet?

                    <a href="register.php">
                        Create an account
                    </a>
                </p>

            </div>

        </div>

    </main>

    <!-- Existing JavaScript -->
    <script src="script.js"></script>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>