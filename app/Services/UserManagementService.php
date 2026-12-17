<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class UserManagementService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function getUsers(
        string $search = '',
        string $status = '',
        int $roleId = 0
    ): array {
        $sql = "
            SELECT
                u.user_id,
                u.full_name,
                u.username,
                u.email,
                u.phone,
                u.status,
                u.must_change_password,
                u.failed_login_attempts,
                u.locked_until,
                u.last_login_at,
                u.created_at,
                GROUP_CONCAT(
                    DISTINCT r.role_name
                    ORDER BY r.role_name
                    SEPARATOR ', '
                ) AS role_names
            FROM users u
            LEFT JOIN user_roles ur ON ur.user_id = u.user_id
            LEFT JOIN roles r ON r.role_id = ur.role_id
            WHERE 1 = 1
        ";

        $params = [];

        if ($search !== '') {
            $sql .= "
                AND (
                    u.full_name LIKE :search_name
                    OR u.username LIKE :search_username
                    OR u.email LIKE :search_email
                    OR u.phone LIKE :search_phone
                )
            ";

            $term = '%' . $search . '%';

            $params['search_name'] = $term;
            $params['search_username'] = $term;
            $params['search_email'] = $term;
            $params['search_phone'] = $term;
        }

        if ($status !== '') {
            $allowedStatuses = ['ACTIVE', 'INACTIVE', 'LOCKED'];

            if (in_array($status, $allowedStatuses, true)) {
                $sql .= " AND u.status = :status";
                $params['status'] = $status;
            }
        }

        if ($roleId > 0) {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM user_roles filter_ur
                    WHERE filter_ur.user_id = u.user_id
                      AND filter_ur.role_id = :filter_role_id
                )
            ";

            $params['filter_role_id'] = $roleId;
        }

        $sql .= "
            GROUP BY
                u.user_id,
                u.full_name,
                u.username,
                u.email,
                u.phone,
                u.status,
                u.must_change_password,
                u.failed_login_attempts,
                u.locked_until,
                u.last_login_at,
                u.created_at
            ORDER BY u.created_at DESC, u.user_id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRoles(): array
    {
        $stmt = $this->db->query("
            SELECT role_id, role_name, description, is_system_role
            FROM roles
            ORDER BY role_name
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUser(int $userId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                u.user_id,
                u.full_name,
                u.username,
                u.email,
                u.phone,
                u.status,
                u.must_change_password,
                u.failed_login_attempts,
                u.locked_until,
                u.last_login_at,
                u.password_changed_at,
                u.created_at,
                u.updated_at
            FROM users u
            WHERE u.user_id = :user_id
            LIMIT 1
        ");

        $stmt->execute(['user_id' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        $roleStmt = $this->db->prepare("
            SELECT r.role_id, r.role_name
            FROM user_roles ur
            INNER JOIN roles r ON r.role_id = ur.role_id
            WHERE ur.user_id = :user_id
            ORDER BY r.role_name
        ");

        $roleStmt->execute(['user_id' => $userId]);

        $user['roles'] = $roleStmt->fetchAll(PDO::FETCH_ASSOC);
        $user['role_ids'] = array_map(
            static fn(array $role): int => (int) $role['role_id'],
            $user['roles']
        );

        return $user;
    }

    public function createUser(array $data, int $actorId): int
    {
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $username = trim((string) ($data['username'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $roleIds = $this->normalizeRoleIds($data['role_ids'] ?? []);

        if ($fullName === '' || $username === '') {
            throw new InvalidArgumentException(
                'Full name and username are required.'
            );
        }

        if (strlen($username) < 3) {
            throw new InvalidArgumentException(
                'Username must contain at least 3 characters.'
            );
        }

        if (strlen($password) < 10) {
            throw new InvalidArgumentException(
                'The initial password must contain at least 10 characters.'
            );
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }

        if ($roleIds === []) {
            throw new InvalidArgumentException(
                'Assign at least one system role to this user.'
            );
        }

        $this->assertUniqueUserDetails($username, $email);

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                INSERT INTO users (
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
                    1,
                    0,
                    NULL
                )
            ");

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

            $this->replaceUserRoles($userId, $roleIds, $actorId);

            $this->db->commit();

            return $userId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function updateUser(
        int $userId,
        array $data,
        int $actorId
    ): void {
        $existing = $this->getUser($userId);

        if (!$existing) {
            throw new RuntimeException('User account was not found.');
        }

        $fullName = trim((string) ($data['full_name'] ?? ''));
        $username = trim((string) ($data['username'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($fullName === '' || $username === '') {
            throw new InvalidArgumentException(
                'Full name and username are required.'
            );
        }

        if (strlen($username) < 3) {
            throw new InvalidArgumentException(
                'Username must contain at least 3 characters.'
            );
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }

        $this->assertUniqueUserDetails($username, $email, $userId);

        $roleIds = $this->normalizeRoleIds($data['role_ids'] ?? []);

        if ($roleIds === []) {
            throw new InvalidArgumentException(
                'A user must have at least one assigned role.'
            );
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                UPDATE users
                SET
                    full_name = :full_name,
                    username = :username,
                    email = :email,
                    phone = :phone
                WHERE user_id = :user_id
            ");

            $stmt->execute([
                'full_name' => $fullName,
                'username' => $username,
                'email' => $email !== '' ? $email : null,
                'phone' => $phone !== '' ? $phone : null,
                'user_id' => $userId,
            ]);

            $this->replaceUserRoles($userId, $roleIds, $actorId);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function changeStatus(
        int $userId,
        string $newStatus,
        int $actorId
    ): void {
        $newStatus = strtoupper(trim($newStatus));

        if (!in_array($newStatus, ['ACTIVE', 'INACTIVE'], true)) {
            throw new InvalidArgumentException('Invalid account status.');
        }

        if ($userId === $actorId && $newStatus !== 'ACTIVE') {
            throw new RuntimeException(
                'You cannot deactivate your own account.'
            );
        }

        $this->db->beginTransaction();

        try {
            $user = $this->getUser($userId);

            if (!$user) {
                throw new RuntimeException('User account was not found.');
            }

            if (
                $user['status'] === 'ACTIVE'
                && $newStatus === 'INACTIVE'
                && $this->isSystemAdministrator($userId)
            ) {
                $this->assertAnotherActiveAdministratorExists($userId);
            }

            $stmt = $this->db->prepare("
                UPDATE users
                SET
                    status = :status,
                    failed_login_attempts = 0,
                    locked_until = NULL
                WHERE user_id = :user_id
            ");

            $stmt->execute([
                'status' => $newStatus,
                'user_id' => $userId,
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function resetPassword(
        int $userId,
        string $newPassword
    ): void {
        if (strlen($newPassword) < 10) {
            throw new InvalidArgumentException(
                'Password must contain at least 10 characters.'
            );
        }

        $stmt = $this->db->prepare("
            UPDATE users
            SET
                password_hash = :password_hash,
                must_change_password = 1,
                failed_login_attempts = 0,
                locked_until = NULL,
                password_changed_at = NULL,
                status = CASE
                    WHEN status = 'LOCKED' THEN 'ACTIVE'
                    ELSE status
                END
            WHERE user_id = :user_id
        ");

        $stmt->execute([
            'password_hash' => password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            ),
            'user_id' => $userId,
        ]);

        if ($stmt->rowCount() === 0 && !$this->getUser($userId)) {
            throw new RuntimeException('User account was not found.');
        }
    }

    public function getUserRoleNames(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT r.role_name
            FROM user_roles ur
            INNER JOIN roles r ON r.role_id = ur.role_id
            WHERE ur.user_id = :user_id
            ORDER BY r.role_name
        ");

        $stmt->execute(['user_id' => $userId]);

        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'role_name');
    }

    private function assertUniqueUserDetails(
        string $username,
        string $email,
        int $excludeUserId = 0
    ): void {
        $sql = "
            SELECT user_id
            FROM users
            WHERE username = :username
        ";

        $params = ['username' => $username];

        if ($excludeUserId > 0) {
            $sql .= " AND user_id <> :exclude_id";
            $params['exclude_id'] = $excludeUserId;
        }

        $stmt = $this->db->prepare($sql . " LIMIT 1");
        $stmt->execute($params);

        if ($stmt->fetchColumn()) {
            throw new InvalidArgumentException(
                'That username is already in use.'
            );
        }

        if ($email !== '') {
            $sql = "
                SELECT user_id
                FROM users
                WHERE email = :email
            ";

            $params = ['email' => $email];

            if ($excludeUserId > 0) {
                $sql .= " AND user_id <> :exclude_id";
                $params['exclude_id'] = $excludeUserId;
            }

            $stmt = $this->db->prepare($sql . " LIMIT 1");
            $stmt->execute($params);

            if ($stmt->fetchColumn()) {
                throw new InvalidArgumentException(
                    'That email address is already in use.'
                );
            }
        }
    }

    private function normalizeRoleIds(mixed $roleIds): array
    {
        if (!is_array($roleIds)) {
            return [];
        }

        $ids = [];

        foreach ($roleIds as $roleId) {
            $id = filter_var($roleId, FILTER_VALIDATE_INT);

            if ($id !== false && $id > 0) {
                $ids[] = (int) $id;
            }
        }

        $ids = array_values(array_unique($ids));

        if ($ids !== []) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));

            $stmt = $this->db->prepare("
                SELECT role_id
                FROM roles
                WHERE role_id IN ($placeholders)
            ");

            $stmt->execute($ids);

            $found = array_map(
                'intval',
                $stmt->fetchAll(PDO::FETCH_COLUMN)
            );

            if (count($found) !== count($ids)) {
                throw new InvalidArgumentException(
                    'One or more selected roles are invalid.'
                );
            }
        }

        return $ids;
    }

    private function replaceUserRoles(
        int $userId,
        array $roleIds,
        int $actorId
    ): void {
        $this->assertRoleAssignmentDoesNotRemoveLastAdministrator(
            $userId,
            $roleIds
        );

        $delete = $this->db->prepare("
            DELETE FROM user_roles
            WHERE user_id = :user_id
        ");

        $delete->execute(['user_id' => $userId]);

        $insert = $this->db->prepare("
            INSERT INTO user_roles (
                user_id,
                role_id,
                assigned_by
            ) VALUES (
                :user_id,
                :role_id,
                :assigned_by
            )
        ");

        foreach ($roleIds as $roleId) {
            $insert->execute([
                'user_id' => $userId,
                'role_id' => $roleId,
                'assigned_by' => $actorId > 0 ? $actorId : null,
            ]);
        }
    }

    private function isSystemAdministrator(int $userId): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM user_roles ur
            INNER JOIN roles r ON r.role_id = ur.role_id
            WHERE ur.user_id = :user_id
              AND r.role_name = 'System Administrator'
        ");

        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function assertAnotherActiveAdministratorExists(
        int $excludedUserId
    ): void {
        $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT u.user_id)
            FROM users u
            INNER JOIN user_roles ur ON ur.user_id = u.user_id
            INNER JOIN roles r ON r.role_id = ur.role_id
            WHERE u.status = 'ACTIVE'
              AND r.role_name = 'System Administrator'
              AND u.user_id <> :excluded_user_id
        ");

        $stmt->execute(['excluded_user_id' => $excludedUserId]);

        if ((int) $stmt->fetchColumn() < 1) {
            throw new RuntimeException(
                'You cannot deactivate the last active System Administrator.'
            );
        }
    }

    private function assertRoleAssignmentDoesNotRemoveLastAdministrator(
        int $userId,
        array $newRoleIds
    ): void {
        $stmt = $this->db->prepare("
            SELECT role_id
            FROM roles
            WHERE role_name = 'System Administrator'
            LIMIT 1
        ");

        $stmt->execute();
        $adminRoleId = (int) $stmt->fetchColumn();

        if ($adminRoleId < 1) {
            return;
        }

        $currentlyAdmin = $this->isSystemAdministrator($userId);
        $willRemainAdmin = in_array($adminRoleId, $newRoleIds, true);

        if (!$currentlyAdmin || $willRemainAdmin) {
            return;
        }

        $user = $this->getUser($userId);

        if (
            $user
            && $user['status'] === 'ACTIVE'
        ) {
            $this->assertAnotherActiveAdministratorExists($userId);
        }
    }
}
