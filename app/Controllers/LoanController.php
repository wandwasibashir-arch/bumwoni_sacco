<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Services\LoanApplicationService;
use Throwable;

class LoanController
{
    private LoanApplicationService $service;

    public function __construct()
    {
        $this->service = new LoanApplicationService();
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

    public function index(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.view');

        $search = trim((string) ($_GET['search'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));

        $applications = $this->service->getAll($search, $status);

        $this->render('loans/index', 'Loan Applications', [
            'applications' => $applications,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.apply');

        $formData = $this->service->getFormData();

        $this->render('loans/create', 'New Loan Application', $formData);
    }

    public function store(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.apply');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::redirect('/loans/applications/create');
            return;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash('error', 'Your session expired. Please try again.');
            Response::redirect('/loans/applications/create');
            return;
        }

        try {
            $userId = $this->userId();

            if ($userId < 1) {
                throw new \RuntimeException('Your login session could not be verified. Please sign in again.');
            }

            $id = $this->service->create($_POST, $userId);

            Session::flash('success', 'Loan application submitted successfully.');
            Response::redirect('/loans/applications/' . $id);
        } catch (Throwable $e) {
            error_log('Loan application submission failed: ' . $e->getMessage());
            Session::flash('error', $e->getMessage());
            Response::redirect('/loans/applications/create');
        }
    }

    public function show(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.view');

        $application = $this->service->findById($id);

        if (!$application) {
            Session::flash('error', 'Loan application not found.');
            Response::redirect('/loans');
            return;
        }

        $this->render('loans/show', 'Loan Application Details', [
            'application' => $application,
        ]);
    }
}
