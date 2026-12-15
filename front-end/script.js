document.addEventListener("DOMContentLoaded", function () {

    // LOGIN FORM
    const loginForm = document.getElementById("loginForm");

    if (loginForm) {

        loginForm.addEventListener("submit", async function (event) {

            event.preventDefault();

            const email = document.getElementById("email").value.trim();
            const password = document.getElementById("password").value;
            const loginMessage = document.getElementById("loginMessage");
            const loginButton = loginForm.querySelector(
                'button[type="submit"]'
            );

            loginMessage.textContent = "";

            if (!email || !password) {
                loginMessage.textContent =
                    "Please enter your email and password.";
                return;
            }

            loginButton.disabled = true;
            loginButton.textContent = "Signing in...";

            try {

                // Send credentials to backend
                const response = await fetch("/login_handler.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    credentials: "same-origin",
                    body: JSON.stringify({
                        email: email,
                        password: password
                    })
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(
                        result.message || "Login failed."
                    );
                }

                // MFA must be completed before creating a session
                if (!result.mfa_required || !result.challenge_id) {
                    throw new Error(
                        "The server did not return a valid MFA challenge."
                    );
                }

                // Store the pending challenge identifier
                sessionStorage.setItem(
                    "mfaChallengeId",
                    result.challenge_id
                );

                // Redirect to OTP verification
                window.location.href = "verify_otp.php";

            } catch (error) {

                console.error("Login error:", error);

                loginMessage.textContent =
                    error.message || "Unable to log in.";

                loginButton.disabled = false;
                loginButton.textContent = "Login";
            }

        });
    }


    // REGISTRATION FORM
    // Keep your existing registration code below this point.

    const registerForm = document.getElementById("registerForm");

    if (registerForm) {

        registerForm.addEventListener("submit", function (event) {

            event.preventDefault();

            const name = document.getElementById("name").value.trim();
            const email = document.getElementById("email").value.trim();
            const password = document.getElementById("password").value;
            const confirmPassword =
                document.getElementById("confirmPassword").value;

            const registerMessage =
                document.getElementById("registerMessage");

            registerMessage.textContent = "";

            if (!name || !email || !password || !confirmPassword) {
                registerMessage.textContent =
                    "Please fill everything out.";
                return;
            }

            if (password !== confirmPassword) {
                registerMessage.textContent =
                    "Passwords do not match.";
                return;
            }

            fetch("/register_handler.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    name: name,
                    email: email,
                    password: password
                })
            })

            .then(function (response) {
                return response.json();
            })

            .then(function (result) {

                if (result.success) {

                    registerMessage.textContent =
                        "Registration successful! Redirecting to login...";

                    setTimeout(function () {
                        window.location.href = "login.php";
                    }, 1500);

                } else {

                    registerMessage.textContent =
                        result.message ||
                        "User already exists. Please login.";
                }
            })

            .catch(function (error) {

                console.error("Registration error:", error);

                registerMessage.textContent =
                    "Unable to register. Please try again.";
            });

        });
    }

});
