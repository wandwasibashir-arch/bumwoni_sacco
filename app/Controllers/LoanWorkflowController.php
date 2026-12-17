<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Services\LoanWorkflowService;
use Throwable;

class LoanWorkflowController
{
    private LoanWorkflowService $service;

    public function __construct()
    {
        $this->service = new LoanWorkflowService();
    }

    private function userId(): int
    {
        $user = Session::get('user');

        return (int) (
            (is_array($user) ? ($user['user_id'] ?? 0) : 0)
            ?: Session::get('user_id')
            ?: ($_SESSION['user_id'] ?? 0)
        );
    }

    private function render(string $view, string $title, array $data = []): void
    {
        extract($data, EXTR_SKIP);

        $pageTitle = $title;
        $activePage = 'loans';
        $contentView = BASE_PATH . '/app/Views/' . $view . '-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    private function postOnly(): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Session::flash('error', 'Invalid request method.');
            Response::redirect('/loans');
            return false;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash('error', 'Your session expired. Please try again.');
            Response::redirect('/loans');
            return false;
        }

        return true;
    }

    private function run(callable $action, string $redirect): void
    {
        try {
            $action();
        } catch (Throwable $e) {
            error_log('Loan workflow error: ' . $e->getMessage());
            Session::flash('error', $e->getMessage());
        }

        Response::redirect($redirect);
    }

    public function queue(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.view');

        $search = trim((string) ($_GET['search'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? 'SUBMITTED'));

        $this->render('loans/workflow-queue', 'Loan Assessment Queue', [
            'applications' => $this->service->getQueue($search, $status),
            'search' => $search,
            'status' => $status
        ]);
    }

    public function show(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.view');

        $application = $this->service->findApplication($id);

        if (!$application) {
            Session::flash('error', 'Loan application not found.');
            Response::redirect('/loans/workflow');
            return;
        }

        $this->render('loans/workflow-show', 'Loan Assessment and Disbursement', [
            'application' => $application,
            'eligibleGuarantors' => $this->service->getEligibleGuarantors()
        ]);
    }

    public function review(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.assess');

        if (!$this->postOnly()) {
            return;
        }

        $this->run(function () use ($id): void {
            $this->service->markUnderReview($id, $this->userId());
            Session::flash('success', 'Application moved to Under Review.');
        }, '/loans/workflow/' . $id);
    }

    public function decide(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.approve');

        if (!$this->postOnly()) {
            return;
        }

        $decision = strtoupper(trim((string) ($_POST['decision'] ?? '')));
        $amount = (float) ($_POST['approved_amount'] ?? 0);
        $term = (int) ($_POST['approved_term_months'] ?? 0);
        $rate = (float) ($_POST['interest_rate_monthly'] ?? 0);
        $notes = trim((string) ($_POST['decision_notes'] ?? ''));

        $this->run(function () use ($id, $decision, $amount, $term, $rate, $notes): void {
            $loanId = $this->service->decide(
                $id,
                $this->userId(),
                $decision,
                $amount,
                $term,
                $rate,
                $notes
            );

            Session::flash(
                'success',
                $decision === 'APPROVED'
                    ? 'Application approved. Loan account #' . $loanId . ' created.'
                    : 'Loan application rejected.'
            );
        }, '/loans/workflow/' . $id);
    }

    /**
     * Cancel a loan application that has not yet been approved.
     */
    public function cancel(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.approve');

        if (!$this->postOnly()) {
            return;
        }

        $reason = trim((string) ($_POST['cancellation_reason'] ?? ''));

        $this->run(function () use ($id, $reason): void {
            if ($reason === '') {
                throw new \RuntimeException(
                    'Please provide a reason for cancelling this application.'
                );
            }

            $this->service->cancelApplication(
                $id,
                $this->userId(),
                $reason
            );

            Session::flash(
                'success',
                'Loan application cancelled successfully.'
            );
        }, '/loans/workflow/' . $id);
    }

    public function addGuarantor(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('securities.manage');

        if (!$this->postOnly()) {
            return;
        }

        $this->run(function () use ($id): void {
            $this->service->addGuarantor(
                $id,
                (int) ($_POST['guarantor_member_id'] ?? 0),
                (float) ($_POST['guaranteed_amount'] ?? 0)
            );

            Session::flash(
                'success',
                'Guarantor added. Verification is still required.'
            );
        }, $this->backToLoan($id));
    }

    public function verifyGuarantor(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('guarantors.verify');

        if (!$this->postOnly()) {
            return;
        }

        $this->run(function () use ($id): void {
            $this->service->verifyGuarantor($id, $this->userId());

            Session::flash(
                'success',
                'Guarantor verified and savings reserved.'
            );
        }, $this->backToLoan());
    }

    public function addSecurity(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('securities.manage');

        if (!$this->postOnly()) {
            return;
        }

        $this->run(function () use ($id): void {
            $this->service->addSecurity(
                $id,
                strtoupper(trim((string) ($_POST['security_type'] ?? ''))),
                trim((string) ($_POST['description'] ?? '')),
                trim((string) ($_POST['owner_name'] ?? '')),
                (float) ($_POST['estimated_value'] ?? 0),
                trim((string) ($_POST['location_description'] ?? '')),
                trim((string) ($_POST['identification_reference'] ?? ''))
            );

            Session::flash(
                'success',
                'Security recorded. Verification is still required.'
            );
        }, $this->loanRedirect($id));
    }

    public function verifySecurity(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('securities.manage');

        if (!$this->postOnly()) {
            return;
        }

        $this->run(function () use ($id): void {
            $this->service->verifySecurity(
                $id,
                $this->userId(),
                trim((string) ($_POST['verification_notes'] ?? ''))
            );

            Session::flash('success', 'Security ownership verified.');
        }, $this->backToLoan());
    }

    public function disburse(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.disburse');

        if (!$this->postOnly()) {
            return;
        }

        $this->run(function () use ($id): void {
            $disbursementId = $this->service->disburse(
                $id,
                (float) ($_POST['amount'] ?? 0),
                trim((string) ($_POST['disbursement_date'] ?? date('Y-m-d'))),
                strtoupper(trim((string) ($_POST['payment_method'] ?? ''))),
                trim((string) ($_POST['destination_reference'] ?? '')),
                trim((string) ($_POST['notes'] ?? '')),
                $this->userId()
            );

            Session::flash(
                'success',
                'Disbursement posted successfully. Reference record #' . $disbursementId
            );
        }, $this->backToLoan());
    }

    private function loanRedirect(int $loanId): string
    {
        return '/loans/workflow/' . $this->applicationIdForLoan($loanId);
    }

    private function applicationIdForLoan(int $loanId): int
    {
        // The service can resolve the loan's application using the existing workflow data.
        $application = $this->service->findApplication($loanId);

        return $application
            ? (int) $application['loan_application_id']
            : $loanId;
    }

    private function backToLoan(int $fallbackId = 0): string
    {
        $id = (int) ($_POST['application_id'] ?? 0);

        if ($id <= 0) {
            $id = $fallbackId;
        }

        return $id > 0
            ? '/loans/workflow/' . $id
            : '/loans/workflow';
    }
}
