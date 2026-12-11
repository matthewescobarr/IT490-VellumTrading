<?php

require_once __DIR__ . '/mailer.php';

function generateOTP($userId, $email, PDO $pdo)
{
    try {

        // Generate random six-digit OTP
        $otp = (string) random_int(100000, 999999);

        // Hash the OTP
        $otpHash = password_hash(
            $otp,
            PASSWORD_DEFAULT
        );

        // Invalidate previous unused challenges
        $stmt = $pdo->prepare("
            DELETE FROM mfa_challenges
            WHERE user_id = ?
            AND verified = 0
        ");

        $stmt->execute([$userId]);

        // Store new challenge
        $stmt = $pdo->prepare("
            INSERT INTO mfa_challenges
                (user_id, otp_hash, expires_at)
            VALUES
                (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 MINUTE))
        ");

        $stmt->execute([
            $userId,
            $otpHash
        ]);

        $challengeId = $pdo->lastInsertId();

        // Email OTP
        if (!sendOTPEmail($email, $otp)) {

            $stmt = $pdo->prepare("
                DELETE FROM mfa_challenges
                WHERE challenge_id = ?
            ");

            $stmt->execute([$challengeId]);

            return [
                "success" => false,
                "message" => "Unable to send verification email."
            ];
        }

        return [
            "success" => true,
            "challenge_id" => $challengeId,
            "message" => "OTP sent successfully."
        ];

    } catch (Throwable $e) {

        error_log("OTP generation error: " . $e->getMessage());

        return [
            "success" => false,
            "message" => "Unable to generate OTP."
        ];
    }
}
