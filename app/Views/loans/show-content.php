
<?php

use App\Helpers\Settings;

$success = \App\Helpers\Session::getFlash('success');
$error = \App\Helpers\Session::getFlash('error');

function loanApplicationShowEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$applicationStatus = (string) ($application['application_status'] ?? 'PENDING');
$statusLabel = ucwords(str_replace('_', ' ', strtolower($applicationStatus)));
$statusClass = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $applicationStatus));

$borrowerName = trim(
    ($application['first_name'] ?? '') . ' ' .
    ($application['middle_name'] ?? '') . ' ' .
    ($application['last_name'] ?? '')
);

$repaymentMethod = ucwords(str_replace(
    '_',
    ' ',
    (string) ($application['proposed_repayment_method'] ?? '')
));

$applicationChannel = ucwords(str_replace(
    '_',
    ' ',
    (string) ($application['application_channel'] ?? '')
));

$applicationDate = $application['application_date'] ?? '';
$formattedApplicationDate = $applicationDate !== ''
    ? date(Settings::dateFormat(), strtotime($applicationDate))
    : '';
?>

<div class="loan-application-details-page">

    <div class="loan-details-header">
        <div class="loan-details-heading">
            <div class="loan-details-icon">₱</div>
            <div>
                <h1>Loan Application Details</h1>
                <p>Application No: <?= loanApplicationShowEscape($application['application_number']) ?></p>
            </div>
        </div>

        <a href="/loans" class="loan-details-back">
            <span>&larr;</span>
            Back to Applications
        </a>
    </div>

    <?php if ($success): ?>
        <div class="loan-details-alert success">
            <?= loanApplicationShowEscape($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="loan-details-alert error">
            <?= loanApplicationShowEscape($error) ?>
        </div>
    <?php endif; ?>

    <!-- Application overview -->
    <div class="loan-overview-card">
        <div class="loan-overview-main">
            <div>
                <span class="loan-overview-label">Requested Loan Amount</span>
                <h2>
                    <?= loanApplicationShowEscape(Settings::money((float) $application['requested_amount'])) ?>
                </h2>
                <p>
                    <?= loanApplicationShowEscape($application['product_name']) ?>
                </p>
            </div>

            <div class="loan-status-container">
                <span class="loan-overview-label">Application Status</span>
                <span class="loan-status-badge status-<?= loanApplicationShowEscape($statusClass) ?>">
                    <?= loanApplicationShowEscape($statusLabel) ?>
                </span>
            </div>
        </div>

        <div class="loan-overview-stats">
            <div>
                <span>Application Number</span>
                <strong><?= loanApplicationShowEscape($application['application_number']) ?></strong>
            </div>

            <div>
                <span>Requested Term</span>
                <strong><?= (int) $application['requested_term_months'] ?> Months</strong>
            </div>

            <div>
                <span>Application Date</span>
                <strong><?= loanApplicationShowEscape($formattedApplicationDate) ?></strong>
            </div>
        </div>
    </div>

    <!-- Borrower information -->
    <div class="loan-details-card">
        <div class="loan-section-heading">
            <div>
                <h3>Borrower Information</h3>
                <p>Personal details of the loan applicant</p>
            </div>
            <span class="loan-section-number">01</span>
        </div>

        <div class="loan-information-grid">
            <div class="loan-information-item">
                <span>Full Name</span>
                <strong><?= loanApplicationShowEscape($borrowerName) ?></strong>
            </div>

            <div class="loan-information-item">
                <span>Borrower Type</span>
                <strong><?= loanApplicationShowEscape(ucwords(strtolower(str_replace('_', ' ', $application['borrower_type'])))) ?></strong>
            </div>

            <div class="loan-information-item">
                <span>Phone Number</span>
                <strong><?= loanApplicationShowEscape($application['phone'] ?: '—') ?></strong>
            </div>

            <div class="loan-information-item">
                <span>National Identification Number</span>
                <strong><?= loanApplicationShowEscape($application['nin'] ?: '—') ?></strong>
            </div>
        </div>
    </div>

    <!-- Loan information -->
    <div class="loan-details-card">
        <div class="loan-section-heading">
            <div>
                <h3>Loan Information</h3>
                <p>Requested loan product and repayment details</p>
            </div>
            <span class="loan-section-number">02</span>
        </div>

        <div class="loan-information-grid">
            <div class="loan-information-item">
                <span>Loan Product</span>
                <strong><?= loanApplicationShowEscape($application['product_name']) ?></strong>
            </div>

            <div class="loan-information-item">
                <span>Requested Amount</span>
                <strong class="loan-amount-highlight">
                    <?= loanApplicationShowEscape(Settings::money((float) $application['requested_amount'])) ?>
                </strong>
            </div>

            <div class="loan-information-item">
                <span>Requested Term</span>
                <strong><?= (int) $application['requested_term_months'] ?> Months</strong>
            </div>

            <div class="loan-information-item">
                <span>Repayment Method</span>
                <strong><?= loanApplicationShowEscape($repaymentMethod) ?></strong>
            </div>

            <div class="loan-information-item">
                <span>Member Monthly Interest Rate</span>
                <strong><?= number_format((float) $application['member_monthly_rate'], 2) ?>%</strong>
            </div>

            <div class="loan-information-item">
                <span>Non-member Monthly Interest Rate</span>
                <strong><?= number_format((float) $application['non_member_monthly_rate'], 2) ?>%</strong>
            </div>

            <div class="loan-information-item">
                <span>Guarantors Required</span>
                <strong>
                    <?= (int) $application['requires_guarantors'] === 1 ? 'Yes' : 'No' ?>
                </strong>
            </div>

            <div class="loan-information-item">
                <span>Security Required</span>
                <strong>
                    <?= (int) $application['requires_security'] === 1 ? 'Yes' : 'No' ?>
                </strong>
            </div>

            <div class="loan-information-item">
                <span>Application Channel</span>
                <strong><?= loanApplicationShowEscape($applicationChannel) ?></strong>
            </div>

            <div class="loan-information-item">
                <span>Application Date</span>
                <strong><?= loanApplicationShowEscape($formattedApplicationDate) ?></strong>
            </div>
        </div>
    </div>

    <!-- Loan purpose -->
    <div class="loan-details-card">
        <div class="loan-section-heading">
            <div>
                <h3>Loan Purpose</h3>
                <p>Reason provided by the borrower for requesting the loan</p>
            </div>
            <span class="loan-section-number">03</span>
        </div>

        <div class="loan-description-box">
            <?= nl2br(loanApplicationShowEscape($application['purpose'] ?: 'No loan purpose provided.')) ?>
        </div>
    </div>

    <!-- Assessment -->
    <div class="loan-details-card">
        <div class="loan-section-heading">
            <div>
                <h3>Assessment Information</h3>
                <p>Loan officer assessment and observations</p>
            </div>
            <span class="loan-section-number">04</span>
        </div>

        <div class="loan-description-box assessment-box">
            <?= nl2br(loanApplicationShowEscape($application['assessment_notes'] ?: 'No assessment has been recorded yet.')) ?>
        </div>
    </div>

    <!-- Current stage notice -->
    <div class="loan-process-notice">
        <div class="loan-notice-icon">i</div>
        <div>
            <strong>Loan Processing Information</strong>
            <p>
                This application is currently
                <strong><?= loanApplicationShowEscape($statusLabel) ?></strong>.
                Approval, guarantor verification, security verification and
                disbursement are handled in the subsequent loan-management stages.
            </p>
        </div>
    </div>

</div>
