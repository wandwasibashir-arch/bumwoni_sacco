<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Services\PermissionService;
use App\Services\UserManagementService;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class UserManagementController
{
    private UserManagementService $service;
    private PermissionService $permissions;

    public function __construct()
    {
        $this->service = new UserManagementService();
        $this->permissions = new PermissionService();
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATION AND AUTHORIZATION
    |--------------------------------------------------------------------------
    */

    private function userId(): int
    {
        return (int) Session::get('user_id');
    }

    private function authorize(string $permission): void
    {
        AuthMiddleware::handle();

        if (!$this->permissions->userHasPermission(
            $this->userId(),
            $permission
        )) {
            http_response_code(403);

            echo 'You do not have permission to perform this action.';
            exit;
        }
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

    /*
    |--------------------------------------------------------------------------
    | VIEW RENDERING
    |--------------------------------------------------------------------------
    */

    private function render(
        string $view,
        array $data = []
    ): void {
        $pageTitle = $data['pageTitle'] ?? 'User Management';
        $activePage = 'users';

        foreach ($data as $key => $value) {
            if ($key !== 'pageTitle') {
                $$key = $value;
            }
        }

        $contentView = BASE_PATH . '/app/Views/' . $view . '.php';

        if (!is_file($contentView)) {
            throw new RuntimeException(
                'User Management view not found: ' . $view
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

    private function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    private function notFound(string $message = 'User account not found.'): void
    {
        http_response_code(404);
        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    }

    private function handleError(Throwable $e): void
    {
        Session::flash('error', $e->getMessage());
    }

    /*
    |--------------------------------------------------------------------------
    | USER DIRECTORY
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): void
    {
        $this->authorize('users.view');

        $search = trim(
            (string) $request->input('search', '')
        );

        $status = strtoupper(
            trim((string) $request->input('status', ''))
        );

        $roleId = (int) $request->input('role_id', 0);

        $users = $this->service->getUsers(
            $search,
            $status,
            $roleId
        );

        $roles = $this->service->getRoles();

        $this->render('users/index-content', [
            'pageTitle' => 'User Management',
            'users' => $users,
            'roles' => $roles,
            'search' => $search,
            'status' => $status,
            'roleId' => $roleId,

            'canCreate' => $this->permissions->userHasPermission(
                $this->userId(),
                'users.create'
            ),

            'canUpdate' => $this->permissions->userHasPermission(
                $this->userId(),
                'users.update'
            ),

            'canManageStatus' => $this->permissions->userHasPermission(
                $this->userId(),
                'users.status.manage'
            ),

            'canResetPassword' => $this->permissions->userHasPermission(
                $this->userId(),
                'users.password.reset'
            ),

            'canAssignRoles' => $this->permissions->userHasPermission(
                $this->userId(),
                'users.roles.assign'
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE USER
    |--------------------------------------------------------------------------
    */

    public function createForm(): void
    {
        $this->authorize('users.create');

        $this->render('users/create-content', [
            'pageTitle' => 'Create System User',

            'roles' => $this->service->getRoles(),

            'user' => [
                'full_name' => '',
                'username' => '',
                'email' => '',
                'phone' => '',
                'role_ids' => [],
            ],

            'formAction' => '/users',
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): void
    {
        $this->authorize('users.create');

        try {
            $this->verifyCsrf($request);

            $userId = $this->service->createUser(
                [
                    'full_name' => $request->input('full_name', ''),
                    'username' => $request->input('username', ''),
                    'email' => $request->input('email', ''),
                    'phone' => $request->input('phone', ''),
                    'password' => $request->input('password', ''),
                    'role_ids' => $request->input('role_ids', []),
                ],
                $this->userId()
            );

            Session::flash(
                'success',
                'System user created successfully. '
                . 'The user must change their password at first login.'
            );

            $this->redirect('/users/' . $userId);
        } catch (Throwable $e) {
            $this->handleError($e);
            $this->redirect('/users/create');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VIEW USER
    |--------------------------------------------------------------------------
    */

    public function show(int $id): void
    {
        $this->authorize('users.view');

        $user = $this->service->getUser($id);

        if (!$user) {
            $this->notFound();
            return;
        }

        $this->render('users/show-content', [
            'pageTitle' => 'User Details',
            'user' => $user,

            'canUpdate' => $this->permissions->userHasPermission(
                $this->userId(),
                'users.update'
            ),

            'canManageStatus' => $this->permissions->userHasPermission(
                $this->userId(),
                'users.status.manage'
            ),

            'canResetPassword' => $this->permissions->userHasPermission(
                $this->userId(),
                'users.password.reset'
            ),

            'canAssignRoles' => $this->permissions->userHasPermission(
                $this->userId(),
                'users.roles.assign'
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT USER
    |--------------------------------------------------------------------------
    */

    public function editForm(int $id): void
    {
        $this->authorize('users.update');

        $user = $this->service->getUser($id);

        if (!$user) {
            $this->notFound();
            return;
        }

        $canAssignRoles = $this->permissions->userHasPermission(
            $this->userId(),
            'users.roles.assign'
        );

        $this->render('users/edit-content', [
            'pageTitle' => 'Edit System User',
            'user' => $user,
            'roles' => $this->service->getRoles(),
            'formAction' => '/users/' . $id,
            'isEdit' => true,
            'canAssignRoles' => $canAssignRoles,
        ]);
    }

    public function update(Request $request, int $id): void
    {
        $this->authorize('users.update');

        try {
            $this->verifyCsrf($request);

            $existingUser = $this->service->getUser($id);

            if (!$existingUser) {
                throw new RuntimeException(
                    'User account was not found.'
                );
            }

            $data = [
                'full_name' => $request->input('full_name', ''),
                'username' => $request->input('username', ''),
                'email' => $request->input('email', ''),
                'phone' => $request->input('phone', ''),
            ];

            /*
             * Role assignment is a separate permission.
             * Never accept role changes from a user without it.
             */
            if ($this->permissions->userHasPermission(
                $this->userId(),
                'users.roles.assign'
            )) {
                $data['role_ids'] = $request->input(
                    'role_ids',
                    []
                );
            } else {
                $data['role_ids'] = $existingUser['role_ids'];
            }

            $this->service->updateUser(
                $id,
                $data,
                $this->userId()
            );

            Session::flash(
                'success',
                'User details updated successfully.'
            );

            $this->redirect('/users/' . $id);
        } catch (Throwable $e) {
            $this->handleError($e);
            $this->redirect('/users/' . $id . '/edit');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIVATE / DEACTIVATE USER
    |--------------------------------------------------------------------------
    */

    public function changeStatus(Request $request, int $id): void
    {
        $this->authorize('users.status.manage');

        try {
            $this->verifyCsrf($request);

            $status = strtoupper(
                trim((string) $request->input('status', ''))
            );

            $this->service->changeStatus(
                $id,
                $status,
                $this->userId()
            );

            Session::flash(
                'success',
                'User account status updated successfully.'
            );
        } catch (Throwable $e) {
            $this->handleError($e);
        }

        $this->redirect('/users/' . $id);
    }

    /*
    |--------------------------------------------------------------------------
    | RESET PASSWORD FORM
    |--------------------------------------------------------------------------
    */

    public function resetPasswordForm(int $id): void
    {
        $this->authorize('users.password.reset');

        $user = $this->service->getUser($id);

        if (!$user) {
            $this->notFound();
            return;
        }

        $this->render('users/reset-password-content', [
            'pageTitle' => 'Reset User Password',
            'user' => $user,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | RESET USER PASSWORD
    |--------------------------------------------------------------------------
    */

    public function resetPassword(Request $request, int $id): void
    {
        $this->authorize('users.password.reset');

        try {
            $this->verifyCsrf($request);

            $user = $this->service->getUser($id);

            if (!$user) {
                throw new RuntimeException(
                    'User account was not found.'
                );
            }

            $password = (string) $request->input(
                'password',
                ''
            );

            $confirmation = (string) $request->input(
                'password_confirmation',
                ''
            );

            if ($password !== $confirmation) {
                throw new InvalidArgumentException(
                    'The password confirmation does not match.'
                );
            }

            $this->service->resetPassword(
                $id,
                $password
            );

            Session::flash(
                'success',
                'Password reset successfully. '
                . 'The user must change it at next login.'
            );

            $this->redirect('/users/' . $id);
        } catch (Throwable $e) {
            $this->handleError($e);
            $this->redirect('/users/' . $id . '/reset-password');
        }
    }
}
