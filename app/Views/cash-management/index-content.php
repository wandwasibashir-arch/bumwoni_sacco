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

$activeSession = is_array($myOpenSession ?? null)
    ? $myOpenSession
    : null;

$selectedStatus = strtoupper((string) ($selectedStatus ?? ''));

$sessions = is_array($sessions ?? null) ? $sessions : [];

$activeSessionId = (int) ($activeSession['cash_session_id'] ?? 0);

$totalSessions = count($sessions);

$openSessions = count(array_filter(
    $sessions,
    static fn ($row): bool =>
        strtoupper((string) ($row['status'] ?? '')) === 'OPEN'
));

$closedSessions = count(array_filter(
    $sessions,
    static fn ($row): bool =>
        strtoupper((string) ($row['status'] ?? '')) === 'CLOSED'
));

$reconciledSessions = count(array_filter(
    $sessions,
    static fn ($row): bool =>
        strtoupper((string) ($row['status'] ?? '')) === 'RECONCILED'
));

?>

<style>
/* =========================================================
   BUMWONI SACCO - CASH MANAGEMENT
   Scoped styling. Does not depend on global card/table CSS.
   ========================================================= */

.bumwoni-cash-management,
.bumwoni-cash-management * {
    box-sizing: border-box;
}

.bumwoni-cash-management {
    width: 100%;
    color: #172033;
    padding-bottom: 30px;
}

/* HEADER */

.bumwoni-cash-management .cm-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 18px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}

.bumwoni-cash-management .cm-heading {
    display: flex;
    align-items: center;
    gap: 15px;
}

.bumwoni-cash-management .cm-heading-icon {
    width: 49px;
    height: 49px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eaf2fb;
    color: #0054A6;
    border-radius: 13px;
    font-size: 22px;
    flex-shrink: 0;
}

.bumwoni-cash-management .cm-heading h1 {
    font-size: 25px;
    font-weight: 800;
    color: #111827;
    margin: 0 0 6px;
    letter-spacing: -.5px;
}

.bumwoni-cash-management .cm-heading p {
    color: #64748b;
    font-size: 13px;
    margin: 0;
}

.bumwoni-cash-management .cm-open-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 12px 19px;
    min-height: 44px;
    border: 0;
    border-radius: 9px;
    background: #0054A6;
    color: #ffffff;
    text-decoration: none;
    font-size: 12px;
    font-weight: 750;
    box-shadow: 0 4px 10px rgba(0, 84, 166, .14);
    transition: .2s ease;
}

.bumwoni-cash-management .cm-open-button:hover {
    background: #003e7d;
    color: #ffffff;
    transform: translateY(-1px);
}

/* STATUS BANNERS */

.bumwoni-cash-management .cm-status-banner {
    display: flex;
    align-items: flex-start;
    gap: 13px;
    padding: 17px 19px;
    border: 1px solid;
    border-radius: 11px;
    margin-bottom: 22px;
}

.bumwoni-cash-management .cm-status-banner.active {
    background: #f0fdf4;
    border-color: #bbf7d0;
}

.bumwoni-cash-management .cm-status-banner.inactive {
    background: #fff7ed;
    border-color: #fed7aa;
}

.bumwoni-cash-management .cm-status-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 31px;
    height: 31px;
    border-radius: 50%;
    flex-shrink: 0;
    font-weight: 800;
}

.bumwoni-cash-management .active .cm-status-icon {
    background: #dcfce7;
    color: #15803d;
}

.bumwoni-cash-management .inactive .cm-status-icon {
    background: #ffedd5;
    color: #c2410c;
}

.bumwoni-cash-management .cm-status-banner strong {
    display: block;
    font-size: 13px;
    margin-bottom: 4px;
    color: #172033;
}

.bumwoni-cash-management .cm-status-banner p {
    margin: 0;
    font-size: 12px;
    color: #64748b;
    line-height: 1.6;
}

/* ACTIVE DRAWER SUMMARY */

.bumwoni-cash-management .cm-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 22px;
}

.bumwoni-cash-management .cm-stat-card {
    position: relative;
    padding: 20px;
    background: #ffffff;
    border: 1px solid #e5eaf0;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(15, 23, 42, .035);
    min-width: 0;
    overflow: hidden;
}

.bumwoni-cash-management .cm-stat-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    bottom: 0;
    width: 4px;
    background: #0054A6;
}

.bumwoni-cash-management .cm-stat-card.balance::before {
    background: #009639;
}

.bumwoni-cash-management .cm-stat-card.drawer::before {
    background: #E6007E;
}

.bumwoni-cash-management .cm-stat-card.opener::before {
    background: #FFD100;
}

.bumwoni-cash-management .cm-stat-label {
    display: block;
    margin-bottom: 11px;
    color: #64748b;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .045em;
}

.bumwoni-cash-management .cm-stat-value {
    display: block;
    color: #172033;
    font-size: clamp(16px, 1.5vw, 22px);
    line-height: 1.4;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.bumwoni-cash-management .cm-stat-card.balance .cm-stat-value {
    color: #047857;
}

.bumwoni-cash-management .cm-stat-meta {
    display: block;
    margin-top: 7px;
    color: #94a3b8;
    font-size: 10px;
}

/* ACTIVE DRAWER PANEL */

.bumwoni-cash-management .cm-drawer-panel {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 19px 21px;
    margin-bottom: 23px;
    background: #ffffff;
    border: 1px solid #e5eaf0;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(15, 23, 42, .035);
    flex-wrap: wrap;
}

.bumwoni-cash-management .cm-drawer-panel h2 {
    margin: 0 0 6px;
    font-size: 15px;
    font-weight: 800;
    color: #172033;
}

.bumwoni-cash-management .cm-drawer-panel p {
    margin: 0;
    color: #64748b;
    font-size: 12px;
    line-height: 1.6;
}

.bumwoni-cash-management .cm-view-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 15px;
    background: #ffffff;
    border: 1px solid #0054A6;
    border-radius: 8px;
    color: #0054A6;
    text-decoration: none;
    font-size: 11px;
    font-weight: 750;
    white-space: nowrap;
    transition: .2s ease;
}

.bumwoni-cash-management .cm-view-button:hover {
    background: #0054A6;
    color: #ffffff;
}

/* SESSION HISTORY PANEL */

.bumwoni-cash-management .cm-panel {
    background: #ffffff;
    border: 1px solid #e5eaf0;
    border-radius: 13px;
    overflow: hidden;
    box-shadow: 0 3px 12px rgba(15, 23, 42, .035);
}

.bumwoni-cash-management .cm-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 18px;
    padding: 20px 22px;
    border-bottom: 1px solid #edf0f4;
    flex-wrap: wrap;
}

.bumwoni-cash-management .cm-panel-header h2 {
    color: #172033;
    font-size: 16px;
    font-weight: 800;
    margin: 0 0 5px;
}

.bumwoni-cash-management .cm-panel-header p {
    color: #64748b;
    font-size: 12px;
    margin: 0;
    line-height: 1.5;
}

/* FILTER */

.bumwoni-cash-management .cm-filter-form {
    display: flex;
    align-items: center;
    gap: 9px;
}

.bumwoni-cash-management .cm-filter-form select {
    min-width: 145px;
    height: 38px;
    padding: 0 11px;
    border: 1px solid #dbe3ed;
    border-radius: 7px;
    background: #ffffff;
    color: #334155;
    outline: none;
    font-size: 11px;
}

.bumwoni-cash-management .cm-filter-form select:focus {
    border-color: #0054A6;
    box-shadow: 0 0 0 3px rgba(0, 84, 166, .08);
}

.bumwoni-cash-management .cm-filter-button {
    height: 38px;
    padding: 0 16px;
    background: #0054A6;
    border: 0;
    border-radius: 7px;
    color: #ffffff;
    font-size: 11px;
    font-weight: 750;
    cursor: pointer;
}

.bumwoni-cash-management .cm-filter-button:hover {
    background: #003e7d;
}

/* TABLE */

.bumwoni-cash-management .cm-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.bumwoni-cash-management .cm-table {
    width: 100%;
    min-width: 1150px;
    border-collapse: collapse;
    margin: 0;
}

.bumwoni-cash-management .cm-table thead th {
    padding: 14px 13px;
    background: #f5f8fc;
    color: #64748b;
    border-bottom: 1px solid #e4eaf1;
    font-size: 10px;
    font-weight: 800;
    text-align: left;
    text-transform: uppercase;
    letter-spacing: .04em;
    white-space: nowrap;
}

.bumwoni-cash-management .cm-table tbody td {
    padding: 14px 13px;
    border-bottom: 1px solid #edf0f4;
    color: #475569;
    font-size: 11px;
    vertical-align: middle;
    white-space: nowrap;
}

.bumwoni-cash-management .cm-table tbody tr:last-child td {
    border-bottom: 0;
}

.bumwoni-cash-management .cm-table tbody tr:hover {
    background: #f8fbff;
}

.bumwoni-cash-management .cm-table-primary {
    display: block;
    color: #172033;
    font-weight: 750;
    font-size: 11px;
}

.bumwoni-cash-management .cm-table-secondary {
    display: block;
    color: #94a3b8;
    font-size: 10px;
    margin-top: 4px;
}

.bumwoni-cash-management .cm-table-balance {
    color: #0054A6 !important;
    font-weight: 800 !important;
}

/* SESSION STATUS BADGES */

.bumwoni-cash-management .cm-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 6px 10px;
    border-radius: 30px;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: .03em;
}

.bumwoni-cash-management .cm-badge-open {
    color: #047857;
    background: #dcfce7;
}

.bumwoni-cash-management .cm-badge-closed {
    color: #b45309;
    background: #fef3c7;
}

.bumwoni-cash-management .cm-badge-reconciled {
    color: #1d4ed8;
    background: #dbeafe;
}

.bumwoni-cash-management .cm-badge-other {
    color: #475569;
    background: #e2e8f0;
}

/* TABLE ACTION */

.bumwoni-cash-management .cm-table-view {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 65px;
    padding: 8px 12px;
    border: 1px solid #0054A6;
    border-radius: 7px;
    background: #ffffff;
    color: #0054A6;
    text-decoration: none;
    font-size: 10px;
    font-weight: 750;
    transition: .2s ease;
}

.bumwoni-cash-management .cm-table-view:hover {
    color: #ffffff;
    background: #0054A6;
}

/* EMPTY STATE */

.bumwoni-cash-management .cm-empty-state {
    text-align: center;
    padding: 45px 20px !important;
    color: #94a3b8 !important;
    white-space: normal !important;
    font-size: 12px !important;
}

.bumwoni-cash-management .cm-empty-icon {
    display: block;
    margin-bottom: 10px;
    font-size: 27px;
    color: #cbd5e1;
}

/* RESPONSIVE */

@media (max-width: 1050px) {
    .bumwoni-cash-management .cm-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .bumwoni-cash-management .cm-page-header {
        flex-direction: column;
        align-items: stretch;
    }

    .bumwoni-cash-management .cm-heading h1 {
        font-size: 21px;
    }

    .bumwoni-cash-management .cm-open-button {
        width: 100%;
    }

    .bumwoni-cash-management .cm-stats-grid {
        gap: 10px;
    }

    .bumwoni-cash-management .cm-stat-card {
        padding: 15px 12px;
    }

    .bumwoni-cash-management .cm-stat-label {
        font-size: 9px;
    }

    .bumwoni-cash-management .cm-stat-value {
        font-size: 15px;
    }

    .bumwoni-cash-management .cm-drawer-panel {
        align-items: stretch;
        flex-direction: column;
        padding: 16px;
    }

    .bumwoni-cash-management .cm-view-button {
        width: 100%;
    }

    .bumwoni-cash-management .cm-panel-header {
        align-items: stretch;
        flex-direction: column;
        padding: 16px;
    }

    .bumwoni-cash-management .cm-filter-form {
        width: 100%;
    }

    .bumwoni-cash-management .cm-filter-form select {
        flex: 1;
        min-width: 0;
    }
}

@media (max-width: 380px) {
    .bumwoni-cash-management .cm-stats-grid {
        grid-template-columns: 1fr;
    }
}

@media print {
    .bumwoni-cash-management .cm-page-header,
    .bumwoni-cash-management .cm-filter-form,
    .bumwoni-cash-management .cm-open-button,
    .bumwoni-cash-management .cm-view-button {
        display: none !important;
    }

    .bumwoni-cash-management .cm-panel,
    .bumwoni-cash-management .cm-stat-card {
        box-shadow: none;
        break-inside: avoid;
    }

    .bumwoni-cash-management .cm-table-wrapper {
        overflow: visible;
    }

    .bumwoni-cash-management .cm-table {
        min-width: 0;
    }
}
</style>

<div class="bumwoni-cash-management">

    <!-- PAGE HEADER -->
    <div class="cm-page-header">

        <div class="cm-heading">

            <div class="cm-heading-icon">
                <i class="fas fa-cash-register"></i>
            </div>

            <div>
                <h1>Cash Management</h1>

                <p>
                    Manage the shared cash drawer and confirm individual teller collections.
                </p>
            </div>

        </div>

        <?php if (!$activeSession): ?>

            <a href="/cash-management/open" class="cm-open-button">
                <i class="fas fa-plus-circle"></i>
                Open Shared Cash Drawer
            </a>

        <?php endif; ?>

    </div>

    <!-- ACTIVE DRAWER -->
    <?php if ($activeSession): ?>

        <div class="cm-status-banner active">

            <div class="cm-status-icon">✓</div>

            <div>
                <strong>Shared cash drawer is OPEN.</strong>

                <p>
                    Authorized tellers can process cash transactions using
                    this shared drawer. Each teller's collections are tracked
                    and confirmed independently.
                </p>
            </div>

        </div>

        <!-- ACTIVE DRAWER SUMMARY -->
        <div class="cm-stats-grid">

            <div class="cm-stat-card drawer">

                <span class="cm-stat-label">Cash Drawer</span>

                <span class="cm-stat-value">
                    <?= $e($activeSession['account_name'] ?? 'Main Cash Office') ?>
                </span>

                <span class="cm-stat-meta">
                    Drawer #<?= $activeSessionId ?>
                </span>

            </div>

            <div class="cm-stat-card">

                <span class="cm-stat-label">Opening Float</span>

                <span class="cm-stat-value">
                    <?= $money($activeSession['opening_balance'] ?? 0) ?>
                </span>

            </div>

            <div class="cm-stat-card balance">

                <span class="cm-stat-label">Cash Currently Expected</span>

                <span class="cm-stat-value">
                    <?= $money($activeSession['expected_balance'] ?? 0) ?>
                </span>

            </div>

            <div class="cm-stat-card opener">

                <span class="cm-stat-label">Opened By</span>

                <span class="cm-stat-value">
                    <?= $e($activeSession['opened_by'] ?? '—') ?>
                </span>

                <span class="cm-stat-meta">
                    <?= $e($activeSession['opened_at'] ?? '') ?>
                </span>

            </div>

        </div>

        <!-- DRAWER DETAILS LINK -->
        <div class="cm-drawer-panel">

            <div>
                <h2>Shared Drawer</h2>

                <p>
                    One physical cash balance shared by authorized tellers.
                    View all teller collection batches and the complete cash movement register.
                </p>
            </div>

            <a
                href="/cash-management/sessions/<?= $activeSessionId ?>"
                class="cm-view-button"
            >
                View Drawer Details
                <span aria-hidden="true">&nbsp;→</span>
            </a>

        </div>

    <?php else: ?>

        <div class="cm-status-banner inactive">

            <div class="cm-status-icon">!</div>

            <div>
                <strong>No shared cash drawer is currently open.</strong>

                <p>
                    Cash transactions cannot be processed until an Administrator
                    or Accountant opens the shared drawer.
                </p>
            </div>

        </div>

    <?php endif; ?>

    <!-- SESSION HISTORY -->
    <section class="cm-panel">

        <div class="cm-panel-header">

            <div>
                <h2>Cash Drawer Sessions</h2>

                <p>
                    View current and historical shared cash drawer sessions.
                </p>
            </div>

            <form
                method="GET"
                action="/cash-management"
                class="cm-filter-form"
            >

                <select name="status">

                    <option value="" <?= $selectedStatus === '' ? 'selected' : '' ?>>
                        All Sessions
                    </option>

                    <option value="OPEN" <?= $selectedStatus === 'OPEN' ? 'selected' : '' ?>>
                        Open
                    </option>

                    <option value="CLOSED" <?= $selectedStatus === 'CLOSED' ? 'selected' : '' ?>>
                        Closed
                    </option>

                    <option value="RECONCILED" <?= $selectedStatus === 'RECONCILED' ? 'selected' : '' ?>>
                        Reconciled
                    </option>

                </select>

                <button type="submit" class="cm-filter-button">
                    <i class="fas fa-filter"></i>
                    Filter
                </button>

            </form>

        </div>

        <div class="cm-table-wrapper">

            <table class="cm-table">

                <thead>
                    <tr>
                        <th>Drawer</th>
                        <th>Cash Account</th>
                        <th>Opened By</th>
                        <th>Opening Float</th>
                        <th>Cash Received</th>
                        <th>Cash Paid</th>
                        <th>Expected Balance</th>
                        <th>Opened At</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!$sessions): ?>

                        <tr>
                            <td colspan="10" class="cm-empty-state">

                                <span class="cm-empty-icon">
                                    <i class="fas fa-folder-open"></i>
                                </span>

                                No cash drawer sessions found for this filter.

                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($sessions as $row): ?>

                            <?php
                            $sessionId = (int) ($row['cash_session_id'] ?? 0);

                            $status = strtoupper(
                                (string) ($row['status'] ?? '')
                            );

                            $badgeClass = match ($status) {
                                'OPEN' => 'cm-badge-open',
                                'CLOSED' => 'cm-badge-closed',
                                'RECONCILED' => 'cm-badge-reconciled',
                                default => 'cm-badge-other',
                            };
                            ?>

                            <tr>

                                <td>
                                    <span class="cm-table-primary">
                                        #<?= $sessionId ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="cm-table-primary">
                                        <?= $e($row['account_name'] ?? '—') ?>
                                    </span>
                                </td>

                                <td>
                                    <?= $e($row['opened_by'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= $money($row['opening_balance'] ?? 0) ?>
                                </td>

                                <td>
                                    <?= $money($row['total_cash_received'] ?? 0) ?>
                                </td>

                                <td>
                                    <?= $money($row['total_cash_paid'] ?? 0) ?>
                                </td>

                                <td>
                                    <span class="cm-table-primary cm-table-balance">
                                        <?= $money($row['expected_closing_balance'] ?? 0) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= $e($row['opened_at'] ?? '—') ?>
                                </td>

                                <td>
                                    <span class="cm-badge <?= $badgeClass ?>">
                                        <?= $e($status ?: 'UNKNOWN') ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        href="/cash-management/sessions/<?= $sessionId ?>"
                                        class="cm-table-view"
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

    </section>

</div>
