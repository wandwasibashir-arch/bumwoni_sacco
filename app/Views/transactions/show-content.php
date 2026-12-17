<?php

$e = static fn ($v): string => htmlspecialchars(
    (string) ($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$money = static fn ($v): string =>
    'UGX ' . number_format((float) ($v ?? 0), 2);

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

<div class="page-header transaction-detail-header">

    <div>
        <h1>Transaction Details</h1>

        <p>
            Reference:
            <strong><?= $e($transaction['transaction_reference']) ?></strong>
        </p>
    </div>

    <a href="/transactions" class="btn btn-light">
        Back to Transactions
    </a>

</div>

<!-- TRANSACTION OVERVIEW -->
<div class="transaction-detail-overview">

    <div class="transaction-detail-main">

        <span>Transaction Amount</span>

        <strong>
            <?= $money($transaction['amount']) ?>
        </strong>

        <span class="transaction-status transaction-status-<?= strtolower($e($transaction['status'])) ?>">
            <?= $e($transaction['status']) ?>
        </span>

    </div>

    <div class="transaction-detail-side">

        <div>
            <span>Transaction Type</span>
            <strong>
                <?= $e(
                    $typeLabels[$transaction['transaction_type']]
                    ?? $transaction['transaction_type']
                ) ?>
            </strong>
        </div>

        <div>
            <span>Payment Method</span>
            <strong>
                <?= $e(str_replace(
                    '_',
                    ' ',
                    $transaction['payment_method']
                )) ?>
            </strong>
        </div>

        <div>
            <span>Transaction Date</span>
            <strong>
                <?= $e($transaction['transaction_date']) ?>
            </strong>
        </div>

    </div>

</div>

<!-- GENERAL INFORMATION -->
<div class="transaction-detail-grid">

    <div class="transaction-detail-card">

        <h2>Transaction Information</h2>

        <div class="transaction-detail-row">
            <span>Transaction ID</span>
            <strong>
                #<?= (int) $transaction['financial_transaction_id'] ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Transaction Reference</span>
            <strong>
                <?= $e($transaction['transaction_reference']) ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>External Reference</span>
            <strong>
                <?= $e($transaction['external_reference'] ?: '—') ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Created Date</span>
            <strong>
                <?= $e($transaction['created_at']) ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Posted Date</span>
            <strong>
                <?= $e($transaction['posted_at'] ?: 'Not posted') ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Description</span>
            <strong>
                <?= $e($transaction['description'] ?: '—') ?>
            </strong>
        </div>

    </div>

    <div class="transaction-detail-card">

        <h2>Customer Information</h2>

        <div class="transaction-detail-row">
            <span>Customer Name</span>
            <strong>
                <?= $e($transaction['customer_name']) ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Phone Number</span>
            <strong>
                <?= $e($transaction['customer_phone'] ?: '—') ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Membership Number</span>
            <strong>
                <?= $e($transaction['membership_number'] ?: '—') ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Customer Type</span>
            <strong>
                <?= $e(
                    $transaction['borrower_type']
                    ?: ($transaction['member_id'] ? 'MEMBER' : '—')
                ) ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Processed By</span>
            <strong>
                <?= $e($transaction['processed_by_name'] ?: '—') ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Approved By</span>
            <strong>
                <?= $e($transaction['approved_by_name'] ?: '—') ?>
            </strong>
        </div>

    </div>

</div>

<!-- RECEIPT -->
<div class="transaction-detail-card transaction-related-card">

    <h2>Receipt Information</h2>

    <?php if (!empty($transaction['receipt_id'])): ?>

        <div class="transaction-detail-row">
            <span>Receipt Number</span>
            <strong>
                <?= $e($transaction['receipt_number']) ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Receipt Type</span>
            <strong>
                <?= $e($transaction['receipt_type']) ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Issued To</span>
            <strong>
                <?= $e($transaction['issued_to_name']) ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Issued To Phone</span>
            <strong>
                <?= $e($transaction['issued_to_phone'] ?: '—') ?>
            </strong>
        </div>

        <div class="transaction-detail-row">
            <span>Receipt Issued At</span>
            <strong>
                <?= $e($transaction['issued_at']) ?>
            </strong>
        </div>

    <?php else: ?>

        <p class="transaction-empty-message">
            No receipt is linked to this financial transaction.
        </p>

    <?php endif; ?>

</div>

<!-- SAVINGS DETAILS -->
<?php if (!empty($transaction['savings_details'])): ?>

    <div class="transaction-detail-card transaction-related-card">

        <h2>Related Savings Transactions</h2>

        <div class="table-responsive">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Member</th>
                        <th>Account Number</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Balance Before</th>
                        <th>Balance After</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($transaction['savings_details'] as $saving): ?>

                        <tr>
                            <td><?= $e($saving['transaction_reference']) ?></td>
                            <td><?= $e($saving['member_name']) ?></td>
                            <td><?= $e($saving['account_number']) ?></td>
                            <td><?= $e($saving['transaction_type']) ?></td>
                            <td class="money-cell"><?= $money($saving['amount']) ?></td>
                            <td class="money-cell"><?= $money($saving['balance_before']) ?></td>
                            <td class="money-cell"><?= $money($saving['balance_after']) ?></td>
                            <td><?= $e($saving['transaction_status']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

<?php endif; ?>

<!-- LOAN DISBURSEMENT DETAILS -->
<?php if (!empty($transaction['disbursement_details'])): ?>

    <div class="transaction-detail-card transaction-related-card">

        <h2>Related Loan Disbursements</h2>

        <div class="table-responsive">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Loan Number</th>
                        <th>Disbursement Reference</th>
                        <th>Disbursement Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($transaction['disbursement_details'] as $item): ?>

                        <tr>
                            <td><?= $e($item['loan_number']) ?></td>
                            <td><?= $e($item['disbursement_reference']) ?></td>
                            <td><?= $e($item['disbursement_date']) ?></td>
                            <td class="money-cell"><?= $money($item['disbursed_amount']) ?></td>
                            <td><?= $e($item['status']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

<?php endif; ?>

<!-- LOAN ALLOCATIONS -->
<?php if (!empty($transaction['allocations'])): ?>

    <div class="transaction-detail-card transaction-related-card">

        <h2>Transaction Allocations</h2>

        <p class="transaction-help-text">
            These records show how the transaction amount was allocated
            to its related financial obligations.
        </p>

        <div class="table-responsive">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Allocation Order</th>
                        <th>Loan Number</th>
                        <th>Disbursement Reference</th>
                        <th>Allocation Type</th>
                        <th>Amount</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($transaction['allocations'] as $allocation): ?>

                        <tr>
                            <td><?= (int) $allocation['allocation_order'] ?></td>
                            <td><?= $e($allocation['loan_number'] ?: '—') ?></td>
                            <td><?= $e($allocation['disbursement_reference'] ?: '—') ?></td>
                            <td><?= $e(str_replace('_', ' ', $allocation['allocation_type'])) ?></td>
                            <td class="money-cell"><?= $money($allocation['amount']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

<?php endif; ?>

<!-- REVERSAL INFORMATION -->
<?php if (!empty($transaction['reversal_details'])): ?>

    <div class="transaction-detail-card transaction-related-card">

        <h2>Reversal History</h2>

        <div class="table-responsive">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Original Transaction ID</th>
                        <th>Reversal Transaction ID</th>
                        <th>Reason</th>
                        <th>Reversed By</th>
                        <th>Reversed At</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($transaction['reversal_details'] as $reversal): ?>

                        <tr>
                            <td><?= (int) $reversal['original_transaction_id'] ?></td>
                            <td><?= (int) $reversal['reversal_transaction_id'] ?></td>
                            <td><?= $e($reversal['reversal_reason']) ?></td>
                            <td><?= $e($reversal['reversed_by_name']) ?></td>
                            <td><?= $e($reversal['reversed_at']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

<?php endif; ?>

<!-- AUDIT HISTORY -->
<div class="transaction-detail-card transaction-related-card">

    <h2>Transaction Audit History</h2>

    <?php if (!empty($transaction['audit_logs'])): ?>

        <div class="table-responsive">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Reason</th>
                        <th>IP Address</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($transaction['audit_logs'] as $log): ?>

                        <tr>
                            <td><?= $e($log['created_at']) ?></td>
                            <td><?= $e($log['user_name'] ?: 'System') ?></td>
                            <td><?= $e($log['action_type']) ?></td>
                            <td><?= $e($log['reason'] ?: '—') ?></td>
                            <td><?= $e($log['ip_address'] ?: '—') ?></td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <p class="transaction-empty-message">
            No audit log entries are currently linked directly
            to this transaction.
        </p>

    <?php endif; ?>

</div>

<div class="transaction-bottom-actions">

    <a href="/transactions" class="btn btn-light">
        Back to Transactions
    </a>

</div>
