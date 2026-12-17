<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Services\InterestAccrualService;
use App\Services\LoanRepaymentService;
use Throwable;

final class LoanRepaymentController
{
    private LoanRepaymentService $service;
    private InterestAccrualService $interestService;

    public function __construct()
    {
        $this->service = new LoanRepaymentService();
        $this->interestService = new InterestAccrualService();
    }

    /**
     * Loan repayment register.
     */
    public function index(): void
    {
        $this->authorize('loans.view');

        try {
            $search = trim((string) ($_GET['search'] ?? ''));

            $loans = $this->service->getLoans($search);

            $this->render('loans/repayments-index-content', [
                'loans' => $loans,
                'search' => $search,
                'success' => Session::getFlash('success'),
                'error' => Session::getFlash('error'),
            ]);
        } catch (Throwable $e) {
            error_log(
                'Loan repayment register error: ' .
                $e->getMessage() .
                PHP_EOL .
                $e->getTraceAsString()
            );

            Session::flash(
                'error',
                'Unable to load the loan repayment register. Please try again.'
            );

            $this->redirect('/loans');
        }
    }

    /**
     * Show repayment form.
     */
    public function create(int $id): void
    {
        $this->authorize('loans.view');

        try {
            $loan = $this->service->getLoan($id);

            if (!$loan) {
                Session::flash('error', 'Loan record was not found.');
                $this->redirect('/loans/repayments');
            }

            $this->render('loans/repayment-create-content', [
                'loan' => $loan,
                'csrfToken' => Csrf::token(),
                'success' => Session::getFlash('success'),
                'error' => Session::getFlash('error'),
            ]);
        } catch (Throwable $e) {
            error_log(
                'Loan repayment form error: ' .
                $e->getMessage() .
                PHP_EOL .
                $e->getTraceAsString()
            );

            Session::flash(
                'error',
                'Unable to load the repayment form. Please try again.'
            );

            $this->redirect('/loans/repayments');
        }
    }

    /**
     * Save repayment.
     */
    public function store(int $id): void
    {
        $this->authorize('loans.repay');

        if (!$this->validCsrf()) {
            Session::flash(
                'error',
                'Your session has expired. Please try again.'
            );

            $this->redirect('/loans/' . $id . '/repay');
        }

        $amount = filter_var(
            $_POST['amount'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        $cashAccountId = filter_var(
            $_POST['cash_account_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $method = strtoupper(
            trim((string) ($_POST['payment_method'] ?? ''))
        );

        $date = trim(
            (string) ($_POST['payment_date'] ?? date('Y-m-d'))
        );

        $reference = trim(
            (string) ($_POST['external_reference'] ?? '')
        );

        $notes = trim(
            (string) ($_POST['notes'] ?? '')
        );

        $userId = $this->userId();

        try {
            if (
                $amount === false ||
                $cashAccountId === false ||
                (float) $amount <= 0 ||
                (int) $cashAccountId < 1 ||
                $userId < 1
            ) {
                throw new \RuntimeException(
                    'Enter a valid repayment amount and payment account.'
                );
            }

            $result = $this->service->recordRepayment(
                $id,
                (float) $amount,
                (int) $cashAccountId,
                $method,
                $reference !== '' ? $reference : null,
                $date,
                $userId,
                $notes !== '' ? $notes : null
            );

            Session::flash(
                'success',
                'Repayment posted successfully. Receipt ' .
                $result['receipt_number'] . '.'
            );

            $this->redirect(
                '/loan-repayments/receipt/' . $result['receipt_id']
            );
        } catch (Throwable $e) {
            error_log(
                'Loan repayment posting error: ' .
                $e->getMessage() .
                PHP_EOL .
                $e->getTraceAsString()
            );

            Session::flash('error', $e->getMessage());

            $this->redirect('/loans/' . $id . '/repay');
        }
    }

    /**
     * Display repayment receipt.
     */
    public function receipt(int $id): void
    {
        $this->authorize('receipts.view');

        try {
            $receipt = $this->service->getReceipt($id);

            if (!$receipt) {
                Session::flash(
                    'error',
                    'Repayment receipt was not found.'
                );

                $this->redirect('/loans/repayments');
            }

            $this->render('loans/repayment-receipt-content', [
                'receipt' => $receipt,
                'success' => Session::getFlash('success'),
                'error' => Session::getFlash('error'),
            ]);
        } catch (Throwable $e) {
            error_log(
                'Loan repayment receipt error: ' .
                $e->getMessage() .
                PHP_EOL .
                $e->getTraceAsString()
            );

            Session::flash(
                'error',
                'Unable to load the repayment receipt.'
            );

            $this->redirect('/loans/repayments');
        }
    }

    /**
     * Display loan statement.
     */
    public function statement(int $id): void
    {
        $this->authorize('loans.view');

        try {
            $loan = $this->service->getStatement($id);

            if (!$loan) {
                Session::flash('error', 'Loan record was not found.');
                $this->redirect('/loans/repayments');
            }

            $this->render('loans/loan-statement-content', [
                'loan' => $loan,
                'success' => Session::getFlash('success'),
                'error' => Session::getFlash('error'),
            ]);
        } catch (Throwable $e) {
            error_log(
                'Loan statement error: ' .
                $e->getMessage() .
                PHP_EOL .
                $e->getTraceAsString()
            );

            Session::flash(
                'error',
                'Unable to load the loan statement.'
            );

            $this->redirect('/loans/repayments');
        }
    }

    /**
     * Accrue monthly loan interest.
     */
    public function accrueInterest(): void
    {
        $this->authorize('loans.repay');

        if (!$this->validCsrf()) {
            Session::flash(
                'error',
                'Your session has expired. Please try again.'
            );

            $this->redirect('/loans/repayments');
        }

        try {
            $loanId = filter_var(
                $_POST['loan_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$loanId || $loanId < 1) {
                throw new \RuntimeException(
                    'Select a valid loan for interest accrual.'
                );
            }

            $userId = $this->userId();

            if ($userId < 1) {
                throw new \RuntimeException(
                    'Unable to identify the logged-in user.'
                );
            }

            $result = $this->interestService->accrueLoan(
                (int) $loanId,
                $userId,
                date('Y-m-d')
            );

            Session::flash(
                'success',
                $result['periods'] .
                ' interest period(s) posted. Total interest accrued: UGX ' .
                number_format((float) $result['interest'], 2) . '.'
            );
        } catch (Throwable $e) {
            error_log(
                'Interest accrual error: ' .
                $e->getMessage() .
                PHP_EOL .
                $e->getTraceAsString()
            );

            Session::flash('error', $e->getMessage());
        }

        $this->redirect('/loans/repayments');
    }

    /**
     * Authentication and permission checks.
     */
    private function authorize(string $permission): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle($permission);
    }

    /**
     * Validate CSRF token.
     */
    private function validCsrf(): bool
    {
        $token = $_POST['_token'] ?? null;

        return is_string($token) && Csrf::verify($token);
    }

    /**
     * Get logged-in user ID.
     */
    private function userId(): int
    {
        $id = Session::get('user_id');

        if (is_numeric($id) && (int) $id > 0) {
            return (int) $id;
        }

        $user = Session::get('user', []);

        return is_array($user)
            ? (int) ($user['user_id'] ?? 0)
            : 0;
    }

    /**
     * Render application view.
     */
    private function render(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);

        $pageTitle = match ($view) {
            'loans/repayments-index-content' => 'Loan Repayments',
            'loans/repayment-create-content' => 'Record Loan Repayment',
            'loans/repayment-receipt-content' => 'Loan Repayment Receipt',
            'loans/loan-statement-content' => 'Loan Statement',
            default => 'Loan Management',
        };

        $activePage = 'loans';

        $contentView = BASE_PATH .
            '/app/Views/' . $view . '.php';

        if (!is_file($contentView)) {
            throw new \RuntimeException(
                'Loan repayment view not found: ' . $contentView
            );
        }

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Redirect to another page.
     */
    private function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }
}
