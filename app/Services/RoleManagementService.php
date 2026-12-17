<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class RoleManagementService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Retrieve all roles with their assigned permission
     * and user counts.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                r.role_id,
                r.role_name,
                r.description,
                r.is_system_role,

                (
                    SELECT COUNT(*)
                    FROM role_permissions rp
                    WHERE rp.role_id = r.role_id
                ) AS permission_count,

                (
                    SELECT COUNT(*)
                    FROM user_roles ur
                    WHERE ur.role_id = r.role_id
                ) AS user_count

            FROM roles r

            ORDER BY
                r.is_system_role DESC,
                r.role_name ASC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retrieve one role by ID.
     */
    public function getById(int $roleId): ?array
    {
        if ($roleId <= 0) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT
                role_id,
                role_name,
                description,
                is_system_role
            FROM roles
            WHERE role_id = :role_id
            LIMIT 1
        ");

        $stmt->execute([
            'role_id' => $roleId,
        ]);

        $role = $stmt->fetch(PDO::FETCH_ASSOC);

        return $role ?: null;
    }

    /**
     * Retrieve every permission grouped by module.
     * New permissions are included automatically.
     */
    public function getPermissionsGrouped(): array
    {
        $stmt = $this->db->query("
            SELECT
                permission_id,
                module_name,
                permission_key,
                description
            FROM permissions
            ORDER BY
                module_name ASC,
                permission_key ASC
        ");

        $permissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];

        foreach ($permissions as $permission) {
            $moduleName = trim(
                (string) ($permission['module_name'] ?? '')
            );

            if ($moduleName === '') {
                $moduleName = 'General';
            }

            $grouped[$moduleName][] = $permission;
        }

        return $grouped;
    }

    /**
     * Retrieve permission IDs assigned to a role.
     */
    public function getRolePermissionIds(int $roleId): array
    {
        if ($roleId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT permission_id
            FROM role_permissions
            WHERE role_id = :role_id
            ORDER BY permission_id ASC
        ");

        $stmt->execute([
            'role_id' => $roleId,
        ]);

        return array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    /**
     * Create a new custom role.
     */
    public function create(
        string $roleName,
        string $description = ''
    ): int {
        $roleName = trim($roleName);
        $description = trim($description);

        $this->validateRoleDetails(
            $roleName,
            $description
        );

        $check = $this->db->prepare("
            SELECT role_id
            FROM roles
            WHERE LOWER(role_name) = LOWER(:role_name)
            LIMIT 1
        ");

        $check->execute([
            'role_name' => $roleName,
        ]);

        if ($check->fetchColumn()) {
            throw new InvalidArgumentException(
                'A role with this name already exists.'
            );
        }

        $stmt = $this->db->prepare("
            INSERT INTO roles (
                role_name,
                description,
                is_system_role
            ) VALUES (
                :role_name,
                :description,
                0
            )
        ");

        $stmt->execute([
            'role_name' => $roleName,
            'description' => $description !== ''
                ? $description
                : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing role.
     */
    public function update(
        int $roleId,
        string $roleName,
        string $description = ''
    ): void {
        if ($roleId <= 0) {
            throw new InvalidArgumentException(
                'Invalid role selected.'
            );
        }

        $roleName = trim($roleName);
        $description = trim($description);

        $this->validateRoleDetails(
            $roleName,
            $description
        );

        $role = $this->getById($roleId);

        if (!$role) {
            throw new RuntimeException(
                'The selected role does not exist.'
            );
        }

        if (
            (int) $role['is_system_role'] === 1
            && $role['role_name'] === 'System Administrator'
            && $roleName !== 'System Administrator'
        ) {
            throw new RuntimeException(
                'The System Administrator role cannot be renamed.'
            );
        }

        $check = $this->db->prepare("
            SELECT role_id
            FROM roles
            WHERE LOWER(role_name) = LOWER(:role_name)
              AND role_id <> :role_id
            LIMIT 1
        ");

        $check->execute([
            'role_name' => $roleName,
            'role_id' => $roleId,
        ]);

        if ($check->fetchColumn()) {
            throw new InvalidArgumentException(
                'Another role already uses this name.'
            );
        }

        $stmt = $this->db->prepare("
            UPDATE roles
            SET
                role_name = :role_name,
                description = :description
            WHERE role_id = :role_id
        ");

        $stmt->execute([
            'role_name' => $roleName,
            'description' => $description !== ''
                ? $description
                : null,
            'role_id' => $roleId,
        ]);
    }

    /**
     * Replace the permission assignments for a role.
     *
     * The System Administrator permission set is protected.
     */
    public function updatePermissions(
        int $roleId,
        array $permissionIds
    ): void {
        if ($roleId <= 0) {
            throw new InvalidArgumentException(
                'Invalid role selected.'
            );
        }

        $this->db->beginTransaction();

        try {
            $roleStmt = $this->db->prepare("
                SELECT
                    role_id,
                    role_name,
                    is_system_role
                FROM roles
                WHERE role_id = :role_id
                FOR UPDATE
            ");

            $roleStmt->execute([
                'role_id' => $roleId,
            ]);

            $role = $roleStmt->fetch(PDO::FETCH_ASSOC);

            if (!$role) {
                throw new RuntimeException(
                    'The selected role does not exist.'
                );
            }

            $normalizedIds = $this->normalizePermissionIds(
                $permissionIds
            );

            if (
                (int) $role['is_system_role'] === 1
                && $role['role_name'] === 'System Administrator'
            ) {
                $currentIds = $this->getRolePermissionIds(
                    $roleId
                );

                sort($currentIds);
                sort($normalizedIds);

                if ($currentIds !== $normalizedIds) {
                    throw new RuntimeException(
                        'System Administrator permissions cannot be modified.'
                    );
                }

                $this->db->commit();
                return;
            }

            $delete = $this->db->prepare("
                DELETE FROM role_permissions
                WHERE role_id = :role_id
            ");

            $delete->execute([
                'role_id' => $roleId,
            ]);

            if (!empty($normalizedIds)) {
                $insert = $this->db->prepare("
                    INSERT INTO role_permissions (
                        role_id,
                        permission_id
                    ) VALUES (
                        :role_id,
                        :permission_id
                    )
                ");

                foreach ($normalizedIds as $permissionId) {
                    $insert->execute([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                    ]);
                }
            }

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Validate and normalize submitted permission IDs.
     */
    private function normalizePermissionIds(
        array $permissionIds
    ): array {
        $normalized = [];

        foreach ($permissionIds as $permissionId) {
            if (
                filter_var(
                    $permissionId,
                    FILTER_VALIDATE_INT
                ) === false
            ) {
                throw new InvalidArgumentException(
                    'An invalid permission was selected.'
                );
            }

            $id = (int) $permissionId;

            if ($id <= 0) {
                throw new InvalidArgumentException(
                    'Invalid permission ID.'
                );
            }

            $normalized[$id] = $id;
        }

        $normalized = array_values($normalized);

        if (empty($normalized)) {
            return [];
        }

        $placeholders = implode(
            ',',
            array_fill(0, count($normalized), '?')
        );

        $stmt = $this->db->prepare("
            SELECT permission_id
            FROM permissions
            WHERE permission_id IN ($placeholders)
        ");

        $stmt->execute($normalized);

        $existingIds = array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );

        sort($normalized);
        sort($existingIds);

        if ($normalized !== $existingIds) {
            throw new InvalidArgumentException(
                'One or more selected permissions do not exist.'
            );
        }

        return $normalized;
    }

    /**
     * Validate role name and description.
     */
    private function validateRoleDetails(
        string $roleName,
        string $description
    ): void {
        if ($roleName === '') {
            throw new InvalidArgumentException(
                'Role name is required.'
            );
        }

        if (mb_strlen($roleName) > 100) {
            throw new InvalidArgumentException(
                'Role name cannot exceed 100 characters.'
            );
        }

        if (mb_strlen($description) > 255) {
            throw new InvalidArgumentException(
                'Role description cannot exceed 255 characters.'
            );
        }
    }
}
