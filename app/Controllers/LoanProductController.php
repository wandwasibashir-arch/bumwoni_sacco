<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Services\LoanProductService;
use Throwable;

class LoanProductController
{
    private LoanProductService $service;

    public function __construct()
    {
        $this->service = new LoanProductService();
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
        $activePage = 'loan-products';
        $contentView = BASE_PATH . '/app/Views/' . $view . '-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    public function index(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.view');

        $search = trim((string) ($_GET['search'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));

        $products = $this->service->getAll($search, $status);

        $this->render('loan-products/index', 'Loan Products', [
            'products' => $products,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.products.manage');

        $this->render('loan-products/create', 'Create Loan Product');
    }

    public function store(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.products.manage');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::redirect('/loan-products/create');
            return;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash('error', 'Your session expired. Please try again.');
            Response::redirect('/loan-products/create');
            return;
        }

        try {
            $this->service->create($_POST);
            Session::flash('success', 'Loan product created successfully.');
            Response::redirect('/loan-products');
        } catch (Throwable $e) {
            error_log('Loan product creation failed: ' . $e->getMessage());
            Session::flash('error', $e->getMessage());
            Response::redirect('/loan-products/create');
        }
    }

    public function edit(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.products.manage');

        $product = $this->service->findById($id);

        if (!$product) {
            Session::flash('error', 'Loan product not found.');
            Response::redirect('/loan-products');
            return;
        }

        $this->render('loan-products/edit', 'Edit Loan Product', [
            'product' => $product,
        ]);
    }

    public function update(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.products.manage');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::redirect('/loan-products');
            return;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash('error', 'Your session expired. Please try again.');
            Response::redirect("/loan-products/{$id}/edit");
            return;
        }

        try {
            $this->service->update($id, $_POST);
            Session::flash('success', 'Loan product updated successfully.');
            Response::redirect('/loan-products');
        } catch (Throwable $e) {
            error_log('Loan product update failed: ' . $e->getMessage());
            Session::flash('error', $e->getMessage());
            Response::redirect("/loan-products/{$id}/edit");
        }
    }

    public function toggleStatus(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loans.products.manage');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash('error', 'Invalid request. Please try again.');
            Response::redirect('/loan-products');
            return;
        }

        try {
            $active = (int) ($_POST['is_active'] ?? 0) === 1;
            $this->service->setStatus($id, $active);
            Session::flash('success', 'Loan product status updated.');
        } catch (Throwable $e) {
            error_log('Loan product status update failed: ' . $e->getMessage());
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/loan-products');
    }
}
