
<?php

use App\Helpers\Settings;
use App\Helpers\Session;
use App\Services\PermissionService;

$success = Session::getFlash('success');
$error = Session::getFlash('error');

$currentUser = Session::get('user', []);
$userId = (int) (
    Session::get('user_id') ??
    (is_array($currentUser) ? ($currentUser['user_id'] ?? 0) : 0)
);

$permissionService = new PermissionService();

$canApplyForLoan = $userId > 0
    && $permissionService->userHasPermission($userId, 'loans.apply');

function loanApplicationIndexEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/*
 * These summary figures are calculated from the applications
 * currently supplied to this view. They do not run extra queries.
 */
$applicationRows = $applications ?? [];

$applicationCounts = [
    'total' => count($applicationRows),
    'submitted' => 0,
    'under_review' => 0,
    'approved' => 0,
    'rejected' => 0,
];

foreach ($applicationRows as $row) {
    $rowStatus = strtoupper((string) ($row['application_status'] ?? ''));

    if ($rowStatus === 'SUBMITTED') {
        $applicationCounts['submitted']++;
    } elseif ($rowStatus === 'UNDER_REVIEW') {
        $applicationCounts['under_review']++;
    } elseif ($rowStatus === 'APPROVED') {
        $applicationCounts['approved']++;
    } elseif ($rowStatus === 'REJECTED') {
        $applicationCounts['rejected']++;
    }
}

$statusOptions = [
    'DRAFT',
    'SUBMITTED',
    'UNDER_REVIEW',
    'APPROVED',
    'REJECTED',
    'CANCELLED',
    'CONVERTED',
];
?>

<div class="loan-applications-page">

    <!-- Page heading -->
    <div class="loan-applications-header">
        <div>
            <div class="loan-applications-title">
                <span class="loan-applications-title-icon">▤</span>
                <div>
                    <h1>Loan Applications</h1>
                    <p>View, manage and track submitted loan applications.</p>
                </div>
            </div>
        </div>

        <?php if ($canApplyForLoan): ?>
            <a href="/loans/applications/create" class="loan-new-application-btn">
                <span>+</span>
                New Application
            </a>
        <?php endif; ?>
    </div>

    <?php if ($success): ?>
        <div class="loan-index-alert success">
            <?= loanApplicationIndexEscape($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="loan-index-alert error">
            <?= loanApplicationIndexEscape($error) ?>
        </div>
    <?php endif; ?>

    <!-- Summary cards -->
    <div class="loan-application-summary">

        <div class="loan-summary-card total">
            <div class="loan-summary-top">
                <span>Total Applications</span>
                <span class="loan-summary-icon">▤</span>
            </div>
            <strong><?= number_format($applicationCounts['total']) ?></strong>
            <small>In current results</small>
        </div>

        <div class="loan-summary-card submitted">
            <div class="loan-summary-top">
                <span>Submitted</span>
                <span class="loan-summary-icon">↗</span>
            </div>
            <strong><?= number_format($applicationCounts['submitted']) ?></strong>
            <small>Awaiting assessment</small>
        </div>

        <div class="loan-summary-card reviewing">
            <div class="loan-summary-top">
                <span>Under Review</span>
                <span class="loan-summary-icon">◷</span>
            </div>
            <strong><?= number_format($applicationCounts['under_review']) ?></strong>
            <small>Being assessed</small>
        </div>

        <div class="loan-summary-card approved">
            <div class="loan-summary-top">
                <span>Approved</span>
                <span class="loan-summary-icon">✓</span>
            </div>
            <strong><?= number_format($applicationCounts['approved']) ?></strong>
            <small>Approved applications</small>
        </div>

        <div class="loan-summary-card rejected">
            <div class="loan-summary-top">
                <span>Rejected</span>
                <span class="loan-summary-icon">×</span>
            </div>
            <strong><?= number_format($applicationCounts['rejected']) ?></strong>
            <small>Rejected applications</small>
        </div>

    </div>

    <!-- Applications table -->
    <div class="loan-applications-card">

        <div class="loan-applications-card-header">
            <div>
                <h3>Applications Register</h3>
                <p>Search and view loan application records.</p>
            </div>

            <span class="loan-record-count">
                <?= number_format($applicationCounts['total']) ?> records
            </span>
        </div>

        <!-- Filters -->
        <form method="GET" action="/loans" class="loan-application-filters">

            <div class="loan-filter-search">
                <label for="loanApplicationSearch">Search applications</label>
                <input
                    type="search"
                    id="loanApplicationSearch"
                    name="search"
                    placeholder="Application number, borrower or phone"
                    value="<?= loanApplicationIndexEscape($search ?? '') ?>"
                >
            </div>

            <div class="loan-filter-status">
                <label for="loanApplicationStatus">Application status</label>
                <select id="loanApplicationStatus" name="status">
                    <option value="">All statuses</option>

                    <?php foreach ($statusOptions as $option): ?>
                        <option
                            value="<?= loanApplicationIndexEscape($option) ?>"
                            <?= ($status ?? '') === $option ? 'selected' : '' ?>
                        >
                            <?= loanApplicationIndexEscape(ucwords(strtolower(str_replace('_', ' ', $option)))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="loan-filter-actions">
                <button type="submit" class="loan-filter-button">
                    <span>⌕</span>
                    Filter
                </button>

                <a href="/loans" class="loan-reset-button">
                    Reset
                </a>
            </div>

        </form>

        <!-- Table -->
        <div class="loan-applications-table-wrapper">
            <table class="loan-applications-table">
                <thead>
                    <tr>
                        <th>Application No.</th>
                        <th>Borrower</th>
                        <th>Type</th>
                        <th>Loan Product</th>
                        <th>Requested Amount</th>
                        <th>Term</th>
                        <th>Application Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (empty($applicationRows)): ?>
                    <tr>
                        <td colspan="9">
                            <div class="loan-empty-state">
                                <div class="loan-empty-icon">▤</div>
                                <strong>No loan applications found</strong>
                                <p>
                                    There are no applications matching your search
                                    or selected status.
                                </p>

                                <?php if ($canApplyForLoan): ?>
                                    <a href="/loans/applications/create">
                                        Create a new application
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($applicationRows as $application): ?>
                        <?php
                        $rowStatus = strtoupper((string) ($application['application_status'] ?? ''));
                        $rowStatusClass = strtolower(
                            preg_replace('/[^a-zA-Z0-9]+/', '-', $rowStatus)
                        );

                        $borrowerType = ucwords(strtolower(
                            str_replace('_', ' ', (string) ($application['borrower_type'] ?? ''))
                        ));

                        $applicationDate = $application['application_date'] ?? '';
                        ?>

                        <tr>
                            <td>
                                <span class="loan-application-number">
                                    <?= loanApplicationIndexEscape($application['application_number']) ?>
                                </span>
                            </td>

                            <td>
                                <strong class="loan-borrower-name">
                                    <?= loanApplicationIndexEscape($application['borrower_name']) ?>
                                </strong>
                            </td>

                            <td>
                                <span class="loan-borrower-type">
                                    <?= loanApplicationIndexEscape($borrowerType) ?>
                                </span>
                            </td>

                            <td>
                                <?= loanApplicationIndexEscape($application['product_name']) ?>
                            </td>

                            <td>
                                <strong class="loan-table-amount">
                                    <?= loanApplicationIndexEscape(Settings::money((float) $application['requested_amount'])) ?>
                                </strong>
                            </td>

                            <td>
                                <?= (int) $application['requested_term_months'] ?> months
                            </td>

                            <td>
                                <?= loanApplicationIndexEscape(
                                    $applicationDate !== ''
                                        ? date(Settings::dateFormat(), strtotime($applicationDate))
                                        : ''
                                ) ?>
                            </td>

                            <td>
                                <span class="loan-application-status status-<?= loanApplicationIndexEscape($rowStatusClass) ?>">
                                    <?= loanApplicationIndexEscape(ucwords(strtolower(str_replace('_', ' ', $rowStatus)))) ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    href="/loans/applications/<?= (int) $application['loan_application_id'] ?>"
                                    class="loan-view-application"
                                >
                                    View Details
                                    <span>→</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="loan-applications-card-footer">
            Showing <?= number_format($applicationCounts['total']) ?> application(s) in the current results.
        </div>

    </div>

</div>
