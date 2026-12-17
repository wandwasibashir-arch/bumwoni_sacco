<?php

declare(strict_types=1);

use App\Helpers\Settings;

$e = static fn ($v): string => htmlspecialchars(
    (string) ($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$money = static fn ($v): string => Settings::money(
    (float) ($v ?? 0)
);

$organizationName = Settings::organizationName();
$dateFormat = Settings::dateFormat();

$name = trim(implode(' ', array_filter([
    $loan['first_name'] ?? '',
    $loan['middle_name'] ?? '',
    $loan['last_name'] ?? ''
])));

$projection = $loan['flexible_projection'] ?? null;
$isFlexible = ($loan['repayment_method'] ?? '') === 'FLEXIBLE';

$projectionRows = $projection['rows'] ?? [];

?>

<div class="page-header no-print">
    <div>
        <h1>Loan Statement</h1>
        <p><?= $e($loan['loan_number'] ?? '') ?> · <?= $e($name) ?></p>
    </div>

    <div>
        <button class="btn btn-primary" onclick="window.print()">
            Print Statement
        </button>

        <a class="btn btn-outline" href="/loans/repayments">
            Back
        </a>
    </div>
</div>

<div class="card statement-card" style="padding:20px">

    <div class="statement-heading">
        <h2><?= $e($organizationName) ?></h2>
        <h3>LOAN ACCOUNT STATEMENT</h3>
    </div>

    <div class="statement-meta">

        <div>
            <b>Loan Number:</b>
            <?= $e($loan['loan_number'] ?? '') ?>
        </div>

        <div>
            <b>Borrower:</b>
            <?= $e($name) ?>
        </div>

        <div>
            <b>Borrower Type:</b>
            <?= $e($loan['borrower_type'] ?? '') ?>
        </div>

        <div>
            <b>Product:</b>
            <?= $e($loan['product_name'] ?? '') ?>
        </div>

        <div>
            <b>Interest Rate:</b>
            <?= $e($loan['interest_rate_monthly'] ?? 0) ?>% monthly
        </div>

        <div>
            <b>Repayment Method:</b>
            <?= $e(str_replace('_', ' ', $loan['repayment_method'] ?? '')) ?>
        </div>

        <div>
            <b>Maturity Date:</b>
            <?= !empty($loan['maturity_date'])
                ? $e(date($dateFormat, strtotime($loan['maturity_date'])))
                : 'Not set' ?>
        </div>

        <div>
            <b>Status:</b>
            <?= $e($loan['loan_status'] ?? '') ?>
        </div>

    </div>

    <h3>Current Loan Position</h3>

    <div class="statement-summary">

        <div>
            <small>Principal Outstanding</small>
            <strong><?= $money($loan['outstanding_principal'] ?? 0) ?></strong>
        </div>

        <div>
            <small>Accrued Interest</small>
            <strong><?= $money($loan['accrued_interest'] ?? 0) ?></strong>
        </div>

        <div>
            <small>Total Currently Outstanding</small>
            <strong>
                <?= $money(
                    (float) ($loan['outstanding_principal'] ?? 0)
                    + (float) ($loan['accrued_interest'] ?? 0)
                ) ?>
            </strong>
        </div>

    </div>

    <?php if ($isFlexible): ?>

        <div class="flexible-projection">

            <h3>Flexible Repayment Projection</h3>

            <p class="projection-description">
                This loan allows flexible principal repayments.
                Monthly interest is calculated on the outstanding principal.
                The borrower may reduce principal at any time, with the
                remaining principal due by the maturity date.
            </p>

            <?php if ($projection !== null): ?>

                <div class="projection-summary">

                    <div>
                        <small>Estimated Monthly Interest</small>
                        <strong>
                            <?= $money($projection['current_monthly_interest'] ?? 0) ?>
                        </strong>
                    </div>

                    <div>
                        <small>Projected Future Interest</small>
                        <strong>
                            <?= $money($projection['projected_future_interest'] ?? 0) ?>
                        </strong>
                    </div>

                    <div>
                        <small>Estimated Total Repayment</small>
                        <strong class="projection-total">
                            <?= $money($projection['estimated_total_repayment'] ?? 0) ?>
                        </strong>
                    </div>

                </div>

                <div class="projection-note">
                    <strong>Important:</strong>
                    These figures are estimates, not fixed repayment
                    obligations. They assume no further principal repayments
                    before maturity. Actual future interest will reduce when
                    the borrower repays principal.
                </div>

                <h4>Monthly Interest Projection</h4>

                <div class="table-responsive">

                    <table class="table">
                        <thead>
                            <tr>
                                <th>Due Date</th>
                                <th>Projected Principal</th>
                                <th>Estimated Interest</th>
                                <th>Projection Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($projectionRows)): ?>

                                <tr>
                                    <td colspan="4" class="text-center">
                                        No future interest periods are available.
                                        Check the loan maturity date and
                                        disbursement interest dates.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($projectionRows as $row): ?>

                                    <tr>
                                        <td>
                                            <?= $e(
                                                date(
                                                    $dateFormat,
                                                    strtotime($row['due_date'])
                                                )
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= $money($row['estimated_principal'] ?? 0) ?>
                                        </td>

                                        <td>
                                            <?= $money($row['estimated_interest'] ?? 0) ?>
                                        </td>

                                        <td>
                                            <?= $e(
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $row['status'] ?? 'PROJECTED'
                                                )
                                            ) ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>

                <p class="projection-footnote">
                    Projection date:
                    <?= $e(
                        !empty($projection['projection_date'])
                            ? date($dateFormat, strtotime($projection['projection_date']))
                            : date($dateFormat)
                    ) ?>
                </p>

            <?php else: ?>

                <div class="projection-note">
                    The flexible repayment projection has not been loaded.
                    Please ensure the LoanRepaymentService is updated to
                    calculate and attach flexible_projection to the loan.
                </div>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <h3>Repayment Allocation History</h3>

    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>Date</th>
                    <th>Transaction Reference</th>
                    <th>Payment Method</th>
                    <th>Allocation</th>
                    <th>Amount</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($loan['statement_lines'])): ?>

                    <tr>
                        <td colspan="5" class="text-center">
                            No posted repayments found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($loan['statement_lines'] as $line): ?>

                        <tr>
                            <td>
                                <?= $e(
                                    date(
                                        $dateFormat,
                                        strtotime($line['transaction_date'])
                                    )
                                ) ?>
                            </td>

                            <td>
                                <?= $e($line['transaction_reference']) ?>
                            </td>

                            <td>
                                <?= $e(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $line['payment_method']
                                    )
                                ) ?>
                            </td>

                            <td>
                                <?= $e(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $line['allocation_type']
                                    )
                                ) ?>
                            </td>

                            <td>
                                <?= $money($line['allocated_amount']) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <p class="statement-foot">
        Printed on <?= date($dateFormat . ' H:i') ?> ·
        This statement reflects posted transactions and clearly labelled
        repayment estimates.
    </p>

</div>

<style>

.statement-heading {
    text-align: center;
    margin-bottom: 25px;
}

.statement-heading h2 {
    font-size: 19px;
    margin-bottom: 5px;
}

.statement-heading h3 {
    font-size: 15px;
    margin-top: 5px;
}

.statement-meta {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin: 20px 0;
    padding: 15px;
    background: #f8fafc;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
}

.statement-summary,
.projection-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin: 15px 0 25px;
}

.statement-summary div,
.projection-summary div {
    padding: 15px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #fff;
}

.statement-summary small,
.statement-summary strong,
.projection-summary small,
.projection-summary strong {
    display: block;
}

.statement-summary small,
.projection-summary small {
    color: #64748b;
    margin-bottom: 8px;
}

.statement-summary strong,
.projection-summary strong {
    font-size: 17px;
    color: #0054A6;
}

.projection-total {
    color: #009639 !important;
}

.flexible-projection {
    margin: 30px 0;
    padding: 20px;
    border: 1px solid #dbe4ee;
    border-radius: 10px;
}

.flexible-projection h3 {
    margin-top: 0;
}

.projection-description {
    color: #475569;
    line-height: 1.7;
}

.projection-note {
    background: #fff8e1;
    border-left: 4px solid #FFD100;
    padding: 13px;
    margin: 15px 0 20px;
    color: #624d00;
    line-height: 1.6;
}

.projection-footnote {
    font-size: 12px;
    color: #64748b;
    margin-top: 12px;
}

.statement-foot {
    text-align: center;
    margin-top: 25px;
    font-size: 11px;
    color: #64748b;
}

@media (max-width: 700px) {
    .statement-summary,
    .projection-summary {
        grid-template-columns: 1fr;
    }

    .statement-meta {
        grid-template-columns: 1fr;
    }
}

@media print {

    @page {
        size: A4 portrait;
        margin: 12mm;
    }

    .no-print,
    .app-sidebar,
    .sidebar,
    .app-header,
    .app-footer {
        display: none !important;
    }

    .app-container,
    .main-area,
    .page-content {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .statement-card {
        border: 0 !important;
        box-shadow: none !important;
    }

    .statement-heading {
        text-align: center;
    }

    .statement-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }

    .statement-summary,
    .projection-summary {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
    }

    .flexible-projection {
        break-inside: avoid;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
    }

    .table th,
    .table td {
        border: 1px solid #bbb;
        padding: 7px;
        font-size: 10px;
    }

    .statement-foot {
        text-align: center;
        margin-top: 25px;
        font-size: 11px;
    }

}

</style>
