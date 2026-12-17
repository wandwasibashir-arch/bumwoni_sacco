<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\SavingsService;
use App\Services\PermissionService;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Helpers\Session;
use App\Helpers\Csrf;
use Exception;

class SavingsController
{
    private SavingsService $savings;

    private PermissionService $permissions;

    public function __construct()
    {
        $this->savings = new SavingsService();
        $this->permissions = new PermissionService();
    }

    public function index(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('savings.view');

        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? '');

        $accounts = $this->savings->getAccounts($search, $status);

        $pageTitle = 'Savings Management';
        $contentView = BASE_PATH . '/app/Views/savings/index-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    public function create(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('savings.accounts.manage');

        $members = $this->savings->getMembersWithoutAccounts();

        $pageTitle = 'Open Savings Account';
        $contentView = BASE_PATH . '/app/Views/savings/create-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    public function store(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('savings.accounts.manage');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            http_response_code(419);
            exit('Invalid or expired security token.');
        }

        try {
            $accountId = $this->savings->openAccount(
                (int) ($_POST['member_id'] ?? 0),
                trim($_POST['opened_date'] ?? '')
            );

            Session::flash(
                'success',
                'Savings account application submitted successfully. It is awaiting SACCO Manager approval.'
            );

            header('Location: /savings/' . $accountId);
            exit;
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());

            header('Location: /savings/create');
            exit;
        }
    }

    public function show(int $accountId): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('savings.view');

        $account = $this->savings->findAccount($accountId);

        if (!$account) {
            http_response_code(404);
            exit('Savings account not found.');
        }

        $pageTitle = 'Savings Account Details';
        $contentView = BASE_PATH . '/app/Views/savings/show-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Display savings accounts awaiting manager approval.
     */
    
public function pendingApprovals(): void
{
    AuthMiddleware::handle();
    PermissionMiddleware::handle('savings.accounts.approve');

    $accounts = $this->savings->getPendingAccounts();
    $rejectedAccounts = $this->savings->getRejectedAccounts();

    $pageTitle = 'Pending Savings Account Approvals';
    $contentView = BASE_PATH . '/app/Views/savings/pending-approvals-content.php';

    require BASE_PATH . '/app/Views/layouts/app.php';
}


    /**
     * Approve and activate a pending savings account.
     */
    public function approveAccount(int $accountId): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('savings.accounts.approve');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            http_response_code(419);
            exit('Invalid or expired security token.');
        }

        try {
            $userId = $this->getAuthenticatedUserId();

            $this->savings->reviewAccount(
                $accountId,
                $userId,
                'APPROVE',
                trim($_POST['review_notes'] ?? '')
            );

            Session::flash(
                'success',
                'Savings account approved and activated successfully.'
            );
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: /savings/pending-approvals');
        exit;
    }

    /**
     * Reject a pending savings account application.
     */
    public function rejectAccount(int $accountId): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('savings.accounts.approve');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            http_response_code(419);
            exit('Invalid or expired security token.');
        }

        try {
            $userId = $this->getAuthenticatedUserId();

            $this->savings->reviewAccount(
                $accountId,
                $userId,
                'REJECT',
                trim($_POST['review_notes'] ?? '')
            );

            Session::flash(
                'success',
                'Savings account application rejected.'
            );
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: /savings/pending-approvals');
        exit;
    }

/**
 * Return a rejected savings account application to pending review.
 */
public function reconsiderAccount(int $accountId): void
{
    AuthMiddleware::handle();
    PermissionMiddleware::handle('savings.accounts.approve');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }

    if (!Csrf::verify($_POST['_token'] ?? '')) {
        http_response_code(419);
        exit('Invalid or expired security token.');
    }

    try {
        $userId = $this->getAuthenticatedUserId();

        $this->savings->reconsiderAccount(
            $accountId,
            $userId
        );

        Session::flash(
            'success',
            'The rejected application has been returned to pending approvals.'
        );
    } catch (Exception $e) {
        Session::flash('error', $e->getMessage());
    }

    header('Location: /savings/pending-approvals');
    exit;
}


    public function deposit(int $accountId): void
    {
        $this->postSavingsTransaction($accountId, 'DEPOSIT');
    }

    public function withdraw(int $accountId): void
    {
        $this->postSavingsTransaction($accountId, 'WITHDRAWAL');
    }

    /**
     * Process a savings deposit or withdrawal.
     */
    private function postSavingsTransaction(
        int $accountId,
        string $type
    ): void {
        AuthMiddleware::handle();

        $userId = $this->getAuthenticatedUserId();

        $specificPermission = $type === 'DEPOSIT'
            ? 'savings.deposit'
            : 'savings.withdraw';

        $hasPermission =
            $this->permissions->userHasPermission(
                $userId,
                'savings.transactions.manage'
            )
            ||
            $this->permissions->userHasPermission(
                $userId,
                $specificPermission
            );

        if (!$hasPermission) {
            http_response_code(403);
            exit('403 - You do not have permission to access this resource.');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            http_response_code(419);
            exit('Invalid or expired security token.');
        }

        try {
            $receiptId = $this->savings->postTransaction(
                $accountId,
                $type,
                (float) ($_POST['amount'] ?? 0),
                trim($_POST['payment_method'] ?? ''),
                trim($_POST['description'] ?? ''),
                $userId,
                trim($_POST['external_reference'] ?? '') ?: null
            );

            Session::flash(
                'success',
                ucfirst(strtolower($type)) .
                ' posted successfully. Receipt generated.'
            );

            header('Location: /savings/receipt/' . $receiptId);
            exit;
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());

            header('Location: /savings/' . $accountId);
            exit;
        }
    }

    public function receipt(int $receiptId): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('savings.view');

        $receipt = $this->savings->findReceipt($receiptId);

        if (!$receipt) {
            http_response_code(404);
            exit('Receipt not found.');
        }

        $pageTitle = 'Savings Receipt';
        $contentView = BASE_PATH . '/app/Views/savings/receipt-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Resolve the authenticated user's ID from the session.
     */
    private function getAuthenticatedUserId(): int
    {
        $user = Session::get('user', []);

        $userId = is_array($user)
            ? (int) ($user['user_id'] ?? 0)
            : 0;

        if ($userId < 1) {
            $userId = (int) Session::get('user_id', 0);
        }

        if ($userId < 1) {
            $userId = (int) ($_SESSION['user_id'] ?? 0);
        }

        if ($userId < 1) {
            throw new Exception(
                'Your session has expired. Please log in again.'
            );
        }

        return $userId;
    }
}
