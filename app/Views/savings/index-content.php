<?php

declare(strict_types=1);

use App\Helpers\Settings;
use App\Helpers\Session;
use App\Services\PermissionService;

$success = Session::getFlash('success');
$error = Session::getFlash('error');

$currentUser = Session::get('user', []);

$userId = (int) (Session::get('user_id') ?? 0);

if ($userId < 1 && is_array($currentUser)) {
    $userId = (int) ($currentUser['user_id'] ?? 0);
}

if ($userId < 1) {
    $userId = (int) ($_SESSION['user_id'] ?? 0);
}

$permissionService = new PermissionService();

$canApproveSavings = $userId > 0
    && $permissionService->userHasPermission(
        $userId,
        'savings.accounts.approve'
    );

$userRoles = $userId > 0
    ? $permissionService->userRoles($userId)
    : [];

$isAuditor = in_array(
    'auditor',
    array_map(
        static fn ($role): string => strtolower(trim((string) $role)),
        $userRoles
    ),
    true
);

function savingsEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<div class="members-header">
    <div>
        <h1>Savings Accounts</h1>
        <p>Manage member savings accounts, balances and transactions.</p>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">

        <?php if (!$isAuditor): ?>
            <a href="/savings/create" class="btn-primary">
                + Open Savings Account
            </a>
        <?php endif; ?>

        <?php if ($canApproveSavings): ?>
            <a href="/savings/pending-approvals" class="btn-light">
                Pending Approvals
            </a>
        <?php endif; ?>

    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success">
        <?= savingsEscape($success) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= savingsEscape($error) ?>
    </div>
<?php endif; ?>

<div class="member-panel savings-search-panel">

    <form method="GET" action="/savings" class="search-form savings-search-form">

        <input
            type="text"
            name="search"
            placeholder="Search account, member or phone..."
            value="<?= savingsEscape($_GET['search'] ?? '') ?>"
        >

        <select name="status">

            <option value="">All account statuses</option>

            <?php foreach (['ACTIVE', 'PENDING', 'DORMANT', 'FROZEN', 'CLOSED', 'REJECTED'] as $status): ?>

                <option
                    value="<?= savingsEscape($status) ?>"
                    <?= (($_GET['status'] ?? '') === $status) ? 'selected' : '' ?>
                >
                    <?= savingsEscape($status) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit" class="btn-primary">
            Search
        </button>

        <a href="/savings" class="btn-light">
            Reset
        </a>

    </form>

</div>

<div class="member-panel savings-table-panel">

    <div class="table-responsive">

        <table class="data-table savings-accounts-table">

            <thead>
                <tr>
                    <th>Account Number</th>
                    <th>Member</th>
                    <th>Phone</th>
                    <th>Ledger Balance</th>
                    <th>Reserved</th>
                    <th>Available</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($accounts)): ?>

                    <tr>
                        <td colspan="8" class="empty-state">
                            No savings accounts found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($accounts as $account): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= savingsEscape($account['account_number']) ?>
                                </strong>
                            </td>

                            <td class="savings-member-cell">

                                <?= savingsEscape(
                                    trim(
                                        ($account['first_name'] ?? '') . ' ' .
                                        ($account['middle_name'] ?? '') . ' ' .
                                        ($account['last_name'] ?? '')
                                    )
                                ) ?>

                                <small>
                                    <?= savingsEscape($account['membership_number'] ?? '') ?>
                                </small>

                            </td>

                            <td>
                                <?= savingsEscape($account['phone'] ?? '') ?>
                            </td>

                            <td>
                                <?= savingsEscape(
                                    Settings::money((float) $account['ledger_balance'])
                                ) ?>
                            </td>

                            <td>
                                <?= savingsEscape(
                                    Settings::money((float) $account['reserved_balance'])
                                ) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= savingsEscape(
                                        Settings::money((float) $account['available_balance'])
                                    ) ?>
                                </strong>
                            </td>

                            <td>
                                <span class="status-badge status-<?= strtolower(savingsEscape($account['status'])) ?>">
                                    <?= savingsEscape($account['status']) ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    class="btn-light"
                                    href="/savings/<?= (int) $account['savings_account_id'] ?>"
                                >
                                    View
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>
