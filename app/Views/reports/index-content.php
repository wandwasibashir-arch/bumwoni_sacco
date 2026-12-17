<?php

declare(strict_types=1);

$e = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$money = static fn ($value): string => 'UGX ' . number_format(
    (float) ($value ?? 0),
    2
);

/**
 * Report columns that should be formatted as currency.
 */
$isMoneyColumn = static function (string $key): bool {
    return in_array($key, [
        'amount',
        'approved_principal',
        'total_disbursed',
        'outstanding_principal',
        'accrued_interest',
        'interest_paid',
        'principal_paid',
        'overdue_installment_amount',
        'opening_balance',
        'expected_cash_balance',
        'total_cash_received',
        'total_cash_paid',
        'collection_cash_received',
        'collection_cash_paid',
        'collection_net_cash',
        'balance_before',
        'balance_after',
        'deposits',
        'withdrawals',
    ], true);
};

/**
 * Determine whether a report summary value is monetary.
 */
$isFinancialSummary = static function (string $label): bool {
    $key = strtolower($label);

    foreach ([
        'amount',
        'principal',
        'disbursed',
        'interest',
        'received',
        'paid',
        'balance',
        'deposits',
        'withdrawals',
        'cash',
    ] as $term) {
        if (str_contains($key, $term)) {
            return true;
        }
    }

    return false;
};

$overviewCards = [
    [
        'title' => 'Total Members',
        'value' => (int) ($overview['members']['total_members'] ?? 0),
        'icon' => '♙',
        'description' => 'All registered members',
        'money' => false,
    ],
    [
        'title' => 'Active Members',
        'value' => (int) ($overview['members']['active_members'] ?? 0),
        'icon' => '✓',
        'description' => 'Approved active members',
        'money' => false,
    ],
    [
        'title' => 'Total Savings',
        'value' => $overview['savings']['total_savings'] ?? 0,
        'icon' => '▤',
        'description' => 'Current savings ledger balance',
        'money' => true,
    ],
    [
        'title' => 'Available Savings',
        'value' => $overview['savings']['available_savings'] ?? 0,
        'icon' => '↗',
        'description' => 'After guarantee reservations',
        'money' => true,
    ],
    [
        'title' => 'Total Disbursed',
        'value' => $overview['loans']['total_disbursed'] ?? 0,
        'icon' => '⇄',
        'description' => 'Loan principal disbursed',
        'money' => true,
    ],
    [
        'title' => 'Outstanding Principal',
        'value' => $overview['loans']['outstanding_principal'] ?? 0,
        'icon' => '▣',
        'description' => 'Unpaid loan principal',
        'money' => true,
    ],
    [
        'title' => 'Accrued Interest',
        'value' => $overview['loans']['accrued_interest'] ?? 0,
        'icon' => '%',
        'description' => 'Interest recorded as accrued',
        'money' => true,
    ],
    [
        'title' => 'Posted Transactions',
        'value' => (int) ($overview['transactions']['total_transactions'] ?? 0),
        'icon' => '⇄',
        'description' => 'Posted financial transactions',
        'money' => false,
    ],
];

$summary = $report['summary'] ?? [];
$columns = $report['columns'] ?? [];
$rows = $report['rows'] ?? [];

$collectionSummary = $report['collection_summary'] ?? [];

?>

<div class="page-header reports-page-header">
    <div>
        <h1>Reports &amp; Analysis</h1>
        <p>Monitor Bumwoni SACCO membership, savings, loans and financial performance.</p>
    </div>

    <div class="reports-header-actions">
        <?php if ($selectedType !== 'overview' && $report): ?>
            <button
                type="button"
                class="btn btn-primary"
                onclick="window.print()"
            >
                Print Report
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= $e($error) ?>
    </div>
<?php endif; ?>

<!-- REPORT FILTERS -->
<div class="card reports-filter-card no-print">
    <div class="card-header">
        <div>
            <h2>Generate Report</h2>
            <p>Select a report and reporting period.</p>
        </div>
    </div>

    <form method="GET" action="/reports" class="reports-filter-form">

        <div class="form-group">
            <label for="report_type">Report Type</label>

            <select name="type" id="report_type" required>
                <?php foreach ($reports as $key => $label): ?>
                    <option
                        value="<?= $e($key) ?>"
                        <?= $selectedType === $key ? 'selected' : '' ?>
                    >
                        <?= $e($label) ?>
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
                value="<?= $e($fromDate) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="to_date">To Date</label>
            <input
                type="date"
                name="to_date"
                id="to_date"
                value="<?= $e($toDate) ?>"
                required
            >
        </div>

        <div class="form-group reports-filter-button">
            <button type="submit" class="btn btn-primary">
                Generate Report
            </button>
        </div>

    </form>
</div>

<!-- DASHBOARD SUMMARY -->
<?php if ($selectedType === 'overview'): ?>

    <div class="reports-section-heading">
        <div>
            <h2>SACCO Performance Overview</h2>
            <p>Current summary of the SACCO's operational and financial records.</p>
        </div>
    </div>

    <div class="reports-summary-grid">
        <?php foreach ($overviewCards as $card): ?>
            <div class="report-summary-card">
                <div class="report-summary-icon">
                    <?= $e($card['icon']) ?>
                </div>

                <div class="report-summary-content">
                    <span><?= $e($card['title']) ?></span>

                    <strong>
                        <?php if ($card['money']): ?>
                            <?= $money($card['value']) ?>
                        <?php else: ?>
                            <?= number_format((float) $card['value']) ?>
                        <?php endif; ?>
                    </strong>

                    <small><?= $e($card['description']) ?></small>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="reports-dashboard-lower">

        <div class="card reports-detail-card">
            <div class="card-header">
                <h2>Membership Summary</h2>
            </div>

            <div class="reports-detail-list">
                <div>
                    <span>Active Members</span>
                    <strong><?= number_format((int) ($overview['members']['active_members'] ?? 0)) ?></strong>
                </div>

                <div>
                    <span>Pending Members</span>
                    <strong><?= number_format((int) ($overview['members']['pending_members'] ?? 0)) ?></strong>
                </div>

                <div>
                    <span>Exited Members</span>
                    <strong><?= number_format((int) ($overview['members']['exited_members'] ?? 0)) ?></strong>
                </div>

                <div>
                    <span>Savings Accounts</span>
                    <strong><?= number_format((int) ($overview['savings']['savings_accounts'] ?? 0)) ?></strong>
                </div>
            </div>
        </div>

        <div class="card reports-detail-card">
            <div class="card-header">
                <h2>Loan Summary</h2>
            </div>

            <div class="reports-detail-list">
                <div>
                    <span>Total Loans</span>
                    <strong><?= number_format((int) ($overview['loans']['total_loans'] ?? 0)) ?></strong>
                </div>

                <div>
                    <span>Active Loans</span>
                    <strong><?= number_format((int) ($overview['loans']['active_loans'] ?? 0)) ?></strong>
                </div>

                <div>
                    <span>Total Repayments</span>
                    <strong><?= $money($overview['transactions']['loan_repayments'] ?? 0) ?></strong>
                </div>

                <div>
                    <span>Total Disbursements</span>
                    <strong><?= $money($overview['transactions']['loan_disbursements'] ?? 0) ?></strong>
                </div>
            </div>
        </div>

    </div>

<?php elseif ($report): ?>

    <!-- PRINT HEADER -->
    <div class="reports-print-header">
        <img src="/assets/images/logo.png" alt="Bumwoni SACCO Logo">

        <div>
            <h2>BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD</h2>
            <p>P.O.BOX 335, MBALE, UGANDA</p>
            <p>Tel: 0775672293 / 0777460983</p>
        </div>
    </div>

    <div class="reports-section-heading">
        <div>
            <h2><?= $e($report['title']) ?></h2>
            <p><?= $e($report['description']) ?></p>
            <small>
                Reporting period:
                <?= $e($fromDate) ?> to <?= $e($toDate) ?>
            </small>
        </div>
    </div>

    <!-- REPORT SUMMARY -->
    <?php if ($summary): ?>
        <div class="reports-summary-grid reports-summary-grid-small">

            <?php foreach ($summary as $label => $value): ?>
                <div class="report-summary-card">
                    <div class="report-summary-content">
                        <span><?= $e($label) ?></span>

                        <strong>
                            <?php if ($isFinancialSummary((string) $label)): ?>
                                <?= $money($value) ?>
                            <?php else: ?>
                                <?= number_format((float) $value) ?>
                            <?php endif; ?>
                        </strong>
                    </div>
                </div>
            <?php endforeach; ?>

        </div>
    <?php endif; ?>

    <!-- TELLER COLLECTION SUMMARY -->
    <?php if ($selectedType === 'cash' && $collectionSummary): ?>

        <div class="reports-section-heading reports-collection-heading">
            <div>
                <h2>Teller Collection Summary</h2>
                <p>
                    Individual cashier collection periods within the shared cash drawer.
                    Confirming a collection period does not close the drawer.
                </p>
            </div>
        </div>

        <div class="reports-summary-grid reports-summary-grid-small">

            <div class="report-summary-card">
                <div class="report-summary-content">
                    <span>Total Collection Batches</span>
                    <strong>
                        <?= number_format((int) ($collectionSummary['total_batches'] ?? 0)) ?>
                    </strong>
                </div>
            </div>

            <div class="report-summary-card">
                <div class="report-summary-content">
                    <span>Open Batches</span>
                    <strong>
                        <?= number_format((int) ($collectionSummary['open_batches'] ?? 0)) ?>
                    </strong>
                </div>
            </div>

            <div class="report-summary-card">
                <div class="report-summary-content">
                    <span>Confirmed Batches</span>
                    <strong>
                        <?= number_format((int) ($collectionSummary['confirmed_batches'] ?? 0)) ?>
                    </strong>
                </div>
            </div>

            <div class="report-summary-card">
                <div class="report-summary-content">
                    <span>Collection Cash Received</span>
                    <strong>
                        <?= $money($collectionSummary['collection_cash_received'] ?? 0) ?>
                    </strong>
                </div>
            </div>

            <div class="report-summary-card">
                <div class="report-summary-content">
                    <span>Collection Cash Paid</span>
                    <strong>
                        <?= $money($collectionSummary['collection_cash_paid'] ?? 0) ?>
                    </strong>
                </div>
            </div>

            <div class="report-summary-card">
                <div class="report-summary-content">
                    <span>Net Collection Cash</span>
                    <strong>
                        <?= $money($collectionSummary['collection_net_cash'] ?? 0) ?>
                    </strong>
                </div>
            </div>

        </div>

    <?php endif; ?>

    <!-- SAVINGS FINANCIAL SUMMARY -->
    <?php if (!empty($report['financial_summary'])): ?>
        <div class="reports-financial-summary">
            <div>
                <span>Total Deposits</span>
                <strong><?= $money($report['financial_summary']['deposits'] ?? 0) ?></strong>
            </div>

            <div>
                <span>Total Withdrawals</span>
                <strong><?= $money($report['financial_summary']['withdrawals'] ?? 0) ?></strong>
            </div>
        </div>
    <?php endif; ?>

    <!-- REPORT TABLE -->
    <div class="card reports-table-card">
        <div class="reports-table-heading no-print">
            <h3>Report Records</h3>
            <span><?= number_format(count($rows)) ?> records displayed</span>
        </div>

        <div class="table-responsive reports-table-wrapper">
            <table class="data-table reports-table">
                <thead>
                    <tr>
                        <?php foreach ($columns as $key => $label): ?>
                            <th><?= $e($label) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="<?= max(1, count($columns)) ?>" class="empty-state">
                                No records found for the selected reporting period.
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <?php foreach ($columns as $key => $label): ?>
                                    <?php $value = $row[$key] ?? ''; ?>

                                    <td>
                                        <?php if ($isMoneyColumn($key)): ?>
                                            <?= $money($value) ?>

                                        <?php elseif ($key === 'interest_rate_monthly'): ?>
                                            <?= $e(number_format((float) $value, 2)) ?>%

                                        <?php elseif (
                                            is_numeric($value) &&
                                            str_contains($key, 'installments')
                                        ): ?>
                                            <?= number_format((int) $value) ?>

                                        <?php else: ?>
                                            <?= $e($value !== '' ? $value : '—') ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="reports-print-footer">
        <p>Generated from Bumwoni SACCO Management System.</p>
        <p>Report period: <?= $e($fromDate) ?> to <?= $e($toDate) ?></p>
    </div>

<?php endif; ?>
