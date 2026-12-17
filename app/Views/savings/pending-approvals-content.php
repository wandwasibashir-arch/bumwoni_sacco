<?php

declare(strict_types=1);

use App\Helpers\Settings;
use App\Helpers\Csrf;
use App\Helpers\Session;

$success = Session::getFlash('success');
$error = Session::getFlash('error');

function savingsApprovalEscape($value): string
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
        <h1>Pending Savings Approvals</h1>
        <p>Review savings account applications submitted by Cashiers and other authorized users.</p>
    </div>

    <a href="/savings" class="btn-light">Back to Savings</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success">
        <?= savingsApprovalEscape($success) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= savingsApprovalEscape($error) ?>
    </div>
<?php endif; ?>

<div class="member-panel savings-table-panel">

    <div class="panel-header">
        <div>
            <h2>Accounts Awaiting Approval</h2>
            <p>
                These accounts cannot receive deposits or withdrawals until approved.
            </p>
        </div>

        <span class="status-badge status-pending">
            <?= count($accounts) ?> Pending
        </span>
    </div>

    <div class="table-responsive">
        <table class="data-table savings-accounts-table">
            <thead>
                <tr>
                    <th>Account Number</th>
                    <th>Member</th>
                    <th>Phone</th>
                    <th>Opening Date</th>
                    <th>Minimum Balance</th>
                    <th>Application Date</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($accounts)): ?>

                    <tr>
                        <td colspan="7" class="empty-state">
                            There are no pending savings account applications.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($accounts as $account): ?>

                        <tr>
                            <td>
                                <strong>
                                    <?= savingsApprovalEscape($account['account_number']) ?>
                                </strong>
                            </td>

                            <td class="savings-member-cell">
                                <?= savingsApprovalEscape(
                                    trim(
                                        $account['first_name'] . ' ' .
                                        ($account['middle_name'] ?? '') . ' ' .
                                        $account['last_name']
                                    )
                                ) ?>

                                <small>
                                    <?= savingsApprovalEscape($account['membership_number']) ?>
                                </small>
                            </td>

                            <td>
                                <?= savingsApprovalEscape($account['phone']) ?>
                            </td>

                            <td>
                                <?= savingsApprovalEscape(
                                    Settings::formatDate($account['opened_date'])
                                ) ?>
                            </td>

                            <td>
                                <?= savingsApprovalEscape(
                                    Settings::money((float) $account['minimum_balance'])
                                ) ?>
                            </td>

                            <td>
                                <?= savingsApprovalEscape(
                                    Settings::formatDate($account['created_at'])
                                ) ?>
                            </td>

                            <td>
                                <div class="savings-approval-actions">

                                    <form
                                        method="POST"
                                        action="/savings/<?= (int) $account['savings_account_id'] ?>/approve"
                                        onsubmit="return confirm('Approve and activate this savings account?');"
                                    >
                                        <?= Csrf::field() ?>

                                        <input
                                            type="text"
                                            name="review_notes"
                                            placeholder="Approval notes (optional)"
                                            maxlength="500"
                                        >

                                        <button
                                            type="submit"
                                            class="btn-primary"
                                        >
                                            Approve
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="/savings/<?= (int) $account['savings_account_id'] ?>/reject"
                                        onsubmit="return confirm('Are you sure you want to reject this savings account application?');"
                                    >
                                        <?= Csrf::field() ?>

                                        <input
                                            type="text"
                                            name="review_notes"
                                            placeholder="Reason for rejection"
                                            maxlength="500"
                                            required
                                        >

                                        <button
                                            type="submit"
                                            class="btn-danger"
                                        >
                                            Reject
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<div class="member-panel savings-table-panel" style="margin-top: 25px;">

    <div class="panel-header">
        <div>
            <h2>Rejected Savings Applications</h2>
            <p>
                Review previously rejected applications and return eligible
                applications for another approval decision.
            </p>
        </div>

        <span class="status-badge status-rejected">
            <?= count($rejectedAccounts ?? []) ?> Rejected
        </span>
    </div>

    <div class="table-responsive">
        <table class="data-table savings-accounts-table">
            <thead>
                <tr>
                    <th>Account Number</th>
                    <th>Member</th>
                    <th>Phone</th>
                    <th>Rejection Date</th>
                    <th>Rejection Notes</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($rejectedAccounts)): ?>

                    <tr>
                        <td colspan="6" class="empty-state">
                            There are no rejected savings account applications.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($rejectedAccounts as $account): ?>

                        <tr>
                            <td>
                                <strong>
                                    <?= savingsApprovalEscape($account['account_number']) ?>
                                </strong>
                            </td>

                            <td class="savings-member-cell">
                                <?= savingsApprovalEscape(
                                    trim(
                                        $account['first_name'] . ' ' .
                                        ($account['middle_name'] ?? '') . ' ' .
                                        $account['last_name']
                                    )
                                ) ?>

                                <small>
                                    <?= savingsApprovalEscape($account['membership_number']) ?>
                                </small>
                            </td>

                            <td>
                                <?= savingsApprovalEscape($account['phone']) ?>
                            </td>

                            <td>
                                <?= !empty($account['reviewed_at'])
                                    ? savingsApprovalEscape(
                                        Settings::formatDate($account['reviewed_at'])
                                    )
                                    : '—'
                                ?>
                            </td>

                            <td>
                                <?= savingsApprovalEscape(
                                    $account['review_notes'] ?? 'No rejection notes'
                                ) ?>
                            </td>

                            <td>
                                <form
                                    method="POST"
                                    action="/savings/<?= (int) $account['savings_account_id'] ?>/reconsider"
                                    onsubmit="return confirm('Return this rejected application to pending approvals?');"
                                >
                                    <?= Csrf::field() ?>

                                    <button
                                        type="submit"
                                        class="btn-primary"
                                    >
                                        Reconsider Application
                                    </button>
                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>


<style>
.savings-approval-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 190px;
}

.savings-approval-actions form {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.savings-approval-actions input {
    width: 100%;
    min-width: 160px;
    padding: 9px 10px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 12px;
}

.savings-approval-actions button {
    width: 100%;
    cursor: pointer;
}

.btn-danger {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    padding: 9px 14px;
    border: none;
    border-radius: 6px;
    background: #dc2626;
    color: #fff;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.btn-danger:hover {
    background: #b91c1c;
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 18px 20px;
}

.panel-header h2 {
    margin: 0 0 5px;
    font-size: 17px;
}

.panel-header p {
    margin: 0;
    font-size: 13px;
    color: #64748b;
}

@media (max-width: 700px) {
    .panel-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .savings-approval-actions {
        min-width: 180px;
    }
}
</style>
