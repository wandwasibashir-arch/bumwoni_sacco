<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Services\BorrowerService;
use Throwable;

class BorrowerController
{
    private BorrowerService $service;

    public function __construct()
    {
        $this->service = new BorrowerService();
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
        $activePage = 'borrowers';
        $contentView = BASE_PATH . '/app/Views/' . $view . '-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    public function index(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('borrowers.view');

        $search = trim((string) ($_GET['search'] ?? ''));
        $type = trim((string) ($_GET['type'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));

        $borrowers = $this->service->getAll($search, $type, $status);

        $this->render('borrowers/index', 'Borrowers Register', [
            'borrowers' => $borrowers,
            'search' => $search,
            'type' => $type,
            'status' => $status,
        ]);
    }

    public function create(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('borrowers.create');

        $members = $this->service->getMembersAvailableForBorrowerRegistration();

        $this->render('borrowers/create', 'Register Borrower', [
            'members' => $members,
        ]);
    }

    public function store(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('borrowers.create');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::redirect('/borrowers/create');
            return;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash('error', 'Your session expired. Please try again.');
            Response::redirect('/borrowers/create');
            return;
        }

        try {
            $userId = $this->userId();
            if ($userId < 1) {
                throw new \RuntimeException('Your login session could not be verified. Please sign in again.');
            }

            $type = strtoupper(trim((string) ($_POST['borrower_type'] ?? '')));

            if ($type === 'MEMBER') {
                $id = $this->service->registerMember(
                    (int) ($_POST['member_id'] ?? 0),
                    $userId
                );
            } elseif ($type === 'NON_MEMBER') {
                $id = $this->service->registerNonMember($_POST, $userId);
            } else {
                throw new \InvalidArgumentException('Select whether the borrower is a member or non-member.');
            }

            Session::flash('success', 'Borrower registered successfully.');
            Response::redirect('/borrowers/' . $id);
        } catch (Throwable $e) {
            error_log('Borrower registration failed: ' . $e->getMessage());
            Session::flash('error', $e->getMessage());
            Response::redirect('/borrowers/create');
        }
    }

    public function show(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('borrowers.view');

        $borrower = $this->service->findById($id);

        if (!$borrower) {
            Session::flash('error', 'Borrower not found.');
            Response::redirect('/borrowers');
            return;
        }

        $this->render('borrowers/show', 'Borrower Details', [
            'borrower' => $borrower,
        ]);
    }
}
