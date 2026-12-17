<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;
use App\Helpers\Session;

class AuthMiddleware
{
    public static function handle(): void
    {
        if (!Session::get('user_id')) {
            Session::flash(
                'error',
                'Please log in to continue.'
            );

            Response::redirect('/login');
        }
    }

    public static function guest(): void
    {
        if (Session::get('user_id')) {
            Response::redirect('/dashboard');
        }
    }
}
