<?php

require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendOTPEmail($recipientEmail, $otp)
{
    $mail = new PHPMailer(true);

    try {

        // Load SMTP settings
        $config = parse_ini_file(__DIR__ . '/email.ini', true);

	$smtp = $config['smtp'] ?? [];

        if (
            !$config ||
            empty($smtp['username']) ||
            empty($smtp['password'])
        ) {
            error_log("Email configuration missing.");
            return false;
        }

        // Gmail SMTP settings
        $mail->isSMTP();
        $mail->Host = $smtp['host'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $smtp['username'];
        $mail->Password = $smtp['password'];
	$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
	$mail->Port = (int)($smtp['port'] ?? 587);

        // Sender and recipient
        $mail->setFrom($smtp['username'], 'Vellum Trading');

        $mail->addAddress($recipientEmail);

        // Email content
        $mail->isHTML(true);

        $mail->Subject =
            'Vellum Trading - Login Verification Code';

        $mail->Body = "
            <div style='font-family:Arial;padding:20px;'>
                <h2>Vellum Trading</h2>

                <h3>Multi-Factor Authentication</h3>

                <p>Your login verification code is:</p>

                <h2 style='letter-spacing:8px;'>
                    {$otp}
                </h2>

                <p>Your code expires in 5 minutes.</p>

                <p>
                    If you did not attempt a login,
                    please ignore this email.
                </p>
            </div>
        ";

        $mail->AltBody =
            "Your Vellum Trading verification code is: "
            . $otp
            . ". It expires in 5 minutes.";

        $mail->send();

        return true;

    } catch (Exception $e) {

        error_log(
            "OTP email failed: " . $mail->ErrorInfo
        );

        return false;
    }
}

?>
