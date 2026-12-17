<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Services\PermissionService;
use App\Services\RoleManagementService;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class RoleManagementController
{
    private RoleManagementService $service;
    private PermissionService $permissions;

    public function __construct()
    {
        $this->service = new RoleManagementService();
        $this->permissions = new PermissionService();
    }

    private function userId(): int
    {
        $userId = (int) Session::get('user_id');

        if ($userId <= 0) {
            $user = Session::get('user');
            $userId = (int) ($user['user_id'] ?? 0);
        }

        return $userId;
    }

    /**
     * Enforce authentication and RBAC access.
     */
    private function authorize(string $permission): void
    {
        AuthMiddleware::handle();

        $userId = $this->userId();

        if ($userId <= 0) {
            $this->deny();
        }

        if ($this->permissions->userHasRole(
            $userId,
            'System Administrator'
        )) {
            return;
        }

        if (!$this->permissions->userHasPermission(
            $userId,
            $permission
        )) {
            $this->deny();
        }
    }

    private function deny(): never
    {
        Response::send(
            '403 - You do not have permission to perform this action.',
            403
        );

        exit;
    }

    private function verifyCsrf(Request $request): void
    {
        if (!Csrf::verify(
            (string) $request->input('_token', '')
        )) {
            throw new RuntimeException(
                'Your session token has expired. Please try again.'
            );
        }
    }

    private function redirect(string $url): never
    {
        Response::redirect($url);
        exit;
    }

    private function handleError(Throwable $e): void
    {
        error_log(
            'Role Management Error: ' . $e->getMessage()
        );

        Session::flash('error', $e->getMessage());
    }

    /**
     * Render using the existing application layout.
     */
    private function render(
        string $view,
        array $data = []
    ): void {
        $pageTitle = $data['pageTitle'] ?? 'Role Management';
        $activePage = 'roles';

        foreach ($data as $key => $value) {
            if ($key !== 'pageTitle') {
                $$key = $value;
            }
        }

        $contentView = BASE_PATH
            . '/app/Views/'
            . $view
            . '.php';

        if (!is_file($contentView)) {
            throw new RuntimeException(
                'Role Management view not found: ' . $view
            );
        }

        $layoutCandidates = [
            BASE_PATH . '/app/Views/layouts/app.php',
            BASE_PATH . '/app/Views/layout.php',
        ];

        $layout = null;

        foreach ($layoutCandidates as $candidate) {
            if (is_file($candidate)) {
                $layout = $candidate;
                break;
            }
        }

        if ($layout === null) {
            throw new RuntimeException(
                'Application layout could not be located.'
            );
        }

        require $layout;
    }

    /**
     * Display all registered roles.
     */
    public function index(): void
    {
        $this->authorize('roles.manage');

        try {
            $roles = $this->service->getAll();

            $this->render('roles/index-content', [
                'pageTitle' => 'Role Management',
                'roles' => $roles,
            ]);
        } catch (Throwable $e) {
            $this->handleError($e);
            $this->redirect('/dashboard');
        }
    }

    /**
     * Show role creation form.
     */
    public function create(): void
    {
        $this->authorize('roles.manage');

        $this->render('roles/create-content', [
            'pageTitle' => 'Create System Role',
            'role' => [
                'role_name' => '',
                'description' => '',
            ],
        ]);
    }

    /**
     * Save a new role.
     */
    public function store(Request $request): void
    {
        $this->authorize('roles.manage');

        try {
            $this->verifyCsrf($request);

            $roleId = $this->service->create(
                (string) $request->input('role_name', ''),
                (string) $request->input('description', '')
            );

            Session::flash(
                'success',
                'System role created successfully. '
                . 'You can now assign permissions to this role.'
            );

            $this->redirect(
                '/roles/' . $roleId . '/permissions'
            );
        } catch (Throwable $e) {
            $this->handleError($e);
            $this->redirect('/roles/create');
        }
    }

    /**
     * Display role details and assigned permissions.
     */
    public function show(int $id): void
    {
        $this->authorize('roles.manage');

        try {
            $role = $this->service->getById($id);

            if (!$role) {
                http_response_code(404);
                echo 'Role not found.';
                return;
            }

            $this->render('roles/show-content', [
                'pageTitle' => 'Role Details',
                'role' => $role,
                'permissionGroups' =>
                    $this->service->getPermissionsGrouped(),
                'assignedPermissionIds' =>
                    $this->service->getRolePermissionIds($id),
            ]);
        } catch (Throwable $e) {
            $this->handleError($e);
            $this->redirect('/roles');
        }
    }

    /**
     * Show role editing form.
     */
    public function edit(int $id): void
    {
        $this->authorize('roles.manage');

        try {
            $role = $this->service->getById($id);

            if (!$role) {
                http_response_code(404);
                echo 'Role not found.';
                return;
            }

            $this->render('roles/edit-content', [
                'pageTitle' => 'Edit System Role',
                'role' => $role,
            ]);
        } catch (Throwable $e) {
            $this->handleError($e);
            $this->redirect('/roles');
        }
    }

    /**
     * Update role details.
     */
    public function update(
        Request $request,
        int $id
    ): void {
        $this->authorize('roles.manage');

        try {
            $this->verifyCsrf($request);

            $this->service->update(
                $id,
                (string) $request->input('role_name', ''),
                (string) $request->input('description', '')
            );

            Session::flash(
                'success',
                'Role details updated successfully.'
            );

            $this->redirect('/roles/' . $id);
        } catch (Throwable $e) {
            $this->handleError($e);
            $this->redirect('/roles/' . $id . '/edit');
        }
    }

    /**
     * Display all available permissions for a role.
     */
    public function permissions(int $id): void
    {
        $this->authorize('roles.manage');

        try {
            $role = $this->service->getById($id);

            if (!$role) {
                http_response_code(404);
                echo 'Role not found.';
                return;
            }

            $this->render('roles/permissions-content', [
                'pageTitle' => 'Manage Role Permissions',
                'role' => $role,
                'permissionGroups' =>
                    $this->service->getPermissionsGrouped(),
                'assignedPermissionIds' =>
                    $this->service->getRolePermissionIds($id),
            ]);
        } catch (Throwable $e) {
            $this->handleError($e);
            $this->redirect('/roles');
        }
    }

    /**
     * Save permission assignments.
     */
    public function updatePermissions(
        Request $request,
        int $id
    ): void {
        $this->authorize('roles.manage');

        try {
            $this->verifyCsrf($request);

            $permissionIds = $request->input(
                'permission_ids',
                []
            );

            if (!is_array($permissionIds)) {
                throw new InvalidArgumentException(
                    'Invalid permission selection.'
                );
            }

            $this->service->updatePermissions(
                $id,
                $permissionIds
            );

            Session::flash(
                'success',
                'Role permissions updated successfully.'
            );

            $this->redirect(
                '/roles/' . $id . '/permissions'
            );
        } catch (Throwable $e) {
            $this->handleError($e);

            $this->redirect(
                '/roles/' . $id . '/permissions'
            );
        }
    }
}
