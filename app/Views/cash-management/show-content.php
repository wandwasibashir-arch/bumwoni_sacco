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

$session = is_array($session ?? null) ? $session : [];

$batches = is_array($session['batches'] ?? null)
    ? $session['batches']
    : [];

$movements = is_array($session['movements'] ?? null)
    ? $session['movements']
    : [];

$sessionId = (int) ($session['cash_session_id'] ?? 0);
$drawerStatus = strtoupper((string) ($session['status'] ?? ''));

/*
|--------------------------------------------------------------------------
| CONFIRMATION PERMISSION
|--------------------------------------------------------------------------
| System Administrators automatically have full access.
| Other users require cash_collections.confirm.
| The controller must also enforce this permission on POST.
*/

$canConfirm = (bool) ($canConfirm ?? false);

if (!$canConfirm) {
    $currentUserId = (int) \App\Helpers\Session::get('user_id');

    if ($currentUserId > 0) {
        $permissionService = new \App\Services\PermissionService();

        $canConfirm =
            $permissionService->userHasRole(
                $currentUserId,
                'System Administrator'
            )
            ||
            $permissionService->userHasPermission(
                $currentUserId,
                'cash_collections.confirm'
            );
    }
}

$totalBatches = count($batches);

$openBatches = count(array_filter(
    $batches,
    static fn ($batch): bool =>
        strtoupper((string) ($batch['status'] ?? '')) === 'OPEN'
));

$confirmedBatches = count(array_filter(
    $batches,
    static fn ($batch): bool =>
        strtoupper((string) ($batch['status'] ?? '')) === 'CONFIRMED'
));

?>

<style>
/* =========================================================
   BUMWONI SACCO - SHARED CASH DRAWER DETAILS
   Scoped to this page only.
   ========================================================= */

.bumwoni-cash-session {
    width: 100%;
    color: #172033;
    padding-bottom: 30px;
}

.bumwoni-cash-session *,
.bumwoni-cash-session *::before,
.bumwoni-cash-session *::after {
    box-sizing: border-box;
}

/* PAGE HEADER */

.bumwoni-cash-session .cash-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 18px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}

.bumwoni-cash-session .cash-heading {
    display: flex;
    align-items: flex-start;
    gap: 15px;
}

.bumwoni-cash-session .cash-heading-icon {
    width: 48px;
    height: 48px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: #eaf2fb;
    color: #0054A6;
    font-size: 22px;
    font-weight: 800;
}

.bumwoni-cash-session .cash-heading h1 {
    font-size: 25px;
    font-weight: 800;
    color: #111827;
    margin: 0 0 6px;
    letter-spacing: -.5px;
}

.bumwoni-cash-session .cash-heading p {
    margin: 0;
    color: #64748b;
    font-size: 13px;
}

.bumwoni-cash-session .cash-back-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 17px;
    min-height: 42px;
    border: 1px solid #dbe3ed;
    border-radius: 9px;
    color: #334155;
    background: #ffffff;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: .2s ease;
}

.bumwoni-cash-session .cash-back-button:hover {
    background: #f1f6fc;
    border-color: #0054A6;
    color: #0054A6;
}

/* DRAWER STATUS */

.bumwoni-cash-session .cash-status-banner {
    display: flex;
    align-items: flex-start;
    gap: 13px;
    padding: 17px 19px;
    border-radius: 11px;
    margin-bottom: 22px;
    border: 1px solid;
}

.bumwoni-cash-session .cash-status-banner.open {
    background: #f0fdf4;
    border-color: #bbf7d0;
}

.bumwoni-cash-session .cash-status-banner.closed {
    background: #fff7ed;
    border-color: #fed7aa;
}

.bumwoni-cash-session .cash-status-symbol {
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    flex-shrink: 0;
    font-weight: 800;
    font-size: 15px;
}

.bumwoni-cash-session .open .cash-status-symbol {
    background: #dcfce7;
    color: #15803d;
}

.bumwoni-cash-session .closed .cash-status-symbol {
    background: #ffedd5;
    color: #c2410c;
}

.bumwoni-cash-session .cash-status-banner strong {
    display: block;
    font-size: 13px;
    margin-bottom: 4px;
}

.bumwoni-cash-session .cash-status-banner p {
    margin: 0;
    font-size: 12px;
    line-height: 1.6;
    color: #64748b;
}

/* FINANCIAL SUMMARY */

.bumwoni-cash-session .cash-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 23px;
}

.bumwoni-cash-session .cash-stat-card {
    position: relative;
    background: #ffffff;
    border: 1px solid #e5eaf0;
    border-radius: 13px;
    padding: 20px;
    min-width: 0;
    box-shadow: 0 3px 12px rgba(15, 23, 42, .035);
    overflow: hidden;
}

.bumwoni-cash-session .cash-stat-card::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: #0054A6;
}

.bumwoni-cash-session .cash-stat-card.received::before {
    background: #009639;
}

.bumwoni-cash-session .cash-stat-card.paid::before {
    background: #E6007E;
}

.bumwoni-cash-session .cash-stat-card.balance::before {
    background: #FFD100;
}

.bumwoni-cash-session .cash-stat-label {
    display: block;
    color: #64748b;
    font-size: 11px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: .045em;
    margin-bottom: 12px;
}

.bumwoni-cash-session .cash-stat-value {
    display: block;
    color: #172033;
    font-size: clamp(17px, 1.6vw, 23px);
    font-weight: 800;
    line-height: 1.35;
    overflow-wrap: anywhere;
}

.bumwoni-cash-session .cash-stat-card.balance .cash-stat-value {
    color: #0054A6;
}

/* SECTION CARDS */

.bumwoni-cash-session .cash-panel {
    background: #ffffff;
    border: 1px solid #e5eaf0;
    border-radius: 13px;
    margin-bottom: 23px;
    box-shadow: 0 3px 12px rgba(15, 23, 42, .035);
    overflow: hidden;
}

.bumwoni-cash-session .cash-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 20px 22px;
    border-bottom: 1px solid #edf0f4;
    flex-wrap: wrap;
}

.bumwoni-cash-session .cash-panel-title {
    margin: 0 0 5px;
    color: #172033;
    font-size: 16px;
    font-weight: 800;
}

.bumwoni-cash-session .cash-panel-description {
    color: #64748b;
    font-size: 12px;
    margin: 0;
    line-height: 1.6;
}

.bumwoni-cash-session .cash-panel-body {
    padding: 21px 22px;
}

/* DRAWER INFORMATION */

.bumwoni-cash-session .cash-drawer-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
}

.bumwoni-cash-session .cash-info-item {
    min-width: 0;
    padding: 14px;
    border: 1px solid #edf0f4;
    border-radius: 9px;
    background: #fafcff;
}

.bumwoni-cash-session .cash-info-label {
    display: block;
    color: #8491a3;
    font-size: 10px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: .05em;
    margin-bottom: 8px;
}

.bumwoni-cash-session .cash-info-value {
    display: block;
    color: #263449;
    font-size: 13px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

/* BADGES */

.bumwoni-cash-session .cash-badge {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    padding: 6px 11px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .025em;
    white-space: nowrap;
}

.bumwoni-cash-session .cash-badge-open {
    color: #047857;
    background: #dcfce7;
}

.bumwoni-cash-session .cash-badge-confirmed {
    color: #1d4ed8;
    background: #dbeafe;
}

.bumwoni-cash-session .cash-badge-in {
    color: #047857;
    background: #dcfce7;
}

.bumwoni-cash-session .cash-badge-out {
    color: #be123c;
    background: #ffe4e6;
}

.bumwoni-cash-session .cash-badge-neutral {
    color: #475569;
    background: #e2e8f0;
}

/* BATCH SUMMARY */

.bumwoni-cash-session .cash-batch-summary {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.bumwoni-cash-session .cash-summary-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 11px;
    background: #f1f5f9;
    border-radius: 7px;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
}

.bumwoni-cash-session .cash-summary-pill strong {
    color: #172033;
}

/* TABLES */

.bumwoni-cash-session .cash-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.bumwoni-cash-session .cash-data-table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
    margin: 0;
}

.bumwoni-cash-session .cash-data-table thead th {
    padding: 14px 13px;
    background: #f5f8fc;
    border-bottom: 1px solid #e4eaf1;
    color: #64748b;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .045em;
    white-space: nowrap;
    text-align: left;
}

.bumwoni-cash-session .cash-data-table tbody td {
    padding: 14px 13px;
    border-bottom: 1px solid #edf0f4;
    color: #475569;
    font-size: 12px;
    vertical-align: middle;
}

.bumwoni-cash-session .cash-data-table tbody tr:last-child td {
    border-bottom: 0;
}

.bumwoni-cash-session .cash-data-table tbody tr:hover {
    background: #f8fbff;
}

.bumwoni-cash-session .cash-table-primary {
    display: block;
    color: #172033;
    font-size: 12px;
    font-weight: 750;
}

.bumwoni-cash-session .cash-table-secondary {
    display: block;
    color: #94a3b8;
    font-size: 10px;
    margin-top: 4px;
}

.bumwoni-cash-session .cash-money-in {
    color: #047857 !important;
    font-weight: 750;
    white-space: nowrap;
}

.bumwoni-cash-session .cash-money-out {
    color: #be123c !important;
    font-weight: 750;
    white-space: nowrap;
}

.bumwoni-cash-session .cash-money-net {
    color: #0054A6 !important;
    font-weight: 800;
    white-space: nowrap;
}

/* CONFIRMATION FORM */

.bumwoni-cash-session .cash-confirm-form {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 155px;
}

.bumwoni-cash-session .cash-confirm-form input {
    width: 100%;
    min-width: 130px;
    padding: 8px 10px;
    border: 1px solid #dbe3ed;
    border-radius: 7px;
    outline: none;
    font-size: 11px;
    background: #ffffff;
}

.bumwoni-cash-session .cash-confirm-form input:focus {
    border-color: #0054A6;
    box-shadow: 0 0 0 3px rgba(0, 84, 166, .09);
}

.bumwoni-cash-session .cash-confirm-button {
    width: 100%;
    padding: 9px 11px;
    border: 0;
    border-radius: 7px;
    background: #0054A6;
    color: #ffffff;
    font-size: 11px;
    font-weight: 750;
    cursor: pointer;
    transition: .2s ease;
}

.bumwoni-cash-session .cash-confirm-button:hover {
    background: #003e7d;
}

.bumwoni-cash-session .cash-completed-text {
    color: #047857;
    font-size: 11px;
    font-weight: 750;
}

.bumwoni-cash-session .cash-muted-text {
    color: #94a3b8;
    font-size: 11px;
}

/* EMPTY STATES */

.bumwoni-cash-session .cash-empty-state {
    text-align: center;
    padding: 36px 20px !important;
    color: #94a3b8 !important;
    font-size: 12px !important;
}

.bumwoni-cash-session .cash-empty-symbol {
    display: block;
    font-size: 25px;
    margin-bottom: 9px;
    color: #cbd5e1;
}

/* RESPONSIVE */

@media (max-width: 1100px) {
    .bumwoni-cash-session .cash-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .bumwoni-cash-session .cash-drawer-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .bumwoni-cash-session .cash-page-header {
        align-items: stretch;
        flex-direction: column;
    }

    .bumwoni-cash-session .cash-heading h1 {
        font-size: 21px;
    }

    .bumwoni-cash-session .cash-back-button {
        width: 100%;
    }

    .bumwoni-cash-session .cash-stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .bumwoni-cash-session .cash-stat-card {
        padding: 15px 12px;
    }

    .bumwoni-cash-session .cash-stat-label {
        font-size: 9px;
    }

    .bumwoni-cash-session .cash-stat-value {
        font-size: 15px;
    }

    .bumwoni-cash-session .cash-drawer-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .bumwoni-cash-session .cash-info-item {
        padding: 11px;
    }

    .bumwoni-cash-session .cash-panel-header {
        padding: 16px;
    }

    .bumwoni-cash-session .cash-panel-body {
        padding: 15px;
    }

    .bumwoni-cash-session .cash-status-banner {
        padding: 14px;
    }
}

@media (max-width: 380px) {
    .bumwoni-cash-session .cash-stats-grid,
    .bumwoni-cash-session .cash-drawer-grid {
        grid-template-columns: 1fr;
    }
}

@media print {
    .bumwoni-cash-session .no-print,
    .bumwoni-cash-session .cash-confirm-form {
        display: none !important;
    }

    .bumwoni-cash-session .cash-panel,
    .bumwoni-cash-session .cash-stat-card {
        box-shadow: none;
        break-inside: avoid;
    }

    .bumwoni-cash-session .cash-table-wrapper {
        overflow: visible;
    }

    .bumwoni-cash-session .cash-data-table {
        min-width: 0;
    }
}
</style>

<div class="bumwoni-cash-session">

    <!-- PAGE HEADER -->
    <div class="cash-page-header no-print">

        <div class="cash-heading">
            <div class="cash-heading-icon">₮</div>

            <div>
                <h1>Shared Cash Drawer</h1>

                <p>
                    Drawer #<?= $sessionId ?>
                    &nbsp;·&nbsp;
                    <?= $e($session['account_name'] ?? 'Cash Account') ?>
                </p>
            </div>
        </div>

        <a href="/cash-management" class="cash-back-button">
            <span>←</span>
            Back to Cash Management
        </a>

    </div>

    <!-- DRAWER STATUS -->
    <?php if ($drawerStatus === 'OPEN'): ?>

        <div class="cash-status-banner open">
            <div class="cash-status-symbol">✓</div>

            <div>
                <strong>Shared drawer is OPEN</strong>

                <p>
                    This drawer is available to authorized cashiers.
                    Teller confirmations close individual collection periods,
                    not the shared physical cash drawer.
                </p>
            </div>
        </div>

    <?php else: ?>

        <div class="cash-status-banner closed">
            <div class="cash-status-symbol">!</div>

            <div>
                <strong>Drawer is not currently open</strong>

                <p>
                    New cash transactions cannot be posted to this drawer.
                </p>
            </div>
        </div>

    <?php endif; ?>

    <!-- FINANCIAL SUMMARY -->
    <div class="cash-stats-grid">

        <div class="cash-stat-card">
            <span class="cash-stat-label">Opening Float</span>

            <span class="cash-stat-value">
                <?= $money($session['opening_balance'] ?? 0) ?>
            </span>
        </div>

        <div class="cash-stat-card received">
            <span class="cash-stat-label">Total Cash Received</span>

            <span class="cash-stat-value">
                <?= $money($session['total_cash_received'] ?? 0) ?>
            </span>
        </div>

        <div class="cash-stat-card paid">
            <span class="cash-stat-label">Total Cash Paid</span>

            <span class="cash-stat-value">
                <?= $money($session['total_cash_paid'] ?? 0) ?>
            </span>
        </div>

        <div class="cash-stat-card balance">
            <span class="cash-stat-label">Expected Drawer Balance</span>

            <span class="cash-stat-value">
                <?= $money($session['expected_balance'] ?? 0) ?>
            </span>
        </div>

    </div>

    <!-- DRAWER INFORMATION -->
    <section class="cash-panel">

        <div class="cash-panel-header">

            <div>
                <h2 class="cash-panel-title">Drawer Information</h2>

                <p class="cash-panel-description">
                    Details of the shared physical cash drawer.
                </p>
            </div>

            <span class="cash-badge <?= $drawerStatus === 'OPEN' ? 'cash-badge-open' : 'cash-badge-neutral' ?>">
                <?= $e($drawerStatus) ?>
            </span>

        </div>

        <div class="cash-panel-body">

            <div class="cash-drawer-grid">

                <div class="cash-info-item">
                    <span class="cash-info-label">Cash Account</span>

                    <strong class="cash-info-value">
                        <?= $e($session['account_name'] ?? '—') ?>
                    </strong>
                </div>

                <div class="cash-info-item">
                    <span class="cash-info-label">Opened By</span>

                    <strong class="cash-info-value">
                        <?= $e($session['opened_by'] ?? '—') ?>
                    </strong>
                </div>

                <div class="cash-info-item">
                    <span class="cash-info-label">Opened At</span>

                    <strong class="cash-info-value">
                        <?= $e($session['opened_at'] ?? '—') ?>
                    </strong>
                </div>

                <div class="cash-info-item">
                    <span class="cash-info-label">Drawer ID</span>

                    <strong class="cash-info-value">
                        #<?= $sessionId ?>
                    </strong>
                </div>

            </div>

        </div>

    </section>

    <!-- TELLER COLLECTION BATCHES -->
    <section class="cash-panel">

        <div class="cash-panel-header">

            <div>
                <h2 class="cash-panel-title">Teller Collection Batches</h2>

                <p class="cash-panel-description">
                    Each teller's collections are confirmed independently.
                    Previous collection periods remain available for audit.
                </p>
            </div>

            <div class="cash-batch-summary">

                <span class="cash-summary-pill">
                    Total: <strong><?= $totalBatches ?></strong>
                </span>

                <span class="cash-summary-pill">
                    Awaiting: <strong><?= $openBatches ?></strong>
                </span>

                <span class="cash-summary-pill">
                    Confirmed: <strong><?= $confirmedBatches ?></strong>
                </span>

            </div>

        </div>

        <div class="cash-table-wrapper">

            <table class="cash-data-table">

                <thead>
                    <tr>
                        <th>Teller</th>
                        <th>Period</th>
                        <th>Opened At</th>
                        <th>Cash Received</th>
                        <th>Cash Paid</th>
                        <th>Net Cash</th>
                        <th>Status</th>
                        <th>Confirmed By</th>
                        <th>Confirmed At</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!$batches): ?>

                        <tr>
                            <td colspan="10" class="cash-empty-state">
                                <span class="cash-empty-symbol">▤</span>

                                No teller collections have been recorded yet.

                                <br>

                                A collection period is created automatically
                                when a teller processes their first cash transaction.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($batches as $batch): ?>

                            <?php
                            $batchStatus = strtoupper(
                                (string) ($batch['status'] ?? '')
                            );

                            $batchId = (int) (
                                $batch['collection_batch_id'] ?? 0
                            );
                            ?>

                            <tr>

                                <td>
                                    <span class="cash-table-primary">
                                        <?= $e($batch['cashier_name'] ?? 'Unknown Teller') ?>
                                    </span>

                                    <span class="cash-table-secondary">
                                        Cashier
                                    </span>
                                </td>

                                <td>
                                    <span class="cash-table-primary">
                                        #<?= (int) ($batch['period_number'] ?? 0) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= $e($batch['opened_at'] ?? '—') ?>
                                </td>

                                <td class="cash-money-in">
                                    <?= $money($batch['total_cash_received'] ?? 0) ?>
                                </td>

                                <td class="cash-money-out">
                                    <?= $money($batch['total_cash_paid'] ?? 0) ?>
                                </td>

                                <td class="cash-money-net">
                                    <?= $money($batch['net_cash'] ?? 0) ?>
                                </td>

                                <td>

                                    <?php if ($batchStatus === 'OPEN'): ?>

                                        <span class="cash-badge cash-badge-open">
                                            AWAITING CONFIRMATION
                                        </span>

                                    <?php else: ?>

                                        <span class="cash-badge cash-badge-confirmed">
                                            CONFIRMED
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= $e($batch['confirmed_by_name'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= $e($batch['confirmed_at'] ?? '—') ?>
                                </td>

                                <td>

                                    <?php if ($batchStatus === 'OPEN' && $canConfirm && $batchId > 0): ?>

                                        <form
                                            method="POST"
                                            action="/cash-management/collections/<?= $batchId ?>/confirm"
                                            class="cash-confirm-form"
                                            onsubmit="return confirm('Confirm this teller collection period? This action cannot be reversed.');"
                                        >

                                            <?= \App\Helpers\Csrf::field() ?>

                                            <input
                                                type="text"
                                                name="confirmation_notes"
                                                placeholder="Optional note"
                                                maxlength="500"
                                            >

                                            <button
                                                type="submit"
                                                class="cash-confirm-button"
                                            >
                                                Confirm Collection
                                            </button>

                                        </form>

                                    <?php elseif ($batchStatus === 'CONFIRMED'): ?>

                                        <span class="cash-completed-text">
                                            ✓ Completed
                                        </span>

                                    <?php elseif ($batchStatus === 'OPEN'): ?>

                                        <span class="cash-muted-text">
                                            Not authorized
                                        </span>

                                    <?php else: ?>

                                        <span class="cash-muted-text">—</span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- CASH MOVEMENT REGISTER -->
    <section class="cash-panel">

        <div class="cash-panel-header">

            <div>
                <h2 class="cash-panel-title">Cash Movement Register</h2>

                <p class="cash-panel-description">
                    Complete record of physical cash movements recorded against this drawer.
                </p>
            </div>

            <span class="cash-badge cash-badge-neutral">
                <?= count($movements) ?> RECORDS
            </span>

        </div>

        <div class="cash-table-wrapper">

            <table class="cash-data-table">

                <thead>
                    <tr>
                        <th>Date / Time</th>
                        <th>Transaction Reference</th>
                        <th>Movement</th>
                        <th>Description</th>
                        <th>Processed By</th>
                        <th>Collection Period</th>
                        <th>Amount</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!$movements): ?>

                        <tr>
                            <td colspan="7" class="cash-empty-state">
                                <span class="cash-empty-symbol">↔</span>

                                No cash movements have been recorded.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($movements as $movement): ?>

                            <?php
                            $type = strtoupper(
                                (string) ($movement['movement_type'] ?? '')
                            );

                            $isIn = in_array(
                                $type,
                                ['CASH_IN', 'OPENING_FLOAT'],
                                true
                            );
                            ?>

                            <tr>

                                <td>
                                    <span class="cash-table-primary">
                                        <?= $e($movement['created_at'] ?? '—') ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="cash-table-primary">
                                        <?= $e($movement['transaction_reference'] ?? '—') ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if ($isIn): ?>

                                        <span class="cash-badge cash-badge-in">
                                            <?= $e($type) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="cash-badge cash-badge-out">
                                            <?= $e($type) ?>
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= $e($movement['description'] ?? '—') ?>
                                </td>

                                <td>
                                    <span class="cash-table-primary">
                                        <?= $e($movement['cashier_name'] ?? 'Historical / Unattributed') ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if (!empty($movement['collection_period'])): ?>

                                        <span class="cash-table-primary">
                                            Period #<?= (int) $movement['collection_period'] ?>
                                        </span>

                                        <span class="cash-table-secondary">
                                            <?= $e($movement['collection_status'] ?? '') ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="cash-muted-text">—</span>

                                    <?php endif; ?>

                                </td>

                                <td class="<?= $isIn ? 'cash-money-in' : 'cash-money-out' ?>">
                                    <?= $money($movement['amount'] ?? 0) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>
