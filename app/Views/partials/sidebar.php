<?php

declare(strict_types=1);

use App\Helpers\Settings;
use App\Helpers\Session;
use App\Services\PermissionService;

$currentPath = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
) ?: '/';

$isActive = static function (string $path) use ($currentPath): bool {
    return $currentPath === $path;
};

$isSectionActive = static function (string $prefix) use ($currentPath): bool {
    return strpos($currentPath, $prefix) === 0;
};

$appName = Settings::appName();
$organizationName = Settings::organizationName();
$organizationLogo = Settings::logo();

/*
|--------------------------------------------------------------------------
| RBAC PERMISSION LOADING
|--------------------------------------------------------------------------
*/

$currentUser = Session::get('user', []);

$userId = (int) (Session::get('user_id') ?? 0);

if ($userId < 1 && is_array($currentUser)) {
    $userId = (int) ($currentUser['user_id'] ?? 0);
}

if ($userId < 1) {
    $userId = (int) ($_SESSION['user_id'] ?? 0);
}

$userPermissions = [];
$userRoles = [];

try {
    if ($userId > 0) {
        $permissionService = new PermissionService();

        $userPermissions = $permissionService->userPermissions($userId);
        $userRoles = $permissionService->userRoles($userId);
    }
} catch (\Throwable $exception) {
    error_log(
        'RBAC sidebar permission loading failed: '
        . $exception->getMessage()
    );

    $userPermissions = [];
    $userRoles = [];
}

$permissionLookup = array_fill_keys(
    $userPermissions,
    true
);

$isCashier = in_array('Cashier', $userRoles, true);

$can = static function (string $permission) use ($permissionLookup): bool {
    return isset($permissionLookup[$permission]);
};

$canAny = static function (array $permissions) use ($can): bool {
    foreach ($permissions as $permission) {
        if ($can($permission)) {
            return true;
        }
    }

    return false;
};

/*
|--------------------------------------------------------------------------
| MODULE VISIBILITY
|--------------------------------------------------------------------------
*/

// Main menu.
$showDashboard = $can('dashboard.view');

// Member management.
$showMembers = $canAny([
    'members.view',
    'members.approve',
]);

$showMemberExitRequests = $can('members.exit.approve');

$showSavings = $canAny([
    'savings.view',
    'savings.accounts.approve',
]);

$showMemberManagement =
    $showMembers ||
    $showSavings ||
    $showMemberExitRequests;

// Loan management.
$showLoanDashboard = $can('loans.view');
$showLoanProducts = $can('loans.products.manage');
$showBorrowers = $can('borrowers.view');

// Cashiers can view borrowers but cannot register them.
$showBorrowerRegistration =
    $can('borrowers.create') &&
    !$can('loans.repay');

// Cashiers cannot create new loan applications.
$showLoanApplication =
    $can('loans.apply') &&
    !$can('loans.repay');

$showLoanWorkflow = $canAny([
    'loans.assess',
    'loans.approve',
    'loans.disburse',
]);

$showLoanRepayments = $can('loans.repay');
$showGuarantors = $can('guarantors.view');
$showLoanSecurities = $can('loan_securities.view');

$showLoansSection = $canAny([
    'loans.view',
    'loans.products.manage',
    'borrowers.view',
    'borrowers.create',
    'loans.apply',
    'loans.assess',
    'loans.approve',
    'loans.disburse',
    'loans.repay',
    'guarantors.view',
    'guarantors.create',
    'loan_securities.view',
    'loan_securities.create',
]);

$isLoansSection =
    $isSectionActive('/loans') ||
    $isSectionActive('/loan-products') ||
    $isSectionActive('/borrowers') ||
    $isSectionActive('/guarantors') ||
    $isSectionActive('/loan-securities');

// Cash management.
$showCashDashboard =
    $can('cash_sessions.view') && !$isCashier;

$showOpenCashDrawer =
    $can('cash_sessions.open') && !$isCashier;

// Cashiers can view their teller transaction history.
$showTellerHistory = $can('cash_sessions.view');

$showCashSection =
    $showCashDashboard ||
    $showOpenCashDrawer ||
    $showTellerHistory;

$isCashSection = $isSectionActive('/cash-management');

$isTellerHistoryActive = $isActive(
    '/cash-management/teller-history'
);

// Transactions.
$showTransactions = $can('transactions.view');
$isTransactionsSection = $isSectionActive('/transactions');

// Reports.
$showReports = $can('reports.view');
$isReportsSection = $isSectionActive('/reports');

// Administration.
$showUsers = $can('users.view');
$showRoles = $can('roles.manage');
$showSettings = $can('settings.view');

$isUsersSection = $isSectionActive('/users');
$isSettingsSection = $isSectionActive('/settings');
$isRolesSection = $isSectionActive('/roles');

?>

<aside class="sidebar" id="appSidebar">

    <button
        type="button"
        class="mobile-sidebar-close"
        id="mobileSidebarClose"
        aria-label="Close navigation menu"
    >
        &times;
    </button>

    <div class="brand">
        <img
            src="<?= e($organizationLogo) ?>"
            alt="<?= e($appName) ?> Logo"
            onerror="this.onerror=null;this.src='/assets/images/logo.png';"
        >

        <div>
            <strong><?= e($appName) ?></strong>
            <span><?= e($organizationName) ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">

        <?php if ($showDashboard): ?>

            <p class="nav-heading">MAIN MENU</p>

            <a href="/dashboard"
               class="nav-link <?= $isActive('/dashboard') ? 'active' : '' ?>">
                <span class="nav-icon">⌂</span>
                <span class="nav-link-text">Dashboard</span>
            </a>

        <?php endif; ?>


        <?php if ($showMemberManagement): ?>

            <p class="nav-heading">MEMBER MANAGEMENT</p>

            <?php if ($showMembers): ?>

                <details class="nav-group"
                    <?= $isSectionActive('/members') ? 'open' : '' ?>>

                    <summary class="nav-link nav-group-toggle <?= $isSectionActive('/members') ? 'active' : '' ?>">
                        <span class="nav-icon">♙</span>
                        <span class="nav-link-text">Members</span>
                        <span class="nav-chevron">⌄</span>
                    </summary>

                    <div class="nav-submenu">

                        <a href="/members"
                           class="nav-link nav-sub-link <?= $isActive('/members') ? 'active' : '' ?>">
                            All Members
                        </a>

                        <?php if ($showMemberExitRequests): ?>

                            <a href="/members/pending-exits"
                               class="nav-link nav-sub-link <?= $isActive('/members/pending-exits') ? 'active' : '' ?>">
                                Member Exit Requests
                            </a>

                            <a href="/members/exited"
                               class="nav-link nav-sub-link <?= $isActive('/members/exited') ? 'active' : '' ?>">
                                Exited Members
                            </a>

                        <?php endif; ?>

                    </div>

                </details>

            <?php endif; ?>

            <?php if ($showSavings): ?>

                <a href="/savings"
                   class="nav-link <?= $isSectionActive('/savings') ? 'active' : '' ?>">
                    <span class="nav-icon">▤</span>
                    <span class="nav-link-text">Savings</span>
                </a>

            <?php endif; ?>

        <?php endif; ?>


        <?php if ($showLoansSection): ?>

            <p class="nav-heading">LOAN MANAGEMENT</p>

            <details class="nav-group" <?= $isLoansSection ? 'open' : '' ?>>

                <summary class="nav-link nav-group-toggle <?= $isLoansSection ? 'active' : '' ?>">
                    <span class="nav-icon">▣</span>
                    <span class="nav-link-text">Loans</span>
                    <span class="nav-chevron">⌄</span>
                </summary>

                <div class="nav-submenu">

                    <?php if ($showLoanDashboard): ?>
                        <a href="/loans"
                           class="nav-link nav-sub-link <?= $isActive('/loans') ? 'active' : '' ?>">
                            Loan Dashboard
                        </a>
                    <?php endif; ?>

                    <?php if ($showLoanProducts): ?>
                        <a href="/loan-products"
                           class="nav-link nav-sub-link <?= $isActive('/loan-products') ? 'active' : '' ?>">
                            Loan Products
                        </a>

                        <a href="/loan-products/create"
                           class="nav-link nav-sub-link <?= $isActive('/loan-products/create') ? 'active' : '' ?>">
                            Add Loan Product
                        </a>
                    <?php endif; ?>

                    <?php if ($showBorrowers): ?>
                        <a href="/borrowers"
                           class="nav-link nav-sub-link <?= $isActive('/borrowers') ? 'active' : '' ?>">
                            Borrowers
                        </a>
                    <?php endif; ?>

                    <?php if ($showBorrowerRegistration): ?>
                        <a href="/borrowers/create"
                           class="nav-link nav-sub-link <?= $isActive('/borrowers/create') ? 'active' : '' ?>">
                            Register Borrower
                        </a>
                    <?php endif; ?>

                    <?php if ($showLoanApplication): ?>
                        <a href="/loans/applications/create"
                           class="nav-link nav-sub-link <?= $isActive('/loans/applications/create') ? 'active' : '' ?>">
                            New Loan Application
                        </a>
                    <?php endif; ?>

                    <?php if ($showLoanWorkflow): ?>
                        <a href="/loans/workflow"
                           class="nav-link nav-sub-link <?= $isSectionActive('/loans/workflow') ? 'active' : '' ?>">
                            Loan Assessment &amp; Disbursement
                        </a>
                    <?php endif; ?>

                    <?php if ($showLoanRepayments): ?>
                        <a href="/loans/repayments"
                           class="nav-link nav-sub-link <?= $isSectionActive('/loans/repayments') ? 'active' : '' ?>">
                            Loan Repayments
                        </a>
                    <?php endif; ?>

                    <?php if ($showGuarantors): ?>
                        <a href="/guarantors"
                           class="nav-link nav-sub-link <?= $isSectionActive('/guarantors') ? 'active' : '' ?>">
                            Guarantors
                        </a>
                    <?php endif; ?>

                    <?php if ($showLoanSecurities): ?>
                        <a href="/loan-securities"
                           class="nav-link nav-sub-link <?= $isSectionActive('/loan-securities') ? 'active' : '' ?>">
                            Loan Securities
                        </a>
                    <?php endif; ?>

                </div>

            </details>

        <?php endif; ?>


        <?php if ($showCashSection || $showTransactions): ?>

            <p class="nav-heading">FINANCIAL OPERATIONS</p>

            <?php if ($showCashSection): ?>

                <details class="nav-group" <?= $isCashSection ? 'open' : '' ?>>

                    <summary class="nav-link nav-group-toggle <?= $isCashSection ? 'active' : '' ?>">
                        <span class="nav-icon">▣</span>
                        <span class="nav-link-text">Cash Management</span>
                        <span class="nav-chevron">⌄</span>
                    </summary>

                    <div class="nav-submenu">

                        <?php if ($showCashDashboard): ?>
                            <a href="/cash-management"
                               class="nav-link nav-sub-link <?= $isActive('/cash-management') ? 'active' : '' ?>">
                                Cash Management Dashboard
                            </a>
                        <?php endif; ?>

                        <?php if ($showOpenCashDrawer): ?>
                            <a href="/cash-management/open"
                               class="nav-link nav-sub-link <?= $isActive('/cash-management/open') ? 'active' : '' ?>">
                                Open Shared Cash Drawer
                            </a>
                        <?php endif; ?>

                        <?php if ($showTellerHistory): ?>
                            <a href="/cash-management/teller-history"
                               class="nav-link nav-sub-link <?= $isTellerHistoryActive ? 'active' : '' ?>">
                                Teller Transaction History
                            </a>
                        <?php endif; ?>

                    </div>

                </details>

            <?php endif; ?>

            <?php if ($showTransactions): ?>
                <a href="/transactions"
                   class="nav-link <?= $isTransactionsSection ? 'active' : '' ?>">
                    <span class="nav-icon">⇄</span>
                    <span class="nav-link-text">Transactions</span>
                </a>
            <?php endif; ?>

        <?php endif; ?>


        <?php if ($showReports): ?>

            <p class="nav-heading">REPORTS &amp; ANALYSIS</p>

            <a href="/reports"
               class="nav-link <?= $isReportsSection ? 'active' : '' ?>">
                <span class="nav-icon">▥</span>
                <span class="nav-link-text">Reports</span>
            </a>

        <?php endif; ?>


        <?php if ($showUsers || $showRoles || $showSettings): ?>

            <p class="nav-heading">ADMINISTRATION</p>

            <?php if ($showUsers): ?>
                <a href="/users"
                   class="nav-link <?= $isUsersSection ? 'active' : '' ?>">
                    <span class="nav-icon">♟</span>
                    <span class="nav-link-text">User Management</span>
                </a>
            <?php endif; ?>

            <?php if ($showRoles): ?>
                <a href="/roles"
                   class="nav-link <?= $isRolesSection ? 'active' : '' ?>">
                    <span class="nav-icon">♜</span>
                    <span class="nav-link-text">Roles &amp; Permissions</span>
                </a>
            <?php endif; ?>

            <?php if ($showSettings): ?>
                <a href="/settings"
                   class="nav-link <?= $isSettingsSection ? 'active' : '' ?>">
                    <span class="nav-icon">⚙</span>
                    <span class="nav-link-text">System Settings</span>
                </a>
            <?php endif; ?>

        <?php endif; ?>

    </nav>

    <div class="sidebar-bottom">

        <form action="/logout" method="POST">

            <?= \App\Helpers\Csrf::field() ?>

            <button type="submit" class="logout-button">
                <span>↪</span>
                Logout
            </button>

        </form>

    </div>

</aside>
