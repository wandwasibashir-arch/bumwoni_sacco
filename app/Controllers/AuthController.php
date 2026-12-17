<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Services\AuthService;

class AuthController
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function showLogin(Request $request): void
    {
        AuthMiddleware::guest();

        $error = Session::getFlash('error');

        ob_start();
        require BASE_PATH . '/app/Views/auth/login.php';

        Response::send((string) ob_get_clean());
    }

    public function login(Request $request): void
    {
        if (!Csrf::verify(
            (string) $request->input('_token', '')
        )) {
            Response::send('Invalid or expired form token.', 419);
            return;
        }

        // Require acceptance of Terms and Conditions.
        if ((string) $request->input('terms_accepted', '') !== '1') {
            Session::flash(
                'error',
                'You must accept the Terms and Conditions before signing in.'
            );

            Response::redirect('/login');
            return;
        }

        $result = $this->auth->attempt(
            (string) $request->input('username', ''),
            (string) $request->input('password', '')
        );

        if (!$result['success']) {
            Session::flash('error', $result['message']);
            Response::redirect('/login');
            return;
        }

        if ($result['must_change_password']) {
            Response::redirect('/change-password');
            return;
        }

        Response::redirect('/dashboard');
    }

    public function logout(Request $request): void
    {
        if (!Csrf::verify(
            (string) $request->input('_token', '')
        )) {
            Response::send('Invalid or expired form token.', 419);
            return;
        }

        $this->auth->logout();

        Session::flash('success', 'You have logged out successfully.');

        Response::redirect('/login');
    }
    public function showTerms(Request $request): void
{
    ob_start();

    require BASE_PATH . '/app/Views/auth/terms.php';

    Response::send((string) ob_get_clean());
}
}
