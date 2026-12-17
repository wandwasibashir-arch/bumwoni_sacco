<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Services\SystemSettingsService;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class SystemSettingsController
{
    private SystemSettingsService $service;

    public function __construct()
    {
        $this->service = new SystemSettingsService();
    }

    /**
     * Get authenticated user ID.
     */
    private function userId(): int
    {
        $user = Session::get('user');

        return (int) (
            (is_array($user) ? ($user['user_id'] ?? 0) : 0)
            ?: Session::get('user_id')
            ?: ($_SESSION['user_id'] ?? 0)
        );
    }

    /**
     * Render application page.
     */
    private function render(
        string $view,
        string $title,
        array $data = []
    ): void {
        extract($data, EXTR_SKIP);

        $pageTitle = $title;
        $activePage = 'settings';

        $contentView = BASE_PATH
            . '/app/Views/'
            . $view
            . '-content.php';

        if (!is_file($contentView)) {
            throw new RuntimeException(
                'Settings view not found: ' . $contentView
            );
        }

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Validate POST request and CSRF token.
     */
    private function validatePost(string $redirect): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            Response::redirect($redirect);
            return false;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash(
                'error',
                'Your session expired. Please try again.'
            );

            Response::redirect($redirect);
            return false;
        }

        return true;
    }

    /**
     * Display system settings.
     */
    public function index(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('settings.view');

        try {
            $settings = $this->service->getAll();

            $this->render(
                'settings/index',
                'System Settings',
                [
                    'settings' => $settings,
                ]
            );
        } catch (Throwable $e) {
            error_log(
                'System settings page failed: ' . $e->getMessage()
            );

            Session::flash(
                'error',
                'Unable to load system settings.'
            );

            Response::redirect('/dashboard');
        }
    }

    /**
     * Save system settings.
     */
    public function update(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('settings.update');

        if (!$this->validatePost('/settings')) {
            return;
        }

        try {
            $userId = $this->userId();

            if ($userId < 1) {
                throw new RuntimeException(
                    'Your login session could not be verified.'
                );
            }

            $settings = $_POST['settings'] ?? [];

            if (!is_array($settings) || empty($settings)) {
                throw new InvalidArgumentException(
                    'No settings were submitted.'
                );
            }

            $this->service->updateMany(
                $settings,
                $userId
            );

            Session::flash(
                'success',
                'System settings updated successfully.'
            );
        } catch (Throwable $e) {
            error_log(
                'System settings update failed: ' . $e->getMessage()
            );

            Session::flash(
                'error',
                $e instanceof InvalidArgumentException
                    ? $e->getMessage()
                    : 'Unable to update system settings. Please try again.'
            );
        }

        Response::redirect('/settings');
    }
}
