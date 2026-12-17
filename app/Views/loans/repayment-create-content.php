
<?php

use App\Helpers\Settings;

$e = static fn ($v): string => htmlspecialchars(
    (string) ($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$money = static fn ($v): string => Settings::money((float) ($v ?? 0));

$currencyCode = Settings::currencyCode();

$name = trim(implode(' ', array_filter([
    $loan['first_name'] ?? '',
    $loan['middle_name'] ?? '',
    $loan['last_name'] ?? '',
])));

$principal = (float) ($loan['outstanding_principal'] ?? 0);
$interest = (float) ($loan['accrued_interest'] ?? 0);
$totalDue = $principal + $interest;
$cashAccounts = $loan['cash_accounts'] ?? [];
?>

<div class="page-header">
    <div>
        <h1>Record Loan Repayment</h1>
        <p>Receive repayments and allocate interest before principal using FIFO.</p>
    </div>

    <a href="/loans/repayments" class="btn btn-outline">
        Back to Repayments
    </a>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?= $e($success) ?></div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= $e($error) ?></div>
<?php endif; ?>

<div class="grid grid-cols-3 loan-repayment-summary">

    <div class="card repayment-summary-card">
        <small>Loan Number</small>
        <h3><?= $e($loan['loan_number'] ?? '') ?></h3>
        <span><?= $e($loan['product_name'] ?? '') ?></span>
    </div>

    <div class="card repayment-summary-card">
        <small>Borrower</small>
        <h3><?= $e($name) ?></h3>
        <span>
            <?= $e($loan['phone'] ?? '') ?>
            ·
            <?= $e($loan['borrower_type'] ?? '') ?>
        </span>
    </div>

    <div class="card repayment-summary-card repayment-total-card">
        <small>Total Outstanding</small>
        <h3><?= $e($money($totalDue)) ?></h3>
        <span>
            Principal: <?= $e($money($principal)) ?>
            · Interest: <?= $e($money($interest)) ?>
        </span>
    </div>

</div>

<div class="card repayment-form-card">

    <div class="repayment-section-heading">
        <div>
            <h2>Payment Information</h2>
            <p>Enter the details of the payment received.</p>
        </div>
    </div>

    <form
        method="post"
        action="/loans/<?= (int) $loan['loan_id'] ?>/repay"
        class="form-grid"
    >

        <input
            type="hidden"
            name="_token"
            value="<?= $e($csrfToken ?? '') ?>"
        >

        <div class="form-group">
            <label for="amount">Amount Received (<?= $e($currencyCode) ?>) *</label>

            <input
                id="amount"
                name="amount"
                type="number"
                min="0.01"
                max="<?= $e(number_format($totalDue, 2, '.', '')) ?>"
                step="0.01"
                placeholder="Enter amount"
                required
            >

            <small>
                Maximum currently outstanding:
                <?= $e($money($totalDue)) ?>
            </small>
        </div>

        <div class="form-group">
            <label for="payment_date">Payment Date *</label>

            <input
                id="payment_date"
                name="payment_date"
                type="date"
                value="<?= date('Y-m-d') ?>"
                max="<?= date('Y-m-d') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="payment_method">Payment Method *</label>

            <select
                id="payment_method"
                name="payment_method"
                required
            >
                <option value="">Select payment method</option>
                <option value="CASH">Cash</option>
                <option value="BANK_TRANSFER">Bank Transfer</option>
                <option value="MOBILE_MONEY">Mobile Money</option>
                <option value="CHEQUE">Cheque</option>
                <option value="OTHER">Other</option>
            </select>
        </div>

        <div class="form-group">
            <label for="cash_account_id">Receive Into Account *</label>

            <select
                id="cash_account_id"
                name="cash_account_id"
                required
            >
                <option value="">Select receiving account</option>

                <?php foreach ($cashAccounts as $account): ?>
                    <option
                        value="<?= (int) $account['cash_account_id'] ?>"
                        data-type="<?= $e($account['account_type']) ?>"
                    >
                        <?= $e($account['account_name']) ?>
                        (<?= $e($account['account_type']) ?>)
                    </option>
                <?php endforeach; ?>

            </select>

            <?php if (empty($cashAccounts)): ?>
                <small class="text-danger">
                    No active receiving account is configured.
                    Configure a cash, bank or mobile money account
                    linked to a chart-of-account before posting.
                </small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="external_reference">External Reference</label>

            <input
                id="external_reference"
                name="external_reference"
                type="text"
                maxlength="120"
                placeholder="Bank or mobile money reference"
            >
        </div>

        <div class="form-group form-group-full">
            <label for="notes">Payment Notes</label>

            <textarea
                id="notes"
                name="notes"
                rows="3"
                maxlength="500"
                placeholder="Optional repayment notes"
            ></textarea>
        </div>

        <div class="form-group form-group-full">
            <div class="alert alert-info">
                <strong>Repayment Allocation Rules</strong>
                <p>
                    Any monthly interest due up to the payment date
                    is accrued first. The payment then clears accrued
                    interest before reducing outstanding principal.
                </p>
                <p>
                    Principal repayments are allocated to the oldest
                    disbursement tranche first (FIFO).
                </p>
            </div>
        </div>

        <div class="form-actions form-group-full">

            <button
                class="btn btn-primary"
                type="submit"
                <?= empty($cashAccounts) || $totalDue <= 0 ? 'disabled' : '' ?>
            >
                Post Repayment &amp; Print Receipt
            </button>

            <a href="/loans/repayments" class="btn btn-outline">
                Cancel
            </a>

        </div>

    </form>

</div>

<div class="card repayment-tranches-card">

    <div class="repayment-section-heading">
        <div>
            <h2>Disbursement Tranches</h2>
            <p>Principal repayment allocation order (oldest first).</p>
        </div>
    </div>

    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>Disbursement Date</th>
                    <th>Reference</th>
                    <th>Original Amount</th>
                    <th>Outstanding Principal</th>
                    <th>Next Interest Date</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($loan['tranches'])): ?>

                    <tr>
                        <td colspan="6" class="text-center">
                            No disbursement tranches found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($loan['tranches'] as $tranche): ?>

                        <tr>
                            <td>
                                <?= $e(!empty($tranche['disbursement_date'])
                                    ? date(Settings::dateFormat(), strtotime($tranche['disbursement_date']))
                                    : '') ?>
                            </td>

                            <td>
                                <?= $e($tranche['disbursement_reference']) ?>
                            </td>

                            <td>
                                <?= $e($money($tranche['original_principal'])) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= $e($money($tranche['outstanding_principal'])) ?>
                                </strong>
                            </td>

                            <td>
                                <?= $e(!empty($tranche['next_interest_date'])
                                    ? date(Settings::dateFormat(), strtotime($tranche['next_interest_date']))
                                    : '') ?>
                            </td>

                            <td>
                                <span class="status-badge">
                                    <?= $e($tranche['status']) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>
