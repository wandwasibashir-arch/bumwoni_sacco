<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\MemberApprovalService;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Helpers\Session;
use App\Helpers\Csrf;
use Exception;
use Throwable;

class MemberApprovalController
{
    private MemberApprovalService $approvalService;

    public function __construct()
    {
        $this->approvalService = new MemberApprovalService();
    }

    public function approve(int $memberId): void
    {
        AuthMiddleware::handle();

        PermissionMiddleware::handle('members.approve');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            http_response_code(419);
            exit('Invalid or expired security token. Refresh and try again.');
        }

        try {
            $userId = (int) ($_SESSION['user_id'] ?? 0);

            if ($userId < 1) {
                throw new Exception(
                    'Your session has expired. Please log in again.'
                );
            }

            $this->approvalService->approve($memberId, $userId);

            Session::flash(
                'success',
                'Member approved successfully. The member is now active.'
            );

            header('Location: /members/' . $memberId);
            exit;

        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());

            header('Location: /members/' . $memberId);
            exit;
        }
    }
}
