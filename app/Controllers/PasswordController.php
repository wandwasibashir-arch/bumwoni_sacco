<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Services\PasswordService;
use Throwable;

final class PasswordController
{
    private PasswordService $passwords;

    public function __construct()
    {
        $this->passwords = new PasswordService();
    }

    /**
     * Existing authenticated change-password page.
     */
    public function index(Request $request): void
    {
        AuthMiddleware::handle();

        $error = Session::getFlash('error');
        $success = Session::getFlash('success');

        ob_start();

        require BASE_PATH . '/app/Views/auth/change-password.php';

        Response::send((string) ob_get_clean());
    }

    /**
     * Existing authenticated password change.
     */
    public function update(Request $request): void
    {
        AuthMiddleware::handle();

        if (!Csrf::verify((string) $request->input('_token', ''))) {
            Response::send('Invalid form token.', 419);
            return;
        }

        try {
            $this->passwords->change(
                (int) Session::get('user_id'),
                (string) $request->input('current_password', ''),
                (string) $request->input('new_password', ''),
                (string) $request->input('password_confirmation', '')
            );

            Session::regenerate();

            Session::flash(
                'success',
                'Your password has been changed successfully.'
            );

            Response::redirect('/dashboard');

        } catch (Throwable $exception) {
            Session::flash('error', $exception->getMessage());

            Response::redirect('/change-password');
        }
    }

    /**
     * Display the public forgot-password form.
     */
    public function forgotPassword(Request $request): void
    {
        $error = Session::getFlash('error');
        $success = Session::getFlash('success');

        ob_start();

        require BASE_PATH . '/app/Views/auth/forgot-password.php';

        Response::send((string) ob_get_clean());
    }

    /**
     * Process a password recovery request.
     */
    public function sendResetLink(Request $request): void
    {
        if (!Csrf::verify((string) $request->input('_token', ''))) {
            Response::send('Invalid form token.', 419);
            return;
        }

        $email = trim((string) $request->input('email', ''));

        try {
            $this->passwords->requestPasswordReset($email);

            Session::flash(
                'success',
                'If an active account uses that email address, a password reset link will be sent shortly. Please check your inbox.'
            );

            Response::redirect('/forgot-password');

        } catch (Throwable $exception) {
            error_log(
                'Password recovery request error: ' .
                $exception->getMessage()
            );

            Session::flash(
                'error',
                'We could not process your request at this time. Please try again later.'
            );

            Response::redirect('/forgot-password');
        }
    }

    /**
     * Display the password reset form.
     */
    public function resetForm(Request $request): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));

        $tokenValid = $this->passwords->isResetTokenValid($token);

        $error = Session::getFlash('error');
        $success = Session::getFlash('success');

        ob_start();

        require BASE_PATH . '/app/Views/auth/reset-password.php';

        Response::send((string) ob_get_clean());
    }

    /**
     * Process a password reset.
     */
    public function resetPassword(Request $request): void
    {
        if (!Csrf::verify((string) $request->input('_token', ''))) {
            Response::send('Invalid form token.', 419);
            return;
        }

        $token = trim((string) $request->input('token', ''));

        try {
            $this->passwords->resetPassword(
                $token,
                (string) $request->input('new_password', ''),
                (string) $request->input('password_confirmation', '')
            );

            Session::flash(
                'success',
                'Your password has been reset successfully. You can now sign in.'
            );

            Response::redirect('/login');

        } catch (Throwable $exception) {
            Session::flash('error', $exception->getMessage());

            Response::redirect(
                '/reset-password?token=' . urlencode($token)
            );
        }
    }
}
