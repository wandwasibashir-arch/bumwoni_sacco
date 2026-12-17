<?php

$e = static fn ($v): string => htmlspecialchars(
    (string) ($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$money = static fn ($v): string =>
    'UGX ' . number_format((float) ($v ?? 0), 2);

$summary = $summary ?? [];
$transactions = $transactions ?? [];
$filters = $filters ?? [];

$success = \App\Helpers\Session::getFlash('success');
$error = \App\Helpers\Session::getFlash('error');

$typeLabels = [
    'SAVINGS_DEPOSIT' => 'Savings Deposit',
    'SAVINGS_WITHDRAWAL' => 'Savings Withdrawal',
    'LOAN_DISBURSEMENT' => 'Loan Disbursement',
    'LOAN_REPAYMENT' => 'Loan Repayment',
    'FEE_COLLECTION' => 'Fee Collection',
    'EXPENSE' => 'Expense',
    'MANUAL_JOURNAL' => 'Manual Journal',
    'REVERSAL' => 'Reversal',
    'OTHER' => 'Other',
];

?>

<div class="page-header">
    <div>
        <h1>Financial Transactions</h1>
        <p>
            View and trace financial transactions recorded
            across Bumwoni SACCO.
        </p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success">
        <?= $e($success) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= $e($error) ?>
    </div>
<?php endif; ?>

<!-- SUMMARY -->
<div class="transaction-summary">

    <div class="transaction-summary-card">
        <span>Total Transactions</span>
        <strong>
            <?= number_format((int) ($summary['total_transactions'] ?? 0)) ?>
        </strong>
        <small>All recorded transactions</small>
    </div>

    <div class="transaction-summary-card">
        <span>Posted Transaction Value</span>
        <strong>
            <?= $money($summary['posted_amount'] ?? 0) ?>
        </strong>
        <small>Posted transaction amounts</small>
    </div>

    <div class="transaction-summary-card">
        <span>Pending Transactions</span>
        <strong>
            <?= number_format((int) ($summary['pending_count'] ?? 0)) ?>
        </strong>
        <small>Awaiting posting</small>
    </div>

    <div class="transaction-summary-card">
        <span>Today's Transactions</span>
        <strong>
            <?= number_format((int) ($summary['today_count'] ?? 0)) ?>
        </strong>
        <small>Recorded today</small>
    </div>

</div>

<!-- FILTERS -->
<div class="transaction-filter-card">

    <div class="transaction-section-heading">
        <div>
            <h2>Find Transactions</h2>
            <p>
                Search by reference, customer, membership number
                or external reference.
            </p>
        </div>
    </div>

    <form method="GET" action="/transactions">

        <div class="transaction-filter-grid">

            <div class="form-group transaction-search-field">
                <label for="search">Search</label>

                <input
                    type="search"
                    name="search"
                    id="search"
                    value="<?= $e($filters['search'] ?? '') ?>"
                    placeholder="Transaction reference, customer or phone..."
                >
            </div>

            <div class="form-group">
                <label for="type">Transaction Type</label>

                <select name="type" id="type">
                    <option value="">All Types</option>

                    <?php foreach ($typeLabels as $value => $label): ?>
                        <option
                            value="<?= $e($value) ?>"
                            <?= ($filters['type'] ?? '') === $value ? 'selected' : '' ?>
                        >
                            <?= $e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="status">Status</label>

                <select name="status" id="status">
                    <option value="">All Statuses</option>

                    <?php foreach (['PENDING', 'POSTED', 'REVERSED', 'FAILED'] as $value): ?>
                        <option
                            value="<?= $e($value) ?>"
                            <?= ($filters['status'] ?? '') === $value ? 'selected' : '' ?>
                        >
                            <?= $e($value) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="from_date">From Date</label>

                <input
                    type="date"
                    name="from_date"
                    id="from_date"
                    value="<?= $e($filters['from_date'] ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label for="to_date">To Date</label>

                <input
                    type="date"
                    name="to_date"
                    id="to_date"
                    value="<?= $e($filters['to_date'] ?? '') ?>"
                >
            </div>

        </div>

        <div class="transaction-filter-actions">
            <button type="submit" class="btn btn-primary">
                Search Transactions
            </button>

            <a href="/transactions" class="btn btn-light">
                Clear Filters
            </a>
        </div>

    </form>
</div>

<!-- TRANSACTION REGISTER -->
<div class="transaction-table-card">

    <div class="transaction-section-heading">
        <div>
            <h2>Transaction Register</h2>
            <p>
                Showing up to 300 matching transactions.
            </p>
        </div>

        <span class="transaction-record-count">
            <?= count($transactions) ?> records
        </span>
    </div>

    <div class="table-responsive">

        <table class="data-table transaction-table">

            <thead>
                <tr>
                    <th>Date</th>
                    <th>Transaction Reference</th>
                    <th>Customer</th>
                    <th>Transaction Type</th>
                    <th>Payment Method</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Receipt</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($transactions)): ?>

                    <tr>
                        <td colspan="9" class="empty-state">
                            No financial transactions were found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($transactions as $item): ?>

                        <tr>

                            <td>
                                <?= $e(date(
                                    'd M Y H:i',
                                    strtotime($item['transaction_date'])
                                )) ?>
                            </td>

                            <td>
                                <strong class="transaction-reference">
                                    <?= $e($item['transaction_reference']) ?>
                                </strong>
                            </td>

                            <td>
                                <strong>
                                    <?= $e($item['customer_name']) ?>
                                </strong>

                                <?php if (!empty($item['membership_number'])): ?>
                                    <small class="transaction-subtext">
                                        <?= $e($item['membership_number']) ?>
                                    </small>
                                <?php elseif (!empty($item['customer_phone'])): ?>
                                    <small class="transaction-subtext">
                                        <?= $e($item['customer_phone']) ?>
                                    </small>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= $e(
                                    $typeLabels[$item['transaction_type']]
                                    ?? $item['transaction_type']
                                ) ?>
                            </td>

                            <td>
                                <?= $e(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $item['payment_method']
                                    )
                                ) ?>
                            </td>

                            <td class="money-cell">
                                <?= $money($item['amount']) ?>
                            </td>

                            <td>
                                <span class="transaction-status transaction-status-<?= strtolower($e($item['status'])) ?>">
                                    <?= $e($item['status']) ?>
                                </span>
                            </td>

                            <td>
                                <?= $e($item['receipt_number'] ?: '—') ?>
                            </td>

                            <td>
                                <a
                                    href="/transactions/<?= (int) $item['financial_transaction_id'] ?>"
                                    class="btn btn-sm btn-light transaction-view-button"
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
