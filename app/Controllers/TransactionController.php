<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Services\TransactionService;
use Throwable;

final class TransactionController
{
    private TransactionService $service;

    public function __construct()
    {
        $this->service = new TransactionService();
    }

    private function authorize(string $permission): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle($permission);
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
            throw new \RuntimeException(
                'View file not found: ' . $view
            );
        }

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Financial transaction register.
     */
    public function index(): void
    {
        $this->authorize('transactions.view');

        $filters = [
            'search' => trim(
                (string) ($_GET['search'] ?? '')
            ),

            'type' => trim(
                (string) ($_GET['type'] ?? '')
            ),

            'status' => trim(
                (string) ($_GET['status'] ?? '')
            ),

            'from_date' => trim(
                (string) ($_GET['from_date'] ?? '')
            ),

            'to_date' => trim(
                (string) ($_GET['to_date'] ?? '')
            ),
        ];

        try {
            $transactions = $this->service->getTransactions(
                $filters
            );

            $summary = $this->service->getSummary();

            $this->render(
                'transactions/index-content',
                [
                    'transactions' => $transactions,
                    'summary' => $summary,
                    'filters' => $filters,
                ]
            );

        } catch (Throwable $e) {
            error_log(
                'Transaction register error: ' .
                $e->getMessage()
            );

            Session::flash(
                'error',
                'Unable to load the transaction register. Please try again.'
            );

            $this->render(
                'transactions/index-content',
                [
                    'transactions' => [],
                    'summary' => [],
                    'filters' => $filters,
                ]
            );
        }
    }

    /**
     * View transaction details.
     */
    public function show(int $id): void
    {
        $this->authorize('transactions.view');

        if ($id < 1) {
            Session::flash(
                'error',
                'Invalid transaction reference.'
            );

            $this->redirect('/transactions');
        }

        try {
            $transaction = $this->service->getTransaction($id);

            if (!$transaction) {
                Session::flash(
                    'error',
                    'The requested transaction could not be found.'
                );

                $this->redirect('/transactions');
            }

            $this->render(
                'transactions/show-content',
                [
                    'transaction' => $transaction,
                ]
            );

        } catch (Throwable $e) {
            error_log(
                'Transaction details error: ' .
                $e->getMessage()
            );

            Session::flash(
                'error',
                'Unable to load transaction details.'
            );

            $this->redirect('/transactions');
        }
    }
}
