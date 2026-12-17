<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use App\Helpers\Session;
use PDO;
use RuntimeException;

class AuthService
{
    private PDO $db;

    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function attempt(
        string $username,
        string $password
    ): array {
        $username = trim($username);

        if ($username === '' || $password === '') {
            return [
                'success' => false,
                'message' => 'Enter your username and password.',
            ];
        }

        $stmt = $this->db->prepare(
            'SELECT user_id, full_name, username, password_hash,
                    status, must_change_password, failed_login_attempts,
                    locked_until
             FROM users
             WHERE username = :username
             LIMIT 1'
        );

        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->recordAttempt(
            $username,
            $user ? (int) $user['user_id'] : null,
            false
        );

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Invalid username or password.',
            ];
        }

        if ($user['status'] !== 'ACTIVE') {
            return [
                'success' => false,
                'message' => 'This account is not active. Contact the administrator.',
            ];
        }

        if (
            !empty($user['locked_until']) &&
            strtotime($user['locked_until']) > time()
        ) {
            return [
                'success' => false,
                'message' => 'Account temporarily locked. Try again later.',
            ];
        }

        if (!password_verify($password, $user['password_hash'])) {
            $this->registerFailure((int) $user['user_id']);

            return [
                'success' => false,
                'message' => 'Invalid username or password.',
            ];
        }

        $this->db->beginTransaction();

        try {
            $update = $this->db->prepare(
                "UPDATE users
                 SET failed_login_attempts = 0,
                     locked_until = NULL,
                     last_login_at = UTC_TIMESTAMP()
                 WHERE user_id = :user_id"
            );

            $update->execute([
                'user_id' => $user['user_id'],
            ]);

            $this->db->prepare(
                "INSERT INTO login_history
                 (user_id, ip_address, user_agent, login_at,
                  session_identifier_hash)
                 VALUES
                 (:user_id, :ip, :agent, UTC_TIMESTAMP(), :session_hash)"
            )->execute([
                'user_id' => $user['user_id'],
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'agent' => substr(
                    $_SERVER['HTTP_USER_AGENT'] ?? '',
                    0,
                    500
                ),
                'session_hash' => hash(
                    'sha256',
                    session_id()
                ),
            ]);

            $this->db->commit();

        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        Session::regenerate();

        Session::put('user_id', (int) $user['user_id']);
        Session::put('user_name', $user['full_name']);
        Session::put('username', $user['username']);
        Session::put(
            'must_change_password',
            (bool) $user['must_change_password']
        );

        return [
            'success' => true,
            'must_change_password' => (bool) $user['must_change_password'],
            'message' => 'Login successful.',
        ];
    }

    private function registerFailure(int $userId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users
             SET failed_login_attempts = failed_login_attempts + 1,
                 locked_until = CASE
                    WHEN failed_login_attempts + 1 >= :max_attempts
                    THEN DATE_ADD(UTC_TIMESTAMP(), INTERVAL :lock_minutes MINUTE)
                    ELSE locked_until
                 END
             WHERE user_id = :user_id'
        );

        $stmt->execute([
            'max_attempts' => self::MAX_FAILED_ATTEMPTS,
            'lock_minutes' => self::LOCK_MINUTES,
            'user_id' => $userId,
        ]);
    }

    private function recordAttempt(
        string $username,
        ?int $userId,
        bool $successful
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO login_attempts
             (user_id, username_attempted, ip_address, user_agent,
              was_successful, attempted_at)
             VALUES
             (:user_id, :username, :ip, :agent, :successful, UTC_TIMESTAMP())'
        );

        $stmt->execute([
            'user_id' => $userId,
            'username' => substr($username, 0, 60),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'agent' => substr(
                $_SERVER['HTTP_USER_AGENT'] ?? '',
                0,
                500
            ),
            'successful' => $successful ? 1 : 0,
        ]);
    }

    public function logout(): void
    {
        $userId = Session::get('user_id');

        if ($userId) {
            $stmt = $this->db->prepare(
                'UPDATE login_history
                 SET logout_at = UTC_TIMESTAMP()
                 WHERE user_id = :user_id
                   AND logout_at IS NULL
                 ORDER BY login_history_id DESC
                 LIMIT 1'
            );

            $stmt->execute(['user_id' => $userId]);
        }

        Session::destroy();
    }

    public function userIsAuthenticated(): bool
    {
        return (bool) Session::get('user_id');
    }
}
