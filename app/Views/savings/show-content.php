<?php

use App\Helpers\Settings;

$success = \App\Helpers\Session::getFlash('success');
$error = \App\Helpers\Session::getFlash('error');

function savingsShowEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$memberName = trim(
    $account['first_name'] . ' ' .
    ($account['middle_name'] ?? '') . ' ' .
    $account['last_name']
);

$dateFormat = Settings::dateFormat();
?>

<div class="members-header">
    <div>
        <h1>Savings Account</h1>
        <p><?= savingsShowEscape($account['account_number']) ?></p>
    </div>
    <a href="/savings" class="btn-light">← Back to Accounts</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= savingsShowEscape($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= savingsShowEscape($error) ?></div>
<?php endif; ?>

<div class="member-panel savings-info-panel">
    <h2>Account Information</h2>

    <div class="form-grid savings-account-details">
        <div class="form-group">
            <label>Member</label>
            <strong><?= savingsShowEscape($memberName) ?></strong>
        </div>

        <div class="form-group">
            <label>Membership Number</label>
            <strong><?= savingsShowEscape($account['membership_number']) ?></strong>
        </div>

        <div class="form-group">
            <label>Phone</label>
            <strong><?= savingsShowEscape($account['phone']) ?></strong>
        </div>

        <div class="form-group">
            <label>Account Number</label>
            <strong><?= savingsShowEscape($account['account_number']) ?></strong>
        </div>

        <div class="form-group">
            <label>Opened Date</label>
            <strong>
                <?= !empty($account['opened_date'])
                    ? savingsShowEscape(date($dateFormat, strtotime($account['opened_date'])))
                    : '' ?>
            </strong>
        </div>

        <div class="form-group">
            <label>Status</label>
            <strong><?= savingsShowEscape($account['status']) ?></strong>
        </div>
    </div>
</div>

<div class="dashboard-cards savings-balance-cards">
    <div class="dashboard-card">
        <span>Ledger Balance</span>
        <h2><?= savingsShowEscape(Settings::money((float) $account['ledger_balance'])) ?></h2>
    </div>

    <div class="dashboard-card">
        <span>Reserved Savings</span>
        <h2><?= savingsShowEscape(Settings::money((float) $account['reserved_balance'])) ?></h2>
    </div>

    <div class="dashboard-card">
        <span>Available Balance</span>
        <h2><?= savingsShowEscape(Settings::money((float) $account['available_balance'])) ?></h2>
    </div>

    <div class="dashboard-card">
        <span>Minimum Balance</span>
        <h2><?= savingsShowEscape(Settings::money((float) $account['minimum_balance'])) ?></h2>
    </div>
</div>

<?php if ($account['status'] === 'ACTIVE'): ?>
    <div class="member-panel savings-transaction-panel">
        <h2>Post Savings Transaction</h2>

        <div class="form-grid savings-forms-grid">
            <form method="POST" action="/savings/<?= (int) $account['savings_account_id'] ?>/deposit" class="savings-transaction-form">
                <?= \App\Helpers\Csrf::field() ?>

                <h3>Deposit</h3>

                <div class="form-group">
                    <label>Amount (<?= savingsShowEscape(Settings::currencyCode()) ?>) *</label>
                    <input type="number" name="amount" min="1" step="0.01" required>
                </div>

                <div class="form-group">
                    <label>Payment Method *</label>
                    <select name="payment_method" required>
                        <option value="CASH">Cash</option>
                        <option value="BANK_TRANSFER">Bank Transfer</option>
                        <option value="MOBILE_MONEY">Mobile Money</option>
                        <option value="CHEQUE">Cheque</option>
                        <option value="OTHER">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>External Reference</label>
                    <input type="text" name="external_reference" maxlength="120">
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description" maxlength="255">
                </div>

                <button type="submit" class="btn-primary">Post Deposit</button>
            </form>

            <form method="POST" action="/savings/<?= (int) $account['savings_account_id'] ?>/withdraw" class="savings-transaction-form">
                <?= \App\Helpers\Csrf::field() ?>

                <h3>Withdrawal</h3>

                <div class="form-group">
                    <label>Amount (<?= savingsShowEscape(Settings::currencyCode()) ?>) *</label>
                    <input type="number" name="amount" min="1" step="0.01" required>
                </div>

                <div class="form-group">
                    <label>Payment Method *</label>
                    <select name="payment_method" required>
                        <option value="CASH">Cash</option>
                        <option value="BANK_TRANSFER">Bank Transfer</option>
                        <option value="MOBILE_MONEY">Mobile Money</option>
                        <option value="CHEQUE">Cheque</option>
                        <option value="OTHER">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>External Reference</label>
                    <input type="text" name="external_reference" maxlength="120">
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description" maxlength="255">
                </div>

                <button type="submit" class="btn-primary">Post Withdrawal</button>

                <small class="withdrawal-help">
                    Withdrawal must leave at least UGX 20,000 available after guarantor reservations.
                </small>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="member-panel savings-history-panel">
    <div class="savings-history-heading">
        <div>
            <h2>Savings Transaction History</h2>
            <p>All deposits and withdrawals recorded on this account.</p>
        </div>
        <span class="transaction-count">
            <?= count($account['transactions'] ?? []) ?> Transactions
        </span>
    </div>

    <div class="table-responsive">
        <table class="data-table savings-history-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Reference</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Balance Before</th>
                    <th>Balance After</th>
                    <th>Processed By</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($account['transactions'])): ?>
                    <tr>
                        <td colspan="8" class="empty-state">
                            No savings transactions recorded.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($account['transactions'] as $transaction): ?>
                        <tr>
                            <td>
                                <?= !empty($transaction['transaction_at'])
                                    ? savingsShowEscape(date($dateFormat, strtotime($transaction['transaction_at'])))
                                    : '' ?>
                            </td>

                            <td class="transaction-reference">
                                <?= savingsShowEscape($transaction['transaction_reference']) ?>
                            </td>

                            <td>
                                <span class="transaction-type <?= strtolower(savingsShowEscape($transaction['transaction_type'])) ?>">
                                    <?= savingsShowEscape($transaction['transaction_type']) ?>
                                </span>
                            </td>

                            <td class="amount-cell">
                                <?= savingsShowEscape(Settings::money((float) $transaction['amount'])) ?>
                            </td>

                            <td>
                                <?= savingsShowEscape(Settings::money((float) $transaction['balance_before'])) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= savingsShowEscape(Settings::money((float) $transaction['balance_after'])) ?>
                                </strong>
                            </td>

                            <td><?= savingsShowEscape($transaction['processed_by_name'] ?? 'N/A') ?></td>

                            <td>
                                <span class="transaction-status">
                                    <?= savingsShowEscape($transaction['transaction_status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
