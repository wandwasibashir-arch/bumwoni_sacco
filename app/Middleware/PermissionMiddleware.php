<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;
use App\Helpers\Session;
use App\Services\PermissionService;

final class PermissionMiddleware
{
    /**
     * Check whether the logged-in user has a permission.
     *
     * System Administrators automatically have full access.
     * Other users must have the explicitly assigned permission.
     */
    public static function handle(string $permission): void
    {
        AuthMiddleware::handle();

        $userId = (int) Session::get('user_id');

        if ($userId <= 0) {
            self::deny();
        }

        $service = new PermissionService();

        // System Administrator has full system access.
        if ($service->userHasRole($userId, 'System Administrator')) {
            return;
        }

        if (!$service->userHasPermission($userId, $permission)) {
            self::deny();
        }
    }

    /**
     * Check whether the logged-in user has a specific role.
     */
    public static function role(string $roleName): void
    {
        AuthMiddleware::handle();

        $userId = (int) Session::get('user_id');

        if ($userId <= 0) {
            self::deny();
        }

        $service = new PermissionService();

        if (!$service->userHasRole($userId, $roleName)) {
            self::deny();
        }
    }

    /**
     * Send a forbidden response.
     */
    private static function deny(): void
    {
        Response::send(
            '403 - You do not have permission to access this resource.',
            403
        );

        exit;
    }
}
