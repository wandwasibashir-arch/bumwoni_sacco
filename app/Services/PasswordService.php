<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use App\Helpers\Env;
use App\Helpers\Session;
use PDO;
use RuntimeException;
use Throwable;

final class PasswordService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Change the password of a logged-in user.
     */
    public function change(
        int $userId,
        string $currentPassword,
        string $newPassword,
        string $confirmation
    ): void {
        if (strlen($newPassword) < 12) {
            throw new RuntimeException(
                'Your new password must contain at least 12 characters.'
            );
        }

        if ($newPassword !== $confirmation) {
            throw new RuntimeException(
                'Password confirmation does not match.'
            );
        }

        $stmt = $this->db->prepare(
            'SELECT password_hash
             FROM users
             WHERE user_id = :user_id
             LIMIT 1'
        );

        $stmt->execute(['user_id' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$user ||
            !password_verify($currentPassword, $user['password_hash'])
        ) {
            throw new RuntimeException(
                'Your current password is incorrect.'
            );
        }

        if (password_verify($newPassword, $user['password_hash'])) {
            throw new RuntimeException(
                'Choose a different password from your current password.'
            );
        }

        $update = $this->db->prepare(
            'UPDATE users
             SET password_hash = :password_hash,
                 must_change_password = 0,
                 password_changed_at = UTC_TIMESTAMP()
             WHERE user_id = :user_id'
        );

        $update->execute([
            'password_hash' => password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            ),
            'user_id' => $userId
        ]);

        Session::put('must_change_password', false);
    }

    /**
     * Request a password reset.
     *
     * Always returns without revealing whether an email address
     * belongs to an account.
     */
    public function requestPasswordReset(string $email): void
    {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $stmt = $this->db->prepare(
            "SELECT user_id, full_name, email
             FROM users
             WHERE email = :email
               AND status = 'ACTIVE'
             LIMIT 1"
        );

        $stmt->execute(['email' => $email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || empty($user['email'])) {
            return;
        }

        $appUrl = rtrim(
            trim((string) Env::get('APP_URL', '')),
            '/'
        );

        $urlParts = parse_url($appUrl);

        if (
            $appUrl === '' ||
            !is_array($urlParts) ||
            !isset($urlParts['scheme'], $urlParts['host']) ||
            !in_array($urlParts['scheme'], ['http', 'https'], true)
        ) {
            throw new RuntimeException(
                'The application URL is not configured correctly.'
            );
        }

        // Generate a cryptographically secure token.
        $plainToken = bin2hex(random_bytes(32));

        // Only the SHA-256 hash is stored in the database.
        $tokenHash = hash('sha256', $plainToken);

        $this->db->beginTransaction();

        try {
            // Invalidate previous outstanding reset links.
            $delete = $this->db->prepare(
                'DELETE FROM password_reset_tokens
                 WHERE user_id = :user_id'
            );

            $delete->execute([
                'user_id' => (int) $user['user_id']
            ]);

            // Create a new token with a 30-minute expiry.
            $insert = $this->db->prepare(
                'INSERT INTO password_reset_tokens
                    (user_id, token_hash, expires_at)
                 VALUES
                    (:user_id, :token_hash,
                     DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE))'
            );

            $insert->execute([
                'user_id' => (int) $user['user_id'],
                'token_hash' => $tokenHash
            ]);

            $this->db->commit();

        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }

        $resetLink = $appUrl .
            '/reset-password?token=' .
            urlencode($plainToken);

        try {
            $mailer = new MailService();

            $mailer->sendPasswordResetEmail(
                (string) $user['email'],
                (string) $user['full_name'],
                $resetLink
            );

        } catch (Throwable $exception) {
            // Do not leave a usable token if email delivery fails.
            $delete = $this->db->prepare(
                'DELETE FROM password_reset_tokens
                 WHERE token_hash = :token_hash'
            );

            $delete->execute(['token_hash' => $tokenHash]);

            error_log(
                'Password reset request email delivery failed: ' .
                $exception->getMessage()
            );

            throw new RuntimeException(
                'We could not send the password reset email. Please try again later.'
            );
        }
    }

    /**
     * Check whether a reset token is valid.
     */
    public function isResetTokenValid(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return false;
        }

        $tokenHash = hash('sha256', $token);

        $stmt = $this->db->prepare(
            "SELECT reset_token_id
             FROM password_reset_tokens
             WHERE token_hash = :token_hash
               AND used_at IS NULL
               AND expires_at > UTC_TIMESTAMP()
             LIMIT 1"
        );

        $stmt->execute(['token_hash' => $tokenHash]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Reset a user's password using a valid one-time token.
     */
    public function resetPassword(
        string $token,
        string $newPassword,
        string $confirmation
    ): void {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            throw new RuntimeException(
                'This password reset link is invalid or has expired.'
            );
        }

        if (strlen($newPassword) < 12) {
            throw new RuntimeException(
                'Your new password must contain at least 12 characters.'
            );
        }

        if ($newPassword !== $confirmation) {
            throw new RuntimeException(
                'Password confirmation does not match.'
            );
        }

        $tokenHash = hash('sha256', $token);

        $this->db->beginTransaction();

        try {
            // Lock the token while it is being consumed.
            $stmt = $this->db->prepare(
                "SELECT reset_token_id, user_id
                 FROM password_reset_tokens
                 WHERE token_hash = :token_hash
                   AND used_at IS NULL
                   AND expires_at > UTC_TIMESTAMP()
                 LIMIT 1
                 FOR UPDATE"
            );

            $stmt->execute(['token_hash' => $tokenHash]);

            $reset = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$reset) {
                throw new RuntimeException(
                    'This password reset link is invalid or has expired.'
                );
            }

            // Only active accounts can use password recovery.
            $userStmt = $this->db->prepare(
                "SELECT user_id, password_hash
                 FROM users
                 WHERE user_id = :user_id
                   AND status = 'ACTIVE'
                 LIMIT 1
                 FOR UPDATE"
            );

            $userStmt->execute([
                'user_id' => (int) $reset['user_id']
            ]);

            $user = $userStmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                throw new RuntimeException(
                    'This password reset link is invalid or has expired.'
                );
            }

            if (password_verify($newPassword, $user['password_hash'])) {
                throw new RuntimeException(
                    'Choose a different password from your current password.'
                );
            }

            $update = $this->db->prepare(
                'UPDATE users
                 SET password_hash = :password_hash,
                     must_change_password = 0,
                     password_changed_at = UTC_TIMESTAMP()
                 WHERE user_id = :user_id'
            );

            $update->execute([
                'password_hash' => password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                ),
                'user_id' => (int) $user['user_id']
            ]);

            // Mark this token as used.
            $markUsed = $this->db->prepare(
                'UPDATE password_reset_tokens
                 SET used_at = UTC_TIMESTAMP()
                 WHERE reset_token_id = :reset_token_id'
            );

            $markUsed->execute([
                'reset_token_id' => (int) $reset['reset_token_id']
            ]);

            // Invalidate all other outstanding reset links.
            $invalidate = $this->db->prepare(
                'DELETE FROM password_reset_tokens
                 WHERE user_id = :user_id
                   AND reset_token_id != :reset_token_id'
            );

            $invalidate->execute([
                'user_id' => (int) $user['user_id'],
                'reset_token_id' => (int) $reset['reset_token_id']
            ]);

            $this->db->commit();

        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }
}
