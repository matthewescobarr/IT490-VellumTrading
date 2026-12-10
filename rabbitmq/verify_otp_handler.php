<?php

function verifyOTP($userId, $challengeId, $submittedOTP, PDO $pdo)
{
    try {

        if (!preg_match('/^\d{6}$/', $submittedOTP)) {
            return [
                "success" => false,
                "message" => "Invalid verification code."
            ];
        }

        // Lock the challenge while validating it
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT *
            FROM mfa_challenges
            WHERE challenge_id = ?
            AND user_id = ?
            AND verified = 0
            AND expires_at > UTC_TIMESTAMP()
            AND attempts < 5
            FOR UPDATE
        ");

        $stmt->execute([
            $challengeId,
            $userId
        ]);

        $challenge = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$challenge) {
            $pdo->rollBack();

            return [
                "success" => false,
                "message" => "Code expired or invalid. Request a new code."
            ];
        }

        // Verify submitted code against stored hash
        if (!password_verify(
            $submittedOTP,
            $challenge['otp_hash']
        )) {

            $stmt = $pdo->prepare("
                UPDATE mfa_challenges
                SET attempts = attempts + 1
                WHERE challenge_id = ?
            ");

            $stmt->execute([$challengeId]);

            $pdo->commit();

            return [
                "success" => false,
                "message" => "Incorrect verification code."
            ];
        }

        // Mark challenge as verified
        $stmt = $pdo->prepare("
            UPDATE mfa_challenges
            SET verified = 1
            WHERE challenge_id = ?
            AND verified = 0
        ");

        $stmt->execute([$challengeId]);

        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();

            return [
                "success" => false,
                "message" => "Verification failed."
            ];
        }

        $pdo->commit();

        return [
            "success" => true,
            "message" => "OTP verified successfully."
        ];

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log("OTP verification error: " . $e->getMessage());

        return [
            "success" => false,
            "message" => "Unable to verify code."
        ];
    }
}
