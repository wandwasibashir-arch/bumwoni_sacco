<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Services\GuarantorManagementService;
use App\Services\PermissionService;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class GuarantorController
{
    private GuarantorManagementService $service;

    private PermissionService $permissionService;

    public function __construct()
    {
        $this->service = new GuarantorManagementService();
        $this->permissionService = new PermissionService();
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

    /**
     * Check whether the current user has the Accountant role.
     */
    private function isAccountant(): bool
    {
        $userId = $this->userId();

        if ($userId < 1) {
            return false;
        }

        return $this->permissionService->userHasRole(
            $userId,
            'Accountant'
        );
    }

    private function render(
        string $view,
        string $title,
        array $data = []
    ): void {
        extract($data, EXTR_SKIP);

        $pageTitle = $title;
        $activePage = 'guarantors';

        $contentView = BASE_PATH
            . '/app/Views/'
            . $view
            . '-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * List guarantors.
     */
    public function index(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('guarantors.view');

        $search = trim((string) ($_GET['search'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $loanId = (int) ($_GET['loan_id'] ?? 0);

        $guarantors = $this->service->getAll(
            $search,
            $status,
            $loanId
        );

        $this->render(
            'guarantors/index',
            'Guarantor Management',
            [
                'guarantors' => $guarantors,
                'search' => $search,
                'status' => $status,
                'loanId' => $loanId,
            ]
        );
    }

    /**
     * Display guarantor registration form.
     */
    public function create(): void
    {
        AuthMiddleware::handle();

        if ($this->isAccountant()) {
            Session::flash(
                'error',
                'Your account is not permitted to add guarantors.'
            );

            Response::redirect('/guarantors');
            return;
        }

        PermissionMiddleware::handle('guarantors.create');

        $this->render(
            'guarantors/create',
            'Add Loan Guarantor',
            [
                'loans' => $this->service->getLoans(),
                'members' => $this->service->getEligibleMembers(),
            ]
        );
    }

    /**
     * Save a guarantor.
     */
    public function store(): void
    {
        AuthMiddleware::handle();

        if ($this->isAccountant()) {
            Session::flash(
                'error',
                'Your account is not permitted to add guarantors.'
            );

            Response::redirect('/guarantors');
            return;
        }

        PermissionMiddleware::handle('guarantors.create');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::redirect('/guarantors/create');
            return;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash(
                'error',
                'Your session expired. Please try again.'
            );

            Response::redirect('/guarantors/create');
            return;
        }

        try {
            $userId = $this->userId();

            if ($userId < 1) {
                throw new RuntimeException(
                    'Your login session could not be verified.'
                );
            }

            $id = $this->service->create($_POST, $userId);

            Session::flash(
                'success',
                'Guarantor record created successfully.'
            );

            Response::redirect('/guarantors/' . $id);
        } catch (Throwable $e) {
            error_log(
                'Guarantor creation failed: ' . $e->getMessage()
            );

            Session::flash('error', $e->getMessage());

            Response::redirect('/guarantors/create');
        }
    }

    /**
     * Display guarantor details.
     */
    public function show(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('guarantors.view');

        $guarantor = $this->service->getById($id);

        if (!$guarantor) {
            Session::flash(
                'error',
                'Guarantor record not found.'
            );

            Response::redirect('/guarantors');
            return;
        }

        $events = $this->service->getReservationEvents($id);

        $this->render(
            'guarantors/show',
            'Guarantor Details',
            [
                'guarantor' => $guarantor,
                'events' => $events,
            ]
        );
    }

    /**
     * Record guarantor consent.
     */
    public function consent(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('guarantors.consent');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::redirect('/guarantors/' . $id);
            return;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash(
                'error',
                'Your session expired. Please try again.'
            );

            Response::redirect('/guarantors/' . $id);
            return;
        }

        try {
            $status = strtoupper(
                trim((string) ($_POST['consent_status'] ?? ''))
            );

            if (!in_array(
                $status,
                ['CONSENTED', 'DECLINED', 'WITHDRAWN'],
                true
            )) {
                throw new InvalidArgumentException(
                    'Select a valid consent decision.'
                );
            }

            $this->service->updateConsent($id, $status);

            Session::flash(
                'success',
                'Guarantor consent updated successfully.'
            );
        } catch (Throwable $e) {
            error_log(
                'Guarantor consent update failed: ' . $e->getMessage()
            );

            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/guarantors/' . $id);
    }

    /**
     * Verify guarantor eligibility.
     */
    public function verify(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('guarantors.verify');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::redirect('/guarantors/' . $id);
            return;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash(
                'error',
                'Your session expired. Please try again.'
            );

            Response::redirect('/guarantors/' . $id);
            return;
        }

        try {
            $userId = $this->userId();

            if ($userId < 1) {
                throw new RuntimeException(
                    'Your login session could not be verified.'
                );
            }

            $decision = strtoupper(
                trim((string) ($_POST['verification_status'] ?? ''))
            );

            if (!in_array(
                $decision,
                ['VERIFIED', 'REJECTED'],
                true
            )) {
                throw new InvalidArgumentException(
                    'Select a valid verification decision.'
                );
            }

            $this->service->verify(
                $id,
                $userId,
                $decision
            );

            Session::flash(
                'success',
                'Guarantor verification updated successfully.'
            );
        } catch (Throwable $e) {
            error_log(
                'Guarantor verification failed: ' . $e->getMessage()
            );

            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/guarantors/' . $id);
    }

    /**
     * Reserve guarantor savings.
     */
    public function reserve(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle(
            'guarantors.reservations.manage'
        );

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::redirect('/guarantors/' . $id);
            return;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash(
                'error',
                'Your session expired. Please try again.'
            );

            Response::redirect('/guarantors/' . $id);
            return;
        }

        try {
            $userId = $this->userId();

            if ($userId < 1) {
                throw new RuntimeException(
                    'Your login session could not be verified.'
                );
            }

            $amount = (float) ($_POST['amount'] ?? 0);
            $reason = trim((string) ($_POST['reason'] ?? ''));

            $guarantor = $this->service->getById($id);

            if (!$guarantor) {
                throw new RuntimeException(
                    'Guarantor record not found.'
                );
            }

            $savingsAccountId = (int) (
                $guarantor['savings_account_id'] ?? 0
            );

            if ($savingsAccountId < 1) {
                throw new RuntimeException(
                    'This guarantor does not have a savings account.'
                );
            }

            $this->service->reserveSavings(
                $id,
                $savingsAccountId,
                $amount,
                $userId,
                $reason
            );

            Session::flash(
                'success',
                'Guarantor savings reservation recorded successfully.'
            );
        } catch (Throwable $e) {
            error_log(
                'Guarantor reservation failed: ' . $e->getMessage()
            );

            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/guarantors/' . $id);
    }

    /**
     * Increase an existing savings reservation.
     */
    public function increaseReservation(int $id): void
    {
        $this->reserve($id);
    }

    /**
     * Release all or part of a guarantor savings reservation.
     */
    public function release(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle(
            'guarantors.reservations.manage'
        );

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::redirect('/guarantors/' . $id);
            return;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash(
                'error',
                'Your session expired. Please try again.'
            );

            Response::redirect('/guarantors/' . $id);
            return;
        }

        try {
            $userId = $this->userId();

            if ($userId < 1) {
                throw new RuntimeException(
                    'Your login session could not be verified.'
                );
            }

            $amount = (float) ($_POST['amount'] ?? 0);
            $reason = trim((string) ($_POST['reason'] ?? ''));

            $this->service->releaseSavings(
                $id,
                $amount,
                $userId,
                $reason
            );

            Session::flash(
                'success',
                'Guarantor reservation release recorded successfully.'
            );
        } catch (Throwable $e) {
            error_log(
                'Guarantor reservation release failed: ' . $e->getMessage()
            );

            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/guarantors/' . $id);
    }
}
