<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;

class PermissionService
{
    private PDO $db;

    private array $cache = [];

    private array $roleCache = [];

    private ?array $registeredPermissions = null;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Check whether a user has a specific registered permission.
     */
    public function userHasPermission(
        int $userId,
        string $permission
    ): bool {
        if ($userId < 1 || trim($permission) === '') {
            return false;
        }

        $permission = trim($permission);

        $key = $userId . ':' . $permission;

        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        // System Administrators receive every registered permission.
        if ($this->userHasRole($userId, 'System Administrator')) {
            $this->cache[$key] = in_array(
                $permission,
                $this->getRegisteredPermissions(),
                true
            );

            return $this->cache[$key];
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM user_roles ur

             INNER JOIN roles r
                ON r.role_id = ur.role_id

             INNER JOIN role_permissions rp
                ON rp.role_id = r.role_id

             INNER JOIN permissions p
                ON p.permission_id = rp.permission_id

             INNER JOIN users u
                ON u.user_id = ur.user_id

             WHERE ur.user_id = :user_id
               AND p.permission_key = :permission
               AND u.status = 'ACTIVE'"
        );

        $stmt->execute([
            'user_id' => $userId,
            'permission' => $permission,
        ]);

        $this->cache[$key] = (int) $stmt->fetchColumn() > 0;

        return $this->cache[$key];
    }

    /**
     * Check whether a user has a particular role.
     * 
     * 
     */

    /**
 * Return all roles assigned to an active user.
 */
public function userRoles(int $userId): array
{
    if ($userId < 1) {
        return [];
    }

    $stmt = $this->db->prepare(
        "SELECT DISTINCT r.role_name
         FROM user_roles ur
         INNER JOIN roles r
            ON r.role_id = ur.role_id
         INNER JOIN users u
            ON u.user_id = ur.user_id
         WHERE ur.user_id = :user_id
           AND u.status = 'ACTIVE'
         ORDER BY r.role_name"
    );

    $stmt->execute([
        'user_id' => $userId,
    ]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
    public function userHasRole(
        int $userId,
        string $roleName
    ): bool {
        if ($userId < 1 || trim($roleName) === '') {
            return false;
        }

        $key = $userId . ':' . trim($roleName);

        if (array_key_exists($key, $this->roleCache)) {
            return $this->roleCache[$key];
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM user_roles ur

             INNER JOIN roles r
                ON r.role_id = ur.role_id

             INNER JOIN users u
                ON u.user_id = ur.user_id

             WHERE ur.user_id = :user_id
               AND r.role_name = :role_name
               AND u.status = 'ACTIVE'"
        );

        $stmt->execute([
            'user_id' => $userId,
            'role_name' => trim($roleName),
        ]);

        $this->roleCache[$key] = (int) $stmt->fetchColumn() > 0;

        return $this->roleCache[$key];
    }

    /**
     * Return all permissions assigned through every role.
     *
     * System Administrators receive every registered permission.
     */
    public function userPermissions(int $userId): array
    {
        if ($userId < 1) {
            return [];
        }

        // System Administrator receives every registered permission.
        if ($this->userHasRole($userId, 'System Administrator')) {
            return $this->getRegisteredPermissions();
        }

        // Combine permissions from all assigned roles.
        $stmt = $this->db->prepare(
            "SELECT DISTINCT p.permission_key

             FROM user_roles ur

             INNER JOIN roles r
                ON r.role_id = ur.role_id

             INNER JOIN role_permissions rp
                ON rp.role_id = r.role_id

             INNER JOIN permissions p
                ON p.permission_id = rp.permission_id

             INNER JOIN users u
                ON u.user_id = ur.user_id

             WHERE ur.user_id = :user_id
               AND u.status = 'ACTIVE'

             ORDER BY p.permission_key"
        );

        $stmt->execute([
            'user_id' => $userId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Return every permission registered in the system.
     */
    private function getRegisteredPermissions(): array
    {
        if ($this->registeredPermissions !== null) {
            return $this->registeredPermissions;
        }

        $stmt = $this->db->query(
            "SELECT permission_key
             FROM permissions
             ORDER BY permission_key"
        );

        $this->registeredPermissions = $stmt->fetchAll(
            PDO::FETCH_COLUMN
        );

        return $this->registeredPermissions;
    }

    /**
     * Check whether a user has at least one permission in a list.
     */
    public function userHasAnyPermission(
        int $userId,
        array $permissions
    ): bool {
        foreach ($permissions as $permission) {
            if (
                $this->userHasPermission(
                    $userId,
                    (string) $permission
                )
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a user has every permission in a list.
     */
    public function userHasAllPermissions(
        int $userId,
        array $permissions
    ): bool {
        foreach ($permissions as $permission) {
            if (
                !$this->userHasPermission(
                    $userId,
                    (string) $permission
                )
            ) {
                return false;
            }
        }

        return true;
    }
}
