document.addEventListener("DOMContentLoaded", function () {

    const otpForm = document.getElementById("otpForm");
    const otpInput = document.getElementById("otp");
    const otpMessage = document.getElementById("otpMessage");

    const verifyButton = document.getElementById("verifyButton");
    const resendButton = document.getElementById("resendOTP");

    const challengeId = sessionStorage.getItem("mfaChallengeId");

    // Check for pending challenge
    if (!challengeId) {
        window.location.href = "login.php";
        return;
    }

    // VERIFY OTP
    otpForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        const otp = otpInput.value.trim();

        if (!/^\d{6}$/.test(otp)) {

            otpMessage.textContent =
                "Please enter a valid six-digit code.";

            return;
        }

        verifyButton.disabled = true;
        verifyButton.textContent = "Verifying...";

        otpMessage.textContent = "";

        try {

            const response = await fetch(
                "/verify_otp_handler.php",
                {
                    method: "POST",

                    headers: {
                        "Content-Type": "application/json"
                    },

                    credentials: "same-origin",

                    body: JSON.stringify({
                        challenge_id: challengeId,
                        otp: otp
                    })
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {

                throw new Error(
                    result.message || "Incorrect verification code."
                );
            }

            // OTP was verified.
            // Now establish the authenticated session.

            if (!result.sessionKey) {

                throw new Error(
                    "Verification succeeded, but no session was returned."
                );
            }

            const sessionResponse = await fetch(
                "setSession.php",
                {
                    method: "POST",

                    credentials: "same-origin",

                    headers: {
                        "Content-Type": "application/json"
                    },

                    body: JSON.stringify({
                        sessionKey: result.sessionKey
                    })
                }
            );

            const sessionResult = await sessionResponse.json();

            if (!sessionResponse.ok || !sessionResult.success) {

                throw new Error(
                    sessionResult.message ||
                    "Unable to establish your session."
                );
            }

            // Clear pending challenge
            sessionStorage.removeItem("mfaChallengeId");

            // Redirect to dashboard
            window.location.href = "index.php";

        } catch (error) {

            console.error("OTP verification error:", error);

            otpMessage.textContent =
                error.message || "Unable to verify OTP.";

            otpInput.value = "";

            verifyButton.disabled = false;
            verifyButton.textContent = "Verify Code";
        }

    });

    // Back to login
    document.getElementById("backToLogin")
        .addEventListener("click", function () {

            sessionStorage.removeItem("mfaChallengeId");

        });

});
