<?php

declare(strict_types=1);

use App\Helpers\Session;
use App\Helpers\Settings;
use App\Helpers\Database;
use App\Services\PermissionService;

$currentUser = Session::get('user', []);

$userId = (int) (
    Session::get('user_id')
    ?? (is_array($currentUser) ? ($currentUser['user_id'] ?? 0) : 0)
    ?? ($_SESSION['user_id'] ?? 0)
);

$permissionService = new PermissionService();

$userPermissions = $userId > 0
    ? $permissionService->userPermissions($userId)
    : [];

$permissionLookup = array_fill_keys($userPermissions, true);

$hasPermission = static function (string $permission) use ($permissionLookup): bool {
    return isset($permissionLookup[$permission]);
};

$hasAnyPermission = static function (array $permissions) use ($hasPermission): bool {
    foreach ($permissions as $permission) {
        if ($hasPermission($permission)) {
            return true;
        }
    }

    return false;
};

$e = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

/*
|--------------------------------------------------------------------------
| USER GREETING, NAME AND ROLE
|--------------------------------------------------------------------------
*/

$greetingTimezone = new DateTimeZone('Africa/Kampala');

$currentHour = (int) (
    new DateTimeImmutable('now', $greetingTimezone)
)->format('G');

if ($currentHour >= 5 && $currentHour < 12) {
    $greeting = 'Good morning';
} elseif ($currentHour >= 12 && $currentHour < 17) {
    $greeting = 'Good afternoon';
} else {
    $greeting = 'Good evening';
}

/*
 * Get the logged-in user's name from the session first.
 * If unavailable, retrieve it from the database.
 */

$userName = '';

if (is_array($currentUser)) {
    $userName = trim((string) (
        $currentUser['full_name']
        ?? $currentUser['name']
        ?? ''
    ));
}

if ($userName === '' && $userId > 0) {
    $stmt = Database::connection()->prepare(
        "SELECT full_name
         FROM users
         WHERE user_id = :user_id
         LIMIT 1"
    );

    $stmt->execute([
        'user_id' => $userId,
    ]);

    $userName = trim((string) ($stmt->fetchColumn() ?: ''));
}

if ($userName === '') {
    $userName = 'User';
}

/*
 * Retrieve the user's assigned system role(s).
 */

$userRoles = $userId > 0
    ? $permissionService->userRoles($userId)
    : [];

$userRole = !empty($userRoles)
    ? implode(', ', $userRoles)
    : '';

/*
|--------------------------------------------------------------------------
| DASHBOARD MODULES
|--------------------------------------------------------------------------
*/

$dashboardCards = [
    [
        'title' => 'Members',
        'description' => 'Register, review and manage SACCO members.',
        'icon' => '♙',
        'url' => '/members',
        'permissions' => [
            'members.view',
            'members.create',
            'members.edit',
            'members.approve',
            'members.exit',
        ],
    ],
    [
        'title' => 'Borrowers',
        'description' => 'Manage borrower records and loan applicants.',
        'icon' => '♧',
        'url' => '/borrowers',
        'permissions' => [
            'borrowers.view',
            'borrowers.create',
        ],
    ],
    [
        'title' => 'Savings',
        'description' => 'Manage savings accounts, deposits and withdrawals.',
        'icon' => '▤',
        'url' => '/savings',
        'permissions' => [
            'savings.view',
            'savings.deposit',
            'savings.withdraw',
            'savings.accounts.manage',
            'savings.transactions.manage',
        ],
    ],
    [
        'title' => 'Loans',
        'description' => 'Manage loan applications, assessments and repayments.',
        'icon' => '▣',
        'url' => '/loans',
        'permissions' => [
            'loans.view',
            'loans.apply',
            'loans.assess',
            'loans.approve',
            'loans.disburse',
            'loans.repay',
            'loans.restructure',
            'loans.products.manage',
        ],
    ],
    [
        'title' => 'Loan Workflow',
        'description' => 'Review applications, assess loans and process decisions.',
        'icon' => '⇄',
        'url' => '/loans/workflow',
        'permissions' => [
            'loans.assess',
            'loans.approve',
            'loans.disburse',
        ],
    ],
    [
        'title' => 'Loan Products',
        'description' => 'Manage SACCO loan products and their settings.',
        'icon' => '▣',
        'url' => '/loan-products',
        'permissions' => [
            'loans.products.manage',
        ],
    ],
    [
        'title' => 'Loan Repayments',
        'description' => 'View and process loan repayments.',
        'icon' => '⇄',
        'url' => '/loans/repayments',
        'permissions' => [
            'loans.repay',
            'loans.view',
        ],
    ],
    [
        'title' => 'Guarantors',
        'description' => 'Manage guarantors, consent and savings reservations.',
        'icon' => '♙',
        'url' => '/guarantors',
        'permissions' => [
            'guarantors.view',
            'guarantors.create',
            'guarantors.consent',
            'guarantors.verify',
            'guarantors.reservations.manage',
        ],
    ],
    [
        'title' => 'Loan Securities',
        'description' => 'Manage pledged assets, verification and documents.',
        'icon' => '▣',
        'url' => '/loan-securities',
        'permissions' => [
            'loan_securities.view',
            'loan_securities.create',
            'loan_securities.update',
            'loan_securities.verify',
            'loan_securities.release',
            'loan_securities.documents.manage',
            'securities.manage',
        ],
    ],
    [
        'title' => 'Cash Management',
        'description' => 'Manage the shared cash drawer and cashier operations.',
        'icon' => '▧',
        'url' => '/cash-management',
        'permissions' => [
            'cash_sessions.view',
            'cash_sessions.open',
            'cash_sessions.close',
            'cash_sessions.reconcile',
        ],
    ],
    [
        'title' => 'Transactions',
        'description' => 'View financial transactions and transaction records.',
        'icon' => '⇄',
        'url' => '/transactions',
        'permissions' => [
            'transactions.view',
            'transactions.reverse',
            'receipts.view',
        ],
    ],
    [
        'title' => 'Reports',
        'description' => 'Access SACCO financial and operational reports.',
        'icon' => '▥',
        'url' => '/reports',
        'permissions' => [
            'reports.view',
        ],
    ],
    [
        'title' => 'User Management',
        'description' => 'Manage system users and their accounts.',
        'icon' => '⚙',
        'url' => '/users',
        'permissions' => [
            'users.view',
            'users.create',
            'users.update',
            'users.roles.assign',
            'users.status.manage',
            'users.password.reset',
            'users.edit',
            'users.deactivate',
        ],
    ],
    [
        'title' => 'Role Management',
        'description' => 'Manage roles and assign system permissions.',
        'icon' => '♧',
        'url' => '/roles',
        'permissions' => [
            'roles.manage',
        ],
    ],
    [
        'title' => 'System Settings',
        'description' => 'Manage SACCO configuration and preferences.',
        'icon' => '⚙',
        'url' => '/settings',
        'permissions' => [
            'settings.view',
            'settings.update',
            'settings.manage',
        ],
    ],
];

$visibleCards = array_filter(
    $dashboardCards,
    static fn (array $card): bool => $hasAnyPermission($card['permissions'])
);

/*
|--------------------------------------------------------------------------
| DASHBOARD QUICK ACTIONS
|--------------------------------------------------------------------------
*/

$quickActions = [
    [
        'label' => 'Register Member',
        'url' => '/members/create',
        'permission' => 'members.create',
    ],
    [
        'label' => 'Review Member Applications',
        'url' => '/members',
        'permission' => 'members.approve',
    ],
    [
        'label' => 'Register Borrower',
        'url' => '/borrowers/create',
        'permission' => 'borrowers.create',
    ],
    [
        'label' => 'Open Savings Account',
        'url' => '/savings/create',
        'permission' => 'savings.accounts.manage',
    ],
    [
        'label' => 'Record Deposit',
        'url' => '/savings',
        'permission' => 'savings.deposit',
    ],
    [
        'label' => 'Process Withdrawal',
        'url' => '/savings',
        'permission' => 'savings.withdraw',
    ],
    [
        'label' => 'New Loan Application',
        'url' => '/loans/applications/create',
        'permission' => 'loans.apply',
    ],
    [
        'label' => 'Assess Loan Applications',
        'url' => '/loans/workflow',
        'permission' => 'loans.assess',
    ],
    [
        'label' => 'Approve Loans',
        'url' => '/loans/workflow',
        'permission' => 'loans.approve',
    ],
    [
        'label' => 'Disburse Loans',
        'url' => '/loans/workflow',
        'permission' => 'loans.disburse',
    ],
    [
        'label' => 'Process Loan Repayment',
        'url' => '/loans/repayments',
        'permission' => 'loans.repay',
    ],
    [
        'label' => 'Manage Guarantors',
        'url' => '/guarantors',
        'permission' => 'guarantors.create',
    ],
    [
        'label' => 'Manage Loan Securities',
        'url' => '/loan-securities',
        'permission' => 'loan_securities.create',
    ],

    // Cash management shortcuts.
    [
        'label' => 'View Cash Management',
        'url' => '/cash-management',
        'permission' => 'cash_sessions.view',
    ],
    [
        'label' => 'Open Shared Cash Drawer',
        'url' => '/cash-management/open',
        'permission' => 'cash_sessions.open',
    ],
    [
        'label' => 'View Teller History',
        'url' => '/cash-management/teller-history',
        'permission' => 'cash_sessions.view',
    ],
    [
        'label' => 'Confirm Teller Collections',
        'url' => '/cash-management',
        'permission' => 'cash_sessions.reconcile',
    ],

    [
        'label' => 'View Transactions',
        'url' => '/transactions',
        'permission' => 'transactions.view',
    ],
    [
        'label' => 'View Reports',
        'url' => '/reports',
        'permission' => 'reports.view',
    ],
    [
        'label' => 'Manage Users',
        'url' => '/users',
        'permission' => 'users.view',
    ],
    [
        'label' => 'Manage Roles',
        'url' => '/roles',
        'permission' => 'roles.manage',
    ],
    [
        'label' => 'System Settings',
        'url' => '/settings',
        'permission' => 'settings.view',
    ],
];

$visibleActions = array_filter(
    $quickActions,
    static fn (array $action): bool => $hasPermission($action['permission'])
);

?>

<div class="welcome-section">
    <div>
        <h1>
            <?= $e($greeting) ?>,
            <?= $e($userName) ?>!
            <?php if ($userRole !== ''): ?>
                (<?= $e($userRole) ?>)
            <?php endif; ?>
        </h1>

        <p>
            Welcome back to Bumwoni SACCO.
            We wish you a productive session.
        </p>
    </div>

    
</div>

<?php if (!empty($visibleActions)): ?>

    <section class="dashboard-quick-actions">
        <h2>Quick Actions</h2>

        <div class="dashboard-grid">

            <?php foreach ($visibleActions as $action): ?>

                <a
                    href="<?= $e($action['url']) ?>"
                    class="dashboard-card"
                >
                    <div class="card-icon">➜</div>

                    <div>
                        <h3><?= $e($action['label']) ?></h3>
                        <p>Open this operation.</p>
                    </div>
                </a>

            <?php endforeach; ?>

        </div>
    </section>

<?php endif; ?>

<section class="dashboard-modules">

    <h2>Available Modules</h2>

    <div class="dashboard-grid">

        <?php if (!empty($visibleCards)): ?>

            <?php foreach ($visibleCards as $card): ?>

                <a
                    href="<?= $e($card['url']) ?>"
                    class="dashboard-card"
                >
                    <div class="card-icon">
                        <?= $e($card['icon']) ?>
                    </div>

                    <div>
                        <h3><?= $e($card['title']) ?></h3>
                        <p><?= $e($card['description']) ?></p>
                    </div>
                </a>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="dashboard-card">
                <div class="card-icon">!</div>

                <div>
                    <h3>No Modules Available</h3>
                    <p>
                        Your account currently has no dashboard module
                        permissions. Contact your system administrator.
                    </p>
                </div>
            </div>

        <?php endif; ?>

    </div>

</section>
