<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use RuntimeException;

class SetupService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function isSetupRequired(): bool
    {
        return (int) $this->db
            ->query('SELECT COUNT(*) FROM users')
            ->fetchColumn() === 0;
    }

    public function createFirstAdministrator(
        string $fullName,
        string $username,
        string $email,
        string $phone,
        string $password
    ): void {
        if (!$this->isSetupRequired()) {
            throw new RuntimeException(
                'Initial administrator setup has already been completed.'
            );
        }

        $fullName = trim($fullName);
        $username = trim($username);
        $email = trim($email);
        $phone = trim($phone);

        if (
            $fullName === '' ||
            $username === '' ||
            $password === ''
        ) {
            throw new RuntimeException(
                'Please complete all required fields.'
            );
        }

        if (strlen($password) < 12) {
            throw new RuntimeException(
                'Password must contain at least 12 characters.'
            );
        }

        $role = $this->db->prepare(
            "SELECT role_id
             FROM roles
             WHERE role_name = 'System Administrator'
             LIMIT 1"
        );

        $role->execute();

        $roleId = $role->fetchColumn();

        if (!$roleId) {
            throw new RuntimeException(
                'System Administrator role was not found. Check the database seed data.'
            );
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO users (
                    full_name,
                    username,
                    email,
                    phone,
                    password_hash,
                    status,
                    must_change_password,
                    failed_login_attempts,
                    password_changed_at
                ) VALUES (
                    :full_name,
                    :username,
                    :email,
                    :phone,
                    :password_hash,
                    'ACTIVE',
                    0,
                    0,
                    UTC_TIMESTAMP()
                )"
            );

            $stmt->execute([
                'full_name' => $fullName,
                'username' => $username,
                'email' => $email !== '' ? $email : null,
                'phone' => $phone !== '' ? $phone : null,
                'password_hash' => password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
            ]);

            $userId = (int) $this->db->lastInsertId();

            $assign = $this->db->prepare(
                "INSERT INTO user_roles (
                    user_id,
                    role_id,
                    assigned_by
                ) VALUES (
                    :user_id,
                    :role_id,
                    :assigned_by
                )"
            );

            $assign->execute([
                'user_id' => $userId,
                'role_id' => $roleId,
                'assigned_by' => null,
            ]);

            $this->db->commit();

        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }
}
