<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\PasswordController;
use App\Controllers\SetupController;
use App\Controllers\MemberController;
use App\Controllers\MemberApprovalController;
use App\Controllers\SavingsController;
use App\Controllers\LoanProductController;
use App\Controllers\BorrowerController;
use App\Controllers\LoanController;
use App\Controllers\LoanWorkflowController;
use App\Controllers\LoanRepaymentController;
use App\Controllers\CashManagementController;
use App\Controllers\TransactionController;
use App\Controllers\ReportsController;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\Database;
use App\Controllers\UserManagementController;
use App\Controllers\GuarantorController;
use App\Controllers\LoanSecurityController;
use App\Controllers\SystemSettingsController;
use App\Controllers\RoleManagementController;
use App\Middleware\PermissionMiddleware;

$auth = new AuthController();
$setup = new SetupController();
$password = new PasswordController();

$members = new MemberController();
$memberApproval = new MemberApprovalController();
$savings = new SavingsController();

$loanProducts = new LoanProductController();
$borrowers = new BorrowerController();
$loans = new LoanController();
$loanWorkflow = new LoanWorkflowController();
$loanRepayments = new LoanRepaymentController();
$systemSettings = new SystemSettingsController();
$roleManagement = new RoleManagementController();

/*
|--------------------------------------------------------------------------
| GENERAL ROUTES
|--------------------------------------------------------------------------
*/

$router->get('/', function (Request $request): void {
    Response::redirect('/login');
});

$router->get('/health', function (Request $request): void {
    try {
        Database::connection()->query('SELECT 1');

        Response::json([
            'status' => 'success',
            'application' => 'Bumwoni SACCO',
            'database' => 'connected',
        ]);
    } catch (\Throwable $exception) {
        error_log('Health check failed: ' . $exception->getMessage());

        Response::json([
            'status' => 'error',
            'database' => 'unavailable',
        ], 503);
    }
});

/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

$router->get('/setup', [$setup, 'index']);
$router->post('/setup', [$setup, 'store']);

$router->get('/login', [$auth, 'showLogin']);
$router->post('/login', [$auth, 'login']);
$router->post('/logout', [$auth, 'logout']);

$router->get('/change-password', [$password, 'index']);
$router->post('/change-password', [$password, 'update']);

$router->get('/forgot-password', [$password, 'forgotPassword']);
$router->post('/forgot-password', [$password, 'sendResetLink']);

$router->get('/reset-password', [$password, 'resetForm']);
$router->post('/reset-password', [$password, 'resetPassword']);
$router->get('/terms', [$auth, 'showTerms']);


/*
|--------------------------------------------------------------------------
| DASHBOARD
|--------------------------------------------------------------------------
*/

$router->get('/dashboard', function (Request $request): void {
    \App\Middleware\PermissionMiddleware::handle('dashboard.view');

    require BASE_PATH . '/app/Views/dashboard/index.php';
});



// MEMBERS
$router->get('/members', [$members, 'index']);
$router->get('/members/create', [$members, 'create']);
$router->post('/members/store', [$members, 'store']);

$router->get('/members/pending-exits', [$members, 'pendingExits']);
$router->get('/members/exited', [$members, 'exitedMembers']);

$router->post('/members/{id}/request-exit', [$members, 'requestExit']);
$router->post('/members/exits/{id}/reject', [$members, 'rejectExit']);
$router->post('/members/exits/{id}/complete', [$members, 'completeExit']);

// Keep this dynamic route LAST among the member GET routes.
$router->get('/members/{id}', [$members, 'show']);




/*
|--------------------------------------------------------------------------
| MEMBERS MANAGEMENT
|--------------------------------------------------------------------------
*/

$router->get('/members', [$members, 'index']);
$router->get('/members/create', [$members, 'create']);
$router->post('/members/store', [$members, 'store']);

// Member exit pages - register before /members/{id}
$router->get('/members/pending-exits', function (): void {
    exit('SUCCESS: Pending exits route matched.');
});
$router->get('/members/exited', [$members, 'exitedMembers']);

// Member exit actions
$router->post(
    '/members/{id}/request-exit',
    [$members, 'requestExit']
);

$router->post(
    '/members/exit-requests/{id}/reject',
    [$members, 'rejectExit']
);

$router->post(
    '/members/exit-requests/{id}/complete',
    [$members, 'completeExit']
);

// Member approval and editing
$router->post(
    '/members/{id}/approve',
    [$memberApproval, 'approve']
);

$router->get('/members/{id}/edit', [$members, 'edit']);
$router->post('/members/{id}/update', [$members, 'update']);

// Keep the dynamic member details route last
$router->get('/members/{id}', [$members, 'show']);





/*
|--------------------------------------------------------------------------
| SAVINGS MANAGEMENT
|--------------------------------------------------------------------------
*/

$router->get('/savings', [$savings, 'index']);
$router->get('/savings/create', [$savings, 'create']);
$router->post('/savings/store', [$savings, 'store']);

// Static route must come before /savings/{id}
$router->get(
    '/savings/pending-approvals',
    [$savings, 'pendingApprovals']
);

$router->get('/savings/receipt/{id}', [$savings, 'receipt']);

$router->get('/savings/{id}', [$savings, 'show']);

$router->post('/savings/{id}/deposit', [$savings, 'deposit']);
$router->post('/savings/{id}/withdraw', [$savings, 'withdraw']);

$router->post('/savings/{id}/approve', [$savings, 'approveAccount']);
$router->post('/savings/{id}/reject', [$savings, 'rejectAccount']);


/*
|--------------------------------------------------------------------------
| LOAN PRODUCTS
|--------------------------------------------------------------------------
*/

$router->get('/loan-products', [$loanProducts, 'index']);
$router->get('/loan-products/create', [$loanProducts, 'create']);
$router->post('/loan-products/store', [$loanProducts, 'store']);

$router->get('/loan-products/{id}/edit', [$loanProducts, 'edit']);
$router->post('/loan-products/{id}/update', [$loanProducts, 'update']);

/*
|--------------------------------------------------------------------------
| BORROWERS
|--------------------------------------------------------------------------
*/

$router->get('/borrowers', [$borrowers, 'index']);
$router->get('/borrowers/create', [$borrowers, 'create']);
$router->post('/borrowers/store', [$borrowers, 'store']);

$router->get('/borrowers/{id}', [$borrowers, 'show']);

/*
|--------------------------------------------------------------------------
| LOAN APPLICATIONS
|--------------------------------------------------------------------------
*/

$router->get('/loans', [$loans, 'index']);
$router->get('/loans/applications/create', [$loans, 'create']);
$router->post('/loans/applications/store', [$loans, 'store']);

$router->get('/loans/applications/{id}', [$loans, 'show']);
$router->post(
    '/loan-products/{id}/status',
    [$loanProducts, 'toggleStatus']
);

/*
|--------------------------------------------------------------------------
| LOAN PRODUCTS
|--------------------------------------------------------------------------
*/

$router->get('/loan-products', [$loanProducts, 'index']);

$router->get('/loan-products/create', [$loanProducts, 'create']);

$router->post('/loan-products/store', [$loanProducts, 'store']);

$router->get('/loan-products/{id}/edit', [$loanProducts, 'edit']);

$router->post('/loan-products/{id}/update', [$loanProducts, 'update']);

$router->post('/loan-products/{id}/status', [$loanProducts, 'toggleStatus']);

// LOAN WORKFLOW
$router->get('/loans/workflow', [$loanWorkflow, 'queue']);
$router->get('/loans/workflow/{id}', [$loanWorkflow, 'show']);

$router->post('/loans/workflow/{id}/review', [$loanWorkflow, 'review']);
$router->post('/loans/workflow/{id}/decide', [$loanWorkflow, 'decide']);

$router->post('/loans/{id}/guarantors', [$loanWorkflow, 'addGuarantor']);
$router->post('/loans/guarantors/{id}/verify', [$loanWorkflow, 'verifyGuarantor']);

$router->post('/loans/{id}/securities', [$loanWorkflow, 'addSecurity']);
$router->post('/loans/securities/{id}/verify', [$loanWorkflow, 'verifySecurity']);

$router->post('/loans/{id}/disburse', [$loanWorkflow, 'disburse']);
$router->post(
    '/loans/workflow/{id}/cancel',
    [$loanWorkflow, 'cancel']
);

// LOAN REPAYMENTS
$router->get('/loans/repayments', [$loanRepayments, 'index']);

$router->get('/loans/{id}/repay', [$loanRepayments, 'create']);

$router->post('/loans/{id}/repay', [$loanRepayments, 'store']);

$router->get('/loan-repayments/receipt/{id}', [$loanRepayments, 'receipt']);

$router->get('/loans/{id}/statement', [$loanRepayments, 'statement']);

$router->post('/loans/interest/accrue', [$loanRepayments, 'accrueInterest']);


/*
|--------------------------------------------------------------------------
| CASH MANAGEMENT
|--------------------------------------------------------------------------
*/

$cashManagement = new CashManagementController();

$router->get(
    '/cash-management',
    [$cashManagement, 'index']
);

$router->get(
    '/cash-management/open',
    [$cashManagement, 'openForm']
);

$router->post(
    '/cash-management/open',
    [$cashManagement, 'open']
);

$router->get(
    '/cash-management/teller-history',
    [$cashManagement, 'tellerHistory']
);

$router->get(
    '/cash-management/sessions/{id}',
    [$cashManagement, 'show']
);

$router->post(
    '/cash-management/collections/{id}/confirm',
    [$cashManagement, 'confirmCollection']
);




/*
|--------------------------------------------------------------------------
| FINANCIAL TRANSACTIONS
|--------------------------------------------------------------------------
*/

$transactions = new TransactionController();

$router->get(
    '/transactions',
    [$transactions, 'index']
);

$router->get(
    '/transactions/{id}',
    [$transactions, 'show']
);

// ==========================================
// REPORTS
// ==========================================

$reports = new ReportsController();

$router->get(
    '/reports',
    [$reports, 'index'],
    static fn (): bool =>
        PermissionMiddleware::handle('reports.view')
);



$userManagement = new UserManagementController();

$router->get('/users', [$userManagement, 'index']);

$router->get('/users/create', [$userManagement, 'createForm']);
$router->post('/users', [$userManagement, 'store']);

$router->get('/users/{id}', [$userManagement, 'show']);

$router->get('/users/{id}/edit', [$userManagement, 'editForm']);
$router->post('/users/{id}', [$userManagement, 'update']);

$router->post('/users/{id}/status', [$userManagement, 'changeStatus']);

$router->get('/users/{id}/reset-password', [$userManagement, 'resetPasswordForm']);
$router->post('/users/{id}/reset-password', [$userManagement, 'resetPassword']);



/*
|--------------------------------------------------------------------------
| GUARANTOR MANAGEMENT
|--------------------------------------------------------------------------
*/

$guarantorController = new GuarantorController();

$router->get('/guarantors', [$guarantorController, 'index']);
$router->get('/guarantors/create', [$guarantorController, 'create']);
$router->post('/guarantors', [$guarantorController, 'store']);
$router->get('/guarantors/{id}', [$guarantorController, 'show']);

$router->post('/guarantors/{id}/consent', [$guarantorController, 'consent']);
$router->post('/guarantors/{id}/verify', [$guarantorController, 'verify']);

$router->post('/guarantors/{id}/reserve', [$guarantorController, 'reserve']);
$router->post('/guarantors/{id}/increase-reservation', [$guarantorController, 'increaseReservation']);
$router->post('/guarantors/{id}/release', [$guarantorController, 'release']);


/*
|--------------------------------------------------------------------------
| LOAN SECURITY MANAGEMENT
|--------------------------------------------------------------------------
*/

$loanSecurityController = new LoanSecurityController();

$router->get('/loan-securities', [$loanSecurityController, 'index']);
$router->get('/loan-securities/create', [$loanSecurityController, 'create']);
$router->post('/loan-securities', [$loanSecurityController, 'store']);
$router->get('/loan-securities/{id}', [$loanSecurityController, 'show']);

$router->post('/loan-securities/{id}/update', [$loanSecurityController, 'update']);
$router->post('/loan-securities/{id}/verify', [$loanSecurityController, 'verify']);
$router->post('/loan-securities/{id}/release', [$loanSecurityController, 'release']);

$router->post('/loan-securities/{id}/documents', [$loanSecurityController, 'uploadDocument']);
$router->get('/loan-security-documents/{documentId}/download', [$loanSecurityController, 'downloadDocument']);

/*
|--------------------------------------------------------------------------
| SYSTEM SETTINGS
|--------------------------------------------------------------------------
*/

$router->get('/settings', [$systemSettings, 'index']);
$router->post('/settings', [$systemSettings, 'update']);

/*
|--------------------------------------------------------------------------
| ROLE-BASED ACCESS CONTROL (RBAC)
|--------------------------------------------------------------------------
*/

$router->get(
    '/roles',
    [$roleManagement, 'index']
);

$router->get(
    '/roles/create',
    [$roleManagement, 'create']
);

$router->post(
    '/roles',
    [$roleManagement, 'store']
);

$router->get(
    '/roles/{id}',
    [$roleManagement, 'show']
);

$router->get(
    '/roles/{id}/edit',
    [$roleManagement, 'edit']
);

$router->post(
    '/roles/{id}/update',
    [$roleManagement, 'update']
);

$router->get(
    '/roles/{id}/permissions',
    [$roleManagement, 'permissions']
);

$router->post(
    '/roles/{id}/permissions',
    [$roleManagement, 'updatePermissions']
);




/*
|--------------------------------------------------------------------------
| SAVINGS ACCOUNT APPROVALS
|--------------------------------------------------------------------------
*/

$router->get(
    '/savings/pending-approvals',
    [$savings, 'pendingApprovals']
);

$router->post(
    '/savings/{id}/approve',
    [$savings, 'approveAccount']
);

$router->post(
    '/savings/{id}/reject',
    [$savings, 'rejectAccount']
);

$router->post(
    '/savings/{id}/reconsider',
    [$savings, 'reconsiderAccount']
);
