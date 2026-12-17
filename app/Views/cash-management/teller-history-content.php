<?php

declare(strict_types=1);

use App\Helpers\Csrf;
use App\Helpers\Session;

$e = static fn($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$money = static fn($value): string => number_format(
    (float) ($value ?? 0),
    2
);

$tellers = $tellers ?? [];
$teller = $teller ?? null;

$history = $history ?? [
    'teller' => null,
    'batches' => [],
    'totals' => [],
    'transaction_count' => 0,
];

$batches = $history['batches'] ?? [];
$totals = $history['totals'] ?? [];

$search = $search ?? '';
$tellerId = (int) ($tellerId ?? 0);
$dateFrom = $dateFrom ?? '';
$dateTo = $dateTo ?? '';
$status = strtoupper($status ?? 'ALL');
$error = $error ?? null;

/*
|--------------------------------------------------------------------------
| Flatten transactions and calculate teller performance
|--------------------------------------------------------------------------
*/

$transactions = [];
$customersServed = [];
$typeBreakdown = [];

$performance = [
    'transaction_count' => 0,
    'customers_served' => 0,
    'cash_received' => 0.00,
    'cash_paid' => 0.00,
];

foreach ($batches as &$batch) {
    $batch['transactions'] = $batch['transactions'] ?? [];

    $batch['totals'] = $batch['totals'] ?? [
        'transaction_count' => 0,
        'cash_received' => 0,
        'cash_paid' => 0,
        'net_cash' => 0,
    ];

    foreach ($batch['transactions'] as $transaction) {
        $transactions[] = $transaction;

        $performance['transaction_count']++;

        $customerKey = '';

        if (!empty($transaction['membership_number'])) {
            $customerKey = 'member:' . $transaction['membership_number'];
        } elseif (!empty($transaction['borrower_id'])) {
            $customerKey = 'borrower:' . $transaction['borrower_id'];
        } elseif (!empty($transaction['customer_name'])) {
            $customerKey = 'customer:' . strtolower(
                trim($transaction['customer_name'])
            );
        }

        if ($customerKey !== '') {
            $customersServed[$customerKey] = true;
        }

        $movementType = strtoupper(
            (string) ($transaction['movement_type'] ?? '')
        );

        $cashAmount = (float) ($transaction['cash_amount'] ?? 0);

        if (in_array($movementType, ['CASH_IN', 'OPENING_FLOAT'], true)) {
            $performance['cash_received'] += $cashAmount;
        } elseif (in_array($movementType, ['CASH_OUT', 'CLOSING_ADJUSTMENT'], true)) {
            $performance['cash_paid'] += $cashAmount;
        }

        $type = strtoupper(
            (string) (
                $transaction['transaction_type']
                ?? $transaction['movement_type']
                ?? 'OTHER'
            )
        );

        if (!isset($typeBreakdown[$type])) {
            $typeBreakdown[$type] = [
                'count' => 0,
                'amount' => 0.00,
            ];
        }

        $typeBreakdown[$type]['count']++;
        $typeBreakdown[$type]['amount'] += $cashAmount;
    }
}

unset($batch);

$performance['customers_served'] = count($customersServed);

$performance['cash_received'] = round(
    $performance['cash_received'],
    2
);

$performance['cash_paid'] = round(
    $performance['cash_paid'],
    2
);

$performance['net_cash'] = round(
    $performance['cash_received'] - $performance['cash_paid'],
    2
);

/*
|--------------------------------------------------------------------------
| Confirmation permission
|--------------------------------------------------------------------------
*/

$canConfirm = false;

try {
    $currentUserId = (int) (
        Session::get('user_id')
        ?? (Session::get('user')['user_id'] ?? 0)
    );

    $permissionService = new \App\Services\PermissionService();

    $canConfirm =
        $permissionService->userHasRole(
            $currentUserId,
            'System Administrator'
        )
        || $permissionService->userHasPermission(
            $currentUserId,
            'cash_collections.confirm'
        );
} catch (\Throwable $exception) {
    $canConfirm = false;
}

?>

<style>
.bumwoni-teller-history {
    width: 100%;
    color: #111;
}

.bumwoni-teller-history .page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 22px;
}

.bumwoni-teller-history .page-heading h2 {
    margin: 0 0 5px;
    font-size: 22px;
    font-weight: 800;
}

.bumwoni-teller-history .muted {
    color: #687386;
    font-size: 12px;
}

.bumwoni-teller-history .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 15px;
    border: 0;
    border-radius: 7px;
    background: #0054A6;
    color: #fff;
    text-decoration: none;
    font-weight: 700;
    cursor: pointer;
    min-height: 40px;
}

.bumwoni-teller-history .btn-secondary {
    background: #64748b;
}

.bumwoni-teller-history .btn-confirm {
    background: #009639;
}

.bumwoni-teller-history .btn:disabled {
    opacity: .55;
    cursor: not-allowed;
}

.bumwoni-teller-history .filter-card,
.bumwoni-teller-history .summary-card,
.bumwoni-teller-history .batch-card,
.bumwoni-teller-history .breakdown-card {
    background: #fff;
    border: 1px solid #e5eaf0;
    border-radius: 10px;
    padding: 18px;
    margin-bottom: 18px;
}

.bumwoni-teller-history .filter-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(130px, 1fr));
    gap: 13px;
    align-items: end;
}

.bumwoni-teller-history .field label {
    display: block;
    margin-bottom: 7px;
    font-size: 12px;
    font-weight: 800;
}

.bumwoni-teller-history .field input,
.bumwoni-teller-history .field select,
.bumwoni-teller-history .batch-notes {
    width: 100%;
    min-height: 41px;
    border: 1px solid #d8dee8;
    border-radius: 7px;
    padding: 9px 11px;
    background: #fff;
    color: #111;
}

.bumwoni-teller-history .search-hint {
    margin-top: 7px;
    font-size: 11px;
    color: #687386;
}

.bumwoni-teller-history .summary-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(140px, 1fr));
    gap: 14px;
    margin-bottom: 18px;
}

.bumwoni-teller-history .summary-card {
    margin: 0;
}

.bumwoni-teller-history .summary-card span {
    display: block;
    color: #687386;
    font-size: 12px;
    margin-bottom: 8px;
}

.bumwoni-teller-history .summary-card strong {
    font-size: 20px;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.bumwoni-teller-history .received {
    color: #00853b;
}

.bumwoni-teller-history .paid {
    color: #c0392b;
}

.bumwoni-teller-history .breakdown-card h3 {
    margin: 0 0 15px;
    font-size: 16px;
}

.bumwoni-teller-history .batch-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 15px;
}

.bumwoni-teller-history .batch-heading h3 {
    margin: 0;
    font-size: 17px;
}

.bumwoni-teller-history .status {
    display: inline-block;
    border-radius: 30px;
    padding: 5px 10px;
    font-size: 11px;
    font-weight: 800;
}

.bumwoni-teller-history .status-open {
    background: #fff4d6;
    color: #805b00;
}

.bumwoni-teller-history .status-confirmed {
    background: #e2f6e9;
    color: #087333;
}

.bumwoni-teller-history .table-wrap {
    width: 100%;
    overflow-x: auto;
}

.bumwoni-teller-history table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
    font-size: 12px;
}

.bumwoni-teller-history th,
.bumwoni-teller-history td {
    padding: 11px 10px;
    border-bottom: 1px solid #edf0f4;
    text-align: left;
    vertical-align: top;
}

.bumwoni-teller-history th {
    background: #f6f8fb;
    color: #344054;
    font-weight: 800;
    white-space: nowrap;
}

.bumwoni-teller-history .transaction-details {
    min-width: 180px;
    line-height: 1.7;
}

.bumwoni-teller-history .transaction-details strong {
    display: block;
    color: #0054A6;
}

.bumwoni-teller-history .batch-totals {
    display: flex;
    flex-wrap: wrap;
    gap: 22px;
    margin: 15px 0;
    font-size: 13px;
}

.bumwoni-teller-history .confirmation-area {
    border-top: 1px solid #e8edf2;
    padding-top: 15px;
    margin-top: 15px;
}

.bumwoni-teller-history .confirmation-area form {
    display: grid;
    grid-template-columns: minmax(200px, 1fr) auto;
    gap: 12px;
    align-items: end;
}

.bumwoni-teller-history .empty-state {
    padding: 35px 15px;
    text-align: center;
    color: #687386;
    background: #fff;
    border: 1px dashed #ccd5df;
    border-radius: 9px;
}

.bumwoni-teller-history .alert {
    padding: 12px 15px;
    border-radius: 7px;
    margin-bottom: 15px;
}

.bumwoni-teller-history .alert-error {
    color: #8d2020;
    background: #fff0f0;
    border: 1px solid #f3cccc;
}

.bumwoni-teller-history .alert-info {
    color: #174b76;
    background: #edf6ff;
    border: 1px solid #cfe5f7;
}

.bumwoni-teller-history .type-name {
    font-weight: 700;
}

@media(max-width: 1050px) {
    .bumwoni-teller-history .filter-grid {
        grid-template-columns: repeat(2, minmax(140px, 1fr));
    }

    .bumwoni-teller-history .summary-grid {
        grid-template-columns: repeat(2, minmax(140px, 1fr));
    }
}

@media(max-width: 600px) {
    .bumwoni-teller-history .filter-grid,
    .bumwoni-teller-history .summary-grid {
        grid-template-columns: 1fr;
    }

    .bumwoni-teller-history .confirmation-area form {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="bumwoni-teller-history">

    <div class="page-heading">
        <div>
            <h2>Teller Transaction History</h2>
            <div class="muted">
                Search tellers, review their transactions and monitor collections.
            </div>
        </div>

        <a href="/cash-management" class="btn btn-secondary">
            Back to Cash Management
        </a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <?= $e($error) ?>
        </div>
    <?php endif; ?>

    <div class="filter-card">

        <form
            method="GET"
            action="/cash-management/teller-history"
            id="tellerHistoryForm"
        >

            <div class="filter-grid">

                <div class="field">
                    <label for="search">Search teller by name or username</label>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        value="<?= $e($search) ?>"
                        placeholder="Enter teller name or username"
                    >

                    <div class="search-hint">
                        Search first, then select a teller from the results.
                    </div>
                </div>

                <div class="field">
                    <label for="teller_id">Matching tellers</label>

                    <select name="teller_id" id="teller_id">
                        <option value="">Select a teller</option>

                        <?php foreach ($tellers as $item): ?>
                            <option
                                value="<?= (int) $item['user_id'] ?>"
                                <?= $tellerId === (int) $item['user_id']
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= $e($item['teller_name']) ?>
                                (<?= $e($item['username'] ?? '') ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="field">
                    <label for="date_from">From date</label>
                    <input
                        type="date"
                        id="date_from"
                        name="date_from"
                        value="<?= $e($dateFrom) ?>"
                    >
                </div>

                <div class="field">
                    <label for="date_to">To date</label>
                    <input
                        type="date"
                        id="date_to"
                        name="date_to"
                        value="<?= $e($dateTo) ?>"
                    >
                </div>

                <div class="field">
                    <label for="status">Confirmation status</label>

                    <select name="status" id="status">
                        <option value="ALL" <?= $status === 'ALL' ? 'selected' : '' ?>>
                            All transactions
                        </option>

                        <option value="OPEN" <?= $status === 'OPEN' ? 'selected' : '' ?>>
                            Unconfirmed
                        </option>

                        <option value="CONFIRMED" <?= $status === 'CONFIRMED' ? 'selected' : '' ?>>
                            Confirmed
                        </option>
                    </select>
                </div>

            </div>

            <div style="margin-top:15px;display:flex;gap:10px;flex-wrap:wrap">

                <button
                    type="submit"
                    class="btn"
                    id="searchTellersButton"
                >
                    Search Tellers
                </button>

                <button
                    type="submit"
                    class="btn"
                    id="viewHistoryButton"
                >
                    View Teller Transactions
                </button>

                <a
                    href="/cash-management/teller-history"
                    class="btn btn-secondary"
                >
                    Clear Filters
                </a>

            </div>

        </form>
    </div>

    <?php if (!$teller && !empty($search)): ?>

        <?php if (empty($tellers)): ?>

            <div class="empty-state">
                <strong>No matching tellers found.</strong>
                <p>
                    Check the spelling or try searching with the teller's username.
                </p>
            </div>

        <?php else: ?>

            <div class="alert alert-info">
                Found <?= count($tellers) ?> matching teller(s).
                Select a teller above and click
                <strong>View Teller Transactions</strong>.
            </div>

        <?php endif; ?>

    <?php endif; ?>

    <?php if ($teller): ?>

        <div class="alert alert-info">
            Showing transactions processed by
            <strong><?= $e($teller['teller_name']) ?></strong>.

            <?php if (!empty($teller['username'])): ?>
                | Username: <?= $e($teller['username']) ?>
            <?php endif; ?>
        </div>

        <div class="summary-grid">

            <div class="summary-card">
                <span>Transactions handled</span>
                <strong>
                    <?= number_format($performance['transaction_count']) ?>
                </strong>
            </div>

            <div class="summary-card">
                <span>Members / customers served</span>
                <strong>
                    <?= number_format($performance['customers_served']) ?>
                </strong>
            </div>

            <div class="summary-card">
                <span>Cash received</span>
                <strong class="received">
                    UGX <?= $money($totals['cash_received'] ?? $performance['cash_received']) ?>
                </strong>
            </div>

            <div class="summary-card">
                <span>Cash paid</span>
                <strong class="paid">
                    UGX <?= $money($totals['cash_paid'] ?? $performance['cash_paid']) ?>
                </strong>
            </div>

            <div class="summary-card">
                <span>Net cash</span>
                <strong>
                    UGX <?= $money($totals['net_cash'] ?? $performance['net_cash']) ?>
                </strong>
            </div>

            <div class="summary-card">
                <span>Collection batches</span>
                <strong>
                    <?= number_format(count($batches)) ?>
                </strong>
            </div>

            <div class="summary-card">
                <span>Confirmed batches</span>
                <strong>
                    <?= number_format(count(array_filter(
                        $batches,
                        static fn($batch) =>
                            strtoupper((string) ($batch['status'] ?? '')) === 'CONFIRMED'
                    ))) ?>
                </strong>
            </div>

            <div class="summary-card">
                <span>Unconfirmed batches</span>
                <strong>
                    <?= number_format(count(array_filter(
                        $batches,
                        static fn($batch) =>
                            strtoupper((string) ($batch['status'] ?? '')) === 'OPEN'
                    ))) ?>
                </strong>
            </div>

        </div>

        <section class="breakdown-card">

            <h3>Transaction Type Breakdown</h3>

            <?php if (empty($typeBreakdown)): ?>

                <div class="muted">
                    No transaction type information is available for this period.
                </div>

            <?php else: ?>

                <div class="table-wrap">
                    <table style="min-width:500px">
                        <thead>
                            <tr>
                                <th>Transaction type</th>
                                <th>Number of transactions</th>
                                <th>Cash movement amount</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($typeBreakdown as $type => $breakdown): ?>
                                <tr>
                                    <td class="type-name">
                                        <?= $e(str_replace('_', ' ', $type)) ?>
                                    </td>

                                    <td>
                                        <?= number_format($breakdown['count']) ?>
                                    </td>

                                    <td>
                                        UGX <?= $money($breakdown['amount']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        </section>

        <?php if (empty($transactions)): ?>

            <div class="empty-state">
                <strong>No transactions found.</strong>
                <p>
                    No transactions match the selected teller and filters.
                </p>
            </div>

        <?php else: ?>

            <h3 style="margin:20px 0 12px;font-size:17px">
                Detailed Transaction History
            </h3>

            <?php foreach ($batches as $batch): ?>

                <section class="batch-card">

                    <?php
                    $batchStatus = strtoupper(
                        (string) ($batch['status'] ?? 'OPEN')
                    );

                    $batchTotals = $batch['totals'] ?? [];

                    $batchReceived = $batchTotals['cash_received'] ?? 0;
                    $batchPaid = $batchTotals['cash_paid'] ?? 0;
                    $batchNet = $batchTotals['net_cash'] ?? 0;
                    ?>

                    <div class="batch-heading">
                        <div>
                            <h3>
                                Collection Period #<?= (int) $batch['period_number'] ?>
                            </h3>

                            <div class="muted">
                                Batch opened:
                                <?= $e($batch['opened_at'] ?? '') ?>
                                |
                                Batch ID:
                                <?= (int) $batch['collection_batch_id'] ?>
                            </div>
                        </div>

                        <span class="status <?= $batchStatus === 'CONFIRMED'
                            ? 'status-confirmed'
                            : 'status-open' ?>">
                            <?= $e($batchStatus === 'CONFIRMED'
                                ? 'CONFIRMED'
                                : 'UNCONFIRMED') ?>
                        </span>
                    </div>

                    <div class="batch-totals">

                        <span>
                            Cash received:
                            <strong class="received">
                                UGX <?= $money($batchReceived) ?>
                            </strong>
                        </span>

                        <span>
                            Cash paid:
                            <strong class="paid">
                                UGX <?= $money($batchPaid) ?>
                            </strong>
                        </span>

                        <span>
                            Net cash:
                            <strong>
                                UGX <?= $money($batchNet) ?>
                            </strong>
                        </span>

                        <span>
                            Transactions:
                            <strong>
                                <?= number_format(
                                    (int) ($batchTotals['transaction_count'] ?? 0)
                                ) ?>
                            </strong>
                        </span>

                    </div>

                    <?php if ($batchStatus === 'CONFIRMED'): ?>

                        <div class="muted">
                            Confirmed by:
                            <strong>
                                <?= $e($batch['confirmed_by_name'] ?? 'Unknown') ?>
                            </strong>

                            |
                            Confirmed at:
                            <?= $e($batch['confirmed_at'] ?? '') ?>

                            <?php if (!empty($batch['confirmation_notes'])): ?>
                                <br>
                                Confirmation notes:
                                <?= $e($batch['confirmation_notes']) ?>
                            <?php endif; ?>
                        </div>

                    <?php endif; ?>

                    <div class="table-wrap" style="margin-top:15px">

                        <table>
                            <thead>
                                <tr>
                                    <th>Date / Time</th>
                                    <th>Reference / Type</th>
                                    <th>Member / Customer</th>
                                    <th>Related Account</th>
                                    <th>Payment Details</th>
                                    <th>Cash Movement</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($batch['transactions'] as $transaction): ?>

                                    <?php
                                    $transactionType = $transaction['transaction_type']
                                        ?? $transaction['movement_type']
                                        ?? 'OTHER';

                                    $transactionDate = $transaction['movement_date']
                                        ?? $transaction['transaction_date']
                                        ?? '';

                                    $financialStatus = $transaction['transaction_status']
                                        ?? 'N/A';

                                    $transactionAmount = $transaction['financial_amount']
                                        ?? 0;

                                    $savingsAccount = $transaction['savings_account_number']
                                        ?? '';

                                    $interestAllocated = $transaction['allocated_interest']
                                        ?? 0;

                                    $principalAllocated = $transaction['allocated_principal']
                                        ?? 0;
                                    ?>

                                    <tr>

                                        <td>
                                            <?= $e($transactionDate) ?>
                                        </td>

                                        <td class="transaction-details">
                                            <strong>
                                                <?= $e(
                                                    $transaction['transaction_reference']
                                                    ?? 'No financial reference'
                                                ) ?>
                                            </strong>

                                            <?= $e(str_replace('_', ' ', $transactionType)) ?>

                                            <br>

                                            <span class="muted">
                                                Financial status:
                                                <?= $e($financialStatus) ?>
                                            </span>

                                            <?php if (!empty($transaction['external_reference'])): ?>
                                                <br>
                                                External reference:
                                                <?= $e($transaction['external_reference']) ?>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= $e($transaction['customer_name'] ?? 'Not linked') ?>
                                            </strong>

                                            <?php if (!empty($transaction['membership_number'])): ?>
                                                <br>
                                                Membership No:
                                                <?= $e($transaction['membership_number']) ?>
                                            <?php endif; ?>

                                            <?php if (!empty($transaction['borrower_type'])): ?>
                                                <br>
                                                Borrower:
                                                <?= $e($transaction['borrower_type']) ?>
                                            <?php endif; ?>
                                        </td>

                                        <td>

                                            <?php if ($savingsAccount !== ''): ?>

                                                <strong>Savings account</strong>
                                                <br>
                                                <?= $e($savingsAccount) ?>

                                                <?php if (isset($transaction['balance_before'])): ?>
                                                    <br>
                                                    Balance before:
                                                    UGX <?= $money($transaction['balance_before']) ?>

                                                    <br>
                                                    Balance after:
                                                    UGX <?= $money($transaction['balance_after'] ?? 0) ?>
                                                <?php endif; ?>

                                            <?php endif; ?>

                                            <?php if (!empty($transaction['loan_number'])): ?>

                                                <strong>Loan</strong>
                                                <br>
                                                <?= $e($transaction['loan_number']) ?>

                                                <?php if (!empty($transaction['loan_product_name'])): ?>
                                                    <br>
                                                    Product:
                                                    <?= $e($transaction['loan_product_name']) ?>
                                                <?php endif; ?>

                                                <br>
                                                Outstanding principal:
                                                UGX <?= $money($transaction['outstanding_principal'] ?? 0) ?>

                                                <br>
                                                Interest allocated:
                                                UGX <?= $money($interestAllocated) ?>

                                                <br>
                                                Principal allocated:
                                                UGX <?= $money($principalAllocated) ?>

                                            <?php endif; ?>

                                            <?php if (!empty($transaction['disbursement_reference'])): ?>

                                                <strong>Disbursement</strong>
                                                <br>
                                                <?= $e($transaction['disbursement_reference']) ?>

                                                <br>
                                                Date:
                                                <?= $e($transaction['disbursement_date'] ?? '') ?>

                                            <?php endif; ?>

                                            <?php if (
                                                $savingsAccount === ''
                                                && empty($transaction['loan_number'])
                                                && empty($transaction['disbursement_reference'])
                                            ): ?>
                                                Not linked to an account
                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <strong>
                                                <?= $e($transaction['payment_method'] ?? 'N/A') ?>
                                            </strong>

                                            <br>
                                            Financial transaction:
                                            UGX <?= $money($transactionAmount) ?>

                                            <?php if (!empty($transaction['approved_by'])): ?>
                                                <br>
                                                Approved by user ID:
                                                <?= (int) $transaction['approved_by'] ?>
                                            <?php endif; ?>

                                            <?php if (!empty($transaction['posted_at'])): ?>
                                                <br>
                                                Posted:
                                                <?= $e($transaction['posted_at']) ?>
                                            <?php endif; ?>

                                            <?php if (!empty($transaction['transaction_description'])): ?>
                                                <br>
                                                Description:
                                                <?= $e($transaction['transaction_description']) ?>
                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <strong>
                                                <?= $e($transaction['movement_type'] ?? '') ?>
                                            </strong>

                                            <br>

                                            <?= $e($transaction['cash_description'] ?? '') ?>

                                            <br>

                                            <span class="muted">
                                                Cashier:
                                                <?= $e($transaction['cashier_name'] ?? 'Unknown') ?>
                                            </span>

                                        </td>

                                        <td>
                                            <strong>
                                                UGX <?= $money($transaction['cash_amount'] ?? 0) ?>
                                            </strong>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>
                        </table>

                    </div>

                    <?php if ($batchStatus === 'OPEN' && $canConfirm): ?>

                        <div class="confirmation-area">

                            <form
                                method="POST"
                                action="/cash-management/collections/<?= (int) $batch['collection_batch_id'] ?>/confirm"
                                onsubmit="return confirm('Confirm this teller collection batch? This will close this batch only.');"
                            >

                                <?= Csrf::field() ?>

                                <div class="field">
                                    <label>Confirmation notes (optional)</label>

                                    <input
                                        type="text"
                                        name="confirmation_notes"
                                        class="batch-notes"
                                        maxlength="500"
                                        placeholder="Enter confirmation notes"
                                    >
                                </div>

                                <button type="submit" class="btn btn-confirm">
                                    Confirm This Collection Batch
                                </button>

                            </form>

                        </div>

                    <?php elseif ($batchStatus === 'OPEN'): ?>

                        <div class="muted confirmation-area">
                            You do not have permission to confirm this collection.
                        </div>

                    <?php else: ?>

                        <div class="muted confirmation-area">
                            This collection batch has already been confirmed.
                            Its confirmation history is preserved.
                        </div>

                    <?php endif; ?>

                </section>

            <?php endforeach; ?>

        <?php endif; ?>

    <?php elseif (empty($search)): ?>

        <div class="empty-state">
            <strong>Search for a teller to begin.</strong>
            <p>
                Enter a teller's name or username, click Search Tellers,
                then select the teller to view their transactions.
            </p>
        </div>

    <?php endif; ?>

</div>

<script>
(function () {
    const form = document.getElementById('tellerHistoryForm');
    const searchButton = document.getElementById('searchTellersButton');
    const viewButton = document.getElementById('viewHistoryButton');
    const tellerSelect = document.getElementById('teller_id');

    if (!form || !searchButton || !viewButton || !tellerSelect) {
        return;
    }

    searchButton.addEventListener('click', function () {
        // A new teller search must not reuse the previously selected teller.
        tellerSelect.value = '';
    });

    viewButton.addEventListener('click', function (event) {
        if (!tellerSelect.value) {
            event.preventDefault();
            alert('Please select a teller before viewing their transactions.');
        }
    });
})();
</script>
