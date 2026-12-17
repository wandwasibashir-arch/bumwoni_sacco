<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Services\SetupService;
use Throwable;

class SetupController
{
    private SetupService $setup;

    public function __construct()
    {
        $this->setup = new SetupService();
    }

    public function index(Request $request): void
    {
        if (!$this->setup->isSetupRequired()) {
            Response::send(
                'Administrator setup is already complete.',
                403
            );
            return;
        }

        $error = Session::getFlash('error');

        ob_start();
        require BASE_PATH . '/app/Views/auth/setup.php';

        Response::send((string) ob_get_clean());
    }

    public function store(Request $request): void
    {
        if (!$this->setup->isSetupRequired()) {
            Response::send('Setup is already complete.', 403);
            return;
        }

        if (!Csrf::verify(
            (string) $request->input('_token', '')
        )) {
            Response::send('Invalid form token.', 419);
            return;
        }

        $password = (string) $request->input('password', '');
        $confirmation = (string) $request->input(
            'password_confirmation',
            ''
        );

        if ($password !== $confirmation) {
            Session::flash('error', 'Passwords do not match.');
            Response::redirect('/setup');
        }

        try {
            $this->setup->createFirstAdministrator(
                (string) $request->input('full_name', ''),
                (string) $request->input('username', ''),
                (string) $request->input('email', ''),
                (string) $request->input('phone', ''),
                $password
            );

            Session::flash(
                'success',
                'Administrator account created. You can now log in.'
            );

            Response::redirect('/login');

        } catch (Throwable $exception) {
            error_log('Administrator setup error: ' . $exception->getMessage());

            Session::flash(
                'error',
                $exception instanceof \RuntimeException
                    ? $exception->getMessage()
                    : 'Unable to complete setup. Check the supplied information.'
            );

            Response::redirect('/setup');
        }
    }
}
