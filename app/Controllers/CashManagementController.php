<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Services\CashManagementService;
use App\Services\TellerTransactionHistoryService;
use RuntimeException;
use Throwable;

final class CashManagementController
{
    private CashManagementService $service;

    public function __construct()
    {
        $this->service = new CashManagementService();
    }

    private function userId(): int
    {
        $id = Session::get('user_id');

        if (!$id) {
            $user = Session::get('user');

            $id = is_array($user)
                ? ($user['user_id'] ?? null)
                : null;
        }

        return (int) $id;
    }

    private function authorize(string $permission): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle($permission);
    }

    private function verifyCsrf(): void
    {
        $token = $_POST['_token'] ?? null;

        if (!Csrf::verify(is_string($token) ? $token : null)) {
            throw new RuntimeException(
                'Your security token has expired. Refresh the page and try again.'
            );
        }
    }

    private function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    private function render(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);

        $contentView = BASE_PATH
            . '/app/Views/'
            . $view
            . '.php';

        if (!is_file($contentView)) {
            throw new RuntimeException(
                'View file not found: ' . $view
            );
        }

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Cash management overview.
     */
    public function index(): void
    {
        $this->authorize('cash_sessions.view');

        $status = strtoupper(
            trim((string) ($_GET['status'] ?? ''))
        );

        if (!in_array($status, ['', 'OPEN', 'CLOSED'], true)) {
            $status = '';
        }

        try {
            $sessions = $this->service->getSessions($status);

            $myOpenSession = $this->service->getMyOpenSession(
                $this->userId()
            );

            $this->render(
                'cash-management/index-content',
                [
                    'sessions' => $sessions,
                    'myOpenSession' => $myOpenSession,
                    'selectedStatus' => $status,
                ]
            );
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());

            $this->render(
                'cash-management/index-content',
                [
                    'sessions' => [],
                    'myOpenSession' => null,
                    'selectedStatus' => $status,
                ]
            );
        }
    }

    /**
     * Form for opening the shared drawer.
     */
    public function openForm(): void
    {
        $this->authorize('cash_sessions.open');

        try {
            $existing = $this->service->getMyOpenSession(
                $this->userId()
            );

            if ($existing) {
                Session::flash(
                    'error',
                    'The shared cash drawer is already open.'
                );

                $this->redirect('/cash-management');
            }

            $accounts = $this->service->getCashAccounts();

            $this->render(
                'cash-management/open-content',
                [
                    'accounts' => $accounts,
                    'existingSession' => null,
                ]
            );
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/cash-management');
        }
    }

    /**
     * Open the shared physical cash drawer.
     */
    public function open(): void
    {
        $this->authorize('cash_sessions.open');

        try {
            $this->verifyCsrf();

            $cashAccountId = (int) (
                $_POST['cash_account_id'] ?? 0
            );

            $openingBalance = (float) (
                $_POST['opening_balance'] ?? 0
            );

            $sessionId = $this->service->openSession(
                $cashAccountId,
                $openingBalance,
                $this->userId()
            );

            Session::flash(
                'success',
                'The shared cash drawer has been opened successfully.'
            );

            $this->redirect(
                '/cash-management/sessions/' . $sessionId
            );
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/cash-management/open');
        }
    }

    /**
     * Shared drawer details, teller batches and movement register.
     */
    public function show(int $id): void
    {
        $this->authorize('cash_sessions.view');

        try {
            if ($id < 1) {
                throw new RuntimeException(
                    'Invalid cash drawer session.'
                );
            }

            $session = $this->service->getSession($id);

            if (!$session) {
                Session::flash(
                    'error',
                    'Cash drawer session not found.'
                );

                $this->redirect('/cash-management');
            }

            $this->render(
                'cash-management/show-content',
                [
                    'session' => $session,
                ]
            );
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/cash-management');
        }
    }

    /**
     * Confirm an individual teller collection period.
     *
     * This does not close the shared cash drawer.
     */
    public function confirmCollection(int $id): void
    {
        $this->authorize('cash_collections.confirm');

        $returnUrl = '/cash-management';

        try {
            $this->verifyCsrf();

            if ($id < 1) {
                throw new RuntimeException(
                    'Invalid collection period.'
                );
            }

            $notes = trim(
                (string) ($_POST['confirmation_notes'] ?? '')
            );

            if (mb_strlen($notes) > 500) {
                throw new RuntimeException(
                    'Confirmation notes cannot exceed 500 characters.'
                );
            }

            $accountantId = $this->userId();

            if ($accountantId < 1) {
                throw new RuntimeException(
                    'Your login session has expired. Please sign in again.'
                );
            }

            /*
             * Find the drawer before confirming so we can return
             * the accountant to the correct drawer details page.
             */
            $batchSessionId = $this->service->getSessionIdForBatch($id);

            if ($batchSessionId > 0) {
                $returnUrl = '/cash-management/sessions/'
                    . $batchSessionId;
            }

            $this->service->confirmCollection(
                $id,
                $accountantId,
                $notes !== '' ? $notes : null
            );

            Session::flash(
                'success',
                'Teller collection confirmed successfully. The shared drawer remains open, and the teller can start a new collection period.'
            );

        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        $this->redirect($returnUrl);
    }

/**
 * Teller transaction history.
 *
 * URL: /cash-management/teller-history
 */
public function tellerHistory(): void
{
    $this->authorize('cash_sessions.view');

    $service = new TellerTransactionHistoryService();

    $search = trim((string) ($_GET['search'] ?? ''));
    $tellerId = (int) ($_GET['teller_id'] ?? 0);
    $dateFrom = trim((string) ($_GET['date_from'] ?? ''));
    $dateTo = trim((string) ($_GET['date_to'] ?? ''));
    $status = strtoupper(trim((string) ($_GET['status'] ?? 'ALL')));

    $tellers = $service->searchTellers($search);

    $teller = null;
    $history = [
        'transactions' => [],
        'batches' => [],
        'totals' => [
            'cash_received' => 0,
            'cash_paid' => 0,
            'net_cash' => 0,
            'transaction_count' => 0,
        ],
    ];

    $error = null;

    if ($tellerId > 0) {
        try {
            $teller = $service->getTeller($tellerId);

            if (!$teller) {
                throw new \RuntimeException('The selected teller was not found.');
            }

            $history = $service->getTellerHistory(
                $tellerId,
                $dateFrom,
                $dateTo,
                $status
            );
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
    }

    $this->render('cash-management/teller-history-content', [
        'tellers' => $tellers,
        'teller' => $teller,
        'history' => $history,
        'search' => $search,
        'tellerId' => $tellerId,
        'dateFrom' => $dateFrom,
        'dateTo' => $dateTo,
        'status' => $status,
        'error' => $error,
    ]);
}

}
