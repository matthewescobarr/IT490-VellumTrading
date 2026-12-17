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

        // 1. Send credentials to backend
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

        console.log("LOGIN HTTP STATUS:", response.status);
        console.log("LOGIN RESPONSE:", result);
        console.log("LOGIN SUCCESS:", result.success);
        console.log("MFA REQUIRED:", result.mfa_required);
        console.log("CHALLENGE ID:", result.challenge_id);
        console.log("HTTP STATUS:", response.status);
        console.log("RESPONSE DATA:", result);
        console.log("SUCCESS VALUE:", result.success);


        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "Login failed."
            );
        }


        // 2. Check MFA response
        if (result.mfa_required === true && result.challenge_id) {

            // Establish pending MFA PHP session
            const sessionResponse = await fetch("setSession.php", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    mfa_required: true,
                    challenge_id: result.challenge_id
                })
            });

            const sessionResult = await sessionResponse.json();

            if (!sessionResponse.ok || !sessionResult.success) {
                throw new Error(
                    sessionResult.message ||
                    "Could not establish MFA session."
                );
            }


            // 3. Save challenge ID
            sessionStorage.setItem(
                "mfaChallengeId",
                result.challenge_id
            );


            // 4. Redirect to OTP page
            window.location.href = "/verify_otp.php";

            return;

        } else {
            throw new Error(
                "The server did not return a valid MFA challenge."
            );
        }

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
