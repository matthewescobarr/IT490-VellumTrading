document.addEventListener("DOMContentLoaded", () => {

    const form = document.getElementById("otpForm");
    const otpInput = document.getElementById("otp");
    const message = document.getElementById("otpMessage");
    const resendButton = document.getElementById("resendOTP");

    form.addEventListener("submit", async (event) => {

        event.preventDefault();

        const otp = otpInput.value.trim();

        if (!/^\d{6}$/.test(otp)) {
            message.textContent =
                "Please enter a valid six-digit code.";
            return;
        }

        try {

            message.textContent = "Verifying code...";

            const response = await fetch(
                "verify_otp_proxy.php",
                {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({ otp })
                }
            );

            const result = await response.json();

            if (result.success) {

                window.location.href = "dashboard.php";

            } else {

                message.textContent =
                    result.message || "Verification failed.";

                otpInput.value = "";
            }

        } catch (error) {

            message.textContent =
                "Unable to verify your code. Please try again.";

            console.error(error);
        }
    });

    resendButton.addEventListener("click", async () => {

        try {

            resendButton.disabled = true;
            message.textContent = "Requesting a new code...";

            const response = await fetch(
                "resend_otp_proxy.php",
                {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({})
                }
            );

            const result = await response.json();

            message.textContent = result.message;

        } catch (error) {

            message.textContent =
                "Unable to resend verification code.";

        } finally {

            resendButton.disabled = false;
        }
    });

});
