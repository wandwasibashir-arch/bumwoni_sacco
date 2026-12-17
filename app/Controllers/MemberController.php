<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\MemberService;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Helpers\Session;
use App\Helpers\Csrf;
use Exception;

class MemberController
{
    private MemberService $members;

    public function __construct()
    {
        $this->members = new MemberService();
    }

    /**
     * Display all members.
     */
    public function index(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('members.view');

        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? '');

        $members = $this->members->getAll($search, $status);

        $pageTitle = 'Members Management';
        $contentView = BASE_PATH . '/app/Views/members/index-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Display the member registration form.
     */
    public function create(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('members.create');

        $pageTitle = 'Register Member';
        $contentView = BASE_PATH . '/app/Views/members/create-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Save a newly registered member.
     */
    public function store(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('members.create');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            http_response_code(419);
            exit('Invalid or expired security token. Please refresh and try again.');
        }

        try {
            $userId = (int) ($_SESSION['user_id'] ?? 0);

            if ($userId < 1) {
                throw new Exception('Your session has expired. Please log in again.');
            }

            $memberId = $this->members->create($_POST, $userId);

            Session::flash(
                'success',
                'Member registered successfully. Membership number has been generated.'
            );

            header('Location: /members/' . $memberId);
            exit;

        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());

            header('Location: /members/create');
            exit;
        }
    }

    /**
     * Display an individual member's profile.
     */
    public function show(int $memberId): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('members.view');

        $member = $this->members->findById($memberId);

        if (!$member) {
            http_response_code(404);
            exit('Member not found.');
        }

        $exitHistory = $this->members->getMemberExitHistory($memberId);

        $pageTitle = 'Member Details';
        $contentView = BASE_PATH . '/app/Views/members/show-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Display the member editing form.
     */
    public function edit(int $memberId): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('members.edit');

        $member = $this->members->findById($memberId);

        if (!$member) {
            http_response_code(404);
            exit('Member not found.');
        }

        $kin = $this->members->getPrimaryNextOfKin($memberId);

        $pageTitle = 'Edit Member';
        $contentView = BASE_PATH . '/app/Views/members/edit-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Save changes to an existing member.
     */
    public function update(int $memberId): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('members.edit');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            http_response_code(419);
            exit('Invalid or expired security token. Please refresh and try again.');
        }

        try {
            $member = $this->members->findById($memberId);

            if (!$member) {
                http_response_code(404);
                exit('Member not found.');
            }

            $this->members->update($memberId, $_POST);

            Session::flash(
                'success',
                'Member information updated successfully.'
            );

            header('Location: /members/' . $memberId);
            exit;

        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());

            header('Location: /members/' . $memberId . '/edit');
            exit;
        }
    }

    /* =========================================================
       MEMBER EXIT MODULE
       ========================================================= */

    /**
     * Submit a member exit request.
     */
    public function requestExit(int $memberId): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('members.exit.request');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            http_response_code(419);
            exit('Invalid or expired security token.');
        }

        try {
            $userId = $this->authenticatedUserId();

            $this->members->requestExit(
                $memberId,
                $userId,
                trim($_POST['exit_reason'] ?? '')
            );

            Session::flash(
                'success',
                'Member exit request submitted successfully. Awaiting Manager review.'
            );

        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: /members/' . $memberId);
        exit;
    }

    /**
     * Display pending member exit requests.
     */
    public function pendingExits(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('members.exit.approve');

        $requests = $this->members->getPendingExitRequests();

        $pageTitle = 'Pending Member Exits';
        $contentView = BASE_PATH . '/app/Views/members/pending-exits-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Display completed member exits.
     */
    public function exitedMembers(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('members.view');

        $members = $this->members->getExitedMembers();

        $pageTitle = 'Exited Members';
        $contentView = BASE_PATH . '/app/Views/members/exited-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Reject a member exit request.
     */
    public function rejectExit(int $requestId): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('members.exit.approve');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            http_response_code(419);
            exit('Invalid or expired security token.');
        }

        try {
            $this->members->rejectExitRequest(
                $requestId,
                $this->authenticatedUserId(),
                trim($_POST['review_notes'] ?? '')
            );

            Session::flash(
                'success',
                'Member exit request rejected successfully.'
            );

        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: /members/pending-exits');
        exit;
    }

    /**
     * Complete a member exit after all clearance checks.
     */
    public function completeExit(int $requestId): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('members.exit.approve');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            http_response_code(419);
            exit('Invalid or expired security token.');
        }

        try {
            $this->members->completeExitRequest(
                $requestId,
                $this->authenticatedUserId()
            );

            Session::flash(
                'success',
                'Member exit completed. Membership and eligible savings accounts have been closed.'
            );

        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: /members/pending-exits');
        exit;
    }

    /**
     * Get authenticated user ID.
     */
    private function authenticatedUserId(): int
    {
        $user = Session::get('user', []);

        $userId = (int) (
            Session::get('user_id')
            ?? (is_array($user) ? ($user['user_id'] ?? 0) : 0)
            ?? ($_SESSION['user_id'] ?? 0)
        );

        if ($userId < 1) {
            throw new Exception(
                'Your session has expired. Please log in again.'
            );
        }

        return $userId;
    }
}
